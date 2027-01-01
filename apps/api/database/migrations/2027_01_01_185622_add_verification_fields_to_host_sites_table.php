<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('host_sites', function (Blueprint $table) {
            $table->string('verification_status', 20)
                ->default('pending')
                ->index();

            $table->text('verification_notes')->nullable();
            $table->timestamp('verified_at')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('host_sites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropIndex(['verification_status']);
            $table->dropColumn([
                'verification_status',
                'verification_notes',
                'verified_at',
            ]);
        });
    }
};