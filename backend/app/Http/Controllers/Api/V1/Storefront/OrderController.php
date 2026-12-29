<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\LookupOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\OrderResource;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\PaymentInstructionService;
use App\Support\ApiResponse;
use App\Support\CartCookie;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private CheckoutService $checkoutService,
        private OrderService $orderService,
        private PaymentInstructionService $paymentInstructionService,
    ) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->checkoutService->placeOrder(
            $request->user(),
            CartCookie::read($request),
            $request->validated(),
        );

        return ApiResponse::ok(new CheckoutResource($result), 'Đặt hàng thành công.', 201);
    }

    public function lookup(LookupOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->lookup(
            $request->validated('code'),
            $request->validated('phone'),
        );

        return ApiResponse::ok(
            (new OrderResource($order))->withPaymentInstructions($this->paymentInstructionService->forOrder($order)),
        );
    }
}
