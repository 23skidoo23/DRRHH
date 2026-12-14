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
                if (!Schema::hasColumn('vacaciones', 'VoBo_Jefe_Por')) {
                    $table->unsignedInteger('VoBo_Jefe_Por')->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'VoBo_Jefe_Nombre')) {
                    $table->string('VoBo_Jefe_Nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('vacaciones', 'VoBo_Jefe_Fecha')) {
                    $table->timestamp('VoBo_Jefe_Fecha')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vacaciones')) {
            Schema::table('vacaciones', function (Blueprint $table) {
                foreach (['VoBo_Jefe_Por', 'VoBo_Jefe_Nombre', 'VoBo_Jefe_Fecha'] as $col) {
                    if (Schema::hasColumn('vacaciones', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
