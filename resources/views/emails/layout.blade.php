<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">
    <title>@yield('title', config('app.name'))</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        @media only screen and (max-width: 620px) {
            .email-container { width: 100% !important; }
            .email-px { padding-left: 20px !important; padding-right: 20px !important; }
            .email-heading { font-size: 22px !important; line-height: 30px !important; }
            .email-button { display: block !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;width:100%;background-color:#f8f9fa;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
    <div style="display:none;font-size:1px;color:#f8f9fa;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
        @yield('preheader', config('app.name'))
        &nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background-color:#f8f9fa;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" class="email-container" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e6eaf0;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="height:4px;background-color:#4680ff;font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="email-px" style="padding:24px 32px;border-bottom:1px solid #eef1f5;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td width="56" valign="middle" style="width:56px;">
                                        <img src="{{ asset('assets/images/logo/logo_umj.png') }}" alt="{{ config('app.name') }}" width="48" height="49" style="display:block;width:48px;height:49px;border:0;outline:none;text-decoration:none;">
                                    </td>
                                    <td valign="middle" style="padding-left:12px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:16px;line-height:22px;font-weight:700;color:#131920;">
                                        {{ config('app.name') }}
                                        <span style="display:block;font-size:12px;line-height:18px;font-weight:400;color:#5b6b79;">Notifikasi transaksional</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-px" style="padding:32px;">
                            @hasSection('eyebrow')
                                <p style="margin:0 0 8px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:12px;line-height:18px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#4680ff;">@yield('eyebrow')</p>
                            @endif
                            <h1 class="email-heading" style="margin:0 0 16px;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:24px;line-height:32px;font-weight:700;color:#131920;">@yield('heading')</h1>
                            <div style="font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:15px;line-height:24px;color:#5b6b79;">
                                @yield('content')
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-px" style="padding:20px 32px;background-color:#fbfcfd;border-top:1px solid #eef1f5;">
                            <p style="margin:0;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:12px;line-height:18px;color:#5b6b79;">
                                Email ini dikirim otomatis oleh <strong style="color:#131920;">{{ config('app.name') }}</strong>. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
                <p style="margin:12px 0 0;font-family:Inter,'Segoe UI',Arial,sans-serif;font-size:11px;line-height:16px;color:#5b6b79;">
                    &copy; {{ date('Y') }} {{ config('app.name') }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
