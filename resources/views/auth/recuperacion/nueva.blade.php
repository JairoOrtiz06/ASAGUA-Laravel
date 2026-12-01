@extends('layouts.recovery')

@section('title', 'Crear contraseña nueva · ASAGUA')

@section('auth-content')
    <span class="auth-step">PASO 3 DE 3</span>
    <h2 id="auth-title">Crea una contraseña nueva</h2>
    <p class="auth-intro">El código fue validado. Define una contraseña de al menos 12 caracteres.</p>

    @if ($errors->any())
        <div class="auth-alert auth-alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.recovery.update') }}" class="auth-form">
        @csrf
        <label for="password">Nueva contraseña</label>
        <div class="auth-password-field">
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required autofocus>
            <button class="auth-password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-pressed="false">Mostrar</button>
        </div>
        <label for="password_confirmation">Confirma la contraseña</label>
        <div class="auth-password-field">
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
            <button class="auth-password-toggle" type="button" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-pressed="false">Mostrar</button>
        </div>
        <button class="auth-submit" type="submit">Guardar contraseña nueva</button>
    </form>
    <a class="auth-back" href="{{ route('login') }}">Volver al inicio de sesión</a>
@endsection
