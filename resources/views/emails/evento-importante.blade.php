@extends('emails.layout')
@section('email-title', 'Aviso de actividad importante')
@section('email-content')
    <div style="padding-bottom:9px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1.5px;color:#1384a7;text-transform:uppercase;">Control del sistema</div>
    <h1 style="margin:0 0 14px;font-size:27px;line-height:34px;font-weight:750;letter-spacing:-.6px;color:#10385c;">Actividad importante</h1>
    <p style="margin:0 0 18px;font-size:15px;line-height:24px;color:#28465f;">Hola, <strong>{{ $name }}</strong>. Se registró un movimiento relevante en ASAGUA.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;border:1px solid #d7e7ef;border-radius:12px;background-color:#f4f9fc;">
        <tr><td style="padding:18px 19px 7px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:1px;color:#1384a7;text-transform:uppercase;">{{ $title }}</td></tr>
        <tr><td style="padding:5px 19px 16px;font-size:14px;line-height:23px;color:#405d74;">{{ $description }}</td></tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px;">
        <tr><td style="padding:6px 0;font-size:13px;line-height:20px;color:#718397;">Responsable</td><td align="right" style="padding:6px 0;font-size:13px;line-height:20px;font-weight:700;color:#28465f;">{{ $actorName }} ({{ $actorUsername }})</td></tr>
        <tr><td style="padding:6px 0;border-top:1px solid #e9eff4;font-size:13px;line-height:20px;color:#718397;">Fecha y hora</td><td align="right" style="padding:6px 0;border-top:1px solid #e9eff4;font-size:13px;line-height:20px;font-weight:700;color:#28465f;">{{ $eventDate }}</td></tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 20px;">
        <tr><td align="center" style="border-radius:9px;background-color:#087e91;">
            <a href="{{ $bitacoraUrl }}" style="display:inline-block;padding:13px 24px;border:1px solid #087e91;border-radius:9px;color:#fff;font-size:14px;line-height:20px;font-weight:700;text-decoration:none;">Abrir bitácora</a>
        </td></tr>
    </table>

    <p style="margin:0;padding-top:17px;border-top:1px solid #e9eff4;font-size:12px;line-height:20px;color:#718397;">Este aviso corresponde a una acción importante registrada en la bitácora de ASAGUA.</p>
    <p style="margin:18px 0 0;font-size:14px;line-height:22px;color:#28465f;">Saludos,<br><strong>Equipo ASAGUA</strong></p>
@endsection
