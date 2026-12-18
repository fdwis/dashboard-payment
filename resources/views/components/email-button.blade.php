@props([
    'url',
    'label',
])

<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0 20px;">
    <tr>
        <td align="center" bgcolor="#4680ff" style="border-radius:6px;">
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="email-button" style="display:inline-block;padding:13px 24px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:14px;line-height:20px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:6px;">{{ $label }}</a>
        </td>
    </tr>
</table>
<p style="margin:0 0 8px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:12px;line-height:18px;color:#5b6b79;">
    Atau salin tautan berikut ke browser Anda:
</p>
<p style="margin:0 0 20px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:12px;line-height:18px;word-break:break-all;">
    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" style="color:#4680ff;text-decoration:underline;">{{ $url }}</a>
</p>
