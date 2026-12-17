<?php

$parseRootUserIds = static function (?string $value): array {
    if (! is_string($value) || trim($value) === '') {
        return [];
    }

    $ids = [];

    foreach (explode(',', $value) as $candidate) {
        $candidate = trim($candidate);

        if ($candidate === '' || ! ctype_digit($candidate) || (int) $candidate <= 0) {
            return [];
        }

        $ids[] = (int) $candidate;
    }

    return array_values(array_unique($ids));
};

return [
    'root_user_ids' => $parseRootUserIds(env('DASHBOARD_ROOT_USER_IDS')),

    'migrations' => [
        'table' => 'dashboard_migrations',
    ],

    'session' => [
        'idle_timeout_minutes' => 30,
        'absolute_timeout_minutes' => 480,
        'keys' => [
            'last_activity_at' => 'auth.last_activity_at',
            'full_login_at' => 'auth.full_login_at',
            'mfa_pending' => 'auth.mfa_pending',
        ],
    ],

    'mfa' => [
        'otp_length' => 6,
        'otp_ttl_minutes' => 5,
        'max_attempts' => 5,
        'resend_cooldown_seconds' => 60,
    ],

    'password' => [
        'min_length' => 8,
        'max_length' => 255,
    ],

    'mail' => [
        'queue' => env('DASHBOARD_MAIL_QUEUE', 'dashboard-mail'),
    ],
];
