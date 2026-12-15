<?php

namespace App\Http\Resources;

use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'brand_id' => $this->brand_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'effective_price' => $this->effective_price,
            'discount_percent' => $this->discount_percent,
            'stock' => $this->stock,
            'in_stock' => $this->stock > 0,
            'low_stock_threshold' => $this->low_stock_threshold,
            'warranty_months' => $this->warranty_months,
            'specifications' => $this->specifications ?? [],
            'is_featured' => $this->is_featured,
            'is_active' => $this->is_active,
            'sold_count' => $this->sold_count,
            'rating_avg' => $this->rating_avg,
            'rating_count' => $this->rating_count,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'brand' => $this->whenLoaded('brand', fn (): ?array => $this->brand ? [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
                'logo' => $this->brand->logo,
            ] : null),
            'primary_image' => $this->whenLoaded('images', function (): ?array {
                $image = $this->images->firstWhere('is_primary', true) ?? $this->images->first();

                return $image ? $this->formatImage($image) : null;
            }),
            'images' => $this->whenLoaded('images', fn (): array => $this->images
                ->map(fn (ProductImage $image): array => $this->formatImage($image))
                ->values()
                ->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->when($this->resource->trashed(), fn (): string => $this->deleted_at->toIso8601String()),
        ];
    }

    private function formatImage(ProductImage $image): array
    {
        return [
            'id' => $image->id,
            'path' => $image->path,
            'alt' => $image->alt,
            'sort_order' => $image->sort_order,
            'is_primary' => $image->is_primary,
        ];
    }
}
