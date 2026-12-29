<?php

namespace App\Http\Resources;

use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PromotionPreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Promotion $promotion */
        $promotion = $this->resource['promotion'];

        return [
            'code' => $promotion->code,
            'name' => $promotion->name,
            'type' => $promotion->type?->value,
            'type_label' => $promotion->type?->label(),
            'value' => $promotion->value,
            'subtotal' => $this->resource['subtotal'],
            'discount_total' => $this->resource['discount_total'],
            'shipping_fee' => $this->resource['shipping_fee'],
            'grand_total' => $this->resource['grand_total'],
        ];
    }
}
