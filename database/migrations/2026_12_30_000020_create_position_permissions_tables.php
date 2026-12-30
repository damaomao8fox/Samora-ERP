<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // No automatic assignments: upgrading must not silently expand existing access.
        Schema::create('rbac_positions', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('description', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->enum('owner_scope', ['own', 'all'])->default('own');
            $t->enum('warehouse_scope', ['selected', 'all'])->default('selected');
            $t->timestamps();
        });
        Schema::create('rbac_position_permissions', function (Blueprint $t) {
            $t->foreignId('position_id')->constrained('rbac_positions')->cascadeOnDelete();
            $t->string('permission_key', 100);
            $t->primary(['position_id', 'permission_key']);
        });
        Schema::create('rbac_position_warehouses', function (Blueprint $t) {
            $t->foreignId('position_id')->constrained('rbac_positions')->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $t->primary(['position_id', 'warehouse_id']);
        });
        Schema::create('rbac_user_positions', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('position_id')->constrained('rbac_positions')->cascadeOnDelete();
            $t->primary(['user_id', 'position_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rbac_user_positions');
        Schema::dropIfExists('rbac_position_warehouses');
        Schema::dropIfExists('rbac_position_permissions');
        Schema::dropIfExists('rbac_positions');
    }
};
