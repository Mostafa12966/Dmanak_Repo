<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Shop;
use App\Models\TechnicianInvitation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TechnicianInvitationController extends Controller
{
    public function invite(Request $request, Shop $shop): JsonResponse
    {
        $membership = $request->attributes->get('shop_membership');
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop cannot invite technicians.');
        abort_unless($membership?->isAdmin(), 403, 'Only Shop Admins can invite technicians.');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'username' => ['nullable', 'string', 'max:50'],
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));
        $data['name'] = trim($data['name']);

        abort_if(User::where('email', $data['email'])->exists(), 409, 'A user account already uses this email.');
        if (! empty($data['username'])) {
            abort_if(User::where('username', trim($data['username']))->exists(), 409, 'This username is already taken.');
        }

        abort_if(
            $shop->technicianInvitations()
                ->where('email', $data['email'])
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->exists(),
            409,
            'An active invitation already exists for this email.'
        );

        $plainToken = Str::random(48);
        $invitation = DB::transaction(function () use ($shop, $membership, $data, $plainToken) {
            return $shop->technicianInvitations()->create([
                'invited_by' => $membership->user_id,
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'] ? trim($data['username']) : null,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addHours(48),
            ]);
        });

        return ApiResponse::success('Technician invitation created successfully.', [
            'invitation' => [
                'id' => $invitation->id,
                'name' => $invitation->name,
                'email' => $invitation->email,
                'expires_at' => $invitation->expires_at,
            ],
            'activation_token' => $plainToken,
            'activation_url' => rtrim((string) env('FRONTEND_URL', 'http://127.0.0.1:5173'), '/').'/activate-technician/'.$plainToken,
        ], 201);
    }

    public function activate(Request $request, string $token): JsonResponse
    {
        $tokenHash = hash('sha256', $token);
        $invitation = TechnicianInvitation::with('shop')->where('token_hash', $tokenHash)->first();
        abort_unless($invitation, 404, 'The invitation is invalid.');
        abort_if($invitation->accepted_at !== null, 409, 'This invitation has already been used.');
        abort_if($invitation->revoked_at !== null, 409, 'This invitation has been revoked.');
        abort_if($invitation->expires_at->isPast(), 410, 'This invitation has expired.');
        abort_unless($invitation->shop->status === ShopStatus::Approved, 403, 'This shop is not approved.');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'username' => ['nullable', 'string', 'max:50'],
        ]);

        $username = $data['username'] ?? $invitation->username;
        if (! $username) {
            $username = Str::slug(Str::before($invitation->email, '@'), '_');
        }

        $baseUsername = $username;
        $suffix = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername.$suffix++;
        }

        $result = DB::transaction(function () use ($invitation, $data, $username) {
            abort_if(User::where('email', $invitation->email)->exists(), 409, 'A user account already uses this email.');
            if (! $username) {
                throw ValidationException::withMessages(['username' => ['Username is required.']]);
            }

            $user = User::create([
                'name' => $invitation->name,
                'username' => $username,
                'email' => $invitation->email,
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $invitation->shop->memberships()->create([
                'user_id' => $user->id,
                'role' => MembershipRole::Technician,
                'is_active' => true,
                'invited_by' => $invitation->invited_by,
                'joined_at' => now(),
            ]);
            $invitation->forceFill(['accepted_at' => now()])->save();

            $token = $user->createToken('Dmanak Technician Web')->plainTextToken;

            return [$user, $token];
        });

        [$user, $token] = $result;

        return ApiResponse::success('Technician invitation activated successfully.', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'is_super_admin' => false,
                'is_active' => true,
            ],
            'token' => $token,
        ]);
    }
}
