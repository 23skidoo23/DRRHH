<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prenomina extends Model
{
    protected $table = 'prenominas';

    protected $guarded = [];

    protected $casts = [
        'VoBo_RH_Fecha'     => 'datetime',
        'VoBo_Nomina_Fecha' => 'datetime',
        'Cerrado_Fecha'     => 'datetime',
        'Snapshot_Fecha'    => 'datetime',
        'Checklist'         => 'array',
        'Snapshot_Json'     => 'array',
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

    public const CHECKLIST_DEFAULT = [
        ['key' => 'hikcentral',   'label' => 'Checadas sincronizadas de HikCentral'],
        ['key' => 'imss',         'label' => 'Altas y bajas IMSS revisadas'],
        ['key' => 'ausencias',    'label' => 'Vacaciones e incapacidades validadas'],
        ['key' => 'horas_extras', 'label' => 'Horas extras aprobadas y verificadas'],
        ['key' => 'soportes',     'label' => 'Documentos soporte / archivo adjunto cargado'],
    ];

    public function adjuntos(): HasMany
    {
        return $this->hasMany(PrenominaAdjunto::class, 'prenomina_id')->orderByDesc('created_at');
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(PrenominaMensaje::class, 'prenomina_id')->orderBy('created_at')->orderBy('id');
    }

    /**
     * Devuelve el checklist normalizado (combinando defaults con el estado guardado).
     */
    public function checklistNormalizado(): array
    {
        $saved = is_array($this->Checklist) ? $this->Checklist : [];
        $byKey = [];
        foreach ($saved as $item) {
            if (is_array($item) && !empty($item['key'])) {
                $byKey[$item['key']] = $item;
            }
        }

        $result = [];
        foreach (self::CHECKLIST_DEFAULT as $def) {
            $k = $def['key'];
            $cur = $byKey[$k] ?? [];
            $result[] = [
                'key'     => $k,
                'label'   => $def['label'],
                'checked' => (bool) ($cur['checked'] ?? false),
                'usuario' => $cur['usuario'] ?? '',
                'fecha'   => $cur['fecha'] ?? '',
            ];
        }

        return $result;
    }
}
