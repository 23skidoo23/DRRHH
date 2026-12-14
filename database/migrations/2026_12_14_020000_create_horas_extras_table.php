<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('horas_extras')) {
            Schema::create('horas_extras', function (Blueprint $table) {
                $table->collation('utf8mb4_general_ci');
                $table->id();
                $table->integer('N_Empleado')->index();
                $table->date('Fecha')->index();
                $table->decimal('Horas', 6, 2);
                $table->decimal('Costo_Hora', 10, 2)->default(50.00);
                $table->decimal('Importe', 12, 2)->default(0.00);
                $table->text('Motivo');
                $table->string('Estatus', 20)->default('PENDIENTE')->index();
                $table->unsignedInteger('Solicitante')->nullable();
                $table->string('Solicitado_Nombre', 150)->nullable();
                $table->timestamp('Fecha_Solicitud')->nullable();
                $table->unsignedInteger('VoBo_Jefe_Por')->nullable();
                $table->string('VoBo_Jefe_Nombre', 150)->nullable();
                $table->timestamp('VoBo_Jefe_Fecha')->nullable();
                $table->unsignedInteger('Revisado_Por')->nullable();
                $table->string('Revisado_Nombre', 150)->nullable();
                $table->text('Motivo_Rechazo')->nullable();
                $table->timestamp('Fecha_Revision')->nullable();
                $table->boolean('Subido_Nomina')->default(false);
                $table->unsignedInteger('Nomina_Por')->nullable();
                $table->string('Nomina_Nombre', 150)->nullable();
                $table->timestamp('Nomina_Fecha')->nullable();
                $table->timestamps();

                $table->index(['N_Empleado', 'Fecha', 'Estatus'], 'idx_horas_extras_emp_fecha_est');
            });
        }

        // Registrar permisos del submódulo Horas Extras
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $now = now();

            $nuevosPermisos = [
                'modules.horas_extras' => [
                    'seccion'     => 'modules',
                    'label'       => 'Horas Extras',
                    'descripcion' => 'Solicitudes, visto bueno y control de horas extras',
                ],
                'actions.horas_extras_solicitar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Solicitar horas extras',
                    'descripcion' => 'Registrar solicitudes de horas extras para empleados',
                ],
                'actions.horas_extras_aprobar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Aprobar horas extras',
                    'descripcion' => 'Aprobar o rechazar solicitudes de horas extras (RH / Admin)',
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
                    'permission_id' => $permIds['modules.horas_extras'],
                ]);
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.horas_extras_solicitar'],
                ]);
            }

            $rolesAprobadores = DB::table('roles')->whereIn('name', ['Admin', 'RH'])->pluck('id');
            foreach ($rolesAprobadores as $roleId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds['actions.horas_extras_aprobar'],
                ]);
            }

            $allRoles = DB::table('roles')->get();
            foreach ($allRoles as $role) {
                $permsJson = json_decode($role->permissions ?? '{}', true) ?: [];
                $permsJson['modules']['horas_extras'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['modules.horas_extras'])
                    ->exists();
                $permsJson['actions']['horas_extras_solicitar'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.horas_extras_solicitar'])
                    ->exists();
                $permsJson['actions']['horas_extras_aprobar'] = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permIds['actions.horas_extras_aprobar'])
                    ->exists();

                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode($permsJson),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('horas_extras');
    }
};
