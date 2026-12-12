<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'platform.commission_percent' => config('kampusjasa.platform.commission_percent_default', 7),
            'platform.mdr_bearer' => config('kampusjasa.platform.mdr_bearer_default', 'platform'),
            'platform.min_payout' => config('kampusjasa.platform.min_payout', 50000),
            'platform.service_fee_percent' => config('kampusjasa.platform.service_fee_percent', 0),
            'platform.payout_requires_admin_approval' => true,
            'orders.provider_response_minutes' => config('kampusjasa.orders.provider_response_minutes', 15),
            'orders.payment_window_minutes' => config('kampusjasa.orders.payment_window_minutes', 60),
            'orders.auto_close_hours' => config('kampusjasa.orders.auto_close_hours', 72),
            'orders.escrow_release_hours' => config('kampusjasa.orders.escrow_release_hours', 72),
            'orders.dispute_window_hours' => config('kampusjasa.orders.dispute_window_hours', 72),
            'ai.daily_conversation_quota' => config('kampusjasa.ai.daily_conversation_quota', 20),
            'ai.context_messages' => config('kampusjasa.ai.context_messages', 20),
            'ai.monthly_budget_idr' => config('kampusjasa.ai.monthly_budget_idr', 500000),
            'retention.ai_transcript_days' => config('kampusjasa.retention.ai_transcript_days', 90),
            'retention.inactive_account_days' => config('kampusjasa.retention.inactive_account_days', 730),
        ];

        foreach ($defaults as $key => $value) {
            $exists = DB::table('pengaturan')->where('kunci', $key)->exists();

            if (! $exists) {
                Settings::set($key, $value);
            }
        }

        Settings::flush();
    }
}
