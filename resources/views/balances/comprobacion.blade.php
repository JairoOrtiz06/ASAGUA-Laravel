@extends('layouts.app')
@section('title', 'ASAGUA — Balance de comprobación')
@section('content')
<div class="topbar"><div><h2>Balance de comprobación</h2><p class="muted">Saldos por cuenta a partir de los movimientos del diario.</p></div><div class="actions"><x-volver :destino="route(auth()->user()->rol === 'Auditor' ? 'panel.auditor' : 'panel.contador')" texto="Volver al panel" /><a class="button secondary" href="{{ route('reportes.balance-comprobacion.descargar', request()->only(['fecha_inicio', 'fecha_fin'])) }}">Descargar PDF</a><a class="button secondary" href="{{ route('reportes.balance-comprobacion.excel', request()->only(['fecha_inicio', 'fecha_fin'])) }}">Descargar Excel</a></div></div>
<form method="GET" action="{{ route('balances.comprobacion') }}" class="form-grid" style="margin-bottom:18px">
    <label>Fecha de inicio<input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}"></label>
    <label>Fecha final<input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}"></label>
    <div class="actions field-full"><button type="submit">Consultar</button><a class="button secondary" href="{{ route('balances.comprobacion') }}">Reiniciar filtro</a></div>
</form>
<div class="table-wrap tabla-contable" tabindex="0" role="region" aria-label="Tabla contable desplazable">
    <table>
        <thead><tr><th>Cuenta</th><th>Código</th><th>Partidas</th><th class="importe-contable">Debe</th><th class="importe-contable">Haber</th><th class="importe-contable">Saldo deudor</th><th class="importe-contable">Saldo acreedor</th></tr></thead>
        <tbody>
        @forelse($balance['cuentas'] as $cuenta)
            <tr>
                <td>{{ $cuenta['cuenta'] }}</td>
                <td>{{ $cuenta['codigo'] }}</td>
                <td>@foreach($cuenta['conceptos'] as $concepto){{ $concepto }}@if(! $loop->last)<br>@endif @endforeach</td>
                <td class="importe-contable">{{ $cuenta['debe'] }}</td>
                <td class="importe-contable">{{ $cuenta['haber'] }}</td>
                <td class="importe-contable">{{ $cuenta['saldo_deudor'] }}</td>
                <td class="importe-contable">{{ $cuenta['saldo_acreedor'] }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No hay movimientos para el filtro seleccionado.</td></tr>
        @endforelse
        </tbody>
        @if($balance['cuentas'])
            <tfoot><tr><th colspan="3">Totales</th><th class="importe-contable">{{ $balance['total_debe'] }}</th><th class="importe-contable">{{ $balance['total_haber'] }}</th><th class="importe-contable">{{ $balance['total_deudor'] }}</th><th class="importe-contable">{{ $balance['total_acreedor'] }}</th></tr></tfoot>
        @endif
    </table>
</div>
@if($balance['cuentas'])
    <p class="muted" style="margin-top:15px">
        @if($balance['total_debe'] === $balance['total_haber'] && $balance['total_deudor'] === $balance['total_acreedor'])
            ✅ Balanceado
        @else
            ⚠ Desbalanceado
        @endif
    </p>
@endif
@endsection
