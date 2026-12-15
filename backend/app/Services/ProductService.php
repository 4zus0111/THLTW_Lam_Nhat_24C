<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    private const SORTABLE_COLUMNS = ['created_at', 'name', 'price', 'stock', 'sold_count'];

    public function __construct(private StockService $stockService) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, bool $onlyTrashed = false): LengthAwarePaginator
    {
        $query = Product::query()->with(['category', 'brand', 'images']);
        $sortable = self::SORTABLE_COLUMNS;
        $defaultColumn = 'created_at';

        if ($onlyTrashed) {
            // A trashed product may point to a category or brand that was deleted later.
            $query->onlyTrashed()->with([
                'category' => fn ($relation) => $relation->withTrashed(),
                'brand' => fn ($relation) => $relation->withTrashed(),
            ]);
            $sortable[] = $defaultColumn = 'deleted_at';
        }

        $keyword = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        if ($keyword !== '') {
            $like = '%'.addcslashes($keyword, '%_\\').'%';
            $query->where(fn (Builder $builder): Builder => $builder
                ->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('short_description', 'like', $like));
        }

        foreach (['category_id', 'brand_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, (int) $filters[$column]);
            }
        }

        foreach (['is_active', 'is_featured'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, filter_var($filters[$column], FILTER_VALIDATE_BOOLEAN));
            }
        }

        $sort = is_string($filters['sort'] ?? null) ? $filters['sort'] : '-'.$defaultColumn;
        $column = ltrim($sort, '-');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        if (! in_array($column, $sortable, true)) {
            [$column, $direction] = [$defaultColumn, 'desc'];
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 12), 1), 100);

        return $query->orderBy($column, $direction)->orderByDesc('id')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $userId): Product
    {
        return DB::transaction(function () use ($data, $userId): Product {
            $images = $data['images'] ?? [];
            $initialStock = (int) ($data['stock'] ?? 0);
            unset($data['images'], $data['stock']);

            $data['slug'] = ($data['slug'] ?? null) ?: Product::uniqueSlug($data['name']);

            $product = Product::query()->create($data);
            $this->replaceImages($product, $images);

            if ($initialStock > 0) {
                $this->stockService->increase($product, $initialStock, 'import', 'Initial stock', $userId);
            }

            return $this->load($product->refresh());
        });
    }

    /**
     * Stock is read-only here: it only changes through StockService.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $removedPaths = [];

        DB::transaction(function () use ($product, $data, &$removedPaths): void {
            $hasImages = array_key_exists('images', $data);
            $images = $data['images'] ?? [];
            unset($data['images'], $data['stock']);

            if (empty($data['slug'])) {
                unset($data['slug']);
            }

            $product->update($data);

            if ($hasImages) {
                $oldPaths = $product->images()->pluck('path')->all();
                $this->replaceImages($product, $images);
                $removedPaths = array_diff($oldPaths, array_column($images, 'path'));
            }
        });

        $this->deleteUnusedFiles($removedPaths);

        return $this->load($product->refresh());
    }

    public function toggleStatus(Product $product): Product
    {
        $product->update(['is_active' => ! $product->is_active]);

        return $this->load($product);
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if (DB::table('order_items')->where('product_id', $product->getKey())->exists()) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    'Sản phẩm đã có trong đơn hàng, không thể xóa. Bạn có thể ẩn sản phẩm này.',
                    409,
                );
            }

            DB::table('cart_items')->where('product_id', $product->getKey())->delete();
            DB::table('wishlist_items')->where('product_id', $product->getKey())->delete();
            $product->delete();
        });
    }

    public function restore(int $id): Product
    {
        return DB::transaction(function () use ($id): Product {
            $product = Product::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if (! $product->category()->exists()) {
                throw new BusinessException(
                    'PARENT_DELETED',
                    'Danh mục của sản phẩm đã bị xóa, không thể khôi phục.',
                    409,
                );
            }

            if ($product->brand_id !== null && ! $product->brand()->exists()) {
                throw new BusinessException(
                    'PARENT_DELETED',
                    'Thương hiệu của sản phẩm đã bị xóa, không thể khôi phục.',
                    409,
                );
            }

            $product->restore();

            return $this->load($product);
        });
    }

    /**
     * Only trashed products without order or stock history can be removed for good.
     */
    public function forceDelete(int $id): void
    {
        $paths = DB::transaction(function () use ($id): array {
            $product = Product::onlyTrashed()->lockForUpdate()->findOrFail($id);

            foreach (['order_items', 'stock_movements', 'stock_document_items'] as $table) {
                if (DB::table($table)->where('product_id', $id)->exists()) {
                    throw new BusinessException(
                        'RESOURCE_IN_USE',
                        'Sản phẩm đã có lịch sử đơn hàng hoặc kho, không thể xóa vĩnh viễn.',
                        409,
                    );
                }
            }

            $paths = $product->images()->pluck('path')->all();

            // Images, cart items, wishlist items and reviews are removed by cascading foreign keys.
            $product->forceDelete();

            return $paths;
        });

        $this->deleteUnusedFiles($paths);
    }

    public function load(Product $product): Product
    {
        return $product->load(['category', 'brand', 'images']);
    }

    /**
     * Exactly one image is primary; the first one is used when none is marked.
     *
     * @param  array<int, array<string, mixed>>  $images
     */
    private function replaceImages(Product $product, array $images): void
    {
        $images = array_values($images);
        $primaryIndex = 0;

        foreach ($images as $index => $image) {
            if (filter_var($image['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $primaryIndex = $index;
            }
        }

        $product->images()->delete();

        foreach ($images as $index => $image) {
            $product->images()->create([
                'path' => $image['path'],
                'alt' => $image['alt'] ?? null,
                'sort_order' => $image['sort_order'] ?? $index,
                'is_primary' => $index === $primaryIndex,
            ]);
        }
    }

    /**
     * Only files under uploads/ that no product image references are removed.
     *
     * @param  array<int, string>  $paths
     */
    private function deleteUnusedFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
                continue;
            }

            if (! ProductImage::query()->where('path', $path)->exists()) {
                Storage::disk(config('filesystems.default'))->delete($path);
            }
        }
    }
}
