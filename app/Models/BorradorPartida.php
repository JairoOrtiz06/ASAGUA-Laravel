<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorradorPartida extends Model
{
    protected $table = 'tblborradores_partida';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'id_usuario', 'fecha', 'concepto', 'datos', 'historial', 'respaldo_registrado'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'datos' => 'array', 'historial' => 'array', 'respaldo_registrado' => 'boolean'];
    }
}
