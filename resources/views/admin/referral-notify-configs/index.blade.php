@extends('layouts.app')

@section('title', 'Referral Notify Config - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    @php
        $canManage = app(\App\Support\RoleMatrix::class)->allows(auth()->user(), \App\Support\RoleMatrix::ADMIN_REFERRAL_NOTIFY_CONFIG_MANAGE);
        $referralClientsById = collect($referralClients)->keyBy('id');
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Referral Notify Config</h1>
            <p class="text-muted mb-0">Konfigurasi URL webhook per referral client dan jenis pembayaran.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('admin.referral-notify-configs.create') }}" class="btn btn-primary">Tambah Config</a>
        @endif
    </div>

    @unless ($canManage)
        <x-readonly-notice>Anda hanya dapat membaca konfigurasi referral notify. Perubahan konfigurasi dan URL hanya dapat dilakukan super-admin.</x-readonly-notice>
    @endunless

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.referral-notify-configs.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="referal_client_id" class="form-label">Referral Client</label>
                    <select id="referal_client_id" name="referal_client_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($referralClients as $referralClient)
                            <option value="{{ $referralClient['id'] }}" @selected((string) ($filters['referal_client_id'] ?? '') === (string) $referralClient['id'])>
                                {{ $referralClient['client_name'] !== '' ? $referralClient['client_name'] : ($referralClient['client_id'] !== '' ? $referralClient['client_id'] : 'Client belum diatur') }} — Kode: {{ $referralClient['code_referal'] !== '' ? $referralClient['code_referal'] : 'Belum diatur' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="jenis_pembayaran_id" class="form-label">Jenis Pembayaran</label>
                    <select id="jenis_pembayaran_id" name="jenis_pembayaran_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($paymentTypes as $paymentType)
                            <option value="{{ $paymentType['id'] }}" @selected((string) ($filters['jenis_pembayaran_id'] ?? '') === (string) $paymentType['id'])>
                                {{ $paymentType['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="is_active" class="form-label">Status</label>
                    <select id="is_active" name="is_active" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected((string) ($filters['is_active'] ?? '') === '1')>Aktif</option>
                        <option value="0" @selected((string) ($filters['is_active'] ?? '') === '0')>Arsip</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.referral-notify-configs.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th scope="col">No.</th><th scope="col">Referral Client</th><th scope="col">Jenis Pembayaran</th><th scope="col">Nama Tampilan</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    @php
                        $status = \App\Support\UiValue::referralConfigStatus($item);
                        $paymentLabel = \App\Support\UiValue::relationLabel(data_get($item, 'jenis_pembayaran'), data_get($item, 'jenis_pembayaran_id'));
                        $parentId = data_get($item, 'referal_client_id');
                        $referralClient = $referralClientsById->get($parentId);
                        $clientLabel = \App\Support\UiValue::clientName(
                            data_get($referralClient, 'client_name'),
                            data_get($referralClient, 'client_id'),
                            $parentId ?? 'Belum diatur',
                        );
                    @endphp
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="$clientLabel" fallback="Belum diatur" /></td>
                        <td><x-ui-value :value="$paymentLabel" /></td>
                        <td><x-ui-value :value="data_get($item, 'display_name')" /></td>
                        <td><x-ui-value :value="$status" type="badge" /></td>
                        <td class="text-end">
                            <a href="{{ route('admin.referral-notify-configs.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Belum ada config" description="Tambahkan konfigurasi referral notify." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
