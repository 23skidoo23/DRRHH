<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prenominas')) {
            Schema::table('prenominas', function (Blueprint $table) {
                if (!Schema::hasColumn('prenominas', 'VoBo_RH_Por')) {
                    $table->unsignedBigInteger('VoBo_RH_Por')->nullable()->after('Creado_Nombre');
                    $table->string('VoBo_RH_Nombre', 120)->nullable()->after('VoBo_RH_Por');
                    $table->dateTime('VoBo_RH_Fecha')->nullable()->after('VoBo_RH_Nombre');
                }
                if (!Schema::hasColumn('prenominas', 'VoBo_Nomina_Por')) {
                    $table->unsignedBigInteger('VoBo_Nomina_Por')->nullable()->after('VoBo_RH_Fecha');
                    $table->string('VoBo_Nomina_Nombre', 120)->nullable()->after('VoBo_Nomina_Por');
                    $table->dateTime('VoBo_Nomina_Fecha')->nullable()->after('VoBo_Nomina_Nombre');
                }
                if (!Schema::hasColumn('prenominas', 'Checklist')) {
                    $table->json('Checklist')->nullable()->after('Descripcion');
                }
                if (!Schema::hasColumn('prenominas', 'Snapshot_Json')) {
                    $table->longText('Snapshot_Json')->nullable()->after('Cerrado_Fecha');
                    $table->dateTime('Snapshot_Fecha')->nullable()->after('Snapshot_Json');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('prenominas')) {
            Schema::table('prenominas', function (Blueprint $table) {
                $cols = [
                    'VoBo_RH_Por', 'VoBo_RH_Nombre', 'VoBo_RH_Fecha',
                    'VoBo_Nomina_Por', 'VoBo_Nomina_Nombre', 'VoBo_Nomina_Fecha',
                    'Checklist', 'Snapshot_Json', 'Snapshot_Fecha',
                ];
                foreach ($cols as $c) {
                    if (Schema::hasColumn('prenominas', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};
