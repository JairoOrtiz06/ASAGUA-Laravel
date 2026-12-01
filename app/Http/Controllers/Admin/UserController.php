<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserFormRequest;
use App\Models\User;
use App\Notifications\BienvenidaNuevoUsuario;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            $user = User::create($data);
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

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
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
            $user->update($data);
        } catch (QueryException $error) {
            if (! in_array($error->getCode(), ['23000', '23505'], true)) {
                throw $error;
            }
            throw ValidationException::withMessages($this->duplicateUserMessages($data, $user));
        }

        return redirect()->route('admin.users.index')->with('status', 'Usuario actualizado correctamente.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $user->update(['activo' => ! $user->activo]);

        return back()->with('status', $user->activo
            ? 'Usuario activado correctamente.'
            : 'Usuario desactivado correctamente.');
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
