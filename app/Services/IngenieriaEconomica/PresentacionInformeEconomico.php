<?php

namespace App\Services\IngenieriaEconomica;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class PresentacionInformeEconomico
{
    public static function numero(mixed $valor, int $escala = 2, string $ausente = 'No calculable'): string
    {
        if ($valor === null) {
            return $ausente;
        }
        [$entero, $fraccion] = array_pad(explode('.', (string) BigDecimal::of($valor)->toScale($escala, RoundingMode::HalfUp)), 2, null);

        return preg_replace('/(?<=\d)(?=(\d{3})+$)/', ',', $entero).($fraccion === null ? '' : '.'.$fraccion);
    }

    public static function porcentaje(mixed $valor): string
    {
        return $valor === null ? 'Sin registrar' : self::numero(BigDecimal::of($valor)->multipliedBy(100)).' %';
    }

    public static function lideres(array $alternativas, array $candidatas, string $indicador, bool $minimo = false): array
    {
        $lideres = [];
        $mejor = null;
        foreach ($candidatas as $id) {
            $valor = $alternativas[$id]['indicadores'][$indicador] ?? null;
            if ($valor === null) {
                continue;
            }
            $valor = BigDecimal::of($valor);
            $orden = $mejor === null ? 1 : $valor->compareTo($mejor) * ($minimo ? -1 : 1);
            if ($orden > 0) {
                $mejor = $valor;
                $lideres = [$id];
            } elseif ($orden === 0) {
                $lideres[] = $id;
            }
        }

        return $lideres;
    }

    public function resumen(array $informe): array
    {
        $r = $informe['evaluacion'];
        $candidatas = $informe['resumen']['candidatas'] ?? [];
        $beneficios = array_intersect_key($r['alternativas'], array_flip($candidatas));
        $beneficios = array_map(fn ($a) => BigDecimal::of($a['indicadores']['vp_beneficios']), $beneficios);
        $soloCostos = $beneficios !== [] && collect($beneficios)->every(fn ($v) => $v->isZero());
        $lideres = self::lideres($r['alternativas'], $candidatas, $soloCostos ? 'vpc' : 'van', $soloCostos);
        $menorCosto = self::lideres($r['alternativas'], $candidatas, 'vpc', true);
        $condicionado = $informe['estado'] !== 'validado' || ! ($informe['calidad']['puede_validar'] ?? false)
            || ($informe['resumen']['preliminar'] ?? true) || ! $r['equivalencia']
            || $r['escenario']['estado_tasa'] !== 'validada';

        return compact('candidatas', 'soloCostos', 'lideres', 'menorCosto', 'condicionado');
    }
}
