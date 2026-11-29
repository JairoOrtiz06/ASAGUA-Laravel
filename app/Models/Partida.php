<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Partida extends Model
{
    use HasFactory;

    protected $table = 'tblpartidas';
    protected $primaryKey = 'id_partida';
    public $timestamps = false;

    protected $fillable = ['id_usuario', 'numero_partida', 'fecha', 'concepto', 'tipo_ajuste', 'clave_operacion', 'registrado_en',
        'reversa_de', 'motivo_reversion', 'historial_borrador', 'eventos_documentales'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'numero_partida' => 'integer', 'registrado_en' => 'datetime', 'historial_borrador' => 'array', 'eventos_documentales' => 'array'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePartida::class, 'id_partida', 'id_partida');
    }

    public function documentos(): BelongsToMany
    {
        return $this->belongsToMany(DocumentoFuente::class, 'tblpartida_documento', 'id_partida', 'id_documento');
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversa_de');
    }

    public function reversion(): HasOne
    {
        return $this->hasOne(self::class, 'reversa_de');
    }

    public function scopeAjustes(Builder $query): Builder
    {
        return $query->whereNotNull('tipo_ajuste');
    }

    public function esAjuste(): bool
    {
        return $this->tipo_ajuste !== null;
    }

    public function getConceptoAjusteAttribute(): string
    {
        return preg_replace('/^\[AJUSTE:[^\]]+\]\s*/', '', (string) $this->concepto) ?? (string) $this->concepto;
    }
}
