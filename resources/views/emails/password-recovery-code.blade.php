<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperación de contraseña · ASAGUA</title>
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
                        <div style="padding-bottom:9px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.5px;color:#1384a7;text-transform:uppercase;">Seguridad de la cuenta</div>
                        <h1 style="margin:0 0 14px;font-size:27px;line-height:34px;font-weight:750;letter-spacing:-.6px;color:#10385c;">Recupera el acceso a tu cuenta</h1>
                        <p style="margin:0 0 14px;font-size:15px;line-height:24px;color:#28465f;">Hola, <strong>{{ $name }}</strong>.</p>
                        <p style="margin:0 0 24px;font-size:14px;line-height:23px;color:#5f7386;">Recibimos una solicitud para cambiar tu contraseña de ASAGUA. Escribe este código en la pantalla de recuperación:</p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">
                            <tr><td align="center" style="padding:20px 12px;border:1px solid #d7e7ef;border-radius:12px;background-color:#f4f9fc;">
                                <div style="font-family:Consolas,'Courier New',monospace;font-size:34px;line-height:42px;font-weight:700;letter-spacing:9px;color:#0c5c91;">{{ $code }}</div>
                                <div style="padding-top:7px;font-size:11px;line-height:16px;letter-spacing:1px;color:#71899a;text-transform:uppercase;">Código de verificación</div>
                            </td></tr>
                        </table>
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:21px;">
                            <tr><td valign="top" style="padding:1px 9px 0 0;color:#168379;font-size:14px;">●</td><td style="font-size:13px;line-height:21px;color:#597184;">El código vence en <strong style="color:#28465f;">10 minutos</strong> y solo se puede utilizar una vez.</td></tr>
                        </table>
                        <p style="margin:0;padding-top:17px;border-top:1px solid #e9eff4;font-size:12px;line-height:20px;color:#718397;">Si no solicitaste este cambio, ignora este correo. Tu contraseña no cambiará sin completar la verificación.</p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:17px 18px 4px;font-size:11px;line-height:18px;color:#b7c7d3;">ASAGUA · Col. Las Flores, Mazariego y Suárez<br>Mensaje automático de seguridad. No respondas a este correo.</td>
                </tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
