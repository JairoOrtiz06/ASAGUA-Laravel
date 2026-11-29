<?php

namespace App\Services;

use PharData;
use RuntimeException;
use XMLWriter;

class ArchivoExcel
{
    public function generar(iterable $filas): string
    {
        $base = tempnam(sys_get_temp_dir(), 'asagua-xlsx-');
        if ($base === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de Excel.');
        }

        $ruta = $base.'.zip';
        try {
            $zip = new PharData($ruta);
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', $this->relacion('officeDocument', 'xl/workbook.xml'));
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relacion('worksheet', 'worksheets/sheet1.xml'));
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->hoja($filas));
            unset($zip);

            $contenido = file_get_contents($ruta);
            if ($contenido === false) {
                throw new RuntimeException('No se pudo leer el archivo de Excel.');
            }

            return $contenido;
        } finally {
            if (is_file($ruta)) {
                unlink($ruta);
            }
            unlink($base);
        }
    }

    private function relacion(string $tipo, string $destino): string
    {
        return '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/'.$tipo.'" Target="'.$destino.'"/></Relationships>';
    }

    private function hoja(iterable $filas): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->startElement('sheetData');

        foreach ($filas as $fila) {
            $xml->startElement('row');
            foreach ($fila as $valor) {
                $xml->startElement('c');
                if (is_int($valor) || is_float($valor)) {
                    $xml->writeElement('v', (string) $valor);
                } else {
                    $xml->writeAttribute('t', 'inlineStr');
                    $xml->startElement('is');
                    $xml->startElement('t');
                    $xml->writeAttribute('xml:space', 'preserve');
                    $xml->text(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $valor) ?? '');
                    $xml->endElement();
                    $xml->endElement();
                }
                $xml->endElement();
            }
            $xml->endElement();
        }

        $xml->endDocument();

        return $xml->outputMemory();
    }
}
