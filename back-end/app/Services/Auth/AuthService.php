<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function register(array $data): array
    {
        $username = $data['username'] ?? null;
        if ($username === null) {
            $baseUsername = Str::slug(Str::before($data['email'], '@'), '_');
            $username = $baseUsername;
            $suffix = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername.$suffix++;
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'username' => $username,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);

        $token = $user->createToken(
            $data['device_name'] ?? 'auth-token'
        )->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (
            ! $user ||
            ! Hash::check($credentials['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (
            array_key_exists('is_active', $user->getAttributes())
            && ! (bool) $user->is_active
        ) {
            throw ValidationException::withMessages([
                'email' => ['Your account is currently unavailable. This account is inactive.'],
            ]);
        }

        $token = $user->createToken(
            $credentials['device_name'] ?? 'auth-token'
        )->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    public function logoutFromAllDevices(User $user): void
    {
        $user->tokens()->delete();
    }
}
