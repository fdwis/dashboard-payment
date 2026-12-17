<!doctype html>
<html lang="id">
<body>
    <p>Halo {{ $recipientName }},</p>
    <p>Kami menerima permintaan reset password untuk akun Dashboard Payment Anda.</p>
    <p><a href="{{ $resetUrl }}">Atur Ulang Password</a></p>
    <p>Tautan ini berlaku selama {{ $expiresMinutes }} menit.</p>
    <p>Jika Anda tidak membuat permintaan ini, abaikan email ini.</p>
</body>
</html>
