<?php

/*
|--------------------------------------------------------------------------
| Catálogo de permisos por rol
|--------------------------------------------------------------------------
|
| Única fuente de verdad de los permisos que existen. La pantalla /roles
| dibuja un interruptor por cada entrada, y Role::defaultPermissions() las
| genera en false para los roles nuevos.
|
| Para agregar un módulo: añade la clave aquí, protege su ruta con
| ->middleware('can:modules.<clave>') y ponle data-perm="modules.<clave>"
| a su enlace del menú en layouts/app.blade.php.
|
*/

return [
    'modules' => [
        'empleados'        => ['label' => 'Empleados',          'desc' => 'Expedientes, alta, baja, documentos y contratos'],
        'altas_imss'       => ['label' => 'Altas/Bajas IMSS',   'desc' => 'Fechas y documentos de alta y baja ante el IMSS'],
        'razones_sociales' => ['label' => 'Razones Sociales',   'desc' => 'Catálogo de razones sociales'],
        'puestos'          => ['label' => 'Puestos',            'desc' => 'Puestos, organigrama, responsables y ubicaciones'],
        'reportes'         => ['label' => 'Reportes',           'desc' => 'Reportes, exportaciones y estimados'],
        'diario'           => ['label' => 'Diario',             'desc' => 'Calendario de eventos y evaluaciones'],
        'vacaciones'       => ['label' => 'Vacaciones',         'desc' => 'Solicitudes y control de vacaciones del personal'],
        'incapacidades'    => ['label' => 'Incapacidades',      'desc' => 'Solicitudes y control de incapacidades médicas del personal'],
        'incidencias'      => ['label' => 'Incidencias',        'desc' => 'Conciliación del checador, matriz y reportes de asistencia'],
        'horas_extras'     => ['label' => 'Horas Extras',       'desc' => 'Solicitudes, visto bueno y control de horas extras'],
        'prenomina'        => ['label' => 'Prenómina',          'desc' => 'Calendario de prenóminas, adjuntos, conversaciones y correcciones'],
        'checadores'       => ['label' => 'Checadores',         'desc' => 'Alta de checadores, lector y modo push'],
        'reclutamiento'    => ['label' => 'Reclutamiento',      'desc' => 'Candidatos y su historial'],
        'historial'        => ['label' => 'Historial',          'desc' => 'Bitácora de cambios'],
        'inventario'       => ['label' => 'Inventario',         'desc' => 'Inventario (en mantenimiento)'],
        'usuarios'         => ['label' => 'Usuarios',           'desc' => 'Cuentas de acceso al sistema'],
        'roles'            => ['label' => 'Roles y Permisos',   'desc' => 'Crear roles y configurar sus permisos'],
    ],
    'actions' => [
        'incapacidades_subir'     => ['label' => 'Subir incapacidades',     'desc' => 'Subir el documento de una incapacidad desde el expediente'],
        'incapacidades_solicitar' => ['label' => 'Solicitar incapacidades', 'desc' => 'Registrar solicitudes de incapacidad para empleados'],
        'incapacidades_aprobar'   => ['label' => 'Aprobar incapacidades',   'desc' => 'Aprobar o rechazar solicitudes de incapacidades (RH / Admin)'],
        'incidencias_editar'      => ['label' => 'Editar incidencias',      'desc' => 'Sincronizar checadas y desactivar incidencias del historial'],
        'incidencias_solicitar' => ['label' => 'Solicitar incidencias', 'desc' => 'Enviar solicitudes para justificar o cambiar el estado de una asistencia'],
        'incidencias_aprobar'   => ['label' => 'Aprobar incidencias',   'desc' => 'Aprobar o rechazar solicitudes de incidencias (RH / Admin)'],
        'vacaciones_solicitar'  => ['label' => 'Solicitar vacaciones',  'desc' => 'Crear solicitudes de vacaciones para empleados'],
        'vacaciones_aprobar'      => ['label' => 'Aprobar vacaciones',      'desc' => 'Aprobar o rechazar solicitudes de vacaciones (RH / Admin)'],
        'horas_extras_solicitar'  => ['label' => 'Solicitar horas extras',  'desc' => 'Registrar solicitudes de horas extras para empleados'],
        'horas_extras_aprobar'    => ['label' => 'Aprobar horas extras',    'desc' => 'Aprobar o rechazar solicitudes de horas extras (RH / Admin)'],
        // Alcance por tipo de pago (12-15): en Vacaciones, Incapacidades, Incidencias, Horas Extras y Checadores
        // solo pueden editar/avanzar el proceso del grupo prendido aquí. NO cambian a quién se ve (eso lo da el
        // rol o los permisos de aprobar; un Jefe Directo sigue viendo solo a su gente).
        // Empleados sin tipo de pago: solo roles con LOS DOS. Regla en Usuario::puedeGestionarEmpleado()
        'personal_quincenal'      => ['label' => 'Editar personal Quincenal', 'desc' => 'Editar y avanzar procesos (vacaciones, incapacidades, asistencias y relojes) de empleados con pago Quincenal'],
        'personal_semanal'        => ['label' => 'Editar personal Semanal',   'desc' => 'Editar y avanzar procesos (vacaciones, incapacidades, asistencias y relojes) de empleados con pago Semanal'],
        'prenomina_gestionar'     => ['label' => 'Gestionar prenóminas',    'desc' => 'Programar, editar y cerrar fechas de prenómina en el calendario'],
        'prenomina_participar'    => ['label' => 'Participar en prenóminas','desc' => 'Adjuntar documentos, comentar y notificar correcciones en prenóminas'],
    ],
];
