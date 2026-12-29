<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Mail\OrderPlaced;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Support\OrderCodeGenerator;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CheckoutService
{
    public function __construct(
        private PromotionService $promotionService,
        private StockService $stockService,
        private SettingService $settingService,
        private PaymentInstructionService $paymentInstructionService,
    ) {}

    public function calculateShippingFee(int $subtotal, int $discountTotal): int
    {
        $afterDiscount = max(0, $subtotal - $discountTotal);
        $threshold = $this->settingService->getInt('free_shipping_threshold', 5000000);

        if ($afterDiscount >= $threshold) {
            return 0;
        }

        return $this->settingService->getInt('shipping_fee', 30000);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *   order: Order,
     *   payment_instructions: array<string, mixed>|null
     * }
     */
    public function placeOrder(?User $user, ?string $cartToken, array $data): array
    {
        $normalizedPhone = Phone::normalize($data['customer_phone']);

        $result = DB::transaction(function () use ($user, $cartToken, $data, $normalizedPhone): array {
            $cart = $this->resolveLockedCart($user, $cartToken);
            $cartItems = $cart->items()->orderBy('product_id')->lockForUpdate()->get();

            if ($cartItems->isEmpty()) {
                throw new BusinessException('CART_EMPTY', 'Giỏ hàng của bạn đang trống.', 422);
            }

            $productIds = $cartItems->pluck('product_id')->all();
            $products = Product::query()
                ->with('images')
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $publicIds = Product::query()->public()->whereIn('id', $productIds)->pluck('id')->flip();
            $offendingItems = [];

            foreach ($cartItems as $cartItem) {
                $product = $products->get($cartItem->product_id);
                $isPublic = $publicIds->has($cartItem->product_id);

                if ($product === null || ! $isPublic) {
                    $offendingItems[] = [
                        'product_id' => $cartItem->product_id,
                        'name' => $product?->name,
                        'requested' => $cartItem->quantity,
                        'available' => 0,
                        'reason' => 'PRODUCT_UNAVAILABLE',
                    ];

                    continue;
                }

                if ($product->stock < $cartItem->quantity) {
                    $offendingItems[] = [
                        'product_id' => $cartItem->product_id,
                        'name' => $product->name,
                        'requested' => $cartItem->quantity,
                        'available' => $product->stock,
                        'reason' => 'STOCK_INSUFFICIENT',
                    ];
                }
            }

            if ($offendingItems !== []) {
                throw new BusinessException(
                    'STOCK_INSUFFICIENT',
                    'Một số sản phẩm trong giỏ hàng không đủ số lượng hoặc đã ngừng kinh doanh.',
                    409,
                    ['items' => $offendingItems],
                );
            }

            $subtotal = 0;
            foreach ($cartItems as $cartItem) {
                $product = $products->get($cartItem->product_id);
                $subtotal += $product->effective_price * $cartItem->quantity;
            }

            $promotion = null;
            $discountTotal = 0;
            $promotionCode = is_string($data['promotion_code'] ?? null) ? trim($data['promotion_code']) : '';

            if ($promotionCode !== '') {
                $validatedPromo = $this->promotionService->validate(
                    $promotionCode,
                    $subtotal,
                    $user,
                    $normalizedPhone,
                    lock: true,
                );
                $promotion = $validatedPromo['promotion'];
                $discountTotal = $validatedPromo['discount_amount'];
            }

            $shippingFee = $this->calculateShippingFee($subtotal, $discountTotal);
            $grandTotal = max(0, $subtotal - $discountTotal + $shippingFee);
            $orderCode = OrderCodeGenerator::generate();

            $order = Order::query()->create([
                'code' => $orderCode,
                'user_id' => $user?->getKey(),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $normalizedPhone,
                'shipping_address_line' => $data['shipping_address_line'],
                'province_code' => $data['province_code'],
                'province_name' => $data['province_name'],
                'ward_code' => $data['ward_code'],
                'ward_name' => $data['ward_name'],
                'note' => $data['note'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_status' => PaymentStatus::Unpaid->value,
                'order_status' => OrderStatus::Pending->value,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'shipping_fee' => $shippingFee,
                'grand_total' => $grandTotal,
                'promotion_id' => $promotion?->getKey(),
                'promotion_code' => $promotion?->code,
            ]);

            if ($promotion !== null) {
                $this->promotionService->recordUsage($promotion, $order, $user, $normalizedPhone);
            }

            foreach ($cartItems as $cartItem) {
                /** @var Product $product */
                $product = $products->get($cartItem->product_id);
                $unitPrice = $product->effective_price;
                $primaryImage = $product->images->first()?->path;

                OrderItem::query()->create([
                    'order_id' => $order->getKey(),
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_image' => $primaryImage,
                    'unit_price' => $unitPrice,
                    'quantity' => $cartItem->quantity,
                    'line_total' => $unitPrice * $cartItem->quantity,
                ]);

                $this->stockService->decrease(
                    $product,
                    $cartItem->quantity,
                    StockMovementType::Sale,
                    "Đơn hàng {$orderCode}",
                    $user?->getKey(),
                    $order,
                );
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'note' => 'Đơn hàng được tạo.',
                'changed_by' => $user?->getKey(),
            ]);

            $cart->items()->delete();
            $cart->update(['last_activity_at' => now()]);

            $order->load(['items', 'statusHistories']);
            $paymentInstructions = $this->paymentInstructionService->forOrder($order);

            return [
                'order' => $order,
                'payment_instructions' => $paymentInstructions,
            ];
        }, 3);

        Mail::to($result['order']->customer_email)->queue(
            new OrderPlaced($result['order'], $result['payment_instructions']),
        );

        return $result;
    }

    private function resolveLockedCart(?User $user, ?string $cartToken): Cart
    {
        if ($user !== null) {
            $cart = Cart::query()->where('user_id', $user->getKey())->lockForUpdate()->first();
        } elseif ($cartToken !== null) {
            $cart = Cart::query()->whereNull('user_id')->where('token', $cartToken)->lockForUpdate()->first();
        } else {
            $cart = null;
        }

        if ($cart === null) {
            throw new BusinessException('CART_EMPTY', 'Giỏ hàng của bạn đang trống.', 422);
        }

        return $cart;
    }
}
