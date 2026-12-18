<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

function bladeViewFiles(): array
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));

    foreach ($iterator as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

test('all blade views avoid raw unescaped output', function () {
    foreach (bladeViewFiles() as $file) {
        $contents = (string) file_get_contents($file);

        expect($contents)->not->toContain('{!!', str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).' contains raw blade output');
    }
});

test('all POST forms preserve csrf fallback and sensitive forms require confirmation', function () {
    $violations = [];
    $sensitivePattern = '/(?:revoke|destroy|archive|restore|regenerate|retry|role|status|account\.(?:password|email))/i';

    foreach (bladeViewFiles() as $file) {
        $contents = (string) file_get_contents($file);
        $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file);

        if (preg_match_all('/<form\b[^>]*method="POST"[^>]*>(.*?)<\/form>/is', $contents, $matches, PREG_OFFSET_CAPTURE) === 0) {
            continue;
        }

        foreach ($matches[0] as [$formHtml]) {
            if (! str_contains($formHtml, '@csrf')) {
                $violations[] = $relative.' POST form missing @csrf fallback';
            }

            $actionMatches = [];
            preg_match('/action="\{\{\s*route\(\'([^\']+)\'/', $formHtml, $actionMatches);
            $routeName = $actionMatches[1] ?? '';

            if ($routeName !== '' && preg_match($sensitivePattern, $routeName) === 1) {
                if (! str_contains($formHtml, 'data-confirm=')) {
                    $violations[] = $relative.' sensitive form '.$routeName.' missing data-confirm';
                }

                if (! str_contains($formHtml, 'data-confirm-title=')) {
                    $violations[] = $relative.' sensitive form '.$routeName.' missing data-confirm-title';
                }

                if (! str_contains($formHtml, 'data-confirm-confirm-label=') && ! str_contains($formHtml, 'data-confirm-button=')) {
                    $violations[] = $relative.' sensitive form '.$routeName.' missing data-confirm-confirm-label';
                }
            }
        }
    }

    expect($violations)->toBe([]);
});

test('flash, alert, and secret messages remain escaped and accessible', function () {
    $user = User::factory()->internalAdmin()->create();

    $response = $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
            'status' => '<script>alert("xss")</script>',
        ])
        ->get('/account/security')
        ->assertOk();

    $response->assertDontSee('<script>alert("xss")</script>', false);
    $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    $response->assertSee('data-alert-autodismiss="8000"', false);
});

test('confirmation helper and progressive JS support keyboard and fallback behavior', function () {
    $confirm = file_get_contents(base_path('resources/js/modules/confirm.js'));
    $assets = file_get_contents(base_path('resources/views/components/confirm-assets.blade.php'));

    expect($assets)->toContain("@pushOnce('scripts')");
    expect($assets)->toContain('assets/js/plugins/sweetalert2.all.min.js');
    expect($confirm)->toContain('focusCancel');
    expect($confirm)->toContain('returnFocus: true');
    expect($confirm)->toContain('prefers-reduced-motion');
    expect($confirm)->toContain('window.confirm(text)');
    expect($confirm)->toContain("closest('a[data-confirm], a[data-unsaved-confirm]')");

    foreach (bladeViewFiles() as $file) {
        $contents = (string) file_get_contents($file);
        expect($contents)->not->toMatch('/onclick\s*=/i');
    }
});

test('responsive and read-only UI components use bootstrap accessible states', function () {
    $readonly = Blade::render('<x-readonly-notice>Hanya baca.</x-readonly-notice>');

    expect($readonly)->toContain('role="status"');
    expect($readonly)->toContain('aria-live="polite"');
    expect($readonly)->toContain('Hanya baca.');

    $empty = Blade::render('<x-empty-state title="Kosong" description="Belum ada data." />');
    expect($empty)->toContain('Kosong');
    expect($empty)->toContain('Belum ada data.');
});
