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
use Illuminate\Support\Str;
use App\Models\User;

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

            do {
                $code = 'DM-W-'.Str::upper(Str::random(12));
            } while (Warranty::where('warranty_code', $code)->exists());

            return Warranty::create([
                'repair_order_id' => $repairOrder->id,
                'issued_by_membership_id' => $membership->id,
                'warranty_code' => $code,
                'customer_id' => $repairOrder->customer_id,
                'shop_id' => $repairOrder->shop_id,
                'claimed_at' => $repairOrder->customer_id ? now() : null,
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

    public function customerIndex(Request $request): JsonResponse
    {
        $warranties = Warranty::with(['repairOrder.device', 'repairOrder.shop'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->paginate(max(1, min((int) $request->input('per_page', 15), 100)));

        return ApiResponse::success('Warranties retrieved successfully.', [
            'warranties' => $warranties->getCollection()->map(fn ($warranty) => (new WarrantyResource($warranty))->resolve($request))->values(),
            'pagination' => [
                'current_page' => $warranties->currentPage(),
                'last_page' => $warranties->lastPage(),
                'per_page' => $warranties->perPage(),
                'total' => $warranties->total(),
            ],
        ]);
    }

    public function customerShow(Request $request, Warranty $warranty): JsonResponse
    {
        abort_unless($warranty->customer_id === $request->user()->id, 404);
        $warranty->load(['repairOrder.device', 'repairOrder.shop']);

        return ApiResponse::success('Warranty retrieved successfully.', [
            'warranty' => (new WarrantyResource($warranty))->resolve($request),
        ]);
    }

    public function publicLookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'warranty_code' => ['required', 'string', 'size:17'],
            'phone' => ['required', 'string', 'max:30'],
        ]);
        $phone = preg_replace('/\D+/', '', $data['phone']);
        $warranty = Warranty::with(['repairOrder.device', 'shop'])->where('warranty_code', mb_strtoupper(trim($data['warranty_code'])))->first();

        if (! $warranty) {
            return ApiResponse::success('If the warranty is valid, its details are available.', ['warranty' => null], 404);
        }

        $repair = $warranty->repairOrder;
        $repairPhone = preg_replace('/\D+/', '', (string) $repair->submitter_phone);
        abort_unless(hash_equals($repairPhone, $phone), 404, 'If the warranty is valid, its details are available.');

        return ApiResponse::success('Warranty found.', [
            'warranty' => [
                'warranty_code' => $warranty->warranty_code,
                'status' => $warranty->isActive() ? 'active' : 'expired',
                'duration_days' => $warranty->duration_days,
                'start_date' => $warranty->start_date,
                'end_date' => $warranty->end_date,
                'terms' => $warranty->terms,
                'device' => $repair->device ? [
                    'device_type' => $repair->device->device_type,
                    'brand' => $repair->device->brand,
                    'model' => $repair->device->model,
                ] : null,
            ],
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        $data = $request->validate([
            'warranty_code' => ['required', 'string', 'size:17'],
            'phone' => ['required', 'string', 'max:30'],
        ]);
        $phone = preg_replace('/\D+/', '', $data['phone']);
        $warranty = Warranty::with('repairOrder')->where('warranty_code', mb_strtoupper(trim($data['warranty_code'])))->first();
        abort_unless($warranty, 404, 'Warranty not found.');

        abort_unless($warranty->customer_id === null || $warranty->customer_id === $request->user()->id, 409, 'This warranty is already associated with another account.');

        $repair = $warranty->repairOrder;
        $repairPhone = preg_replace('/\D+/', '', (string) $repair->submitter_phone);
        $userPhone = preg_replace('/\D+/', '', (string) $request->user()->phone);
        abort_unless(hash_equals($repairPhone, $phone) && hash_equals($repairPhone, $userPhone), 403, 'The contact information does not match this warranty.');

        $warranty->update([
            'customer_id' => $request->user()->id,
            'claimed_at' => $warranty->claimed_at ?? now(),
        ]);
        $warranty->load(['repairOrder.device', 'repairOrder.shop']);

        return ApiResponse::success('Warranty claimed successfully.', [
            'warranty' => (new WarrantyResource($warranty))->resolve($request),
        ]);
    }
}
