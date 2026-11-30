<?php

namespace Tests\Feature;

use App\Models\BorradorPartida;
use App\Models\CuentaContable;
use App\Models\DetallePartida;
use App\Models\DocumentoFuente;
use App\Models\Partida;
use App\Models\User;
use App\Services\LibroContableService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\Support\RespaldoContable;
use Tests\TestCase;

class PartidaAdministracionTest extends TestCase
{
    use RefreshDatabase, RespaldoContable;

    public function test_draft_can_be_edited_then_posted_once_and_has_no_book_movements_before_posting(): void
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $datos = $this->operacion();
        $id = $datos['clave_operacion'];
        $this->actingAs($usuario)->post(route('partidas.store'), [
            'clave_operacion' => $id, 'fecha' => $datos['fecha'], 'accion' => 'borrador',
        ])->assertRedirect(route('partidas.borradores.show', $id));
        $this->get(route('partidas.borradores.show', $id))->assertOk()->assertSee('Borrador creado');
        $this->get(route('partidas.borradores.edit', $id))->assertOk();
        $this->assertDatabaseCount('tbldetalles_partida', 0);
        $this->assertCount(0, app(LibroContableService::class)->diario());
        $this->post(route('partidas.borradores.post', $id))->assertSessionHasErrors('detalles');

        $this->actingAs(User::factory()->create(['rol' => 'Contador']))
            ->get(route('partidas.borradores.show', $id))->assertForbidden();
        $this->actingAs($usuario)->put(route('partidas.borradores.update', $id), $datos + ['revision' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('partidas.borradores.show', $id));
        $this->get(route('partidas.index'))->assertOk()->assertSee('Aporte');
        $this->put(route('partidas.borradores.update', $id), $datos + ['revision' => 1])
            ->assertSessionHasErrors('revision');

        $this->post(route('partidas.borradores.post', $id))->assertSessionHasNoErrors();
        $partida = Partida::sole();
        $this->post(route('partidas.borradores.post', $id))->assertRedirect(route('partidas.show', $partida));
        $this->get(route('partidas.show', $partida))->assertOk()->assertSee('Borrador contabilizado');
        $this->assertDatabaseCount('tblborradores_partida', 0);
        $this->assertDatabaseCount('tblpartida_documento', 1);
        $this->assertDatabaseCount('tbldocumentos_fuente', 1);
        $this->assertCount(2, app(LibroContableService::class)->diario());
    }

    public function test_open_draft_can_be_deleted_and_closed_draft_cannot_be_changed(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = ['fecha' => today()->subDay()->toDateString(), 'accion' => 'borrador'];
        $id = (string) Str::uuid();
        $this->post(route('partidas.store'), $datos + ['clave_operacion' => $id])->assertSessionHasNoErrors();
        $this->delete(route('partidas.borradores.destroy', $id))->assertRedirect(route('partidas.index'));
        $this->assertDatabaseCount('tblborradores_partida', 0);

        $id = (string) Str::uuid();
        $this->post(route('partidas.store'), $datos + ['clave_operacion' => $id])->assertSessionHasNoErrors();
        $this->cerrar($datos['fecha']);
        $this->get(route('partidas.borradores.edit', $id))->assertForbidden();
        $this->delete(route('partidas.borradores.destroy', $id))->assertSessionHasErrors('fecha');
        $this->post(route('partidas.borradores.post', $id))->assertSessionHasErrors('fecha');
        $this->assertNotNull(BorradorPartida::find($id));
    }

