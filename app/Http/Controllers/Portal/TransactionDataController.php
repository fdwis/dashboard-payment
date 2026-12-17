<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalTransactionDataService;
use App\Support\GatewayPayload;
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
        return $this->renderResource($request, 'tagihans', 'Data Tagihan', [
            'id' => 'ID',
            'kode_tagihan' => 'Kode Tagihan',
            'nama' => 'Nama',
            'status' => 'Status',
            'total_amount' => 'Nominal',
            'created_at' => 'Dibuat',
        ]);
    }

    public function pembayarans(Request $request): View
    {
        return $this->renderResource($request, 'pembayarans', 'Data Pembayaran', [
            'id' => 'ID',
            'tagihan_id' => 'Tagihan',
            'status' => 'Status',
            'amount' => 'Nominal',
            'paid_at' => 'Dibayar Pada',
            'created_at' => 'Dibuat',
        ]);
    }

    public function transactions(Request $request): View
    {
        return $this->renderResource($request, 'transactions', 'Data Transaksi', [
            'id' => 'ID',
            'reference' => 'Referensi',
            'status' => 'Status',
            'amount' => 'Nominal',
            'created_at' => 'Waktu',
        ]);
    }

    public function logs(Request $request): View
    {
        return $this->renderResource($request, 'logs', 'Log Bank', [
            'id' => 'ID',
            'bank' => 'Bank',
            'endpoint' => 'Endpoint',
            'status' => 'Status',
            'created_at' => 'Waktu',
        ]);
    }

    /**
     * @param  array<string, string>  $columns
     */
    private function renderResource(Request $request, string $resource, string $title, array $columns): View
    {
        $filters = [];

        foreach (['search', 'status', 'from', 'to', 'per_page', 'page', 'sort', 'direction'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        $responsePayload = $this->data->paginate($request->user(), $resource, $filters);
        $items = array_map(
            fn (mixed $item): mixed => $this->payload->redact($item),
            $this->payload->items($responsePayload),
        );
        $paginator = $this->payload->paginateItems($items, $responsePayload, $request);

        return view('portal.data.index', [
            'resource' => $resource,
            'title' => $title,
            'columns' => $columns,
            'paginator' => $paginator,
            'filters' => $filters,
        ]);
    }
}
