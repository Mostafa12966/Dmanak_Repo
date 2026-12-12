<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isSuperAdmin = $user
            && array_key_exists('is_super_admin', $user->getAttributes())
            && (bool) $user->is_super_admin;

        if (! $isSuperAdmin) {
            return ApiResponse::error(
                'You are not authorized to access this resource.',
                403,
            );
        }

        return $next($request);
    }
}
