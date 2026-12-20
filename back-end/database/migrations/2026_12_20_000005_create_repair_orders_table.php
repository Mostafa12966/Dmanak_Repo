<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->foreignId('device_id')->constrained('devices')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_membership_id')->constrained('shop_memberships')->restrictOnDelete();
            $table->foreignId('technician_membership_id')->nullable()->constrained('shop_memberships')->nullOnDelete();
            $table->string('tracking_code', 40)->unique();
            $table->string('submitter_name', 150);
            $table->string('submitter_phone', 30);
            $table->string('submitter_email', 255)->nullable();
            $table->text('problem');
            $table->string('current_status', 30)->default('received'); // App\Enums\RepairStatus
            $table->timestamp('received_at');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'current_status']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_orders');
    }
};
