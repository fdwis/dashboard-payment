@extends('emails.layout')

@section('title', 'Verifikasi Email - '.config('app.name'))
@section('preheader', 'Verifikasi alamat email akun '.config('app.name').' Anda.')
@section('eyebrow', 'Verifikasi Email')
@section('heading', 'Verifikasi alamat email Anda')

@section('content')
    <p style="margin:0 0 16px;">Halo <strong style="color:#131920;">{{ $recipientName }}</strong>,</p>
    <p style="margin:0 0 16px;">Silakan verifikasi alamat email Anda dengan menekan tombol di bawah ini. Tautan ini hanya berlaku untuk akun Anda.</p>

    <x-email-button :url="$verificationUrl" label="Verifikasi Email" />

    <p style="margin:0 0 16px;">Tautan ini berlaku selama <strong style="color:#131920;">{{ $expiresMinutes }} menit</strong>.</p>

    <x-email-alert variant="info">
        Jika Anda tidak membuat permintaan ini, abaikan email ini.
    </x-email-alert>
@endsection
