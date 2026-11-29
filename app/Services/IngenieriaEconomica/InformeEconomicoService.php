<?php

namespace App\Services\IngenieriaEconomica;

use App\Models\IngenieriaEconomica\CalculoActivo;
use App\Models\IngenieriaEconomica\Evaluacion;
use App\Models\IngenieriaEconomica\InformeEconomico;
use App\Models\IngenieriaEconomica\Proyecto;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Brick\Math\BigDecimal;
use DomainException;
use Illuminate\Support\Str;
use RuntimeException;

class InformeEconomicoService
{
    public function __construct(
        private CalidadProyectoService $calidad,
        private ReferenciaDocumentalService $referencias,
        private ComparacionIncrementalService $comparacion,
    ) {}

    public function preparar(Proyecto $p, Evaluacion $evaluacion, array $d, User $usuario): array
    {
        $r = $evaluacion->instantanea;
        unset($r['insumos']);
        ['sensibilidad' => $sensibilidad, 'calculos' => $calculos, 'calidad' => $calidad] =
            $this->revisarAlcance($p, $evaluacion, $d);
        $estado = $d['estado'] ?? 'preliminar';

        return [
            'condicion_fiscal' => isset($r['fiscal']) ? null : 'La evaluación guardada corresponde a una perspectiva sin cálculo tributario. '
                .EvaluacionFiscalService::PENDIENTE.' si se requiere para este caso.',
            'estado'=>$estado,'evaluacion_id'=>$evaluacion->id,'evaluacion_fecha'=>$evaluacion->created_at->toIso8601String(),
            'evaluacion'=>$r,'descripcion_problema'=>$p->descripcion,
            'sensibilidad'=>$sensibilidad,'calculos'=>$calculos,'calidad'=>$calidad,
            'evidencias'=>$this->evidencias($p,$evaluacion,$r,$sensibilidad,$calculos),
            'resumen'=>$this->resumen($r),
            'responsable'=>['id'=>$usuario->id_usuario,'nombre'=>trim($usuario->nombre.' '.$usuario->apellido)],
            'estudiantes'=>$d['estudiantes'] ?? null,'docentes'=>$d['docentes'] ?? null,'comentarios'=>$d['comentarios'] ?? null,
        ];
    }

    public function revisarAlcance(Proyecto $proyecto, Evaluacion $evaluacion, array $seleccion, ?array $vigencia = null): array
    {
        $resultado = $evaluacion->instantanea;
        $sensibilidad = $this->sensibilidad($proyecto, $evaluacion, $resultado, $seleccion['sensibilidad_id'] ?? null);
        $calculos = $this->calculos($proyecto, array_keys($resultado['alternativas']), $seleccion['calculos'] ?? []);

        foreach ($calculos as $calculo) {
            $escenario = $calculo['datos']['escenario'] ?? null;
            if (($calculo['datos']['activo']['moneda'] ?? null) !== $resultado['moneda'] || ($escenario && (
                $escenario['base'] !== $resultado['escenario']['base']
                || $escenario['horizonte'] !== $resultado['escenario']['horizonte']
                || $escenario['periodicidad'] !== $resultado['escenario']['periodicidad']
                || ! BigDecimal::of($escenario['tasa_anual'])->isEqualTo($resultado['escenario']['anual'])
                || (isset($escenario['id']) && (int) $escenario['id'] !== (int) $evaluacion->escenario_id)))) {
                throw new DomainException('El cálculo de activos #'.$calculo['id'].' usa otro escenario, fecha base, horizonte, periodicidad, tasa o moneda.');
            }
        }

        return [
            'sensibilidad' => $sensibilidad,
            'calculos' => $calculos,
            'calidad' => $this->calidad->revisar($proyecto, $evaluacion, $sensibilidad, $calculos, $vigencia),
        ];
    }

    public function guardar(Proyecto $p, array $snapshot): InformeEconomico
    {
        if ($snapshot['estado'] === 'validado' && ! $snapshot['calidad']['puede_validar']) {
            throw new DomainException('El informe aún tiene requisitos críticos pendientes. Puedes guardar un informe preliminar.');
        }
        return $p->getConnection()->transaction(function () use ($p, $snapshot): InformeEconomico {
            $snapshot['folio'] = (string) Str::uuid();
            $snapshot['fecha_emision'] = now()->toIso8601String();
            $snapshot['numero_version'] = $p->informesEconomicos()->count() + 1;
            $pdf = $this->pdf($snapshot);
            if (! str_starts_with($pdf, '%PDF-')) {
                throw new RuntimeException('La generación del informe no produjo un PDF.');
            }

            $informe = $p->informesEconomicos()->create([
                'evaluacion_id' => $snapshot['evaluacion_id'],
                'id_usuario' => $snapshot['responsable']['id'],
                'estado' => $snapshot['estado'],
                'folio' => $snapshot['folio'],
                'sha256' => hash('sha256', $pdf),
                'instantanea' => $snapshot,
            ]);
            $informe->pdfPendiente()->create(['pdf_base64' => base64_encode($pdf)]);

            return $informe;
        });
    }

