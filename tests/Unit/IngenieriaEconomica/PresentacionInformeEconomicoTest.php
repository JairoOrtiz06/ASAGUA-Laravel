<?php

namespace Tests\Unit\IngenieriaEconomica;

use App\Services\IngenieriaEconomica\PresentacionInformeEconomico;
use PHPUnit\Framework\TestCase;

class PresentacionInformeEconomicoTest extends TestCase
{
    public function test_formato_redondea_para_lectura_sin_perder_miles_ni_confundir_cero_con_ausencia(): void
    {
        self::assertSame('-123,456.79', PresentacionInformeEconomico::numero('-123456.789'));
        self::assertSame('0.00', PresentacionInformeEconomico::numero('0'));
        self::assertSame('No calculable', PresentacionInformeEconomico::numero(null));
        self::assertSame('14.05 %', PresentacionInformeEconomico::porcentaje('0.14054712500734'));
        self::assertSame('123,456,789,012,345.67', PresentacionInformeEconomico::numero('123456789012345.67'));
    }

    public function test_el_criterio_distingue_valor_economico_de_costo_minimo_y_preserva_condiciones(): void
    {
        $informe = [
            'estado' => 'validado',
            'calidad' => ['puede_validar' => true],
            'resumen' => ['candidatas' => [1, 2, 3], 'preliminar' => false],
            'evaluacion' => [
                'equivalencia' => true,
                'escenario' => ['estado_tasa' => 'validada'],
                'alternativas' => [
                    1 => ['indicadores' => ['van' => '30', 'vpc' => '50', 'vp_beneficios' => '80']],
                    2 => ['indicadores' => ['van' => '80.00001', 'vpc' => '120', 'vp_beneficios' => '200.00001']],
                    3 => ['indicadores' => ['van' => '80', 'vpc' => '120', 'vp_beneficios' => '200']],
                    4 => ['indicadores' => ['van' => '500', 'vpc' => '1', 'vp_beneficios' => '501']],
                ],
            ],
        ];
        $presentacion = new PresentacionInformeEconomico;
        $lectura = $presentacion->resumen($informe);
        self::assertSame([2], $lectura['lideres']);
        self::assertSame([1], $lectura['menorCosto']);
        self::assertFalse($lectura['condicionado']);

        foreach ([1, 2, 3] as $id) {
            $informe['evaluacion']['alternativas'][$id]['indicadores']['vp_beneficios'] = '0';
        }
        $informe['evaluacion']['escenario']['estado_tasa'] = 'estimada';
        $lectura = $presentacion->resumen($informe);
        self::assertTrue($lectura['soloCostos']);
        self::assertSame([1], $lectura['lideres']);
        self::assertTrue($lectura['condicionado']);
    }
}
