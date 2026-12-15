<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| KampusJasa platform configuration
|--------------------------------------------------------------------------
|
| Semua nilai di bawah ini adalah DEFAULT. Nilai yang dapat diubah admin
| disimpan di tabel `pengaturan` dan dibaca lewat App\Support\Settings,
| sehingga perubahan tidak memerlukan deploy ulang (FR-K10, SRS Bab 14).
|
*/

return [
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    'frontend_url' => env('FRONTEND_URL', 'https://beresinser.my.id'),

    'kampus' => [
        'nama' => env('KAMPUS_NAMA', 'Kampus Jasa'),
        'email_domains' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('KAMPUS_EMAIL_DOMAINS', 'kampus.ac.id,student.kampus.ac.id')),
        ))),
        'pusat_lat' => (float) env('KAMPUS_PUSAT_LAT', -6.2),
        'pusat_lng' => (float) env('KAMPUS_PUSAT_LNG', 106.816666),
        'radius_m' => (int) env('KAMPUS_RADIUS_M', 3000),
    ],

    'auth' => [
        'access_token_ttl_minutes' => (int) env('SANCTUM_ACCESS_TOKEN_TTL', 30),
        'refresh_token_ttl_days' => (int) env('SANCTUM_REFRESH_TOKEN_TTL_DAYS', 30),
        'idle_timeout_minutes' => (int) env('AUTH_IDLE_TIMEOUT_MINUTES', 30),
        'login_max_attempts' => 5,
        'login_decay_minutes' => 15,
        'otp_length' => 6,
        'otp_ttl_minutes' => 5,
        'otp_max_attempts' => 5,
        'password_reset_ttl_minutes' => 30,
        'password_min_length' => 10,
    ],

    'uploads' => [
        'disk' => env('UPLOAD_DISK', 'local'),
        'signed_url_ttl_minutes' => (int) env('UPLOAD_SIGNED_URL_TTL', 10),
        'chat_image_max_kb' => 5120,
        'service_photo_max_kb' => 5120,
        'ktm_max_kb' => 5120,
        'dispute_file_max_kb' => 10240,
        'dispute_max_files' => 10,
        'portfolio_max_items' => 12,
        'service_photos_min' => 1,
        'service_photos_max' => 5,
        'avatar_max_kb' => 2048,
    ],

    'platform' => [
        'commission_percent_default' => (float) env('PLATFORM_COMMISSION_PERCENT', 7),
        'commission_percent_min' => 5.0,
        'commission_percent_max' => 10.0,
        'min_payout' => (int) env('PLATFORM_MIN_PAYOUT', 50000),
        'payout_requires_admin_approval' => (bool) env('PLATFORM_PAYOUT_APPROVAL', true),
        'mdr_bearer_default' => env('PAYMENT_GATEWAY_MDR_BEARER', 'platform'),
        'service_fee_percent' => 0.0,
        'voucher_max_percent_of_order' => 50,
        'max_unpaid_orders_before_block' => 2,
        'order_code_length' => 6,
    ],

    'orders' => [
        'provider_response_minutes' => 15,
        'payment_window_minutes' => 60,
        'auto_close_hours' => 72,
        'escrow_release_hours' => 72,
        'payment_poll_after_minutes' => 2,
        'dispute_window_hours' => 72,
        'chat_close_after_order_closed_days' => 7,
        'review_edit_window_hours' => 24,
        'reschedule_min_notice_hours' => 1,
    ],

    'disputes' => [
        'evidence_extra_days' => 2,
        'reliability_penalty_on_loss' => 5,
    ],

    'sanctions' => [
        'minor_violations_for_medium' => 3,
        'minor_violation_window_days' => 90,
        'warning_days' => 30,
        'restriction_days' => 14,
        'suspension_days_min' => 30,
        'suspension_days_max' => 90,
        'appeal_window_days' => 7,
        'permanent_ban_appeal_window_days' => 14,
        'provider_disputes_for_restriction' => 3,
        'provider_dispute_window_days' => 30,
        'provider_restriction_days' => 14,
    ],

    'retention' => [
        'ai_transcript_days' => (int) env('AI_TRANSCRIPT_RETENTION_DAYS', 90),
        'inactive_account_days' => 730,
        'inactive_account_warning_days' => 30,
        'data_request_working_days' => 14,
    ],

    'catalog' => [
        'search_min_query_length' => 2,
        'search_max_results' => 50,
        'max_distance_km' => 3.0,
        'reliability_score_default' => 100,
        'top_provider_min_rating' => 4.5,
        'top_provider_min_completed' => 10,
    ],

    'requests' => [
        'max_offers' => 10,
        'expiry_days_default' => 7,
    ],

    'payments' => [
        'default_gateway' => env('PAYMENT_GATEWAY', 'sandbox'),
        'webhook_timestamp_tolerance' => (int) env('PAYMENT_GATEWAY_TIMESTAMP_TOLERANCE', 300),
        'webhook_secret' => (string) env('PAYMENT_GATEWAY_WEBHOOK_SECRET', ''),
        'simulate_failure' => (bool) env('PAYMENT_GATEWAY_SIMULATE_FAILURE', false),
        'mdr_percent' => (float) env('PAYMENT_GATEWAY_MDR_PERCENT', 0.7),
        'idempotency_ttl_hours' => 24,
        'settlement_currency' => 'IDR',
    ],

    'ai' => [
        'provider' => env('LLM_PROVIDER', 'fake'),
        'fake_scenario' => env('LLM_FAKE_SCENARIO', 'normal'),
        'timeout_seconds' => (int) env('LLM_TIMEOUT_SECONDS', 8),
        'max_answer_words' => 120,
        'daily_conversation_quota' => (int) env('AI_DAILY_CONVERSATION_QUOTA', 20),
        'context_messages' => (int) env('AI_CONTEXT_MESSAGES', 20),
        'low_confidence_threshold' => 0.45,
        'escalate_after_unresolved' => 2,
        'daily_token_budget' => (int) env('LLM_DAILY_TOKEN_BUDGET', 2000000),
        'monthly_budget_idr' => (int) env('LLM_MONTHLY_BUDGET_IDR', 500000),
        'budget_warning_percent' => 80,
        'cost_per_1k_input_tokens_idr' => 3,
        'cost_per_1k_output_tokens_idr' => 9,
        'max_conversation_cost_idr' => 150,
        'escalation_sla_hours' => 24,
        'retrieval_limit' => 3,
    ],

    'terms' => [
        'notice_days_before_effective' => 7,
    ],

    'security' => [
        'force_https' => (bool) env('FORCE_HTTPS', false),
        'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
        'allowed_origins' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'https://login.beresinser.my.id,https://beresinser.my.id,http://localhost:5173,http://localhost:3000')),
        ))),
    ],
];
