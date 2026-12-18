@extends('emails.layout')

@section('title', 'Verifikasi Email Baru - '.config('app.name'))
@section('preheader', 'Konfirmasi alamat email baru akun '.config('app.name').' Anda.')
@section('eyebrow', 'Perubahan Email')
@section('heading', 'Konfirmasi email baru Anda')

@section('content')
    <p style="margin:0 0 16px;">Halo <strong style="color:#131920;">{{ $recipientName }}</strong>,</p>
    <p style="margin:0 0 16px;">Kami menerima permintaan untuk mengubah alamat email akun {{ config('app.name') }} Anda menjadi:</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 16px;background-color:#f8f9fa;border:1px solid #e6eaf0;border-radius:8px;">
        <tr>
            <td style="padding:14px 16px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:14px;line-height:20px;font-weight:600;color:#131920;word-break:break-all;">
                {{ $newEmail }}
            </td>
        </tr>
    </table>

    <p style="margin:0 0 16px;">Untuk menyelesaikan perubahan, buka tautan verifikasi berikut:</p>

    <x-email-button :url="$verificationUrl" label="Verifikasi Email Baru" />

    <p style="margin:0 0 16px;">Tautan ini berlaku selama <strong style="color:#131920;">{{ $expiresMinutes }} menit</strong>. Email lama tetap aktif sampai verifikasi selesai.</p>

    <x-email-alert variant="info">
        Jika Anda tidak membuat permintaan ini, abaikan email ini.
    </x-email-alert>
@endsection
