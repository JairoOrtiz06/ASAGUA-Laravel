<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicate = DB::table('tblpartidas')->select('numero_partida')
            ->groupBy('numero_partida')->havingRaw('COUNT(*) > 1')->orderBy('numero_partida')->first();

        if ($duplicate) {
            throw new RuntimeException("El folio {$duplicate->numero_partida} está repetido. Revise los folios históricos antes de aplicar esta migración.");
        }

        Schema::table('tblpartidas', function (Blueprint $table): void {
            $table->unique('numero_partida', 'tblpartidas_numero_unique');
            $table->uuid('clave_operacion')->nullable()->unique();
            $table->timestampTz('registrado_en')->nullable();
            $table->unsignedInteger('reversa_de')->nullable()->unique();
            $table->foreign('reversa_de')->references('id_partida')->on('tblpartidas')->restrictOnDelete();
            $table->text('motivo_reversion')->nullable();
            $table->json('historial_borrador')->nullable();
            $table->json('eventos_documentales')->nullable();
        });

        Schema::table('tbldocumentos_fuente', function (Blueprint $table): void {
            $table->string('mime_verificado', 100)->nullable();
            $table->unsignedInteger('archivo_bytes')->nullable();
            $table->char('archivo_sha256', 64)->nullable();
        });

        Schema::create('tblpartida_documento', function (Blueprint $table): void {
            $table->unsignedInteger('id_partida');
            $table->unsignedInteger('id_documento');
            $table->primary(['id_partida', 'id_documento']);
            $table->foreign('id_partida')->references('id_partida')->on('tblpartidas')->restrictOnDelete();
            $table->foreign('id_documento')->references('id_documento')->on('tbldocumentos_fuente')->restrictOnDelete();
        });

        Schema::create('tblborradores_partida', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedInteger('id_usuario');
            $table->foreign('id_usuario')->references('id_usuario')->on('tblusuarios')->restrictOnDelete();
            $table->date('fecha');
            $table->text('concepto')->nullable();
            $table->json('datos');
            $table->boolean('respaldo_registrado')->default(false);
            $table->json('historial');
            $table->timestampsTz();
            $table->index(['id_usuario', 'updated_at'], 'tblborradores_responsable_fecha_idx');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('La reversión del esquema requiere conservar primero borradores, vínculos e historial contable.');
    }
};
