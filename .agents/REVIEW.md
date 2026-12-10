# Hasil Verifikasi T-10 — API Client Payment Gateway

**Tanggal:** 2026-12-10
**Status:** Lolos — `Done`

## Ringkasan

Client mempertahankan method, request-target mentah, dan byte body yang
ditandatangani. Assertion dibuat untuk request final; redirect dan retry
otomatis tidak diikuti. URL HTTP hanya diterima di local/development, sedangkan
production mensyaratkan HTTPS.

## Cakupan pengujian

- Query mentah, encoding, dan parameter query berulang tetap identik.
- Body kosong/nonkosong dan claim hash SHA-256 sesuai byte request.
- `jti` berbeda pada setiap pemanggilan.
- Kegagalan koneksi tidak memicu retry; respons redirect tidak diikuti.
- Perubahan request oleh middleware ditolak sebelum request dikirim.
- HTTP ditolak di production dan diizinkan di local/development; HTTPS
  diizinkan di production.

## Hasil otomatis

- Tes T-10: 8 tes, 49 assertion — lulus.
- Suite penuh: 52 tes, 278 assertion — lulus; tidak ada tes yang gagal atau
  dilewati.
- Pint, pemeriksaan sintaks PHP untuk client dan tes, serta `git diff --check`
  — lulus.
- Test runner lokal membutuhkan `OPENSSL_CONF` menunjuk ke konfigurasi OpenSSL
  milik PHP Laragon.

## Temuan dan batas verifikasi

Tidak ada temuan yang menghalangi T-10. Pengujian transport menggunakan
Laravel HTTP fake, bukan Gateway live/staging. Pemetaan error dan redaksi log
menyeluruh berada dalam cakupan T-11.
