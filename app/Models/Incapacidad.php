<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'Fecha_Alta'      => 'date',
    ];

    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_APROBADO  = 'APROBADO';
    public const ESTATUS_RECHAZADO = 'RECHAZADO';

    /*
     * Fases del caso (12-17). Se guardan como TEXTO (decisión del usuario).
     * INICIO    = primera incapacidad del caso (Incapacidad_Origen_ID = NULL).
     * EXTENSION = fila nueva con más días, ligada al INICIO por Incapacidad_Origen_ID.
     * FIN       = no es una fila: el caso se cierra llenando Fecha_Alta en la fila INICIO
     *             (la fase FIN solo aparece en incapacidad_documentos, para el ST-2 / alta).
     */
    public const FASE_INICIO    = 'INICIO';
    public const FASE_EXTENSION = 'EXTENSION';
    public const FASE_FIN       = 'FIN';

    /** Tipos que el IMSS califica como riesgo de trabajo: usan ST-7 (inicio) y ST-2 (alta) */
    public const TIPOS_RIESGO_TRABAJO = ['accidente_trabajo', 'riesgo_trayecto'];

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

    /** ¿Este tipo de incapacidad es riesgo de trabajo (ST-7 / ST-2)? */
    public static function esRiesgoTrabajo(?string $desc): bool
    {
        return in_array(trim((string) $desc), self::TIPOS_RIESGO_TRABAJO, true);
    }

    /**
     * Documentos que se pueden subir en cada fase según el tipo de incapacidad.
     * Riesgo de trabajo: ST-7 al inicio, certificados subsecuentes al extender, ST-2 al alta.
     * Demás tipos: certificado inicial, subsecuente y de alta. 'OTRO' siempre se permite.
     *
     * @return array<string, string> clave Tipo_Documento => etiqueta
     */
    public static function documentosPermitidos(?string $desc, string $fase): array
    {
        $riesgo = self::esRiesgoTrabajo($desc);

        $porFase = match ($fase) {
            self::FASE_INICIO => $riesgo ? ['ST7', 'CERT_INICIAL'] : ['CERT_INICIAL'],
            self::FASE_EXTENSION => ['CERT_SUBSECUENTE'],
            self::FASE_FIN => $riesgo ? ['ST2'] : ['CERT_ALTA'],
            default => [],
        };
        $porFase[] = 'OTRO';

        return array_intersect_key(IncapacidadDocumento::TIPOS, array_flip($porFase));
    }

    /** ID del caso: el de la fila INICIO (si esta fila es extensión, el de su origen) */
    public function casoId(): int
    {
        return (int) ($this->Incapacidad_Origen_ID ?: $this->ID);
    }

    /** ¿El caso ya se finalizó (tiene alta)? Solo se revisa en la fila INICIO */
    public function casoFinalizado(): bool
    {
        if ($this->Incapacidad_Origen_ID) {
            return (bool) $this->origen?->Fecha_Alta;
        }

        return $this->Fecha_Alta !== null;
    }

    /** Fila INICIO del caso (solo tiene valor si esta fila es una EXTENSION) */
    public function origen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'Incapacidad_Origen_ID', 'ID');
    }

    /** Extensiones del caso (solo tiene filas si esta es la fila INICIO), en orden de fechas */
    public function extensiones(): HasMany
    {
        return $this->hasMany(self::class, 'Incapacidad_Origen_ID', 'ID')->orderBy('Fecha_Inicio');
    }

    /** Documentos subidos a ESTA fila (inicio, extensión o alta) */
    public function documentos(): HasMany
    {
        return $this->hasMany(IncapacidadDocumento::class, 'Incapacidad_ID', 'ID')->orderBy('Fecha_Subida');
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
