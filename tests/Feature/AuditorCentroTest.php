<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
