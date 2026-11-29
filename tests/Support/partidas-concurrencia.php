<?php

use App\Models\CuentaContable;
use App\Models\DocumentoFuente;
use App\Models\Partida;
use App\Models\User;
use App\Services\DocumentoFuenteService;
use App\Services\PartidaService;
use Dompdf\Dompdf;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$service = $app->make(PartidaService::class);
$db = DB::connection();
if (! $app->environment('testing') || $db->getDriverName() !== 'pgsql'
    || ! preg_match('/\A(?:asagua_audit|asagua_test(?:_[a-z0-9]+)?)\z/', $db->getDatabaseName())
    || getenv('ASAGUA_TEST_CONCURRENCIA') !== '1') {
    throw new RuntimeException('Se requiere una base PostgreSQL desechable de pruebas y ASAGUA_TEST_CONCURRENCIA=1.');
}

if (($argv[1] ?? '') === 'worker') {
    $db->statement("SET application_name = 'asagua_partida_worker'");
    try {
        $partida = $service->registrar(User::findOrFail($argv[2]), json_decode($argv[3], true, flags: JSON_THROW_ON_ERROR));
        echo 'folio=', $partida->numero_partida, PHP_EOL;
    } catch (ValidationException $e) {
        echo 'rechazado=', array_key_first($e->errors()), PHP_EOL;
    }
    exit;
}

if (Partida::query()->exists() || User::query()->exists()) {
    throw new RuntimeException('La prueba de concurrencia requiere un esquema migrado y vacío.');
}

$pdf = new Dompdf;
$pdf->loadHtml('<p>Documento de prueba para ASAGUA</p>');
$pdf->render();
$bytes = $pdf->output();
$documento = $app->make(DocumentoFuenteService::class)->registrar(
    ['nombre_documento' => 'Factura de prueba', 'tipo_documento' => 'Factura'],
    UploadedFile::fake()->createWithContent('factura.pdf', $bytes),
);
$user = User::factory()->create(['rol' => 'Contador']);
$other = User::factory()->create(['rol' => 'Contador']);
$cuentas = [];
foreach (['Activo', 'Patrimonio'] as $i => $tipo) {
    $cuentas[] = CuentaContable::create(['codigo_cuenta' => "$i", 'nombre_cuenta' => $tipo, 'tipo_cuenta' => $tipo, 'nivel' => 4, 'estado' => true]);
}

$datos = [
    'clave_operacion' => (string) Str::uuid(), 'fecha' => today()->subDay()->toDateString(),
    'documentos' => [['modo_documento' => 'existente', 'id_documento' => $documento->getKey()]],
    'detalles' => [
        ['id_cuenta' => $cuentas[0]->getKey(), 'debe' => '1.00', 'haber' => '0.00'],
        ['id_cuenta' => $cuentas[1]->getKey(), 'debe' => '0.00', 'haber' => '1.00'],
    ],
];

foreach (['idempotencia', 'folios', 'cierre'] as $caso) {
    $datos['clave_operacion'] = (string) Str::uuid();
    $db->beginTransaction();
    if ($caso === 'cierre') {
        $service->cerrarHasta($user, $datos['fecha']);
        $esperado = 'rechazado=fecha';
    } else {
        $folio = $service->registrar($user, $datos)->numero_partida;
        $esperado = 'folio='.($caso === 'folios' ? $folio + 1 : $folio);
    }
    $datosWorker = $datos;
    if ($caso !== 'idempotencia') {
        $datosWorker['clave_operacion'] = (string) Str::uuid();
    }
    $actor = $caso === 'idempotencia' ? $user : $other;
    $proceso = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $actor->getKey(), json_encode($datosWorker, JSON_THROW_ON_ERROR)], [1 => ['pipe', 'w']], $pipes);
    config(['database.connections.partidas_observador' => $db->getConfig()]);
    $observador = DB::connection('partidas_observador')->getPdo();
    $espera = false;
    for ($i = 0; $i < 120; $i++) {
        $espera = (bool) $observador->query("SELECT EXISTS (SELECT 1 FROM pg_stat_activity WHERE application_name = 'asagua_partida_worker' AND wait_event_type = 'Lock')")->fetchColumn();
        if ($espera) {
            break;
        }
        usleep(25000);
    }
    $db->commit();
    $salida = trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    if (proc_close($proceso) || ! $espera || $salida !== $esperado) {
        throw new RuntimeException("$caso: $salida, se esperaba $esperado y un bloqueo observado");
    }
    echo "$caso: espera observada, $salida", PHP_EOL;
}
if (Partida::count() !== 3) {
    throw new RuntimeException('Cantidad inesperada de partidas confirmadas.');
}
