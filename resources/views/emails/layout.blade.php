<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('email-title') · ASAGUA</title>
</head>
<body style="margin:0;padding:0;background-color:#eef3f8;font-family:Arial,Helvetica,sans-serif;color:#19344e;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#eef3f8;padding:28px 12px;">
        <tr><td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
                <tr>
                    <td align="center" style="padding:24px 20px 22px;background-color:#0b3d68;border-radius:16px 16px 0 0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                            <td valign="middle" style="padding-right:13px;">
                                <img src="cid:{{ $logoCid }}" width="58" height="58" alt="Gota de agua ASAGUA" style="display:block;width:58px;height:58px;border:0;border-radius:14px;background-color:#fff;">
                            </td>
                            <td valign="middle" align="left">
                                <div style="font-size:21px;line-height:26px;font-weight:800;letter-spacing:3px;color:#fff;">ASAGUA</div>
                                <div style="padding-top:4px;font-size:10px;line-height:15px;letter-spacing:1.2px;color:#c9e2f3;text-transform:uppercase;">Sistema institucional</div>
                            </td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:36px 42px 30px;background-color:#fff;border:1px solid #dfe8ef;border-top:0;">
                        @yield('email-content')
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:17px 18px 4px;font-size:11px;line-height:18px;color:#718397;">
                        ASAGUA · Col. Las Flores, Mazariego y Suárez<br>
                        Mensaje automático del sistema institucional.
                    </td>
                </tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
