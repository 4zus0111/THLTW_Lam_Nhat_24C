<?php

namespace App\Http\Controllers\Api\V1\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use App\Services\PaymentInstructionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private PaymentInstructionService $paymentInstructionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->paginateForMember($request->user(), $request->query());

        return ApiResponse::paginated(OrderResource::collection($orders), $orders, $request);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $order = $this->orderService->findForMemberByCode($request->user(), $code);

        return ApiResponse::ok(
            (new OrderResource($order))->withPaymentInstructions($this->paymentInstructionService->forOrder($order)),
        );
    }

    public function cancel(CancelOrderRequest $request, string $code): JsonResponse
    {
        $order = $this->orderService->findForMemberByCode($request->user(), $code);
        Gate::authorize('cancel', $order);

        $cancelled = $this->orderService->cancelByCustomer(
            $request->user(),
            $order,
            $request->validated('reason'),
        );

        return ApiResponse::ok(new OrderResource($cancelled), 'Đã hủy đơn hàng.');
    }
}
