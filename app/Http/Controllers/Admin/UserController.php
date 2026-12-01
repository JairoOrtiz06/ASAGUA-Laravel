<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserFormRequest;
use App\Models\User;
use App\Notifications\BienvenidaNuevoUsuario;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = "%{$search}%";
                $query->where(function ($nested) use ($like): void {
                    foreach (['usuario', 'nombre', 'apellido', 'email'] as $field) {
                        $nested->orWhereRaw("LOWER({$field}) LIKE LOWER(?)", [$like]);
                    }
                });
            })
            ->orderByDesc('id_usuario')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(UserFormRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $contrasenaInicial = $data['password'];
        $data['password'] = Hash::make($data['password']);
        $data['activo'] = true;

        try {
            $user = (new User($data))->forceFill(['sin_acceso_verificado' => true]);
            $user->save();
        } catch (QueryException $error) {
            if (! in_array($error->getCode(), ['23000', '23505'], true)) {
                throw $error;
            }
            throw ValidationException::withMessages($this->duplicateUserMessages($data));
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return redirect()->route('admin.users.index')->with('status',
                'Usuario registrado. El correo de bienvenida no se envió porque el correo saliente aún no está configurado.');
        }

        try {
            $user->notify(new BienvenidaNuevoUsuario($contrasenaInicial));
        } catch (Throwable $error) {
            Log::warning('ASAGUA no pudo enviar el correo de bienvenida al usuario recién creado.', [
                'user_id' => $user->id_usuario,
            ]);

            return redirect()->route('admin.users.index')->with('status',
                'Usuario registrado, pero no se pudo enviar el correo de bienvenida. Revisa la configuración SMTP.');
        }

        return redirect()->route('admin.users.index')->with('status',
            'Usuario registrado y correo de bienvenida enviado correctamente.');
    }

    public function edit(Request $request, User $user): View
    {
        $puedeEliminarse = ! $request->user()->is($user) && $user->puedeEliminarse();

        return view('admin.users.edit', compact('user', 'puedeEliminarse'));
    }

    public function update(UserFormRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        try {
            DB::transaction(function () use ($request, $user, $data): void {
                $cambiaRolPropio = $data['rol'] !== 'Admin' && $request->user()->is($user);
                $target = $this->bloquearUsuario($request, $user, $cambiaRolPropio);
                $target->update($data);
            }, 3);
        } catch (QueryException $error) {
            if (! in_array($error->getCode(), ['23000', '23505'], true)) {
                throw $error;
            }
            throw ValidationException::withMessages($this->duplicateUserMessages($data, $user));
        }

        return redirect()->route('admin.users.index')->with('status', 'Usuario actualizado correctamente.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $activo = DB::transaction(function () use ($request, $user): bool {
            $target = $this->bloquearUsuario($request, $user);
            if ($request->user()->is($target)) {
                throw ValidationException::withMessages(['usuario' => 'No puedes desactivar tu propia cuenta.']);
            }

            $target->update(['activo' => ! $target->activo]);

            return $target->activo;
        }, 3);

        return back()->with('status', $activo
            ? 'Usuario activado correctamente.'
            : 'Usuario desactivado correctamente.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $user): void {
                $target = $this->bloquearUsuario($request, $user);
                if ($request->user()->is($target) || ! $target->puedeEliminarse()) {
                    throw ValidationException::withMessages([
                        'eliminar' => 'Esta cuenta no se puede eliminar. Puedes desactivarla desde el listado de usuarios.',
                    ]);
                }

                if ($request->input('confirmar_usuario') !== $target->usuario) {
                    throw ValidationException::withMessages([
                        'eliminar' => 'Escribe el nombre de usuario exacto para confirmar la eliminación.',
                    ]);
                }

                $target->delete();
            }, 3);
        } catch (QueryException $error) {
            if (! in_array($error->getCode(), ['23000', '23503'], true)) {
                throw $error;
            }

            throw ValidationException::withMessages(['eliminar' => 'La cuenta tiene registros asociados y no se puede eliminar.']);
        }

        return redirect()->route('admin.users.index')->with('status', 'Usuario eliminado definitivamente.');
    }

    private function bloquearUsuario(Request $request, User $user, bool $cambiaRolPropio = false): User
    {
        $actorId = $request->user()->getKey();
        // Las operaciones concurrentes bloquean las cuentas en el mismo orden.
        $usuarios = User::query()->where(function ($query) use ($actorId, $user, $cambiaRolPropio): void {
            $query->whereKey([$actorId, $user->getKey()]);
            if ($cambiaRolPropio) {
                $query->orWhere(fn ($admins) => $admins->where('rol', 'Admin')->where('activo', true));
            }
        })->orderBy('id_usuario')->lockForUpdate()->get()->keyBy('id_usuario');

        $actor = $usuarios->get($actorId);
        abort_unless($actor?->activo && $actor->rol === 'Admin', 403);

        if ($cambiaRolPropio && $usuarios->count() < 2) {
            throw ValidationException::withMessages(['rol' => 'Debe quedar al menos un administrador activo.']);
        }

        return $usuarios->get($user->getKey()) ?? abort(404);
    }

    /** @param array<string, mixed> $data
     *  @return array<string, string>
     */
    private function duplicateUserMessages(array $data, ?User $exclude = null): array
    {
        $messages = [];
        foreach ([
            'email' => ['column' => 'email', 'message' => 'Este correo electrónico ya está registrado.'],
            'usuario' => ['column' => 'usuario', 'message' => 'Este nombre de usuario ya está registrado.'],
        ] as $field => $details) {
            if (! isset($data[$field]) || ! is_string($data[$field])) {
                continue;
            }

            $query = User::query()->whereRaw('LOWER('.$details['column'].') = ?', [mb_strtolower($data[$field])]);
            if ($exclude) {
                $query->where('id_usuario', '<>', $exclude->getKey());
            }

            if ($query->exists()) {
                $messages[$field] = $details['message'];
            }
        }

        return $messages ?: ['email' => 'El correo o el nombre de usuario ya está registrado.'];
    }
}
