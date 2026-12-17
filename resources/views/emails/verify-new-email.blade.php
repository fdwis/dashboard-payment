<!doctype html>
<html lang="id">
<body>
    <p>Halo {{ $recipientName }},</p>
    <p>Kami menerima permintaan untuk mengubah alamat email akun Dashboard Payment Anda menjadi {{ $newEmail }}.</p>
    <p>Untuk menyelesaikan perubahan, buka tautan verifikasi berikut:</p>
    <p><a href="{{ $verificationUrl }}">Verifikasi Email Baru</a></p>
    <p>Tautan ini berlaku selama {{ $expiresMinutes }} menit.</p>
    <p>Jika Anda tidak membuat permintaan ini, abaikan email ini.</p>
</body>
</html>
