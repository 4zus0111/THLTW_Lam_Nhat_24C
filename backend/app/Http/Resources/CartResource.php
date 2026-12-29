<?php

namespace App\Http\Resources;

use App\Support\CartSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CartSummary
 */
class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'items' => array_map(
                fn (array $line): array => (new CartItemResource($line))->resolve($request),
                $this->lines,
            ),
            'issues' => $this->issues,
            'subtotal' => $this->subtotal,
            'item_count' => $this->itemCount,
        ];
    }
}
