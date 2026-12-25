<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\RepairOrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Device;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    private function assertStaff(Request $request, Shop $shop): void
    {
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop cannot perform staff operations.');
        abort_unless($request->attributes->get('shop_membership')?->is_active, 403);
    }

    public function index(Request $request, Shop $shop): JsonResponse
    {
        $this->assertStaff($request, $shop);
        $query = $shop->devices();
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('device_type', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $devices = $query->latest()->paginate($perPage);

        return ApiResponse::success('Devices retrieved successfully.', [
            'devices' => DeviceResource::collection($devices->items()),
            'pagination' => ['current_page' => $devices->currentPage(), 'last_page' => $devices->lastPage(), 'per_page' => $devices->perPage(), 'total' => $devices->total()],
        ]);
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        $this->assertStaff($request, $shop);
        abort_unless($request->attributes->get('shop_membership')?->role === MembershipRole::ShopAdmin, 403, 'Only Shop Admins can manage devices.');
        $data = $request->validate([
            'device_type' => ['required', 'string', 'max:80'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:150'],
        ]);
        $device = $shop->devices()->create($data);

        return ApiResponse::success('Device created successfully.', ['device' => (new DeviceResource($device))->resolve($request)], 201);
    }

    public function show(Request $request, Shop $shop, Device $device): JsonResponse
    {
        $this->assertStaff($request, $shop);
        abort_unless($device->shop_id === $shop->id, 404);
        $device->load('repairOrders.statusHistory');

        return ApiResponse::success('Device retrieved successfully.', ['device' => (new DeviceResource($device))->resolve($request), 'repair_history' => $device->repairOrders->map(fn ($order) => (new RepairOrderResource($order))->resolve($request))->all()]);
    }

    public function update(Request $request, Shop $shop, Device $device): JsonResponse
    {
        $this->assertStaff($request, $shop);
        abort_unless($request->attributes->get('shop_membership')?->role === MembershipRole::ShopAdmin, 403, 'Only Shop Admins can manage devices.');
        abort_unless($device->shop_id === $shop->id, 404);
        $data = $request->validate([
            'device_type' => ['sometimes', 'string', 'max:80'],
            'brand' => ['sometimes', 'string', 'max:100'],
            'model' => ['sometimes', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:150'],
        ]);
        $device->update($data);

        return ApiResponse::success('Device updated successfully.', ['device' => (new DeviceResource($device))->resolve($request)]);
    }

    public function destroy(Request $request, Shop $shop, Device $device): JsonResponse
    {
        $this->assertStaff($request, $shop);
        abort_unless($request->attributes->get('shop_membership')?->role === MembershipRole::ShopAdmin, 403, 'Only Shop Admins can manage devices.');
        abort_unless($device->shop_id === $shop->id, 404);
        abort_if($device->repairOrders()->exists(), 422, 'A device with repair history cannot be deleted.');
        $device->delete();

        return ApiResponse::success('Device deleted successfully.');
    }
}
