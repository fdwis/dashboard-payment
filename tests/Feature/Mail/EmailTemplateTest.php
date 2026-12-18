<?php

use App\Mail\EmailChangedNoticeMail;
use App\Mail\MfaCodeMail;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Mail\VerifyNewEmailMail;

function transactionalMailables(): array
{
    return [
        'verify-email' => new VerifyEmailMail('Budi', 'https://dashboard.test/email/verify/1/token', 60),
        'verify-new-email' => new VerifyNewEmailMail('Budi', 'baru@example.test', 'https://dashboard.test/account/email/verify/token', 60),
        'reset-password' => new ResetPasswordMail('Budi', 'https://dashboard.test/password/reset/token', 30),
        'mfa-code' => new MfaCodeMail('Budi', '123456', 5),
        'email-changed-notice' => new EmailChangedNoticeMail('Budi', 'lama@example.test', 'baru@example.test'),
    ];
}

test('transactional emails use the shared able pro email layout and local brand assets', function () {
    foreach (transactionalMailables() as $mailable) {
        $html = $mailable->render();

        expect($html)->toContain('<!DOCTYPE html>');
        expect($html)->toContain('lang="id"');
        expect($html)->toContain('name="viewport"');
        expect($html)->toContain('/assets/images/logo/logo_umj.png');
        expect($html)->not->toContain('template/logo');
        expect($html)->toContain('role="presentation"');
        expect($html)->toContain('max-width:600px');
        expect($html)->toContain('#4680ff');
        expect($html)->toContain('#131920');
        expect($html)->toContain('#5b6b79');
        expect($html)->toContain('mso-hide:all');
        expect($html)->toContain('Email ini dikirim otomatis oleh');
        expect($html)->not->toContain('<script');
        expect($html)->not->toContain('<link rel="stylesheet"');
        expect($html)->not->toContain('cdn');
        expect($html)->not->toContain('googleapis');
    }
});

test('transactional emails render clear actions, security notices, and expiry information', function () {
    $verify = (new VerifyEmailMail('Budi', 'https://dashboard.test/email/verify/1/token', 60))->render();
    expect($verify)->toContain('Verifikasi alamat email Anda');
    expect($verify)->toContain('Verifikasi Email');
    expect($verify)->toContain('https://dashboard.test/email/verify/1/token');
    expect($verify)->toContain('60 menit');
    expect($verify)->toContain('Jika Anda tidak membuat permintaan ini, abaikan email ini.');

    $verifyNew = (new VerifyNewEmailMail('Budi', 'baru@example.test', 'https://dashboard.test/account/email/verify/token', 60))->render();
    expect($verifyNew)->toContain('Konfirmasi email baru Anda');
    expect($verifyNew)->toContain('baru@example.test');
    expect($verifyNew)->toContain('Verifikasi Email Baru');
    expect($verifyNew)->toContain('Email lama tetap aktif sampai verifikasi selesai.');

    $reset = (new ResetPasswordMail('Budi', 'https://dashboard.test/password/reset/token', 30))->render();
    expect($reset)->toContain('Atur ulang password Anda');
    expect($reset)->toContain('Atur Ulang Password');
    expect($reset)->toContain('30 menit');
    expect($reset)->toContain('segera hubungi administrator');

    $mfa = (new MfaCodeMail('Budi', '123456', 5))->render();
    expect($mfa)->toContain('Kode verifikasi login');
    expect($mfa)->toContain('123456');
    expect($mfa)->toContain('font-family:\'SFMono-Regular\'', false);
    expect($mfa)->toContain('5 menit');
    expect($mfa)->toContain('hanya dapat digunakan satu kali');
    expect($mfa)->not->toContain('Atau salin tautan berikut');

    $changed = (new EmailChangedNoticeMail('Budi', 'lama@example.test', 'baru@example.test'))->render();
    expect($changed)->toContain('Alamat email akun Anda telah diubah');
    expect($changed)->toContain('Email Lama');
    expect($changed)->toContain('lama@example.test');
    expect($changed)->toContain('Email Baru');
    expect($changed)->toContain('baru@example.test');
    expect($changed)->toContain('segera hubungi administrator');
});

test('transactional emails escape dynamic values and provide plain text alternatives', function () {
    $mailable = new EmailChangedNoticeMail('<b>Budi</b>', 'lama@example.test', 'baru@example.test');

    $html = $mailable->render();
    expect($html)->toContain('&lt;b&gt;Budi&lt;/b&gt;');
    expect($html)->not->toContain('<b>Budi</b>');

    $mailable->assertSeeInText('&lt;b&gt;Budi&lt;/b&gt;');
    $mailable->assertSeeInText('Email lama: lama@example.test');
    $mailable->assertSeeInText('Email baru: baru@example.test');

    (new VerifyEmailMail('Budi', 'https://dashboard.test/email/verify/1/token', 60))
        ->assertSeeInText('https://dashboard.test/email/verify/1/token');

    (new ResetPasswordMail('Budi', 'https://dashboard.test/password/reset/token', 30))
        ->assertSeeInText('https://dashboard.test/password/reset/token');

    (new VerifyNewEmailMail('Budi', 'baru@example.test', 'https://dashboard.test/account/email/verify/token', 60))
        ->assertSeeInText('https://dashboard.test/account/email/verify/token');

    (new MfaCodeMail('Budi', '123456', 5))
        ->assertSeeInText('123456');
});
