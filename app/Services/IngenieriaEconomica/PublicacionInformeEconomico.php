<?php

namespace App\Services\IngenieriaEconomica;

use App\Models\IngenieriaEconomica\InformeEconomico;
use RuntimeException;

class PublicacionInformeEconomico
{
    public function __construct(private ArchivoDocumentalService $archivos) {}

    public function publicar(InformeEconomico $informe): void
    {
        $informe->getConnection()->transaction(function () use ($informe): void {
            $pendiente = $informe->pdfPendiente()->lockForUpdate()->first();
            if ($pendiente === null) {
                $this->archivos->publicarInforme($informe->folio, $informe->sha256, null);

                return;
            }

            $pdf = base64_decode($pendiente->pdf_base64, true);
            if ($pdf === false || ! hash_equals($informe->sha256, hash('sha256', $pdf))) {
                throw new RuntimeException('El PDF pendiente no coincide con el SHA-256 del informe.');
            }

            $this->archivos->publicarInforme($informe->folio, $informe->sha256, $pdf);
            if (! $pendiente->delete()) {
                throw new RuntimeException('No se pudo confirmar la publicación del PDF.');
            }
        });
    }
}
