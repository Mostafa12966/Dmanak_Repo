<?php

namespace App\Http\Middleware;

use App\Authorization\ShopAuthorizationContext;
use App\Enums\MembershipStatus;
use App\Enums\ShopStatus;
use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EnsureShopContext
{
    public function handle(Request $request, Closure $next)
    {
        $shop = $request->route('shop');
        if (! $shop instanceof Shop) {
            $shop = Shop::find($shop);
        }
        abort_if(! $shop, 404, 'The requested resource was not found.');
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop is not approved for operations.');

        $membership = $request->user()
            ? $shop->memberships()->where('user_id', $request->user()->id)->first()
            : null;

        $request->attributes->set('shop', $shop);
        $request->attributes->set('shop_membership', $membership);
        $request->attributes->set('shop_context', new ShopAuthorizationContext(
            shopStatus: $shop->status,
            membershipStatus: $membership?->is_active ? MembershipStatus::Active : ($membership ? MembershipStatus::Inactive : null),
            membershipRole: $membership?->role,
            isSuperAdmin: (bool) ($request->user()?->is_super_admin ?? false),
        ));

        if (! $membership || ! $membership->is_active) {
            throw new HttpException(403, 'You are not authorized to access this shop.');
        }

        return $next($request);
    }
}
