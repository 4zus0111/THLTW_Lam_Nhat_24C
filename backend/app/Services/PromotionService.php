<?php

namespace App\Services;

use App\Enums\PromotionType;
use App\Exceptions\BusinessException;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PromotionService
{
    private const SORTABLE_COLUMNS = ['created_at', 'code', 'name', 'starts_at', 'ends_at', 'used_count', 'id'];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Promotion::query();

        $keyword = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        if ($keyword !== '') {
            $like = '%'.addcslashes($keyword, '%_\\').'%';
            $query->where(fn (Builder $builder): Builder => $builder
                ->where('code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('description', 'like', $like));
        }

        if (filled($filters['type'] ?? null)) {
            $query->where('type', $filters['type']);
        }

        if (filled($filters['is_active'] ?? null)) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        $sort = is_string($filters['sort'] ?? null) ? $filters['sort'] : '-created_at';
        $column = ltrim($sort, '-');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            [$column, $direction] = ['created_at', 'desc'];
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 12), 1), 100);

        return $query->orderBy($column, $direction)->orderByDesc('id')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Promotion
    {
        $data['code'] = mb_strtoupper(trim($data['code']));

        if (($data['type'] ?? null) === PromotionType::Fixed->value) {
            $data['max_discount_amount'] = null;
        }

        return Promotion::query()->create($data)->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Promotion $promotion, array $data): Promotion
    {
        if (isset($data['code'])) {
            $data['code'] = mb_strtoupper(trim($data['code']));
        }

        $type = $data['type'] ?? $promotion->type->value;
        if ($type === PromotionType::Fixed->value) {
            $data['max_discount_amount'] = null;
        }

        $promotion->update($data);

        return $promotion->refresh();
    }

    public function toggleStatus(Promotion $promotion): Promotion
    {
        $promotion->update(['is_active' => ! $promotion->is_active]);

        return $promotion->refresh();
    }

    public function delete(Promotion $promotion): void
    {
        DB::transaction(function () use ($promotion): void {
            $locked = Promotion::query()->lockForUpdate()->findOrFail($promotion->getKey());

            if ($locked->used_count > 0 || $locked->usages()->exists()) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    'Mã giảm giá đã được sử dụng, không thể xóa. Bạn có thể tắt trạng thái hoạt động thay thế.',
                    409,
                );
            }

            $locked->delete();
        });
    }

    /**
     * Validate a promotion against a cart subtotal and compute the VND discount.
     *
     * @return array{promotion: Promotion, discount_amount: int}
     *
     * @throws BusinessException
     */
    public function validate(
        string $code,
        int $subtotal,
        ?User $user = null,
        ?string $phone = null,
        bool $lock = false,
    ): array {
        $normalizedCode = mb_strtoupper(trim($code));
        $query = Promotion::query()->where('code', $normalizedCode);

        if ($lock) {
            $query->lockForUpdate();
        }

        $promotion = $query->first();

        if ($promotion === null) {
            throw new BusinessException('PROMO_NOT_FOUND', 'Mã giảm giá không tồn tại.', 422);
        }

        if (! $promotion->is_active) {
            throw new BusinessException('PROMO_INACTIVE', 'Mã giảm giá hiện không hoạt động.', 422);
        }

        if ($promotion->starts_at !== null && $promotion->starts_at->isFuture()) {
            throw new BusinessException('PROMO_NOT_STARTED', 'Mã giảm giá chưa đến thời gian áp dụng.', 422);
        }

        if ($promotion->ends_at !== null && $promotion->ends_at->isPast()) {
            throw new BusinessException('PROMO_EXPIRED', 'Mã giảm giá đã hết hạn.', 422);
        }

        if ($subtotal < $promotion->min_order_amount) {
            $formattedMin = number_format($promotion->min_order_amount, 0, ',', '.').' ₫';

            throw new BusinessException(
                'PROMO_MIN_ORDER',
                "Đơn hàng tối thiểu {$formattedMin} để áp dụng mã giảm giá này.",
                422,
                ['min_order_amount' => $promotion->min_order_amount],
            );
        }

        if ($promotion->usage_limit !== null && $promotion->used_count >= $promotion->usage_limit) {
            throw new BusinessException('PROMO_USAGE_LIMIT', 'Mã giảm giá đã hết lượt sử dụng.', 422);
        }

        if ($promotion->usage_limit_per_user !== null) {
            $usedByActor = $this->countUsageForActor($promotion, $user, $phone);

            if ($usedByActor >= $promotion->usage_limit_per_user) {
                throw new BusinessException(
                    'PROMO_USAGE_LIMIT',
                    'Bạn đã sử dụng hết số lượt cho phép của mã giảm giá này.',
                    422,
                );
            }
        }

        return [
            'promotion' => $promotion,
            'discount_amount' => $this->calculateDiscount($promotion, $subtotal),
        ];
    }

    public function recordUsage(Promotion $promotion, Order $order, ?User $user, string $phone): void
    {
        $promotion->increment('used_count');

        PromotionUsage::query()->create([
            'promotion_id' => $promotion->getKey(),
            'order_id' => $order->getKey(),
            'user_id' => $user?->getKey(),
            'phone' => Phone::normalize($phone),
        ]);
    }

    public function releaseUsage(Order $order): void
    {
        if ($order->promotion_id === null) {
            return;
        }

        $promotion = Promotion::query()->lockForUpdate()->find($order->promotion_id);
        $deleted = PromotionUsage::query()->where('order_id', $order->getKey())->delete();

        if ($deleted > 0 && $promotion !== null && $promotion->used_count > 0) {
            $promotion->decrement('used_count');
        }
    }

    public function calculateDiscount(Promotion $promotion, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        if ($promotion->type === PromotionType::Percent) {
            $discount = (int) floor(($subtotal * $promotion->value) / 100);

            if ($promotion->max_discount_amount !== null) {
                $discount = min($discount, $promotion->max_discount_amount);
            }

            return min($discount, $subtotal);
        }

        return min($promotion->value, $subtotal);
    }

    private function countUsageForActor(Promotion $promotion, ?User $user, ?string $phone): int
    {
        if ($user !== null) {
            return PromotionUsage::query()
                ->where('promotion_id', $promotion->getKey())
                ->where('user_id', $user->getKey())
                ->count();
        }

        if ($phone !== null && trim($phone) !== '') {
            return PromotionUsage::query()
                ->where('promotion_id', $promotion->getKey())
                ->where('phone', Phone::normalize($phone))
                ->count();
        }

        return 0;
    }
}
