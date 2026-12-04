<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 12), 1), 50);
        $categories = Category::query()
            ->public()
            ->with([
                'parent' => fn ($query) => $query->where('is_active', true),
                'children' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories)->resolve($request),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'last_page' => $categories->lastPage(),
            ],
        ]);
    }

    public function showById(int $id): JsonResponse
    {
        $category = Category::query()
            ->public()
            ->with(['parent', 'children' => fn ($query) => $query->where('is_active', true)])
            ->find($id);

        return $category
            ? response()->json(['success' => true, 'data' => (new CategoryResource($category))->resolve(request())])
            : $this->notFound();
    }

    public function showBySlug(string $slug): JsonResponse
    {
        $category = Category::query()
            ->public()
            ->with(['parent', 'children' => fn ($query) => $query->where('is_active', true)])
            ->where('slug', $slug)
            ->first();

        return $category
            ? response()->json(['success' => true, 'data' => (new CategoryResource($category))->resolve(request())])
            : $this->notFound();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Không tìm thấy danh mục.',
            'code' => 'NOT_FOUND',
            'errors' => null,
            'details' => null,
        ], 404);
    }
}
