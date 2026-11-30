@extends('emails.layout')
@section('email-title', 'Bienvenida')
@section('email-content')
    <div style="padding-bottom:9px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.5px;color:#1384a7;text-transform:uppercase;">Bienvenida al equipo</div>
    <h1 style="margin:0 0 14px;font-size:27px;line-height:34px;font-weight:750;letter-spacing:-.6px;color:#10385c;">Tu cuenta está lista</h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:24px;color:#28465f;">¡Bienvenido/a, <strong>{{ $name }}</strong>!</p>
    <p style="margin:0 0 22px;font-size:14px;line-height:23px;color:#5f7386;">Tu cuenta de ASAGUA ya está creada. Nos alegra que formes parte del equipo.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;border:1px solid #d7e7ef;border-radius:12px;background-color:#f4f9fc;">
        <tr><td style="padding:17px 19px 6px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1px;color:#1384a7;text-transform:uppercase;">Tus credenciales iniciales</td></tr>
        <tr><td style="padding:8px 19px;font-size:13px;line-height:20px;color:#5f7386;">Cargo</td></tr>
        <tr><td style="padding:0 19px 10px;font-size:15px;line-height:22px;font-weight:700;color:#193f60;">{{ $role }}</td></tr>
        <tr><td style="padding:8px 19px;font-size:13px;line-height:20px;color:#5f7386;">Usuario</td></tr>
        <tr><td style="padding:0 19px 10px;font-size:15px;line-height:22px;font-weight:700;color:#193f60;">{{ $username }}</td></tr>
        <tr><td style="padding:8px 19px;font-size:13px;line-height:20px;color:#5f7386;">Contraseña inicial</td></tr>
        <tr><td style="padding:0 19px 18px;font-size:16px;line-height:23px;font-weight:700;color:#0c5c91;word-break:break-word;">{{ $password }}</td></tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 20px;">
        <tr><td align="center" style="border-radius:9px;background-color:#087e91;">
            <a href="{{ $loginUrl }}" style="display:inline-block;padding:13px 24px;border:1px solid #087e91;border-radius:9px;color:#fff;font-size:14px;line-height:20px;font-weight:700;text-decoration:none;">Ingresar a ASAGUA</a>
        </td></tr>
    </table>

    <p style="margin:0;padding-top:17px;border-top:1px solid #e9eff4;font-size:12px;line-height:20px;color:#718397;">Por seguridad, cambia tu contraseña después de ingresar y no la compartas con otras personas.</p>
    <p style="margin:18px 0 0;font-size:14px;line-height:22px;color:#28465f;">Con aprecio,<br><strong>Equipo ASAGUA</strong></p>
@endsection
