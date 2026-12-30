<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('erp_module_flags', function (Blueprint $table) {
            $table->string('module_key', 48)->primary();
            $table->boolean('enabled')->default(false);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        // Do not infer opt-in from seeded data or previously used business tables.
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_module_flags');
    }
};
