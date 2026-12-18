@extends('emails.layout')

@section('title', 'Email Akun Diubah - '.config('app.name'))
@section('preheader', 'Alamat email akun '.config('app.name').' Anda telah diubah.')
@section('eyebrow', 'Keamanan Akun')
@section('heading', 'Alamat email akun Anda telah diubah')

@section('content')
    <p style="margin:0 0 16px;">Halo <strong style="color:#131920;">{{ $recipientName }}</strong>,</p>
    <p style="margin:0 0 16px;">Alamat email akun {{ config('app.name') }} Anda telah diubah dari:</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 16px;background-color:#f8f9fa;border:1px solid #e6eaf0;border-radius:10px;">
        <tr>
            <td style="padding:16px 18px;font-family:Inter,'Segoe UI',Arial,sans-serif;">
                <p style="margin:0 0 4px;font-size:12px;line-height:18px;color:#5b6b79;">Email Lama</p>
                <p style="margin:0 0 14px;font-size:14px;line-height:20px;font-weight:600;color:#131920;word-break:break-all;">{{ $oldEmail }}</p>
                <p style="margin:0 0 4px;font-size:12px;line-height:18px;color:#5b6b79;">Email Baru</p>
                <p style="margin:0;font-size:14px;line-height:20px;font-weight:600;color:#131920;word-break:break-all;">{{ $newEmail }}</p>
            </td>
        </tr>
    </table>

    <x-email-alert variant="warning">
        Jika Anda tidak merasa melakukan perubahan ini, segera hubungi administrator.
    </x-email-alert>
@endsection
