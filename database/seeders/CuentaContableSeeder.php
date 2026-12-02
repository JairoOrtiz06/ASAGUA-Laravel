<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CuentaContableSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/catalogo_asagua.csv');

        if (!file_exists($ruta)) {
            throw new RuntimeException(
                'No se encontró el archivo del catálogo contable.'
            );
        }

        $archivo = fopen($ruta, 'r');

        if ($archivo === false) {
            throw new RuntimeException(
                'No se pudo abrir el catálogo contable.'
            );
        }

        try {
            $encabezados = fgetcsv($archivo);

            $requeridos = [
                'id_cuenta',
                'codigo_cuenta',
                'nombre_cuenta',
                'tipo_cuenta',
                'nivel',
                'id_cuenta_padre',
                'estado',
            ];

            if ($encabezados !== $requeridos) {
                throw new RuntimeException(
                    'Las columnas del catálogo no coinciden.'
                );
            }

            $cuentas = [];
            $codigos = [];

            while (($fila = fgetcsv($archivo)) !== false) {
                if (count($fila) !== 7) {
                    throw new RuntimeException(
                        'Se encontró una fila inválida en el catálogo.'
                    );
                }

                $codigo = trim($fila[1]);

                if ($codigo === '' || isset($codigos[$codigo])) {
                    throw new RuntimeException(
                        'Hay un código vacío o duplicado en el catálogo.'
                    );
                }

                $codigos[$codigo] = true;

                $cuentas[] = [
                    'id_origen' => (int) $fila[0],
                    'codigo_cuenta' => $codigo,
                    'nombre_cuenta' => $fila[2],
                    'tipo_cuenta' => $fila[3],
                    'nivel' => (int) $fila[4],
                    'id_padre_origen' => $fila[5] === ''
                        ? null
                        : (int) $fila[5],
                    'estado' => in_array(
                        strtolower(trim($fila[6])),
                        ['t', 'true', '1'],
                        true
                    ),
                ];
            }

            if (count($cuentas) !== 128) {
                throw new RuntimeException(
                    'Se esperaban 128 cuentas contables.'
                );
            }

            // Relacionar los identificadores originales con sus códigos.
            $codigosPorId = [];

            foreach ($cuentas as $cuenta) {
                $codigosPorId[$cuenta['id_origen']] =
                    $cuenta['codigo_cuenta'];
            }

            // Procesar primero las cuentas padre y después las hijas.
            usort($cuentas, function ($a, $b) {
                return $a['nivel'] <=> $b['nivel']
                    ?: strcmp(
                        $a['codigo_cuenta'],
                        $b['codigo_cuenta']
                    );
            });

            $insertadas = 0;
            $existentes = 0;

            DB::transaction(function () use (
                $cuentas,
                $codigosPorId,
                &$insertadas,
                &$existentes
            ) {
                // Mapa de códigos a identificadores reales de la BD.
                $idsReales = [];

                foreach ($cuentas as $cuenta) {
                    $codigo = $cuenta['codigo_cuenta'];

                    // Si ya existe, se conserva exactamente como está.
                    $idExistente = DB::table('tblcuentascontables')
                        ->where('codigo_cuenta', $codigo)
                        ->value('id_cuenta');

                    if ($idExistente !== null) {
                        $idsReales[$codigo] = (int) $idExistente;
                        $existentes++;
                        continue;
                    }

                    // Resolver la cuenta padre con su identificador real.
                    $idPadre = null;

                    if ($cuenta['id_padre_origen'] !== null) {
                        $codigoPadre = $codigosPorId[
                            $cuenta['id_padre_origen']
                        ] ?? null;

                        if ($codigoPadre === null) {
                            throw new RuntimeException(
                                "No se encontró el código padre de {$codigo}."
                            );
                        }

                        $idPadre = $idsReales[$codigoPadre]
                            ?? DB::table('tblcuentascontables')
                                ->where('codigo_cuenta', $codigoPadre)
                                ->value('id_cuenta');

                        if ($idPadre === null) {
                            throw new RuntimeException(
                                "No existe la cuenta padre {$codigoPadre}."
                            );
                        }
                    }

                    // Insertar solamente las cuentas que faltan.
                    $idNuevo = DB::table('tblcuentascontables')
                        ->insertGetId([
                            'codigo_cuenta' => $codigo,
                            'nombre_cuenta' => $cuenta['nombre_cuenta'],
                            'tipo_cuenta' => $cuenta['tipo_cuenta'],
                            'nivel' => $cuenta['nivel'],
                            'id_cuenta_padre' => $idPadre,
                            'estado' => $cuenta['estado'],
                        ], 'id_cuenta');

                    $idsReales[$codigo] = (int) $idNuevo;
                    $insertadas++;
                }
            });

            $this->command->info(
                "Catálogo revisado correctamente. "
                . "Insertadas: {$insertadas}. "
                . "Ya existentes y conservadas: {$existentes}."
            );

        } finally {
            fclose($archivo);
        }
    }
}
