@extends('layouts.recovery')

@section('title', 'Recuperar contraseña · ASAGUA')

@section('auth-content')
    <span class="auth-step">PASO 1 DE 3</span>
    <h2 id="auth-title">Solicita tu código</h2>
    <p class="auth-intro">Escribe el correo electrónico registrado en tu cuenta ASAGUA.</p>

    @if ($errors->any())
        <div class="auth-alert auth-alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.recovery.send') }}" class="auth-form">
        @csrf
        <label for="email">Correo electrónico</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="nombre@correo.com" maxlength="255" required autofocus>
        <button class="auth-submit" type="submit">Enviar código</button>
    </form>

    <a class="auth-back" href="{{ route('login') }}">← Volver al inicio de sesión</a>
@endsection
