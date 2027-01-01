<?php

namespace App\Console\Commands;

use App\Models\HostSite;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyHostSite extends Command
{
    protected $signature = 'host:verify
        {site_id : ID fasilitas Host}
        {--notes= : Catatan hasil pemeriksaan operator}';

    protected $description = 'Verifikasi fasilitas Host MAGGORA';

    public function handle(): int
    {
        $site = HostSite::with('user:id,name,email')
            ->find($this->argument('site_id'));

        if (!$site) {
            $this->error('Fasilitas Host tidak ditemukan.');

            return self::FAILURE;
        }

        if (
            !$site->facility_address ||
            !$site->city ||
            !$site->province
        ) {
            $this->error('Informasi alamat fasilitas belum lengkap.');

            return self::FAILURE;
        }

        if (
            $site->latitude === null ||
            $site->longitude === null
        ) {
            $this->error('Koordinat fasilitas belum tersedia.');

            return self::FAILURE;
        }

        $capacity = (float) $site->weekly_capacity_kg;
        $committed = (float) $site->committed_weekly_capacity_kg;

        if ($capacity <= 0 || $committed > $capacity) {
            $this->error('Data kapasitas fasilitas tidak valid.');

            return self::FAILURE;
        }

        $this->newLine();

        $this->table(
            ['Informasi', 'Data Fasilitas'],
            [
                ['ID Fasilitas', $site->id],
                ['Nama Host', $site->user?->name ?? '-'],
                ['Nama Fasilitas', $site->name],
                ['Alamat', $site->facility_address],
                ['Wilayah', $site->city.', '.$site->province],
                ['Latitude', $site->latitude],
                ['Longitude', $site->longitude],
                ['Kapasitas Mingguan', $capacity.' kg'],
                ['Kapasitas Dialokasikan', $committed.' kg'],
                ['Status Sekarang', $site->verification_status],
            ]
        );

        $this->warn('Pastikan lokasi pada peta sesuai alamat fasilitas sebenarnya.');
        $this->warn('Pastikan kapasitas pengolahan sudah dikonfirmasi kepada Host.');

        if (!$this->confirm('Apakah lokasi fasilitas sudah diperiksa dan sesuai?')) {
            $this->info('Verifikasi dibatalkan.');

            return self::FAILURE;
        }

        if (!$this->confirm('Apakah kapasitas pengolahan sudah dikonfirmasi?')) {
            $this->info('Verifikasi dibatalkan.');

            return self::FAILURE;
        }

        $notes = trim((string) ($this->option('notes') ?? ''));

        if ($notes === '') {
            $notes = trim((string) $this->ask(
                'Masukkan catatan hasil verifikasi'
            ));
        }

        if ($notes === '') {
            $this->error('Catatan verifikasi wajib diisi.');

            return self::FAILURE;
        }

        if (!$this->confirm('Setujui dan aktifkan fasilitas ini?')) {
            $this->info('Verifikasi dibatalkan.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($site, $notes) {
            $site->verification_status = 'approved';
            $site->verification_notes = $notes;
            $site->verified_at = now();
            $site->verified_by = null;
            $site->is_active = true;
            $site->save();
        });

        $this->newLine();
        $this->info('Fasilitas Host berhasil diverifikasi.');
        $this->line('Status: approved');
        $this->line('Aktif: yes');
        $this->line('Catatan: '.$notes);

        return self::SUCCESS;
    }
}