<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();

            $table->foreignId('service_zone_id')
                ->nullable()
                ->constrained('service_zones')
                ->nullOnDelete();

            $table->string('service_area_status', 30)->nullable();
            $table->timestamp('service_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->dropForeign(['service_zone_id']);
            $table->dropColumn([
                'pickup_latitude',
                'pickup_longitude',
                'service_zone_id',
                'service_area_status',
                'service_checked_at',
            ]);
        });
    }
};