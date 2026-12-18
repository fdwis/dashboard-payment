@props([
    'variant' => 'info',
])

@php
    $alertStyles = [
        'info' => 'background-color:#f0f5ff;border-color:#cfe0ff;border-left-color:#4680ff;color:#1f3f7a;',
        'warning' => 'background-color:#fff4e5;border-color:#f7d7ae;border-left-color:#f59e0b;color:#8a4b08;',
    ];
    $alertStyle = $alertStyles[$variant] ?? $alertStyles['info'];
@endphp

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0 0;">
    <tr>
        <td style="padding:14px 16px;{{ $alertStyle }}border-style:solid;border-width:1px;border-left-width:4px;border-radius:8px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:13px;line-height:20px;">
            {{ $slot }}
        </td>
    </tr>
</table>
