<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('runtime ui assets exist locally', function () {
    $assets = [
        'public/assets/css/style.css',
        'public/assets/css/style-preset.css',
        'public/assets/fonts/inter/inter.css',
        'public/assets/fonts/inter/Inter-roman.var.woff2',
        'public/assets/fonts/inter/Inter-italic.var.woff2',
        'public/assets/fonts/tabler-icons.min.css',
        'public/assets/fonts/tabler/tabler-icons.woff2',
        'public/assets/fonts/phosphor/duotone/style.css',
        'public/assets/fonts/phosphor/duotone/Phosphor-Duotone.woff',
        'public/assets/js/plugins/popper.min.js',
        'public/assets/js/plugins/bootstrap.min.js',
        'public/assets/js/plugins/simplebar.min.js',
        'public/assets/js/plugins/sweetalert2.all.min.js',
        'public/assets/js/icon/custom-font.js',
        'public/assets/images/logo/logo_umj.png',
        'public/assets/images/logo/favicon-umj.svg',
        'public/assets/images/logo/favicon-umj.png',
        'public/assets/images/logo/favicon-umj.ico',
        'public/assets/images/logo/apple-touch-icon-umj.png',
        'public/assets/images/authentication/img-auth-bg.jpg',
    ];

    foreach ($assets as $asset) {
        expect(file_exists(base_path($asset)))->toBeTrue("Missing asset: {$asset}");
    }
});

test('layouts use local assets and contain no demo content, tracking, or inline scripts', function () {
    $this->withoutVite();

    Route::middleware('web')->get('/_test/auth-layout', fn () => view('layouts.auth'));
    Route::middleware('web')->get('/_test/app-layout', fn () => view('layouts.app'));

    $auth = $this->get('/_test/auth-layout')->assertOk();
    $app = $this->get('/_test/app-layout')->assertOk();

    foreach ([$auth, $app] as $response) {
        $html = $response->getContent();

        expect($html)->toContain('/assets/css/style.css');
        expect($html)->toContain('/assets/css/style-preset.css');
        expect($html)->toContain('/assets/fonts/inter/inter.css');
        expect($html)->toContain('/assets/fonts/tabler-icons.min.css');
        expect($html)->toContain('/assets/js/plugins/bootstrap.min.js');
        expect($html)->toContain('lang="id"');
        expect($html)->toContain('Lewati ke konten utama');
        expect($html)->toContain('id="main-content"');
        expect($html)->not->toContain('googletagmanager');
        expect($html)->not->toContain('clarity.ms');
        expect($html)->not->toContain('fomo.codedthemes');
        expect($html)->not->toContain('Buy Now');
        expect($html)->not->toContain('../assets');
        expect($html)->not->toContain('/api/');
        expect(preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $html))->toBe(0);
        expect($html)->toContain('data-pc-layout="vertical"');
        expect($html)->toContain('id="offcanvas_pc_layout"');
        expect($html)->toContain('/assets/images/logo/favicon-umj.svg');
        expect($html)->toContain('/assets/images/logo/favicon-umj.png');
        expect($html)->toContain('/assets/images/logo/favicon-umj.ico');
        expect($html)->toContain('/assets/images/logo/apple-touch-icon-umj.png');
        expect($html)->not->toContain('template/logo');
    }

    expect($auth->getContent())->toContain('auth-wrapper v1');
    expect($auth->getContent())->toContain('/assets/images/logo/logo_umj.png');
    expect($auth->getContent())->not->toContain('class="pc-sidebar"');
    expect($app->getContent())->toContain('pc-sidebar');
    expect($app->getContent())->toContain('/assets/images/logo/logo_umj.png');
    expect($app->getContent())->toContain('pc-header');
    expect($app->getContent())->toContain('pc-footer');
    expect($app->getContent())->not->toContain('data-confirm-dialog');
});

