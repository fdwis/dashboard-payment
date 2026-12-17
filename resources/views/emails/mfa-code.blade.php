<!doctype html>
<html lang="id">
<body>
    <p>Halo {{ $recipientName }},</p>
    <p>Kode verifikasi login Anda adalah:</p>
    <p style="font-size: 24px; font-weight: bold; letter-spacing: 4px;">{{ $code }}</p>
    <p>Kode ini berlaku selama {{ $ttlMinutes }} menit dan hanya dapat digunakan satu kali.</p>
    <p>Jika Anda tidak merasa melakukan percobaan login, segera periksa keamanan akun Anda.</p>
</body>
</html>
