<?php

namespace Tests\Feature\IngenieriaEconomica;

use App\Models\CuentaContable;
use App\Models\DetallePartida;
use App\Models\DocumentoFuente;
use App\Models\IngenieriaEconomica\EvidenciaDocumental;
use App\Models\IngenieriaEconomica\InformeEconomico;
use App\Models\IngenieriaEconomica\PdfInformePendiente;
use App\Models\IngenieriaEconomica\Proyecto;
use App\Models\Partida;
use App\Models\User;
use App\Services\IngenieriaEconomica\EvaluacionService;
use App\Services\IngenieriaEconomica\ArchivoDocumentalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use stdClass;
use Tests\TestCase;

class ExpedienteDocumentalTest extends TestCase
{
    use RefreshDatabase;

    private const R = 'ingenieria-economica.proyectos.';

    public function test_archivos_privados_tipo_tamano_y_acceso_por_proyecto(): void
    {
        Storage::fake('ingenieria_privada');
        [$p, $u] = $this->proyecto();
        [$ajeno, $otro] = $this->proyecto();
        $this->get(route(self::R.'evidencias.index',$p))->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create(['rol'=>'Auditor']))->get(route(self::R.'evidencias.index',$p))->assertForbidden();
        $this->actingAs($u)->get(route(self::R.'evidencias.create',$p))->assertOk();
        $this->post(route(self::R.'evidencias.store',$p),$this->datos() + [
            'archivo'=>UploadedFile::fake()->createWithContent('cotizacion.pdf','archivo de texto'),
        ])->assertSessionHasErrors('archivo');
        config(['ingenieria_documental.max_kib'=>1]);
        $this->post(route(self::R.'evidencias.store',$p),$this->datos() + [
            'archivo'=>UploadedFile::fake()->createWithContent('limite.pdf', "%PDF-1.4\n".str_repeat('a',2200)),
        ])->assertSessionHasErrors('archivo');
        config(['ingenieria_documental.max_kib'=>10240]);
        $e = $this->evidencia($p);
        $this->assertSame('existente',$e->estado);
        $this->assertSame($u->id_usuario,$e->id_usuario);
        Storage::disk('ingenieria_privada')->assertExists('evidencias/'.$e->archivo);
        $this->get(route(self::R.'evidencias.show',[$p,$e]))->assertOk()->assertDontSee($e->archivo);
        $descarga = route(self::R.'evidencias.download',[$p,$e]);
        $this->get($descarga)->assertDownload('evidencia-'.$e->id.'.pdf')->assertHeader('X-Content-Type-Options','nosniff');
        $this->actingAs($otro)->get($descarga)->assertForbidden();
        $this->get(route(self::R.'evidencias.download',[$ajeno,$e]))->assertNotFound();
        $this->actingAs($u);
        Storage::disk('ingenieria_privada')->put('evidencias/'.$e->archivo,'manipulado');
        $this->get($descarga)->assertConflict();
    }

    public function test_referencias_contables_e_historial_no_modifican_asientos(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u] = $this->proyecto();
        [$ajeno] = $this->proyecto();
        $cuenta = CuentaContable::create(['codigo_cuenta'=>'1101','nombre_cuenta'=>'Equipo','tipo_cuenta'=>'Activo','nivel'=>4,'estado'=>true]);
        $partida = Partida::create(['id_usuario'=>$u->id_usuario,'numero_partida'=>1,'fecha'=>'2026-01-01','concepto'=>'Movimiento original']);
        $documento = DocumentoFuente::create(['nombre_documento'=>'Comprobante original','tipo_documento'=>'factura']);
        $detalle = DetallePartida::create(['id_partida'=>$partida->id_partida,'id_cuenta'=>$cuenta->id_cuenta,
            'id_documento'=>$documento->id_documento,'debe'=>'1000','haber'=>'0']);
        $contables = [$cuenta,$partida,$documento,$detalle];
        $antes = array_map(fn ($m)=>$m->fresh()->getAttributes(),$contables);
        $this->actingAs($u);
        $e = $this->evidencia($p);
        $url = route(self::R.'evidencias.vincular',[$p,$e]);
        $this->get(route(self::R.'evidencias.show',[$p,$e,'tipo'=>'detalle','q'=>'Equipo']))->assertOk()
            ->assertSee('Detalle de partida 1')->assertSee('Comprobante original')->assertSee('1000.00');
        $this->post($url,['tipo_vinculo'=>'proyecto','destino_id'=>$ajeno->id,'nota'=>'Cruce inválido'])->assertSessionHasErrors('destino_id');
        $this->post(route(self::R.'evidencias.estado',[$p,$e]),['estado'=>'validado','nota'=>'Cargado'])->assertSessionHasErrors('estado');
        foreach (['cuenta'=>$cuenta,'partida'=>$partida,'detalle'=>$detalle,'documento'=>$documento] as $tipo=>$m) {
            $this->post($url,['tipo_vinculo'=>$tipo,'destino_id'=>$m->getKey(),'conciliacion'=>'conciliado','nota'=>'Referencia verificada'])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->aprobar($p,$e);
        $this->get(route(self::R.'referencias',$p))->assertOk()->assertSee('Comprobante original')->assertSee('1101')
            ->assertSee('Movimiento original')->assertSee('Debe')->assertSee('1000.00')->assertSee('Conciliado documentalmente');
        $this->assertSame('estimado',$e->fresh()->calidad);
        $this->assertSame(7,$e->historial()->count());
        $this->post($url,['tipo_vinculo'=>'cuenta','destino_id'=>$cuenta->id_cuenta,'conciliacion'=>'na','nota'=>'No se concilia el catálogo'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route(self::R.'referencias',$p))->assertOk()->assertSee('No aplicable');
        $this->assertSame($antes,array_map(fn ($m)=>$m->fresh()->getAttributes(),$contables));
        $this->assertDatabaseCount('ie_conceptos',2);
        $this->assertDatabaseCount('ie_flujos',0);
    }

    public function test_preliminar_pdf_multipagina_y_version_historica_inmutable(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u,$esc,$alt,$c] = $this->proyecto();
        [, $otro] = $this->proyecto();
        $evaluacion = $this->evaluacion($p,$u,$esc,$alt);
        $this->actingAs($u)->get(route(self::R.'validacion',[$p,'evaluacion_id'=>$evaluacion->id]))
            ->assertOk()->assertSee('Validación documental de TMAR')->assertSee('Viabilidad')->assertSee('estimado')->assertSee('No aplicable');
        $this->get(route(self::R.'informes.index',[$p,'evaluacion_id'=>$evaluacion->id]))->assertOk()->assertSee('Resultados económicos');
        $d = ['evaluacion_id'=>$evaluacion->id,'estado'=>'validado'];
        $preview = $this->post(route(self::R.'informes.preview',$p),$d)->assertOk()->assertSee('emisión como validado está bloqueada');
        $this->post(route(self::R.'informes.store',$p),$d + ['firma'=>$preview->viewData('firma')])->assertSessionHasErrors('informe');
        $this->assertDatabaseCount('ie_informes',0);

        $d = ['evaluacion_id'=>$evaluacion->id,'estado'=>'preliminar','estudiantes'=>'Equipo autorizado',
            'comentarios'=>str_repeat("Comentario documentado para una memoria extensa.\n",145)];
        $preview = $this->post(route(self::R.'informes.preview',$p),$d)->assertOk()
            ->assertSee('No aplicable con los datos actuales')->assertSee('TIR no calculable')->assertSee('24/11/2026')->assertSee('2034.00');
        $this->assertDatabaseCount('ie_informes',0);
        $this->post(route(self::R.'informes.store',$p),$d + ['firma'=>$preview->viewData('firma')])->assertRedirect()->assertSessionHasNoErrors();
        $version = InformeEconomico::query()->sole();
        $this->get(route(self::R.'show', $p))->assertOk()
            ->assertSee(route(self::R.'informes.index', $p).'#historial-informes');
        $this->get(route(self::R.'informes.index', $p))->assertOk()
            ->assertSeeInOrder(['id="historial-informes"', route(self::R.'informes.show', [$p, $version])], false);
        $pdf = Storage::disk('ingenieria_privada')->get('informes/'.$version->folio.'.pdf');
        $this->assertStringStartsWith('%PDF-',$pdf);
        $this->assertGreaterThan(3,preg_match_all('/\/Type\s*\/Page\b/',$pdf));
        $this->assertSame($version->sha256,hash('sha256',$pdf));
        $url = route(self::R.'informes.download',[$p,$version]);
        $this->assertSame($pdf,$this->get($url)->assertDownload()->streamedContent());
        $this->assertSame(1, $version->instantanea['numero_version']);
        $this->post(route(self::R.'informes.store', $p), $d + ['firma' => $preview->viewData('firma')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $nuevaVersion = InformeEconomico::query()->latest('id')->firstOrFail();
        $this->assertSame(2, $nuevaVersion->instantanea['numero_version']);
        $this->assertSame($version->evaluacion_id, $nuevaVersion->evaluacion_id);
        $this->assertNotSame($version->folio, $nuevaVersion->folio);
        $this->assertSame($pdf, $this->get($url)->assertDownload()->streamedContent());

        $instantanea = $version->instantanea;
        $instantaneaEvaluacion = $evaluacion->fresh()->instantanea;
        $p->update(['horizonte_anios' => 101]);
        $datosProyecto = $p->only(['nombre', 'descripcion', 'tipo_decision', 'estado', 'horizonte_anios']);
        $datosProyecto['fecha_base'] = $p->fecha_base->format('Y-m-d');
        $this->patch(route(self::R.'update', $p), $datosProyecto)->assertSessionHasErrors('horizonte_anios');
        $this->assertSame(101, $p->fresh()->horizonte_anios);
        $this->get(route(self::R.'evaluaciones.show', [$p, $evaluacion]))->assertOk()
            ->assertSee('5 años · 2026-11-24 a 2031-11-24');
        $this->get(route(self::R.'informes.show', [$p, $version]))->assertOk()->assertSee('2034.00');
        $datosProyecto['horizonte_anios'] = 100;
        $this->patch(route(self::R.'update', $p), $datosProyecto)
            ->assertRedirectToRoute(self::R.'show', $p)->assertSessionHasNoErrors();
        $this->assertSame(100, $p->fresh()->horizonte_anios);
        $this->assertSame(5, $esc->fresh()->horizonte_anios);
        $this->assertSame($instantaneaEvaluacion, $evaluacion->fresh()->instantanea);

        $c->update(['monto'=>'40']);
        $esc->update(['nombre'=>'Escenario renombrado']);
        $alt->update(['nombre'=>'Alternativa renombrada']);
        $this->get(route(self::R.'informes.index',[$p,'evaluacion_id'=>$evaluacion->id]))
            ->assertOk()->assertSee('Escenario anual')->assertSee('ACAE académico')
            ->assertDontSee('Escenario renombrado')->assertDontSee('Alternativa renombrada');
        $this->get(route(self::R.'informes.show',[$p,$version]))->assertOk()
            ->assertSee('2034.00')->assertSee('Comparación preliminar')->assertSee('ACAE académico');
        $this->assertSame($instantanea,$version->fresh()->instantanea);
        $this->assertSame($pdf,$this->get($url)->assertOk()->streamedContent());
        $this->actingAs($otro)->get($url)->assertForbidden();
    }

    public function test_el_rollback_exterior_no_deja_un_pdf_huerfano(): void
    {
        $disco = Storage::fake('ingenieria_privada');
        [$proyecto, $datos] = $this->emisionPreliminar();
        try {
            DB::transaction(function () use ($proyecto, $datos, $disco): void {
                $this->post(route(self::R.'informes.store', $proyecto), $datos)
                    ->assertRedirect()->assertSessionHasErrors('informe')->assertSessionMissing('status');
                $this->assertDatabaseCount('ie_informes', 1);
                $this->assertDatabaseCount('ie_pdf_informes_pendientes', 1);
                $this->assertSame([], $disco->allFiles('informes'));
                throw new RuntimeException('Rollback exterior de prueba.');
            });
        } catch (RuntimeException $error) {
            $this->assertSame('Rollback exterior de prueba.', $error->getMessage());
        }
        $this->assertDatabaseCount('ie_informes', 0);
        $this->assertDatabaseCount('ie_pdf_informes_pendientes', 0);
        $this->assertSame([], $disco->allFiles('informes'));
    }

    #[DataProvider('fallosAntesDeConfirmar')]
    public function test_un_fallo_antes_de_confirmar_revierte_el_informe_y_su_pdf(string $fase): void
    {
        $disco = Storage::fake('ingenieria_privada');
        [$proyecto, $datos] = $this->emisionPreliminar();
        if ($fase === 'generacion') {
            Pdf::shouldReceive('setOption')->once()->andThrow(new RuntimeException('Fallo de Dompdf.'));
        } elseif ($fase === 'insercion') {
            Event::listen('eloquent.creating: '.InformeEconomico::class, static function (InformeEconomico $informe): void {
                $informe->evaluacion_id = 0;
            });
        } else {
            Event::listen('eloquent.created: '.PdfInformePendiente::class, static function (): void {
                throw new RuntimeException('Fallo antes de confirmar ambos registros.');
            });
        }

        $this->post(route(self::R.'informes.store', $proyecto), $datos)->assertServerError()->assertSessionMissing('status');
        $this->assertDatabaseCount('ie_informes', 0);
        $this->assertDatabaseCount('ie_pdf_informes_pendientes', 0);
        $this->assertSame([], $disco->allFiles('informes'));
    }

    public static function fallosAntesDeConfirmar(): array
    {
        return [
            'generación' => ['generacion'],
            'inserción' => ['insercion'],
            'después de insertar' => ['antes del commit'],
        ];
    }

    public function test_un_fallo_de_escritura_se_recupera_con_el_mismo_folio_y_protege_la_descarga(): void
    {
        $disco = Storage::fake('ingenieria_privada');
        [$proyecto, $datos, $usuario] = $this->emisionPreliminar();
        $rutaEmision = route(self::R.'informes.store', $proyecto);
        $this->post($rutaEmision, $datos)->assertRedirect()->assertSessionHasNoErrors();
        $anterior = $proyecto->informesEconomicos()->sole();
        $rutaAnterior = 'informes/'.$anterior->folio.'.pdf';
        $pdfAnterior = $disco->get($rutaAnterior);

        $discoConFallo = Mockery::mock($disco);
        $discoConFallo->shouldReceive('put')->once()->andReturnUsing(function ($ruta) use ($disco): never {
            $disco->put($ruta, 'PDF parcial');
            throw new RuntimeException('Fallo de escritura después de escribir algunos bytes.');
        });
        $archivos = $this->partialMock(ArchivoDocumentalService::class);
        $archivos->shouldReceive('disco')->andReturn($discoConFallo);
        $this->post($rutaEmision, $datos)->assertRedirect()->assertSessionHasErrors('informe')->assertSessionMissing('status');
        $informe = $proyecto->informesEconomicos()->latest('id')->firstOrFail();
        $rutaPdf = 'informes/'.$informe->folio.'.pdf';
        $this->assertSame(2, $informe->instantanea['numero_version']);
        $this->assertDatabaseCount('ie_pdf_informes_pendientes', 1);
        $this->assertSame([$rutaAnterior], $disco->allFiles('informes'));
        $pdf = base64_decode($informe->pdfPendiente()->sole()->pdf_base64, true);
        $this->assertSame($informe->sha256, hash('sha256', $pdf));
        $this->get(route(self::R.'informes.index', $proyecto))->assertOk()->assertSee('Publicación pendiente');
        $this->get(route(self::R.'informes.show', [$proyecto, $informe]))->assertOk()->assertSee('Reintentar publicación del PDF');
        $descarga = route(self::R.'informes.download', [$proyecto, $informe]);
        $reintento = route(self::R.'informes.publicar', [$proyecto, $informe]);
        $this->get($descarga)->assertConflict();
        $this->actingAs(User::factory()->create())->post($reintento)->assertForbidden();

        $this->app->instance(ArchivoDocumentalService::class, new ArchivoDocumentalService);
        // Un temporal parcial también puede quedar tras una interrupción abrupta.
        $disco->put($rutaPdf.'.pendiente', 'PDF parcial');
        $this->actingAs($usuario)->post($reintento)->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->post($reintento)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ie_informes', 2);
        $this->assertDatabaseCount('ie_pdf_informes_pendientes', 0);
        $disco->assertMissing($rutaPdf.'.pendiente');
        $this->assertSame($pdfAnterior, $disco->get($rutaAnterior));
        $this->assertSame($pdf, $this->get($descarga)->assertDownload()->streamedContent());
        $disco->put($rutaPdf, 'archivo alterado en el disco de pruebas');
        $this->get($descarga)->assertConflict();
    }

    public function test_un_fallo_despues_de_publicar_se_recupera_sin_reemplazar_el_pdf(): void
    {
        $disco = Storage::fake('ingenieria_privada');
        [$proyecto, $datos] = $this->emisionPreliminar();
        $interrumpir = true;
        Event::listen('eloquent.deleting: '.PdfInformePendiente::class, static function () use (&$interrumpir): void {
            if ($interrumpir) {
                throw new RuntimeException('Interrupción antes de confirmar la publicación.');
            }
        });

        $this->post(route(self::R.'informes.store', $proyecto), $datos)
            ->assertRedirect()->assertSessionHasErrors('informe')->assertSessionMissing('status');
        $informe = $proyecto->informesEconomicos()->sole();
        $this->assertDatabaseCount('ie_pdf_informes_pendientes', 1);
        $ruta = 'informes/'.$informe->folio.'.pdf';
        $this->assertSame($informe->sha256, hash('sha256', $disco->get($ruta)));
        $identidadArchivo = fileinode($disco->path($ruta));
        $descarga = route(self::R.'informes.download', [$proyecto, $informe]);
        $this->get($descarga)->assertConflict();

        $interrumpir = false;
        $this->post(route(self::R.'informes.publicar', [$proyecto, $informe]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ie_informes', 1);
        $this->assertDatabaseCount('ie_pdf_informes_pendientes', 0);
        $this->assertSame([$ruta], $disco->allFiles('informes'));
        clearstatcache(true, $disco->path($ruta));
        $this->assertSame($identidadArchivo, fileinode($disco->path($ruta)));
        $this->get($descarga)->assertDownload();
    }

    private function emisionPreliminar(): array
    {
        [$proyecto, $usuario, $escenario, $alternativa] = $this->proyecto();
        $evaluacion = $this->evaluacion($proyecto, $usuario, $escenario, $alternativa);
        $datos = ['evaluacion_id' => $evaluacion->id, 'estado' => 'preliminar'];
        $previa = $this->actingAs($usuario)->post(route(self::R.'informes.preview', $proyecto), $datos)->assertOk();

        return [$proyecto, $datos + ['firma' => $previa->viewData('firma')], $usuario];
    }

    public function test_pdf_con_tres_alternativas_distingue_el_mayor_van_del_menor_costo(): void
    {
        Storage::fake('ingenieria_privada');
        [$proyecto, $usuario, $escenario, $base, $concepto] = $this->proyecto();
        $nombreLargo = 'Intervención integral con mantenimiento programado, seguimiento técnico y beneficios operativos';
        $base->update(['viabilidad_tecnica' => 'viable']);
        $concepto->update(['monto' => '20', 'periodicidad' => 'anual']);
        $ids = [$base->id];

        foreach ([[$nombreLargo, '100', '300'], ['Intervención complementaria', '80', '40']] as [$nombre, $costo, $beneficio]) {
            $alternativa = $proyecto->alternativas()->create([
                'nombre' => $nombre,
                'estado_implementacion' => 'no_implementada',
                'viabilidad_tecnica' => 'viable',
            ]);
            $ids[] = $alternativa->id;
            foreach ([['costo_operativo', 'desembolso_real', $costo], ['ahorro', 'ahorro_estimado', $beneficio]] as [$tipo, $naturaleza, $monto]) {
                $movimiento = $proyecto->conceptos()->make([
                    'nombre' => $tipo, 'tipo_concepto' => $tipo, 'naturaleza_economica' => $naturaleza,
                    'monto' => $monto, 'moneda' => 'USD', 'periodicidad' => 'anual', 'momento_pago' => 'fin',
                    'clasificacion_decision' => 'diferencial', 'estado_dato' => 'estimado',
                    'observaciones' => 'Supuesto de valoración registrado para verificar la presentación del informe.',
                ]);
                $movimiento->alternativa()->associate($alternativa);
                $movimiento->save();
            }
        }

        $resultado = app(EvaluacionService::class)->preparar($proyecto, $escenario, [
            'periodicidad' => 'anual', 'moneda' => 'USD', 'perspectiva' => 'economica',
            'alternativas' => $ids, 'equivalencia' => false,
        ]);
        $evaluacion = $proyecto->evaluaciones()->make([
            'moneda' => 'USD', 'perspectiva' => 'economica', 'version_motor' => $resultado['version'],
            'instantanea' => $resultado,
        ]);
        $evaluacion->escenario()->associate($escenario);
        $evaluacion->usuario()->associate($usuario);
        $jsonOriginal = $evaluacion->getAttributes()['instantanea'];
        $evaluacion->save();

        $jsonAntes = $evaluacion->fresh()->getRawOriginal('instantanea');
        $original = json_decode($jsonOriginal, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(
            $this->normalizarJson($original),
            $this->normalizarJson(json_decode($jsonAntes, flags: JSON_THROW_ON_ERROR)),
        );

        $datos = ['evaluacion_id' => $evaluacion->id, 'estado' => 'preliminar'];
        $previa = $this->actingAs($usuario)->post(route(self::R.'informes.preview', $proyecto), $datos)->assertOk();
        $this->post(route(self::R.'informes.store', $proyecto), $datos + ['firma' => $previa->viewData('firma')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $version = $proyecto->informesEconomicos()->sole();
        $this->assertSame($evaluacion->id, $version->evaluacion_id);
        $instantaneaInforme = json_decode($version->getRawOriginal('instantanea'), flags: JSON_THROW_ON_ERROR);
        $this->assertSame($evaluacion->id, $instantaneaInforme->evaluacion_id);
        unset($original->insumos);
        $this->assertSame(
            $this->normalizarJson($original),
            $this->normalizarJson($instantaneaInforme->evaluacion),
        );

        $html = view('ingenieria-economica.documental.pdf', ['informe' => $version->instantanea])->render();
        $this->assertStringContainsString('Mayor VAN · '.$nombreLargo, $html);
        $this->assertStringContainsString($base->nombre.' registra el menor VPC', $html);
        $this->assertStringContainsString('Decisión condicionada', $html);
        $this->assertStringContainsString('barra negativa', $html);
        $this->assertStringStartsWith('%PDF-', $this->get(route(self::R.'informes.download', [$proyecto, $version]))
            ->assertDownload()->streamedContent());
        $this->assertSame($jsonAntes, $evaluacion->fresh()->getRawOriginal('instantanea'));
    }

    public function test_validado_requiere_respaldos_y_evaluacion_vigente(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u,$esc,$alt,$c] = $this->proyecto();
        $esc->update(['estado_tasa'=>'validada']);
        $alt->update(['viabilidad_tecnica'=>'viable']);
        $c->update(['estado_dato'=>'confirmado']);
        $this->actingAs($u);
        foreach (['escenario'=>$esc,'alternativa'=>$alt,'concepto'=>$c] as $tipo=>$destino) {
            $e = $this->evidencia($p,'documentado','2026-11-24');
            $this->post(route(self::R.'evidencias.vincular',[$p,$e]),[
                'tipo_vinculo'=>$tipo,'destino_id'=>$destino->id,'nota'=>'Respaldo pertinente registrado.',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->aprobar($p,$e);
        }
        $eval = $this->evaluacion($p,$u,$esc,$alt);
        $d = ['evaluacion_id'=>$eval->id,'estado'=>'validado'];
        $vista = $this->post(route(self::R.'informes.preview',$p),$d)->assertOk()->assertSee('Guardar versión y PDF');
        $this->post(route(self::R.'informes.store',$p),$d + ['firma'=>$vista->viewData('firma')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('validado',InformeEconomico::query()->sole()->estado);
        $recorrido = route(self::R.'show', [$p, 'contexto' => ['evaluacion_id' => $eval->id]]);
        $guardado = $p->informesEconomicos()->sole();
        $informeUrl = route(self::R.'informes.show', [$p, $guardado]);
        $this->get($recorrido)->assertOk()->assertSee('Informe validado emitido')->assertSee('Ver informe emitido')
            ->assertSee('href="'.$informeUrl.'"', false);
        $informeAnterior = route(self::R.'informes.show', [$p, $guardado, 'contexto' => ['evaluacion_id' => $eval->id]]);
        $pdf = route(self::R.'informes.download', [$p, $guardado]);
        $this->assertSame(
            $this->get($informeAnterior)->assertOk()->viewData('informe'),
            $this->get($informeUrl)->assertOk()->assertSee('href="'.$pdf.'"', false)->viewData('informe'),
        );
        $this->assertSame(
            $this->get(route(self::R.'informes.download', [$p, $guardado, 'contexto' => ['evaluacion_id' => $eval->id]]))
                ->assertDownload()->streamedContent(),
            $this->get($pdf)->assertDownload()->streamedContent(),
        );
        $c->update(['monto'=>'40']);
        $this->post(route(self::R.'informes.preview',$p),$d)->assertOk()->assertSee('emisión como validado está bloqueada')->assertSee('insumos vigentes');
        $this->get($recorrido)->assertOk()->assertSee('Informe validado emitido')
            ->assertSee('Una nueva emisión requiere revisión')->assertSee('Preparar una nueva evaluación');
    }

    public function test_progreso_prioriza_inconsistencia_de_moneda_y_conserva_version_historica(): void
    {
        Storage::fake('ingenieria_privada');
        [$p, $u, $esc, $alt, $concepto] = $this->proyecto();
        $alt->update(['viabilidad_tecnica' => 'viable']);
        $concepto->update(['estado_dato' => 'confirmado']);
        $eval = $this->evaluacion($p, $u, $esc, $alt);
        $seleccion = ['escenario_id' => $esc->id, 'alternativas' => [$alt->id], 'moneda' => 'USD',
            'periodicidad' => 'mensual', 'perspectiva' => 'caja', 'referencia_id' => $alt->id];
        $ruta = route(self::R.'show', [$p, 'contexto' => $seleccion]);
        $this->actingAs($u)->get($ruta)->assertOk()->assertSee('La TMAR permite calcular')
            ->assertSee('La comparación incremental no aplica')->assertSee('Evaluación #'.$eval->id);
        $concepto->update(['moneda' => 'EUR']);
        $vista = $this->get($ruta)->assertOk()->assertSee('quedó fuera por usar otra moneda');
        $progreso = $vista->viewData('progreso');
        $this->assertSame(3, $progreso['accion']['paso']);
        $this->assertSame('flujos.index', $progreso['accion']['ruta']);
        $historial = ['contexto' => ['evaluacion_id' => $eval->id]];
        $this->get(route(self::R.'show', [$p, ...$historial]))->assertOk()
            ->assertSee('consulta de instantánea histórica')->assertSee('Cambiaron alternativas, conceptos, fuentes o ajustes');
        $this->get(route(self::R.'flujos.index', [$p, ...$historial]))->assertOk()->assertSee('Ver memoria de la evaluación');
    }

    public function test_validacion_e_informes_comparten_la_revision_de_la_version_explicita(): void
    {
        Storage::fake('ingenieria_privada');
        [$p, $u, $esc, $alt] = $this->proyecto();
        $e = $this->evaluacion($p, $u, $esc, $alt);
        $consulta = [$p, 'contexto' => ['evaluacion_id' => $e->id]];
        $validacion = $this->actingAs($u)->get(route(self::R.'validacion', $consulta))->assertOk();
        $informes = $this->get(route(self::R.'informes.index', $consulta))->assertOk();
        $this->assertSame($validacion->viewData('calidad'), $informes->viewData('informe')['calidad']);
        $this->assertSame($e->id, $informes->viewData('informe')['evaluacion_id']);
        $seleccion = ['escenario_id' => $esc->id, 'alternativas' => [$alt->id], 'moneda' => 'USD',
            'periodicidad' => 'mensual', 'perspectiva' => 'caja'];
        $anterior = ['contexto' => $seleccion + ['referencia_id' => $alt->id]];
        $simplificada = ['contexto' => $seleccion];
        $informeUrl = route(self::R.'informes.index', [$p, ...$simplificada]);
        $this->get(route(self::R.'referencias', [$p, ...$anterior]))->assertOk()
            ->assertSee('href="'.e($informeUrl).'"', false);
        $this->assertSame(
            $this->get(route(self::R.'informes.index', [$p, ...$anterior]))->assertOk()->viewData('informe'),
            $this->get($informeUrl)->assertOk()->viewData('informe'),
        );
        $mixta = ['contexto' => ['evaluacion_id' => $e->id] + array_replace($seleccion, ['moneda' => 'EUR'])];
        $this->assertSame(
            $informes->viewData('informe'),
            $this->get(route(self::R.'informes.index', [$p, ...$mixta]))->assertOk()->viewData('informe'),
        );

        $this->get(route(self::R.'validacion', $p))->assertOk()->assertSee('Sin evaluación guardada');
    }

    public function test_selector_busca_y_confirma_registros_autorizados_con_paginacion(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u,,, $concepto] = $this->proyecto();
        [$ajeno,$otro,,,$conceptoAjeno] = $this->proyecto();
        $conceptoAjeno->update(['nombre'=>'Costo de otro proyecto']);
        $activo = $p->activos()->create([
            'nombre'=>'Servidor autorizado','categoria'=>'otro','clasificacion_contable'=>'activo_tangible',
            'costo_adquisicion'=>'100','costos_capitalizables'=>'0','valor_residual'=>'0','vida_util_anios'=>5,'moneda'=>'USD','porcentaje_uso'=>'100','estado_activo'=>'previsto','origen_dato'=>'estimado',
        ]);
        for ($i = 1; $i <= 13; $i++) {
            $p->alternativas()->create(['nombre'=>'Opción local '.$i,'estado_implementacion'=>'no_implementada','viabilidad_tecnica'=>'pendiente']);
        }

        $this->actingAs($u);
        $e = $this->evidencia($p);
        $url = route(self::R.'evidencias.show',[$p,$e]);
        $this->get($url.'?tipo=concepto&q=soporte')->assertOk()->assertSee($concepto->nombre)->assertDontSee($conceptoAjeno->nombre);
        $this->get($url.'?tipo=activo&q=servidor')->assertOk()->assertSee('Servidor autorizado');
        $this->get($url.'?tipo=alternativa&q=local')->assertOk()->assertSee('Siguiente')->assertSee('Opción local 13');
        $this->get($url.'?tipo=alternativa&q=local&pagina=2')->assertOk()->assertSee('Anterior')->assertSee('Opción local 1');
        $this->get($url.'?tipo=concepto&registro='.$concepto->id)->assertOk()->assertSee('Confirmar vínculo');
        $this->get($url.'?tipo=concepto&registro='.$conceptoAjeno->id)->assertNotFound();
        foreach ([$conceptoAjeno->id,999999] as $id) {
            $this->post(route(self::R.'evidencias.vincular',[$p,$e]),['tipo_vinculo'=>'concepto','destino_id'=>$id,'nota'=>'Inválido'])
                ->assertSessionHasErrors('destino_id');
        }
        foreach (['concepto'=>$concepto,'activo'=>$activo,'alternativa'=>$concepto->alternativa] as $tipo=>$registro) {
            $this->post(route(self::R.'evidencias.vincular',[$p,$e]),['tipo_vinculo'=>$tipo,'destino_id'=>$registro->id,'nota'=>'Respaldo comprobable'])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->get(route(self::R.'evidencias.index',[$p,'tipo'=>'concepto','registro'=>$concepto->id]))->assertOk()->assertSee('Vinculada');
        $this->actingAs($otro)->get($url.'?tipo=concepto')->assertForbidden();
        $this->get(route(self::R.'evidencias.show',[$ajeno,$e,'tipo'=>'cuenta']))->assertNotFound();
    }

    public function test_respaldo_documental_conserva_el_regreso_al_escenario(): void
    {
        [$proyecto, $usuario, $escenario, $alternativa, $concepto] = $this->proyecto();
        $contexto = ['tipo' => 'escenario', 'registro' => $escenario->id];
        $expediente = route(self::R.'evidencias.index', [$proyecto, ...$contexto]);
        $this->actingAs($usuario)->get($expediente)->assertOk()
            ->assertSee('Volver a escenarios')
            ->assertSee(route(self::R.'escenarios.index', $proyecto), false);

        $this->get(route(self::R.'evidencias.create', [$proyecto, ...$contexto]))->assertOk()
            ->assertSee('Volver a evidencias')->assertSee($expediente);
        $respuesta = $this->post(route(self::R.'evidencias.store', [$proyecto, ...$contexto]), $this->datos())
            ->assertSessionHasNoErrors();
        $item = $proyecto->evidenciasDocumentales()->sole();
        $detalle = route(self::R.'evidencias.show', [$proyecto, $item, ...$contexto]);
        $respuesta->assertRedirect($detalle);
        $this->get($detalle)->assertOk()->assertSee($expediente)->assertSee('Confirmar vínculo');

        $this->get(route(self::R.'evidencias.index', [$proyecto, 'tipo' => 'alternativa', 'registro' => $alternativa->id]))
            ->assertOk()->assertSee('Volver a alternativas');
        $this->get(route(self::R.'evidencias.index', [$proyecto, 'tipo' => 'concepto', 'registro' => $concepto->id, 'origen' => 'editar-concepto']))
            ->assertOk()->assertSee(route(self::R.'conceptos.edit', [$proyecto, $concepto]), false);
        $this->get(route(self::R.'evidencias.index', [$proyecto, 'origen' => 'informes']))
            ->assertOk()->assertSee('Volver a informes');
    }

    public function test_respaldo_sin_adjunto_explica_validacion_y_conserva_citas_guardadas(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u,$esc,$alt,$c] = $this->proyecto();
        $fuente = $c->fuentes()->create(['tipo'=>'factura','referencia'=>'Factura histórica de soporte',
            'fecha'=>'2026-01-01','justificacion'=>'Origen histórico preservado.','importe_utilizado'=>'33.90']);
        $eval = $this->evaluacion($p,$u,$esc,$alt);
        $instantanea = $eval->fresh()->getRawOriginal('instantanea');
        $this->actingAs($u)->get(route(self::R.'evidencias.index',[$p,'evaluacion_fuentes'=>$eval->id]))
            ->assertOk()->assertSee('Factura histórica de soporte')->assertSee('Falta vincular evidencia central');
        $this->post(route(self::R.'evidencias.store',$p), ['calidad'=>'documentado'] + $this->datos())->assertRedirect();
        $doc = $p->evidenciasDocumentales()->sole();
        $vista = route(self::R.'evidencias.show',[$p,$doc]);
        $estado = route(self::R.'evidencias.estado',[$p,$doc]);
        $this->get($vista)->assertOk()->assertSee('Falta archivo adjunto')->assertSee('Adjuntar respaldo');
        $this->post($estado,['estado'=>'validado','nota'=>'Prueba'])->assertSessionHasErrors('estado');
        $this->post($estado,['estado'=>'revisado','nota'=>'Se revisó su procedencia.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($estado,['estado'=>'validado','nota'=>'Prueba'])->assertSessionHasErrors('estado');
        $adjuntar = route(self::R.'evidencias.adjuntar',[$p,$doc]);
        $archivo = fn () => UploadedFile::fake()->createWithContent('adjunto.pdf',"%PDF-1.4
%%EOF
");
        $this->post($adjuntar,['archivo'=>$archivo()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('existente',$doc->fresh()->estado);
        $this->post($adjuntar,['archivo'=>$archivo()])->assertSessionHasErrors('archivo');
        $this->post(route(self::R.'evidencias.vincular',[$p,$doc]),['tipo_vinculo'=>'concepto','destino_id'=>$c->id,'nota'=>'Documento aplicable'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $validacion = route(self::R.'validacion',[$p,'evaluacion_id'=>$eval->id]);
        $this->get($validacion)->assertOk()->assertSee('Vincular o revisar evidencia')->assertSee('Falta revisar contenido');
        $this->aprobar($p,$doc);
        $this->get($validacion)->assertOk()->assertSee('Evidencia validada')->assertSee('Avisos informativos');
        $this->assertSame($instantanea,$eval->fresh()->getRawOriginal('instantanea'));
        $this->assertSame('Factura histórica de soporte',$fuente->fresh()->referencia);
    }

    public function test_cotizacion_historica_validada_no_acredita_vigencia_de_tmar(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u,$esc] = $this->proyecto();
        $esc->update(['estado_tasa'=>'validada']);
        $this->actingAs($u);
        $doc = $this->evidencia($p,'documentado');
        $this->post(route(self::R.'evidencias.vincular',[$p,$doc]),['tipo_vinculo'=>'escenario','destino_id'=>$esc->id,'nota'=>'Cotización archivada'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->aprobar($p,$doc);
        $this->get(route(self::R.'validacion',$p))->assertOk()->assertSee('Falta documentar vigencia')
            ->assertSee('Bloquea informe validado');
        $this->assertSame('validado',$doc->fresh()->estado);
    }

    public function test_eliminaciones_seguras_y_desvinculacion_conservan_historial(): void
    {
        Storage::fake('ingenieria_privada');
        [$p,$u,$esc,$alt,$concepto] = $this->proyecto();
        [$ajeno,$otro] = $this->proyecto();
        $this->actingAs($u);
        $escenario = $p->escenarios()->create(['nombre'=>'Desechable','horizonte_anios'=>1,'periodicidad'=>'anual']);
        $this->delete(route(self::R.'escenarios.destroy',[$p,$escenario]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertModelMissing($escenario);
        $esc->forceFill(['es_principal'=>true])->save();
        $ruta = route(self::R.'escenarios.destroy',[$p,$esc]);
        $this->delete($ruta)->assertSessionHasErrors('escenario');
        $esc->forceFill(['es_principal'=>false])->save();
        $soloSensibilidad = $p->escenarios()->create(['nombre'=>'Sensibilidad','horizonte_anios'=>1,'periodicidad'=>'anual','tasa_efectiva_anual'=>'0']);
        $sensibilidad = $p->analisisSensibilidad()->make(['nombre'=>'Histórica','perspectiva'=>'caja','moneda'=>'USD',
            'estado'=>'provisional','version_motor'=>'6.0.0','instantanea'=>[
                'base'=>app(EvaluacionService::class)->preparar($p,$soloSensibilidad,[
                    'moneda'=>'USD','perspectiva'=>'caja','periodicidad'=>'anual','alternativas'=>[$alt->id],
                ]),
            ]]);
        $sensibilidad->escenario_id = $soloSensibilidad->id;
        $sensibilidad->id_usuario = $u->id_usuario;
        $sensibilidad->save();
        $this->delete(route(self::R.'escenarios.destroy',[$p,$soloSensibilidad]))->assertSessionHasErrors('escenario');
        $evaluacion = $this->evaluacion($p,$u,$esc,$alt);
        $original = $evaluacion->fresh()->getRawOriginal('instantanea');
        $this->delete($ruta)->assertSessionHasErrors('escenario');
        $this->delete(route(self::R.'conceptos.destroy',[$p,$concepto]))->assertSessionHasErrors('concepto');

        $fuente = $concepto->fuentes()->create(['tipo'=>'factura','referencia'=>'Cita','fecha'=>'2026-01-01',
            'importe_utilizado'=>'1','justificacion'=>'Prueba']);
        $this->delete(route(self::R.'conceptos.fuentes.destroy',[$p,$concepto,$fuente]))->assertSessionHasErrors('fuente');
        $this->assertModelExists($fuente);
        $activo = $p->activos()->create(['nombre'=>'Equipo','categoria'=>'otro','clasificacion_contable'=>'activo_tangible',
            'costo_adquisicion'=>'1','costos_capitalizables'=>'0','valor_residual'=>'0','vida_util_anios'=>1,
            'moneda'=>'USD','porcentaje_uso'=>'100','estado_activo'=>'previsto','origen_dato'=>'estimado']);
        $cita = $activo->fuentes()->create(['uso'=>'adquisicion','tipo'=>'factura','referencia'=>'Cita sin utilizar',
            'fecha'=>'2026-01-01','justificacion'=>'Prueba']);
        $this->delete(route(self::R.'activos.destroy',[$p,$activo]))->assertSessionHasErrors('activo');
        $this->delete(route(self::R.'activos.fuentes.destroy',[$p,$activo,$cita]))->assertRedirect()->assertSessionHasNoErrors();
        $this->delete(route(self::R.'activos.destroy',[$p,$activo]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertModelMissing($activo);

        $borrador = $this->evidencia($p);
        $this->delete(route(self::R.'evidencias.destroy',[$p,$borrador]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertModelMissing($borrador);
        Storage::disk('ingenieria_privada')->assertMissing('evidencias/'.$borrador->archivo);
        $doc = $this->evidencia($p,'documentado');
        $this->post(route(self::R.'evidencias.vincular',[$p,$doc]),[
            'tipo_vinculo'=>'concepto','destino_id'=>$concepto->id,'nota'=>'Respaldo inicial',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->aprobar($p,$doc);
        $vinculo = $doc->vinculos()->sole();
        $desvincular = route(self::R.'evidencias.desvincular',[$p,$doc,$vinculo]);
        $this->delete($desvincular)->assertSessionHasErrors('nota');
        $this->actingAs($otro)->delete($desvincular,['nota'=>'Prueba'])->assertForbidden();
        $this->delete(route(self::R.'evidencias.desvincular',[$ajeno,$doc,$vinculo]),['nota'=>'Prueba'])->assertNotFound();
        $this->actingAs($u)->delete($desvincular,['nota'=>'Enlace incorrecto'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertModelMissing($vinculo);
        $this->assertSame('validado',$doc->fresh()->estado);
        $this->assertSame('Enlace incorrecto',$doc->historial()->where('accion','desvinculo')->sole()->datos['nota']);
        Storage::disk('ingenieria_privada')->assertExists('evidencias/'.$doc->archivo);
        $this->delete(route(self::R.'evidencias.destroy',[$p,$doc]))->assertSessionHasErrors('evidencia');
        $this->assertSame($original,$evaluacion->fresh()->getRawOriginal('instantanea'));
    }

    public function test_eliminar_evidencia_exige_token_csrf_en_sesion_web(): void
    {
        [$p,$u] = $this->proyecto();
        Storage::fake('ingenieria_privada');
        $this->actingAs($u);
        $doc = $this->evidencia($p);
        $entorno = $this->app['env'];
        try {
            $this->app['env'] = 'local';
            $this->delete(route(self::R.'evidencias.destroy',[$p,$doc]))->assertStatus(419);
        } finally {
            $this->app['env'] = $entorno;
        }
        $this->assertModelExists($doc);
    }

    public function test_alternativa_referenciada_en_instantanea_o_por_evidencia_se_conserva(): void
    {
        [$p, $u, $esc, $alternativa] = $this->proyecto();
        Storage::fake('ingenieria_privada');
        $this->actingAs($u);
        $historica = $p->alternativas()->create(['nombre'=>'Histórica','estado_implementacion'=>'no_implementada','viabilidad_tecnica'=>'pendiente']);
        $evaluacion = $this->evaluacion($p, $u, $esc, $historica);
        $original = $evaluacion->fresh()->getRawOriginal('instantanea');
        $this->delete(route(self::R.'alternativas.destroy', [$p,$historica]))->assertSessionHasErrors('alternativa');
        $doc = $this->evidencia($p);
        $libre = $p->alternativas()->create(['nombre'=>'Temporal','estado_implementacion'=>'no_implementada','viabilidad_tecnica'=>'pendiente']);
        $ruta = route(self::R.'alternativas.destroy', [$p,$libre]);
        $this->post(route(self::R.'evidencias.vincular',[$p,$doc]),[
            'tipo_vinculo'=>'alternativa','destino_id'=>$libre->id,'nota'=>'Enlace temporal',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->delete($ruta)->assertSessionHasErrors('alternativa');
        $this->delete(route(self::R.'evidencias.desvincular',[$p,$doc,$doc->vinculos()->sole()]),['nota'=>'Enlace equivocado'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->delete($ruta)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertModelMissing($libre);
        $this->assertModelExists($historica);
        $sinDependencias = $p->alternativas()->create(['nombre'=>'Resguardo','estado_implementacion'=>'no_implementada','viabilidad_tecnica'=>'pendiente']);
        $versionDesconocida = $p->evaluaciones()->make([
            'perspectiva'=>'caja','moneda'=>'USD','version_motor'=>'desconocido','instantanea'=>['formato_anterior'=>true],
        ]);
        $versionDesconocida->escenario()->associate($esc);
        $versionDesconocida->usuario()->associate($u);
        $versionDesconocida->save();
        $this->delete(route(self::R.'alternativas.destroy',[$p,$sinDependencias]))->assertSessionHasErrors('alternativa');
        $this->assertModelExists($sinDependencias);
        $this->assertSame($original, $evaluacion->fresh()->getRawOriginal('instantanea'));
    }

    private function normalizarJson(mixed $valor): mixed
    {
        if ($valor instanceof stdClass) {
            $propiedades = get_object_vars($valor);
            ksort($propiedades, SORT_STRING);

            return ['objeto', array_map($this->normalizarJson(...), $propiedades)];
        }

        if (is_array($valor)) {
            return ['lista', array_map($this->normalizarJson(...), $valor)];
        }

        return $valor;
    }

    private function proyecto(): array
    {
        $u = User::factory()->create();
        $p = new Proyecto(['nombre'=>'Facturación académica','descripcion'=>'Caso académico para verificar el informe.','tipo_decision'=>'reemplazo',
            'fecha_base'=>'2026-11-24','horizonte_anios'=>5,'estado'=>'en_preparacion']);
        $p->usuario()->associate($u);
        $p->save();
        $esc = $p->escenarios()->create(['nombre'=>'Escenario anual','horizonte_anios'=>5,'periodicidad'=>'anual','tasa_original'=>'0.0025',
            'tasa_efectiva_anual'=>'0.010037562539','modalidad_tasa'=>'efectiva','periodicidad_tasa'=>'trimestral',
            'estado_tasa'=>'provisional','fuente_tasa'=>'Fuente declarada de prueba']);
        $alt = $p->alternativas()->create(['nombre'=>'ACAE académico','estado_implementacion'=>'implementada','viabilidad_tecnica'=>'pendiente']);
        $c = $p->conceptos()->make(['nombre'=>'Soporte mensual','monto'=>'33.90','moneda'=>'USD','periodicidad'=>'mensual','momento_pago'=>'fin',
            'tipo_concepto'=>'costo_operativo','clasificacion_decision'=>'diferencial','naturaleza_economica'=>'desembolso_real','estado_dato'=>'estimado']);
        $c->alternativa()->associate($alt);
        $c->save();

        return [$p,$u,$esc,$alt,$c];
    }

    private function evaluacion($p,$u,$esc,$a)
    {
        $r = app(EvaluacionService::class)->preparar($p,$esc,['periodicidad'=>'mensual','moneda'=>'USD','perspectiva'=>'caja','alternativas'=>[$a->id]]);
        $ev = $p->evaluaciones()->make(['moneda'=>'USD','perspectiva'=>'caja','version_motor'=>$r['version'],'instantanea'=>$r]);
        $ev->escenario()->associate($esc);
        $ev->usuario()->associate($u);
        $ev->save();

        return $ev;
    }

    private function datos(): array
    {
        return ['titulo'=>'Evidencia de prueba','tipo'=>'cotizacion','procedencia'=>'Proveedor de prueba','fecha_documento'=>'2026-01-01','calidad'=>'estimado'];
    }

    private function evidencia(Proyecto $p, string $calidad = 'estimado', string $fecha = '2026-01-01'): EvidenciaDocumental
    {
        $this->post(route(self::R.'evidencias.store',$p),['calidad'=>$calidad, 'fecha_documento'=>$fecha] + $this->datos() + [
            'archivo'=>UploadedFile::fake()->createWithContent('prueba.pdf',"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n"),
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $p->evidenciasDocumentales()->latest('id')->firstOrFail();
    }

    private function aprobar($p,$e): void
    {
        $ruta = route(self::R.'evidencias.estado',[$p,$e]);
        $this->post($ruta,['estado'=>'revisado','nota'=>'Revisión de procedencia.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($ruta,['estado'=>'validado','nota'=>'Respaldo confirmado.'])->assertRedirect()->assertSessionHasNoErrors();
    }
}
