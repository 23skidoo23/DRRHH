<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incapacidad extends Model
{
    protected $table = 'incapacidades';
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

    /** Catálogo de tipos de incapacidad (valor en BD => etiqueta + código de Prenómina) */
    public const TIPOS = [
        'enfermedad_general'   => ['label' => 'Enfermedad General',  'code' => 'ENFG'],
        'accidente_trabajo'    => ['label' => 'Riesgo de Trabajo',   'code' => 'RTRAB'],
        'riesgo_trayecto'      => ['label' => 'Riesgo de Trayecto',  'code' => 'RTRAY'],
        'incapacidad_interna'  => ['label' => 'Incapacidad Interna', 'code' => 'INC INT'],
        'maternidad'           => ['label' => 'Maternidad',          'code' => 'ENFG'],
    ];

    public static function etiquetaTipo(?string $desc): string
    {
        $raw = trim((string) $desc);
        if ($raw === '') {
            return 'Incapacidad';
        }
        if (isset(self::TIPOS[$raw])) {
            return self::TIPOS[$raw]['label'];
        }

        return ucfirst(str_replace('_', ' ', $raw));
    }

    public static function codigoPrenomina(?string $desc): string
    {
        $lower = mb_strtolower(trim((string) $desc), 'UTF-8');
        if (str_contains($lower, 'trayecto')) {
            return 'RTRAY';
        }
        if (str_contains($lower, 'trabajo') || str_contains($lower, 'riesgo') || str_contains($lower, 'accidente')) {
            return 'RTRAB';
        }
        if (str_contains($lower, 'interna')) {
            return 'INC INT';
        }

        return 'ENFG';
    }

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
