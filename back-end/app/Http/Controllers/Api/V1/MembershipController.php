<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipResource;
use App\Http\Responses\ApiResponse;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MembershipController extends Controller
{
    private function assertAdmin(Request $request, Shop $shop): void
    {
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop cannot perform staff operations.');
        $membership = $request->attributes->get('shop_membership');
        abort_unless($membership?->isAdmin(), 403, 'You are not authorized to access this resource.');
    }

    public function index(Request $request, Shop $shop): JsonResponse
    {
        $this->assertAdmin($request, $shop);
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $memberships = $shop->memberships()->with('user')->latest()->paginate($perPage);

        return ApiResponse::success('Shop staff retrieved successfully.', [
            'memberships' => MembershipResource::collection($memberships->items()),
            'pagination' => ['current_page' => $memberships->currentPage(), 'last_page' => $memberships->lastPage(), 'per_page' => $memberships->perPage(), 'total' => $memberships->total()],
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        $this->assertAdmin($request, $shop);
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            // The dashboard asks for the person's email or username instead of a
            // numeric id. user_id stays accepted so older callers keep working.
            'identifier' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in([MembershipRole::ShopAdmin->value, MembershipRole::Technician->value])],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'user_id.exists' => 'No account with that ID.',
        ]);

        $user = $this->resolveUser($data);

        $membership = DB::transaction(function () use ($shop, $request, $data, $user) {
            $shop = Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $existing = $shop->memberships()->where('user_id', $user->id)->first();
            abort_if($existing, 422, 'This user already has a membership in the shop.');
            if ($data['role'] === MembershipRole::ShopAdmin->value) {
                abort_if($shop->memberships()->where('role', MembershipRole::ShopAdmin->value)->where('is_active', true)->exists(), 422, 'The shop already has an active administrator.');
            }

            return $shop->memberships()->create([
                'user_id' => $user->id,
                'role' => $data['role'],
                'is_active' => $data['is_active'] ?? true,
                'invited_by' => $request->user()->id,
                'joined_at' => now(),
            ]);
        });
        $membership->load('user');

        return ApiResponse::success('Staff membership created successfully.', ['membership' => (new MembershipResource($membership))->resolve($request)], 201);
    }

    /**
     * Find the account the membership is for: by numeric id (older clients) or by
     * the email or username the dashboard asks for, using the same email lookup as
     * the technician invitation flow. An unknown identifier is a field error, not
     * a 404, so the form can show it under the input.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function resolveUser(array $data): User
    {
        if (filled($data['user_id'] ?? null)) {
            return User::findOrFail($data['user_id']);
        }

        $identifier = trim((string) ($data['identifier'] ?? ''));

        if ($identifier === '') {
            throw ValidationException::withMessages([
                'identifier' => 'Enter the email or username of an existing account.',
            ]);
        }

        if (str_contains($identifier, '@')) {
            $user = User::where('email', mb_strtolower($identifier))->first();

            throw_unless($user, ValidationException::withMessages([
                'identifier' => 'No account with that email.',
            ]));

            return $user;
        }

        $user = User::where('username', $identifier)->first();

        throw_unless($user, ValidationException::withMessages([
            'identifier' => 'No account with that username.',
        ]));

        return $user;
    }

    public function update(Request $request, Shop $shop, ShopMembership $membership): JsonResponse
    {
        $this->assertAdmin($request, $shop);
        abort_unless($membership->shop_id === $shop->id, 404);
        $data = $request->validate([
            'role' => ['sometimes', Rule::in([MembershipRole::ShopAdmin->value, MembershipRole::Technician->value])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($shop, $membership, $data) {
            $shop = Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
            $newRole = $data['role'] ?? $membership->role->value;
            $newActive = (bool) ($data['is_active'] ?? $membership->is_active);

            if ($membership->isAdmin() && (! $newActive || $newRole !== MembershipRole::ShopAdmin->value)) {
                $hasOtherAdmin = $shop->memberships()
                    ->whereKeyNot($membership->id)
                    ->where('role', MembershipRole::ShopAdmin->value)
                    ->where('is_active', true)
                    ->exists();
                abort_unless($hasOtherAdmin, 422, 'Each shop must have exactly one active administrator.');
            }

            if ($newRole === MembershipRole::ShopAdmin->value && $newActive) {
                $hasOtherAdmin = $shop->memberships()->whereKeyNot($membership->id)->where('role', MembershipRole::ShopAdmin->value)->where('is_active', true)->exists();
                abort_if($hasOtherAdmin, 422, 'The shop already has an active administrator.');
            }
            $membership->update([
                'role' => $data['role'] ?? $membership->role,
                'is_active' => $data['is_active'] ?? $membership->is_active,
            ]);
        });
        $membership->load('user');

        return ApiResponse::success('Membership updated successfully.', ['membership' => (new MembershipResource($membership))->resolve($request)]);
    }
}
