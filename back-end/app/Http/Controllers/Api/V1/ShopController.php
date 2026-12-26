<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ShopRegistrationRequest;
use App\Http\Resources\PublicShopApplicationResource;
use App\Http\Resources\ShopResource;
use App\Http\Responses\ApiResponse;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function register(ShopRegistrationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $shop = DB::transaction(function () use ($data) {
            $baseUsername = $data['owner_username'] ?? Str::slug(Str::before($data['owner_email'], '@'), '_');
            $username = $baseUsername;
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername.$suffix++;
            }

            $owner = User::create([
                'name' => $data['owner_name'],
                'username' => $username,
                'email' => $data['owner_email'],
                'phone' => $data['owner_phone'] ?? null,
                'password' => $data['password'],
            ]);

            $shop = Shop::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'status' => ShopStatus::Pending,
            ]);
            $shop->memberships()->create([
                'user_id' => $owner->id,
                'role' => MembershipRole::ShopAdmin,
                'is_active' => false,
                'joined_at' => now(),
            ]);

            return $shop;
        });

        return ApiResponse::success('Shop registration submitted for approval.', [
            'shop' => (new ShopResource($shop))->resolve($request),
            'application_status' => 'pending',
            'owner_email' => $shop->memberships()->with('user')->first()?->user?->email,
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

    public function applicationStatus(Request $request, Shop $shop): JsonResponse
    {
        // Public and keyed by a guessable id: return only what the applicant
        // needs to read their own decision, never the shop's contact details
        // or the reviewing admin's id.
        return ApiResponse::success('Shop application status retrieved successfully.', [
            'shop' => (new PublicShopApplicationResource($shop))->resolve($request),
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
        DB::transaction(function () use ($shop, $request) {
            $shop = Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $activeAdmin = $shop->memberships()
                ->where('role', MembershipRole::ShopAdmin->value)
                ->where('is_active', true)
                ->exists();
            abort_if($activeAdmin, 422, 'The shop already has an active administrator.');

            $admin = $shop->memberships()
                ->where('role', MembershipRole::ShopAdmin->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();
            abort_unless($admin, 422, 'The shop application owner membership was not found.');
            $admin->update(['is_active' => true, 'joined_at' => $admin->joined_at ?? now()]);

            $shop->forceFill([
                'status' => ShopStatus::Approved,
                'rejection_reason' => null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();
        });
        $shop->refresh();

        return ApiResponse::success('Shop approved successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function reject(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Pending, 422, 'Only pending shop applications can be rejected.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($shop, $request, $data) {
            $shop = Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $shop->memberships()->update(['is_active' => false]);
            $shop->forceFill([
                'status' => ShopStatus::Rejected,
                'rejection_reason' => $data['reason'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();
        });
        $shop->refresh();

        return ApiResponse::success('Shop rejected successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function suspend(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Approved, 422, 'Only approved shops can be suspended.');
        DB::transaction(function () use ($shop, $request) {
            $shop = Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $shop->forceFill(['status' => ShopStatus::Suspended, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
        });
        $shop->refresh();

        return ApiResponse::success('Shop suspended successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }

    public function reactivate(Request $request, Shop $shop): JsonResponse
    {
        abort_unless($shop->status === ShopStatus::Suspended, 422, 'Only suspended shops can be reactivated.');
        $shop->forceFill(['status' => ShopStatus::Approved, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();
        $shop->refresh();

        return ApiResponse::success('Shop reactivated successfully.', ['shop' => (new ShopResource($shop))->resolve($request)]);
    }
}
