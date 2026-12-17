<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Incapacidades por fases (12-17): INICIO → EXTENSION (0..n) → FIN.
 * Basado en los formatos del IMSS: ST-7 (inicio riesgo de trabajo), certificados subsecuentes
 * (extensiones) y ST-2 (alta). Función nueva, no existe en el legacy.
 *
 * Decisiones del usuario:
 * - Cada extensión es una FILA NUEVA en incapacidades ligada a la original por Incapacidad_Origen_ID,
 *   así Prenómina, KPIs, traslapes y el legacy siguen funcionando por fila sin cambios.
 * - Fase se guarda como TEXTO ('INICIO', 'EXTENSION', 'FIN'), igual que Estatus.
 * - Fecha_Alta: fecha del alta (ST-2 / certificado de alta); si es antes de Fecha_Fin se recortan los días.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incapacidades')) {
            Schema::table('incapacidades', function (Blueprint $table) {
                if (!Schema::hasColumn('incapacidades', 'Fase')) {
                    // Las incapacidades que ya existen quedan como INICIO de su propio caso
                    $table->string('Fase', 20)->default('INICIO');
                }
                if (!Schema::hasColumn('incapacidades', 'Incapacidad_Origen_ID')) {
                    // ID de la incapacidad INICIO del caso; NULL = esta fila es el inicio
                    $table->integer('Incapacidad_Origen_ID')->nullable()->index();
                }
                if (!Schema::hasColumn('incapacidades', 'Fecha_Alta')) {
                    // Se llena al finalizar el caso (solo en la fila INICIO)
                    $table->date('Fecha_Alta')->nullable();
                }
            });
        }

        // Varios documentos por caso y por fase (ST-7, certificados, ST-2, etc.)
        if (!Schema::hasTable('incapacidad_documentos')) {
            Schema::create('incapacidad_documentos', function (Blueprint $table) {
                $table->increments('ID');
                // Fila de incapacidades a la que pertenece el documento (inicio o extensión)
                $table->integer('Incapacidad_ID')->index();
                $table->string('Fase', 20);                  // INICIO / EXTENSION / FIN
                $table->string('Tipo_Documento', 30);        // ST7, ST2, CERT_INICIAL, CERT_SUBSECUENTE, CERT_ALTA, OTRO
                $table->string('Ruta', 255);                 // RH/Incapacidades/archivo.ext (carpeta del legacy)
                $table->string('Nombre_Original', 255)->nullable();
                $table->unsignedInteger('Subido_Por')->nullable(); // usuarios.ID
                $table->string('Subido_Nombre', 150)->nullable();
                $table->timestamp('Fecha_Subida')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incapacidad_documentos');

        if (Schema::hasTable('incapacidades')) {
            Schema::table('incapacidades', function (Blueprint $table) {
                if (Schema::hasColumn('incapacidades', 'Incapacidad_Origen_ID')) {
                    $table->dropIndex(['Incapacidad_Origen_ID']);
                }
                foreach (['Fase', 'Incapacidad_Origen_ID', 'Fecha_Alta'] as $col) {
                    if (Schema::hasColumn('incapacidades', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
