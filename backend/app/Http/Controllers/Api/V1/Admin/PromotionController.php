<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Promotion\StorePromotionRequest;
use App\Http\Requests\Admin\Promotion\UpdatePromotionRequest;
use App\Http\Resources\PromotionResource;
use App\Models\Promotion;
use App\Services\PromotionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function __construct(private PromotionService $promotionService) {}

    public function index(Request $request): JsonResponse
    {
        $promotions = $this->promotionService->paginate($request->query());

        return ApiResponse::paginated(PromotionResource::collection($promotions), $promotions, $request);
    }

    public function store(StorePromotionRequest $request): JsonResponse
    {
        $promotion = $this->promotionService->create($request->validated());

        return ApiResponse::ok(new PromotionResource($promotion), 'Đã thêm mã giảm giá.', 201);
    }

    public function show(Promotion $promotion): JsonResponse
    {
        return ApiResponse::ok(new PromotionResource($promotion));
    }

    public function update(UpdatePromotionRequest $request, Promotion $promotion): JsonResponse
    {
        $promotion = $this->promotionService->update($promotion, $request->validated());

        return ApiResponse::ok(new PromotionResource($promotion), 'Đã cập nhật mã giảm giá.');
    }

    public function toggleStatus(Promotion $promotion): JsonResponse
    {
        $promotion = $this->promotionService->toggleStatus($promotion);

        return ApiResponse::ok(new PromotionResource($promotion), 'Đã cập nhật trạng thái mã giảm giá.');
    }

    public function destroy(Promotion $promotion): JsonResponse
    {
        $this->promotionService->delete($promotion);

        return ApiResponse::ok(message: 'Đã xóa mã giảm giá.');
    }
}
