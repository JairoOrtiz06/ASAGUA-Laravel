<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentoFuenteRequest;
use App\Models\DetallePartida;
use App\Models\DocumentoFuente;
use App\Services\DocumentoFuenteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DocumentoFuenteController extends Controller
{
    public function index(): View
    {
        $documentos = DocumentoFuente::query()
            ->select(['id_documento', 'nombre_documento', 'tipo_documento', 'fecha_creacion'])
            ->with([
                'partidas:tblpartidas.id_partida,tblpartidas.numero_partida',
                'detalles:id_detalle,id_documento,id_partida',
                'detalles.partida:id_partida,numero_partida',
            ])
            ->orderByDesc('id_documento')
            ->paginate(20);

        return view('documentos.index', compact('documentos'));
    }

    public function create(): View
    {
        $cierre = DB::table('tblcierres_contables')->max('fecha_corte');
        $cierre = DB::table('tblcierres_contables')->max('fecha_corte');
        $detalles = DetallePartida::query()
            ->when($cierre, fn ($query) => $query->whereHas('partida', fn ($q) => $q->where('fecha', '>', $cierre)))
            ->when($cierre, fn ($query) => $query->whereHas('partida', fn ($q) => $q->where('fecha', '>', $cierre)))
            ->whereNull('id_documento')
            ->with(['partida', 'cuenta'])
            ->orderByDesc('id_detalle')
            ->get();

        return view('documentos.create', compact('detalles'));
    }

    public function store(DocumentoFuenteRequest $request, DocumentoFuenteService $service): RedirectResponse
    {
        abort_unless($request->user()?->rol === 'Contador', 403);

        $documento = $service->registrar(
            $request->validated(),
            $request->file('archivo'),
            $request->user(),
        );

        return redirect()->route('documentos.show', $documento)
            ->with('status', 'Documento fuente registrado correctamente.');
    }

    public function show(DocumentoFuente $documento): View
    {
        $documento->load([
            'partidas:tblpartidas.id_partida,tblpartidas.numero_partida',
            'detalles:id_detalle,id_documento,id_partida',
            'detalles.partida:id_partida,numero_partida',
        ]);
        $partidas = $documento->partidas->concat($documento->detalles->pluck('partida')->filter())
            ->unique('id_partida')->sortBy('numero_partida');

        return view('documentos.show', compact('documento', 'partidas'));
    }

    public function preview(DocumentoFuente $documento, DocumentoFuenteService $service): JsonResponse
    {
        $estado = match (true) {
            $documento->archivo === null => 'Documento sin adjunto.',
            ! $documento->archivo_sha256 => 'Adjunto histórico sin verificación de integridad. Vista previa bloqueada.',
            $service->archivoVerificado($documento) === null => 'El archivo está dañado o su formato no admite vista previa.',
            default => null,
        };

        return response()->json([
            'nombre' => $documento->nombre_documento,
            'tipo' => $documento->tipo_documento,
            'fecha' => $documento->fecha_creacion?->format('d/m/Y H:i'),
            'descripcion' => $documento->descripcion,
            'mime' => $estado === null ? $documento->mime_verificado : null,
            'url' => $estado === null ? route('documentos.content', $documento) : null,
            'mensaje' => $estado,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function content(DocumentoFuente $documento, DocumentoFuenteService $service): Response
    {
        $bytes = $service->archivoVerificado($documento);
        abort_if($bytes === null, 422, 'El archivo no está disponible para vista previa.');

        return $this->archivo($documento, $bytes, $documento->mime_verificado, $documento->mime_verificado === 'application/pdf' ? 'attachment' : 'inline');
    }

    public function download(DocumentoFuente $documento, DocumentoFuenteService $service): Response
    {
        $bytes = DocumentoFuenteService::bytes($documento);
        abort_if($bytes === null, 404, 'El documento no contiene archivo.');

        if ($documento->archivo_sha256) {
            abort_if($service->archivoVerificado($documento) === null, 422, 'El archivo no supera la verificación de integridad.');
        }

        $mime = $documento->archivo_sha256 ? $documento->mime_verificado : DocumentoFuenteService::formato($bytes);

        return $this->archivo($documento, $bytes, $mime ?? 'application/octet-stream', 'attachment');
    }

    private function archivo(DocumentoFuente $documento, string $bytes, string $mime, string $disposicion): Response
    {
        $nombre = preg_replace('~[/[:cntrl:]]~', '_', str_replace(chr(92), '_', $documento->nombre_documento));
        $nombre = rtrim(trim($nombre), '.') ?: 'documento';
        $extension = match ($mime) {
            'image/png' => '.png',
            'image/jpeg' => '.jpg',
            'application/pdf' => '.pdf',
            default => '',
        };
        if ($extension !== '' && ! str_ends_with(strtolower($nombre), $extension)
            && ! ($extension === '.jpg' && str_ends_with(strtolower($nombre), '.jpeg'))) {
            $nombre = (preg_replace('/\.(?:pdf|png|jpe?g)$/i', '', $nombre) ?: 'documento').$extension;
        }

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Content-Length' => strlen($bytes),
            'Content-Disposition' => HeaderUtils::makeDisposition($disposicion, $nombre, 'documento'.$extension),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
    }
}
