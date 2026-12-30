<?php

namespace App\Support;

use App\Models\User;

class RoleMatrix
{
    public function __construct(private readonly RootProtection $rootProtection) {}

    public const ADMIN_DASHBOARD_VIEW = 'admin.dashboard.view';

    public const ADMIN_ORGANIZATIONS_MANAGE = 'admin.organizations.manage';

    public const ADMIN_EXTERNAL_USERS_MANAGE = 'admin.external-users.manage';

    public const ADMIN_INTERNAL_ROLES_MANAGE = 'admin.internal-roles.manage';

    public const ADMIN_OAUTH_CLIENTS_MANAGE = 'admin.oauth-clients.manage';

    public const ADMIN_REFERRAL_VIEW = 'admin.referral.view';

    public const ADMIN_REFERRAL_MANAGE = 'admin.referral.manage';

    public const ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW = 'admin.referral-notify-config.view';

    public const ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE = 'admin.referral-notify-config.manage';

    public const ADMIN_WEBHOOK_KEYS_MANAGE = 'admin.webhook-keys.manage';

    public const ADMIN_IP_WHITELIST_VIEW = 'admin.ip-whitelist.view';

    public const ADMIN_IP_WHITELIST_MANAGE = 'admin.ip-whitelist.manage';

    public const ADMIN_NOTIFY_LOGS_VIEW = 'admin.notify-logs.view';

    public const ADMIN_NOTIFY_LOGS_RETRY = 'admin.notify-logs.retry';

    public const ADMIN_DATA_VIEW = 'admin.data.view';

    public const ADMIN_AUDIT_LOGS_VIEW = 'admin.audit-logs.view';

    public const ADMIN_SANDBOX_LINKS_MANAGE = 'admin.sandbox-links.manage';

    public const PORTAL_DASHBOARD_VIEW = 'portal.dashboard.view';

    public const PORTAL_ORGANIZATION_VIEW = 'portal.organization.view';

    public const PORTAL_OAUTH_CLIENT_VIEW = 'portal.oauth-client.view';

    public const PORTAL_OAUTH_CLIENT_MANAGE = 'portal.oauth-client.manage';

    public const PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW = 'portal.referral-notify-config.view';

    public const PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE = 'portal.referral-notify-config.manage';

    public const PORTAL_NOTIFY_URL_MANAGE = 'portal.notify-url.manage';

    public const PORTAL_WEBHOOK_KEYS_VIEW = 'portal.webhook-keys.view';

    public const PORTAL_WEBHOOK_KEYS_MANAGE = 'portal.webhook-keys.manage';

    public const PORTAL_IP_WHITELIST_VIEW = 'portal.ip-whitelist.view';

    public const PORTAL_IP_WHITELIST_MANAGE = 'portal.ip-whitelist.manage';

    public const PORTAL_NOTIFY_LOGS_VIEW = 'portal.notify-logs.view';

    public const PORTAL_NOTIFY_LOGS_RETRY = 'portal.notify-logs.retry';

    public const PORTAL_DATA_VIEW = 'portal.data.view';

    public const PORTAL_AUDIT_LOGS_VIEW = 'portal.audit-logs.view';

    public const PORTAL_SANDBOX_WEBHOOK_TEST = 'portal.sandbox-webhook-test';

    /**
     * @var list<string>
     */
    private const INTERNAL_SUPER_ADMIN_CAPABILITIES = [
        self::ADMIN_DASHBOARD_VIEW,
        self::ADMIN_ORGANIZATIONS_MANAGE,
        self::ADMIN_EXTERNAL_USERS_MANAGE,
        self::ADMIN_OAUTH_CLIENTS_MANAGE,
        self::ADMIN_REFERRAL_VIEW,
        self::ADMIN_REFERRAL_MANAGE,
        self::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW,
        self::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE,
        self::ADMIN_WEBHOOK_KEYS_MANAGE,
        self::ADMIN_IP_WHITELIST_VIEW,
        self::ADMIN_IP_WHITELIST_MANAGE,
        self::ADMIN_NOTIFY_LOGS_VIEW,
        self::ADMIN_NOTIFY_LOGS_RETRY,
        self::ADMIN_DATA_VIEW,
        self::ADMIN_AUDIT_LOGS_VIEW,
        self::ADMIN_SANDBOX_LINKS_MANAGE,
    ];

