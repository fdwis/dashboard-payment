<?php

namespace App\Support;

use Illuminate\Http\Request;

class TransactionDataTable
{
    /**
     * @return array<string, array{label: string, type: string}>
     */
    public static function columns(string $resource): array
    {
        return match ($resource) {
            'tagihans' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number'],
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
                'customer_name' => ['label' => 'Nama', 'type' => 'text'],
                'va_no' => ['label' => 'VA', 'type' => 'text'],
                'status' => ['label' => 'Status', 'type' => 'badge'],
                'total_amount' => ['label' => 'Nominal', 'type' => 'currency'],
                'created_at' => ['label' => 'Dibuat', 'type' => 'datetime'],
            ],
            'pembayarans' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number'],
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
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
            ],
            'logs' => [
                'row_number' => ['label' => 'No.', 'type' => 'row_number'],
                'bill_code' => ['label' => 'Kode Tagihan', 'type' => 'text'],
                'direction' => ['label' => 'Arah', 'type' => 'text'],
                'operation' => ['label' => 'Operasi', 'type' => 'text'],
                'endpoint' => ['label' => 'Endpoint', 'type' => 'text'],
                'created_at' => ['label' => 'Waktu', 'type' => 'datetime'],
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
                'cust_id' => 'ID Pelanggan',
                'smt_id' => 'SMT ID',
                'status' => 'Status',
            ],
            'pembayarans' => [
                'bill_code' => 'Kode Tagihan',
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
     * @return array<string, mixed>
     */
    public static function filters(Request $request, string $resource): array
    {
        $filters = [];

        foreach ([...array_keys(self::filterFields($resource)), 'per_page', 'page'] as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->query($key);
            }
        }

        return $filters;
    }
}
