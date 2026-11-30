<tr data-movimiento>
    <td>
        <select class="cuenta" name="detalles[{{ $index }}][id_cuenta]" aria-label="Cuenta contable">
            <option value="">Seleccione una cuenta</option>
            @if(!empty($detalle['id_cuenta']) && !$cuentas->contains('id_cuenta', (int) $detalle['id_cuenta']))
                <option selected value="{{ $detalle['id_cuenta'] }}">Cuenta {{ $detalle['id_cuenta'] }} no disponible</option>
            @endif
            @foreach($cuentas as $cuenta)
                <option value="{{ $cuenta->id_cuenta }}" data-nombre="{{ $cuenta->nombre_cuenta }}" @selected((string) ($detalle['id_cuenta'] ?? '') === (string) $cuenta->id_cuenta)>
                    {{ $cuenta->codigo_cuenta }} — {{ $cuenta->nombre_cuenta }}
                </option>
            @endforeach
        </select>
    </td>
    <td><input class="descripcion" name="detalles[{{ $index }}][descripcion]" value="{{ $detalle['descripcion'] ?? '' }}" maxlength="255" aria-label="Descripción del movimiento"></td>
    @foreach(['debe' => 'Debe', 'haber' => 'Haber'] as $lado => $etiqueta)
        <td><input inputmode="decimal" data-importe="{{ $lado }}" name="detalles[{{ $index }}][{{ $lado }}]" value="{{ $detalle[$lado] ?? '' }}" maxlength="19" placeholder="0.00" aria-label="{{ $etiqueta }}"></td>
    @endforeach
    <td>
        @if($respaldoPorMovimiento ?? true)
            <details @if(!empty($detalle['id_documento']) || ($detalle['modo_documento'] ?? 'ninguno') !== 'ninguno') open @endif>
                <summary>Respaldo específico</summary>
                @include('partidas._documento', ['prefijo' => "detalles[$index]", 'datosDocumento' => $detalle, 'quitable' => false])
            </details>
        @elseif(!empty($detalle['id_documento']))
            <input type="hidden" name="detalles[{{ $index }}][modo_documento]" value="existente">
            <input type="hidden" name="detalles[{{ $index }}][id_documento]" value="{{ $detalle['id_documento'] }}">
        @endif
        <button type="button" class="button secondary" style="white-space: nowrap;" data-quitar-movimiento>Quitar movimiento</button>
    </td>
</tr>
