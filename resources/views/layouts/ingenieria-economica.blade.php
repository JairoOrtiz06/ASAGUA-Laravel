@extends('layouts.app')

@section('title', 'ASAGUA — Ingeniería Económica')

@push('styles')
    <style>
        .main:has(.economia), .economia, .economia fieldset, .economia .panel-link { min-width:0; }
        .economia .table-wrap { max-width:100%; overflow-x:auto; }
        .economia select, .economia input, .economia textarea { max-width:100%; scroll-margin-block:1rem; }
        .economia a:focus-visible, .economia button:focus-visible, .economia input:focus-visible,
        .economia select:focus-visible, .economia textarea:focus-visible, .economia summary:focus-visible,
        .economia [tabindex]:focus-visible, .nav:has(.economia-salto) a:focus-visible {
            outline:3px solid #0a4d8c; outline-offset:3px;
        }
        .nav:has(.economia-salto) .economia-salto { position:fixed; top:0.5rem; left:0.5rem; z-index:5; transform:translateY(-200%); }
        .nav:has(.economia-salto) .economia-salto:focus { transform:none; background:white; color:#17324d; }
        .economia .economia-aviso { border-inline-start:4px solid #946200; background:#fff4d3; color:#573c00; padding:.75rem 1rem; }
        .economia .economia-bloqueo { border-inline-start:4px solid #991b1b; background:#fee2e2; color:#7f1d1d; padding:.75rem 1rem; }
        @media(max-width:760px) {
            .main:has(.economia) .card { padding:16px; }
            .app:has(.economia) .sidebar { position:relative; top:auto; padding:14px; }
            .app:has(.economia) .sidebar .brand { margin-bottom:10px; }
            .economia .form-grid, .economia .panel-grid { grid-template-columns:minmax(0,1fr); }
            .economia .panel-link { padding:12px; }
            .economia .flujo-grafica li { grid-template-columns:2.5rem minmax(1rem,1fr) minmax(3rem,auto); }
        }
        .economia .topbar { flex-wrap:wrap; }
        .economia .topbar p { margin-bottom:0; }
        .economia .proyectos-busqueda { margin:0 0 1rem; }
        .economia .proyectos-busqueda input { width:min(100%, 22rem); }
        .economia .button.button-regresar {
            min-height:44px;
            padding:7px 13px 7px 8px;
            border-color:#5a908d;
            background:#eff9f7;
            color:#124e4c;
            box-shadow:none;
            transition:none;
        }
        .economia .button.button-regresar:hover {
            border-color:#226c68;
            background:#dff2ef;
            box-shadow:none;
            transform:none;
        }
        .economia .button.button-regresar:active { background:#cce8e4; }
        .economia .button-regresar-icono {
            display:grid;
            flex:0 0 26px;
            width:26px;
            height:26px;
            place-items:center;
            border-radius:50%;
            background:#d2ebe7;
            color:inherit;
            font-size:1.1rem;
            line-height:1;
        }
        .economia .economia-form { max-width:960px; }
        .economia .form-grid + .actions { margin-top:20px; }
        .economia textarea { width:100%; margin-top:6px; padding:10px; border:1px solid #a9c5d8; border-radius:6px; font:inherit; resize:vertical; }
        .economia .field small { display:block; margin-top:6px; }
        .economia .field-error { color:#991b1b; }
        .economia .section { margin-top:24px; }
        .economia .section > .topbar { margin-bottom:12px; }
        .economia h3 { color:var(--navy); margin:0; }
        .economia .records { list-style:none; padding:0; margin:0; }
        .economia .records > li { padding:14px 0; overflow-wrap:anywhere; }
        .economia .records > li + li { border-top:1px solid #dbe7f0; }
        .economia .records .actions { margin-top:10px; }
        .economia .summary { margin:0; }
        .economia .summary dt { font-weight:600; color:var(--navy); }
        .economia .summary dd { margin:6px 0 0; overflow-wrap:anywhere; }
        .economia .evaluacion-resumen { border-inline-start:4px solid #167c79; background:linear-gradient(110deg,#f3faf9,#fff); }
        .economia .evaluacion-resumen ul { margin:.75rem 0 0; padding-inline-start:1.2rem; }
        .economia .evaluacion-resumen li + li { margin-top:.45rem; }
        .economia .tabla-financiera-indicadores table { min-width:580px; }
        .economia .tabla-financiera-simulaciones table { min-width:960px; }
        .economia .tabla-financiera-simulaciones thead th:first-child,
        .economia .tabla-financiera-simulaciones tbody th[scope="row"] { min-width:130px; }
        .economia .tabla-financiera-simulaciones tbody td:nth-child(2) { min-width:220px; }
        .economia .tabla-financiera-memoria table { min-width:1040px; }
        .economia .tabla-financiera-equilibrio table,
        .economia .tabla-financiera-matriz table { min-width:880px; }
        .economia .tabla-financiera-anexo table { min-width:900px; }
        .economia .sensibilidad-valor { white-space:nowrap; font-variant-numeric:tabular-nums; }
        .economia .proyecto-titulo {
            margin:0 0 7px; font-size:clamp(1.35rem,2vw,1.8rem); font-weight:800;
            letter-spacing:-.035em; overflow-wrap:anywhere;
        }
        .economia .proyecto-encabezado { margin-bottom:12px; }
        .economia .proyecto-contexto {
            display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.8rem 1rem;
            padding:.85rem; border:1px solid var(--line); border-radius:12px; background:#f7fafc; line-height:1.4;
        }
        .economia .proyecto-contexto dt { font-size:.82rem; }
        .economia .proyecto-contexto dd { margin-top:.2rem; }
        .economia .proyecto-descripcion { margin:.5rem 0 0; overflow-wrap:anywhere; }
        .economia .proyecto-descripcion-breve { display:block; margin-top:.2rem; font-weight:400; }
        .economia .proyecto-descripcion[open] .proyecto-descripcion-breve { display:none; }
        .economia .proyecto-intro { margin:.35rem 0 .85rem; }
        .economia .proyecto-recorrido {
            margin:0; padding:0; list-style:none; border:1px solid var(--line); border-radius:12px;
        }
        .economia .proyecto-recorrido > li {
            display:grid; grid-template-columns:auto minmax(0,1fr) minmax(0,13rem);
            gap:.45rem .8rem; align-items:start; padding:.65rem .9rem;
        }
        .economia .proyecto-recorrido > li + li { border-top:1px solid var(--line); }
        .economia .proyecto-numero {
            display:grid; place-items:center; width:2rem; height:2rem; border-radius:50%;
            color:#0b595b; background:#e0f2f0; font-weight:800;
        }
        .economia .proyecto-paso-recomendado { background:#edf8f6; box-shadow:inset 4px 0 #267873; }
        .economia .proyecto-estado { display:flex; flex-wrap:wrap; align-items:baseline; gap:.25rem .5rem; margin-top:.4rem; font-size:.82rem; }
        .economia .proyecto-estado strong { padding:.1rem .45rem; border-radius:5px; background:#e9f1f7; color:#25445e; }
        .economia .proyecto-estado .proyecto-estado-completado { background:#d8ede7; color:#184d42; }
        .economia .proyecto-estado .proyecto-estado-revision { background:#fbefd1; color:#664209; }
        .economia .proyecto-accion-recomendada { flex-basis:100%; color:#124e4c; font-weight:700; font-size:.8rem; }
        .economia .proyecto-paso-texto { align-self:center; }
        .economia .proyecto-paso-texto p { margin:.22rem 0 0; }
        .economia .proyecto-paso-acciones {
            display:flex; flex-wrap:wrap; align-items:center; gap:.15rem .65rem; min-width:0;
        }
        @media(min-width:1150px) {
            .economia .proyecto-recorrido > li { grid-template-columns:auto minmax(0,1fr) minmax(0,22rem); }
        }
        .economia .proyecto-paso-acciones .button {
            min-height:44px; max-width:100%; text-align:center;
        }
        .economia .proyecto-paso-acciones > .button { background:#0d5c9e; }
        .economia .proyecto-descripcion > summary {
            padding:.75rem 0; color:var(--navy); font-weight:700;
        }
        .economia .proyecto-solo-lector {
            position:absolute; width:1px; height:1px; padding:0; margin:-1px;
            overflow:hidden; clip-path:inset(50%); white-space:nowrap;
        }
        @media(max-width:1200px) {
            .economia .proyecto-contexto { grid-template-columns:repeat(3,minmax(0,1fr)); }
        }
        @media(max-width:900px) {
            .economia .proyecto-contexto { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
        @media(max-width:620px) {
            .economia .proyecto-recorrido > li { grid-template-columns:auto minmax(0,1fr); }
            .economia .proyecto-paso-acciones { grid-column:2; }
        }
        @media(max-width:680px) {
            .economia .table-wrap:not(.tabla-contable--apilada):has(table)::before {
                position:sticky;
                left:0;
                z-index:1;
                display:block;
                width:max-content;
                max-width:100%;
                padding:.45rem .7rem;
                border-bottom:1px solid var(--line);
                background:#f7fafc;
                color:#526a7c;
                font-size:.72rem;
                content:"Desliza la tabla horizontalmente para ver todas las columnas.";
            }
        }
        @media(max-width:480px) {
            .economia .proyecto-contexto { grid-template-columns:minmax(0,1fr); }
            .economia .evaluacion-acciones { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:stretch; }
            .economia .evaluacion-acciones > .button { width:100%; min-width:0; }
            .economia .evaluacion-acciones > .evaluacion-accion-principal { grid-column:1/-1; }
        }
        @media(max-width:380px) {
            .app:has(.economia) .app-topbar { flex-wrap:wrap; }
            .app:has(.economia) .app-topbar .topbar-context { flex:1 1 100%; }
            .app:has(.economia) .app-topbar .topbar-user { margin-left:auto; }
            .app:has(.economia) .app-topbar .user-details strong {
                max-width:none;
                overflow:visible;
                overflow-wrap:anywhere;
                text-overflow:clip;
                white-space:normal;
            }
        }
        @media(prefers-reduced-motion:reduce) {
            .economia .proyecto-paso-acciones .button { transition:none; transform:none; }
        }
        .economia .description { white-space:pre-wrap; overflow-wrap:anywhere; }
        .economia #resultado-calculo + p, .economia .section li { overflow-wrap:anywhere; }
        .economia .flujo-opcion { display:inline-flex; align-items:center; gap:8px; margin:0 18px 10px 0; }
        .economia .flujo-opcion input { width:auto; margin:0; }
        .economia .flujo-grafica { list-style:none; padding:0; max-height:26rem; overflow:auto; }
        .economia .flujo-grafica li { display:grid; grid-template-columns:3.5rem minmax(5rem,1fr) minmax(5rem,auto); gap:12px; align-items:center; margin:6px 0; }
        .economia .flujo-eje { position:relative; display:block; height:1rem; background:var(--cream); }
        .economia .flujo-eje::before { content:''; position:absolute; top:0; bottom:0; left:50%; border-left:1px solid #a9c5d8; }
        .economia .flujo-barra { position:absolute; top:2px; bottom:2px; left:50%; background:#15803d; }
        .economia .flujo-barra.negativa { left:auto; right:50%; background:#b45309; }
        .economia details:target { outline:2px solid var(--navy); outline-offset:4px; }
        .economia summary { cursor:pointer; }
        @media (width > 680px) {
                html:has(.asagua-ingenieria-economica),
                .asagua-ingenieria-economica .sidebar {
                    scrollbar-gutter: stable;
                }
        }
        .asagua-ingenieria-economica .sidebar .nav { gap:5px; }
        .asagua-ingenieria-economica .sidebar .nav-group-label.economia-nav-seccion {
            margin:14px 9px 5px;
            padding:14px 2px 6px;
            border-top:1px solid rgb(214 240 245 / 16%);
            color:#9bcbd2;
            font-size:.62rem;
            letter-spacing:.12em;
        }
        .asagua-ingenieria-economica .sidebar .nav a.economia-nav-enlace {
            min-height:46px;
            padding:8px 10px;
            gap:11px;
            border-radius:10px;
            color:#d5e8f1;
            font-size:.82rem;
            line-height:1.35;
            transition:background .16s ease,border-color .16s ease,color .16s ease,transform .16s ease;
        }
        .asagua-ingenieria-economica .sidebar .nav a.economia-nav-enlace:hover {
            border-color:rgb(159 221 221 / 18%);
            background:rgb(255 255 255 / 8%);
            color:#fff;
            transform:translateX(2px);
        }
        .asagua-ingenieria-economica .sidebar .nav a.economia-nav-enlace.active {
            border-color:rgb(117 222 208 / 30%);
            background:linear-gradient(100deg,rgb(32 169 160 / 27%),rgb(40 124 197 / 19%));
            box-shadow:inset 3px 0 #72e0ce,0 5px 14px rgb(0 23 41 / 12%);
            color:#fff;
        }
        .asagua-ingenieria-economica .sidebar .nav .economia-nav-icono {
            display:grid;
            flex:0 0 30px;
            width:30px;
            height:30px;
            place-items:center;
            border:1px solid rgb(183 224 238 / 12%);
            border-radius:9px;
            background:rgb(255 255 255 / 7%);
            color:#a9d8e8;
        }
        .asagua-ingenieria-economica .sidebar .nav .economia-nav-icono svg { width:17px; height:17px; }
        .asagua-ingenieria-economica .sidebar .nav a.active .economia-nav-icono {
            border-color:rgb(127 226 210 / 24%);
            background:rgb(122 224 212 / 17%);
            color:#b5fff0;
        }
        .asagua-ingenieria-economica .contabilidad-menu:not([hidden]) {
            align-items:center;
            gap:10px;
            min-height:44px;
            margin:0 0 8px;
            padding:8px 12px;
            border:1px solid #d5e5e9;
            border-radius:11px;
            background:linear-gradient(135deg,#fff,#f1f8f8);
            box-shadow:0 3px 10px rgb(17 69 83 / 6%);
            color:#174d62;
            font-size:.8rem;
            font-weight:700;
            text-align:left;
            transition:border-color .16s ease,background .16s ease,box-shadow .16s ease;
        }
        .asagua-ingenieria-economica .contabilidad-menu:not([hidden]):hover {
            border-color:#a9d1d1;
            background:#f6fbfb;
            box-shadow:0 5px 14px rgb(17 69 83 / 10%);
        }
        .asagua-ingenieria-economica .contabilidad-menu-icono { width:19px; height:19px; }
        .asagua-ingenieria-economica .contabilidad-menu-chevron {
            width:17px;
            height:17px;
            margin-left:auto;
            color:#54818b;
            transition:transform .16s ease;
        }
        .asagua-ingenieria-economica .contabilidad-menu[aria-expanded="true"] .contabilidad-menu-chevron { transform:rotate(180deg); }
        @media(max-width:680px) {
            .asagua-ingenieria-economica .contabilidad-menu:not([hidden]) {
                display:flex;
                width:100%;
            }
            .asagua-ingenieria-economica .sidebar .nav { gap:6px; }
            .asagua-ingenieria-economica .sidebar .nav a.economia-nav-enlace {
                min-height:54px;
                padding:8px;
                gap:8px;
                font-size:.75rem;
            }
            .asagua-ingenieria-economica .sidebar .nav .economia-nav-icono {
                flex-basis:27px;
                width:27px;
                height:27px;
            }
            .asagua-ingenieria-economica .sidebar .nav a.economia-nav-enlace:hover { transform:none; }
            .asagua-ingenieria-economica .sidebar .nav-group-label.economia-nav-seccion { display:none; }
        }
        @media(prefers-reduced-motion:reduce) {
            .asagua-ingenieria-economica .sidebar .nav a.economia-nav-enlace,
            .asagua-ingenieria-economica .contabilidad-menu-chevron { transition:none; }
        }
    </style>
@endpush

@section('sidebar-navigation')
    <a class="economia-salto" href="#contenido-economico">Saltar al contenido</a>
    <a class="economia-nav-enlace" href="{{ route('portal.contador') }}">
        <span class="nav-icon economia-nav-icono" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M13 5h6v14h-6M5 12h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <span>Portal principal</span>
    </a>
    <div class="nav-group-label economia-nav-seccion">INGENIERÍA ECONÓMICA</div>
    <a @class(['economia-nav-enlace', 'active' => request()->routeIs('ingenieria-economica.index')])
        href="{{ route('ingenieria-economica.index') }}"
        @if(request()->routeIs('ingenieria-economica.index')) aria-current="page" @endif>
        <span class="nav-icon economia-nav-icono" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m3.5 10 8.5-6.5 8.5 6.5M5.5 9v10h13V9M9 19v-6h6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <span>Inicio de Ingeniería Económica</span>
    </a>
    <a @class(['economia-nav-enlace', 'active' => request()->routeIs('ingenieria-economica.proyectos.*')])
        href="{{ route('ingenieria-economica.proyectos.index') }}"
        @if(request()->routeIs('ingenieria-economica.proyectos.*')) aria-current="{{ request()->routeIs('ingenieria-economica.proyectos.index') ? 'page' : 'location' }}" @endif>
        <span class="nav-icon economia-nav-icono" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5A2.5 2.5 0 0 1 6.5 6h3l2 2h6A2.5 2.5 0 0 1 20 10.5v7a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M4.5 10h15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
        <span>Mis proyectos</span>
    </a>
    <a @class(['economia-nav-enlace', 'active' => request()->routeIs('ingenieria-economica.herramientas.*')])
        href="{{ route('ingenieria-economica.herramientas.index') }}"
        @if(request()->routeIs('ingenieria-economica.herramientas.*')) aria-current="{{ request()->routeIs('ingenieria-economica.herramientas.index') ? 'page' : 'location' }}" @endif>
        <span class="nav-icon economia-nav-icono" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m7 15 3-4 3 2 5-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M15 7h3v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <span>Herramientas financieras</span>
    </a>
@endsection

@section('content')
    <div class="economia" id="contenido-economico" tabindex="-1">
        @yield('economia-content')
    </div>
    <script src="{{ asset('js/ingenieria-accesibilidad.js') }}" defer></script>
@endsection
