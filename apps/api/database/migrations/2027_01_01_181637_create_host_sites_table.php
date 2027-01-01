<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('host_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('name', 150);
            $table->text('facility_address');
            $table->string('city', 100);
            $table->string('province', 100);

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->decimal('weekly_capacity_kg', 10, 2)->default(0);
            $table->decimal('committed_weekly_capacity_kg', 10, 2)->default(0);

            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('host_sites');
    }
};