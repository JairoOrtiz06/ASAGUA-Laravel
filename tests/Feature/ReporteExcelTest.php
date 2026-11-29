<?php

namespace Tests\Feature;

use App\Models\CuentaContable;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PharData;
use Tests\TestCase;

class ReporteExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_diary_download_preserves_filters_and_cell_types(): void
    {
        $contador = User::factory()->create(['rol' => 'Contador']);
        $cuenta = CuentaContable::create([
            'codigo_cuenta' => '001101', 'nombre_cuenta' => 'Caja & bancos',
            'tipo_cuenta' => 'Activo', 'nivel' => 4, 'estado' => true,
        ]);

        foreach (['2026-01-10' => 'Fuera del período', '2026-02-10' => '=1+1'] as $fecha => $concepto) {
            $partida = Partida::create([
                'id_usuario' => $contador->id_usuario, 'numero_partida' => $fecha === '2026-01-10' ? 1 : 2,
                'fecha' => $fecha, 'concepto' => $concepto,
            ]);
            $partida->detalles()->create([
                'id_usuario' => $contador->id_usuario, 'id_cuenta' => $cuenta->id_cuenta,
                'debe' => '25.75', 'haber' => '0.00',
            ]);
        }

        $respuesta = $this->actingAs($contador)->get(route('reportes.libro-diario.excel', [
            'fecha_inicio' => '2026-02-01', 'fecha_fin' => '2026-02-28',
        ]))->assertOk()->assertHeader('content-disposition', 'attachment; filename="libro-diario.xlsx"');

        $base = tempnam(sys_get_temp_dir(), 'reporte-');
        $ruta = $base.'.zip';
        try {
            file_put_contents($ruta, $respuesta->getContent());
            $archivo = new PharData($ruta);
            $hoja = $archivo['xl/worksheets/sheet1.xml']->getContent();
            $this->assertStringContainsString('>001101</t>', $hoja);
            $this->assertStringContainsString('>Caja &amp; bancos</t>', $hoja);
            $this->assertStringContainsString('>=1+1</t>', $hoja);
            $this->assertStringNotContainsString('<f>', $hoja);
            $this->assertStringContainsString('<v>25.75</v>', $hoja);
            $this->assertStringNotContainsString('Fuera del período', $hoja);
        } finally {
            unset($archivo);
            unlink($ruta);
            unlink($base);
        }
    }

    public function test_contador_can_download_each_report_and_auditor_cannot_download_worksheet(): void
    {
        $contador = User::factory()->create(['rol' => 'Contador']);
        $cuenta = CuentaContable::create([
            'codigo_cuenta' => '110101', 'nombre_cuenta' => 'Caja',
            'tipo_cuenta' => 'Activo', 'nivel' => 4, 'estado' => true,
        ]);
        $this->actingAs($contador);

        foreach (['libro-mayor', 'balance-comprobacion', 'balance-general', 'estado-resultados', 'hoja-trabajo'] as $reporte) {
            $params = $reporte === 'libro-mayor' ? ['cuenta_id' => $cuenta->id_cuenta] : [];
            $this->get(route('reportes.'.$reporte.'.excel', $params))
                ->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
        $this->get(route('reportes.hoja-trabajo.descargar'))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs(User::factory()->create(['rol' => 'Auditor']))
            ->get(route('reportes.hoja-trabajo.excel'))->assertForbidden();
    }
}
