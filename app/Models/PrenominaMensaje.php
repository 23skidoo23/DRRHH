<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrenominaMensaje extends Model
{
    protected $table = 'prenomina_mensajes';

    protected $guarded = [];

    protected $casts = [
        'Resuelto'       => 'boolean',
        'Resuelto_Fecha' => 'datetime',
    ];

    public const TIPO_COMENTARIO = 'COMENTARIO';
    public const TIPO_CORRECCION = 'CORRECCION';
    public const TIPO_SISTEMA    = 'SISTEMA';

    public function prenomina(): BelongsTo
    {
        return $this->belongsTo(Prenomina::class, 'prenomina_id');
    }
}
