<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promotion\ValidatePromotionRequest;
use App\Http\Resources\PromotionPreviewResource;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\PromotionService;
use App\Support\ApiResponse;
use App\Support\CartCookie;
use Illuminate\Http\JsonResponse;

class PromotionController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private PromotionService $promotionService,
        private CheckoutService $checkoutService,
    ) {}

    public function validateCode(ValidatePromotionRequest $request): JsonResponse
    {
        $cart = $this->cartService->find($request->user(), CartCookie::read($request));
        $summary = $this->cartService->summarize($cart);

        if ($summary->lines === [] || $summary->subtotal <= 0) {
            throw new BusinessException('CART_EMPTY', 'Giỏ hàng của bạn đang trống.', 422);
        }

        $result = $this->promotionService->validate(
            $request->validated('code'),
            $summary->subtotal,
            $request->user(),
            $request->validated('phone'),
        );

        $discount = $result['discount_amount'];
        $shippingFee = $this->checkoutService->calculateShippingFee($summary->subtotal, $discount);

        return ApiResponse::ok(new PromotionPreviewResource([
            'promotion' => $result['promotion'],
            'subtotal' => $summary->subtotal,
            'discount_total' => $discount,
            'shipping_fee' => $shippingFee,
            'grand_total' => max(0, $summary->subtotal - $discount + $shippingFee),
        ]), 'Áp dụng mã giảm giá thành công.');
    }
}
