@extends('layouts.app')

@section('title', 'ASAGUA — Gestión de usuarios')

@section('content')
<section class="usuarios-listado" aria-labelledby="titulo-usuarios">
    <header class="topbar">
        <h2 id="titulo-usuarios">Gestión de usuarios</h2>
        <div class="actions">
            <a class="button" href="{{ route('admin.users.create') }}">Registrar usuario</a>
            <a class="button secondary" href="{{ route('panel.admin') }}">Volver al panel</a>
        </div>
    </header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="usuarios-filtro" role="search" aria-label="Buscar usuarios">
        <label>Buscar usuario
            <input type="search" name="q" value="{{ $search }}" placeholder="Nombre, correo o usuario">
        </label>
        <div class="actions">
            <button type="submit">Buscar</button>
            @if($search !== '')
                <a class="button secondary" href="{{ route('admin.users.index') }}">Limpiar</a>
            @endif
        </div>
    </form>

    <p class="muted usuarios-conteo">{{ $users->total() }} {{ $users->total() === 1 ? 'usuario' : 'usuarios' }}</p>
    <div class="table-wrap usuarios-tabla" tabindex="0" role="region" aria-labelledby="titulo-usuarios">
        <table role="table">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Cuenta</th>
                    <th scope="col" role="columnheader">Correo electrónico</th>
                    <th scope="col" role="columnheader">Rol</th>
                    <th scope="col" role="columnheader">Estado</th>
                    <th scope="col" role="columnheader">Acciones</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
            @forelse($users as $user)
                <tr role="row">
                    <th scope="row" role="rowheader" class="usuarios-identidad">
                        <strong>{{ $user->nombre }} {{ $user->apellido }}</strong>
                        <small>{{ $user->usuario }} · ID {{ $user->id_usuario }}</small>
                    </th>
                    <td role="cell" class="usuarios-correo">
                        <span class="usuarios-etiqueta" aria-hidden="true">Correo electrónico</span>
                        {{ $user->email }}
                    </td>
                    <td role="cell">
                        <span class="usuarios-etiqueta" aria-hidden="true">Rol</span>
                        {{ $user->rol }}
                    </td>
                    <td role="cell">
                        <span class="usuarios-etiqueta" aria-hidden="true">Estado</span>
                        <span @class(['usuarios-estado', 'usuarios-estado-activo' => $user->activo])>{{ $user->activo ? 'Activo' : 'Inactivo' }}</span>
                    </td>
                    <td role="cell" class="usuarios-acciones-celda">
                        <div class="actions usuarios-acciones">
                            <a class="button secondary" href="{{ route('admin.users.edit', $user) }}">Editar</a>
                            @unless(auth()->user()->is($user))
                                <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button @class(['button', 'usuarios-desactivar' => $user->activo, 'success' => ! $user->activo]) type="submit">
                                        {{ $user->activo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr role="row"><td role="cell" colspan="5" class="usuarios-vacio muted">{{ $search !== '' ? 'No hay usuarios que coincidan con la búsqueda.' : 'No hay usuarios registrados.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <nav class="actions usuarios-paginas" aria-label="Páginas de usuarios">
            @if($users->previousPageUrl())
                <a class="button secondary" href="{{ $users->previousPageUrl() }}">Anterior</a>
            @endif
            <span class="muted">Página {{ $users->currentPage() }} de {{ $users->lastPage() }}</span>
            @if($users->nextPageUrl())
                <a class="button secondary" href="{{ $users->nextPageUrl() }}">Siguiente</a>
            @endif
        </nav>
    @endif
</section>
@endsection
