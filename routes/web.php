<?php

use Illuminate\Support\Facades\Route;

use App\Models\Personal;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\EmpleadoBajaController;
use App\Http\Controllers\EmpleadoFotoController;
use App\Http\Controllers\EmpleadoCrearController;
use App\Http\Controllers\EmpleadoPersonalesController;
use App\Http\Controllers\EmpleadoLaboralesController;
use App\Http\Controllers\EmpleadoDocumentoController;
use App\Http\Controllers\RazonSocialController;
use App\Http\Controllers\PuestoController;
use App\Http\Controllers\ResponsableController;
use App\Http\Controllers\UbicacionController;
use App\Http\Controllers\AltaBajaImssController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\EstimadoController;
use App\Http\Controllers\DiarioController;
use App\Http\Controllers\VacacionController;
use App\Http\Controllers\IncapacidadController;
use App\Http\Controllers\HoraExtraController;
use App\Http\Controllers\PrenominaController;
use App\Http\Controllers\IncidenciaController;
use App\Http\Controllers\ChecadorController;
use App\Http\Controllers\ChecadorSyncController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\ReclutamientoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChecadorWebhookController;

use App\Models\LaboralEmpleado;
use App\Models\FechaLaboral;

Route::get('/login', [LoginController::class, 'showForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Recibe eventos push de los checadores en modo HTTP Listening (sin auth, el dispositivo no tiene sesión)
Route::post('/webhooks/checador', [ChecadorWebhookController::class, 'receive']);

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        // Cada alta (y reingreso) crea una fila en fechas_laborales; se cuentan todas las del año, sigan activos o no
        $anio = now('America/Mexico_City')->year;
        $contratacionesAnio = FechaLaboral::whereYear('Fecha_Ingreso', $anio)->count();
        $activos = LaboralEmpleado::where('Estatus', 'ACTIVO')->count();
        $bajas = LaboralEmpleado::where('Estatus', 'BAJA')->count();

        // Sexo vive en personales y Estatus en laborales_empleado → whereHas cruza ambas
        $hombres = Personal::where('Sexo', 'Masculino')
            ->whereHas('laboral', fn ($q) => $q->where('Estatus', 'ACTIVO'))
            ->count();
        $mujeres = Personal::where('Sexo', 'Femenino')
            ->whereHas('laboral', fn ($q) => $q->where('Estatus', 'ACTIVO'))
            ->count();

        return view('menu', compact('anio', 'contratacionesAnio', 'activos', 'bajas', 'hombres', 'mujeres'));
    });

    Route::get('/test-db', function () {
        $empleados = Personal::has('laboral')->with('laboral')->take(5)->get();
        return view('test', compact('empleados'));
    });

    Route::get('/notificaciones', [EmpleadoController::class, 'notificaciones'])->name('notificaciones');

    Route::middleware('can:modules.empleados')->group(function () {
        Route::get('/empleados', [EmpleadoController::class, 'index'])->name('empleados.index');
        Route::get('/empleados/crear', [EmpleadoCrearController::class, 'create'])->name('empleados.crear');
        Route::post('/empleados', [EmpleadoCrearController::class, 'store'])->name('empleados.store');
        Route::get('/empleados/{n_empleado}', [EmpleadoController::class, 'show'])->name('empleados.show');
        Route::post('/empleados/{n_empleado}/baja', [EmpleadoBajaController::class, 'store'])->name('empleados.baja');
        Route::post('/empleados/{n_empleado}/foto', [EmpleadoFotoController::class, 'store'])->name('empleados.foto');
        Route::get('/empleados/{n_empleado}/personales/editar', [EmpleadoPersonalesController::class, 'edit'])->name('empleados.personales.edit');
        Route::put('/empleados/{n_empleado}/personales', [EmpleadoPersonalesController::class, 'update'])->name('empleados.personales.update');
        Route::get('/empleados/{n_empleado}/laborales/editar', [EmpleadoLaboralesController::class, 'edit'])->name('empleados.laborales.edit');
        Route::put('/empleados/{n_empleado}/laborales', [EmpleadoLaboralesController::class, 'update'])->name('empleados.laborales.update');

        Route::get('/empleados/{n_empleado}/documentos/ficha-nomina', [EmpleadoDocumentoController::class, 'fichaNomina'])->name('empleados.documentos.fichaNomina');
        Route::get('/empleados/{n_empleado}/documentos/folio-baja', [EmpleadoDocumentoController::class, 'folioBaja'])->name('empleados.documentos.folioBaja');
        Route::get('/empleados/{n_empleado}/documentos/carta-oferta', [EmpleadoDocumentoController::class, 'cartaOferta'])->name('empleados.documentos.cartaOferta');
        Route::get('/empleados/{n_empleado}/documentos/carta-confidencialidad', [EmpleadoDocumentoController::class, 'cartaConfidencialidad'])->name('empleados.documentos.cartaConfidencialidad');
        Route::get('/empleados/{n_empleado}/documentos/politica-puntualidad', [EmpleadoDocumentoController::class, 'politicaPuntualidad'])->name('empleados.documentos.politicaPuntualidad');
        Route::get('/empleados/{n_empleado}/contratos/determinado', [EmpleadoDocumentoController::class, 'contratoDeterminado'])->name('empleados.contratos.determinado');
        Route::get('/empleados/{n_empleado}/contratos/indeterminado', [EmpleadoDocumentoController::class, 'contratoIndeterminado'])->name('empleados.contratos.indeterminado');
        Route::get('/empleados/{n_empleado}/contratos/convenio', [EmpleadoDocumentoController::class, 'convenio'])->name('empleados.contratos.convenio');
        // Pantalla previa a descargar un contrato (port de Generador_Docs/Determinado.php, GenerarDoc.php y Convenio.php)
        Route::get('/empleados/{n_empleado}/contratos/{tipo}/generar', [EmpleadoDocumentoController::class, 'generarContrato'])->whereIn('tipo', ['determinado', 'indeterminado', 'convenio'])->name('empleados.contratos.generar');
        Route::post('/empleados/{n_empleado}/documentos', [EmpleadoDocumentoController::class, 'storeUpload'])->name('empleados.documentos.store');
        // Subir contrato firmado a un contrato específico (por ID). Port de procesar_contrato.php
        Route::post('/empleados/{n_empleado}/contratos/subir', [EmpleadoDocumentoController::class, 'subirContrato'])->name('empleados.contratos.subir');
        // Subir la entrega firmada de una asignación (uniformes/equipo) por su ID. Port de procesar_asignaciones.php
        Route::post('/empleados/{n_empleado}/asignaciones/subir', [EmpleadoDocumentoController::class, 'subirAsignacion'])->name('empleados.asignaciones.subir');
        Route::post('/empleados/{n_empleado}/documentos-personales', [EmpleadoDocumentoController::class, 'subirPersonal'])->name('empleados.documentos.subirPersonal');
        Route::post('/empleados/{n_empleado}/documentos-laborales', [EmpleadoDocumentoController::class, 'subirLaboral'])->name('empleados.documentos.subirLaboral');
        // Borrar el archivo de un documento del expediente (port de Mas_Documentos/ y Doc_Laborales/borrar_documento.php)
        Route::delete('/empleados/{n_empleado}/documentos-personales/{id}', [EmpleadoDocumentoController::class, 'borrarPersonal'])->name('empleados.documentos.borrarPersonal');
        Route::delete('/empleados/{n_empleado}/documentos-laborales/{id}', [EmpleadoDocumentoController::class, 'borrarLaboral'])->name('empleados.documentos.borrarLaboral');
        // Subir documento de baja (port de Doc_BAJA/Subir_Documento.php)
        Route::post('/empleados/{n_empleado}/documentos-baja', [EmpleadoDocumentoController::class, 'subirBaja'])->name('empleados.documentos.subirBaja');
    });

    Route::middleware('can:modules.altas_imss')->group(function () {
        Route::get('/altas-imss', [AltaBajaImssController::class, 'index'])->name('altas-imss.index');
        Route::post('/altas-imss/{n_empleado}/fecha-alta', [AltaBajaImssController::class, 'actualizarFechaAlta'])->name('altas-imss.fechaAlta');
        Route::post('/altas-imss/{n_empleado}/fecha-baja', [AltaBajaImssController::class, 'actualizarFechaBaja'])->name('altas-imss.fechaBaja');
        Route::post('/altas-imss/{n_empleado}/documento', [AltaBajaImssController::class, 'subirDocumento'])->name('altas-imss.documento');
    });

    Route::middleware('can:modules.inventario')->group(function () {
        // Inventario: en el legacy es RH/Inventario.php (solo Admin y RH). Aún no se migra, se muestra la página de mantenimiento
        Route::view('/inventario', 'mantenimiento', ['seccion' => 'Inventario'])->name('inventario');
    });

    Route::middleware('can:actions.incapacidades_subir')->group(function () {
        // Subir el documento de una incapacidad por su ID. Port de procesar_incapacidad.php
        // Va en este grupo porque en el legacy solo Admin y RH ven el botón de subir (Nominas no)
        Route::post('/empleados/{n_empleado}/incapacidades/subir', [EmpleadoDocumentoController::class, 'subirIncapacidad'])->name('empleados.incapacidades.subir');
    });

    Route::middleware('can:modules.razones_sociales')->group(function () {
        Route::resource('razones-sociales', RazonSocialController::class);
    });

    Route::middleware('can:modules.puestos')->group(function () {
        Route::resource('puestos', PuestoController::class)->except(['create', 'edit', 'show']);
        Route::get('/organigrama', [PuestoController::class, 'organigrama'])->name('organigrama.index');
        // Organigrama: empleados ACTIVOS de un puesto (JSON). Se pide con fetch al dar clic en el puesto
        Route::get('/organigrama/puestos/{puesto}/empleados', [PuestoController::class, 'empleadosPorPuesto'])
            ->whereNumber('puesto')->name('organigrama.puestos.empleados');
        // Submódulo Responsables OCULTO (12-09, pedido del usuario): ya no es visible para nadie, ni en el
        // menú ni escribiendo /responsables (da 404). La TABLA responsables se sigue usando (campo
        // "Responsable" del modal de usuarios y el legacy). Para regresarlo: quitar el comentario de abajo
        // y el del enlace en layouts/app.blade.php. El controlador y la vista se quedan sin tocar.
        // Route::resource('responsables', ResponsableController::class);
        Route::resource('ubicaciones', UbicacionController::class);
        Route::get('/api/puestos/subdepartamentos', [PuestoController::class, 'apiSubdepartamentos'])->name('api.puestos.subdepartamentos');
        Route::get('/api/puestos/empleados', [PuestoController::class, 'apiEmpleados'])->name('api.puestos.empleados');
    });

    Route::middleware('can:modules.reportes')->group(function () {
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/ingresos-renuncias', [ReporteController::class, 'ingresosRenuncias'])->name('reportes.ingresosRenuncias');
        Route::match(['get', 'post'], '/reportes/exportar', [ReporteController::class, 'exportar'])->name('reportes.exportar');
        Route::post('/reportes/exportar/excel', [ReporteController::class, 'exportarExcel'])->name('reportes.exportarExcel');
        Route::resource('estimados', EstimadoController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('can:modules.diario')->group(function () {
        Route::get('/diario', [DiarioController::class, 'index'])->name('diario.index');
        Route::get('/diario/eventos-feed', [DiarioController::class, 'getEventosFeed'])->name('diario.eventos-feed');
        Route::get('/diario/dia-info', [DiarioController::class, 'getDiaInfo'])->name('diario.dia-info');
        Route::post('/diario/evaluacion/{id}/realizar', [DiarioController::class, 'realizarEvaluacion'])->name('diario.evaluacion.realizar');
    });

    Route::middleware('can:modules.vacaciones')->group(function () {
        Route::get('/vacaciones', [VacacionController::class, 'index'])->name('vacaciones.index');
        Route::get('/vacaciones/empleado/{n_empleado}/historial', [VacacionController::class, 'historialEmpleado'])
            ->whereNumber('n_empleado')->name('vacaciones.historial');
        // Paso 1 (Jefe directo), rechazo y check de nóminas: la autorización fina se valida en VacacionController
        Route::post('/vacaciones/{id}/vobo-jefe', [VacacionController::class, 'voboJefe'])->name('vacaciones.voboJefe');
        Route::post('/vacaciones/{id}/rechazar', [VacacionController::class, 'rechazar'])->name('vacaciones.rechazar');
        Route::post('/vacaciones/{id}/nomina', [VacacionController::class, 'toggleNomina'])->name('vacaciones.nomina');
    });

    Route::middleware('can:actions.vacaciones_solicitar')->group(function () {
        Route::post('/vacaciones', [VacacionController::class, 'store'])->name('vacaciones.store');
    });

    Route::middleware('can:actions.vacaciones_aprobar')->group(function () {
        // Paso 2 (visto bueno final de RH / Admin) y ajuste manual de saldos de vacaciones
        Route::post('/vacaciones/{id}/aprobar', [VacacionController::class, 'aprobar'])->name('vacaciones.aprobar');
        Route::post('/vacaciones/empleado/{n_empleado}/dias', [VacacionController::class, 'ajustarDias'])
            ->whereNumber('n_empleado')->name('vacaciones.ajustarDias');
    });

    Route::middleware('can:modules.incapacidades')->group(function () {
        Route::get('/incapacidades', [IncapacidadController::class, 'index'])->name('incapacidades.index');
        Route::get('/incapacidades/empleado/{n_empleado}/historial', [IncapacidadController::class, 'historialEmpleado'])
            ->whereNumber('n_empleado')->name('incapacidades.historial');
        Route::post('/incapacidades/{id}/vobo-jefe', [IncapacidadController::class, 'voboJefe'])->name('incapacidades.voboJefe');
        Route::post('/incapacidades/{id}/rechazar', [IncapacidadController::class, 'rechazar'])->name('incapacidades.rechazar');
        Route::post('/incapacidades/{id}/nomina', [IncapacidadController::class, 'toggleNomina'])->name('incapacidades.nomina');
        // Fases (12-17): detalle del caso (inicio + extensiones + documentos). Solo lectura
        Route::get('/incapacidades/{id}/caso', [IncapacidadController::class, 'caso'])
            ->whereNumber('id')->name('incapacidades.caso');
    });

    Route::middleware('can:actions.incapacidades_solicitar')->group(function () {
        Route::post('/incapacidades', [IncapacidadController::class, 'store'])->name('incapacidades.store');
        // Fases (12-17): RH y jefe directo (su gente) extienden y suben documentos (ST-7, ST-2, certificados)
        Route::post('/incapacidades/{id}/extender', [IncapacidadController::class, 'extender'])
            ->whereNumber('id')->name('incapacidades.extender');
        Route::post('/incapacidades/{id}/documentos', [IncapacidadController::class, 'subirDocumento'])
            ->whereNumber('id')->name('incapacidades.documentos');
    });

    Route::middleware('can:actions.incapacidades_aprobar')->group(function () {
        // Fases (12-17): FINALIZAR (alta) solo RH / Admin — decisión del usuario, porque recorta días que afectan nómina
        Route::post('/incapacidades/{id}/finalizar', [IncapacidadController::class, 'finalizar'])
            ->whereNumber('id')->name('incapacidades.finalizar');
        Route::post('/incapacidades/{id}/aprobar', [IncapacidadController::class, 'aprobar'])->name('incapacidades.aprobar');
    });

    Route::middleware('can:modules.horas_extras')->group(function () {
        Route::get('/horas-extras', [HoraExtraController::class, 'index'])->name('horas-extras.index');
        Route::get('/horas-extras/empleado/{n_empleado}/historial', [HoraExtraController::class, 'historialEmpleado'])
            ->whereNumber('n_empleado')->name('horas-extras.historial');
        Route::post('/horas-extras/{id}/vobo-jefe', [HoraExtraController::class, 'voboJefe'])->name('horas-extras.voboJefe');
        Route::post('/horas-extras/{id}/rechazar', [HoraExtraController::class, 'rechazar'])->name('horas-extras.rechazar');
        Route::post('/horas-extras/{id}/nomina', [HoraExtraController::class, 'toggleNomina'])->name('horas-extras.nomina');
    });

    Route::middleware('can:actions.horas_extras_solicitar')->group(function () {
        Route::post('/horas-extras', [HoraExtraController::class, 'store'])->name('horas-extras.store');
    });

    Route::middleware('can:actions.horas_extras_aprobar')->group(function () {
        Route::post('/horas-extras/{id}/aprobar', [HoraExtraController::class, 'aprobar'])->name('horas-extras.aprobar');
    });

    Route::middleware('can:modules.prenomina')->group(function () {
        Route::get('/prenomina', [PrenominaController::class, 'index'])->name('prenomina.index');
        Route::get('/prenomina/eventos', [PrenominaController::class, 'eventos'])->name('prenomina.eventos');
        Route::get('/prenomina/{id}/detalle', [PrenominaController::class, 'detalle'])->whereNumber('id')->name('prenomina.detalle');
        Route::get('/prenomina/{id}/incidencias', [PrenominaController::class, 'incidenciasData'])->whereNumber('id')->name('prenomina.incidencias');
        Route::get('/prenomina/{id}', [PrenominaController::class, 'show'])->whereNumber('id')->name('prenomina.show');
        Route::get('/prenomina/{id}/adjuntos/{adjuntoId}/descargar', [PrenominaController::class, 'descargarAdjunto'])
            ->whereNumber('id')->whereNumber('adjuntoId')->name('prenomina.adjuntos.descargar');
        Route::get('/prenomina/{id}/adjuntos/{adjuntoId}/ver', [PrenominaController::class, 'verAdjunto'])
            ->whereNumber('id')->whereNumber('adjuntoId')->name('prenomina.adjuntos.ver');
        Route::get('/prenomina/{id}/adjuntos/{adjuntoId}/preview-excel', [PrenominaController::class, 'previewExcel'])
            ->whereNumber('id')->whereNumber('adjuntoId')->name('prenomina.adjuntos.previewExcel');
    });

    Route::middleware('can:actions.prenomina_gestionar')->group(function () {
        Route::post('/prenomina', [PrenominaController::class, 'store'])->name('prenomina.store');
        Route::put('/prenomina/{id}', [PrenominaController::class, 'update'])->whereNumber('id')->name('prenomina.update');
        Route::delete('/prenomina/{id}', [PrenominaController::class, 'destroy'])->whereNumber('id')->name('prenomina.destroy');
        Route::post('/prenomina/{id}/vobo-rh', [PrenominaController::class, 'voboRh'])->whereNumber('id')->name('prenomina.voboRh');
    });

    Route::middleware('can:actions.prenomina_participar')->group(function () {
        Route::post('/prenomina/{id}/adjuntos', [PrenominaController::class, 'subirAdjunto'])->whereNumber('id')->name('prenomina.adjuntos.subir');
        Route::delete('/prenomina/{id}/adjuntos/{adjuntoId}', [PrenominaController::class, 'eliminarAdjunto'])
            ->whereNumber('id')->whereNumber('adjuntoId')->name('prenomina.adjuntos.eliminar');
        Route::post('/prenomina/{id}/mensajes', [PrenominaController::class, 'enviarMensaje'])->whereNumber('id')->name('prenomina.mensajes.enviar');
        Route::post('/prenomina/{id}/correcciones/{mensajeId}/resolver', [PrenominaController::class, 'resolverCorreccion'])
            ->whereNumber('id')->whereNumber('mensajeId')->name('prenomina.correcciones.resolver');
        Route::post('/prenomina/{id}/vobo-nomina', [PrenominaController::class, 'voboNomina'])->whereNumber('id')->name('prenomina.voboNomina');
        Route::post('/prenomina/{id}/checklist', [PrenominaController::class, 'actualizarChecklist'])->whereNumber('id')->name('prenomina.checklist');
    });

    Route::middleware('can:actions.incidencias_editar')->group(function () {
        Route::post('/prenomina/{id}/celda', [PrenominaController::class, 'actualizarCelda'])->whereNumber('id')->name('prenomina.celda');
    });

    Route::middleware('can:modules.incidencias')->group(function () {
        // Incidencias
        Route::get('/incidencias', [IncidenciaController::class, 'index'])->name('incidencias.index');
        Route::get('/incidencias/reportes', [IncidenciaController::class, 'reportesVista'])->name('incidencias.reportes');
        Route::get('/incidencias/biometrico', [IncidenciaController::class, 'consultarBiometrico'])->name('incidencias.biometrico');
        Route::post('/incidencias/sincronizar-matriz', [IncidenciaController::class, 'sincronizarMatrizHikCentral'])->name('incidencias.sincronizarMatriz');
        Route::get('/incidencias/reporte-sin-checar', [IncidenciaController::class, 'reporteSinChecar'])->name('incidencias.reporteSinChecar');
        Route::get('/incidencias/reporte-puntualidad', [IncidenciaController::class, 'reportePuntualidad'])->name('incidencias.reportePuntualidad');
    });

    Route::middleware('can:actions.incidencias_solicitar')->group(function () {
        // Enviar una solicitud de cambio/justificación de incidencia (siempre queda PENDIENTE hasta visto bueno de RH/Admin)
        Route::post('/incidencias/guardar', [IncidenciaController::class, 'guardarIncidencia'])->name('incidencias.guardar');
    });

    Route::middleware('can:actions.incidencias_aprobar')->group(function () {
        // Solo RH / Admin (permiso actions.incidencias_aprobar) pueden aprobar o rechazar solicitudes de incidencias
        Route::post('/incidencias/solicitudes/{id}/aprobar', [IncidenciaController::class, 'aprobarSolicitud'])->name('incidencias.solicitudes.aprobar');
        Route::post('/incidencias/solicitudes/{id}/rechazar', [IncidenciaController::class, 'rechazarSolicitud'])->name('incidencias.solicitudes.rechazar');
    });

    Route::middleware('can:actions.incidencias_editar')->group(function () {
        // Auto-guardado del checador, códigos directos de RH (PCS/PSS/SUSP/FEST/INC INT), desactivar incidencias y descarga de Prenómina (.xlsx)
        Route::post('/incidencias/auto-guardar-lote', [IncidenciaController::class, 'autoGuardarLote'])->name('incidencias.autoGuardarLote');
        Route::post('/incidencias/aplicar-directo', [IncidenciaController::class, 'aplicarIncidenciaDirecta'])->name('incidencias.aplicarDirecto');
        Route::get('/incidencias/exportar-prenomina', [IncidenciaController::class, 'exportarPrenomina'])->name('incidencias.exportarPrenomina');
        Route::post('/incidencias/{id}/desactivar', [IncidenciaController::class, 'desactivarIncidencia'])->name('incidencias.desactivar');
    });

    Route::middleware('can:modules.checadores')->group(function () {
        // Configurar Checadores (ISAPI/Push) deshabilitado: ahora se administra desde HikCentral.
        // Route::resource('checadores', ChecadorController::class)->except(['create', 'show', 'edit']);
        // Route::post('/checadores/{id}/push/activar', [ChecadorController::class, 'activarPush'])->name('checadores.push.activar');
        // Route::post('/checadores/{id}/push/desactivar', [ChecadorController::class, 'desactivarPush'])->name('checadores.push.desactivar');
        // Route::post('/checadores-push/activar-todos', [ChecadorController::class, 'activarPushTodos'])->name('checadores.push.activarTodos');
        // Route::post('/checadores-push/desactivar-todos', [ChecadorController::class, 'desactivarPushTodos'])->name('checadores.push.desactivarTodos');
        // Route::get('/checadores-push/actividad', [ChecadorWebhookController::class, 'actividadReciente'])->name('checadores.push.actividad');

        Route::get('/checadores-lector', [ChecadorController::class, 'lector'])->name('checadores.lector');
        Route::get('/checadores-lector/datos', [ChecadorController::class, 'leerEventosRaw'])->name('checadores.lector.datos');

        // Comparador y conciliador de empleados BD Local vs HikCentral
        Route::get('/checadores-hikcentral', [ChecadorSyncController::class, 'index'])->name('checadores.hikcentral.index');
        Route::get('/checadores-hikcentral/datos', [ChecadorSyncController::class, 'datos'])->name('checadores.hikcentral.datos');
        Route::get('/checadores-hikcentral/foto', [ChecadorSyncController::class, 'hikcentralPhoto'])->name('checadores.hikcentral.foto');
        Route::post('/checadores-hikcentral/aplicar-a-local', [ChecadorSyncController::class, 'aplicarALocal'])->name('checadores.hikcentral.aplicarLocal');
        Route::post('/checadores-hikcentral/aplicar-a-hikcentral', [ChecadorSyncController::class, 'aplicarAHikcentral'])->name('checadores.hikcentral.aplicarHikcentral');
    });

    Route::middleware('can:modules.reclutamiento')->group(function () {
        // Reclutamiento
        Route::get('/reclutamiento', [ReclutamientoController::class, 'index'])->name('reclutamiento.index');
        Route::post('/reclutamiento', [ReclutamientoController::class, 'store'])->name('reclutamiento.store');
        Route::post('/reclutamiento/{id}', [ReclutamientoController::class, 'update'])->name('reclutamiento.update');
        Route::get('/reclutamiento/{id}/historial', [ReclutamientoController::class, 'historial'])->name('reclutamiento.historial');
    });

    Route::middleware('can:modules.historial')->group(function () {
        // Historial de Cambios
        Route::get('/historial', [HistorialController::class, 'index'])->name('historial.index');
    });

    Route::middleware('can:modules.usuarios')->group(function () {
        Route::resource('usuarios', UsuarioController::class)->only(['index', 'store', 'update']);
    });

    Route::middleware('can:modules.roles')->group(function () {
        // Roles y permisos
        Route::resource('roles', RolController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::put('/roles/{role}/permisos', [RolController::class, 'permisos'])->name('roles.permisos');
        Route::post('/roles/{role}/duplicar', [RolController::class, 'duplicate'])->name('roles.duplicate');
    });

});


