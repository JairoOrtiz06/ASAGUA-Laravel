<?php

namespace Tests\Support;

use Dompdf\Dompdf;
use Illuminate\Http\UploadedFile;

trait RespaldoContable
{
    private function pdf(string $nombre = 'respaldo.pdf'): UploadedFile
    {
        $pdf = new Dompdf;
        $pdf->loadHtml('<p>Respaldo contable de prueba</p>');
        $pdf->render();

        return UploadedFile::fake()->createWithContent($nombre, $pdf->output());
    }

    private function respaldo(): array
    {
        return [[
            'modo_documento' => 'nuevo',
            'documento_nuevo' => [
                'nombre_documento' => 'Respaldo contable',
                'tipo_documento' => 'Factura',
                'archivo' => $this->pdf(),
            ],
        ]];
    }
}
