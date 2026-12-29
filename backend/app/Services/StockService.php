<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function increase(
        Product $product,
        int $quantity,
        StockMovementType|string $type,
        ?string $note = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): void {
        $this->adjust($product, $quantity, $type, $note, $userId, $reference);
    }

    public function decrease(
        Product $product,
        int $quantity,
        StockMovementType|string $type,
        ?string $note = null,
        ?int $userId = null,
        ?Model $reference = null,
    ): void {
        $this->adjust($product, -$quantity, $type, $note, $userId, $reference);
    }

    private function adjust(
        Product $product,
        int $delta,
        StockMovementType|string $type,
        ?string $note,
        ?int $userId,
        ?Model $reference,
    ): void {
        DB::transaction(function () use ($product, $delta, $type, $note, $userId, $reference): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $nextStock = $lockedProduct->stock + $delta;

            if ($nextStock < 0) {
                throw new InsufficientStockException(
                    "Sản phẩm {$lockedProduct->name} không đủ tồn kho.",
                    $lockedProduct->stock,
                );
            }

            $lockedProduct->update(['stock' => $nextStock]);

            StockMovement::query()->create([
                'product_id' => $lockedProduct->getKey(),
                'type' => $type instanceof StockMovementType ? $type->value : $type,
                'quantity_change' => $delta,
                'stock_after' => $nextStock,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => $userId,
            ]);
        });
    }
}