test('alert and badge components render accessible variants', function () {
    $error = Blade::render('<x-alert variant="error" title="Gagal">Pesan error</x-alert>');
    expect($error)->toContain('alert-danger');
    expect($error)->toContain('role="alert"');
    expect($error)->toContain('aria-live="assertive"');
    expect($error)->toContain('Pesan error');

    $info = Blade::render('<x-alert variant="info" :dismissible="false">Pesan info</x-alert>');
    expect($info)->toContain('alert-info');
    expect($info)->toContain('role="status"');
    expect($info)->toContain('aria-live="polite"');
    expect($info)->not->toContain('alert-dismissible');

    $badge = Blade::render('<x-badge status="active">Aktif</x-badge>');
    expect($badge)->toContain('bg-success');
    expect($badge)->toContain('Aktif');

    $unknownBadge = Blade::render('<x-badge status="unknown-value">Lainnya</x-badge>');
    expect($unknownBadge)->toContain('bg-secondary');
});

test('empty state, form error, table, and secret reveal components render safely', function () {
    $empty = Blade::render('<x-empty-state title="Kosong" description="Belum ada data." />');
    expect($empty)->toContain('Kosong');
    expect($empty)->toContain('Belum ada data.');

    $table = Blade::render('<x-table caption="Daftar"><thead><tr><th>Nama</th></tr></thead><tbody><tr><td>Budi</td></tr></tbody></x-table>');
    expect($table)->toContain('table-responsive');
    expect($table)->toContain('<caption>Daftar</caption>');
    expect($table)->toContain('Budi');

    $secret = Blade::render('<x-secret-reveal label="Client Secret" secret="only-shown-once-value" />');
    expect(substr_count($secret, 'only-shown-once-value'))->toBe(1);
    expect($secret)->toContain('data-copy-secret');
    expect($secret)->toContain('Client Secret');

    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['email' => ['Email wajib diisi.']]));
    view()->share('errors', $errors);

    $error = Blade::render('<x-form-error name="email" />');
    expect($error)->toContain('id="email-error"');
    expect($error)->toContain('role="alert"');
    expect($error)->toContain('Email wajib diisi.');
    expect($error)->not->toContain('undefined');
});

