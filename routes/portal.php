<?php

use App\Http\Controllers\Portal\AuditLogController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\IpWhitelistController;
use App\Http\Controllers\Portal\NotifyLogController;
use App\Http\Controllers\Portal\NotifyUrlController;
use App\Http\Controllers\Portal\OAuthClientController;
use App\Http\Controllers\Portal\OrganizationController;
use App\Http\Controllers\Portal\ReferralNotifyConfigController;
use App\Http\Controllers\Portal\SandboxHandoffController;
use App\Http\Controllers\Portal\SandboxWebhookTestController;
use App\Http\Controllers\Portal\TransactionDataController;
use App\Http\Controllers\Portal\WebhookKeyController;
use App\Http\Middleware\EnsureSandboxWebhookTestAvailable;
use App\Support\RoleMatrix;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('role:'.RoleMatrix::PORTAL_DASHBOARD_VIEW)
    ->name('dashboard');

Route::get('/organization', [OrganizationController::class, 'show'])
    ->middleware('role:'.RoleMatrix::PORTAL_ORGANIZATION_VIEW)
    ->name('organization');

Route::post('/sandbox/handoff', SandboxHandoffController::class)
    ->middleware('role:'.RoleMatrix::PORTAL_DASHBOARD_VIEW)
    ->name('sandbox.handoff');

Route::middleware([EnsureSandboxWebhookTestAvailable::class, 'role:'.RoleMatrix::PORTAL_SANDBOX_WEBHOOK_TEST])->group(function () {
    Route::get('/sandbox/webhook-test', [SandboxWebhookTestController::class, 'index'])
        ->name('sandbox.webhook-test.index');
    Route::post('/sandbox/webhook-test', [SandboxWebhookTestController::class, 'submit'])
        ->name('sandbox.webhook-test.submit');
    Route::post('/sandbox/webhook-test/payload', [SandboxWebhookTestController::class, 'generatePayload'])
        ->name('sandbox.webhook-test.payload');
    Route::post('/sandbox/webhook-test/generate', [SandboxWebhookTestController::class, 'generatePayload'])
        ->name('sandbox.webhook-test.generate');
    Route::post('/sandbox/webhook-test/send', [SandboxWebhookTestController::class, 'send'])
        ->name('sandbox.webhook-test.send');
});

Route::get('/oauth-client', [OAuthClientController::class, 'show'])
    ->middleware('role:'.RoleMatrix::PORTAL_OAUTH_CLIENT_VIEW)
    ->name('oauth-client.show');

Route::middleware('role:'.RoleMatrix::PORTAL_OAUTH_CLIENT_MANAGE)->group(function () {
    Route::patch('/oauth-client', [OAuthClientController::class, 'update'])
        ->name('oauth-client.update');
    Route::post('/oauth-client/regenerate-secret', [OAuthClientController::class, 'regenerateSecret'])
        ->name('oauth-client.regenerate-secret');
});

Route::get('/referral-notify-configs/create', [ReferralNotifyConfigController::class, 'create'])
    ->middleware('role:'.RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE)
    ->name('referral-notify-configs.create');

Route::get('/referral-notify-configs', [ReferralNotifyConfigController::class, 'index'])
    ->middleware('role:'.RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW)
    ->name('referral-notify-configs.index');

Route::get('/referral-notify-configs/{config}', [ReferralNotifyConfigController::class, 'show'])
    ->middleware('role:'.RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_VIEW)
    ->name('referral-notify-configs.show');

Route::middleware('role:'.RoleMatrix::PORTAL_REFERRAL_NOTIFY_CONFIG_MANAGE)->group(function () {
    Route::post('/referral-notify-configs', [ReferralNotifyConfigController::class, 'store'])
        ->name('referral-notify-configs.store');
    Route::patch('/referral-notify-configs/{config}', [ReferralNotifyConfigController::class, 'update'])
        ->name('referral-notify-configs.update');
    Route::delete('/referral-notify-configs/{config}', [ReferralNotifyConfigController::class, 'destroy'])
        ->name('referral-notify-configs.destroy');
    Route::post('/referral-notify-configs/{config}/restore', [ReferralNotifyConfigController::class, 'restore'])
        ->name('referral-notify-configs.restore');
});

