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

    'retention' => [
        'expired_auth_grace_hours' => max(24, (int) env('DASHBOARD_EXPIRED_AUTH_GRACE_HOURS', 24)),
        'login_attempts_days' => max(1, (int) env('DASHBOARD_LOGIN_ATTEMPTS_RETENTION_DAYS', 90)),
        'security_events_days' => max(1, (int) env('DASHBOARD_SECURITY_EVENTS_RETENTION_DAYS', 180)),
    ],

    'sandbox' => [
        'enabled' => filter_var(env('DASHBOARD_SANDBOX_E2E', false), FILTER_VALIDATE_BOOL),
        'invalid_notify_url' => env('DASHBOARD_SANDBOX_INVALID_NOTIFY_URL', 'http://127.0.0.1/notify'),
        'internal_user_id' => env('DASHBOARD_SANDBOX_INTERNAL_USER_ID'),
        'owner_user_id' => env('DASHBOARD_SANDBOX_OWNER_USER_ID'),
        'owner_organization_id' => env('DASHBOARD_SANDBOX_OWNER_ORGANIZATION_ID'),
        'member_user_id' => env('DASHBOARD_SANDBOX_MEMBER_USER_ID'),
        'member_organization_id' => env('DASHBOARD_SANDBOX_MEMBER_ORGANIZATION_ID'),
        'locked_referral_client_id' => env('DASHBOARD_SANDBOX_LOCKED_REFERRAL_CLIENT_ID'),
        'referral_config_id' => env('DASHBOARD_SANDBOX_REFERRAL_CONFIG_ID'),
        'inactive_owner_user_id' => env('DASHBOARD_SANDBOX_INACTIVE_OWNER_USER_ID'),
        'inactive_organization_id' => env('DASHBOARD_SANDBOX_INACTIVE_ORGANIZATION_ID'),
        'other_tenant_owner_user_id' => env('DASHBOARD_SANDBOX_OTHER_TENANT_OWNER_USER_ID'),
        'other_tenant_organization_id' => env('DASHBOARD_SANDBOX_OTHER_TENANT_ORGANIZATION_ID'),
        'other_tenant_audit_log_id' => env('DASHBOARD_SANDBOX_OTHER_TENANT_AUDIT_LOG_ID'),
    ],

    'rate_limits' => [
        'login' => ['attempts' => 5, 'decay_seconds' => 60],
        'login_ip' => ['attempts' => 20, 'decay_seconds' => 60],
        'mfa_verify' => ['attempts' => 10, 'decay_seconds' => 60],
        'mfa_resend' => ['attempts' => 3, 'decay_seconds' => 600],
        'password_reset_request' => ['attempts' => 3, 'decay_seconds' => 600],
        'password_reset_submit' => ['attempts' => 5, 'decay_seconds' => 600],
        'email_verification_resend' => ['attempts' => 3, 'decay_seconds' => 600],
        'email_change_request' => ['attempts' => 3, 'decay_seconds' => 600],
        'email_change_verify' => ['attempts' => 10, 'decay_seconds' => 600],
        'handoff' => ['attempts' => 10, 'decay_seconds' => 60],
    ],

    'email_verification' => [
        'signed_url_ttl_minutes' => 60,
        'resend_cooldown_seconds' => 60,
    ],

    'email_change' => [
        'ttl_minutes' => 60,
    ],
];
