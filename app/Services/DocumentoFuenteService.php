<?php

namespace App\Services;

use App\Models\DetallePartida;
use App\Models\DocumentoFuente;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentoFuenteService
{
    public const MAX_BYTES = 40_000_000;

    public function crear(array $data, ?UploadedFile $archivo = null, string $campo = 'archivo'): DocumentoFuente
    {
        $bytes = $archivo?->get();
        $mime = is_string($bytes) && strlen($bytes) <= self::MAX_BYTES ? self::formato($bytes) : null;
        if ($archivo && $mime === null) {
            throw ValidationException::withMessages([$campo => 'Adjunte un PDF, JPG o PNG válido de hasta 40 MB.']);
        }

        $valores = [
            'nombre_documento' => $data['nombre_documento'],
            'descripcion' => $data['descripcion'] ?? null,
            'tipo_documento' => $data['tipo_documento'],
            'fecha_creacion' => $data['fecha_creacion'] ?? null,
        ];
        if ($bytes === null) {
            return DocumentoFuente::create($valores);
        }

        // PDO envía los recursos como parámetros binarios, incluidos los bytes NUL.
        $flujo = fopen('php://temp', 'w+b');
        try {
            fwrite($flujo, $bytes);
            rewind($flujo);
            $id = DB::table('tbldocumentos_fuente')->insertGetId($valores + [
                'archivo' => $flujo,
                'mime_verificado' => $mime,
                'archivo_bytes' => strlen($bytes),
                'archivo_sha256' => hash('sha256', $bytes),
            ], 'id_documento');
        } finally {
            fclose($flujo);
        }

        $documento = DocumentoFuente::findOrFail($id);
        if ($this->archivoVerificado($documento) === null) {
            throw ValidationException::withMessages([$campo => 'No se pudo verificar el archivo almacenado.']);
        }

        return $documento;
    }

    public function registrar(array $data, ?UploadedFile $archivo = null, ?User $responsable = null): DocumentoFuente
    {
        return DB::transaction(function () use ($data, $archivo, $responsable): DocumentoFuente {
            $detalle = null;
            if (! empty($data['id_detalle'])) {
                abort_unless($responsable?->rol === 'Contador' && $responsable->activo, 403);
                PartidaService::bloquearRegistro();
                $detalle = DetallePartida::query()->with('partida')->lockForUpdate()->findOrFail($data['id_detalle']);
                $cierre = DB::table('tblcierres_contables')->max('fecha_corte');

                if ($cierre !== null && $detalle->partida->fecha->toDateString() <= $cierre) {
                    throw ValidationException::withMessages(['id_detalle' => 'El período de la partida está cerrado.']);
                }

                if ($detalle->id_documento !== null) {
                    throw ValidationException::withMessages(['id_detalle' => 'El detalle ya tiene un documento fuente asociado.']);
                }
            }

            $documento = $this->crear($data, $archivo);
            if ($detalle) {
                $detalle->update(['id_documento' => $documento->getKey()]);
                $detalle->partida->update(['eventos_documentales' => [
                    ...($detalle->partida->eventos_documentales ?? []),
                    ['id_usuario' => $responsable->getKey(), 'usuario' => $responsable->usuario,
                        'fecha' => now()->toIso8601String(), 'id_detalle' => $detalle->getKey(),
                        'id_documento' => $documento->getKey(), 'nombre' => $documento->nombre_documento],
                ]]);
            }

            return $documento->load('detalles.partida');
        });
    }

    public static function bytes(DocumentoFuente $documento): ?string
    {
        $archivo = $documento->archivo;

        if (is_resource($archivo)) {
            rewind($archivo);
            $archivo = stream_get_contents($archivo);
        }

        return is_string($archivo) ? $archivo : null;
    }

    public function archivoVerificado(DocumentoFuente $documento): ?string
    {
        $bytes = self::bytes($documento);
        if ($bytes === null || ! $documento->archivo_sha256
            || strlen($bytes) !== (int) $documento->archivo_bytes
            || ! hash_equals($documento->archivo_sha256, hash('sha256', $bytes))
            || self::formato($bytes) !== $documento->mime_verificado) {
            return null;
        }

        return $bytes;
    }

    public static function formato(string $bytes): ?string
    {
        if (preg_match('/\A%PDF-[12]\.\d(?:\r|\n)/', $bytes)
            && preg_match('/startxref\s+(\d+)\s+%%EOF\s*\z/D', substr($bytes, -1024), $xref)) {
            $offset = (int) $xref[1];
            if ($offset < strlen($bytes)
                && ! preg_match('/\/Encrypt[\s<]/', substr($bytes, $offset))
                && preg_match('/\A(?:xref\b|\d+\s+\d+\s+obj\b)/', substr($bytes, $offset, 80))) {
                return 'application/pdf';
            }
        }

        $imagen = @getimagesizefromstring($bytes);

        return match (true) {
            ($imagen[2] ?? null) === IMAGETYPE_PNG && self::pngIntegro($bytes) => 'image/png',
            ($imagen[2] ?? null) === IMAGETYPE_JPEG && str_ends_with($bytes, "\xff\xd9") => 'image/jpeg',
            default => null,
        };
    }

    private static function pngIntegro(string $bytes): bool
    {
        $total = strlen($bytes);
        $datos = false;
        for ($pos = 8; $pos + 12 <= $total; $pos += $longitud + 12) {
            $longitud = unpack('N', $bytes, $pos)[1];
            if ($longitud > $total - $pos - 12) {
                return false;
            }
            $tipo = substr($bytes, $pos + 4, 4);
            $fragmento = substr($bytes, $pos + 4, $longitud + 4);
            if (hash('crc32b', $fragmento, true) !== substr($bytes, $pos + $longitud + 8, 4)) {
                return false;
            }
            $datos = $datos || $tipo === 'IDAT';
            if ($tipo === 'IEND') {
                return $datos && $longitud === 0 && $pos + 12 === $total;
            }
        }

        return false;
    }
}
