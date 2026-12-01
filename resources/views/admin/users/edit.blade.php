@extends('layouts.app')
@section('title', 'ASAGUA — Editar usuario')

@section('content')
<h2>Editar usuario #{{ $user->id_usuario }}</h2>
<form method="POST" action="{{ route('admin.users.update', $user) }}">
    @csrf
    @method('PUT')
    @include('admin.users.form')
    <div class="actions" style="margin-top:20px">
        <button type="submit">Guardar cambios</button>
        <a class="button secondary" href="{{ route('admin.users.index') }}">Cancelar</a>
    </div>
</form>

@if ($puedeEliminarse)
    <section class="section panel-link" aria-labelledby="eliminar-usuario">
        <h3 id="eliminar-usuario">Eliminar cuenta</h3>
        <p>Esta acción es permanente. Para confirmarla, escribe <strong>{{ $user->usuario }}</strong>.</p>
        <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
            @csrf
            @method('DELETE')
            <label for="confirmar_usuario">Nombre de usuario</label>
            <input id="confirmar_usuario" name="confirmar_usuario" required maxlength="100" autocomplete="off">
            <button class="button warning" type="submit">Eliminar definitivamente</button>
        </form>
    </section>
@endif
@endsection
