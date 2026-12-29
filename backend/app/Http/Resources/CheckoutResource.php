<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order' => (new OrderResource($this->resource['order']))->resolve($request),
            'payment_instructions' => $this->resource['payment_instructions'],
        ];
    }
}
