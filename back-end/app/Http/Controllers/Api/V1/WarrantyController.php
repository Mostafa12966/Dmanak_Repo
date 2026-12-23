<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\WarrantyResource;
use App\Http\Responses\ApiResponse;
use App\Models\RepairOrder;
use App\Models\Shop;
use App\Models\Warranty;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarrantyController extends Controller
{
    private function staff(Request $request, Shop $shop): mixed
    {
        abort_unless($shop->status === ShopStatus::Approved, 403, 'This shop cannot perform warranty operations.');
        $membership = $request->attributes->get('shop_membership');
        abort_unless($membership?->is_active, 403);

        return $membership;
    }

    public function store(Request $request, Shop $shop, RepairOrder $repairOrder): JsonResponse
    {
        $membership = $this->staff($request, $shop);
        abort_unless($repairOrder->shop_id === $shop->id, 404);
        $data = $request->validate([
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'start_date' => ['required', 'date'],
            'terms' => ['nullable', 'string', 'max:5000'],
        ]);
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = $start->copy()->addDays((int) $data['duration_days']);
        $warranty = DB::transaction(function () use ($repairOrder, $membership, $data, $start, $end) {
            $repairOrder = RepairOrder::whereKey($repairOrder->id)->lockForUpdate()->firstOrFail();
            abort_if($repairOrder->warranty()->exists(), 422, 'A warranty already exists for this repair order.');

            return Warranty::create([
                'repair_order_id' => $repairOrder->id,
                'issued_by_membership_id' => $membership->id,
                'duration_days' => $data['duration_days'],
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'terms' => $data['terms'] ?? null,
            ]);
        });

        return ApiResponse::success('Warranty issued successfully.', ['warranty' => (new WarrantyResource($warranty))->resolve($request)], 201);
    }

    public function update(Request $request, Shop $shop, RepairOrder $repairOrder): JsonResponse
    {
        $membership = $this->staff($request, $shop);
        abort_unless($membership->role === MembershipRole::ShopAdmin, 403, 'Only a shop administrator can modify warranties.');
        abort_unless($repairOrder->shop_id === $shop->id, 404);
        $warranty = $repairOrder->warranty;
        abort_unless($warranty, 404);
        $data = $request->validate([
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
            'start_date' => ['sometimes', 'date'],
            'terms' => ['nullable', 'string', 'max:5000'],
        ]);
        $duration = (int) ($data['duration_days'] ?? $warranty->duration_days);
        $start = Carbon::parse($data['start_date'] ?? $warranty->start_date->toDateString())->startOfDay();
        $warranty->update([
            'duration_days' => $duration,
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays($duration)->toDateString(),
            'terms' => array_key_exists('terms', $data) ? $data['terms'] : $warranty->terms,
        ]);

        return ApiResponse::success('Warranty updated successfully.', ['warranty' => (new WarrantyResource($warranty))->resolve($request)]);
    }
}
