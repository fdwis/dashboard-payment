<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalTransactionDataService;
use App\Support\GatewayPayload;
use App\Support\TransactionDataTable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionDataController extends Controller
{
    public function __construct(
        private readonly PortalTransactionDataService $data,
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

    private function renderResource(Request $request, string $resource, string $title): View
    {
        $filters = TransactionDataTable::filters($request, $resource);
        $responsePayload = $this->data->paginate($request->user(), $resource, $filters);
        $items = array_map(
            fn (mixed $item): mixed => $this->payload->redact($item),
            $this->payload->items($responsePayload),
        );
        $paginator = $this->payload->paginateItems($items, $responsePayload, $request);

        return view('portal.data.index', [
            'resource' => $resource,
            'title' => $title,
            'description' => $resource === 'logs'
                ? 'Riwayat request/response H2H dan aktivitas tagihan organisasi Anda. Field sensitif diredaksi sebelum ditampilkan.'
                : 'Data read-only tenant-scoped. Field sensitif diredaksi sebelum ditampilkan.',
            'columns' => TransactionDataTable::columns($resource),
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
}