    public function pdf(array $informe): string
    {
        $pdf = Pdf::setOption(['isRemoteEnabled'=>false,'isPhpEnabled'=>false,'isJavascriptEnabled'=>false])
            ->loadView('ingenieria-economica.documental.pdf',compact('informe'))->setPaper('letter');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $color = [0.25, 0.35, 0.42];
        $canvas->page_script(static function ($pagina, $total, $paginaPdf) use ($font, $color, $informe): void {
            if ($pagina > 1) {
                $paginaPdf->text(47, 28, 'ASAGUA · Ingeniería Económica', $font, 8, $color);
                $paginaPdf->line(47, 42, 565, 42, $color, 0.5);
            }
            $paginaPdf->line(47, 748, 565, 748, $color, 0.5);
            $paginaPdf->text(47, 757, 'Folio '.$informe['folio'], $font, 7, $color);
            $paginaPdf->text(465, 757, "Página {$pagina} de {$total}", $font, 8, $color);
        });

        return $pdf->output();
    }

    private function sensibilidad(Proyecto $p, Evaluacion $evaluacion, array $r, ?int $id): ?array
    {
        if (! $id) return null;
        $s = $p->analisisSensibilidad()->findOrFail($id);
        $datos = $s->instantanea;
        $base = $datos['base'];
        $e = $r['escenario'];
        if ((int) $s->escenario_id !== (int) $evaluacion->escenario_id || $s->perspectiva !== $r['perspectiva']
            || $base['moneda'] !== $r['moneda']
            || array_diff_key($r['alternativas'],$base['alternativas']) || array_diff_key($base['alternativas'],$r['alternativas'])
            || $base['escenario']['periodicidad'] !== $e['periodicidad'] || $base['escenario']['base'] !== $e['base']
            || $base['escenario']['horizonte'] !== $e['horizonte'] || ! BigDecimal::of($base['escenario']['anual'])->isEqualTo($e['anual'])) {
            throw new DomainException('La sensibilidad debe coincidir con la base de la evaluación: escenario, alternativas, perspectiva, moneda y periodicidad.');
        }
        if (($s->evaluacion_id !== null && (int) $s->evaluacion_id !== (int) $evaluacion->id)
            || ! isset($r['insumos'], $datos['insumo_base']['insumos'])
            || ! $this->calidad->coincidenInsumos($datos['insumo_base']['insumos'], $r['insumos'])) {
            throw new DomainException('La base de sensibilidad pertenece a otra evaluación o sus insumos difieren. Genérala desde esta evaluación guardada.');
        }
        if ((int) $base['referencia'] !== (int) $r['referencia']) {
            throw new DomainException('La sensibilidad debe usar la misma alternativa de referencia de la evaluación.');
        }
        foreach ($r['alternativas'] as $aid => $alternativa) {
            $simulada = $base['alternativas'][$aid];
            if (! $this->calidad->coincidenInsumos(
                array_intersect_key($alternativa, ['indicadores' => true, 'periodos' => true, 'excluidos' => true]),
                array_intersect_key($simulada, ['indicadores' => true, 'periodos' => true, 'excluidos' => true]),
            )) {
                throw new DomainException('Los movimientos o indicadores de la base de sensibilidad difieren de la evaluación seleccionada.');
            }
        }

        return [
            'id'=>$s->id,'nombre'=>$s->nombre,'estado'=>$s->estado,'version'=>$s->version_motor,
            'datos'=>array_intersect_key($datos,array_flip(['configuracion','simulaciones','ejes','equilibrio','cruces_matriz','advertencias'])),
        ];
    }

