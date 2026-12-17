<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalOrganizationService;
use App\Support\GatewayPayload;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function __construct(
        private readonly PortalOrganizationService $organization,
        private readonly GatewayPayload $payload,
    ) {}

    public function show(Request $request): View
    {
        $organizationData = $this->payload->redact($this->payload->record($this->organization->profile($request->user())));

        return view('portal.organization', [
            'organizationData' => $organizationData,
        ]);
    }
}
