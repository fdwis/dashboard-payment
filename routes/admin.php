<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExternalUserController;
use App\Http\Controllers\Admin\InternalRoleController;
use App\Http\Controllers\Admin\IpWhitelistController;
use App\Http\Controllers\Admin\NotifyLogController;
use App\Http\Controllers\Admin\NotifyUrlController;
use App\Http\Controllers\Admin\OAuthClientController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\ReferralController;
use App\Http\Controllers\Admin\ReferralNotifyConfigController;
use App\Http\Controllers\Admin\SandboxLinkController;
use App\Http\Controllers\Admin\TransactionDataController;
use App\Http\Controllers\Admin\WebhookKeyController;
use App\Http\Middleware\EnsureSandboxLinksAvailable;
use App\Support\RoleMatrix;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('role:'.RoleMatrix::ADMIN_DASHBOARD_VIEW)
    ->name('dashboard');

Route::middleware('role:'.RoleMatrix::ADMIN_ORGANIZATIONS_MANAGE)->group(function () {
    Route::get('/organizations', [OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('/organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('/organizations', [OrganizationController::class, 'store'])->name('organizations.store');
    Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])
        ->whereNumber('organization')
        ->name('organizations.show');
    Route::patch('/organizations/{organization}', [OrganizationController::class, 'update'])
        ->whereNumber('organization')
        ->name('organizations.update');
    Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])
        ->whereNumber('organization')
        ->name('organizations.destroy');
});

