@extends('layouts.auth')

@section('title', 'Mengarahkan ke Portal Sandbox - '.config('app.name'))

@section('content')
    <div class="text-center mb-4">
        <h4 class="f-w-500 mb-2">Mengarahkan ke Portal Sandbox</h4>
        <p class="text-muted mb-0">
            Anda sedang dialihkan ke Portal Sandbox. Jangan tutup halaman ini.
        </p>
    </div>

    <form id="sandbox-handoff-form" method="POST" action="{{ $handoffUrl }}">
        @csrf
        <input type="hidden" name="code" value="{{ $handoffCode }}">
        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Lanjutkan ke Sandbox</button>
        </div>
    </form>

    <script nonce="{{ $cspNonce }}">
        document.getElementById('sandbox-handoff-form').submit();
    </script>
@endsection
