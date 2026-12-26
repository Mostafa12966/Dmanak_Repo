<?php

namespace Database\Seeders;

use App\Enums\MembershipRole;
use App\Enums\RepairStatus;
use App\Enums\ShopStatus;
use App\Models\Device;
use App\Models\Notification;
use App\Models\RepairOrder;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for a fresh clone: one approved shop with an owner, a technician,
 * a customer, two devices, four repair orders in different states, one
 * warranty, one review and one notification.
 *
 * Every demo account uses the password "password" and lives on @damanak.test.
 * This is local demo data only: never run it against a real deployment.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PASSWORD = 'password';

    public function run(): void
    {
        // Every account below uses a known password, including a Super Admin.
        // That is fine on a laptop and a back door on a server, so refuse to
        // run anywhere except local development and the test suite.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error(
                'Demo seeding is disabled outside local/testing: it creates accounts with the known password "password".'
            );

            return;
        }

        $superAdmin = $this->user('Platform Admin', 'admin', 'admin@damanak.test', null, true);
        $owner = $this->user('Mostafa Owner', 'mostafa', 'owner@damanak.test', '01000000001');
        $technician = $this->user('Ahmed Technician', 'ahmed', 'tech@damanak.test', '01000000002');
        $customer = $this->user('Mamdouh Customer', 'mamdouh', 'customer@damanak.test', '01000000003');

        $shop = Shop::firstOrCreate(
            ['name' => 'Damanak Demo Repair'],
            [
                'phone' => '0223456789',
                'email' => 'shop@damanak.test',
                'address' => '12 El Nasr Street, Cairo',
                'status' => ShopStatus::Approved,
                'reviewed_by' => $superAdmin->id,
                'reviewed_at' => now(),
            ]
        );
        $shop->forceFill([
            'status' => ShopStatus::Approved,
            'reviewed_by' => $superAdmin->id,
            'reviewed_at' => $shop->reviewed_at ?? now(),
        ])->save();

        $ownerMembership = $shop->memberships()->firstOrCreate(
            ['user_id' => $owner->id],
            ['role' => MembershipRole::ShopAdmin, 'is_active' => true, 'joined_at' => now()]
        );
        $ownerMembership->forceFill(['role' => MembershipRole::ShopAdmin, 'is_active' => true])->save();

        $technicianMembership = $shop->memberships()->firstOrCreate(
            ['user_id' => $technician->id],
            ['role' => MembershipRole::Technician, 'is_active' => true, 'joined_at' => now(), 'invited_by' => $owner->id]
        );
        $technicianMembership->forceFill(['role' => MembershipRole::Technician, 'is_active' => true])->save();

        // A second shop still waiting for approval, so the Super Admin screen has work to do.
        $pendingOwner = $this->user('Malak Applicant', 'malak', 'applicant@damanak.test', '01000000004');
        $pendingShop = Shop::firstOrCreate(
            ['name' => 'Pending Mobile Clinic'],
            [
                'phone' => '0227777777',
                'email' => 'pending@damanak.test',
                'address' => '5 Giza Square, Giza',
                'status' => ShopStatus::Pending,
            ]
        );
        $pendingShop->memberships()->firstOrCreate(
            ['user_id' => $pendingOwner->id],
            ['role' => MembershipRole::ShopAdmin, 'is_active' => false, 'joined_at' => now()]
        );

        $iphone = Device::firstOrCreate(
            ['shop_id' => $shop->id, 'serial_number' => 'SN-IPHONE-15-001'],
            ['device_type' => 'Phone', 'brand' => 'Apple', 'model' => 'iPhone 15']
        );
        $laptop = Device::firstOrCreate(
            ['shop_id' => $shop->id, 'serial_number' => 'SN-LENOVO-002'],
            ['device_type' => 'Laptop', 'brand' => 'Lenovo', 'model' => 'IdeaPad 3']
        );

        $delivered = $this->order($shop, $iphone, $customer, $ownerMembership, $technicianMembership, 'DM-DEMO000001', 'Cracked screen', [
            [RepairStatus::Received, 'Repair order received.', 6],
            [RepairStatus::Inspecting, 'Screen and digitiser checked.', 5],
            [RepairStatus::Repairing, 'Screen replaced.', 4],
            [RepairStatus::Repaired, 'Tested after repair.', 3],
            [RepairStatus::ReadyForPickup, 'Customer called.', 2],
            [RepairStatus::Delivered, 'Picked up by the customer.', 1],
        ]);
        $delivered->forceFill(['delivered_at' => now()->subDay()])->save();

        $this->order($shop, $laptop, $customer, $ownerMembership, $technicianMembership, 'DM-DEMO000002', 'Battery drains in two hours', [
            [RepairStatus::Received, 'Repair order received.', 2],
            [RepairStatus::Inspecting, 'Battery health measured at 61%.', 1],
        ]);

        $this->order($shop, $laptop, null, $ownerMembership, null, 'DM-DEMO000003', 'Keyboard keys not working', [
            [RepairStatus::Received, 'Walk-in customer, no account linked.', 0],
        ]);

        Warranty::firstOrCreate(
            ['repair_order_id' => $delivered->id],
            [
                'issued_by_membership_id' => $ownerMembership->id,
                'warranty_code' => 'DM-W-DEMO00000001',
                'customer_id' => $customer->id,
                'shop_id' => $shop->id,
                'claimed_at' => now()->subDay(),
                'duration_days' => 365,
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(364)->toDateString(),
                'terms' => 'Parts and labor coverage. Physical damage is not covered.',
            ]
        );

        Review::firstOrCreate(
            ['repair_order_id' => $delivered->id],
            ['customer_id' => $customer->id, 'rating' => 5, 'comment' => 'Fixed the same day.']
        );

        Notification::firstOrCreate(
            ['user_id' => $customer->id, 'repair_order_id' => $delivered->id, 'title' => 'Repair status updated'],
            ['message' => 'Your repair DM-DEMO000001 is now delivered.']
        );

        $this->command?->info('Demo data seeded.');
        $this->command?->info('Demo logins (password: password):');
        $this->command?->info('  Super Admin  admin@damanak.test');
        $this->command?->info('  Shop Admin   owner@damanak.test');
        $this->command?->info('  Technician   tech@damanak.test');
        $this->command?->info('  Customer     customer@damanak.test');
        $this->command?->info('  Applicant    applicant@damanak.test (pending shop, no access yet)');
        $this->command?->info('Tracking codes: DM-DEMO000001, DM-DEMO000002, DM-DEMO000003');
        $this->command?->info('Warranty lookup: DM-W-DEMO00000001 with phone 01000000003');
    }

    private function user(string $name, string $username, string $email, ?string $phone, bool $superAdmin = false): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'username' => $username,
                'phone' => $phone,
                'password' => Hash::make(self::PASSWORD),
                'is_active' => true,
            ]
        );
        $user->forceFill([
            'name' => $name,
            'username' => $username,
            'phone' => $phone,
            'is_active' => true,
            'is_super_admin' => $superAdmin,
        ])->save();

        return $user;
    }

    /**
     * @param  array<int, array{0: RepairStatus, 1: string, 2: int}>  $history  status, note, days ago
     */
    private function order(
        Shop $shop,
        Device $device,
        ?User $customer,
        $ownerMembership,
        $technicianMembership,
        string $trackingCode,
        string $problem,
        array $history
    ): RepairOrder {
        $order = RepairOrder::firstOrCreate(
            ['tracking_code' => $trackingCode],
            [
                'shop_id' => $shop->id,
                'device_id' => $device->id,
                'customer_id' => $customer?->id,
                'created_by_membership_id' => $ownerMembership->id,
                'technician_membership_id' => $technicianMembership?->id,
                'submitter_name' => $customer?->name ?? 'Walk-in customer',
                'submitter_phone' => $customer?->phone ?? '01000000009',
                'submitter_email' => $customer?->email,
                'problem' => $problem,
                'current_status' => $history[0][0],
                'received_at' => now()->subDays($history[0][2]),
            ]
        );

        if ($order->statusHistory()->count() === 0) {
            foreach ($history as [$status, $note, $daysAgo]) {
                $row = $order->statusHistory()->create([
                    'changed_by_membership_id' => $ownerMembership->id,
                    'status' => $status,
                    'notes' => $note,
                ]);
                // created_at is not fillable on purpose (append-only table); set it explicitly.
                $row->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
            }
            $order->forceFill([
                'current_status' => $history[count($history) - 1][0],
            ])->save();
        }

        return $order->refresh();
    }
}
