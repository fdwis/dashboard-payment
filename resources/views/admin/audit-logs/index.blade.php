@extends('layouts.app')

@section('title', 'Audit Logs - '.config('app.name'))

@section('navigation')
    @include('admin.partials.navigation')
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">Audit Logs</h1>
            <p class="text-muted mb-0">Audit global internal read-only. Metadata rahasia tidak ditampilkan.</p>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label for="subject_type" class="form-label">Subject Type</label>
                    <input id="subject_type" name="subject_type" type="text" value="{{ $filters['subject_type'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="subject_id" class="form-label">Subject ID</label>
                    <input id="subject_id" name="subject_id" type="text" value="{{ $filters['subject_id'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="actor_user_id" class="form-label">Actor ID</label>
                    <input id="actor_user_id" name="actor_user_id" type="number" min="1" value="{{ $filters['actor_user_id'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label for="event" class="form-label">Event</label>
                    <input id="event" name="event" type="text" value="{{ $filters['event'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-1">
                    <label for="date_from" class="form-label">Dari</label>
                    <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-1">
                    <label for="date_to" class="form-label">Sampai</label>
                    <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <x-table>
                <x-slot:head>
                    <tr><th scope="col">No.</th><th scope="col">Waktu</th><th scope="col">Event</th><th scope="col">Actor</th><th scope="col">Organisasi</th><th scope="col">Request ID</th><th scope="col" class="text-end">Aksi</th></tr>
                </x-slot:head>
                @forelse ($paginator as $item)
                    <tr>
                        <td><x-row-number :paginator="$paginator" :loop="$loop" /></td>
                        <td><x-ui-value :value="data_get($item, 'created_at', data_get($item, 'timestamp'))" type="datetime" /></td>
                        <td><x-ui-value :value="data_get($item, 'event', data_get($item, 'action'))" /></td>
                        <td><x-ui-value :value="\App\Support\UiValue::auditActorLabel($item)" /></td>
                        <td><x-ui-value :value="\App\Support\UiValue::auditOrganizationLabel($item)" fallback="Global" /></td>
                        <td><x-ui-value :value="data_get($item, 'request_id')" /></td>
                        <td class="text-end">
                            <a href="{{ route('admin.audit-logs.show', data_get($item, 'id')) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state title="Belum ada audit log" description="Belum ada aktivitas audit yang tercatat." /></td></tr>
                @endforelse
            </x-table>
        </div>
    </div>

    <x-pagination :paginator="$paginator" />
@endsection
