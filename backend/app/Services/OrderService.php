<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderService
{
    public function __construct(
        private StockService $stockService,
        private PromotionService $promotionService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForMember(User $user, array $filters): LengthAwarePaginator
    {
        $query = Order::query()
            ->with('items')
            ->where('user_id', $user->getKey());

        if (filled($filters['status'] ?? null)) {
            $query->where('order_status', $filters['status']);
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 10), 1), 50);

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);
    }

    public function findForMemberByCode(User $user, string $code): Order
    {
        return Order::query()
            ->with(['items', 'statusHistories'])
            ->where('user_id', $user->getKey())
            ->where('code', mb_strtoupper(trim($code)))
            ->firstOrFail();
    }

    public function lookup(string $code, string $phone): Order
    {
        $order = Order::query()
            ->with(['items', 'statusHistories'])
            ->where('code', mb_strtoupper(trim($code)))
            ->where('customer_phone', Phone::normalize($phone))
            ->first();

        if ($order === null) {
            throw new BusinessException('NOT_FOUND', 'Không tìm thấy đơn hàng phù hợp.', 404);
        }

        return $order;
    }

    public function cancelByCustomer(User $user, Order $order, ?string $reason = null): Order
    {
        [$cancelledOrder, $fromStatus, $note] = DB::transaction(function () use ($user, $order, $reason): array {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->getKey());

            if ($lockedOrder->order_status !== OrderStatus::Pending) {
                throw new BusinessException(
                    'ORDER_NOT_CANCELLABLE',
                    'Chỉ có thể hủy đơn hàng đang ở trạng thái chờ xác nhận.',
                    409,
                );
            }

            $fromStatus = $lockedOrder->order_status;
            $items = $lockedOrder->items->sortBy('product_id');

            foreach ($items as $item) {
                if ($item->product_id === null) {
                    continue;
                }

                $product = Product::withTrashed()->find($item->product_id);
                if ($product !== null) {
                    $this->stockService->increase(
                        $product,
                        $item->quantity,
                        StockMovementType::OrderCancel,
                        "Hủy đơn hàng {$lockedOrder->code}",
                        $user->getKey(),
                        $lockedOrder,
                    );
                }
            }

            $this->promotionService->releaseUsage($lockedOrder);

            $note = filled($reason) ? trim($reason) : 'Khách hàng hủy đơn.';
            $lockedOrder->update([
                'order_status' => OrderStatus::Cancelled->value,
                'cancel_reason' => $note,
                'cancelled_by' => $user->getKey(),
                'cancelled_at' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->getKey(),
                'from_status' => $fromStatus->value,
                'to_status' => OrderStatus::Cancelled->value,
                'note' => $note,
                'changed_by' => $user->getKey(),
            ]);

            $lockedOrder->load(['items', 'statusHistories']);

            return [$lockedOrder, $fromStatus, $note];
        }, 3);

        Mail::to($cancelledOrder->customer_email)->queue(
            new OrderStatusChanged($cancelledOrder, $fromStatus, OrderStatus::Cancelled, $note),
        );

        return $cancelledOrder;
    }
}
