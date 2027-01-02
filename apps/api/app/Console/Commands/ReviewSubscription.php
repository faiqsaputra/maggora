<?php

namespace App\Console\Commands;

use App\Models\HostSite;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReviewSubscription extends Command
{
    protected $signature = 'subscription:review
        {subscription_id : ID pengajuan}
        {decision : approve atau reject}
        {--notes= : Catatan operator}';

    protected $description = 'Setujui atau tolak pengajuan paket Restaurant';

    public function handle(): int
    {
        $decision = strtolower($this->argument('decision'));

        if (!in_array($decision, ['approve', 'reject'], true)) {
            $this->error('Keputusan harus approve atau reject.');

            return self::FAILURE;
        }

        $result = DB::transaction(function () use ($decision) {
            $subscription = Subscription::query()
                ->whereKey($this->argument('subscription_id'))
                ->lockForUpdate()
                ->first();

            if (!$subscription) {
                return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
            }

            if ($subscription->status !== 'requested') {
                return [
                    'success' => false,
                    'message' => 'Hanya pengajuan requested yang dapat diproses.',
                ];
            }

            $notes = trim((string) ($this->option('notes') ?? ''));

            if ($notes === '') {
                $notes = trim((string) $this->ask('Catatan pemeriksaan operator'));
            }

            if ($notes === '') {
                return [
                    'success' => false,
                    'message' => 'Catatan pemeriksaan wajib diisi.',
                ];
            }

            if ($decision === 'approve') {
                $subscription->status = 'approved';
                $subscription->approved_at = now();
            } else {
                // Kembalikan Kapasitas Host
                $site = HostSite::query()
                    ->whereKey($subscription->host_site_id)
                    ->lockForUpdate()
                    ->first();

                if ($site) {
                    $reserved = (float) $subscription->reserved_weekly_capacity_kg;

                    $site->committed_weekly_capacity_kg = max(
                        0,
                        (float) $site->committed_weekly_capacity_kg - $reserved
                    );

                    $site->save();
                }

                $subscription->status = 'rejected';
                $subscription->rejected_at = now();
                $subscription->reserved_weekly_capacity_kg = 0;
            }

            $subscription->review_notes = $notes;
            $subscription->reviewed_by = null;
            $subscription->save();

            return [
                'success' => true,
                'message' => $decision === 'approve'
                    ? 'Pengajuan berhasil disetujui.'
                    : 'Pengajuan ditolak dan kapasitas telah dikembalikan.',
                'subscription' => $subscription,
            ];
        }, attempts: 3);

        if (!$result['success']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        $subscription = $result['subscription'];

        $this->table(
            ['Informasi', 'Hasil'],
            [
                ['Kode', $subscription->subscription_code],
                ['Status', $subscription->status],
                ['Payment', $subscription->payment_status],
                ['Catatan', $subscription->review_notes],
            ]
        );

        return self::SUCCESS;
    }
}