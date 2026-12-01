<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reporte extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'PENDIENTE';
    public const ESTADO_EN_REVISION = 'EN_REVISION';
    public const ESTADO_OBSERVADO = 'OBSERVADO';
    public const ESTADO_APROBADO = 'APROBADO';

    public const ESTADOS_REVISION = [
        self::ESTADO_PENDIENTE => 'Pendiente de revisión',
        self::ESTADO_EN_REVISION => 'En revisión',
        self::ESTADO_OBSERVADO => 'Con observaciones',
        self::ESTADO_APROBADO => 'Aprobado',
    ];

    protected $table = 'reportes';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'id_usuario', 'hora', 'nombre', 'archivo',
        'tiene_observaciones', 'estado_revision',
    ];

    protected $hidden = ['archivo'];

    protected function casts(): array
    {
        return [
            'hora' => 'datetime',
            'tiene_observaciones' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function observaciones(): HasMany
    {
        return $this->hasMany(ObservacionReporte::class, 'id_reporte', 'id');
    }

    public function etiquetaEstadoRevision(): string
    {
        return self::ESTADOS_REVISION[$this->estado_revision] ?? ($this->estado_revision ?: 'Sin estado');
    }
}
