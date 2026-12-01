<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $roleExists = $connection->table('pg_catalog.pg_roles')
            ->where('rolname', 'asagua_app')
            ->useWritePdo()
            ->exists();

        if (! $roleExists) {
            if ($connection->getConfig('require_asagua_app_role') || $connection->getConfig('username') === 'asagua_app') {
                throw new RuntimeException(
                    'El rol PostgreSQL asagua_app es obligatorio en este entorno. Aprovísionalo en la instancia de destino antes de ejecutar la migración.'
                );
            }

            return;
        }

        $connection->statement(
            'GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.tblborradores_partida, public.tblpartida_documento TO asagua_app'
        );
    }

    public function down(): void
    {
        // La ACL no distingue los permisos previos de los concedidos por esta migración.
        // Los cambios de acceso se revierten mediante el procedimiento de administración de roles.
    }
};
