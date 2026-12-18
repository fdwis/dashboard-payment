@extends('emails.layout')

@section('title', 'Reset Password - '.config('app.name'))
@section('preheader', 'Permintaan reset password akun '.config('app.name').' Anda.')
@section('eyebrow', 'Keamanan Akun')
@section('heading', 'Atur ulang password Anda')

@section('content')
    <p style="margin:0 0 16px;">Halo <strong style="color:#131920;">{{ $recipientName }}</strong>,</p>
    <p style="margin:0 0 16px;">Kami menerima permintaan reset password untuk akun {{ config('app.name') }} Anda. Tekan tombol di bawah ini untuk membuat password baru.</p>

    <x-email-button :url="$resetUrl" label="Atur Ulang Password" />

    <p style="margin:0 0 16px;">Tautan ini berlaku selama <strong style="color:#131920;">{{ $expiresMinutes }} menit</strong> dan hanya dapat digunakan satu kali.</p>

    <x-email-alert variant="warning">
        Jika Anda tidak membuat permintaan ini, abaikan email ini dan segera hubungi administrator.
    </x-email-alert>
@endsection
