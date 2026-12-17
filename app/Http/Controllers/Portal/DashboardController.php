<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalOrganizationService;
use App\Support\GatewayPayload;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PortalOrganizationService $organization,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $organizationData = $this->payload->record($this->organization->profile($request->user()));

        return view('portal.dashboard', [
            'organizationData' => $organizationData,
        ]);
    }
}
