<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\MembershipResource;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register(
            $request->validated()
        );

        return ApiResponse::success('Registration successful.', [
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->validated()
        );

        return ApiResponse::success('Login successful.', [
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return ApiResponse::success('Logout successful.');
    }

    public function logoutFromAllDevices(Request $request): JsonResponse
    {
        $this->authService->logoutFromAllDevices($request->user());

        return ApiResponse::success('Logged out from all devices successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $memberships = $user->activeShopMemberships()->with('shop')->latest()->get();
        $applications = $user->shopMemberships()->with('shop')->latest()->get()
            ->filter(fn ($membership) => ! $membership->is_active);

        return ApiResponse::success('Authenticated user retrieved successfully.', [
            'user' => (new UserResource($user))->resolve($request),
            'memberships' => MembershipResource::collection($memberships)->resolve($request),
            'applications' => MembershipResource::collection($applications)->resolve($request),
        ]);
    }
}
