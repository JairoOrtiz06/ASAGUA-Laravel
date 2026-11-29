<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a315a">
    <title>@yield('title', 'Recuperar contraseña · ASAGUA')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/asagua-gota.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/asagua-auth.css') }}">
</head>
<body class="asagua-auth">
    <main class="auth-shell">
        <aside class="auth-brand">
            <a class="auth-logo" href="{{ route('login') }}" aria-label="ASAGUA, volver al inicio de sesión">
                <span class="auth-logo-icon"><img src="{{ asset('images/asagua-gota.svg') }}" alt=""></span>
                <span><strong>ASAGUA</strong><small>Sistema institucional</small></span>
            </a>
            <div class="auth-brand-copy">
                <span class="auth-eyebrow">ACCESO SEGURO</span>
                <h1>Recupera el acceso a tu cuenta.</h1>
                <p>Verificamos que eres tú enviando un código al correo registrado.</p>
            </div>
            <small class="auth-location">Col. Las Flores, Mazariego y Suárez</small>
        </aside>
        <section class="auth-card" aria-labelledby="auth-title">
            @yield('auth-content')
        </section>
    </main>
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            button.addEventListener('click', () => {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Ocultar' : 'Mostrar';
                button.setAttribute('aria-pressed', String(show));
            });
        });
    </script>
</body>
</html>
