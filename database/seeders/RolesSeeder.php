<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Crea los 6 roles que ya usa usuarios.Rol, con permisos que reproducen
 * exactamente el acceso que daban los grupos role:... de routes/web.php.
 *
 * Llama a PermissionsSeeder y escribe la pivote permission_role solo en roles
 * recién creados. Usa firstOrCreate: si se vuelve a correr, NO pisa permisos editados
 * desde la pantalla /roles.
 *
 *   php artisan db:seed --class=RolesSeeder
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        // Primero el catálogo: la pivote necesita que existan los ids de permissions
        $this->call(PermissionsSeeder::class);

        $rhModulos = [
            'empleados', 'altas_imss', 'razones_sociales', 'puestos', 'reportes', 'diario',
            'vacaciones', 'incapacidades', 'incidencias', 'horas_extras', 'prenomina', 'checadores', 'reclutamiento', 'historial', 'inventario',
        ];

        $roles = [
            'Admin'     => ['Administrador',     '#1d4ed8', ['modules' => array_keys(config('permissions.modules')), 'actions' => array_keys(config('permissions.actions'))]],
            'RH'        => ['Recursos Humanos',  '#16a34a', ['modules' => $rhModulos, 'actions' => ['incapacidades_subir', 'incapacidades_solicitar', 'incapacidades_aprobar', 'incidencias_editar', 'incidencias_solicitar', 'incidencias_aprobar', 'vacaciones_solicitar', 'vacaciones_aprobar', 'horas_extras_solicitar', 'horas_extras_aprobar', 'prenomina_gestionar', 'prenomina_participar']]],
            // incidencias para todos: decisión 2026-11-03, temporal hasta ajustar los roles
            'Nominas'   => ['Nóminas',           '#d97706', ['modules' => ['empleados', 'altas_imss', 'vacaciones', 'incapacidades', 'incidencias', 'horas_extras', 'prenomina'], 'actions' => ['incidencias_solicitar', 'vacaciones_solicitar', 'incapacidades_solicitar', 'horas_extras_solicitar', 'prenomina_participar']]],
            'Jefe'      => ['Jefe',              '#64748b', ['modules' => ['vacaciones', 'incapacidades', 'incidencias', 'horas_extras'], 'actions' => ['incidencias_solicitar', 'vacaciones_solicitar', 'incapacidades_solicitar', 'horas_extras_solicitar']]],
            'Gerente'   => ['Gerente',           '#64748b', ['modules' => ['vacaciones', 'incapacidades', 'incidencias', 'horas_extras'], 'actions' => ['incidencias_solicitar', 'vacaciones_solicitar', 'incapacidades_solicitar', 'horas_extras_solicitar']]],
            'Encargado' => ['Encargado',         '#64748b', ['modules' => ['vacaciones', 'incapacidades', 'incidencias', 'horas_extras'], 'actions' => ['incidencias_solicitar', 'vacaciones_solicitar', 'incapacidades_solicitar', 'horas_extras_solicitar']]],
        ];

        foreach ($roles as $name => [$description, $color, $grant]) {
            $permissions = Role::defaultPermissions();
            $claves      = [];   // "modules.empleados", ... para la pivote
            foreach ($grant as $section => $keys) {
                foreach ($keys as $key) {
                    $permissions[$section][$key] = true;
                    $claves[] = "{$section}.{$key}";
                }
            }

            $role = Role::firstOrCreate(['name' => $name], [
                'slug'        => Str::slug($name),
                'description' => $description,
                'color'       => $color,
                'is_system'   => true,
                'permissions' => $permissions,
            ]);

            // Solo a roles recién creados: si ya existía, se respetan los permisos editados en /roles
            if ($role->wasRecentlyCreated) {
                $role->permisos()->sync(Permission::whereIn('clave', $claves)->pluck('id'));
            }
        }
    }
}
