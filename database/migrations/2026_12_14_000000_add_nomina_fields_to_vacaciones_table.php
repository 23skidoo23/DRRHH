<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vacaciones')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                if (!Schema::hasColumn('vacaciones', 'Subido_Nomina')) {
                    $table->boolean('Subido_Nomina')->default(false);
                }
                if (!Schema::hasColumn('vacaciones', 'Nomina_Por')) {
                    $table->unsignedInteger('Nomina_Por')->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'Nomina_Nombre')) {
                    $table->string('Nomina_Nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'Nomina_Fecha')) {
                    $table->timestamp('Nomina_Fecha')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vacaciones')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                foreach (['Subido_Nomina', 'Nomina_Por', 'Nomina_Nombre', 'Nomina_Fecha'] as $col) {
                    if (Schema::hasColumn('vacaciones', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
