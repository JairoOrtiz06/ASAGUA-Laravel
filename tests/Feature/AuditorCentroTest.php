<?php

namespace Tests\Feature;

use App\Models\ObservacionReporte;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditorCentroTest extends TestCase
{
    use RefreshDatabase;

    public function test_auditor_puede_acceder_al_centro_de_auditoria(): void
    {
        $auditor = User::factory()->create([
            'rol' => 'Auditor',
            'activo' => true,
            'password' => Hash::make('Auditor123*'),
        ]);

        $this->actingAs($auditor)
            ->get(route('auditoria.index'))
            ->assertOk()
            ->assertSee('Centro de Auditoría y Verificación');
    }

    public function test_auditor_filtra_observaciones_y_consulta_su_respuesta(): void
    {
        $auditor = User::factory()->create(['rol' => 'Auditor']);
        $contador = User::factory()->create(['rol' => 'Contador']);
        $reporte = DB::table('reportes')->insertGetId([
            'id_usuario' => $contador->getKey(), 'hora' => now(), 'nombre' => 'Balance revisado',
        ]);

        $datos = [
            'id_reporte' => $reporte, 'id_auditor' => $auditor->getKey(), 'id_contador' => $contador->getKey(),
            'prioridad' => ObservacionReporte::PRIORIDAD_ALTA, 'estado' => ObservacionReporte::ESTADO_RESUELTA,
            'fecha_observacion' => '2026-11-30 16:30:00', 'fecha_respuesta' => '2026-12-01 08:00:00',
            'comentario' => 'Hallazgo dentro del período', 'respuesta_contador' => 'Respaldo conciliado',
        ];
        ObservacionReporte::create($datos);
        ObservacionReporte::create([
            'fecha_observacion' => '2026-12-01 08:00:00', 'comentario' => 'Hallazgo fuera del período',
        ] + $datos);

        $this->actingAs($auditor)->get(route('auditoria.index', [
            'estado' => 'RESUELTA', 'prioridad' => 'ALTA', 'contador' => $contador->getKey(),
            'desde' => '2026-11-01', 'hasta' => '2026-11-30',
        ]))->assertOk()
            ->assertSee('Hallazgo dentro del período')
            ->assertSee('Respaldo conciliado')
            ->assertDontSee('Hallazgo fuera del período');
    }

    public function test_auditor_puede_paginar_partidas_sin_respaldo(): void
    {
        $auditor = User::factory()->create(['rol' => 'Auditor']);
        $contador = User::factory()->create(['rol' => 'Contador']);
        foreach (range(1, 16) as $numero) {
            Partida::create([
                'id_usuario' => $contador->getKey(), 'fecha' => '2026-11-30',
                'numero_partida' => $numero, 'concepto' => 'Partida sin respaldo '.$numero,
            ]);
        }

        $this->actingAs($auditor)->get(route('auditoria.index', ['pagina_respaldo' => 2]))
            ->assertOk()
            ->assertSee('Página 2 de 2')
            ->assertSee('Partida sin respaldo 1')
            ->assertDontSee('Partida sin respaldo 16');
    }

    public function test_contador_no_puede_acceder_al_centro_de_auditoria(): void
    {
        $contador = User::factory()->create([
            'rol' => 'Contador',
            'activo' => true,
            'password' => Hash::make('secreto123'),
        ]);

        $this->actingAs($contador)
            ->get(route('auditoria.index'))
            ->assertForbidden();
    }

    public function test_auditor_puede_registrar_observacion_sobre_reporte(): void
    {
        $auditor = User::factory()->create([
            'rol' => 'Auditor',
            'activo' => true,
        ]);

        $contador = User::factory()->create([
            'rol' => 'Contador',
            'activo' => true,
        ]);

        $reporteId = DB::table('reportes')->insertGetId([
            'id_usuario' => $contador->getKey(),
            'hora' => now(),
            'nombre' => 'Balance General Mensual',
            'tiene_observaciones' => false,
        ]);

        $this->actingAs($auditor)
            ->post(route('auditoria.observaciones.store'), [
                'id_reporte' => $reporteId,
                'id_contador' => $contador->getKey(),
                'prioridad' => ObservacionReporte::PRIORIDAD_ALTA,
                'comentario' => 'Se detectó diferencia documental en el soporte del cierre mensual.',
            ])
            ->assertRedirect(route('auditoria.index'));

        $this->assertDatabaseHas('observaciones_reportes', [
            'id_reporte' => $reporteId,
            'id_auditor' => $auditor->getKey(),
            'id_contador' => $contador->getKey(),
            'prioridad' => ObservacionReporte::PRIORIDAD_ALTA,
            'estado' => ObservacionReporte::ESTADO_PENDIENTE,
        ]);
    }
}