test('pagination component preserves query string and renders accessible navigation', function () {
    $paginator = new LengthAwarePaginator(
        collect([['id' => 1], ['id' => 2]]),
        3,
        2,
        1,
        ['path' => 'http://localhost/items', 'query' => ['filter' => 'active']],
    );

    $html = Blade::render('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

    expect($html)->toContain('aria-label="Navigasi halaman"');
    expect($html)->toContain('Menampilkan 1–2 dari 3 data');
    expect($html)->toContain('filter=active');
    expect($html)->toContain('page=2');
    expect($html)->toContain('Berikutnya');
    expect($html)->toContain('Sebelumnya');
    expect($html)->toContain('aria-disabled="true"');
    expect($html)->toContain('class="btn btn-sm btn-outline-secondary disabled" aria-disabled="true">Sebelumnya');
    expect($html)->toContain('class="btn btn-sm btn-outline-secondary" href="http://localhost/items?filter=active&amp;page=2" rel="next"');
});

test('pagination component uses compact mobile controls and bounded desktop links', function () {
    $paginator = new LengthAwarePaginator(
        collect(range(1, 10)),
        2250,
        10,
        100,
        ['path' => 'http://localhost/items', 'query' => ['filter' => 'active']],
    );

    $html = Blade::render('<x-pagination :paginator="$paginator" />', ['paginator' => $paginator]);

    expect($html)->toContain('d-flex d-md-none align-items-center gap-2');
    expect($html)->toContain('d-none d-md-flex');
    expect($html)->toContain('Halaman 100 dari 225');
    expect($html)->toContain('aria-current="page"');
    expect($html)->toContain('class="btn btn-sm btn-outline-secondary" href="http://localhost/items?filter=active&amp;page=99" rel="prev"');
    expect($html)->toContain('class="btn btn-sm btn-outline-secondary" href="http://localhost/items?filter=active&amp;page=101" rel="next"');
    expect($html)->toContain('filter=active&amp;page=99');
    expect($html)->toContain('filter=active&amp;page=101');
    expect($html)->not->toContain('page=10"');
    expect($html)->not->toContain('page=50"');
    expect(substr_count($html, 'class="page-item '))->toBeLessThan(15);
});

test('filter card component renders shared responsive form and standard actions', function () {
    $html = Blade::render('<x-filter-card action="/items" reset-url="/items"><div class="col-12 col-md-6">Field</div></x-filter-card>');

    expect($html)->toContain('class="card mb-3"');
    expect($html)->toContain('<form method="GET" action="/items" class="row g-3 align-items-end">');
    expect($html)->toContain('<div class="col-12 col-md-6">Field</div>');
    expect($html)->toContain('<button type="submit" class="btn btn-primary">Filter</button>');
    expect($html)->toContain('<a href="/items" class="btn btn-outline-secondary">Reset</a>');
});

test('transaction data filter component renders compact criteria options and selected state', function () {
    $html = Blade::render(
        '<x-transaction-data-filter action="/transactions" reset-url="/transactions" :filter-criteria="$criteria" :filter-options="$options" :active-filter="$active" :filters="$filters" />',
        [
            'criteria' => ['bill_code' => 'Kode Tagihan'],
            'options' => [
                'type' => ['inquiry' => 'Inquiry', 'payment' => 'Payment'],
                'status' => ['pending' => 'Menunggu', 'success' => 'Berhasil'],
            ],
            'active' => ['field' => 'bill_code', 'value' => 'REF-10'],
            'filters' => ['bill_code' => 'REF-10', 'type' => 'payment', 'status' => 'success'],
        ],
    );

    expect($html)->toContain('<label for="filter-value" class="form-label">Kode Tagihan</label>');
    expect($html)->toContain('<input type="hidden" name="filter_field" value="bill_code">');
    expect($html)->toContain('value="REF-10"');
    expect($html)->toContain('<label for="filter-type" class="form-label">Tipe</label>');
    expect($html)->toContain('<select id="filter-type" name="type" class="form-select">');
    expect($html)->toContain('value="payment" selected');
    expect($html)->toContain('<select id="filter-status" name="status" class="form-select">');
    expect($html)->toContain('value="success" selected');
    expect($html)->not->toContain('id="filter-field"');
});

test('confirm assets component pushes the local sweetalert plugin once', function () {
    $component = file_get_contents(base_path('resources/views/components/confirm-assets.blade.php'));

    expect($component)->toContain("@pushOnce('scripts')");
    expect($component)->toContain('assets/js/plugins/sweetalert2.all.min.js');
    expect($component)->toContain('@endPushOnce');
});

test('javascript modules provide progressive enhancement without logging secrets', function () {
    $moduleFiles = [
        'resources/js/modules/confirm.js',
        'resources/js/modules/submit-guard.js',
        'resources/js/modules/copy-secret.js',
        'resources/js/modules/alerts.js',
        'resources/js/modules/mfa-code-input.js',
        'resources/js/modules/sidebar.js',
        'resources/js/modules/theme-settings.js',
    ];

    foreach ($moduleFiles as $file) {
        expect(file_exists(base_path($file)))->toBeTrue("Missing JS module: {$file}");
        $contents = file_get_contents(base_path($file));
        expect($contents)->not->toContain('console.log');
        expect($contents)->not->toContain('https://');
        expect($contents)->not->toContain('http://');
    }

    expect(file_get_contents(base_path('package.json')))->not->toContain('tailwindcss');
    expect(file_get_contents(base_path('package.json')))->not->toContain('@tailwindcss/vite');
    expect(file_get_contents(base_path('vite.config.js')))->not->toContain('tailwindcss');
});
