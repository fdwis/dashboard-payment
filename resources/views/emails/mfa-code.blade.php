@extends('emails.layout')

@section('title', 'Kode OTP - '.config('app.name'))
@section('preheader', 'Kode verifikasi login '.config('app.name').' Anda.')
@section('eyebrow', 'Verifikasi Login')
@section('heading', 'Kode verifikasi login')

@section('content')
    <p style="margin:0 0 16px;">Halo <strong style="color:#131920;">{{ $recipientName }}</strong>,</p>
    <p style="margin:0 0 16px;">Gunakan kode berikut untuk menyelesaikan login ke akun {{ config('app.name') }} Anda:</p>

    <x-email-code :code="$code" />

    <p style="margin:0 0 16px;">Kode ini berlaku selama <strong style="color:#131920;">{{ $ttlMinutes }} menit</strong> dan hanya dapat digunakan satu kali.</p>

    <x-email-alert variant="warning">
        Jika Anda tidak merasa melakukan percobaan login, segera periksa keamanan akun Anda atau hubungi administrator.
    </x-email-alert>
@endsection
