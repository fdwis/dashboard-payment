@props([
    'summary' => [],
])

@php
    $hasChanges = (bool) ($summary['has_changes'] ?? false);
    $rows = is_array($summary['rows'] ?? null) ? $summary['rows'] : [];
    $fallbackJson = $summary['fallback_json'] ?? null;
    $formatValue = static function (mixed $value, string $field): array {
        if ($value === null || $value === '' || (is_array($value) && $value === [])) {
            return ['type' => 'empty'];
        }

        if ($field === 'status' && is_scalar($value)) {
            return ['type' => 'status', 'value' => (string) $value];
        }

        if (is_bool($value)) {
            return ['type' => 'text', 'value' => $value ? 'Ya' : 'Tidak'];
        }

        if (is_array($value)) {
            $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return ['type' => 'json', 'value' => $json === false ? '' : $json];
        }

        return ['type' => 'text', 'value' => (string) $value];
    };
@endphp

@if (! $hasChanges)
    <p class="text-muted mb-0">Audit log ini tidak mencatat perubahan field.</p>
@elseif ($rows !== [])
    <table class="table table-hover align-middle mb-0 w-100" aria-label="Perbandingan perubahan field audit log">
        <thead>
            <tr>
                <th scope="col" class="text-wrap">Atribut</th>
                <th scope="col" class="text-wrap">Sebelum</th>
                <th scope="col" class="text-wrap">Sesudah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @php
                    $field = (string) ($row['field'] ?? '');
                    $label = (string) ($row['label'] ?? \App\Support\AuditChanges::label($field));
                    $before = $formatValue($row['before'] ?? null, $field);
                    $after = $formatValue($row['after'] ?? null, $field);
                @endphp
                <tr>
                    <th scope="row" class="fw-normal text-wrap text-break">{{ $label }}</th>
                    @foreach (['before' => $before, 'after' => $after] as $formatted)
                        <td class="text-wrap text-break">
                            @if ($formatted['type'] === 'empty')
                                <span class="text-muted">Tidak ada data</span>
                            @elseif ($formatted['type'] === 'status')
                                <x-badge :status="$formatted['value']">{{ \App\Support\UiValue::statusLabel($formatted['value']) }}</x-badge>
                            @elseif ($formatted['type'] === 'json')
                                <pre class="mb-0 small text-wrap text-break">{{ $formatted['value'] }}</pre>
                            @else
                                {{ $formatted['value'] }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
@elseif ($fallbackJson !== null)
    <p class="text-muted mb-2">Format perubahan tidak dikenali. Menampilkan data mentah:</p>
    <pre class="mb-0 small text-wrap text-break">{{ $fallbackJson }}</pre>
@else
    <p class="text-muted mb-0">Tidak ada perbedaan nilai yang tercatat pada perubahan ini.</p>
@endif
