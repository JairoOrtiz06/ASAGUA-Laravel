<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartidaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'Contador';
    }

    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'concepto' => ['nullable', 'string', 'max:255'],
            'accion' => ['nullable', Rule::in(['borrador', 'contabilizar'])],
            'clave_operacion' => ['required', 'uuid'],
            'revision' => ['nullable', 'integer', 'min:1'],
            'detalles' => ['nullable', 'array', 'max:100'],
            'detalles.*' => ['array:id_cuenta,descripcion,debe,haber,modo_documento,id_documento,documento_nuevo'],
            'detalles.*.id_cuenta' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
            'detalles.*.descripcion' => ['nullable', 'string', 'max:255'],
            'detalles.*.debe' => ['nullable', 'regex:/^\d{1,64}(?:\.\d{1,2})?$/D'],
            'detalles.*.haber' => ['nullable', 'regex:/^\d{1,64}(?:\.\d{1,2})?$/D'],
        ] + self::reglasDocumentos('documentos.*') + self::reglasDocumentos('detalles.*');
    }

    public function messages(): array
    {
        return [
            'documentos.*.documento_nuevo.required' => 'Completa los datos del documento adjunto o quita el respaldo si lo agregaste por error.',
            'documentos.*.documento_nuevo.nombre_documento.required' => 'Escribe el nombre del documento adjunto.',
            'documentos.*.documento_nuevo.nombre_documento.max' => 'El nombre del documento adjunto debe tener como máximo 255 caracteres.',
            'documentos.*.documento_nuevo.tipo_documento.required' => 'Indica el tipo de documento, por ejemplo, factura o recibo.',
            'documentos.*.documento_nuevo.tipo_documento.max' => 'El tipo de documento debe tener como máximo 50 caracteres.',
            'documentos.*.documento_nuevo.archivo.required_if' => 'Vuelve a seleccionar el archivo del documento adjunto.',
            'documentos.*.documento_nuevo.archivo.uploaded' => 'No se pudo cargar el archivo adjunto. Comprueba su tamaño y vuelve a seleccionarlo.',
            'documentos.*.documento_nuevo.archivo.max' => 'El archivo adjunto debe pesar como máximo 40 MB.',
        ];
    }

    public static function reglasDocumentos(string $prefijo): array
    {
        $reglas = $prefijo === 'documentos.*' ? [
            'documentos' => ['nullable', 'array', 'max:20'],
            'documentos.*' => ['array:modo_documento,id_documento,documento_nuevo'],
        ] : [];

        return $reglas + [
            "$prefijo.modo_documento" => ['nullable', Rule::in(['ninguno', 'existente', 'nuevo'])],
            "$prefijo.id_documento" => ["exclude_unless:$prefijo.modo_documento,existente", 'required', 'integer', 'min:1', 'max:2147483647', Rule::exists('tbldocumentos_fuente', 'id_documento')],
            "$prefijo.documento_nuevo" => ["exclude_unless:$prefijo.modo_documento,nuevo", 'required', 'array:nombre_documento,tipo_documento,fecha_creacion,descripcion,archivo,espera_archivo'],
            "$prefijo.documento_nuevo.nombre_documento" => ["exclude_unless:$prefijo.modo_documento,nuevo", 'required', 'string', 'max:255'],
            "$prefijo.documento_nuevo.tipo_documento" => ["exclude_unless:$prefijo.modo_documento,nuevo", 'required', 'string', 'max:50'],
            "$prefijo.documento_nuevo.fecha_creacion" => ["exclude_unless:$prefijo.modo_documento,nuevo", 'nullable', 'date_format:Y-m-d\\TH:i'],
            "$prefijo.documento_nuevo.descripcion" => ["exclude_unless:$prefijo.modo_documento,nuevo", 'nullable', 'string', 'max:2000'],
            "$prefijo.documento_nuevo.espera_archivo" => ["exclude_unless:$prefijo.modo_documento,nuevo", 'nullable', 'boolean'],
            "$prefijo.documento_nuevo.archivo" => ["exclude_unless:$prefijo.modo_documento,nuevo",
                "required_if:$prefijo.documento_nuevo.espera_archivo,1", 'nullable', 'file', 'max:39062'],
        ];
    }
}
