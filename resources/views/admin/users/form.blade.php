<div class="form-grid">
    <div>
        <label for="nombre">Nombre</label>
        <input id="nombre" name="nombre" value="{{ old('nombre', $user->nombre ?? '') }}" maxlength="100" autocomplete="given-name" pattern="\p{L}[\p{L}\p{M}\s.'’\-]*" title="Usa letras, espacios, puntos, apóstrofes o guiones." required @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
        @error('nombre')<small class="user-field-error" id="nombre-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="apellido">Apellido</label>
        <input id="apellido" name="apellido" value="{{ old('apellido', $user->apellido ?? '') }}" maxlength="100" autocomplete="family-name" pattern="\p{L}[\p{L}\p{M}\s.'’\-]*" title="Usa letras, espacios, puntos, apóstrofes o guiones." required @error('apellido') aria-invalid="true" aria-describedby="apellido-error" @enderror>
        @error('apellido')<small class="user-field-error" id="apellido-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" maxlength="255" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email')<small class="user-field-error" id="email-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="usuario">Usuario</label>
        <input id="usuario" name="usuario" value="{{ old('usuario', $user->usuario ?? '') }}" minlength="3" maxlength="100" autocomplete="username" required @error('usuario') aria-invalid="true" aria-describedby="usuario-error" @enderror>
        @error('usuario')<small class="user-field-error" id="usuario-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="password">Contraseña</label>
        <div class="user-password-field">
            <input id="password" type="password" name="password" autocomplete="new-password" @if(! isset($user)) required @endif @if(isset($user) && ! $errors->has('password')) aria-describedby="password-hint" @endif @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            <button class="user-password-toggle" type="button" data-user-password-toggle="password" aria-controls="password" aria-pressed="false">Mostrar</button>
        </div>
        @if(isset($user))<small id="password-hint">Dejar vacío para conservar la contraseña.</small>@endif
        @error('password')<small class="user-field-error" id="password-error">{{ $message }}</small>@enderror
    </div>
    <div>
        <label for="rol">Rol</label>
        <select id="rol" name="rol" required>@foreach(['Admin', 'Contador', 'Auditor'] as $role)<option value="{{ $role }}" @selected(old('rol', $user->rol ?? 'Contador') === $role)>{{ $role }}</option>@endforeach</select>
    </div>
</div>

<script>
    document.querySelectorAll('[data-user-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.userPasswordToggle);
        if (!input) return;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Ocultar' : 'Mostrar';
            button.setAttribute('aria-pressed', String(show));
        });
    });
</script>