    private function calculos(Proyecto $p, array $alternativas, array $seleccion): array
    {
        $ids = array_unique(array_map('intval',$seleccion));
        $calculos = CalculoActivo::query()->whereKey($ids)->whereHas('activo',fn ($q) => $q
            ->where('proyecto_id',$p->id)->where(fn ($q) => $q->whereNull('alternativa_id')->orWhereIn('alternativa_id',$alternativas)))
            ->orderBy('id')->get();
        if (count($ids) !== $calculos->count()) {
            throw new DomainException('Selecciona cálculos de activos pertenecientes al alcance de la evaluación.');
        }

        return $calculos->map(fn ($c) => ['id'=>$c->id,'activo_id'=>$c->activo_id,'metodo'=>$c->metodo,
            'fecha'=>$c->created_at->toIso8601String(),'version'=>$c->version_motor,'datos'=>$c->instantanea])->all();
    }

    private function evidencias(Proyecto $p, Evaluacion $evaluacion, array $r, ?array $sensibilidad, array $calculos): array
    {
        $conceptos = [];
        foreach (array_keys($r['origenes']) as $clave) {
            if (preg_match('/^c[1-9]\d*$/D',$clave)) $conceptos[] = (int) substr($clave,1);
        }
        $objetivos = [
            'proyecto'=>[$p->id], 'escenario'=>[$evaluacion->escenario_id], 'evaluacion'=>[$evaluacion->id],
            'alternativa'=>array_keys($r['alternativas']), 'concepto'=>$conceptos,
            'sensibilidad'=>$sensibilidad?[$sensibilidad['id']]:[],
            'activo'=>array_column($calculos,'activo_id'),
        ];
        $aplica = fn ($v) => in_array((int) $v->destino_id, array_map('intval',$objetivos[$v->tipo] ?? []),true);

        return $p->evidenciasDocumentales()->with(['vinculos'=>fn ($q)=>$q->orderBy('id')])->orderBy('id')->get()
            ->filter(fn ($doc)=>$doc->vinculos->contains($aplica))->values()->map(function ($doc) use ($p,$aplica) {
                return [
                    'id'=>$doc->id,'titulo'=>$doc->titulo,'tipo'=>$doc->tipo,'calidad'=>$doc->calidad,
                    'fecha'=>$doc->fecha_documento->toDateString(),'estado'=>$doc->estado,'procedencia'=>$doc->procedencia,
                    'observaciones'=>$doc->observaciones,'sha256'=>$doc->sha256,'responsable'=>$doc->id_usuario,
                    'vinculos'=>$doc->vinculos->filter(fn ($v)=>$aplica($v)||in_array($v->tipo,ReferenciaDocumentalService::CONTABLES,true))
                        ->values()->map(fn ($v)=>$v->only(['tipo','destino_id','etiqueta','conciliacion','nota']) + [
                            'referencia'=>in_array($v->tipo,ReferenciaDocumentalService::CONTABLES,true)
                                ? $this->referencias->resolver($p,$v->tipo,$v->destino_id) : null,
                        ])->all(),
                ];
            })->all();
    }

    private function resumen(array $r): array
    {
        $resultados = [];
        foreach ($r['alternativas'] as $id=>$a) {
            $inversion = $recurrente = $oportunidad = BigDecimal::zero();
            foreach ($a['periodos'] as $periodo) {
                foreach ($periodo['movimientos'] as $m) {
                    if ($m['motivo'] !== null || $m['direccion'] !== 'salida') continue;
                    $importe = BigDecimal::of($m['monto']);
                    if (in_array($m['tipo'],['inversion_inicial','inversion_adicional'],true)) $inversion = $inversion->plus($importe);
                    if ($m['naturaleza'] === 'desembolso_real' && ($r['origenes'][$m['origen']]['periodicidad'] ?? 'unico') !== 'unico') {
                        $recurrente = $recurrente->plus($importe);
                    }
                    if ($m['naturaleza'] === 'costo_oportunidad') $oportunidad = $oportunidad->plus($importe);
                }
            }
            $resultados[$id] = ['inversion'=>(string)$inversion,'recurrente'=>(string)$recurrente,'oportunidad'=>(string)$oportunidad];
        }
        $interpretacion = $this->comparacion->interpretar($r);
        if ($r['perspectiva'] === 'economica' && collect($resultados)->contains(fn ($v) => ! BigDecimal::of($v['oportunidad'])->isZero())) {
            $interpretacion['conclusiones'][] = 'La diferencia económica depende de las valoraciones de oportunidad incluidas. Revisa su procedencia, dedicación y supuestos.';
        }

        return ['resultados' => $resultados] + $interpretacion;
    }
}
