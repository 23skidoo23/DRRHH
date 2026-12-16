<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permisos de alcance por tipo de pago (12-15): "Editar personal Quincenal" y "Editar personal Semanal".
 *
 * Solo crea los 2 permisos y se los da al rol Admin (decisión del usuario: los demás roles se
 * configuran a mano en /roles). Sin ellos, un rol solo VE en Vacaciones, Incapacidades,
 * Incidencias, Horas Extras y Checadores.
 *
 * Mismo patrón que las migraciones de Horas Extras/Incapacidades: tabla permissions + pivote
 * permission_role + copia de respaldo en roles.permissions (JSON).
 */
return new class extends Migration
{
    private array $nuevosPermisos = [
        'actions.personal_quincenal' => [
            'label'       => 'Editar personal Quincenal',
            'descripcion' => 'Editar y avanzar procesos (vacaciones, incapacidades, asistencias y relojes) de empleados con pago Quincenal',
        ],
        'actions.personal_semanal' => [
            'label'       => 'Editar personal Semanal',
            'descripcion' => 'Editar y avanzar procesos (vacaciones, incapacidades, asistencias y relojes) de empleados con pago Semanal',
        ],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();
        $permIds = [];
        foreach ($this->nuevosPermisos as $clave => $info) {
            // Si ya existe (p. ej. la migración se corrió a medias) se reutiliza: no se duplica
            $existente = DB::table('permissions')->where('clave', $clave)->first();
            $permIds[$clave] = $existente
                ? $existente->id
                : DB::table('permissions')->insertGetId([
                    'clave'       => $clave,
                    'seccion'     => 'actions',
                    'label'       => $info['label'],
                    'descripcion' => $info['descripcion'],
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
        }

        // Solo Admin arranca con los dos
        $admin = DB::table('roles')->where('name', 'Admin')->first();
        if ($admin) {
            foreach ($permIds as $permId) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $admin->id, 'permission_id' => $permId]);
            }
        }

        // Copia de respaldo en roles.permissions (JSON): true solo para Admin, false para los demás
        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            $json['actions']['personal_quincenal'] = $admin && $rol->id === $admin->id;
            $json['actions']['personal_semanal'] = $admin && $rol->id === $admin->id;
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->whereIn('clave', array_keys($this->nuevosPermisos))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        foreach (DB::table('roles')->get() as $rol) {
            $json = json_decode($rol->permissions ?? '{}', true) ?: [];
            unset($json['actions']['personal_quincenal'], $json['actions']['personal_semanal']);
            DB::table('roles')->where('id', $rol->id)->update(['permissions' => json_encode($json)]);
        }
    }
};
