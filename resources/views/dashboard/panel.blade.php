@extends('layouts.app')

@section('title', 'ASAGUA — '.($role === 'Contador' ? 'Contabilidad' : 'Panel '.$role))

@section('content')
<div @class(['panel-modulos', 'panel-contable' => in_array($role, ['Contador', 'Auditor'], true)])>
    <header class="panel-modulos-cabecera">
        <div>
            <h2>{{ $role === 'Contador' ? 'Contabilidad' : 'Panel '.$role }}</h2>
            <p class="muted">{{ $user->nombre }} {{ $user->apellido }}</p>
        </div>
        @if($role === 'Contador')
            <div class="actions panel-modulos-acciones">
                <a class="button" href="{{ route('partidas.create') }}"><span aria-hidden="true">+</span> Registrar partida</a>
                <a class="button secondary" href="{{ route('portal.contador') }}">Portal principal</a>
            </div>
        @elseif($role === 'Auditor')
            <div class="actions panel-modulos-acciones">
                <a class="button" href="{{ route('auditoria.index') }}">Centro de auditoría</a>
            </div>
        @endif
    </header>

    @if($role === 'Admin')
        <div class="panel-modulos-enlaces panel-admin-tarjetas">
            <a href="{{ route('catalogo.index') }}">
                <span class="panel-modulo-icono" aria-hidden="true"></span><span>Catálogo de cuentas</span>
            </a>
            <a href="{{ route('admin.users.index') }}">
                <span class="panel-modulo-icono" aria-hidden="true"></span><span>Gestión de usuarios</span>
            </a>
        </div>
    @else
        @php
            $grupos = [];
            if ($role === 'Contador') {
                $grupos['Registro'] = [
                    'ajustes.index' => 'Ajustes contables',
                    'documentos.create' => 'Registrar documento',
                ];
            }

            $grupos['Consultas'] = ['catalogo.index' => 'Catálogo de cuentas'];
            if (in_array($role, ['Contador', 'Auditor'], true)) {
                $grupos['Consultas'] += [
                    'partidas.index' => 'Partidas contables',
                    'documentos.index' => 'Documentos fuente',
                    'libros.diario' => 'Libro diario',
                    'libros.mayor' => 'Libro mayor',
                ];
                $grupos['Reportes'] = [
                    'balances.comprobacion' => 'Balance de comprobación',
                    'balances.general' => 'Balance general',
                    'balances.resultados' => 'Estado de resultados',
                ];
            }
            if ($role === 'Contador') {
                $grupos['Reportes']['hoja-trabajo.index'] = 'Hoja de trabajo contable';
            }
        @endphp

        @foreach($grupos as $titulo => $enlaces)
            <section class="panel-modulos-grupo">
                <h3>{{ $titulo }}</h3>
                <div class="panel-modulos-enlaces">
                    @foreach($enlaces as $destino => $etiqueta)
                        <a href="{{ route($destino) }}"><span class="panel-modulo-icono" aria-hidden="true"></span><span>{{ $etiqueta }}</span></a>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
</div>
@endsection
