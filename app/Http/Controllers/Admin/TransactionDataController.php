<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\TransactionDataService;
use App\Support\GatewayPayload;
use App\Support\TransactionDataTable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionDataController extends Controller
{
    public function __construct(
        private readonly TransactionDataService $data,
        private readonly GatewayPayload $payload,
    ) {}

    public function tagihans(Request $request): View
    {
        return $this->renderResource($request, 'tagihans', 'Data Tagihan');
    }

    public function pembayarans(Request $request): View
    {
        return $this->renderResource($request, 'pembayarans', 'Data Pembayaran');
    }

    public function transactions(Request $request): View
    {
        return $this->renderResource($request, 'transactions', 'Data Transaksi');
    }

    public function logs(Request $request): View
    {
        return $this->renderResource($request, 'logs', 'Log Bank');
    }

    public function transaction(Request $request, string $transaction): View
    {
        $responsePayload = $this->data->find($request->user(), $transaction);
        $transactionData = $this->payload->redact($this->payload->record($responsePayload));

        return view('admin.data.transaction-show', [
            'transactionId' => $transaction,
            'transactionData' => $transactionData,
            'requestPayloadText' => $this->formatPayload($transactionData['request_payload'] ?? null),
            'responsePayloadText' => $this->formatPayload($transactionData['response_payload'] ?? null),
        ]);
    }

    public function log(Request $request, string $log): View
    {
        $responsePayload = $this->data->findLog($request->user(), $log);
        $logData = $this->payload->redact($this->payload->record($responsePayload));

        return view('admin.data.log-show', [
            'logId' => $log,
            'logData' => $logData,
            'payloadText' => $this->formatPayload($logData['payload'] ?? null),
        ]);
    }

    private function renderResource(Request $request, string $resource, string $title): View
    {
        $filters = TransactionDataTable::filters($request, $resource);
        $responsePayload = $this->data->paginate($request->user(), $resource, $filters);
        $items = array_map(
            fn (mixed $item): mixed => $this->payload->redact($item),
            $this->payload->items($responsePayload),
        );
        $paginator = $this->payload->paginateItems($items, $responsePayload, $request);

        return view('admin.data.index', [
            'resource' => $resource,
            'title' => $title,
            'description' => $resource === 'logs'
                ? 'Riwayat request/response H2H, pembuatan tagihan, dan inquiry lintas tenant. Field sensitif diredaksi sebelum ditampilkan.'
                : 'Data read-only lintas tenant. Field sensitif diredaksi sebelum ditampilkan.',
            'columns' => TransactionDataTable::columns($resource, true),
            'filterFields' => TransactionDataTable::filterFields($resource),
            'filterOptions' => TransactionDataTable::filterOptions($resource),
            'filterCriteria' => TransactionDataTable::filterCriteria($resource),
            'activeFilter' => TransactionDataTable::activeCriterion($request, $resource, $filters),
            'paginator' => $paginator,
            'filters' => $filters,
            'perPageOptions' => TransactionDataTable::perPageOptions($resource),
            'perPage' => (int) ($filters['per_page'] ?? 50),
        ]);
    }

    private function formatPayload(mixed $payload): ?string
    {
        if (is_string($payload)) {
            $trimmed = trim($payload);

            if ($trimmed === '') {
                return null;
            }

            $decoded = json_decode($trimmed, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $trimmed;
            }

            $payload = $decoded;
        }

        if ($payload === null || $payload === '' || $payload === []) {
            return null;
        }

        if (is_array($payload)) {
            $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $encoded === false ? null : $encoded;
        }

        return (string) $payload;
    }
}
