<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DocumentoFuente extends Model
{
    use HasFactory;

    protected $table = 'tbldocumentos_fuente';
    protected $primaryKey = 'id_documento';
    public $timestamps = false;

    protected $fillable = [
        'nombre_documento', 'descripcion', 'tipo_documento',
        'fecha_creacion', 'archivo',
    ];

    protected $hidden = ['archivo'];

    public const METADATOS = [
        'id_documento', 'nombre_documento', 'tipo_documento', 'fecha_creacion',
        'descripcion', 'mime_verificado', 'archivo_bytes', 'archivo_sha256',
    ];

    protected function casts(): array
    {
        return ['fecha_creacion' => 'datetime'];
    }

    public function partidas(): BelongsToMany
    {
        return $this->belongsToMany(Partida::class, 'tblpartida_documento', 'id_documento', 'id_partida');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePartida::class, 'id_documento', 'id_documento');
    }
}
