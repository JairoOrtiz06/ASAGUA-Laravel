<?php

namespace Tests\Feature;

use App\Models\EventoBitacora;
use App\Models\User;
use App\Notifications\EventoImportanteSistema;
use App\Services\BitacoraSistemaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BitacoraSistemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_important_event_is_saved_and_notified_to_active_admin_only(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['rol' => 'Admin', 'activo' => true]);
        $inactiveAdmin = User::factory()->create(['rol' => 'Admin', 'activo' => false]);
        $contador = User::factory()->create(['rol' => 'Contador']);

        app(BitacoraSistemaService::class)->registrar($contador, 'cierre_contable', 'Cierre de período',
            'Cierre al 2026-11-29.', 'cierre_contable', '2026-11-29', ['hasta' => '2026-11-29']);

        $evento = EventoBitacora::query()->sole();
        $this->assertSame($contador->id_usuario, $evento->actor_id);
        $this->assertSame('enviado', $evento->correo_estado);
        Notification::assertSentTo($admin, EventoImportanteSistema::class, function (EventoImportanteSistema $notificacion, array $canales) use ($admin, $contador): bool {
            $correo = $notificacion->toMail($admin);
            $html = (string) $correo->render();

            return in_array('mail', $canales, true)
                && $correo->view === ['html' => 'emails.evento-importante', 'text' => 'emails.evento-importante-text']
                && $correo->viewData['name'] === $admin->nombre
                && $correo->viewData['title'] === 'Cierre de período'
                && $correo->viewData['actorUsername'] === $contador->usuario
                && str_contains($html, 'background-color:#0b3d68')
                && str_contains($html, 'Actividad importante');
        });
        Notification::assertNotSentTo($inactiveAdmin, EventoImportanteSistema::class);
        Notification::assertNotSentTo($contador, EventoImportanteSistema::class);
    }

    public function test_only_admin_can_view_the_system_log(): void
    {
        $admin = User::factory()->create(['rol' => 'Admin']);
        $contador = User::factory()->create(['rol' => 'Contador']);

        $this->actingAs($admin)->get(route('admin.bitacora.index'))->assertOk()->assertSee('Bitácora del sistema');
        $this->actingAs($contador)->get(route('admin.bitacora.index'))->assertForbidden();
    }

    public function test_same_financial_statement_view_is_debounced_for_three_minutes(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['rol' => 'Admin']);
        $contador = User::factory()->create(['rol' => 'Contador']);
        $service = app(BitacoraSistemaService::class);
        $service->registrar($contador, 'estado_financiero_generado', 'Balance general consultado', 'Generado.', 'balance_general', null, ['desde' => '2026-01-01']);
        $service->registrar($contador, 'estado_financiero_generado', 'Balance general consultado', 'Generado.', 'balance_general', null, ['desde' => '2026-01-01']);

        $this->assertDatabaseCount('bitacora_sistema', 1);
        Notification::assertSentToTimes($admin, EventoImportanteSistema::class, 1);
    }
}
