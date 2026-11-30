<?php

namespace Tests\Feature;

use App\Models\ObservacionReporte;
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
