<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.tblborradores_partida, public.tblpartida_documento TO asagua_app'
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'REVOKE SELECT, INSERT, UPDATE, DELETE ON TABLE public.tblborradores_partida, public.tblpartida_documento FROM asagua_app'
        );
    }
};
