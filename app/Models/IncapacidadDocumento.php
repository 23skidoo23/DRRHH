<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento de una fase de incapacidad (12-17): ST-7, certificados del IMSS, ST-2, etc.
 * Un caso puede tener varios documentos por fase. El archivo vive en la carpeta del legacy
 * (RH/Incapacidades) igual que Ruta_Documento de incapacidades.
 */
class IncapacidadDocumento extends Model
{
    protected $table = 'incapacidad_documentos';
    protected $primaryKey = 'ID';
    public $timestamps = false; // la tabla usa Fecha_Subida, no created_at/updated_at
    protected $guarded = [];

    protected $casts = [
        'Fecha_Subida' => 'datetime',
    ];

    /** Catálogo de tipos de documento (valor en BD => etiqueta). Se guarda como TEXTO. */
    public const TIPOS = [
        'ST7'              => 'ST-7 · Aviso de atención médica y calificación de probable riesgo de trabajo',
        'CERT_INICIAL'     => 'Certificado de incapacidad inicial',
        'CERT_SUBSECUENTE' => 'Certificado de incapacidad subsecuente',
        'ST2'              => 'ST-2 · Dictamen de alta por riesgo de trabajo',
        'CERT_ALTA'        => 'Certificado / constancia de alta',
        'OTRO'             => 'Otro documento',
    ];

    public static function etiquetaTipo(?string $tipo): string
    {
        return self::TIPOS[$tipo] ?? (string) $tipo;
    }

    /** Fila de incapacidades a la que pertenece */
    public function incapacidad(): BelongsTo
    {
        return $this->belongsTo(Incapacidad::class, 'Incapacidad_ID', 'ID');
    }
}
