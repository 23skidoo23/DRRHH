<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacacion extends Model
{
    protected $table = 'vacaciones';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];

    protected $casts = [
        'Fecha_Solicitud' => 'datetime',
        'VoBo_Jefe_Fecha' => 'datetime',
        'Fecha_Revision'  => 'datetime',
        'Subido_Nomina'   => 'boolean',
        'Nomina_Fecha'    => 'datetime',
    ];

    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_APROBADO  = 'APROBADO';
    public const ESTATUS_RECHAZADO = 'RECHAZADO';

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'N_Empleado', 'N_Empleado');
    }

    public function solicitanteUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Solicitante', 'ID');
    }

    public function revisorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Revisado_Por', 'ID');
    }
}
