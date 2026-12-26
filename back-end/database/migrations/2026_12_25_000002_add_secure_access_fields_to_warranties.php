<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranties', function (Blueprint $table) {
            $table->string('warranty_code', 18)->nullable()->unique()->after('issued_by_membership_id');
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete()->after('warranty_code');
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete()->after('customer_id');
            $table->timestamp('claimed_at')->nullable()->after('shop_id');
        });

        $warranties = DB::table('warranties')->get();
        foreach ($warranties as $warranty) {
            $repair = DB::table('repair_orders')->select('customer_id', 'shop_id')->where('id', $warranty->repair_order_id)->first();
            do {
                $code = 'DM-W-'.Str::upper(Str::random(12));
            } while (DB::table('warranties')->where('warranty_code', $code)->exists());

            DB::table('warranties')->where('id', $warranty->id)->update([
                'warranty_code' => $code,
                'customer_id' => $repair?->customer_id,
                'shop_id' => $repair?->shop_id,
                'claimed_at' => $repair?->customer_id ? now() : null,
            ]);
        }

        Schema::table('warranties', function (Blueprint $table) {
            $table->string('warranty_code', 18)->nullable(false)->change();
            $table->index(['customer_id', 'shop_id']);
        });
    }

    public function down(): void
    {
        Schema::table('warranties', function (Blueprint $table) {
            $table->dropIndex(['customer_id', 'shop_id']);
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn(['warranty_code', 'claimed_at']);
        });
    }
};
