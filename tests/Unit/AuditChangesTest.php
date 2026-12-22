<?php

use App\Support\AuditChanges;

test('summarizes snapshot before after changes and filters unchanged fields', function () {
    $summary = AuditChanges::summarize([
        'before' => ['status' => 'pending', 'name' => 'Kunci Lama'],
        'after' => ['status' => 'active', 'name' => 'Kunci Lama'],
    ]);

    expect($summary)->toBe([
        'has_changes' => true,
        'rows' => [[
            'field' => 'status',
            'label' => 'Status',
            'before' => 'pending',
            'after' => 'active',
        ]],
        'fallback_json' => null,
    ]);
});

test('summarizes creation snapshots with null or empty before values', function () {
    $fromNull = AuditChanges::summarize([
        'before' => null,
        'after' => ['status' => 'pending'],
    ]);

    expect($fromNull['rows'])->toBe([[
        'field' => 'status',
        'label' => 'Status',
        'before' => null,
        'after' => 'pending',
    ]]);

    $fromEmpty = AuditChanges::summarize([
        'before' => [],
        'after' => ['name' => 'Organisasi Baru', 'code_referal' => '903211'],
    ]);

    expect($fromEmpty['rows'])->toBe([
        ['field' => 'name', 'label' => 'Nama', 'before' => null, 'after' => 'Organisasi Baru'],
        ['field' => 'code_referal', 'label' => 'Kode Referal', 'before' => null, 'after' => '903211'],
    ]);
});

test('summarizes per-field before after maps', function () {
    $summary = AuditChanges::summarize([
        'name' => ['before' => null, 'after' => 'Aplikasi Development Test'],
        'status' => ['before' => 'active', 'after' => 'active'],
    ]);

    expect($summary['rows'])->toBe([[
        'field' => 'name',
        'label' => 'Nama',
        'before' => null,
        'after' => 'Aplikasi Development Test',
    ]]);
});

test('returns empty summary for null or empty changes', function () {
    expect(AuditChanges::summarize(null))->toBe([
        'has_changes' => false,
        'rows' => [],
        'fallback_json' => null,
    ]);

    expect(AuditChanges::summarize([]))->toBe([
        'has_changes' => false,
        'rows' => [],
        'fallback_json' => null,
    ]);

    expect(AuditChanges::summarize(''))->toBe([
        'has_changes' => false,
        'rows' => [],
        'fallback_json' => null,
    ]);
});

test('decodes json strings and falls back for unknown shapes', function () {
    $summary = AuditChanges::summarize(json_encode([
        'before' => ['status' => 'pending'],
        'after' => ['status' => 'active'],
    ]));

    expect($summary['rows'])->toBe([[
        'field' => 'status',
        'label' => 'Status',
        'before' => 'pending',
        'after' => 'active',
    ]]);

    $fallback = AuditChanges::summarize(['foo' => 'bar']);

    expect($fallback['has_changes'])->toBeTrue();
    expect($fallback['rows'])->toBe([]);
    expect($fallback['fallback_json'])->toContain('"foo": "bar"');
});

test('uses headline fallback for unknown field labels and treats empty array as empty value', function () {
    expect(AuditChanges::label('some_custom_field'))->toBe('Some Custom Field');

    $summary = AuditChanges::summarize([
        'before' => ['custom_value' => []],
        'after' => ['custom_value' => null],
    ]);

    expect($summary['rows'])->toBe([]);
});