    /**
     * @var list<string>
     */
    private const INTERNAL_STAFF_CAPABILITIES = [
        self::ADMIN_DASHBOARD_VIEW,
        self::ADMIN_REFERRAL_VIEW,
        self::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW,
        self::ADMIN_IP_WHITELIST_VIEW,
        self::ADMIN_NOTIFY_LOGS_VIEW,
        self::ADMIN_NOTIFY_LOGS_RETRY,
        self::ADMIN_DATA_VIEW,
        self::ADMIN_AUDIT_LOGS_VIEW,
    ];

    /**
     * @var list<string>
     */
    private const EXTERNAL_OWNER_CAPABILITIES = [
        self::PORTAL_DASHBOARD_VIEW,
        self::PORTAL_ORGANIZATION_VIEW,
        self::PORTAL_OAUTH_CLIENT_VIEW,
        self::PORTAL_OAUTH_CLIENT_MANAGE,
        self::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW,
        self::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE,
        self::PORTAL_NOTIFY_URL_MANAGE,
        self::PORTAL_WEBHOOK_KEYS_VIEW,
        self::PORTAL_WEBHOOK_KEYS_MANAGE,
        self::PORTAL_IP_WHITELIST_VIEW,
        self::PORTAL_IP_WHITELIST_MANAGE,
        self::PORTAL_NOTIFY_LOGS_VIEW,
        self::PORTAL_NOTIFY_LOGS_RETRY,
        self::PORTAL_DATA_VIEW,
        self::PORTAL_AUDIT_LOGS_VIEW,
        self::PORTAL_SANDBOX_WEBHOOK_TEST,
    ];

    /**
     * @var list<string>
     */
    private const EXTERNAL_ADMIN_CAPABILITIES = [
        self::PORTAL_DASHBOARD_VIEW,
        self::PORTAL_ORGANIZATION_VIEW,
        self::PORTAL_OAUTH_CLIENT_VIEW,
        self::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW,
        self::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE,
        self::PORTAL_NOTIFY_URL_MANAGE,
        self::PORTAL_IP_WHITELIST_VIEW,
        self::PORTAL_IP_WHITELIST_MANAGE,
        self::PORTAL_NOTIFY_LOGS_VIEW,
        self::PORTAL_NOTIFY_LOGS_RETRY,
        self::PORTAL_DATA_VIEW,
        self::PORTAL_AUDIT_LOGS_VIEW,
        self::PORTAL_SANDBOX_WEBHOOK_TEST,
    ];

    /**
     * @var list<string>
     */
    private const EXTERNAL_MEMBER_CAPABILITIES = [
        self::PORTAL_DASHBOARD_VIEW,
        self::PORTAL_ORGANIZATION_VIEW,
        self::PORTAL_OAUTH_CLIENT_VIEW,
        self::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW,
        self::PORTAL_IP_WHITELIST_VIEW,
        self::PORTAL_NOTIFY_LOGS_VIEW,
        self::PORTAL_DATA_VIEW,
        self::PORTAL_AUDIT_LOGS_VIEW,
    ];

    public function allows(?User $user, string $capability): bool
    {
        return in_array($capability, $this->capabilitiesFor($user), true);
    }

    /**
     * @return list<string>
     */
    public function capabilitiesFor(?User $user): array
    {
        if (! $user instanceof User || ! $user->hasValidAccountConfiguration()) {
            return [];
        }

        if ($user->isInternal()) {
            if ($user->role === User::ROLE_SUPER_ADMIN) {
                $capabilities = self::INTERNAL_SUPER_ADMIN_CAPABILITIES;

                if ($this->isRoot($user)) {
                    $capabilities[] = self::ADMIN_INTERNAL_ROLES_MANAGE;
                }

                return $capabilities;
            }

            if ($user->role === User::ROLE_ADMIN) {
                return self::INTERNAL_STAFF_CAPABILITIES;
            }

            return [];
        }

        if ($user->isExternal()) {
            return match ($user->organization_role) {
                User::ORGANIZATION_ROLE_OWNER => self::EXTERNAL_OWNER_CAPABILITIES,
                User::ORGANIZATION_ROLE_ADMIN => self::EXTERNAL_ADMIN_CAPABILITIES,
                User::ORGANIZATION_ROLE_MEMBER => self::EXTERNAL_MEMBER_CAPABILITIES,
                default => [],
            };
        }

        return [];
    }

    public function isRoot(User $user): bool
    {
        return $this->rootProtection->isRoot($user);
    }
}
