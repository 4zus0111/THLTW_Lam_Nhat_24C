<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Category\StoreCategoryRequest;
use App\Http\Requests\Admin\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categoryService) {}

    public function index(Request $request): JsonResponse
    {
        $categories = $this->categoryService->paginate($request->query());

        return ApiResponse::paginated(CategoryResource::collection($categories), $categories, $request);
    }

    public function trashed(Request $request): JsonResponse
    {
        $categories = $this->categoryService->paginate($request->query(), onlyTrashed: true);

        return ApiResponse::paginated(CategoryResource::collection($categories), $categories, $request);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create($request->validated());

        return ApiResponse::ok(new CategoryResource($category), 'Đã thêm danh mục.', 201);
    }

    public function show(Category $category): JsonResponse
    {
        return ApiResponse::ok(new CategoryResource($this->categoryService->load($category)));
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category = $this->categoryService->update($category, $request->validated());

        return ApiResponse::ok(new CategoryResource($category), 'Đã cập nhật danh mục.');
    }

    public function toggleStatus(Category $category): JsonResponse
    {
        $category = $this->categoryService->toggleStatus($category);

        return ApiResponse::ok(new CategoryResource($category), 'Đã cập nhật trạng thái danh mục.');
    }

    public function destroy(Category $category): JsonResponse
    {
        $this->categoryService->delete($category);

        return ApiResponse::ok(message: 'Đã xóa danh mục.');
    }

    public function restore(int $id): JsonResponse
    {
        $category = $this->categoryService->restore($id);

        return ApiResponse::ok(new CategoryResource($category), 'Đã khôi phục danh mục.');
    }

    public function forceDestroy(int $id): JsonResponse
    {
        $this->categoryService->forceDelete($id);

        return ApiResponse::ok(message: 'Đã xóa vĩnh viễn danh mục.');
    }
}
