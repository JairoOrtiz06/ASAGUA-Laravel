<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>ASAGUA — Hoja de trabajo contable</title>
    <style>
        body { font: 8px DejaVu Sans, sans-serif; color: #222; }
        h1 { color: #0a4d8c; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 3px; }
        th { background: #0a4d8c; color: white; }
        td.importe { text-align: right; }
    </style>
</head>
<body>
    <h1>ASAGUA — Hoja de trabajo contable</h1>
    <p>Período del {{ $hoja['fecha_inicio'] ?? 'inicio' }} al {{ $hoja['fecha_fin'] ?? 'día de hoy' }}</p>
    <table>
        <thead><tr>@foreach($encabezado as $titulo)<th>{{ $titulo }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach($filas as $fila)
            <tr>
            @foreach($fila as $columna => $valor)
                @if($columna >= 2)
                    <td class="importe">{{ number_format($valor, 2, '.', '') }}</td>
                @else
                    <td>{{ $valor }}</td>
                @endif
            @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
