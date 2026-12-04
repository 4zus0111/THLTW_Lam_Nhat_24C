<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 12), 1), 50);
        $brands = Brand::query()
            ->public()
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => BrandResource::collection($brands)->resolve($request),
            'meta' => [
                'current_page' => $brands->currentPage(),
                'per_page' => $brands->perPage(),
                'total' => $brands->total(),
                'last_page' => $brands->lastPage(),
            ],
        ]);
    }

    public function showById(int $id): JsonResponse
    {
        $brand = Brand::query()->public()->find($id);

        return $brand
            ? response()->json(['success' => true, 'data' => (new BrandResource($brand))->resolve(request())])
            : $this->notFound();
    }

    public function showBySlug(string $slug): JsonResponse
    {
        $brand = Brand::query()->public()->where('slug', $slug)->first();

        return $brand
            ? response()->json(['success' => true, 'data' => (new BrandResource($brand))->resolve(request())])
            : $this->notFound();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Không tìm thấy thương hiệu.',
            'code' => 'NOT_FOUND',
            'errors' => null,
            'details' => null,
        ], 404);
    }
}
