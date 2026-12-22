<?php

namespace App\Support;

use Illuminate\Http\Request;

class TransactionDataTable
{
    /**
     * @return array<string, array{label: string, type: string, fallback?: string, align?: string, route?: string, route_param?: string, mobile_hidden?: bool}>
     */
    public static function columns(string $resource, bool $includeAdminTransactionActions = false): array
    {
        return match ($resource) {
            'tagihans' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number'],
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
                'customer_name' => ['label' => 'Nama', 'type' => 'text'],
                'cust_id' => ['label' => 'ID Pelanggan', 'type' => 'text'],
                'smt_id' => ['label' => 'SMT ID', 'type' => 'text'],
                'va_no' => ['label' => 'VA', 'type' => 'text'],
                'due_date' => ['label' => 'Tgl Kedaluwarsa', 'type' => 'datetime', 'fallback' => 'Belum diatur'],
                'status' => ['label' => 'Status', 'type' => 'badge'],
                'total_amount' => ['label' => 'Nominal', 'type' => 'currency'],
                'created_at' => ['label' => 'Dibuat', 'type' => 'datetime'],
            ],
            'pembayarans' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number'],
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
                'customer_name' => ['label' => 'Nama Pelanggan', 'type' => 'text'],
                'cust_id' => ['label' => 'ID Pelanggan', 'type' => 'text'],
                'va_no' => ['label' => 'VA Pelanggan', 'type' => 'text'],
                'payment_method' => ['label' => 'Metode', 'type' => 'text'],
                'channel' => ['label' => 'Channel', 'type' => 'text'],
                'amount' => ['label' => 'Nominal', 'type' => 'currency'],
                'paid_at' => ['label' => 'Dibayar Pada', 'type' => 'datetime'],
                'created_at' => ['label' => 'Dibuat', 'type' => 'datetime'],
            ],
            'transactions' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number'],
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
                'type' => ['label' => 'Tipe', 'type' => 'text'],
                'status' => ['label' => 'Status', 'type' => 'badge'],
                'amount' => ['label' => 'Nominal', 'type' => 'currency'],
                'bank_reference' => ['label' => 'Referensi Bank', 'type' => 'text'],
                'created_at' => ['label' => 'Waktu', 'type' => 'datetime'],
                ...($includeAdminTransactionActions ? [
                    'action' => [
                        'label' => 'Aksi',
                        'type' => 'transaction_action',
                        'align' => 'end',
                        'route' => 'admin.transactions.show',
                        'route_param' => 'id',
                    ],
                ] : []),
            ],
            'logs' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number', 'mobile_hidden' => true],
                ...($includeAdminTransactionActions ? [
                    'organization_name' => ['label' => 'Klien/Organisasi', 'type' => 'text'],
                ] : []),
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
                'direction' => ['label' => 'Arah', 'type' => 'log_direction'],
                'operation' => ['label' => 'Operasi', 'type' => 'log_operation'],
                'endpoint' => ['label' => 'Endpoint', 'type' => 'endpoint'],
                'created_at' => ['label' => 'Waktu', 'type' => 'datetime'],
                ...($includeAdminTransactionActions ? [
                    'action' => [
                        'label' => 'Aksi',
                        'type' => 'transaction_action',
                        'align' => 'end',
                        'route' => 'admin.logs.show',
                        'route_param' => 'id',
                    ],
                ] : []),
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function filterFields(string $resource): array
    {
        return match ($resource) {
            'tagihans' => [
                'bill_code' => 'Kode Tagihan',
                'va_no' => 'VA',
                'cust_id' => 'ID Pelanggan',
                'smt_id' => 'SMT ID',
                'status' => 'Status',
            ],
            'pembayarans' => [
                'bill_code' => 'Kode Tagihan',
                'cust_id' => 'ID Pelanggan',
                'smt_id' => 'SMT ID',
                'va_no' => 'VA Pelanggan',
                'channel' => 'Channel',
            ],
            'transactions' => [
                'bill_code' => 'Kode Tagihan',
                'type' => 'Tipe',
                'status' => 'Status',
            ],
            'logs' => [
                'bill_code' => 'Kode Tagihan',
                'direction' => 'Arah',
                'operation' => 'Operasi',
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function filterCriteria(string $resource): array
    {
        return match ($resource) {
            'tagihans' => [
                'bill_code' => 'Kode Tagihan',
                'va_no' => 'VA',
                'cust_id' => 'ID Pelanggan',
                'smt_id' => 'SMT ID',
            ],
            'pembayarans' => [
                'bill_code' => 'Kode Tagihan',
                'va_no' => 'VA Pelanggan',
                'cust_id' => 'ID Pelanggan',
                'smt_id' => 'SMT ID',
                'channel' => 'Channel',
            ],
            'transactions' => [
                'bill_code' => 'Kode Tagihan',
            ],
            'logs' => [
                'bill_code' => 'Kode Tagihan',
            ],
            default => [],
        };
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function filterOptions(string $resource): array
    {
        return match ($resource) {
            'tagihans' => [
                'status' => [
                    'paid' => 'Lunas',
                    'unpaid' => 'Belum dibayar',
                    'partial' => 'Dibayar sebagian',
                    'canceled' => 'Dibatalkan',
                ],
            ],
            'transactions' => [
                'type' => [
                    'inquiry' => 'Inquiry',
                    'payment' => 'Payment',
                    'reversal' => 'Reversal',
                ],
                'status' => [
                    'pending' => 'Menunggu',
                    'success' => 'Berhasil',
                    'failed' => 'Gagal',
                ],
            ],
            'logs' => [
                'direction' => [
                    'request' => 'Permintaan',
                    'response' => 'Respons',
                ],
                'operation' => [
                    'created-bill' => 'Buat Tagihan',
                    'canceled-bill' => 'Batalkan Tagihan',
                    'inquiry' => 'Inquiry',
                    'payment' => 'Pembayaran',
                    'reversal' => 'Reversal',
                ],
            ],
            default => [],
        };
    }

    /**
     * @return list<int>
     */
    public static function perPageOptions(string $resource): array
    {
        return in_array($resource, ['tagihans', 'pembayarans', 'transactions', 'logs'], true) ? [25, 50, 100] : [];
    }

    /**
     * @return array{field: string, value: string}
     */
    public static function activeCriterion(Request $request, string $resource, array $filters = []): array
    {
        $criteria = self::filterCriteria($resource);

        if ($criteria === []) {
            return ['field' => '', 'value' => ''];
        }

        $field = $request->query('filter_field');

        if (is_string($field) && array_key_exists($field, $criteria)) {
            $value = $request->query('filter_value');

            return [
                'field' => $field,
                'value' => is_scalar($value) ? trim((string) $value) : '',
            ];
        }

        foreach ($criteria as $key => $label) {
            if (isset($filters[$key]) && trim((string) $filters[$key]) !== '') {
                return ['field' => $key, 'value' => trim((string) $filters[$key])];
            }
        }

        return ['field' => (string) array_key_first($criteria), 'value' => ''];
    }

    /**
     * @return array<string, mixed>
     */
    public static function filters(Request $request, string $resource): array
    {
        $filters = [];
        $criteria = self::filterCriteria($resource);
        $compositeField = $request->query('filter_field');
        $compositeValue = $request->query('filter_value');
        $validCompositeField = is_string($compositeField) && array_key_exists($compositeField, $criteria)
            ? $compositeField
            : null;
        $validCompositeValue = is_scalar($compositeValue) ? trim((string) $compositeValue) : '';

        foreach ([...array_keys(self::filterFields($resource)), 'per_page', 'page'] as $key) {
            if ($validCompositeField === $key && $validCompositeValue !== '') {
                $filters[$key] = $validCompositeValue;

                continue;
            }

            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        return $filters;
    }
}
