<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoBitacora extends Model
{
    public const UPDATED_AT = null;
    protected $table = 'bitacora_sistema';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['contexto' => 'array', 'created_at' => 'immutable_datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'id_usuario');
    }
}
