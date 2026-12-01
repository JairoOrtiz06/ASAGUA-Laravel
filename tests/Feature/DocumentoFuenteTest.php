<?php

namespace Tests\Feature;

use App\Models\CuentaContable;
use App\Models\DetallePartida;
use App\Models\DocumentoFuente;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Support\RespaldoContable;

class DocumentoFuenteTest extends TestCase
{
    use RefreshDatabase, RespaldoContable;

    public function test_documento_regresa_al_libro_diario_con_sus_filtros(): void
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $this->actingAs($usuario)->post(route('documentos.store'), [
            'nombre_documento' => 'factura.pdf',
            'tipo_documento' => 'PDF',
            'archivo' => $this->pdf('factura.pdf'),
        ])->assertSessionHasNoErrors();

        $documento = DocumentoFuente::query()->firstOrFail();
        $detalle = route('documentos.show', $documento);
        $diario = route('libros.diario', ['fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-01-31']);

        $this->get($detalle, ['referer' => $diario])
            ->assertOk()
            ->assertSee('href="'.e($diario).'"', false);

        $this->get($detalle, ['referer' => 'https://example.com/libros/diario'])
            ->assertOk()
            ->assertDontSee('href="https://example.com/libros/diario"', false)
            ->assertSee('href="'.route('documentos.index').'"', false);
    }

    public function test_contador_can_register_and_download_a_document(): void
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $archivo = $this->pdf('factura.pdf');

        $response = $this->actingAs($usuario)->post(route('documentos.store'), [
            'nombre_documento' => 'factura.pdf',
            'descripcion' => 'Factura de prueba',
            'tipo_documento' => 'PDF',
            'fecha_creacion' => '2026-06-30T10:30',
            'archivo' => $archivo,
        ]);

        $documento = DocumentoFuente::query()->firstOrFail();
        $response->assertRedirect(route('documentos.show', $documento));
        $this->assertDatabaseHas('tbldocumentos_fuente', [
            'id_documento' => $documento->id_documento,
            'nombre_documento' => 'factura.pdf',
            'tipo_documento' => 'PDF',
        ]);

        $this->actingAs($usuario)->get(route('documentos.index'))
            ->assertOk()->assertSee('factura.pdf')->assertSee('Número de partida')
            ->assertDontSee('Factura de prueba')->assertDontSee('Detalles asociados');
        $this->get(route('documentos.show', $documento))->assertOk()
            ->assertSee('30/06/2026')->assertSee('Vista previa')->assertSee('Descargar archivo')
            ->assertDontSee('Factura de prueba')->assertDontSee('Detalles asociados');
        $this->actingAs($usuario)->get(route('documentos.download', $documento))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertContent($archivo->get());
    }

    public function test_document_can_be_associated_with_a_detail(): void
    {
        [$partida, $detalle] = $this->detalleSinDocumento();
        $usuario = User::factory()->create(['rol' => 'Contador']);

        $response = $this->actingAs($usuario)->post(route('documentos.store'), [
            'nombre_documento' => 'recibo.pdf',
            'tipo_documento' => 'PDF',
            'id_detalle' => $detalle->id_detalle,
            'archivo' => $this->pdf('recibo.pdf'),
        ]);

        $documento = DocumentoFuente::query()->firstOrFail();
        $response->assertRedirect(route('documentos.show', $documento));
        $this->assertDatabaseHas('tbldetalles_partida', [
            'id_detalle' => $detalle->id_detalle,
            'id_partida' => $partida->id_partida,
            'id_documento' => $documento->id_documento,
        ]);
        $this->assertCount(1, $documento->fresh()->detalles);
        $this->get(route('documentos.index'))->assertOk()
            ->assertSee(route('partidas.show', $partida))->assertSee('#'.$partida->numero_partida);
        $this->get(route('documentos.show', $documento))->assertOk()
            ->assertSee('Partida asociada')->assertSee(route('partidas.show', $partida))
            ->assertDontSee('Detalles asociados');
    }

    public function test_auditor_can_consult_and_download_but_cannot_register(): void
    {
        $documento = DocumentoFuente::create([
            'nombre_documento' => 'informe.pdf', 'descripcion' => 'Informe',
            'tipo_documento' => 'PDF', 'archivo' => '%PDF-informe',
        ]);
        $auditor = User::factory()->create(['rol' => 'Auditor']);

        $this->actingAs($auditor)->get(route('documentos.index'))->assertOk();
        $this->actingAs($auditor)->get(route('documentos.download', $documento))
            ->assertOk()->assertSee('%PDF-informe');
        $this->actingAs($auditor)->get(route('documentos.create'))->assertForbidden();
    }

    public function test_second_document_cannot_overwrite_an_existing_detail_association(): void
    {
        [, $detalle] = $this->detalleSinDocumento();
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $existente = DocumentoFuente::create([
            'nombre_documento' => 'original.pdf', 'tipo_documento' => 'PDF',
            'archivo' => '%PDF-original',
        ]);
        $detalle->update(['id_documento' => $existente->id_documento]);

        $this->actingAs($usuario)->post(route('documentos.store'), [
            'nombre_documento' => 'nuevo.pdf', 'tipo_documento' => 'PDF',
            'id_detalle' => $detalle->id_detalle,
            'archivo' => $this->pdf('nuevo.pdf'),
        ])->assertSessionHasErrors('id_detalle');

        $this->assertDatabaseCount('tbldocumentos_fuente', 1);
        $this->assertDatabaseHas('tbldetalles_partida', [
            'id_detalle' => $detalle->id_detalle,
            'id_documento' => $existente->id_documento,
        ]);
    }

    public function test_invalid_association_does_not_leave_a_document_record(): void
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);

        $this->actingAs($usuario)->post(route('documentos.store'), [
            'nombre_documento' => 'huerfano.pdf', 'tipo_documento' => 'PDF',
            'id_detalle' => 999999,
            'archivo' => $this->pdf('huerfano.pdf'),
        ])->assertSessionHasErrors('id_detalle');

        $this->assertDatabaseCount('tbldocumentos_fuente', 0);
    }

    /** @return array{0: Partida, 1: DetallePartida} */
    private function detalleSinDocumento(): array
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $cuenta = CuentaContable::create([
            'codigo_cuenta' => '1101', 'nombre_cuenta' => 'Caja',
            'tipo_cuenta' => 'Activo', 'nivel' => 3, 'estado' => true,
        ]);
        $partida = Partida::create([
            'id_usuario' => $usuario->id_usuario, 'numero_partida' => 1,
            'fecha' => '2026-06-30', 'concepto' => 'Partida documental',
        ]);
        $detalle = $partida->detalles()->create([
            'id_cuenta' => $cuenta->id_cuenta,
            'id_usuario' => $usuario->id_usuario,
            'descripcion' => 'Detalle documental',
            'debe' => '10.00', 'haber' => '0.00',
        ]);

        return [$partida, $detalle];
    }
}
