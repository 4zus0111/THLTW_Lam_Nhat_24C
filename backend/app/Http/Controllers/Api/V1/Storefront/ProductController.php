<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 12), 1), 50);

        $query = Product::query()
            ->public()
            ->with(['category', 'brand', 'images']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->integer('brand_id'));
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        $keyword = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));
        if ($keyword !== '') {
            $query->where(function (Builder $builder) use ($keyword): void {
                $like = '%'.$keyword.'%';
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('short_description', 'like', $like);
            });
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC')->orderByDesc('id'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC')->orderByDesc('id'),
            'best_selling' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products)->resolve($request),
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ]);
    }

    public function showById(int $id): JsonResponse
    {
        $product = Product::query()
            ->public()
            ->with(['category', 'brand', 'images'])
            ->find($id);

        return $product
            ? response()->json(['success' => true, 'data' => (new ProductResource($product))->resolve(request())])
            : $this->notFound();
    }

    public function showBySlug(string $slug): JsonResponse
    {
        $product = Product::query()
            ->public()
            ->with(['category', 'brand', 'images'])
            ->where('slug', $slug)
            ->first();

        return $product
            ? response()->json(['success' => true, 'data' => (new ProductResource($product))->resolve(request())])
            : $this->notFound();
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Không tìm thấy sản phẩm.',
            'code' => 'NOT_FOUND',
            'errors' => null,
            'details' => null,
        ], 404);
    }
}
