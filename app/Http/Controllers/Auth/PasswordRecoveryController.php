<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordRecoveryCode;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class PasswordRecoveryController extends Controller
{
    private const CODE_TTL_MINUTES = 10;

    public function create(): View
    {
        return view('auth.recuperacion.solicitar');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Escribe el correo registrado en tu cuenta.',
            'email.email' => 'Escribe una dirección de correo válida.',
            'email.max' => 'El correo no puede superar 255 caracteres.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $ipKey = $this->limiterKey('envio-ip', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($ipKey, 3)) {
            return back()->withInput()->withErrors([
                'email' => 'Se hicieron varias solicitudes. Espera 15 minutos antes de intentarlo de nuevo.',
            ]);
        }
        RateLimiter::hit($ipKey, 900);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('activo', true)
            ->first();

        if (! $user) {
            return redirect()->route('password.recovery')->withInput()->withErrors([
                'email' => 'El correo no está registrado en una cuenta activa de la empresa.',
            ]);
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return back()->withInput()->withErrors([
                'email' => 'El envío de correo aún no está activado. Configura Gmail SMTP en el archivo .env para solicitar códigos.',
            ]);
        }

        $emailKey = $this->limiterKey('envio-correo', $email);
        if (! RateLimiter::tooManyAttempts($emailKey, 1)) {
            RateLimiter::hit($emailKey, 60);
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($code), 'created_at' => now()],
            );

            try {
                $user->notify(new PasswordRecoveryCode($code));
            } catch (Throwable) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                Log::warning('ASAGUA no pudo enviar un código de recuperación por correo.', ['user_id' => $user->id_usuario]);

                return back()->withInput()->withErrors([
                    'email' => 'No se pudo enviar el código. Revisa la configuración de Gmail SMTP e inténtalo más tarde.',
                ]);
            }
        }

        $request->session()->forget('recovery_verified_at');
        $request->session()->put('recovery_email', $user->email);

        return redirect()->route('password.recovery.code')->with(
            'status',
            'Si el correo corresponde a una cuenta activa, recibirás un código. Revisa también la carpeta de correo no deseado.',
        );
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('recovery_email');
        if (! is_string($email) || $email === '') {
            return redirect()->route('password.recovery');
        }

        return view('auth.recuperacion.codigo', compact('email'));
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'regex:/^\d{6}$/'],
        ], [
            'code.required' => 'Escribe el código que recibiste por correo.',
            'code.regex' => 'El código debe tener exactamente 6 números.',
        ]);

        $email = (string) $request->session()->get('recovery_email', '');
        if ($email === '' || ! hash_equals(Str::lower($email), Str::lower($validated['email']))) {
            return redirect()->route('password.recovery')->withErrors([
                'email' => 'La solicitud venció. Pide un código nuevo.',
            ]);
        }

        $ipKey = $this->limiterKey('verificacion-ip', (string) $request->ip());
        $emailKey = $this->limiterKey('verificacion-correo', $email);
        if (RateLimiter::tooManyAttempts($ipKey, 10) || RateLimiter::tooManyAttempts($emailKey, 5)) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return back()->withErrors(['code' => 'Se agotaron los intentos. Solicita un código nuevo.']);
        }

        $entry = DB::table('password_reset_tokens')->where('email', $email)->first();
        $expired = ! $entry || Carbon::parse($entry->created_at)->addMinutes(self::CODE_TTL_MINUTES)->isPast();
        if ($expired || ! Hash::check($validated['code'], $entry->token)) {
            RateLimiter::hit($ipKey, 600);
            RateLimiter::hit($emailKey, 600);
            if ($expired) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
            }

            return back()->withInput(['email' => $email])->withErrors([
                'code' => $expired ? 'El código venció. Solicita uno nuevo.' : 'El código no es válido. Revísalo e inténtalo otra vez.',
            ]);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($emailKey);
        $request->session()->put('recovery_verified_at', now()->timestamp);

        return redirect()->route('password.recovery.reset');
    }

    public function resetForm(Request $request): View|RedirectResponse
    {
        $email = $this->verifiedEmail($request);
        if (! $email) {
            return redirect()->route('password.recovery')->withErrors([
                'email' => 'La verificación venció. Solicita un código nuevo.',
            ]);
        }

        return view('auth.recuperacion.nueva', compact('email'));
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $email = $this->verifiedEmail($request);
        if (! $email) {
            return redirect()->route('password.recovery')->withErrors([
                'email' => 'La verificación venció. Solicita un código nuevo.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)],
        ], [
            'password.required' => 'Escribe una contraseña nueva.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 12 caracteres.',
        ]);

        $updated = DB::transaction(function () use ($email, $validated): bool {
            $entry = DB::table('password_reset_tokens')->where('email', $email)->lockForUpdate()->first();
            if (! $entry || Carbon::parse($entry->created_at)->addMinutes(self::CODE_TTL_MINUTES)->isPast()) {
                return false;
            }

            $user = User::query()->where('email', $email)->where('activo', true)->first();
            if (! $user) {
                return false;
            }

            $user->forceFill(['password' => Hash::make($validated['password'])])->save();
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return true;
        });

        if (! $updated) {
            return redirect()->route('password.recovery')->withErrors([
                'email' => 'El código venció o ya fue utilizado. Solicita uno nuevo.',
            ]);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Tu contraseña se cambió correctamente. Ya puedes iniciar sesión.');
    }

    private function verifiedEmail(Request $request): ?string
    {
        $email = $request->session()->get('recovery_email');
        $verifiedAt = $request->session()->get('recovery_verified_at');
        if (! is_string($email) || ! is_numeric($verifiedAt) || now()->timestamp - (int) $verifiedAt > self::CODE_TTL_MINUTES * 60) {
            return null;
        }

        $entry = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (! $entry || Carbon::parse($entry->created_at)->addMinutes(self::CODE_TTL_MINUTES)->isPast()) {
            return null;
        }

        return $email;
    }

    private function limiterKey(string $purpose, string $value): string
    {
        return 'asagua:password-recovery:'.$purpose.':'.hash('sha256', Str::lower($value));
    }
}
