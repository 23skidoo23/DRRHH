<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prenomina extends Model
{
    protected $table = 'prenominas';

    protected $guarded = [];

    protected $casts = [
        'Cerrado_Fecha' => 'datetime',
    ];

    public const ESTATUS_PROGRAMADA = 'PROGRAMADA';
    public const ESTATUS_EN_PROCESO = 'EN_PROCESO';
    public const ESTATUS_CORRECCION = 'CORRECCION';
    public const ESTATUS_CERRADA    = 'CERRADA';

    public const ESTATUS_LABELS = [
        self::ESTATUS_PROGRAMADA => 'Programada',
        self::ESTATUS_EN_PROCESO => 'En proceso',
        self::ESTATUS_CORRECCION => 'Con corrección',
        self::ESTATUS_CERRADA    => 'Cerrada',
    ];

    public const TIPOS_PAGO = ['Semanal', 'Quincenal', 'Especial'];

    public function adjuntos(): HasMany
    {
        return $this->hasMany(PrenominaAdjunto::class, 'prenomina_id')->orderByDesc('created_at');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(PrenominaMensaje::class, 'prenomina_id')->orderBy('created_at')->orderBy('id');
    }
}
