Halo {{ $recipientName }},

Kami menerima permintaan reset password untuk akun {{ config('app.name') }} Anda.
Buka tautan berikut untuk membuat password baru:
{{ $resetUrl }}

Tautan ini berlaku selama {{ $expiresMinutes }} menit dan hanya dapat digunakan satu kali.
Jika Anda tidak membuat permintaan ini, abaikan email ini dan segera hubungi administrator.

Email ini dikirim otomatis oleh {{ config('app.name') }}. Mohon tidak membalas email ini.
