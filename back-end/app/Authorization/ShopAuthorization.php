<?php

namespace App\Authorization;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;

class ShopAuthorization
{
    public function hasActiveMembership(ShopAuthorizationContext $context): bool
    {
        return $context->membershipStatus === MembershipStatus::Active;
    }

    public function canAccessShop(ShopAuthorizationContext $context): bool
    {
        return $this->hasActiveMembership($context)
            && $context->shopStatus->canPerformStaffOperations();
    }

    public function canPerformRole(
        ShopAuthorizationContext $context,
        MembershipRole ...$allowedRoles,
    ): bool {
        if (! $this->canAccessShop($context)) {
            return false;
        }

        foreach ($allowedRoles as $allowedRole) {
            if ($context->membershipRole === $allowedRole) {
                return true;
            }
        }

        return false;
    }

    public function canManageShopMemberships(ShopAuthorizationContext $context): bool
    {
        return $this->canPerformRole($context, MembershipRole::ShopAdmin);
    }

    public function canManageDevicesAndOrders(ShopAuthorizationContext $context): bool
    {
        return $this->canPerformRole(
            $context,
            MembershipRole::ShopAdmin,
            MembershipRole::Technician,
        );
    }

    public function canUpdateRepairStatus(ShopAuthorizationContext $context): bool
    {
        return $this->canPerformRole(
            $context,
            MembershipRole::ShopAdmin,
            MembershipRole::Technician,
        );
    }
}
