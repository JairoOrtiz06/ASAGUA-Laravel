<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c3767">
    <title>@yield('title', 'ASAGUA')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/asagua-gota.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/asagua-app.css') }}?v={{ filemtime(public_path('css/asagua-app.css')) }}">
    @stack('styles')
    <x-asagua.estilos-enlaces />
</head>
@php($contabilidad = request()->routeIs('libros.*', 'balances.*', 'hoja-trabajo.*', 'catalogo.*', 'admin.cuentas.*', 'partidas.*', 'ajustes.*', 'documentos.*', 'panel.contador', 'panel.auditor', 'auditoria.*'))
@php($esAdmin = auth()->user()?->rol === 'Admin')
@php($navegacionContable = $contabilidad && !$esAdmin)
@php($ingenieriaEconomica = request()->routeIs('ingenieria-economica.*'))
@php($menuMovil = $esAdmin || $navegacionContable || $ingenieriaEconomica)
<body @class(['asagua-app', 'asagua-rol-auditor' => auth()->user()?->rol === 'Auditor', 'asagua-contabilidad' => $contabilidad, 'asagua-navegacion-contable' => $navegacionContable, 'asagua-ingenieria-economica' => $ingenieriaEconomica])>
<div class="app">
    <aside @class(['sidebar', 'sidebar-admin' => $esAdmin])>
        <a class="brand" href="{{ auth()->check() && auth()->user()->rol === 'Contador' ? route('portal.contador') : route('dashboard') }}" aria-label="ASAGUA, inicio">
            <span class="brand-mark" aria-hidden="true"><img src="{{ asset('images/asagua-logo-login.png') }}" alt="" width="1254" height="1254"></span>
            <span class="brand-copy"><strong>ASAGUA</strong><small>Sistema de gestión</small></span>
        </a>
        @auth
            <div class="sidebar-caption">ESPACIO DE TRABAJO</div>
            @if($menuMovil)
                <button type="button" class="contabilidad-menu" aria-controls="navegacion-principal" aria-expanded="false" hidden>
                    <svg class="contabilidad-menu-icono" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <span class="contabilidad-menu-texto">Abrir navegación</span>
                    <svg class="contabilidad-menu-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            @endif
            <nav id="navegacion-principal" class="nav" aria-label="Navegación principal">
                @section('sidebar-navigation')
                <a href="{{ auth()->user()->rol === 'Contador' ? route('portal.contador') : route('dashboard') }}" @class(['active' => request()->routeIs('portal.contador', 'dashboard', 'panel.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m3.5 10 8.5-6.5 8.5 6.5M5.5 9v10h13V9M9 19v-6h6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Inicio</span></a>
                @if($navegacionContable)
                    <div class="nav-group-label nav-group-label-contable">OPERACIÓN CONTABLE</div>
                @endif
                <a href="{{ route('catalogo.index') }}" @class(['active' => request()->routeIs('catalogo.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 4.5h13.5A1.5 1.5 0 0 1 20 6v14H6a2 2 0 0 1-2-2V5.5A1 1 0 0 1 5 4.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8 9h8m-8 4h8m-8 4h5M4.5 17.5A2.5 2.5 0 0 1 7 15h13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span>Catálogo de cuentas</span></a>
                @if(in_array(auth()->user()->rol, ['Contador', 'Auditor'], true))
                    <a href="{{ route('partidas.index') }}" @class(['active' => request()->routeIs('partidas.index', 'partidas.show')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 4h10a2 2 0 0 1 2 2v14H5V6a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 9h6m-6 4h6m-6 4h3m5-12v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span>Partidas contables</span></a>
                    <a href="{{ route('documentos.index') }}" @class(['active' => request()->routeIs('documentos.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 4v4h4m-9 4h6m-6 4h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span>Documentos fuente</span></a>
                    <div class="nav-group-label">CONSULTAS E INFORMES</div>
                    <a href="{{ route('libros.diario') }}" @class(['active' => request()->routeIs('libros.diario')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 5h14M5 10h14M5 15h14M5 20h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M8 3v18" stroke="currentColor" stroke-width="1.8"/></svg></span><span>Libro diario</span></a>
                    <a href="{{ route('libros.mayor') }}" @class(['active' => request()->routeIs('libros.mayor')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5.5h16M4 18.5h16M6 5.5v13m12-13v13M9 9h6m-6 3.5h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Libro mayor</span></a>
                    <a href="{{ route('balances.comprobacion') }}" @class(['active' => request()->routeIs('balances.comprobacion')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5h16v14H4zM4 10h16M9 5v14m6-14v14" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M6 7.5h1m5 5h1m4 3h1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span>Balance de comprobación</span></a>
                    <a href="{{ route('balances.general') }}" @class(['active' => request()->routeIs('balances.general')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 20V8l8-4 8 4v12M2.5 20h19M8 10v2m4-2v2m4-2v2M8 16v4m4-4v4m4-4v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Balance general</span></a>
                    <a href="{{ route('balances.resultados') }}" @class(['active' => request()->routeIs('balances.resultados')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m7 15 3-4 3 2 4-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 5h3v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Estado de resultados</span></a>
                    @if(auth()->user()->rol === 'Contador')<a href="{{ route('hoja-trabajo.index') }}" @class(['active' => request()->routeIs('hoja-trabajo.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 5h16v14H4zM4 10h16M4 15h16M10 5v14M15 5v14" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span><span>Hoja de trabajo</span></a>@endif
                @endif
                @if(auth()->user()->rol === 'Contador')
                    <div class="nav-group-label">GESTIÓN CONTABLE</div>
                    <a href="{{ route('partidas.create') }}" @class(['active' => request()->routeIs('partidas.create', 'partidas.store')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 4h10a2 2 0 0 1 2 2v14H5V6a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 9v6m-3-3h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span><span>Registrar partida</span></a>
                    <a href="{{ route('ajustes.index') }}" @class(['active' => request()->routeIs('ajustes.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h9m4 0h3M4 17h3m4 0h9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="15" cy="7" r="2" stroke="currentColor" stroke-width="1.8"/><circle cx="9" cy="17" r="2" stroke="currentColor" stroke-width="1.8"/></svg></span><span>Ajustes contables</span></a>
                @endif
                @if(auth()->user()->rol === 'Auditor')
                    <div class="nav-group-label">AUDITORÍA</div>
                    <a href="{{ route('auditoria.index') }}" @class(['active' => request()->routeIs('auditoria.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Centro de auditoría</span></a>
                @endif
                @if(auth()->user()->rol === 'Admin')
                    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 20v-1.5A4.5 4.5 0 0 1 8 14h2a4.5 4.5 0 0 1 4.5 4.5V20m1-12a3 3 0 0 1 0 6m1 1h1a4 4 0 0 1 4 4v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Gestión de usuarios</span></a>
                @endif
                @show
            </nav>
            <div class="sidebar-bottom"><div class="sidebar-note"><span class="status-dot"></span><span>Plataforma ASAGUA<small>Gestión institucional</small></span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="logout-button">Cerrar sesión</button></form>
            </div>
        @endauth
    </aside>
    <main class="main">
        @auth
            @php($routeTitle = match (true) {
                request()->routeIs('ingenieria-economica.*') => 'Ingeniería Económica',
                request()->routeIs('balances.*') => 'Estados financieros',
                request()->routeIs('libros.*') => 'Libros contables',
                request()->routeIs('partidas.*') => 'Partidas contables',
                request()->routeIs('documentos.*') => 'Documentos fuente',
                request()->routeIs('catalogo.*') => 'Catálogo de cuentas',
                request()->routeIs('admin.users.*') => 'Gestión de usuarios',
                request()->routeIs('ajustes.*') => 'Ajustes contables',
                request()->routeIs('hoja-trabajo.*') => 'Hoja de trabajo',
                request()->routeIs('auditoria.*') => 'Centro de auditoría',
                default => 'Panel de trabajo',
            })
            <header class="app-topbar"><div class="topbar-context"><span class="topbar-kicker">ASAGUA <span aria-hidden="true">/</span> <span>@yield('section-name', $routeTitle)</span></span><span class="topbar-date">Sistema administrativo y contable</span></div>
                <div class="topbar-user"><span class="user-avatar">{{ substr(auth()->user()->nombre ?? 'U', 0, 1) }}{{ substr(auth()->user()->apellido ?? '', 0, 1) }}</span><span class="user-details"><strong>{{ auth()->user()->nombre }}</strong><small>{{ auth()->user()->rol }}</small></span></div>
            </header>
        @endauth
        <section class="card">
            @if(session('status')) <div class="alert" role="status">{{ session('status') }}</div> @endif
            @if(session('error')) <div class="errors" role="alert">{{ session('error') }}</div> @endif
            @if($errors->any())<div class="errors" role="alert"><strong>Revisa la información ingresada.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </section>
        <footer class="app-footer"><span class="footer-brand"><span class="footer-mark" aria-hidden="true"><img src="{{ asset('images/asagua-logo-login.png') }}" alt="" width="1254" height="1254"></span><span><strong>ASAGUA</strong><small>Sistema institucional de gesti&oacute;n</small></span></span><span class="footer-meta"><i></i> Plataforma de uso interno</span></footer>
    </main>
</div>
@if($menuMovil && auth()->check())
<script>
    const menuNavegacion = document.querySelector('.contabilidad-menu');
    const textoMenu = menuNavegacion.querySelector('.contabilidad-menu-texto');

    function cambiarEstadoMenu(abierto) {
        menuNavegacion.setAttribute('aria-expanded', String(abierto));
        textoMenu.textContent = abierto ? 'Cerrar navegación' : 'Abrir navegación';
    }

    menuNavegacion.addEventListener('click', () => {
        cambiarEstadoMenu(menuNavegacion.getAttribute('aria-expanded') === 'false');
    });

    menuNavegacion.parentElement.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && menuNavegacion.getAttribute('aria-expanded') === 'true' && menuNavegacion.getClientRects().length) {
            evento.preventDefault();
            cambiarEstadoMenu(false);
            menuNavegacion.focus();
        }
    });
    menuNavegacion.hidden = false;
</script>
@endif
</body>
</html>
