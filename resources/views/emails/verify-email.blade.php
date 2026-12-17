<!doctype html>
<html lang="id">
<body>
    <p>Halo {{ $recipientName }},</p>
    <p>Silakan verifikasi alamat email Anda dengan membuka tautan berikut:</p>
    <p><a href="{{ $verificationUrl }}">Verifikasi Email</a></p>
    <p>Tautan ini berlaku selama {{ $expiresMinutes }} menit.</p>
    <p>Jika Anda tidak membuat permintaan ini, abaikan email ini.</p>
</body>
</html>
