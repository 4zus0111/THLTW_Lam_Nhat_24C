<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\StoreProductRequest;
use App\Http\Requests\Admin\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->paginate($request->query());

        return ApiResponse::paginated(ProductResource::collection($products), $products, $request);
    }

    public function trashed(Request $request): JsonResponse
    {
        $products = $this->productService->paginate($request->query(), onlyTrashed: true);

        return ApiResponse::paginated(ProductResource::collection($products), $products, $request);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated(), $request->user()?->id);

        return ApiResponse::ok(new ProductResource($product), 'Đã thêm sản phẩm.', 201);
    }

    public function show(Product $product): JsonResponse
    {
        return ApiResponse::ok(new ProductResource($this->productService->load($product)));
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product = $this->productService->update($product, $request->validated());

        return ApiResponse::ok(new ProductResource($product), 'Đã cập nhật sản phẩm.');
    }

    public function toggleStatus(Product $product): JsonResponse
    {
        $product = $this->productService->toggleStatus($product);

        return ApiResponse::ok(new ProductResource($product), 'Đã cập nhật trạng thái sản phẩm.');
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->productService->delete($product);

        return ApiResponse::ok(message: 'Đã xóa sản phẩm.');
    }

    public function restore(int $id): JsonResponse
    {
        $product = $this->productService->restore($id);

        return ApiResponse::ok(new ProductResource($product), 'Đã khôi phục sản phẩm.');
    }

    public function forceDestroy(int $id): JsonResponse
    {
        $this->productService->forceDelete($id);

        return ApiResponse::ok(message: 'Đã xóa vĩnh viễn sản phẩm.');
    }
}
