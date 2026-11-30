<?php

declare(strict_types=1);

namespace App\Services\IngenieriaEconomica;

use Brick\Math\BigDecimal;

/** Reproduce indicadores guardados desde la tabla de flujos de la instantánea. */
class VerificacionCruzadaService
{
    public function __construct(private IndicadoresFinancierosService $indicadores) {}

    public function generar(array $snapshot): array
    {
        $escenario = $snapshot['escenario'];
        $filas = [];
        foreach ($snapshot['alternativas'] as $id => $alternativa) {
            $periodos = [];
            foreach ($alternativa['periodos'] as $t => $periodo) {
                $periodos[(int) $t] = ['beneficios' => BigDecimal::of((string) $periodo['beneficios']),
                    'costos' => BigDecimal::of((string) $periodo['costos'])];
            }
            $manual = $this->indicadores->calcular($periodos, BigDecimal::of((string) $escenario['tasa']),
                BigDecimal::of((string) $escenario['anual']), (int) $escenario['horizonte']);
            $guardado = $alternativa['indicadores'];
            $comparaciones = [];
            foreach (['van' => 'VAN/VPN', 'vpc' => 'VPC', 'caue' => 'CAUE', 'vp_beneficios' => 'VP de beneficios'] as $clave => $nombre) {
                $original = BigDecimal::of((string) $guardado[$clave]);
                $recalculado = BigDecimal::of((string) $manual[$clave]);
                $diferencia = $recalculado->minus($original);
                $comparaciones[$clave] = ['nombre' => $nombre, 'guardado' => (string) $original,
                    'recalculado' => (string) $recalculado, 'diferencia' => (string) $diferencia,
                    'coincide' => $diferencia->abs()->isLessThanOrEqualTo('0.01')];
            }
            $filas[$id] = ['nombre' => $alternativa['nombre'], 'periodos' => $manual['periodos'],
                'comparaciones' => $comparaciones, 'factor_ap' => $manual['factor_ap'],
                'tasa_periodo' => (string) $escenario['tasa'], 'tasa_anual' => (string) $escenario['anual'],
                'horizonte' => (int) $escenario['horizonte']];
        }

        return ['alternativas' => $filas, 'evaluacion' => $snapshot['id'] ?? null,
            'version_motor' => $snapshot['version'] ?? null, 'formula' => 'VP = Σ (beneficios − costos) × (1 + i)^(−t); VPC = Σ costos × (1 + i)^(−t); CAUE = VPC × A/P.'];
    }
}
