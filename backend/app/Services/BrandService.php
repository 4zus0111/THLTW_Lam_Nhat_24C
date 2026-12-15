<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class BrandService
{
    private const SORTABLE_COLUMNS = ['created_at', 'name', 'id'];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, bool $onlyTrashed = false): LengthAwarePaginator
    {
        $query = Brand::query()->withCount('products');
        $sortable = self::SORTABLE_COLUMNS;
        $defaultColumn = 'created_at';

        if ($onlyTrashed) {
            $query->onlyTrashed();
            $sortable[] = $defaultColumn = 'deleted_at';
        }

        $keyword = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        if ($keyword !== '') {
            $like = '%'.addcslashes($keyword, '%_\\').'%';
            $query->where(fn (Builder $builder): Builder => $builder
                ->where('name', 'like', $like)
                ->orWhere('description', 'like', $like));
        }

        if (filled($filters['is_active'] ?? null)) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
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
    public function create(array $data): Brand
    {
        $data['slug'] = ($data['slug'] ?? null) ?: Brand::uniqueSlug($data['name']);

        $brand = Brand::query()->create($data);

        return $this->load($brand->refresh());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Brand $brand, array $data): Brand
    {
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        $brand->update($data);

        return $this->load($brand->refresh());
    }

    public function toggleStatus(Brand $brand): Brand
    {
        $brand->update(['is_active' => ! $brand->is_active]);

        return $this->load($brand);
    }

    public function delete(Brand $brand): void
    {
        DB::transaction(function () use ($brand): void {
            Brand::query()->lockForUpdate()->findOrFail($brand->getKey());

            $productsCount = $brand->products()->count();
            if ($productsCount > 0) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    "Thương hiệu còn {$productsCount} sản phẩm, không thể xóa.",
                    409,
                );
            }

            $brand->delete();
        });
    }

    public function restore(int $id): Brand
    {
        return DB::transaction(function () use ($id): Brand {
            $brand = Brand::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $brand->restore();

            return $this->load($brand);
        });
    }

    public function forceDelete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $brand = Brand::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if (Product::withTrashed()->where('brand_id', $id)->exists()) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    'Thương hiệu đã có sản phẩm liên kết, không thể xóa vĩnh viễn.',
                    409,
                );
            }

            $brand->forceDelete();
        });
    }

    public function load(Brand $brand): Brand
    {
        return $brand->loadCount('products');
    }
}
