<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RepairStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Http\Responses\ApiResponse;
use App\Models\RepairOrder;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function store(Request $request, RepairOrder $repairOrder): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_unless($repairOrder->customer_id === $request->user()->id, 403, 'You can only review your own repair orders.');
        abort_unless($repairOrder->current_status === RepairStatus::Delivered, 422, 'A review can only be submitted after delivery.');
        $review = DB::transaction(function () use ($repairOrder, $request, $data) {
            $repairOrder = RepairOrder::whereKey($repairOrder->id)->lockForUpdate()->firstOrFail();
            abort_if($repairOrder->review()->exists(), 422, 'A review has already been submitted for this repair order.');

            return $repairOrder->review()->create([
                'customer_id' => $request->user()->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]);
        });

        return ApiResponse::success('Review submitted successfully.', ['review' => (new ReviewResource($review))->resolve($request)], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $reviews = Review::whereIn(
            'repair_order_id',
            $request->user()->customerRepairOrders()->select('id')
        )->with('repairOrder')->latest()->paginate($perPage);

        return ApiResponse::success('Reviews retrieved successfully.', [
            'reviews' => ReviewResource::collection($reviews->items()),
            'pagination' => ['current_page' => $reviews->currentPage(), 'last_page' => $reviews->lastPage(), 'per_page' => $reviews->perPage(), 'total' => $reviews->total()],
        ]);
    }
}
