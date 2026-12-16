<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('prenominas')) {
            Schema::create('prenominas', function (Blueprint $table) {
                $table->id();
                $table->string('Titulo', 160);
                $table->string('Tipo_Pago', 30)->default('Semanal');
                $table->date('Fecha_Cierre')->index();
                $table->date('Periodo_Inicio')->nullable();
                $table->date('Periodo_Fin')->nullable();
                $table->unsignedSmallInteger('Numero_Semana')->nullable();
                $table->string('Estatus', 30)->default('PROGRAMADA')->index();
                $table->text('Descripcion')->nullable();
                $table->unsignedBigInteger('Creado_Por')->nullable();
                $table->string('Creado_Nombre', 120)->nullable();
                $table->unsignedBigInteger('Cerrado_Por')->nullable();
                $table->string('Cerrado_Nombre', 120)->nullable();
                $table->dateTime('Cerrado_Fecha')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('prenomina_adjuntos')) {
            Schema::create('prenomina_adjuntos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('prenomina_id')->constrained('prenominas')->cascadeOnDelete();
                $table->string('Nombre_Original', 255);
                $table->string('Ruta_Archivo', 255);
                $table->string('Mime_Type', 120)->nullable();
                $table->unsignedBigInteger('Tamano_Bytes')->default(0);
                $table->unsignedBigInteger('Subido_Por')->nullable();
                $table->string('Subido_Nombre', 120)->nullable();
                $table->string('Subido_Rol', 50)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('prenomina_mensajes')) {
            Schema::create('prenomina_mensajes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('prenomina_id')->constrained('prenominas')->cascadeOnDelete();
                $table->string('Tipo', 30)->default('COMENTARIO'); // COMENTARIO | CORRECCION | SISTEMA
                $table->text('Mensaje');
                $table->boolean('Resuelto')->default(false);
                $table->unsignedBigInteger('Resuelto_Por')->nullable();
                $table->string('Resuelto_Nombre', 120)->nullable();
                $table->dateTime('Resuelto_Fecha')->nullable();
                $table->unsignedBigInteger('Usuario_ID')->nullable();
                $table->string('Usuario_Nombre', 120)->nullable();
                $table->string('Usuario_Rol', 50)->nullable();
                $table->timestamps();
            });
        }

        // Registrar permisos en el catálogo y otorgarlos a Admin, RH y Nóminas
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('permission_role')) {
            $now = now();
            $nuevosPermisos = [
                'modules.prenomina' => [
                    'seccion'     => 'modules',
                    'label'       => 'Prenómina',
                    'descripcion' => 'Calendario de prenóminas, documentos adjuntos, conversaciones y correcciones',
                    'roles'       => ['Admin', 'RH', 'Nominas'],
                ],
                'actions.prenomina_gestionar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Gestionar prenóminas',
                    'descripcion' => 'Programar, editar y cerrar fechas de prenómina en el calendario',
                    'roles'       => ['Admin', 'RH'],
                ],
                'actions.prenomina_participar' => [
                    'seccion'     => 'actions',
                    'label'       => 'Participar en prenóminas',
                    'descripcion' => 'Adjuntar documentos, comentar y notificar correcciones en prenóminas',
                    'roles'       => ['Admin', 'RH', 'Nominas'],
                ],
            ];

            foreach ($nuevosPermisos as $clave => $meta) {
                $perm = DB::table('permissions')->where('clave', $clave)->first();
                if (!$perm) {
                    $permId = DB::table('permissions')->insertGetId([
                        'clave'       => $clave,
                        'seccion'     => $meta['seccion'],
                        'label'       => $meta['label'],
                        'descripcion' => $meta['descripcion'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                } else {
                    $permId = $perm->id;
                }

                [$sec, $key] = explode('.', $clave, 2);
                $rolesRows = DB::table('roles')->whereIn('name', $meta['roles'])->get();
                foreach ($rolesRows as $roleRow) {
                    $exists = DB::table('permission_role')
                        ->where('role_id', $roleRow->id)
                        ->where('permission_id', $permId)
                        ->exists();
                    if (!$exists) {
                        DB::table('permission_role')->insert([
                            'role_id'       => $roleRow->id,
                            'permission_id' => $permId,
                        ]);
                    }

                    $json = json_decode((string) $roleRow->permissions, true);
                    if (!is_array($json)) {
                        $json = [];
                    }
                    $json[$sec][$key] = true;
                    DB::table('roles')->where('id', $roleRow->id)->update([
                        'permissions' => json_encode($json),
                        'updated_at'  => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prenomina_mensajes');
        Schema::dropIfExists('prenomina_adjuntos');
        Schema::dropIfExists('prenominas');
    }
};
