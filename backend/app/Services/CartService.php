<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Support\CartSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carts store quantities only; prices and stock are always read live from the catalogue.
 * A member is identified by the user, a guest by the cart token.
 */
class CartService
{
    public function find(?User $user, ?string $token): ?Cart
    {
        if ($user !== null) {
            return Cart::query()->where('user_id', $user->id)->first();
        }

        return $token === null
            ? null
            : Cart::query()->whereNull('user_id')->where('token', $token)->first();
    }

    public function summarize(?Cart $cart): CartSummary
    {
        if ($cart === null) {
            return new CartSummary;
        }

        $items = $cart->items()->with('product.images')->get();
        $publicIds = Product::query()->public()->whereKey($items->pluck('product_id'))->pluck('id')->flip();

        $lines = [];
        $issues = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $isPublic = $publicIds->has($item->product_id);
            $maxQuantity = $isPublic ? $this->maxQuantity($item->product) : 0;
            $available = $maxQuantity > 0;
            $lineTotal = $item->product->effective_price * $item->quantity;

            if (! $isPublic) {
                $issues[] = $this->issue($item, 'PRODUCT_UNAVAILABLE', 'Sản phẩm hiện không còn được bán.', 0);
            } elseif (! $available) {
                $issues[] = $this->issue($item, 'OUT_OF_STOCK', 'Sản phẩm đã hết hàng.', 0);
            } elseif ($item->quantity > $maxQuantity) {
                $issues[] = $this->issue($item, 'QUANTITY_EXCEEDS_STOCK', "Chỉ còn {$maxQuantity} sản phẩm có thể đặt.", $maxQuantity);
            }

            // Lines that cannot be bought at all are not charged.
            if ($available) {
                $subtotal += $lineTotal;
            }

            $lines[] = [
                'item' => $item,
                'available' => $available,
                'max_quantity' => $maxQuantity,
                'line_total' => $lineTotal,
            ];
        }

        return new CartSummary($lines, $issues, $subtotal, (int) $items->sum('quantity'));
    }

    /**
     * Add to the quantity already in the cart, creating the cart on first use.
     */
    public function add(?User $user, ?string $token, int $productId, int $quantity): Cart
    {
        return DB::transaction(function () use ($user, $token, $productId, $quantity): Cart {
            $product = Product::query()->public()->findOrFail($productId);

            $cart = $user !== null
                ? Cart::query()->firstOrCreate(['user_id' => $user->id])
                : $this->find(null, $token) ?? Cart::query()->create(['token' => (string) Str::uuid()]);
            $cart = $this->lock($cart);

            $item = $cart->items()->where('product_id', $productId)->lockForUpdate()->first()
                ?? $cart->items()->make(['product_id' => $productId, 'quantity' => 0]);
            $total = $item->quantity + $quantity;

            $this->ensureQuantityAllowed($product, $total);
            $item->fill(['quantity' => $total])->save();

            return $this->touchActivity($cart);
        }, 3);
    }

    /**
     * Replace the quantity of a product that is already in the cart.
     */
    public function update(?User $user, ?string $token, int $productId, int $quantity): Cart
    {
        return DB::transaction(function () use ($user, $token, $productId, $quantity): Cart {
            $cart = $this->findOrFail($user, $token);
            $item = $cart->items()->where('product_id', $productId)->lockForUpdate()->firstOrFail();

            $this->ensureQuantityAllowed(Product::query()->public()->findOrFail($productId), $quantity);
            $item->update(['quantity' => $quantity]);

            return $this->touchActivity($cart);
        }, 3);
    }

    public function remove(?User $user, ?string $token, int $productId): Cart
    {
        return DB::transaction(function () use ($user, $token, $productId): Cart {
            $cart = $this->findOrFail($user, $token);
            $cart->items()->where('product_id', $productId)->lockForUpdate()->firstOrFail()->delete();

            return $this->touchActivity($cart);
        }, 3);
    }

    /**
     * Emptying a cart that does not exist is not an error.
     */
    public function clear(?User $user, ?string $token): ?Cart
    {
        return DB::transaction(function () use ($user, $token): ?Cart {
            $cart = $this->find($user, $token);

            if ($cart === null) {
                return null;
            }

            $cart = $this->lock($cart);
            $cart->items()->delete();

            return $this->touchActivity($cart);
        }, 3);
    }

    /**
     * Move the guest cart into the member cart, capping each line, then delete it.
     */
    public function mergeGuestCart(User $user, ?string $token): void
    {
        if ($token === null) {
            return;
        }

        DB::transaction(function () use ($user, $token): void {
            $guestCart = Cart::query()->whereNull('user_id')->where('token', $token)->lockForUpdate()->first();

            if ($guestCart === null) {
                return;
            }

            $guestItems = $guestCart->items()->with('product')->lockForUpdate()->get();

            if ($guestItems->isNotEmpty()) {
                $cart = $this->lock(Cart::query()->firstOrCreate(['user_id' => $user->id]));

                foreach ($guestItems as $guestItem) {
                    $item = $cart->items()->where('product_id', $guestItem->product_id)->lockForUpdate()->first()
                        ?? $cart->items()->make(['product_id' => $guestItem->product_id, 'quantity' => 0]);

                    // An out of stock line is kept, so the member sees it in the cart issues.
                    $cap = $this->maxQuantity($guestItem->product) ?: config('cart.max_quantity_per_item');

                    $item->fill(['quantity' => min($item->quantity + $guestItem->quantity, $cap)])->save();
                }

                $this->touchActivity($cart);
            }

            $guestCart->delete();
        }, 3);
    }

    /**
     * @return int Number of guest carts deleted.
     */
    public function pruneStaleGuestCarts(): int
    {
        $limit = now()->subDays(config('cart.guest_ttl_days'));

        return Cart::query()
            ->whereNull('user_id')
            ->where(fn (Builder $query): Builder => $query
                ->where('last_activity_at', '<', $limit)
                ->orWhere(fn (Builder $query): Builder => $query
                    ->whereNull('last_activity_at')
                    ->where('created_at', '<', $limit)))
            ->delete();
    }

    private function findOrFail(?User $user, ?string $token): Cart
    {
        $cart = $this->find($user, $token) ?? abort(404);

        return $this->lock($cart);
    }

    private function lock(Cart $cart): Cart
    {
        return Cart::query()->lockForUpdate()->findOrFail($cart->getKey());
    }

    private function touchActivity(Cart $cart): Cart
    {
        $cart->update(['last_activity_at' => now()]);

        return $cart;
    }

    private function maxQuantity(Product $product): int
    {
        return min($product->stock, config('cart.max_quantity_per_item'));
    }

    /**
     * @throws InsufficientStockException
     */
    private function ensureQuantityAllowed(Product $product, int $quantity): void
    {
        $available = $this->maxQuantity($product);

        if ($quantity <= $available) {
            return;
        }

        $message = match (true) {
            $available === 0 => 'Sản phẩm đã hết hàng.',
            $quantity > $product->stock => "Chỉ còn {$product->stock} sản phẩm trong kho.",
            default => "Mỗi sản phẩm chỉ được mua tối đa {$available} chiếc.",
        };

        throw new InsufficientStockException($message, $available);
    }

    /**
     * @return array{product_id: int, code: string, message: string, available: int}
     */
    private function issue(CartItem $item, string $code, string $message, int $available): array
    {
        return [
            'product_id' => $item->product_id,
            'code' => $code,
            'message' => $message,
            'available' => $available,
        ];
    }
}
