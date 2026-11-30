<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'Admin';
    }

    public function rules(): array
    {
        $user = $this->route('user');
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'usuario' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\pL\pN._-]+$/u'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
            'rol' => ['required', Rule::in(['Admin', 'Contador', 'Auditor'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'usuario' => is_string($this->input('usuario')) ? mb_strtolower(trim($this->input('usuario'))) : $this->input('usuario'),
            'nombre' => is_string($this->input('nombre')) ? trim($this->input('nombre')) : $this->input('nombre'),
            'apellido' => is_string($this->input('apellido')) ? trim($this->input('apellido')) : $this->input('apellido'),
        ]);
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $id = $this->route('user')?->getKey();
            foreach (['email' => 'email', 'usuario' => 'usuario'] as $campo => $columna) {
                if (! $validator->errors()->has($campo) && is_string($this->input($campo))) {
                    $consulta = \App\Models\User::query()->whereRaw('LOWER('.$columna.') = ?', [mb_strtolower($this->input($campo))]);
                    if ($id !== null) {
                        $consulta->where('id_usuario', '<>', $id);
                    }
                    if ($consulta->exists()) {
                        $validator->errors()->add($campo, 'Este valor ya está registrado.');
                    }
                }
            }

            $password = $this->input('password');
            if (is_string($password) && strlen($password) > 72) {
                $validator->errors()->add('password', 'La contraseña no puede superar 72 bytes.');
            }
        }];
    }
}
