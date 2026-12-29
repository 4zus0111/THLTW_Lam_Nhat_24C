<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps one line of a CartSummary.
 */
class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $item = $this->resource['item'];
        $product = $item->product;
        $image = $product->images->first();

        return [
            'product_id' => $item->product_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'primary_image' => $image ? ['path' => $image->path, 'alt' => $image->alt] : null,
            'price' => $product->price,
            'sale_price' => $product->sale_price,
            'effective_price' => $product->effective_price,
            'discount_percent' => $product->discount_percent,
            'quantity' => $item->quantity,
            'max_quantity' => $this->resource['max_quantity'],
            'available' => $this->resource['available'],
            'line_total' => $this->resource['line_total'],
        ];
    }
}
