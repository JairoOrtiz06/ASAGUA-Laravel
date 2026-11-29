<?php

namespace App\Services;

use App\Models\BorradorPartida;
use App\Models\CuentaContable;
use App\Models\DocumentoFuente;
use App\Models\Partida;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PartidaService
{
    public const TIPOS_CONTABILIZABLES = ['Activo', 'Pasivo', 'Patrimonio', 'Ingreso', 'Gasto', 'Costo'];

    public function __construct(private readonly DocumentoFuenteService $documentos)
    {
    }

    public function registrar(User $usuario, array $datos, ?string $tipoAjuste = null): Partida
    {
        $this->autorizar($usuario);

        return DB::transaction(function () use ($usuario, $datos, $tipoAjuste): Partida {
            self::bloquearRegistro();
            $clave = $datos['clave_operacion'] ?? (string) Str::uuid();
            if ($existente = $this->operacion($usuario, $clave)) {
                if ($existente->tipo_ajuste !== $tipoAjuste) {
                    $this->error('clave_operacion', 'La clave ya corresponde a otro tipo de operación.');
                }

                return $existente;
            }
            if (BorradorPartida::whereKey($clave)->exists()) {
                $this->error('clave_operacion', 'Esta operación ya corresponde a un borrador. Contabilícelo desde su detalle.');
            }

            return $this->contabilizar($usuario, $datos, $clave, $tipoAjuste);
        });
    }

    public function guardarBorrador(User $usuario, array $datos, ?string $id = null): BorradorPartida|Partida
    {
        $this->autorizar($usuario);

        return DB::transaction(function () use ($usuario, $datos, $id): BorradorPartida|Partida {
            self::bloquearRegistro();
            $clave = $id ?? $datos['clave_operacion'];
            if ($existente = $this->operacion($usuario, $clave)) {
                return $existente;
            }
            $borrador = BorradorPartida::find($clave);
            if ($borrador) {
                $this->autorizarBorrador($usuario, $borrador);
                if ($id === null) {
                    return $borrador;
                }
                $this->verificarFecha($borrador->fecha->toDateString());
                if ((int) ($datos['revision'] ?? 0) !== count($borrador->historial)) {
                    $this->error('revision', 'El borrador cambió desde que lo abrió. Recargue su detalle antes de editarlo.');
                }
            } else {
                abort_if($id !== null, 404);
                $borrador = new BorradorPartida(['id' => $clave, 'id_usuario' => $usuario->getKey()]);
            }

            $this->verificarFecha($datos['fecha']);
            $lineas = $this->normalizarLineas($datos['detalles'] ?? [], false);
            $datos = $this->resolverDocumentos($datos, $lineas);
            $historial = $borrador->historial ?? [];
            $evento = $this->evento($usuario, $id ? 'Borrador editado' : 'Borrador creado');
            if ($id) {
                $evento['campos'] = array_keys(array_filter([
                    'fecha' => $borrador->fecha->toDateString() !== $datos['fecha'],
                    'concepto' => $borrador->concepto !== $datos['concepto'],
                    'movimientos' => $borrador->datos['detalles'] !== $datos['detalles'],
                    'respaldos de partida' => $borrador->datos['documento_ids'] !== $datos['documento_ids'],
                ]));
            }
            $historial[] = $evento;
            $borrador->fill([
                'fecha' => $datos['fecha'], 'concepto' => $datos['concepto'] ?? null,
                'datos' => $datos, 'historial' => $historial,
                'respaldo_registrado' => DocumentoFuente::whereIn('id_documento', $this->idsDocumentos($datos))
                    ->whereNotNull('archivo_sha256')->exists(),
            ])->save();

            return $borrador;
        });
    }

    public function contabilizarBorrador(User $usuario, string $id): Partida
    {
        $this->autorizar($usuario);

        return DB::transaction(function () use ($usuario, $id): Partida {
            self::bloquearRegistro();
            if ($existente = $this->operacion($usuario, $id)) {
                return $existente;
            }
            $borrador = BorradorPartida::findOrFail($id);
            $this->autorizarBorrador($usuario, $borrador);
            $historial = [...$borrador->historial, $this->evento($usuario, 'Borrador contabilizado')];
            $partida = $this->contabilizar($usuario, $borrador->datos, $id, historial: $historial);
            $borrador->delete();

            return $partida;
        });
    }

    public function eliminarBorrador(User $usuario, string $id): void
    {
        $this->autorizar($usuario);
        DB::transaction(function () use ($usuario, $id): void {
            self::bloquearRegistro();
            $borrador = BorradorPartida::findOrFail($id);
            $this->autorizarBorrador($usuario, $borrador);
            $this->verificarFecha($borrador->fecha->toDateString());
            $borrador->delete();
        });
    }

    public function reversar(User $usuario, Partida $original, array $datos): Partida
    {
        $this->autorizar($usuario);

        return DB::transaction(function () use ($usuario, $original, $datos): Partida {
            self::bloquearRegistro();
            $original->refresh();
            if ($original->reversa_de || $original->reversion()->exists()) {
                $this->error('motivo', 'Esta partida es una reversión o ya fue reversada.');
            }
            if ($datos['fecha'] < $original->fecha->toDateString()) {
                $this->error('fecha', 'La fecha de reversión no puede ser anterior a la partida original.');
            }

            $lineas = $original->detalles()->orderBy('id_detalle')->get()->map(fn ($detalle) => [
                'id_cuenta' => $detalle->id_cuenta,
                'debe' => $detalle->haber,
                'haber' => $detalle->debe,
                'descripcion' => $detalle->descripcion,
                'id_documento' => $detalle->id_documento,
            ])->all();
            $documentos = $original->documentos()->pluck('tbldocumentos_fuente.id_documento')->all();

            return $this->contabilizar($usuario, [
                'fecha' => $datos['fecha'],
                'concepto' => "Reversión de la partida #{$original->numero_partida}",
                'motivo' => $datos['motivo'],
                'detalles' => $lineas,
                'documentos' => $datos['documentos'] ?? [],
                'documento_ids' => $documentos,
            ], (string) Str::uuid(), $original->tipo_ajuste, $original);
        });
    }

    private function contabilizar(
        User $usuario,
        array $datos,
        string $clave,
        ?string $tipoAjuste = null,
        ?Partida $original = null,
        ?array $historial = null
    ): Partida {
        $fecha = $datos['fecha'];
        $this->verificarFecha($fecha);
        $lineas = $this->normalizarLineas($datos['detalles'] ?? [], true, $original !== null);
        $datos = $this->resolverDocumentos($datos, $lineas);
        $ids = $this->idsDocumentos($datos);
        $encontrados = DocumentoFuente::whereIn('id_documento', $ids)
            ->orderBy('id_documento')->lock('for key share')->get(['id_documento', 'archivo_sha256']);
        if ($encontrados->count() !== count($ids)) {
            $this->error('documentos', 'Uno de los documentos asociados ya no está disponible.');
        }

        $verificado = false;
        foreach ($encontrados->whereNotNull('archivo_sha256') as $referencia) {
            $documento = DocumentoFuente::find($referencia->getKey());
            if ($documento && $this->documentos->archivoVerificado($documento) !== null) {
                $verificado = true;
                break;
            }
        }
        if (! $verificado) {
            $this->error('documentos', 'Para contabilizar se requiere al menos un PDF, JPG o PNG con integridad digital verificada.');
        }

        $numero = ((int) DB::table('tblpartidas')->max('numero_partida')) + 1;
        if ($numero > 2147483647) {
            $this->error('fecha', 'Se agotó la numeración de partidas. Contacte al administrador.');
        }

        $partida = Partida::create([
            'id_usuario' => $usuario->getKey(), 'numero_partida' => $numero,
            'fecha' => $fecha, 'concepto' => trim($datos['concepto'] ?? '') ?: 'Asiento contable',
            'tipo_ajuste' => $tipoAjuste, 'clave_operacion' => $clave, 'registrado_en' => now(),
            'reversa_de' => $original?->getKey(), 'motivo_reversion' => $datos['motivo'] ?? null,
            'historial_borrador' => $historial,
        ]);
        $partida->documentos()->attach($datos['documento_ids']);
        foreach ($datos['detalles'] as $linea) {
            $partida->detalles()->create($linea + [
                'id_usuario' => $usuario->getKey(),
                'fecha_creacion' => $tipoAjuste ? $fecha : null,
            ]);
        }

        return $partida;
    }

    private function idsDocumentos(array $datos): array
    {
        return array_unique(array_merge($datos['documento_ids'], array_filter(array_column($datos['detalles'], 'id_documento'))));
    }

    private function resolverDocumentos(array $datos, array $lineas): array
    {
        $ids = $datos['documento_ids'] ?? [];
        foreach ($datos['documentos'] ?? [] as $indice => $documento) {
            if ($id = $this->resolverDocumento($documento, "documentos.$indice")) {
                $ids[] = $id;
            }
        }
        $datos['documento_ids'] = array_values(array_unique($ids));
        foreach ($lineas as $indice => &$linea) {
            $id = $this->resolverDocumento($linea, "detalles.$indice");
            unset($linea['modo_documento'], $linea['documento_nuevo']);
            $linea['id_documento'] = $id;
        }
        unset($linea);

        return [
            'fecha' => $datos['fecha'], 'concepto' => $datos['concepto'] ?? null,
            'motivo' => $datos['motivo'] ?? null,
            'detalles' => $lineas, 'documento_ids' => $datos['documento_ids'],
        ];
    }

    private function resolverDocumento(array $datos, string $campo): ?int
    {
        if (($datos['modo_documento'] ?? null) === 'nuevo') {
            $nuevo = $datos['documento_nuevo'];

            return $this->documentos->crear($nuevo, $nuevo['archivo'] ?? null, "$campo.documento_nuevo.archivo")->getKey();
        }
        if (! empty($datos['id_documento'])) {
            if (! DocumentoFuente::whereKey($datos['id_documento'])->exists()) {
                $this->error("$campo.id_documento", 'El documento seleccionado ya no existe.');
            }

            return (int) $datos['id_documento'];
        }

        return null;
    }

    private function normalizarLineas(array $lineas, bool $definitiva, bool $historica = false): array
    {
        $ids = array_filter(array_column($lineas, 'id_cuenta'));
        $cuentas = CuentaContable::whereIn('id_cuenta', $ids)->with('padre.padre.padre')->withExists('hijos')
            ->orderBy('id_cuenta')->lock('for key share')->get()->keyBy('id_cuenta');

        foreach ($lineas as $indice => &$linea) {
            $id = $linea['id_cuenta'] ?? null;
            $cuenta = $cuentas->get($id);
            if (($definitiva || $id) && (! $cuenta || (! $historica && ! self::cuentaContabilizable($cuenta)))) {
                $this->error("detalles.$indice.id_cuenta", 'Seleccione una cuenta auxiliar activa con clasificación y jerarquía válidas.');
            }
            $linea['id_cuenta'] = $id;
            $linea['descripcion'] = trim($linea['descripcion'] ?? '') ?: ($cuenta?->nombre_cuenta ?? '');
        }
        unset($linea);

        $debe = $haber = BigDecimal::zero();
        foreach ($lineas as $indice => &$linea) {
            foreach (['debe', 'haber'] as $lado) {
                $valor = (string) ($linea[$lado] ?? '0');
                if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $valor)
                    || strlen(ltrim(explode('.', $valor)[0], '0')) > 16) {
                    $this->error("detalles.$indice.$lado", 'Ingrese un importe entre 0.00 y 9999999999999999.99, con hasta dos decimales.');
                }
                $linea[$lado] = (string) BigDecimal::of($valor)->toScale(2);
            }
            $d = BigDecimal::of($linea['debe']);
            $h = BigDecimal::of($linea['haber']);
            if (($d->isPositive() && $h->isPositive()) || ($definitiva && $d->isZero() && $h->isZero())) {
                $this->error("detalles.$indice", 'Cada movimiento debe tener un importe positivo en un solo lado.');
            }
            $debe = $debe->plus($d);
            $haber = $haber->plus($h);
        }
        unset($linea);
        if ($definitiva && (count($lineas) < 2 || $debe->isZero() || ! $debe->isEqualTo($haber))) {
            $this->error('detalles', 'Agregue al menos dos movimientos. El total del Debe y el Haber debe coincidir y ser mayor que cero.');
        }

        return $lineas;
    }

    public static function cuentaContabilizable(CuentaContable $cuenta): bool
    {
        if (! $cuenta->estado || (int) $cuenta->nivel !== 4 || $cuenta->hijos_exists
            || ! in_array($cuenta->tipo_cuenta, self::TIPOS_CONTABILIZABLES, true)) {
            return false;
        }

        for ($actual = $cuenta; $actual->id_cuenta_padre; $actual = $padre) {
            $padre = $actual->padre;
            if (! $padre || $padre->nivel < 1 || $padre->nivel !== $actual->nivel - 1
                || $padre->tipo_cuenta !== $cuenta->tipo_cuenta) {
                return false;
            }
        }

        return true;
    }

    private function operacion(User $usuario, string $clave): ?Partida
    {
        $partida = Partida::where('clave_operacion', $clave)->first();
        abort_if($partida && (int) $partida->id_usuario !== (int) $usuario->getKey(), 403);

        return $partida;
    }

    private function autorizar(User $usuario): void
    {
        abort_unless($usuario->rol === 'Contador' && $usuario->activo, 403);
    }

    public function autorizarBorrador(User $usuario, BorradorPartida $borrador): void
    {
        $this->autorizar($usuario);
        abort_unless((int) $borrador->id_usuario === (int) $usuario->getKey(), 403);
    }

    private function evento(User $usuario, string $accion): array
    {
        return ['accion' => $accion, 'usuario' => $usuario->usuario, 'id_usuario' => $usuario->getKey(), 'fecha' => now()->toIso8601String()];
    }

    private function verificarFecha(string $fecha): void
    {
        $cierre = $this->ultimoCierre();
        if ($cierre !== null && $fecha <= $cierre) {
            $this->error('fecha', 'La fecha corresponde a un período contable cerrado.');
        }
    }

    private function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    public static function bloquearRegistro(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE tblpartidas IN SHARE ROW EXCLUSIVE MODE');
        }
    }

    public function ultimoCierre(): ?string
    {
        return DB::table('tblcierres_contables')->max('fecha_corte');
    }

    public function cerrarHasta(User $usuario, string $fecha): void
    {
        DB::transaction(function () use ($usuario, $fecha): void {
            self::bloquearRegistro();
            $ultimo = $this->ultimoCierre();
            if ($ultimo !== null && $fecha <= $ultimo) {
                $this->error('fecha_corte', 'La fecha debe ser posterior al último cierre.');
            }

            DB::table('tblcierres_contables')->insert([
                'fecha_corte' => $fecha, 'id_usuario' => $usuario->getKey(), 'registrado_en' => now(),
            ]);
        });
    }
}
