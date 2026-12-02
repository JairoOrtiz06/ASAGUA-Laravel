<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UsuariosDefensaSeeder extends Seeder
{
    public function run(): void
    {
        $password = getenv('ASAGUA_DEFENSA_PASSWORD');

        if ($password === false || mb_strlen(trim($password)) < 8 || strlen($password) > 72) {
            throw new RuntimeException('Define ASAGUA_DEFENSA_PASSWORD con al menos 8 caracteres sin contar espacios en los extremos y un máximo de 72 bytes.');
        }

        $roles = [
            'defensa_admin' => 'Admin',
            'defensa_contador' => 'Contador',
            'defensa_auditor' => 'Auditor',
        ];

        $user = new User;
        $user->getConnection()->transaction(function () use ($user, $roles, $password): void {
            foreach ($roles as $usuario => $rol) {
                $email = $usuario.'@example.com';
                $existe = $user->newQuery()
                    ->whereRaw('LOWER(usuario) = ?', [$usuario])
                    ->orWhereRaw('LOWER(email) = ?', [$email])
                    ->exists();

                if ($existe) {
                    $this->command?->warn("Se omitió {$usuario} porque el usuario o correo ya existe.");

                    continue;
                }

                // Los índices únicos también protegen contra inserciones concurrentes.
                $insertados = $user->newQuery()->insertOrIgnore([
                    'nombre' => $rol,
                    'apellido' => 'Demostración',
                    'email' => $email,
                    'usuario' => $usuario,
                    'password' => Hash::make($password),
                    'rol' => $rol,
                    'activo' => true,
                    'sin_acceso_verificado' => true,
                ]);

                if ($insertados === 0) {
                    $this->command?->warn("Se omitió {$usuario} por un conflicto con un registro existente.");
                }
            }
        });
    }
}
