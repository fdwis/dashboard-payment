<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AuditLogService;
use App\Support\AuditChanges;
use App\Support\GatewayPayload;
use App\Support\UiValue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogService $logs,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['subject_type', 'subject_id', 'actor_user_id', 'event', 'date_from', 'date_to', 'per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->logs->paginate($request->user(), $filters);
        $items = array_map(
            fn (mixed $item): mixed => $this->payload->redact($item),
            $this->payload->items($responsePayload),
        );
        $paginator = $this->payload->paginateItems($items, $responsePayload, $request);

        return view('admin.audit-logs.index', [
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $responsePayload = $this->logs->find($request->user(), $id);
        $logData = $this->payload->redact($this->payload->record($responsePayload));
        $logData['actor_label'] = UiValue::auditActorLabel($logData);
        $logData['organization_label'] = UiValue::auditOrganizationLabel($logData);

        return view('admin.audit-logs.show', [
            'logId' => $id,
            'logData' => $logData,
            'auditChanges' => AuditChanges::summarize($logData['changes'] ?? null),
        ]);
    }
}
