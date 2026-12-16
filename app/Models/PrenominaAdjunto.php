<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrenominaAdjunto extends Model
{
    protected $table = 'prenomina_adjuntos';

    protected $guarded = [];

    protected $casts = [
        'Tamano_Bytes' => 'integer',
    ];

    public function prenomina(): BelongsTo
    {
        return $this->belongsTo(Prenomina::class, 'prenomina_id');
    }
}
