<?php

namespace Tests\Unit;

use App\Authorization\ShopAuthorization;
use App\Authorization\ShopAuthorizationContext;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\RepairStatus;
use App\Enums\ShopStatus;
use App\Services\Repairs\RepairStatusTransition;
use PHPUnit\Framework\TestCase;

class ShopArchitectureTest extends TestCase
{
    public function test_approved_shop_requires_active_membership_for_staff_access(): void
    {
        $authorization = new ShopAuthorization;

        $this->assertTrue($authorization->canAccessShop(
            new ShopAuthorizationContext(
                ShopStatus::Approved,
                MembershipStatus::Active,
                MembershipRole::Technician,
            )
        ));

        $this->assertFalse($authorization->canAccessShop(
            new ShopAuthorizationContext(
                ShopStatus::Approved,
                MembershipStatus::Inactive,
                MembershipRole::Technician,
            )
        ));
    }

    public function test_suspended_shop_prevents_staff_operations(): void
    {
        $authorization = new ShopAuthorization;
        $context = new ShopAuthorizationContext(
            ShopStatus::Suspended,
            MembershipStatus::Active,
            MembershipRole::ShopAdmin,
        );

        $this->assertFalse($authorization->canManageShopMemberships($context));
        $this->assertFalse($authorization->canUpdateRepairStatus($context));
    }

    public function test_technicians_can_work_in_multiple_shop_contexts(): void
    {
        $authorization = new ShopAuthorization;
        $firstShop = new ShopAuthorizationContext(
            ShopStatus::Approved,
            MembershipStatus::Active,
            MembershipRole::Technician,
        );
        $secondShop = new ShopAuthorizationContext(
            ShopStatus::Approved,
            MembershipStatus::Active,
            MembershipRole::Technician,
        );

        $this->assertTrue($authorization->canUpdateRepairStatus($firstShop));
        $this->assertTrue($authorization->canUpdateRepairStatus($secondShop));
    }

    public function test_only_shop_admin_can_manage_memberships(): void
    {
        $authorization = new ShopAuthorization;
        $admin = new ShopAuthorizationContext(
            ShopStatus::Approved,
            MembershipStatus::Active,
            MembershipRole::ShopAdmin,
        );
        $technician = new ShopAuthorizationContext(
            ShopStatus::Approved,
            MembershipStatus::Active,
            MembershipRole::Technician,
        );

        $this->assertTrue($authorization->canManageShopMemberships($admin));
        $this->assertFalse($authorization->canManageShopMemberships($technician));
    }

    public function test_repair_status_transitions_follow_the_supported_workflow(): void
    {
        $transitions = new RepairStatusTransition;

        $this->assertTrue($transitions->canTransition(
            RepairStatus::Received,
            RepairStatus::Inspecting,
        ));
        $this->assertTrue($transitions->canTransition(
            RepairStatus::Inspecting,
            RepairStatus::WaitingForParts,
        ));
        $this->assertTrue($transitions->canTransition(
            RepairStatus::WaitingForParts,
            RepairStatus::Repairing,
        ));
        $this->assertTrue($transitions->canTransition(
            RepairStatus::Repairing,
            RepairStatus::Repaired,
        ));
        $this->assertTrue($transitions->canTransition(
            RepairStatus::Repaired,
            RepairStatus::ReadyForPickup,
        ));
        $this->assertTrue($transitions->canTransition(
            RepairStatus::ReadyForPickup,
            RepairStatus::Delivered,
        ));
        $this->assertFalse($transitions->canTransition(
            RepairStatus::Delivered,
            RepairStatus::Received,
        ));
        $this->assertFalse($transitions->canTransition(
            RepairStatus::Received,
            RepairStatus::Delivered,
        ));
    }

    public function test_enum_values_match_database_contract_names(): void
    {
        $this->assertSame('pending', ShopStatus::Pending->value);
        $this->assertSame('shop_admin', MembershipRole::ShopAdmin->value);
        $this->assertSame('active', MembershipStatus::Active->value);
        $this->assertSame('waiting_for_parts', RepairStatus::WaitingForParts->value);
        $this->assertSame('ready_for_pickup', RepairStatus::ReadyForPickup->value);
    }
}
