<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Brand\StoreBrandRequest;
use App\Http\Requests\Admin\Brand\UpdateBrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Services\BrandService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private BrandService $brandService) {}

    public function index(Request $request): JsonResponse
    {
        $brands = $this->brandService->paginate($request->query());

        return ApiResponse::paginated(BrandResource::collection($brands), $brands, $request);
    }

    public function trashed(Request $request): JsonResponse
    {
        $brands = $this->brandService->paginate($request->query(), onlyTrashed: true);

        return ApiResponse::paginated(BrandResource::collection($brands), $brands, $request);
    }

    public function store(StoreBrandRequest $request): JsonResponse
    {
        $brand = $this->brandService->create($request->validated());

        return ApiResponse::ok(new BrandResource($brand), 'Đã thêm thương hiệu.', 201);
    }

    public function show(Brand $brand): JsonResponse
    {
        return ApiResponse::ok(new BrandResource($this->brandService->load($brand)));
    }

    public function update(UpdateBrandRequest $request, Brand $brand): JsonResponse
    {
        $brand = $this->brandService->update($brand, $request->validated());

        return ApiResponse::ok(new BrandResource($brand), 'Đã cập nhật thương hiệu.');
    }

    public function toggleStatus(Brand $brand): JsonResponse
    {
        $brand = $this->brandService->toggleStatus($brand);

        return ApiResponse::ok(new BrandResource($brand), 'Đã cập nhật trạng thái thương hiệu.');
    }

    public function destroy(Brand $brand): JsonResponse
    {
        $this->brandService->delete($brand);

        return ApiResponse::ok(message: 'Đã xóa thương hiệu.');
    }

    public function restore(int $id): JsonResponse
    {
        $brand = $this->brandService->restore($id);

        return ApiResponse::ok(new BrandResource($brand), 'Đã khôi phục thương hiệu.');
    }

    public function forceDestroy(int $id): JsonResponse
    {
        $this->brandService->forceDelete($id);

        return ApiResponse::ok(message: 'Đã xóa vĩnh viễn thương hiệu.');
    }
}
