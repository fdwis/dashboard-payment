<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateNotifyUrlRequest;
use App\Services\Admin\ReferralNotifyConfigService;
use App\Services\Admin\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifyUrlController extends Controller
{
    public function __construct(
        private readonly ReferralService $referrals,
        private readonly ReferralNotifyConfigService $configs,
    ) {}

    public function updateParent(UpdateNotifyUrlRequest $request, string $referralClient): RedirectResponse
    {
        $this->referrals->updateNotifyUrl($request->user(), $referralClient, (string) $request->validated('url'));

        return redirect()
            ->back()
            ->with('status', 'URL induk berhasil diperbarui.');
    }

    public function destroyParent(Request $request, string $referralClient): RedirectResponse
    {
        $this->referrals->revokeNotifyUrl($request->user(), $referralClient);

        return redirect()
            ->back()
            ->with('status', 'URL induk berhasil dicabut.');
    }

    public function updateConfig(UpdateNotifyUrlRequest $request, string $config): RedirectResponse
    {
        $this->configs->updateNotifyUrl($request->user(), $config, (string) $request->validated('url'));

        return redirect()
            ->back()
            ->with('status', 'URL anak berhasil diperbarui.');
    }

    public function destroyConfig(Request $request, string $config): RedirectResponse
    {
        $this->configs->revokeNotifyUrl($request->user(), $config);

        return redirect()
            ->back()
            ->with('status', 'URL anak berhasil dicabut.');
    }
}
