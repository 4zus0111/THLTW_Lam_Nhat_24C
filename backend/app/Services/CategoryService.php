<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    private const SORTABLE_COLUMNS = ['sort_order', 'name', 'created_at', 'id'];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, bool $onlyTrashed = false): LengthAwarePaginator
    {
        $query = Category::query()
            ->with(['parent'])
            ->withCount(['products', 'children']);
        $sortable = self::SORTABLE_COLUMNS;
        $defaultSort = 'sort_order';

        if ($onlyTrashed) {
            $query->onlyTrashed()->with([
                'parent' => fn ($relation) => $relation->withTrashed(),
            ]);
            $sortable[] = 'deleted_at';
            $defaultSort = '-deleted_at';
        }

        $keyword = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        if ($keyword !== '') {
            $like = '%'.addcslashes($keyword, '%_\\').'%';
            $query->where(fn (Builder $builder): Builder => $builder
                ->where('name', 'like', $like)
                ->orWhere('description', 'like', $like));
        }

        if (filled($filters['parent_id'] ?? null)) {
            if (in_array($filters['parent_id'], ['root', 'null'], true)) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', (int) $filters['parent_id']);
            }
        }

        foreach (['is_active', 'is_featured'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, filter_var($filters[$column], FILTER_VALIDATE_BOOLEAN));
            }
        }

        $sort = is_string($filters['sort'] ?? null) ? $filters['sort'] : $defaultSort;
        $column = ltrim($sort, '-');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        if (! in_array($column, $sortable, true)) {
            $column = ltrim($defaultSort, '-');
            $direction = str_starts_with($defaultSort, '-') ? 'desc' : 'asc';
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 12), 1), 100);

        return $query->orderBy($column, $direction)->orderBy('name')->orderBy('id')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category
    {
        $data['slug'] = ($data['slug'] ?? null) ?: Category::uniqueSlug($data['name']);

        $category = Category::query()->create($data);

        return $this->load($category->refresh());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        $category->update($data);

        return $this->load($category->refresh());
    }

    public function toggleStatus(Category $category): Category
    {
        $category->update(['is_active' => ! $category->is_active]);

        return $this->load($category);
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            Category::query()->lockForUpdate()->findOrFail($category->getKey());

            $childrenCount = $category->children()->count();
            if ($childrenCount > 0) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    "Danh mục còn {$childrenCount} danh mục con, không thể xóa.",
                    409,
                );
            }

            $productsCount = $category->products()->count();
            if ($productsCount > 0) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    "Danh mục còn {$productsCount} sản phẩm, không thể xóa.",
                    409,
                );
            }

            $category->delete();
        });
    }

    public function restore(int $id): Category
    {
        return DB::transaction(function () use ($id): Category {
            $category = Category::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if ($category->parent_id !== null && ! $category->parent()->exists()) {
                throw new BusinessException(
                    'PARENT_DELETED',
                    'Danh mục cha đã bị xóa, không thể khôi phục.',
                    409,
                );
            }

            $category->restore();

            return $this->load($category);
        });
    }

    public function forceDelete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $category = Category::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if (Category::withTrashed()->where('parent_id', $id)->exists() || Product::withTrashed()->where('category_id', $id)->exists()) {
                throw new BusinessException(
                    'RESOURCE_IN_USE',
                    'Danh mục đã có danh mục con hoặc sản phẩm liên kết, không thể xóa vĩnh viễn.',
                    409,
                );
            }

            $category->forceDelete();
        });
    }

    public function load(Category $category): Category
    {
        return $category->load(['parent', 'children'])->loadCount(['products', 'children']);
    }
}
