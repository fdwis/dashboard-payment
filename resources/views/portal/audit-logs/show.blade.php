@extends('layouts.app')

@section('title', 'Detail Audit Log - '.config('app.name'))

@section('navigation')
    @include('portal.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Audit Log</h1>
            <p class="text-muted mb-0">{{ data_get($logData, 'event') ? 'Event: '.data_get($logData, 'event') : 'Detail aktivitas audit' }}</p>
        </div>
        <a href="{{ route('portal.audit-logs.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <x-readonly-notice>Audit log hanya dapat dibaca dan tidak memiliki aksi perubahan.</x-readonly-notice>

    <div class="card mb-3">
        <div class="card-body">
            <x-detail-list
                :data="$logData"
                :labels="[
                    'created_at' => 'Waktu',
                    'event' => 'Event',
                    'actor_label' => 'Actor',
                    'organization_label' => 'Organisasi',
                    'request_id' => 'Request ID',
                    'reason' => 'Alasan',
                    'metadata' => 'Metadata',
                ]"
                :types="['created_at' => 'datetime']"
            />
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h5 mb-3">Perubahan Field</h2>
            <x-audit-changes-table :summary="$auditChanges ?? []" />
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-3">Informasi Teknis</h2>
            <x-detail-list
                :data="$logData"
                :labels="[
                    'id' => 'ID Log',
                    'actor_user_id' => 'Actor User ID',
                    'organization_id' => 'Organisasi ID',
                    'subject_type' => 'Subject Type',
                    'subject_id' => 'Subject ID',
                ]"
            />
        </div>
    </div>
@endsection