    public function test_reversal_in_open_period_preserves_the_original_and_neutralizes_balances(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $this->post(route('partidas.store'), $datos)->assertSessionHasNoErrors();
        $original = Partida::sole();
        $cuenta = $datos['detalles'][0]['id_cuenta'];
        $libros = app(LibroContableService::class);
        $this->cerrar($datos['fecha']);
        $this->post(route('partidas.reverse', $original), ['fecha' => $datos['fecha'], 'motivo' => 'Corrección'])
            ->assertSessionHasErrors('fecha');
        $reversa = ['fecha' => today()->toDateString(), 'motivo' => 'Corrección de clasificación'];
        $this->post(route('partidas.reverse', $original), $reversa)->assertSessionHasNoErrors();
        $this->post(route('partidas.reverse', $original), $reversa)->assertSessionHasErrors('motivo');
        $this->assertSame('0.30', $libros->mayor($cuenta, null, $datos['fecha'])['saldo']);
        $this->assertSame('0.00', $libros->mayor($cuenta)['saldo']);
        $this->assertSame('0.00', $libros->balanceGeneral()['total_activos']);
        $this->get(route('partidas.show', $original))->assertOk()->assertSee('Reversada')->assertSee($reversa['motivo']);
        $this->get(route('partidas.index', ['q' => '1']))
            ->assertOk()->assertSee('Aporte');
        $this->assertDatabaseCount('tblpartidas', 2);
        $this->assertDatabaseCount('tbldetalles_partida', 4);
    }

    public function test_exact_large_compound_entry_rejects_one_cent_difference_and_round_trips(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $datos['detalles'][0]['debe'] = $datos['detalles'][1]['haber'] = '9999999999999999.99';
        $datos['detalles'] = array_merge(...array_fill(0, 10, $datos['detalles']));
        $datos['detalles'][0]['debe'] = '9999999999999999.98';
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('detalles');
        $datos['detalles'][0]['debe'] = '92233720368547759.00';
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('detalles.0.debe');
        $datos['detalles'][0]['debe'] = '10000000000000000.00';
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('detalles.0.debe');
        $this->assertDatabaseCount('tblpartidas', 0);

        // SQLite stores DECIMAL values as IEEE-754 REAL once they exceed its
        // exact integer range. Keep the persistence round-trip large, but
        // within the range where cents remain representable in the test DB.
        foreach ($datos['detalles'] as $indice => &$detalle) {
            if ($indice % 2 === 0) {
                $detalle['debe'] = '999999999999.99';
            } else {
                $detalle['haber'] = '999999999999.99';
            }
        }
        unset($detalle);
        $this->post(route('partidas.store'), $datos)->assertSessionHasNoErrors();
        $comprobacion = app(LibroContableService::class)->balanceComprobacion();
        $this->assertSame('9999999999999.90', $comprobacion['total_debe']);
        $this->assertSame($comprobacion['total_debe'], $comprobacion['total_haber']);
    }

