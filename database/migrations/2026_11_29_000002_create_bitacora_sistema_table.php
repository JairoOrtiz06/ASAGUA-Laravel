<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacora_sistema', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('actor_nombre', 201);
            $table->string('actor_usuario', 100);
            $table->string('accion', 80);
            $table->string('titulo', 180);
            $table->text('descripcion');
            $table->string('entidad', 80)->nullable();
            $table->string('entidad_id', 100)->nullable();
            $table->json('contexto')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('correo_estado', 20)->default('pendiente');
            $table->timestampTz('created_at')->useCurrent();
            $table->foreign('actor_id')->references('id_usuario')->on('tblusuarios')->nullOnDelete();
            $table->index(['accion', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_sistema');
    }
};
