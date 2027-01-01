<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_zones', function (Blueprint $table) {
            $table->foreignId('host_site_id')
                ->nullable()
                ->after('id')
                ->constrained('host_sites')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_zones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('host_site_id');
        });
    }
};