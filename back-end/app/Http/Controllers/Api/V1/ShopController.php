<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ShopResource;
use App\Http\Responses\ApiResponse;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
        ]);
        $shop = DB::transaction(function () use ($request, $data) {
            $shop = Shop::create([...$data, 'status' => ShopStatus::Pending]);
            $shop->memberships()->create([
                'user_id' => $request->user()->id,
                'role' => MembershipRole::ShopAdmin,
                'is_active' => true,
                'joined_at' => now(),
            ]);

            return $shop;
        });

        return ApiResponse::success('Shop registration submitted for approval.', [
            'shop' => (new ShopResource($shop))->resolve($request),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Shop::query();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $shops = $query->latest()->paginate($perPage);

        return ApiResponse::success('Shops retrieved successfully.', [
            'shops' => ShopResource::collection($shops->items()),
            'pagination' => [
                'current_page' => $shops->currentPage(),
                'last_page' => $shops->lastPage(),
                'per_page' => $shops->perPage(),
                'total' => $shops->total(),
            ],
        ]);
    }

    public function pending(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $shops = Shop::where('status', ShopStatus::Pending)->latest()->paginate($perPage);

        return ApiResponse::success('Pending shop applications retrieved successfully.', [
            'shops' => ShopResource::collection($shops->items()),
            'pagination' => ['current_page' => $shops->currentPage(), 'last_page' => $shops->lastPage(), 'per_page' => $shops->perPage(), 'total' => $shops->total()],
        ]);
    }

    public function show(Request $request, Shop $shop): JsonResponse
    {
        return ApiResponse::success('Shop retrieved successfully.', [
            'shop' => (new ShopResource($shop))->resolve($request),
        ]);
    }

    public function update(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop cannot perform staff operations.');
        $membership = $request->attributes->get('shop_membership');
        abort_unless($membership?->isAdmin(), 403, 'You are not authorized to access this resource.');
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'string', 'max:500'],
        ]);
        $shop->update($data);

        return ApiResponse::success('Shop updated successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function approve(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Pending, 422, 'Only pending shop applications can be approved.');
        $shop->forceFill([
            'status' => ShopStatus::Approved,
            'rejection_reason' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return ApiResponse::success('Shop approved successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function reject(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Pending, 422, 'Only pending shop applications can be rejected.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $shop->forceFill([
            'status' => ShopStatus::Rejected,
            'rejection_reason' => $data['reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return ApiResponse::success('Shop rejected successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function suspend(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Approved, 422, 'Only approved shops can be suspended.');
        $shop->forceFill(['status' => ShopStatus::Suspended, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();

        return ApiResponse::success('Shop suspended successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function reactivate(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Suspended, 422, 'Only suspended shops can be reactivated.');
        $shop->forceFill(['status' => ShopStatus::Approved, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();

        return ApiResponse::success('Shop reactivated successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }
}
