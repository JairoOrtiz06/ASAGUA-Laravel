@extends('layouts.recovery')

@section('title', 'Verificar código · ASAGUA')

@section('auth-content')
    <span class="auth-step">PASO 2 DE 3</span>
    <h2 id="auth-title">Revisa tu correo</h2>
    <p class="auth-intro">Si el correo pertenece a una cuenta activa, recibirás un código de 6 dígitos.</p>

    @if (session('status'))
        <div class="auth-alert auth-alert--success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="auth-alert auth-alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.recovery.verify') }}" class="auth-form">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <label for="code">Código de verificación</label>
        <input id="code" class="auth-code-input" type="text" name="code" value="{{ old('code') }}" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" required autofocus>
        <small class="auth-hint">El código vence en 10 minutos.</small>
        <button class="auth-submit" type="submit">Verificar código</button>
    </form>

    <form method="POST" action="{{ route('password.recovery.send') }}" class="auth-resend">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <button type="submit">Enviar otro código</button>
    </form>
    <a class="auth-back" href="{{ route('login') }}">← Volver al inicio de sesión</a>
@endsection