    public function test_document_bytes_preview_permissions_and_duplicate_operations(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=', true);
        $datos['documentos'][0]['documento_nuevo']['archivo'] = UploadedFile::fake()->createWithContent('imagen.png', $png);
        $this->post(route('partidas.store'), $datos)->assertSessionHasNoErrors();
        $partida = Partida::sole();
        $this->post(route('partidas.store'), $datos)->assertRedirect(route('partidas.show', $partida));
        $documento = DocumentoFuente::sole();
        $this->assertSame(hash('sha256', $png), $documento->archivo_sha256);
        $this->get(route('documentos.index'))->assertOk()
            ->assertSee(route('partidas.show', $partida))->assertSee('#'.$partida->numero_partida);
        $this->assertSame($partida->fecha->toDateString(), $documento->fecha_creacion->toDateString());
        $this->assertNull($documento->descripcion);
        $this->getJson(route('documentos.preview', $documento))->assertOk()->assertJsonPath('mime', 'image/png');
        $this->get(route('documentos.content', $documento))->assertOk()->assertContent($png)
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Type', 'image/png');
        $this->get(route('documentos.download', $documento))->assertOk()->assertContent($png)
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', \Symfony\Component\HttpFoundation\HeaderUtils::makeDisposition(
                'attachment', 'Respaldo contable.png', 'documento.png',
            ));
        $this->assertDatabaseCount('tblpartidas', 1);
        $this->assertDatabaseCount('tbldocumentos_fuente', 1);

        $datos['clave_operacion'] = (string) Str::uuid();
        $datos['documentos'] = [['modo_documento' => 'existente', 'id_documento' => $documento->getKey()]];
        $this->post(route('partidas.store'), $datos)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tblpartidas', 2);
        $this->actingAs(User::factory()->create(['rol' => 'Auditor']))->get(route('documentos.content', $documento))->assertOk();
        $this->post(route('partidas.store'), $datos)->assertForbidden();
        $this->actingAs(User::factory()->create(['rol' => 'Admin']))->get(route('documentos.content', $documento))->assertForbidden();
    }

    public function test_missing_backing_metadata_has_clear_messages(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        unset($datos['documentos'][0]['documento_nuevo']['nombre_documento'], $datos['documentos'][0]['documento_nuevo']['tipo_documento']);

        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors([
            'documentos.0.documento_nuevo.nombre_documento' => 'Escribe el nombre del documento adjunto.',
            'documentos.0.documento_nuevo.tipo_documento' => 'Indica el tipo de documento, por ejemplo, factura o recibo.',
        ]);
    }

    public function test_posting_requires_verified_evidence_and_rejects_unsupported_files(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $sinAdjunto = DocumentoFuente::create(['nombre_documento' => 'Sin archivo', 'tipo_documento' => 'Factura']);
        $this->getJson(route('documentos.preview', $sinAdjunto))->assertJsonPath('mensaje', 'Documento sin adjunto.');
        $this->post(route('partidas.store'), array_replace($datos, [
            'documentos' => [['modo_documento' => 'existente', 'id_documento' => $sinAdjunto->getKey()]],
        ]))->assertSessionHasErrors('documentos');
        $datos['documentos'][0]['documento_nuevo']['archivo'] = UploadedFile::fake()->createWithContent('invalido.pdf', 'Contenido de texto');
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('documentos.0.documento_nuevo.archivo');
        unset($datos['documentos'][0]['documento_nuevo']['archivo']);
        $datos['documentos'][0]['documento_nuevo']['espera_archivo'] = '1';
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('documentos.0.documento_nuevo.archivo');
        $this->assertDatabaseCount('tblpartidas', 0);
        $this->assertDatabaseCount('tbldocumentos_fuente', 1);
    }

    public function test_posting_rejects_incompatible_accounts_and_both_positive_sides(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $cuenta = CuentaContable::findOrFail($datos['detalles'][1]['id_cuenta']);
        $cuenta->update(['tipo_cuenta' => 'Capital']);
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('detalles.1.id_cuenta');
        $cuenta->update(['tipo_cuenta' => 'Patrimonio']);
        $datos['detalles'][1]['debe'] = '0.30';
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('detalles.1');
        $datos['detalles'][1]['debe'] = '-1.00';
        $this->post(route('partidas.store'), $datos)->assertSessionHasErrors('detalles.1.debe');
        $this->assertDatabaseCount('tblpartidas', 0);
    }

    public function test_document_mode_ignores_inactive_fields_and_detects_integrity_mismatch(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $datos['documentos'][0]['id_documento'] = 2147483647;
        $this->post(route('partidas.store'), $datos)->assertSessionHasNoErrors();
        $documento = DocumentoFuente::sole();
        $this->getJson(route('documentos.preview', $documento))->assertOk()->assertJsonPath('mime', 'application/pdf');
        DocumentoFuente::whereKey($documento->getKey())->update(['archivo_sha256' => str_repeat('0', 64)]);
        $this->get(route('documentos.content', $documento))->assertUnprocessable();
        $this->getJson(route('documentos.preview', $documento))->assertJsonPath('url', null);
        $this->get(route('documentos.download', $documento))->assertUnprocessable();
    }

    public function test_second_detail_failure_rolls_back_header_document_and_pivot(): void
    {
        $this->actingAs(User::factory()->create(['rol' => 'Contador']));
        $datos = $this->operacion();
        $idHaber = $datos['detalles'][1]['id_cuenta'];
        DetallePartida::creating(function (DetallePartida $detalle) use ($idHaber): void {
            if ($detalle->id_cuenta === $idHaber) {
                $detalle->id_cuenta = -1;
            }
        });

        try {
            $this->withoutExceptionHandling()->post(route('partidas.store'), $datos);
            self::fail('Se esperaba un fallo de clave foránea');
        } catch (QueryException $e) {
            if (app('db')->connection()->getDriverName() === 'sqlite') {
                self::assertSame('23000', $e->errorInfo[0]);
                self::assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
            } else {
                self::assertSame('23503', $e->errorInfo[0]);
            }
        }
        foreach (['tblpartidas', 'tbldetalles_partida', 'tbldocumentos_fuente', 'tblpartida_documento'] as $tabla) {
            $this->assertDatabaseCount($tabla, 0);
        }
    }

    public function test_historical_records_keep_their_folio_and_closed_backing_cannot_be_changed(): void
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $this->actingAs($usuario);
        $datos = $this->operacion();
        $historia = Partida::create([
            'numero_partida' => 17, 'id_usuario' => $usuario->getKey(), 'fecha' => $datos['fecha'], 'concepto' => 'Histórica',
        ]);
        $detalle = $historia->detalles()->create($datos['detalles'][0]);
        $this->cerrar($datos['fecha']);
        $this->get(route('partidas.show', $historia))->assertOk()->assertSee('Partida histórica pendiente de respaldo');
        $this->post(route('documentos.store'), [
            'nombre_documento' => 'Tardío', 'tipo_documento' => 'Factura', 'archivo' => $this->pdf(), 'id_detalle' => $detalle->getKey(),
        ])->assertSessionHasErrors('id_detalle');
        $this->assertNull($detalle->fresh()->id_documento);
        $this->assertSame(17, $historia->fresh()->numero_partida);
    }

    public function test_list_searches_by_number_or_concept_including_drafts(): void
    {
        $usuario = User::factory()->create(['rol' => 'Contador']);
        $this->actingAs($usuario);
        foreach ([
            [101, '2026-06-02', 'Adquisición de materiales'],
            [102, '2026-06-03', 'Adquisición de herramientas'],
            [103, '2026-06-02', 'Pago de servicios'],
        ] as [$folio, $fecha, $concepto]) {
            Partida::create(['numero_partida' => $folio, 'fecha' => $fecha, 'concepto' => $concepto, 'id_usuario' => $usuario->getKey()]);
        }
        $this->post(route('partidas.store'), [
            'clave_operacion' => (string) Str::uuid(), 'fecha' => '2026-06-03',
            'concepto' => 'Borrador de adquisición', 'accion' => 'borrador',
        ])->assertSessionHasNoErrors();

        $this->get(route('partidas.index', ['q' => 'ADQUISICIÓN']))
            ->assertOk()->assertSee('Adquisición de materiales')->assertSee('Adquisición de herramientas')
            ->assertSee('Borrador de adquisición')->assertDontSee('Pago de servicios');
        $this->get(route('partidas.index', ['q' => '103']))
            ->assertOk()->assertSee('Pago de servicios')->assertDontSee('Adquisición de materiales');
    }

    private function cerrar(string $fecha): void
    {
        $this->post(route('hoja-trabajo.cerrar'), ['fecha_corte' => $fecha, 'confirmar_cierre' => '1'])
            ->assertSessionHasNoErrors();
    }

    private function operacion(): array
    {
        $cuentas = collect(['Activo' => 'Caja', 'Patrimonio' => 'Capital social'])
            ->map(fn ($nombre, $tipo) => CuentaContable::create([
                'codigo_cuenta' => $tipo === 'Activo' ? '1101001' : '3101001',
                'nombre_cuenta' => $nombre, 'tipo_cuenta' => $tipo, 'nivel' => 4, 'estado' => true,
            ]))->values();

        return [
            'clave_operacion' => (string) Str::uuid(), 'fecha' => today()->subDay()->toDateString(),
            'concepto' => 'Aporte', 'documentos' => $this->respaldo(),
            'detalles' => [
                ['id_cuenta' => $cuentas[0]->getKey(), 'debe' => '0.30', 'haber' => '0'],
                ['id_cuenta' => $cuentas[1]->getKey(), 'debe' => '0', 'haber' => '0.30'],
            ],
        ];
    }
}
