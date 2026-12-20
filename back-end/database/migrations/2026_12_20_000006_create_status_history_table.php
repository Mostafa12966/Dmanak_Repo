<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table name is singular in the v1.1 spec, so the model sets $table explicitly.
        Schema::create('status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_order_id')->constrained('repair_orders')->cascadeOnDelete();
            $table->foreignId('changed_by_membership_id')->constrained('shop_memberships')->restrictOnDelete();
            $table->string('status', 30); // App\Enums\RepairStatus
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent(); // append-only: no updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_history');
    }
};
