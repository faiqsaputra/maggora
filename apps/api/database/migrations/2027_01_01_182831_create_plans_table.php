<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();

            // Cara layanan dan batas kapasitas pelanggan
            $table->string('service_mode', 30);
            $table->decimal('weekly_capacity_kg', 10, 2)->nullable();

            // Harga dalam Rupiah. NULL berarti belum ditetapkan.
            $table->unsignedBigInteger('price')->nullable();
            $table->string('billing_period', 20)->default('monthly');

            $table->boolean('requires_pickup')->default(false);
            $table->boolean('includes_output_rights')->default(false);
            $table->boolean('includes_impact_report')->default(false);
            $table->boolean('dedicated_colony')->default(false);

            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};