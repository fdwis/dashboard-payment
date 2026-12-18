<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalNotifyLogService;
use App\Support\GatewayPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifyLogController extends Controller
{
    public function __construct(
        private readonly PortalNotifyLogService $logs,
        private readonly GatewayPayload $payload,
    ) {}

    public function index(Request $request): View
    {
        $filters = [];

        foreach (['status', 'transaction_id', 'event_id', 'endpoint', 'per_page', 'page'] as $key) {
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

        return view('portal.notify-logs.index', [
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $responsePayload = $this->logs->find($request->user(), $id);
        $logData = $this->payload->redact($this->payload->record($responsePayload));

        return view('portal.notify-logs.show', [
            'logId' => $id,
            'logData' => $logData,
        ]);
    }

    public function retry(Request $request, string $id): RedirectResponse
    {
        $this->logs->retry($request->user(), $id, $this->snapshotPayload($request));

        return redirect()
            ->back()
            ->with('status', 'Permintaan retry notify telah dikirim.');
    }

    public function retryFailed(Request $request): RedirectResponse
    {
        $this->logs->retryFailed($request->user(), $this->snapshotPayload($request));

        return redirect()
            ->back()
            ->with('status', 'Permintaan retry batch notify gagal telah dikirim.');
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotPayload(Request $request): array
    {
        $payload = [];

        foreach (['snapshot', 'endpoint', 'endpoint_version', 'updated_at'] as $key) {
            $value = $request->input($key);

            if (is_scalar($value) && (string) $value !== '') {
                $payload[$key] = $value;
            }
        }

        return $payload;
    }
}
