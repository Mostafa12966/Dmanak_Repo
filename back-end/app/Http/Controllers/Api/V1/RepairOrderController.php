<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\RepairStatus;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicTrackingResource;
use App\Http\Resources\RepairOrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Device;
use App\Models\Notification;
use App\Models\RepairOrder;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Services\Repairs\RepairStatusTransition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use App\Models\User;

class RepairOrderController extends Controller
{
    private function assertStaff(Request $request, Shop $shop): void
    {
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop cannot perform repair operations.');
        abort_unless($request->attributes->get('shop_membership')?->is_active, 403);
    }

    private function trackingCode(): string
    {
        do {
            $code = 'DM-'.Str::upper(Str::random(10));
        } while (RepairOrder::where('tracking_code', $code)->exists());

        return $code;
    }

    public function index(Request $request, Shop $shop): JsonResponse
    {
        $this->assertStaff($request, $shop);
        $query = $shop->repairOrders()->with(['device', 'technicianMembership.user', 'customer']);
        $membership = $request->attributes->get('shop_membership');
        if ($membership?->role === MembershipRole::Technician) {
            $query->where('technician_membership_id', $membership->id);
        }
        if ($request->filled('status')) {
            $query->where('current_status', $request->string('status'));
        }
        if ($request->filled('tracking_code')) {
            $query->where('tracking_code', $request->string('tracking_code'));
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('tracking_code', 'like', "%{$search}%")
                    ->orWhere('submitter_name', 'like', "%{$search}%")
                    ->orWhere('submitter_phone', 'like', "%{$search}%");
            });
        }
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $orders = $query->latest()->paginate($perPage);

        return ApiResponse::success('Repair orders retrieved successfully.', [
            'repair_orders' => RepairOrderResource::collection($orders->items()),
            'pagination' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'per_page' => $orders->perPage(), 'total' => $orders->total()],
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        $this->assertStaff($request, $shop);
        $membership = $request->attributes->get('shop_membership');
        abort_unless($membership?->isAdmin(), 403, 'Only Shop Admins can create repair orders.');
        $data = $request->validate([
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'technician_membership_id' => ['nullable', 'integer', 'exists:shop_memberships,id'],
            'submitter_name' => ['required', 'string', 'max:150'],
            'submitter_phone' => ['required', 'string', 'max:30'],
            'submitter_email' => ['nullable', 'email', 'max:255'],
            'problem' => ['required', 'string'],
        ]);
        $device = Device::findOrFail($data['device_id']);
        abort_unless($device->shop_id === $shop->id, 422, 'The device does not belong to this shop.');

        $customer = null;
        $submittedEmail = mb_strtolower(trim((string) ($data['submitter_email'] ?? '')));
        $submittedPhone = preg_replace('/\D+/', '', (string) $data['submitter_phone']);
        if ($submittedEmail !== '') {
            $customer = User::whereRaw('LOWER(email) = ?', [$submittedEmail])->first();
        }
        if (! $customer && $submittedPhone !== '') {
            $customer = User::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') = ?", [$submittedPhone])->first();
        }

        $membership = $request->attributes->get('shop_membership');
        $technician = null;
        if (! empty($data['technician_membership_id'])) {
            $technician = ShopMembership::where('id', $data['technician_membership_id'])
                ->where('shop_id', $shop->id)->where('role', MembershipRole::Technician->value)
                ->where('is_active', true)->first();
            abort_unless($technician, 422, 'The technician membership is invalid for this shop.');
        }

        $order = DB::transaction(function () use ($shop, $membership, $device, $technician, $data, $customer) {
            $order = $shop->repairOrders()->create([
                'device_id' => $device->id,
                'customer_id' => $customer?->id,
                'created_by_membership_id' => $membership->id,
                'technician_membership_id' => $technician?->id,
                'tracking_code' => $this->trackingCode(),
                'submitter_name' => $data['submitter_name'],
                'submitter_phone' => $data['submitter_phone'],
                'submitter_email' => $data['submitter_email'] ?? null,
                'problem' => $data['problem'],
                'current_status' => RepairStatus::Received,
                'received_at' => now(),
            ]);
            $order->statusHistory()->create([
                'changed_by_membership_id' => $membership->id,
                'status' => RepairStatus::Received,
                'notes' => 'Repair order received.',
            ]);

            return $order;
        });
        $order->load(['device', 'technicianMembership.user', 'statusHistory']);

        return ApiResponse::success('Repair order created successfully.', ['repair_order' => (new RepairOrderResource($order))->resolve($request)], 201);
    }

    public function show(Request $request, Shop $shop, RepairOrder $repairOrder): JsonResponse
    {
        $this->assertStaff($request, $shop);
        abort_unless($repairOrder->shop_id === $shop->id, 404);
        $membership = $request->attributes->get('shop_membership');
        if ($membership?->role === MembershipRole::Technician) {
            abort_unless($repairOrder->technician_membership_id === $membership->id, 403, 'This repair order is not assigned to you.');
        }
        $repairOrder->load(['device', 'customer', 'technicianMembership.user', 'statusHistory.changedByMembership.user', 'warranty', 'review']);

        return ApiResponse::success('Repair order retrieved successfully.', ['repair_order' => (new RepairOrderResource($repairOrder))->resolve($request)]);
    }

    public function update(Request $request, Shop $shop, RepairOrder $repairOrder): JsonResponse
    {
        $this->assertStaff($request, $shop);
        $membership = $request->attributes->get('shop_membership');
        abort_unless($membership?->isAdmin(), 403, 'Only Shop Admins can edit repair orders.');
        abort_unless($repairOrder->shop_id === $shop->id, 404);
        $data = $request->validate([
            'submitter_name' => ['sometimes', 'string', 'max:150'],
            'submitter_phone' => ['sometimes', 'string', 'max:30'],
            'submitter_email' => ['nullable', 'email', 'max:255'],
            'problem' => ['sometimes', 'string'],
            'technician_membership_id' => ['nullable', 'integer'],
        ]);
        if (array_key_exists('technician_membership_id', $data)) {
            if ($data['technician_membership_id'] !== null) {
                $technician = ShopMembership::where('id', $data['technician_membership_id'])->where('shop_id', $shop->id)->where('role', MembershipRole::Technician->value)->where('is_active', true)->first();
                abort_unless($technician, 422, 'The technician membership is invalid for this shop.');
            }
        }
        $repairOrder->update($data);
        $repairOrder->load(['device', 'technicianMembership.user']);

        return ApiResponse::success('Repair order updated successfully.', ['repair_order' => (new RepairOrderResource($repairOrder))->resolve($request)]);
    }

    public function updateStatus(Request $request, Shop $shop, RepairOrder $repairOrder, RepairStatusTransition $transitions): JsonResponse
    {
        $this->assertStaff($request, $shop);
        abort_unless($repairOrder->shop_id === $shop->id, 404);
        $data = $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $status = RepairStatus::tryFrom($data['status']);
        abort_unless($status, 422, 'Invalid repair status.');
        $membership = $request->attributes->get('shop_membership');
        if ($membership?->role === MembershipRole::Technician) {
            abort_unless(
                $repairOrder->technician_membership_id === $membership->id,
                403,
                'This repair order is not assigned to you.'
            );
        }

        DB::transaction(function () use ($repairOrder, $membership, $status, $data, $transitions) {
            $repairOrder = RepairOrder::whereKey($repairOrder->id)->lockForUpdate()->firstOrFail();
            try {
                $transitions->assertAllowed($repairOrder->current_status, $status);
            } catch (InvalidArgumentException $exception) {
                abort(422, $exception->getMessage());
            }
            $repairOrder->update([
                'current_status' => $status,
                'delivered_at' => $status === RepairStatus::Delivered ? now() : $repairOrder->delivered_at,
            ]);
            $repairOrder->statusHistory()->create([
                'changed_by_membership_id' => $membership->id,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
            ]);
            if ($repairOrder->customer_id) {
                Notification::create([
                    'user_id' => $repairOrder->customer_id,
                    'repair_order_id' => $repairOrder->id,
                    'title' => 'Repair status updated',
                    'message' => "Your repair {$repairOrder->tracking_code} is now {$status->value}.",
                ]);
            }
        });
        $repairOrder->load('statusHistory');

        return ApiResponse::success('Repair status updated successfully.', ['repair_order' => (new RepairOrderResource($repairOrder))->resolve($request)]);
    }

    public function track(string $trackingCode): JsonResponse
    {
        $order = RepairOrder::where('tracking_code', $trackingCode)
            ->with(['device', 'shop', 'statusHistory', 'warranty'])
            ->first();
        abort_unless($order, 404);

        return ApiResponse::success('Repair tracking information retrieved successfully.', [
            'repair_order' => (new PublicTrackingResource($order))->resolve(request()),
        ]);
    }

    public function customerHistory(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $orders = $request->user()->customerRepairOrders()->with(['device', 'shop', 'statusHistory', 'warranty', 'review'])->latest()->paginate($perPage);

        return ApiResponse::success('Customer repair history retrieved successfully.', [
            'repair_orders' => RepairOrderResource::collection($orders->items()),
            'pagination' => ['current_page' => $orders->currentPage(), 'last_page' => $orders->lastPage(), 'per_page' => $orders->perPage(), 'total' => $orders->total()],
        ]);
    }
}
