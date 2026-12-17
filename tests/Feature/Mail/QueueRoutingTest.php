<?php

use App\Mail\EmailChangedNoticeMail;
use App\Mail\MfaCodeMail;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Mail\VerifyNewEmailMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

function assertDashboardMailableQueued(string $mailableClass): void
{
    Queue::assertPushed(SendQueuedMailable::class, function (SendQueuedMailable $job) use ($mailableClass): bool {
        return $job->mailable instanceof $mailableClass
            && $job->queue === 'dashboard-mail';
    });
}

function fullMailSession(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

test('all dashboard mailables implement ShouldQueue and target dashboard-mail queue', function () {
    $classes = [
        VerifyEmailMail::class,
        MfaCodeMail::class,
        ResetPasswordMail::class,
        VerifyNewEmailMail::class,
        EmailChangedNoticeMail::class,
    ];

    foreach ($classes as $class) {
        expect(is_subclass_of($class, ShouldQueue::class))->toBeTrue($class.' must implement ShouldQueue');
    }

    expect(config('dashboard.mail.queue'))->toBe('dashboard-mail');
    expect(config('queue.dashboard_mail.queue'))->toBe('dashboard-mail');

    $mail = new MfaCodeMail('Budi', '123456', 5);
    expect($mail->queue)->toBe('dashboard-mail');
});

test('privileged login queues mfa code mail on dashboard-mail', function () {
    Queue::fake();

    $user = User::factory()->internalSuperAdmin()->create([
        'email' => 'mfa-queue@example.test',
        'password' => 'secret-password',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'secret-password',
    ])->assertRedirect('/mfa');

    assertDashboardMailableQueued(MfaCodeMail::class);
});

test('verification resend queues verify email mail on dashboard-mail', function () {
    Queue::fake();

    $user = User::factory()->internalAdmin()->unverified()->create();

    $this->actingAs($user)
        ->withSession(['auth.last_activity_at' => now()->toIso8601String()])
        ->post('/email/verification-notification')
        ->assertRedirect('/email/verify');

    assertDashboardMailableQueued(VerifyEmailMail::class);
});

test('password reset request queues reset password mail on dashboard-mail', function () {
    Queue::fake();

    $user = User::factory()->internalAdmin()->create(['email' => 'reset-queue@example.test']);

    $this->from('/password/reset')
        ->post('/password/email', ['email' => $user->email])
        ->assertRedirect('/password/reset');

    assertDashboardMailableQueued(ResetPasswordMail::class);
});

test('email change request and verification queue mails on dashboard-mail', function () {
    Queue::fake();

    $user = User::factory()->internalAdmin()->create([
        'email' => 'old-queue@example.test',
        'password' => 'secret-password',
    ]);

    $this->actingAs($user)
        ->withSession(fullMailSession())
        ->put('/account/email', [
            'email' => 'new-queue@example.test',
            'current_password' => 'secret-password',
        ])
        ->assertRedirect('/account/security');

    assertDashboardMailableQueued(VerifyNewEmailMail::class);

    $token = null;
    Queue::assertPushed(SendQueuedMailable::class, function (SendQueuedMailable $job) use (&$token): bool {
        if (! $job->mailable instanceof VerifyNewEmailMail) {
            return false;
        }

        $parts = explode('/', (string) parse_url($job->mailable->verificationUrl, PHP_URL_PATH));
        $token = end($parts);

        return true;
    });

    expect($token)->not->toBeNull();

    $this->get('/account/email/verify/'.$token)
        ->assertRedirect('/login')
        ->assertSessionHas('status', 'Email berhasil diubah. Silakan masuk dengan email baru Anda.');

    assertDashboardMailableQueued(EmailChangedNoticeMail::class);
});
