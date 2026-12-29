<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Services\CartService;
use App\Support\ApiResponse;
use App\Support\CartCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cartService) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartService->find($request->user(), CartCookie::read($request));

        return ApiResponse::ok(new CartResource($this->cartService->summarize($cart)));
    }

    public function store(AddCartItemRequest $request): JsonResponse
    {
        $cart = $this->cartService->add(
            $request->user(),
            CartCookie::read($request),
            (int) $request->validated('product_id'),
            (int) $request->validated('quantity'),
        );

        return $this->respond($cart, 'Đã thêm vào giỏ hàng.');
    }

    public function update(UpdateCartItemRequest $request, int $productId): JsonResponse
    {
        $cart = $this->cartService->update(
            $request->user(),
            CartCookie::read($request),
            $productId,
            (int) $request->validated('quantity'),
        );

        return $this->respond($cart, 'Đã cập nhật giỏ hàng.');
    }

    public function destroy(Request $request, int $productId): JsonResponse
    {
        $cart = $this->cartService->remove($request->user(), CartCookie::read($request), $productId);

        return $this->respond($cart, 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cartService->clear($request->user(), CartCookie::read($request));

        return $this->respond($cart, 'Đã xóa toàn bộ giỏ hàng.');
    }

    /**
     * Guests get the cart cookie again, so its lifetime follows the cart's last activity.
     */
    private function respond(?Cart $cart, string $message): JsonResponse
    {
        $response = ApiResponse::ok(new CartResource($this->cartService->summarize($cart)), $message);

        return $cart?->token === null ? $response : $response->withCookie(CartCookie::make($cart->token));
    }
}
