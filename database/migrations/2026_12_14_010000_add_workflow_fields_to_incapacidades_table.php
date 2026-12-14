<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('incapacidades')) {
            Schema::table('incapacidades', function (Blueprint $table) {
                if (!Schema::hasColumn('incapacidades', 'Estatus')) {
                    // Las incapacidades históricas ya existentes quedan como APROBADO para no perder vigencia
                    $table->string('Estatus', 20)->default('APROBADO')->index();
                }
                if (!Schema::hasColumn('incapacidades', 'Solicitante')) {
                    $table->string('Solicitante', 50)->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Fecha_Solicitud')) {
                    $table->timestamp('Fecha_Solicitud')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'VoBo_Jefe_Por')) {
                    $table->unsignedInteger('VoBo_Jefe_Por')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'VoBo_Jefe_Nombre')) {
                    $table->string('VoBo_Jefe_Nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'VoBo_Jefe_Fecha')) {
                    $table->timestamp('VoBo_Jefe_Fecha')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Revisado_Por')) {
                    $table->unsignedInteger('Revisado_Por')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Revisado_Nombre')) {
                    $table->string('Revisado_Nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Motivo_Rechazo')) {
                    $table->text('Motivo_Rechazo')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Fecha_Revision')) {
                    $table->timestamp('Fecha_Revision')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Subido_Nomina')) {
                    $table->boolean('Subido_Nomina')->default(false);
                }
                if (!Schema::hasColumn('incapacidades', 'Nomina_Por')) {
                    $table->unsignedInteger('Nomina_Por')->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Nomina_Nombre')) {
                    $table->string('Nomina_Nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('incapacidades', 'Nomina_Fecha')) {
                    $table->timestamp('Nomina_Fecha')->nullable();
                }
            });
        }

        // Registrar permisos del módulo de Incapacidades y asignarlos a los roles existentes
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $now = now();

            $nuevosPermisos = [
                'modules.incapacidades' => [
                    'seccion'     => 'modules',
                    'label'       => 'Incapacidades',
                    'descripcion' => 'Solicitudes y control de incapacidades médicas del personal',
                ],
                'actions.incapacidades_solicitar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Solicitar incapacidades',
                    'descripcion' => 'Registrar solicitudes de incapacidad para empleados',
                ],
                'actions.incapacidades_aprobar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Aprobar incapacidades',
                    'descripcion' => 'Aprobar o rechazar solicitudes de incapacidades (RH / Admin)',
                ],
            ];

            $permIds = [];
            foreach ($nuevosPermisos as $clave => $info) {
                $existing = DB::table('permissions')->where('clave', $clave)->first();
                if ($existing) {
                    $permIds[$clave] = $existing->id;
                } else {
                    $permIds[$clave] = DB::table('permissions')->insertGetId([
                        'clave'       => $clave,
                        'seccion'     => $info['seccion'],
                        'label'       => $info['label'],
                        'descripcion' => $info['descripcion'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            }

            $rolesAcceso = DB::table('roles')
                ->whereIn('name', ['Admin', 'RH', 'Nominas', 'Jefe', 'Gerente', 'Encargado'])
                ->pluck('id');

            foreach ($rolesAcceso as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['modules.incapacidades'],
                ]);
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.incapacidades_solicitar'],
                ]);
            }

            $rolesAprobadores = DB::table('roles')->whereIn('name', ['Admin', 'RH'])->pluck('id');
            foreach ($rolesAprobadores as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.incapacidades_aprobar'],
                ]);
            }

            // Sincronizar también el JSON de respaldo roles.permissions
            $allRoles = DB::table('roles')->get();
            foreach ($allRoles as $role) {
                $permsJson = json_decode($role->permissions ?? '{}', true) ?: [];

                $permsJson['modules']['incapacidades'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['modules.incapacidades'])
                    ->exists();
                $permsJson['actions']['incapacidades_solicitar'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.incapacidades_solicitar'])
                    ->exists();
                $permsJson['actions']['incapacidades_aprobar'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.incapacidades_aprobar'])
                    ->exists();

                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($permsJson),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('incapacidades')) {
            Schema::table('incapacidades', function (Blueprint $table) {
                foreach ([
                    'Estatus', 'Solicitante', 'Fecha_Solicitud',
                    'VoBo_Jefe_Por', 'VoBo_Jefe_Nombre', 'VoBo_Jefe_Fecha',
                    'Revisado_Por', 'Revisado_Nombre', 'Motivo_Rechazo', 'Fecha_Revision',
                    'Subido_Nomina', 'Nomina_Por', 'Nomina_Nombre', 'Nomina_Fecha',
                ] as $col) {
                    if (Schema::hasColumn('incapacidades', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