Route::middleware('role:'.RoleMatrix::ADMIN_EXTERNAL_USERS_MANAGE)->group(function () {
    Route::get('/organizations/{organization}/users', [ExternalUserController::class, 'index'])
        ->whereNumber('organization')
        ->name('organizations.users.index');
    Route::post('/organizations/{organization}/users', [ExternalUserController::class, 'store'])
        ->whereNumber('organization')
        ->name('organizations.users.store');
    Route::get('/organizations/{organization}/users/create', [ExternalUserController::class, 'create'])
        ->whereNumber('organization')
        ->name('organizations.users.create');
    Route::get('/organizations/{organization}/users/{user}', [ExternalUserController::class, 'show'])
        ->whereNumber('organization')
        ->whereNumber('user')
        ->name('organizations.users.show');
    Route::patch('/users/{user}/status', [ExternalUserController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('users.status.update');
});

Route::middleware('role:'.RoleMatrix::ADMIN_INTERNAL_ROLES_MANAGE)->group(function () {
    Route::get('/internal-users', [InternalRoleController::class, 'index'])->name('internal-users.index');
    Route::patch('/users/{user}/role', [InternalRoleController::class, 'updateRole'])
        ->whereNumber('user')
        ->name('users.role.update');
});

Route::middleware([EnsureSandboxLinksAvailable::class, 'role:'.RoleMatrix::ADMIN_SANDBOX_LINKS_MANAGE])->group(function () {
    Route::get('/sandbox-links', [SandboxLinkController::class, 'index'])->name('sandbox-links.index');
    Route::post('/sandbox-links', [SandboxLinkController::class, 'store'])->name('sandbox-links.store');
});

Route::middleware('role:'.RoleMatrix::ADMIN_OAUTH_CLIENTS_MANAGE)->group(function () {
    Route::get('/oauth-clients', [OAuthClientController::class, 'index'])->name('oauth-clients.index');
    Route::get('/oauth-clients/create', [OAuthClientController::class, 'create'])->name('oauth-clients.create');
    Route::post('/oauth-clients', [OAuthClientController::class, 'store'])->name('oauth-clients.store');
    Route::get('/oauth-clients/{client}', [OAuthClientController::class, 'show'])->name('oauth-clients.show');
    Route::patch('/oauth-clients/{client}', [OAuthClientController::class, 'update'])->name('oauth-clients.update');
    Route::delete('/oauth-clients/{client}', [OAuthClientController::class, 'destroy'])->name('oauth-clients.destroy');
    Route::post('/oauth-clients/{client}/regenerate-secret', [OAuthClientController::class, 'regenerateSecret'])
        ->name('oauth-clients.regenerate-secret');
});

Route::get('/referral-clients/create', [ReferralController::class, 'create'])
    ->middleware('role:'.RoleMatrix::ADMIN_REFERRAL_MANAGE)
    ->name('referral-clients.create');
Route::get('/referral-clients', [ReferralController::class, 'index'])
    ->middleware('role:'.RoleMatrix::ADMIN_REFERRAL_VIEW)
    ->name('referral-clients.index');
Route::get('/referral-clients/{referralClient}', [ReferralController::class, 'show'])
    ->middleware('role:'.RoleMatrix::ADMIN_REFERRAL_VIEW)
    ->name('referral-clients.show');

Route::middleware('role:'.RoleMatrix::ADMIN_REFERRAL_MANAGE)->group(function () {
    Route::post('/referral-clients', [ReferralController::class, 'store'])->name('referral-clients.store');
    Route::patch('/referral-clients/{referralClient}', [ReferralController::class, 'update'])->name('referral-clients.update');
    Route::put('/referral-clients/{referralClient}/notify-url', [NotifyUrlController::class, 'updateParent'])
        ->name('referral-clients.notify-url.update');
    Route::delete('/referral-clients/{referralClient}/notify-url', [NotifyUrlController::class, 'destroyParent'])
        ->name('referral-clients.notify-url.destroy');
});

Route::get('/referral-notify-configs/create', [ReferralNotifyConfigController::class, 'create'])
    ->middleware('role:'.RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE)
    ->name('referral-notify-configs.create');
Route::get('/referral-notify-configs', [ReferralNotifyConfigController::class, 'index'])
    ->middleware('role:'.RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW)
    ->name('referral-notify-configs.index');
Route::get('/referral-notify-configs/{config}', [ReferralNotifyConfigController::class, 'show'])
    ->middleware('role:'.RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_VIEW)
    ->name('referral-notify-configs.show');

Route::middleware('role:'.RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE)->group(function () {
    Route::post('/referral-notify-configs', [ReferralNotifyConfigController::class, 'store'])
        ->name('referral-notify-configs.store');
    Route::patch('/referral-notify-configs/{config}', [ReferralNotifyConfigController::class, 'update'])
        ->name('referral-notify-configs.update');
    Route::delete('/referral-notify-configs/{config}', [ReferralNotifyConfigController::class, 'destroy'])
        ->name('referral-notify-configs.destroy');
    Route::post('/referral-notify-configs/{config}/restore', [ReferralNotifyConfigController::class, 'restore'])
        ->name('referral-notify-configs.restore');
    Route::put('/referral-notify-configs/{config}/notify-url', [NotifyUrlController::class, 'updateConfig'])
        ->name('referral-notify-configs.notify-url.update');
    Route::delete('/referral-notify-configs/{config}/notify-url', [NotifyUrlController::class, 'destroyConfig'])
        ->name('referral-notify-configs.notify-url.destroy');
});

Route::middleware('role:'.RoleMatrix::ADMIN_WEBHOOK_KEYS_MANAGE)->group(function () {
    Route::get('/referral-clients/{parent}/webhook-keys', [WebhookKeyController::class, 'index'])
        ->name('referral-clients.webhook-keys.index');
    Route::post('/referral-clients/{parent}/webhook-keys', [WebhookKeyController::class, 'store'])
        ->name('referral-clients.webhook-keys.store');
    Route::post('/webhook-keys/{keyId}/activate', [WebhookKeyController::class, 'activate'])
        ->name('webhook-keys.activate');
    Route::post('/webhook-keys/{keyId}/revoke', [WebhookKeyController::class, 'revoke'])
        ->name('webhook-keys.revoke');
});

Route::middleware('role:'.RoleMatrix::ADMIN_IP_WHITELIST_VIEW)->group(function () {
    Route::get('/ip-whitelists', [IpWhitelistController::class, 'index'])->name('ip-whitelists.index');
    Route::get('/ip-whitelists/{id}', [IpWhitelistController::class, 'show'])
        ->whereNumber('id')
        ->name('ip-whitelists.show');
});

Route::middleware('role:'.RoleMatrix::ADMIN_IP_WHITELIST_MANAGE)->group(function () {
    Route::get('/ip-whitelists/create', [IpWhitelistController::class, 'create'])->name('ip-whitelists.create');
    Route::post('/ip-whitelists', [IpWhitelistController::class, 'store'])->name('ip-whitelists.store');
    Route::patch('/ip-whitelists/{id}', [IpWhitelistController::class, 'update'])
        ->whereNumber('id')
        ->name('ip-whitelists.update');
    Route::delete('/ip-whitelists/{id}', [IpWhitelistController::class, 'destroy'])
        ->whereNumber('id')
        ->name('ip-whitelists.destroy');
});

Route::middleware('role:'.RoleMatrix::ADMIN_NOTIFY_LOGS_VIEW)->group(function () {
    Route::get('/notify-logs', [NotifyLogController::class, 'index'])->name('notify-logs.index');
    Route::get('/notify-logs/{id}', [NotifyLogController::class, 'show'])->name('notify-logs.show');
});

Route::middleware('role:'.RoleMatrix::ADMIN_NOTIFY_LOGS_RETRY)->group(function () {
    Route::post('/notify-logs/retry-failed', [NotifyLogController::class, 'retryFailed'])->name('notify-logs.retry-failed');
    Route::post('/notify-logs/{id}/retry', [NotifyLogController::class, 'retry'])->name('notify-logs.retry');
});

Route::middleware('role:'.RoleMatrix::ADMIN_DATA_VIEW)->group(function () {
    Route::get('/tagihans', [TransactionDataController::class, 'tagihans'])->name('tagihans.index');
    Route::get('/pembayarans', [TransactionDataController::class, 'pembayarans'])->name('pembayarans.index');
    Route::get('/transactions', [TransactionDataController::class, 'transactions'])->name('transactions.index');
    Route::get('/transactions/{id}', [TransactionDataController::class, 'transaction'])->whereNumber('id')->name('transactions.show');
    Route::get('/logs', [TransactionDataController::class, 'logs'])->name('logs.index');
    Route::get('/logs/{id}', [TransactionDataController::class, 'log'])->whereNumber('id')->name('logs.show');
});

Route::middleware('role:'.RoleMatrix::ADMIN_AUDIT_LOGS_VIEW)->group(function () {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');
});
