<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'STARTER',
                'name' => 'Starter',
                'description' => 'Pengantaran mandiri limbah organik ke titik pengumpulan MAGGORA.',
                'service_mode' => 'self_drop_off',
                'billing_period' => 'monthly',
                'requires_pickup' => false,
                'includes_output_rights' => false,
                'includes_impact_report' => false,
                'dedicated_colony' => false,
                'sort_order' => 1,
            ],
            [
                'code' => 'BUSINESS',
                'name' => 'Business',
                'description' => 'Penjemputan terjadwal dan pengolahan limbah organik oleh Host MAGGORA.',
                'service_mode' => 'scheduled_pickup',
                'billing_period' => 'monthly',
                'requires_pickup' => true,
                'includes_output_rights' => false,
                'includes_impact_report' => false,
                'dedicated_colony' => false,
                'sort_order' => 2,
            ],
            [
                'code' => 'BUSINESS_PLUS',
                'name' => 'Business Plus',
                'description' => 'Layanan Business dengan hak mengambil hasil pengolahan dan laporan dampak.',
                'service_mode' => 'scheduled_pickup',
                'billing_period' => 'monthly',
                'requires_pickup' => true,
                'includes_output_rights' => true,
                'includes_impact_report' => true,
                'dedicated_colony' => false,
                'sort_order' => 3,
            ],
            [
                'code' => 'ENTERPRISE',
                'name' => 'Enterprise',
                'description' => 'Kontrak tahunan dengan koloni khusus, penjemputan berdasarkan SLA, dan laporan ESG.',
                'service_mode' => 'dedicated_service',
                'billing_period' => 'yearly',
                'requires_pickup' => true,
                'includes_output_rights' => true,
                'includes_impact_report' => true,
                'dedicated_colony' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $data) {
            $plan = Plan::query()
                ->where('code', $data['code'])
                ->first();

            $isNew = !$plan;

            $plan ??= new Plan();

            foreach ($data as $key => $value) {
                $plan->{$key} = $value;
            }

            $plan->is_active = true;

            if ($isNew) {
                $plan->weekly_capacity_kg = null;
                $plan->price = null;
            }

            $plan->save();
        }
    }
}