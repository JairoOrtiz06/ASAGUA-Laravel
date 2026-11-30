<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const INDICES = [
        'tblusuarios_email_lower_unique' => 'tblusuarios (LOWER(email))',
        'tblusuarios_usuario_lower_unique' => 'tblusuarios (LOWER(usuario))',
        'tblcuentas_codigo_lower_unique' => 'tblcuentascontables (LOWER(codigo_cuenta))',
    ];

    public function up(): void
    {
        foreach ([
            ['tblusuarios', 'email'],
            ['tblusuarios', 'usuario'],
            ['tblcuentascontables', 'codigo_cuenta'],
        ] as [$tabla, $columna]) {
            $duplicados = DB::table($tabla)->selectRaw('LOWER('.$columna.') AS valor')
                ->groupByRaw('LOWER('.$columna.')')->havingRaw('COUNT(*) > 1')->limit(1)->exists();
            if ($duplicados) {
                throw new RuntimeException("Hay valores duplicados ignorando mayúsculas en {$tabla}.{$columna}; corrígelos antes de aplicar esta migración.");
            }
        }

        foreach (self::INDICES as $nombre => $expresion) {
            DB::statement("CREATE UNIQUE INDEX {$nombre} ON {$expresion}");
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::INDICES) as $nombre) {
            DB::statement("DROP INDEX IF EXISTS {$nombre}");
        }
    }
};
