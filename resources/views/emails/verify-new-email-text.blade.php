Halo {{ $recipientName }},

Kami menerima permintaan untuk mengubah alamat email akun {{ config('app.name') }} Anda menjadi:
{{ $newEmail }}

Untuk menyelesaikan perubahan, buka tautan verifikasi berikut:
{{ $verificationUrl }}

Tautan ini berlaku selama {{ $expiresMinutes }} menit. Email lama tetap aktif sampai verifikasi selesai.
Jika Anda tidak membuat permintaan ini, abaikan email ini.

Email ini dikirim otomatis oleh {{ config('app.name') }}. Mohon tidak membalas email ini.
