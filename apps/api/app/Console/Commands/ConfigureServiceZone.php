<?php

namespace App\Console\Commands;

use App\Models\HostSite;
use App\Models\ServiceZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ConfigureServiceZone extends Command
{
    protected $signature = 'zone:configure
        {site_id : ID fasilitas Host}
        {--radius= : Radius zona dalam kilometer}
        {--name= : Nama zona layanan}';

    protected $description = 'Konfigurasi zona layanan MAGGORA';

    public function handle(): int
    {
        $site = HostSite::with('user:id,name')
            ->find($this->argument('site_id'));

        if (!$site) {
            $this->error('Fasilitas Host tidak ditemukan.');

            return self::FAILURE;
        }

        // Validasi Status Fasilitas
        if (
            $site->verification_status !== 'approved' ||
            !$site->is_active
        ) {
            $this->error(
                'Fasilitas harus disetujui dan aktif sebelum zona dibuat.'
            );

            return self::FAILURE;
        }

        // Validasi Koordinat
        if (
            $site->latitude === null ||
            $site->longitude === null
        ) {
            $this->error('Koordinat fasilitas belum tersedia.');

            return self::FAILURE;
        }

        // Validasi Radius
        $radius = filter_var(
            $this->option('radius'),
            FILTER_VALIDATE_FLOAT
        );

        if (
            $radius === false ||
            $radius < 0.1 ||
            $radius > 100
        ) {
            $this->error(
                'Radius wajib diisi antara 0.1 sampai 100 km.'
            );

            return self::FAILURE;
        }

        $name = trim(
            (string) ($this->option('name') ?: 'Zona Layanan')
        );

        if ($name === '') {
            $this->error('Nama zona tidak boleh kosong.');

            return self::FAILURE;
        }

        // Cari Zona yang Sudah Ada
        $zone = ServiceZone::where('host_site_id', $site->id)
            ->where('name', $name)
            ->first();

        $this->newLine();

        $this->table(
            ['Informasi', 'Konfigurasi Zona'],
            [
                ['Fasilitas Host', $site->name],
                ['Nama zona', $name],
                ['Kota', $site->city],
                ['Provinsi', $site->province],
                ['Latitude pusat', $site->latitude],
                ['Longitude pusat', $site->longitude],
                ['Radius', $radius.' km'],
                ['Status sebelumnya', $zone?->is_active ? 'Aktif' : 'Belum aktif'],
            ]
        );

        $this->warn('Konfigurasi ini menggunakan fasilitas UJI COBA.');

        if (!$this->confirm('Buat atau perbarui zona dan aktifkan untuk pengujian?')) {
            $this->info('Konfigurasi dibatalkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use (
            &$zone,
            $site,
            $name,
            $radius
        ) {
            $zone ??= new ServiceZone();

            $zone->host_site_id = $site->id;
            $zone->name = $name;
            $zone->city = $site->city;
            $zone->province = $site->province;
            $zone->center_latitude = $site->latitude;
            $zone->center_longitude = $site->longitude;
            $zone->radius_km = $radius;
            $zone->is_active = true;

            $zone->save();
        });

        $this->newLine();
        $this->info('Zona layanan berhasil dikonfigurasi.');
        $this->line('ID Zona: '.$zone->id);
        $this->line('Nama: '.$zone->name);
        $this->line('Radius: '.$zone->radius_km.' km');
        $this->line('Status: Aktif (UJI COBA)');

        return self::SUCCESS;
    }
}