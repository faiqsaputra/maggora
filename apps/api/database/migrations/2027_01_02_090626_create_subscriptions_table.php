<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();

            $table->string('subscription_code', 40)->unique();

            $table->foreignId('restaurant_profile_id')
                ->constrained('restaurant_profiles')
                ->cascadeOnDelete();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->restrictOnDelete();

            $table->foreignId('service_zone_id')
                ->nullable()
                ->constrained('service_zones')
                ->nullOnDelete();

            $table->foreignId('host_site_id')
                ->constrained('host_sites')
                ->restrictOnDelete();

            // Snapshot saat pengajuan dibuat
            $table->json('plan_snapshot')->nullable();
            $table->decimal('daily_waste_kg', 10, 2);
            $table->decimal('weekly_waste_kg', 10, 2);
            $table->decimal('reserved_weekly_capacity_kg', 10, 2);

            $table->unsignedBigInteger('price_snapshot')->nullable();
            $table->char('currency', 3)->default('IDR');
            $table->string('billing_period', 20);
            $table->string('service_mode', 30);

            // Status pengajuan dan pembayaran
            $table->string('status', 20)->default('requested');
            $table->string('payment_status', 25)->default('not_configured');

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('review_notes')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();

            $table->timestamps();

            $table->index([
                'restaurant_profile_id',
                'status',
            ]);

            $table->index([
                'host_site_id',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};