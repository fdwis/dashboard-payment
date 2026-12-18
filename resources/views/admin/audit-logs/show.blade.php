@extends('layouts.app')

@section('title', 'Detail Audit Log - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Detail Audit Log</h1>
            <p class="text-muted mb-0">ID: {{ $logId }}</p>
        </div>
        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">Kembali ke daftar</a>
    </div>

    <div class="card">
        <div class="card-body">
            <x-detail-list
                :data="$logData"
                :labels="[
                    'id' => 'ID',
                    'created_at' => 'Waktu',
                    'event' => 'Event',
                    'actor_user_id' => 'Actor User ID',
                    'organization_id' => 'Organisasi',
                    'subject_type' => 'Subject Type',
                    'subject_id' => 'Subject ID',
                    'request_id' => 'Request ID',
                    'reason' => 'Alasan',
                    'changes' => 'Perubahan',
                    'metadata' => 'Metadata',
                ]"
                :types="['created_at' => 'datetime']"
            />
        </div>
    </div>
@endsection
