<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateNotifyUrlRequest;
use App\Services\Portal\PortalReferralNotifyConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifyUrlController extends Controller
{
    public function __construct(private readonly PortalReferralNotifyConfigService $configs) {}

    public function updateParent(UpdateNotifyUrlRequest $request, string $parentId): RedirectResponse
    {
        $this->configs->updateParentNotifyUrl($request->user(), $parentId, (string) $request->validated('url'));

        return redirect()
            ->back()
            ->with('status', 'URL induk berhasil diperbarui.');
    }

    public function destroyParent(Request $request, string $parentId): RedirectResponse
    {
        $this->configs->revokeParentNotifyUrl($request->user(), $parentId);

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
