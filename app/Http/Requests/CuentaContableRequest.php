<?php

namespace App\Http\Requests;

use App\Models\CuentaContable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CuentaContableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'Admin';
    }

    public function rules(): array
    {
        return [
            'codigo_cuenta' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN._-]+$/u'],
            'nombre_cuenta' => ['required', 'string', 'max:255'],
            'tipo_cuenta' => ['required', 'string', 'max:30'],
            'nivel' => ['required', 'integer'],
            'id_cuenta_padre' => [
                'nullable', 'integer',
                Rule::exists('tblcuentascontables', 'id_cuenta'),
            ],
            'estado' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo_cuenta'))) {
            $this->merge(['codigo_cuenta' => mb_strtolower(trim($this->input('codigo_cuenta')))]);
        }
        if ($this->input('id_cuenta_padre') === '') {
            $this->merge(['id_cuenta_padre' => null]);
        }
    }

    public function after(): array
    {
        return [function ($validator): void {
            $account = $this->route('cuenta');
            $codigo = $this->input('codigo_cuenta');
            if (is_string($codigo) && ! $validator->errors()->has('codigo_cuenta')) {
                $duplicado = CuentaContable::query()->whereRaw('LOWER(codigo_cuenta) = ?', [mb_strtolower($codigo)])
                    ->when($account, fn ($query) => $query->where('id_cuenta', '<>', $account->getKey()))->exists();
                if ($duplicado) {
                    $validator->errors()->add('codigo_cuenta', 'El código de cuenta ya está registrado.');
                }
            }

            $parentId = $this->input('id_cuenta_padre');

            if (! $account || ! $parentId) {
                return;
            }

            if ((int) $parentId === (int) $account->getKey()) {
                $validator->errors()->add('id_cuenta_padre', 'Una cuenta no puede ser su propio padre.');
                return;
            }

            $visited = [];
            $parent = CuentaContable::find($parentId);
            while ($parent) {
                if (in_array($parent->getKey(), $visited, true)) {
                    break;
                }
                $visited[] = $parent->getKey();

                if ((int) $parent->getKey() === (int) $account->getKey()) {
                    $validator->errors()->add('id_cuenta_padre', 'La jerarquía resultaría circular.');
                    break;
                }

                $parent = $parent->padre;
            }
        }];
    }
}
