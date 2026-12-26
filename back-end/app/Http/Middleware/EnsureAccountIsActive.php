<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A token issued before the account was switched off must stop working.
 * Login already refuses inactive accounts, but an existing Sanctum token
 * would otherwise keep full access until it was deleted by hand.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && array_key_exists('is_active', $user->getAttributes())
            && ! (bool) $user->is_active
        ) {
            $user->tokens()->delete();

            return ApiResponse::error(
                'Your account is currently unavailable. This account is inactive.',
                403,
            );
        }

        return $next($request);
    }
}
