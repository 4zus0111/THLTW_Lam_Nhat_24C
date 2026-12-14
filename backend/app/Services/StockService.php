<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function increase(Product $product, int $quantity, string $type, ?string $note = null, ?int $userId = null): void
    {
        DB::transaction(function () use ($product, $quantity, $type, $note, $userId): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $lockedProduct->update(['stock' => $lockedProduct->stock + $quantity]);

            StockMovement::query()->create([
                'product_id' => $lockedProduct->getKey(),
                'type' => $type,
                'quantity_change' => $quantity,
                'stock_after' => $lockedProduct->stock,
                'note' => $note,
                'created_by' => $userId,
            ]);
        });
    }
}
