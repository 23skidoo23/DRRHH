<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Incidencia;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Models\Vacacion;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VacacionController extends Controller
{
    use ValidaTipoPago;

    /**
     * Bandeja principal de solicitudes de vacaciones y creación de nuevas solicitudes.
     */
    public function index(): View
    {
        $hoyMx = now('America/Mexico_City')->toDateString();
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        // Empleados activos con sus días disponibles y días laborales (para cálculo automático en el modal)
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        $empleadosQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0);

        if ($empleadosPermitidos !== null) {
            $empleadosQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }

        $enVacacionesHoySet = Vacacion::where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$hoyMx])
            ->pluck('N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->flip();

        $pendientesPorEmp = Vacacion::where('Estatus', Vacacion::ESTATUS_PENDIENTE)
            ->get(['N_Empleado', 'VoBo_Jefe_Fecha'])
            ->groupBy(fn ($v) => (int) $v->N_Empleado);

        $empleadosActivos = $empleadosQuery->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'laborales_empleado.Tipo_Pago', // filtro y candado por tipo de pago (12-15)
                'laborales_empleado.Nomeclatura',
                'laborales_empleado.Jefe_Directo_ID',
                'laborales_empleado.Dias_Vacaciones_Iniciales',
                'laborales_empleado.Dias_Vacaciones_Disponibles',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
                'puestos.SubDepartamento',
            ])
            ->orderBy('personales.Nombre_Completo')
            ->get()
            ->map(function ($emp) use ($diasLaboralesMap, $enVacacionesHoySet, $pendientesPorEmp) {
                $dias = AsistenciaHelper::diasLaboralesDe($emp->N_Empleado, $diasLaboralesMap);
                $nEmp = (int) $emp->N_Empleado;
                $tieneJefe = !empty($emp->Jefe_Directo_ID);

                $pendJefe = 0;
                $pendRh = 0;
                foreach (($pendientesPorEmp->get($nEmp) ?? []) as $p) {
                    if ($tieneJefe && $p->VoBo_Jefe_Fecha === null) {
                        $pendJefe++;
                    } else {
                        $pendRh++;
                    }
                }

                return [
                    'n_empleado'        => $nEmp,
                    'nombre'            => $emp->Nombre_Completo,
                    'puesto'            => $emp->Nombre_Puesto ?: '—',
                    'departamento'      => $emp->Departamento ?: '—',
                    'subdepartamento'   => $emp->SubDepartamento ?: '—',
                    'sucursal'          => $emp->Fisica ?: '—',
                    'tipo_pago'         => $emp->Tipo_Pago ?: '—', // '—' = sin capturar
                    'razon_social'      => $emp->Nomeclatura ?: '—',
                    'iniciales'         => (int) ($emp->Dias_Vacaciones_Iniciales ?? 0),
                    'disponibles'       => (int) ($emp->Dias_Vacaciones_Disponibles ?? 0),
                    'dias_laborales'    => $dias,
                    'etiqueta_dias'     => AsistenciaHelper::etiquetaDias($dias),
                    'en_vacaciones_hoy' => isset($enVacacionesHoySet[$nEmp]),
                    'pendientes_jefe'   => $pendJefe,
                    'pendientes_rh'     => $pendRh,
                ];
            })
            ->values();

        $sucursalesList = $empleadosActivos->pluck('sucursal')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        $departamentosList = $empleadosActivos->pluck('departamento')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        $subdepartamentosList = $empleadosActivos->pluck('subdepartamento')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        $puestosList = $empleadosActivos->pluck('puesto')
            ->filter(fn ($s) => $s && $s !== '—')
            ->unique()->sort()->values();

        // Solicitudes ordenadas: PENDIENTE primero, luego más recientes por ID
        $solicitudesQuery = Vacacion::with(['personal.laboral.puesto', 'personal.laboral.jefeDirecto', 'solicitanteUsuario']);
        if ($empleadosPermitidos !== null) {
            $solicitudesQuery->whereIn('N_Empleado', $empleadosPermitidos);
        }
        $solicitudes = $solicitudesQuery
            ->orderByRaw("CASE WHEN Estatus = 'PENDIENTE' THEN 0 WHEN Estatus = 'APROBADO' THEN 1 ELSE 2 END")
            ->orderByDesc('ID')
            ->limit(500)
            ->get();

        $baseKpi = fn () => Vacacion::when(
            $empleadosPermitidos !== null,
            fn ($q) => $q->whereIn('N_Empleado', $empleadosPermitidos)
        );

        $kpis = [
            'pendientes'        => $baseKpi()->where('Estatus', Vacacion::ESTATUS_PENDIENTE)->count(),
            'aprobadas'         => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)->count(),
            'rechazadas'        => $baseKpi()->where('Estatus', Vacacion::ESTATUS_RECHAZADO)->count(),
            'pendientes_nomina' => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)
                ->where(fn ($q) => $q->whereNull('Subido_Nomina')->orWhere('Subido_Nomina', 0))
                ->count(),
            'en_vacaciones_hoy' => $baseKpi()->where('Estatus', Vacacion::ESTATUS_APROBADO)
                ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$hoyMx])
                ->count(),
        ];

        return view('vacaciones.index', compact(
            'empleadosActivos',
            'sucursalesList',
            'departamentosList',
            'subdepartamentosList',
            'puestosList',
            'solicitudes',
            'kpis',
            'hoyMx'
        ));
    }

    /**
     * Crea una nueva solicitud de vacaciones en estatus PENDIENTE (mismo flujo para todos los roles).
     * El saldo real del empleado NO se descuenta hasta que RH o Admin la apruebe.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'n_empleado'    => ['required', 'integer'],
            'fecha_inicial' => ['required', 'date'],
            'fecha_final'   => ['required', 'date', 'after_or_equal:fecha_inicial'],
            'tomadas'       => ['required', 'integer', 'min:1', 'max:365'],
            'concepto'      => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'n_empleado.required'        => 'Selecciona un empleado.',
            'fecha_inicial.required'     => 'Selecciona la fecha inicial.',
            'fecha_final.required'       => 'Selecciona la fecha final.',
            'fecha_final.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            'tomadas.min'                => 'Debe descontar al menos 1 día de vacaciones.',
            'concepto.required'          => 'Ingresa un concepto o motivo para la solicitud.',
            'concepto.min'               => 'El concepto debe tener al menos 3 caracteres.',
        ]);

        $nEmpleado    = (int) $validated['n_empleado'];

        // Candado por tipo de pago (12-15): no se solicita para empleados de otro grupo
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }
        $fechaInicial = $validated['fecha_inicial'];
        $fechaFinal   = $validated['fecha_final'];
        $tomadas      = (int) $validated['tomadas'];

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo puedes solicitar vacaciones para empleados de los cuales eres jefe directo.',
            ], 403);
        }

        $laboral = LaboralEmpleado::where('N_Empleado', $nEmpleado)->first();
        if (!$laboral) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontraron datos laborales para el empleado #{$nEmpleado}.",
            ], 404);
        }

        // Evitar traslapes con vacaciones ya aprobadas o pendientes del mismo empleado
        $traslape = Vacacion::where('N_Empleado', $nEmpleado)
            ->whereIn('Estatus', [Vacacion::ESTATUS_PENDIENTE, Vacacion::ESTATUS_APROBADO])
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$fechaInicial, $fechaFinal])
            ->first();

        if ($traslape) {
            $fi = Carbon::parse($traslape->Fecha_Inicial)->format('d/m/Y');
            $ff = Carbon::parse($traslape->Fecha_Final)->format('d/m/Y');

            return response()->json([
                'success' => false,
                'error'   => "El empleado ya tiene una solicitud {$traslape->Estatus} que se empalma con esas fechas ({$fi} al {$ff}).",
            ], 422);
        }

        $disponibles = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
        $saldoProyectado = $disponibles - $tomadas;
        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');

        // Todas las solicitudes inician en Paso 1 sin VoBo previo (el Jefe Directo debe aprobar explícitamente igual que RH)
        $jefeDirectoId = $laboral->Jefe_Directo_ID ? (int) $laboral->Jefe_Directo_ID : null;

        $vacacion = Vacacion::create([
            'N_Empleado'       => $nEmpleado,
            'Concepto'         => trim($validated['concepto']),
            'Estatus'          => Vacacion::ESTATUS_PENDIENTE,
            'Fecha_Inicial'    => $fechaInicial,
            'Fecha_Final'      => $fechaFinal,
            'Tomadas'          => $tomadas,
            'Saldo'            => $saldoProyectado,
            'Solicitante'      => (string) ($user?->ID ?? '0'),
            'Fecha_Solicitud'  => $ahoraMx,
            'VoBo_Jefe_Por'    => null,
            'VoBo_Jefe_Nombre' => null,
            'VoBo_Jefe_Fecha'  => null,
        ]);

        $mensaje = $jefeDirectoId !== null
            ? 'Solicitud enviada. Primero requiere el visto bueno del Jefe Directo y después la aprobación final de RH.'
            : 'Solicitud enviada. Queda pendiente de visto bueno por RH.';

        return response()->json([
            'success'  => true,
            'message'  => $mensaje,
            'vacacion' => $vacacion,
        ]);
    }

    /**
     * Paso 1: Visto bueno del Jefe Directo del empleado (pasa la solicitud a revisión de RH).
     */
    public function voboJefe(Request $request, int $id): JsonResponse
    {
        $vacacion = Vacacion::with('personal.laboral.jefeDirecto')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        if ($vacacion->VoBo_Jefe_Fecha !== null) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya cuenta con el visto bueno del Jefe Directo.'], 422);
        }

        $user = auth()->user();
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;

        if ($jefeDirectoId === null || !$user || (int) $user->ID !== $jefeDirectoId) {
            $nombreJefe = $vacacion->personal?->laboral?->jefeDirecto?->Nombre ?: 'el jefe directo asignado';

            return response()->json([
                'success' => false,
                'error'   => "Solo {$nombreJefe} puede otorgar el visto bueno de Jefe Directo para este empleado.",
            ], 403);
        }

        $ahoraMx = now('America/Mexico_City');
        $nombreRevisor = $user->Nombre ?: ($user->Username ?: 'Jefe Directo');

        $vacacion->update([
            'VoBo_Jefe_Por'    => $user->ID,
            'VoBo_Jefe_Nombre' => $nombreRevisor,
            'VoBo_Jefe_Fecha'  => $ahoraMx,
        ]);

        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => "VoBo de Jefe Directo otorgado para vacaciones ({$fi} al {$ff}, {$vacacion->Tomadas} día(s)). Pendiente de aprobación final de RH.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Visto bueno de Jefe Directo registrado. Ahora queda lista para aprobación final de RH.',
        ]);
    }

    /**
     * Paso 2: Aprueba finalmente una solicitud pendiente, descuenta los días disponibles y registra en bitácora (solo RH / Admin).
     */
    public function aprobar(Request $request, int $id): JsonResponse
    {
        $vacacion = Vacacion::with('personal.laboral.jefeDirecto')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        // Si el empleado tiene Jefe Directo asignado, primero debe existir su VoBo
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;
        if ($jefeDirectoId !== null && $vacacion->VoBo_Jefe_Fecha === null) {
            $nombreJefe = $vacacion->personal?->laboral?->jefeDirecto?->Nombre ?: 'el Jefe Directo';

            return response()->json([
                'success' => false,
                'error'   => "Primero se requiere el visto bueno de {$nombreJefe} (Jefe Directo) antes de que RH pueda aprobar esta solicitud.",
            ], 422);
        }

        // Verificar que no exista otra solicitud APROBADA traslapada
        $traslape = Vacacion::where('N_Empleado', $vacacion->N_Empleado)
            ->where('ID', '!=', $vacacion->ID)
            ->where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$vacacion->Fecha_Inicial, $vacacion->Fecha_Final])
            ->exists();

        if ($traslape) {
            return response()->json([
                'success' => false,
                'error'   => 'No se puede aprobar porque el empleado ya tiene vacaciones aprobadas en esas fechas.',
            ], 422);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');
        $nuevoSaldo = 0;

        DB::transaction(function () use ($vacacion, $user, $ahoraMx, &$nuevoSaldo) {
            $laboral = LaboralEmpleado::where('N_Empleado', $vacacion->N_Empleado)
                ->lockForUpdate()
                ->first();

            $disponiblesActual = (int) ($laboral?->Dias_Vacaciones_Disponibles ?? 0);
            $nuevoSaldo = $disponiblesActual - (int) $vacacion->Tomadas;

            if ($laboral) {
                $laboral->update([
                    'Dias_Vacaciones_Disponibles' => $nuevoSaldo,
                ]);
            }

            $vacacion->update([
                'Estatus'         => Vacacion::ESTATUS_APROBADO,
                'Saldo'           => $nuevoSaldo,
                'Revisado_Por'    => $user?->ID,
                'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
                'Fecha_Revision'  => $ahoraMx,
            ]);

            // Desactivar faltas automáticas previas en ese rango para que no contaminen Historial/Reportes
            Incidencia::where('N_Empleado', $vacacion->N_Empleado)
                ->whereBetween('Fecha', [$vacacion->Fecha_Inicial, $vacacion->Fecha_Final])
                ->where('Incidencia_Activa', 1)
                ->where('Tipo_Incidencia', 'Falta')
                ->update(['Incidencia_Activa' => 0]);

            $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
            $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

            HistorialCambio::create([
                'Usuario_ID' => $user?->ID,
                'N_Empleado' => $vacacion->N_Empleado,
                'Cambio'     => "Vacaciones aprobadas ({$fi} al {$ff}, {$vacacion->Tomadas} día(s)). Saldo restante: {$nuevoSaldo}.",
                'Fecha_Hora' => $ahoraMx,
            ]);
        });

        return response()->json([
            'success'     => true,
            'message'     => "Vacaciones aprobadas y aplicadas. Saldo disponible actualizado a {$nuevoSaldo} día(s).",
            'nuevo_saldo' => $nuevoSaldo,
        ]);
    }

    /**
     * Rechaza una solicitud pendiente sin descontar días del saldo (Jefe Directo en Paso 1 o RH / Admin).
     */
    public function rechazar(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motivo_rechazo' => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'motivo_rechazo.required' => 'Ingresa el motivo del rechazo.',
            'motivo_rechazo.min'      => 'El motivo del rechazo debe tener al menos 4 caracteres.',
        ]);

        $vacacion = Vacacion::with('personal.laboral')->find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();
        $puedeAprobarRh = (bool) $user?->can('actions.vacaciones_aprobar');
        $jefeDirectoId = $vacacion->personal?->laboral?->Jefe_Directo_ID
            ? (int) $vacacion->personal->laboral->Jefe_Directo_ID
            : null;
        $esSuJefeEnPaso1 = $jefeDirectoId !== null && $user && (int) $user->ID === $jefeDirectoId && $vacacion->VoBo_Jefe_Fecha === null;

        if (!$puedeAprobarRh && !$esSuJefeEnPaso1) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para rechazar esta solicitud en su etapa actual.',
            ], 403);
        }
        $ahoraMx = now('America/Mexico_City');
        $motivo = trim($validated['motivo_rechazo']);

        $vacacion->update([
            'Estatus'         => Vacacion::ESTATUS_RECHAZADO,
            'Motivo_Rechazo'  => $motivo,
            'Revisado_Por'    => $user?->ID,
            'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Fecha_Revision'  => $ahoraMx,
        ]);

        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => "Solicitud de vacaciones rechazada ({$fi} al {$ff}). Motivo: {$motivo}",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones rechazada. El saldo del empleado no fue modificado.',
        ]);
    }

    /**
     * Marca o desmarca si una solicitud APROBADA ya fue capturada en el sistema de nóminas (Admin / RH / Nóminas).
     */
    public function toggleNomina(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'subido' => ['required', 'boolean'],
        ]);

        $user = auth()->user();
        $puedeGestionarNomina = $user && (
            in_array($user->Rol, ['Admin', 'RH', 'Nominas'], true)
            || $user->can('actions.vacaciones_aprobar')
        );

        if (!$puedeGestionarNomina) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo Admin, RH o Nóminas pueden actualizar el estatus en el sistema de nóminas.',
            ], 403);
        }

        $vacacion = Vacacion::find($id);
        if (!$vacacion) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($vacacion->N_Empleado)) {
            return $bloqueo;
        }

        if ($vacacion->Estatus !== Vacacion::ESTATUS_APROBADO) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo las vacaciones aprobadas por Jefe Directo y RH pueden marcarse como subidas a nóminas.',
            ], 422);
        }

        $subido = (bool) $validated['subido'];
        $ahoraMx = now('America/Mexico_City');
        $nombreUsuario = $user->Nombre ?: ($user->Username ?: 'Usuario');

        $vacacion->update([
            'Subido_Nomina' => $subido,
            'Nomina_Por'    => $subido ? $user->ID : null,
            'Nomina_Nombre' => $subido ? $nombreUsuario : null,
            'Nomina_Fecha'  => $subido ? $ahoraMx : null,
        ]);

        $fi = Carbon::parse($vacacion->Fecha_Inicial)->format('d/m/Y');
        $ff = Carbon::parse($vacacion->Fecha_Final)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $vacacion->N_Empleado,
            'Cambio'     => $subido
                ? "Vacaciones ({$fi} al {$ff}) marcadas como subidas al sistema de nóminas."
                : "Vacaciones ({$fi} al {$ff}) marcadas como pendientes de subir al sistema de nóminas.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success'       => true,
            'subido_nomina' => $subido,
            'nomina_nombre' => $subido ? $nombreUsuario : null,
            'nomina_fecha'  => $subido ? $ahoraMx->format('d/m/Y H:i') : null,
            'message'       => $subido
                ? 'Marcado como subido al sistema de nóminas.'
                : 'Marcado como pendiente en nóminas.',
        ]);
    }

    /**
     * Devuelve el historial completo de vacaciones de un empleado (para el modal al hacer clic en su fila).
     */
    public function historialEmpleado(int $nEmpleado): JsonResponse
    {
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para ver el historial de este empleado.',
            ], 403);
        }

        $personal = Personal::with(['laboral.puesto', 'laboral.jefeDirecto'])
            ->where('N_Empleado', $nEmpleado)
            ->first();

        if (!$personal) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontró el empleado #{$nEmpleado}.",
            ], 404);
        }

        $registros = Vacacion::with('solicitanteUsuario')
            ->where('N_Empleado', $nEmpleado)
            ->orderByDesc('Fecha_Inicial')
            ->orderByDesc('ID')
            ->get();

        $totalTomadasAprobadas = (int) $registros
            ->where('Estatus', Vacacion::ESTATUS_APROBADO)
            ->sum('Tomadas');

        $historial = $registros->map(function (Vacacion $vac) {
            return [
                'id'               => $vac->ID,
                'fecha_inicial'    => $vac->Fecha_Inicial ? Carbon::parse($vac->Fecha_Inicial)->format('d/m/Y') : '—',
                'fecha_final'      => $vac->Fecha_Final ? Carbon::parse($vac->Fecha_Final)->format('d/m/Y') : '—',
                'tomadas'          => (int) $vac->Tomadas,
                'saldo'            => (int) $vac->Saldo,
                'concepto'         => $vac->Concepto ?: '—',
                'estatus'          => strtoupper((string) ($vac->Estatus ?: 'PENDIENTE')),
                'solicitante'      => $vac->solicitanteUsuario?->Nombre ?: ($vac->solicitanteUsuario?->Username ?: ($vac->Solicitante ? 'Usuario #' . $vac->Solicitante : '—')),
                'fecha_solicitud'  => $vac->Fecha_Solicitud ? $vac->Fecha_Solicitud->format('d/m/Y H:i') : '',
                'vobo_jefe_nombre' => $vac->VoBo_Jefe_Nombre ?: '',
                'vobo_jefe_fecha'  => $vac->VoBo_Jefe_Fecha ? $vac->VoBo_Jefe_Fecha->format('d/m/Y H:i') : '',
                'revisado_nombre'  => $vac->Revisado_Nombre ?: '',
                'fecha_revision'   => $vac->Fecha_Revision ? $vac->Fecha_Revision->format('d/m/Y H:i') : '',
                'motivo_rechazo'   => $vac->Motivo_Rechazo ?: '',
            ];
        })->values();

        return response()->json([
            'success'  => true,
            'empleado' => [
                'n_empleado'              => (int) $personal->N_Empleado,
                'nombre'                  => $personal->Nombre_Completo,
                'puesto'                  => $personal->laboral?->puesto?->Nombre_Puesto ?: '—',
                'departamento'            => $personal->laboral?->puesto?->Departamento ?: '—',
                'sucursal'                => $personal->laboral?->Fisica ?: '—',
                'jefe_directo'            => $personal->laboral?->jefeDirecto?->Nombre ?: 'Sin asignar',
                'iniciales'               => (int) ($personal->laboral?->Dias_Vacaciones_Iniciales ?? 0),
                'disponibles'             => (int) ($personal->laboral?->Dias_Vacaciones_Disponibles ?? 0),
                'total_tomadas_aprobadas' => $totalTomadasAprobadas,
            ],
            'historial' => $historial,
        ]);
    }

    /**
     * Permite a RH / Admin ajustar manualmente los Días Iniciales y Días Disponibles de vacaciones de un empleado,
     * dejando registro auditable en el Historial de Cambios.
     */
    public function ajustarDias(Request $request, int $nEmpleado): JsonResponse
    {
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }

        $validated = $request->validate([
            'dias_iniciales'   => ['required', 'integer', 'min:0', 'max:365'],
            'dias_disponibles' => ['required', 'integer', 'min:-365', 'max:365'],
            'motivo'           => ['required', 'string', 'min:4', 'max:500'],
        ], [
            'dias_iniciales.required'   => 'Ingresa los días iniciales.',
            'dias_iniciales.min'        => 'Los días iniciales no pueden ser negativos.',
            'dias_disponibles.required' => 'Ingresa los días disponibles.',
            'motivo.required'           => 'Indica el motivo del ajuste.',
            'motivo.min'                => 'El motivo debe tener al menos 4 caracteres.',
        ]);

        $laboral = LaboralEmpleado::where('N_Empleado', $nEmpleado)->first();
        if (!$laboral) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontraron datos laborales para el empleado #{$nEmpleado}.",
            ], 404);
        }

        $iniAntes  = (int) ($laboral->Dias_Vacaciones_Iniciales ?? 0);
        $dispAntes = (int) ($laboral->Dias_Vacaciones_Disponibles ?? 0);
        $iniNuevo  = (int) $validated['dias_iniciales'];
        $dispNuevo = (int) $validated['dias_disponibles'];
        $motivo    = trim($validated['motivo']);

        if ($iniAntes === $iniNuevo && $dispAntes === $dispNuevo) {
            return response()->json([
                'success' => false,
                'error'   => 'No hay cambios en los días capturados respecto al saldo actual.',
            ], 422);
        }

        $laboral->update([
            'Dias_Vacaciones_Iniciales'   => $iniNuevo,
            'Dias_Vacaciones_Disponibles' => $dispNuevo,
        ]);

        $user = auth()->user();
        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $nEmpleado,
            'Cambio'     => "Ajuste manual de vacaciones: Iniciales {$iniAntes} → {$iniNuevo}, Disponibles {$dispAntes} → {$dispNuevo}. Motivo: {$motivo}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success'          => true,
            'dias_iniciales'   => $iniNuevo,
            'dias_disponibles' => $dispNuevo,
            'message'          => "Días de vacaciones actualizados (Iniciales: {$iniNuevo}, Disponibles: {$dispNuevo}).",
        ]);
    }
}