Route::middleware('role:'.RoleMatrix::PORTAL_NOTIFY_URL_MANAGE)->group(function () {
    Route::put('/referral-notify-configs/{config}/notify-url', [NotifyUrlController::class, 'updateConfig'])
        ->name('referral-notify-configs.notify-url.update');
    Route::delete('/referral-notify-configs/{config}/notify-url', [NotifyUrlController::class, 'destroyConfig'])
        ->name('referral-notify-configs.notify-url.destroy');
    Route::put('/referral-clients/{parentId}/notify-url', [NotifyUrlController::class, 'updateParent'])
        ->name('referral-clients.notify-url.update');
    Route::delete('/referral-clients/{parentId}/notify-url', [NotifyUrlController::class, 'destroyParent'])
        ->name('referral-clients.notify-url.destroy');
});

Route::middleware('role:'.RoleMatrix::PORTAL_WEBHOOK_KEYS_MANAGE)->group(function () {
    Route::get('/referral-clients/{parentId}/webhook-keys', [WebhookKeyController::class, 'index'])
        ->name('referral-clients.webhook-keys.index');
    Route::post('/referral-clients/{parentId}/webhook-keys', [WebhookKeyController::class, 'store'])
        ->name('referral-clients.webhook-keys.store');
    Route::post('/webhook-keys/{keyId}/activate', [WebhookKeyController::class, 'activate'])
        ->name('webhook-keys.activate');
    Route::post('/webhook-keys/{keyId}/revoke', [WebhookKeyController::class, 'revoke'])
        ->name('webhook-keys.revoke');
});

Route::middleware('role:'.RoleMatrix::PORTAL_IP_WHITELIST_VIEW)->group(function () {
    Route::get('/ip-whitelists', [IpWhitelistController::class, 'index'])->name('ip-whitelists.index');
    Route::get('/ip-whitelists/{id}', [IpWhitelistController::class, 'show'])
        ->whereNumber('id')
        ->name('ip-whitelists.show');
});

Route::middleware('role:'.RoleMatrix::PORTAL_IP_WHITELIST_MANAGE)->group(function () {
    Route::get('/ip-whitelists/create', [IpWhitelistController::class, 'create'])->name('ip-whitelists.create');
    Route::post('/ip-whitelists', [IpWhitelistController::class, 'store'])->name('ip-whitelists.store');
    Route::patch('/ip-whitelists/{id}', [IpWhitelistController::class, 'update'])
        ->whereNumber('id')
        ->name('ip-whitelists.update');
    Route::delete('/ip-whitelists/{id}', [IpWhitelistController::class, 'destroy'])
        ->whereNumber('id')
        ->name('ip-whitelists.destroy');
});

Route::middleware('role:'.RoleMatrix::PORTAL_NOTIFY_LOGS_VIEW)->group(function () {
    Route::get('/notify-logs', [NotifyLogController::class, 'index'])->name('notify-logs.index');
    Route::get('/notify-logs/{id}', [NotifyLogController::class, 'show'])->name('notify-logs.show');
});

Route::middleware('role:'.RoleMatrix::PORTAL_NOTIFY_LOGS_RETRY)->group(function () {
    Route::post('/notify-logs/retry-failed', [NotifyLogController::class, 'retryFailed'])
        ->name('notify-logs.retry-failed');
    Route::post('/notify-logs/{id}/retry', [NotifyLogController::class, 'retry'])
        ->name('notify-logs.retry');
});

Route::middleware('role:'.RoleMatrix::PORTAL_DATA_VIEW)->group(function () {
    Route::get('/tagihans', [TransactionDataController::class, 'tagihans'])->name('tagihans.index');
    Route::get('/pembayarans', [TransactionDataController::class, 'pembayarans'])->name('pembayarans.index');
    Route::get('/transactions', [TransactionDataController::class, 'transactions'])->name('transactions.index');
    Route::get('/logs', [TransactionDataController::class, 'logs'])->name('logs.index');
});

Route::middleware('role:'.RoleMatrix::PORTAL_AUDIT_LOGS_VIEW)->group(function () {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');
});
