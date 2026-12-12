<?php

namespace App\Authorization;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\ShopStatus;

readonly class ShopAuthorizationContext
{
    public function __construct(
        public ShopStatus $shopStatus,
        public ?MembershipStatus $membershipStatus,
        public ?MembershipRole $membershipRole,
        public bool $isSuperAdmin = false,
    ) {}
}
