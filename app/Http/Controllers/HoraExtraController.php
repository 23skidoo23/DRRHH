<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\HoraExtra;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HoraExtraController extends Controller
{
    use ValidaTipoPago;

    /**
     * Pantalla principal de Horas Extras: Personal a cargo / activo + Bandeja de Solicitudes.
     */
    public function index(): View
    {
        $ahoraMx = now('America/Mexico_City');
        $hoyMx = $ahoraMx->toDateString();
        $mesActual = $ahoraMx->month;
        $anioActual = $ahoraMx->year;
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        $empleadosQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0);

        if ($empleadosPermitidos !== null) {
            $empleadosQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }

        $pendientesPorEmp = HoraExtra::where('Estatus', HoraExtra::ESTATUS_PENDIENTE)
            ->get(['N_Empleado', 'VoBo_Jefe_Fecha'])
            ->groupBy(fn ($h) => (int) $h->N_Empleado);

        $mesPorEmp = HoraExtra::where('Estatus', HoraExtra::ESTATUS_APROBADO)
            ->whereYear('Fecha', $anioActual)
            ->whereMonth('Fecha', $mesActual)
            ->selectRaw('N_Empleado, SUM(Horas) as horas_mes, SUM(Importe) as importe_mes, COUNT(*) as eventos_mes')
            ->groupBy('N_Empleado')
            ->get()
            ->keyBy(fn ($r) => (int) $r->N_Empleado);

        $empleadosActivos = $empleadosQuery->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'laborales_empleado.Nomeclatura',
                'laborales_empleado.Tipo_Pago',
                'laborales_empleado.Jefe_Directo_ID',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
                'puestos.SubDepartamento',
            ])
            ->orderBy('personales.Nombre_Completo')
            ->get()
            ->map(function ($emp) use ($pendientesPorEmp, $mesPorEmp) {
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

                $resMes = $mesPorEmp->get($nEmp);

                return [
                    'n_empleado'      => $nEmp,
                    'nombre'          => $emp->Nombre_Completo,
                    'puesto'          => $emp->Nombre_Puesto ?: '—',
                    'departamento'    => $emp->Departamento ?: '—',
                    'subdepartamento' => $emp->SubDepartamento ?: '—',
                    'sucursal'        => $emp->Fisica ?: '—',
                    'razon_social'    => $emp->Nomeclatura ?: '—',
                    'tipo_pago'       => $emp->Tipo_Pago ?: '—',
                    'horas_mes'       => round((float) ($resMes->horas_mes ?? 0), 2),
                    'importe_mes'     => round((float) ($resMes->importe_mes ?? 0), 2),
                    'eventos_mes'     => (int) ($resMes->eventos_mes ?? 0),
                    'pendientes_jefe' => $pendJefe,
                    'pendientes_rh'   => $pendRh,
                ];
            })
            ->values();

        $sucursalesList = $empleadosActivos->pluck('sucursal')
            ->filter(fn ($s) => $s && $s !== '—')->unique()->sort()->values();
        $departamentosList = $empleadosActivos->pluck('departamento')
            ->filter(fn ($s) => $s && $s !== '—')->unique()->sort()->values();
        $subdepartamentosList = $empleadosActivos->pluck('subdepartamento')
            ->filter(fn ($s) => $s && $s !== '—')->unique()->sort()->values();
        $puestosList = $empleadosActivos->pluck('puesto')
            ->filter(fn ($s) => $s && $s !== '—')->unique()->sort()->values();
        $tiposPagoList = $empleadosActivos->pluck('tipo_pago')
            ->filter(fn ($s) => $s && $s !== '—')->unique()->sort()->values();

        $solicitudesQuery = HoraExtra::with(['personal.laboral.puesto', 'personal.laboral.jefeDirecto', 'solicitanteUsuario']);
        if ($empleadosPermitidos !== null) {
            $solicitudesQuery->whereIn('N_Empleado', $empleadosPermitidos);
        }
        $solicitudes = $solicitudesQuery
            ->orderByRaw("CASE WHEN Estatus = 'PENDIENTE' THEN 0 WHEN Estatus = 'APROBADO' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $baseKpi = fn () => HoraExtra::when(
            $empleadosPermitidos !== null,
            fn ($q) => $q->whereIn('N_Empleado', $empleadosPermitidos)
        );

        $mesTotals = $baseKpi()
            ->where('Estatus', HoraExtra::ESTATUS_APROBADO)
            ->whereYear('Fecha', $anioActual)
            ->whereMonth('Fecha', $mesActual)
            ->selectRaw('COALESCE(SUM(Horas), 0) as total_horas, COALESCE(SUM(Importe), 0) as total_importe')
            ->first();

        $kpis = [
            'pendientes'        => $baseKpi()->where('Estatus', HoraExtra::ESTATUS_PENDIENTE)->count(),
            'aprobadas'         => $baseKpi()->where('Estatus', HoraExtra::ESTATUS_APROBADO)->count(),
            'rechazadas'        => $baseKpi()->where('Estatus', HoraExtra::ESTATUS_RECHAZADO)->count(),
            'pendientes_nomina' => $baseKpi()->where('Estatus', HoraExtra::ESTATUS_APROBADO)
                ->where(fn ($q) => $q->whereNull('Subido_Nomina')->orWhere('Subido_Nomina', 0))
                ->count(),
            'horas_mes_total'   => round((float) ($mesTotals->total_horas ?? 0), 2),
            'importe_mes_total' => round((float) ($mesTotals->total_importe ?? 0), 2),
        ];

        $mesesEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
        $mesActualNombre = ($mesesEs[$mesActual] ?? '') . ' ' . $anioActual;

        return view('horas_extras.index', compact(
            'empleadosActivos',
            'sucursalesList',
            'departamentosList',
            'subdepartamentosList',
            'puestosList',
            'tiposPagoList',
            'solicitudes',
            'kpis',
            'hoyMx',
            'mesActualNombre'
        ));
    }

    /**
     * Registra una nueva solicitud de horas extras en estatus PENDIENTE (Paso 1: Jefe Directo -> Paso 2: RH).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'n_empleado' => ['required', 'integer'],
            'fecha'      => ['required', 'date'],
            'horas'      => ['required', 'numeric', 'min:0.5', 'max:24'],
            'costo_hora' => ['required', 'numeric', 'min:0', 'max:10000'],
            'motivo'     => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'n_empleado.required' => 'Selecciona un empleado.',
            'fecha.required'      => 'Selecciona la fecha en que se laboraron las horas extras.',
            'horas.required'      => 'Ingresa la cantidad de horas extras.',
            'horas.min'           => 'La cantidad mínima es de 0.5 horas.',
            'horas.max'           => 'No se pueden registrar más de 24 horas en un solo día.',
            'costo_hora.required' => 'Ingresa el costo por hora.',
            'costo_hora.min'      => 'El costo por hora no puede ser negativo.',
            'motivo.required'     => 'Ingresa el motivo o actividad realizada.',
            'motivo.min'          => 'El motivo debe tener al menos 4 caracteres.',
        ]);

        $nEmpleado = (int) $validated['n_empleado'];

        // Candado por tipo de pago (12-15): no se solicita para empleados de otro grupo
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }
        $fecha     = $validated['fecha'];
        $horas     = round((float) $validated['horas'], 2);
        $costoHora = round((float) $validated['costo_hora'], 2);
        $importe   = round($horas * $costoHora, 2);
        $motivo    = trim($validated['motivo']);

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo puedes registrar horas extras para empleados de los cuales eres jefe directo.',
            ], 403);
        }

        $laboral = LaboralEmpleado::where('N_Empleado', $nEmpleado)->first();
        if (!$laboral) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontraron datos laborales para el empleado #{$nEmpleado}.",
            ], 404);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');
        $jefeDirectoId = $laboral->Jefe_Directo_ID ? (int) $laboral->Jefe_Directo_ID : null;

        $registro = HoraExtra::create([
            'N_Empleado'        => $nEmpleado,
            'Fecha'             => $fecha,
            'Horas'             => $horas,
            'Costo_Hora'        => $costoHora,
            'Importe'           => $importe,
            'Motivo'            => $motivo,
            'Estatus'           => HoraExtra::ESTATUS_PENDIENTE,
            'Solicitante'       => $user?->ID,
            'Solicitado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Fecha_Solicitud'   => $ahoraMx,
            'VoBo_Jefe_Por'     => null,
            'VoBo_Jefe_Nombre'  => null,
            'VoBo_Jefe_Fecha'   => null,
        ]);

        $mensaje = $jefeDirectoId !== null
            ? 'Solicitud de horas extras enviada. Primero requiere el visto bueno del Jefe Directo y después la aprobación final de RH.'
            : 'Solicitud de horas extras enviada. Queda pendiente de visto bueno por RH.';

        return response()->json([
            'success'    => true,
            'message'    => $mensaje,
            'hora_extra' => $registro,
        ]);
    }

    /**
     * Paso 1: Visto bueno del Jefe Directo.
     */
    public function voboJefe(Request $request, int $id): JsonResponse
    {
        $registro = HoraExtra::with('personal.laboral.jefeDirecto')->find($id);
        if (!$registro) {
            return response()->json(['success' => false, 'error' => 'Solicitud de horas extras no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($registro->N_Empleado)) {
            return $bloqueo;
        }

        if ($registro->Estatus !== HoraExtra::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        if ($registro->VoBo_Jefe_Fecha !== null) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya cuenta con el visto bueno del Jefe Directo.'], 422);
        }

        $user = auth()->user();
        $jefeDirectoId = $registro->personal?->laboral?->Jefe_Directo_ID
            ? (int) $registro->personal->laboral->Jefe_Directo_ID
            : null;

        if ($jefeDirectoId === null || !$user || (int) $user->ID !== $jefeDirectoId) {
            $nombreJefe = $registro->personal?->laboral?->jefeDirecto?->Nombre ?: 'el jefe directo asignado';

            return response()->json([
                'success' => false,
                'error'   => "Solo {$nombreJefe} puede otorgar el visto bueno de Jefe Directo para este empleado.",
            ], 403);
        }

        $ahoraMx = now('America/Mexico_City');
        $nombreRevisor = $user->Nombre ?: ($user->Username ?: 'Jefe Directo');

        $registro->update([
            'VoBo_Jefe_Por'    => $user->ID,
            'VoBo_Jefe_Nombre' => $nombreRevisor,
            'VoBo_Jefe_Fecha'  => $ahoraMx,
        ]);

        $fechaFmt = Carbon::parse($registro->Fecha)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $registro->N_Empleado,
            'Cambio'     => "VoBo de Jefe Directo otorgado para {$registro->Horas} hrs extras ({$fechaFmt}, \$" . number_format($registro->Importe, 2) . "). Pendiente de aprobación final de RH.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Visto bueno de Jefe Directo registrado. Ahora queda lista para aprobación final de RH.',
        ]);
    }

    /**
     * Paso 2: Aprobación final de RH / Admin. Al aprobarse se refleja automáticamente en la Prenómina.
     */
    public function aprobar(Request $request, int $id): JsonResponse
    {
        $registro = HoraExtra::with('personal.laboral.jefeDirecto')->find($id);
        if (!$registro) {
            return response()->json(['success' => false, 'error' => 'Solicitud de horas extras no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($registro->N_Empleado)) {
            return $bloqueo;
        }

        if ($registro->Estatus !== HoraExtra::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $jefeDirectoId = $registro->personal?->laboral?->Jefe_Directo_ID
            ? (int) $registro->personal->laboral->Jefe_Directo_ID
            : null;
        if ($jefeDirectoId !== null && $registro->VoBo_Jefe_Fecha === null) {
            $nombreJefe = $registro->personal?->laboral?->jefeDirecto?->Nombre ?: 'el Jefe Directo';

            return response()->json([
                'success' => false,
                'error'   => "Primero se requiere el visto bueno de {$nombreJefe} (Jefe Directo) antes de que RH pueda aprobar esta solicitud.",
            ], 422);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');

        $registro->update([
            'Estatus'         => HoraExtra::ESTATUS_APROBADO,
            'Revisado_Por'    => $user?->ID,
            'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'RH/Admin'),
            'Fecha_Revision'  => $ahoraMx,
        ]);

        $fechaFmt = Carbon::parse($registro->Fecha)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $registro->N_Empleado,
            'Cambio'     => "Horas extras aprobadas ({$registro->Horas} hrs el {$fechaFmt}, costo \$" . number_format($registro->Costo_Hora, 2) . "/hr, total \$" . number_format($registro->Importe, 2) . ").",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Horas extras aprobadas. Se incluirán automáticamente al exportar la Prenómina.',
        ]);
    }

    /**
     * Rechaza una solicitud pendiente (Jefe Directo en Paso 1 o RH / Admin).
     */
    public function rechazar(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'motivo_rechazo' => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'motivo_rechazo.required' => 'Ingresa el motivo del rechazo.',
            'motivo_rechazo.min'      => 'El motivo del rechazo debe tener al menos 4 caracteres.',
        ]);

        $registro = HoraExtra::with('personal.laboral')->find($id);
        if (!$registro) {
            return response()->json(['success' => false, 'error' => 'Solicitud de horas extras no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($registro->N_Empleado)) {
            return $bloqueo;
        }

        if ($registro->Estatus !== HoraExtra::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();
        $puedeAprobarRh = (bool) $user?->can('actions.horas_extras_aprobar');
        $jefeDirectoId = $registro->personal?->laboral?->Jefe_Directo_ID
            ? (int) $registro->personal->laboral->Jefe_Directo_ID
            : null;
        $esSuJefeEnPaso1 = $jefeDirectoId !== null && $user && (int) $user->ID === $jefeDirectoId && $registro->VoBo_Jefe_Fecha === null;

        if (!$puedeAprobarRh && !$esSuJefeEnPaso1) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para rechazar esta solicitud en su etapa actual.',
            ], 403);
        }

        $ahoraMx = now('America/Mexico_City');
        $motivo = trim($validated['motivo_rechazo']);

        $registro->update([
            'Estatus'         => HoraExtra::ESTATUS_RECHAZADO,
            'Motivo_Rechazo'  => $motivo,
            'Revisado_Por'    => $user?->ID,
            'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Fecha_Revision'  => $ahoraMx,
        ]);

        $fechaFmt = Carbon::parse($registro->Fecha)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $registro->N_Empleado,
            'Cambio'     => "Solicitud de horas extras rechazada ({$registro->Horas} hrs el {$fechaFmt}). Motivo: {$motivo}",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de horas extras rechazada.',
        ]);
    }

    /**
     * Marca o desmarca si un registro APROBADO ya fue capturado en el sistema de nóminas (Admin / RH / Nóminas).
     */
    public function toggleNomina(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'subido' => ['required', 'boolean'],
        ]);

        $user = auth()->user();
        $puedeGestionarNomina = $user && (
            in_array($user->Rol, ['Admin', 'RH', 'Nominas'], true)
            || $user->can('actions.horas_extras_aprobar')
        );

        if (!$puedeGestionarNomina) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo Admin, RH o Nóminas pueden actualizar el estatus en el sistema de nóminas.',
            ], 403);
        }

        $registro = HoraExtra::find($id);
        if (!$registro) {
            return response()->json(['success' => false, 'error' => 'Registro de horas extras no encontrado.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($registro->N_Empleado)) {
            return $bloqueo;
        }

        if ($registro->Estatus !== HoraExtra::ESTATUS_APROBADO) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo las horas extras aprobadas por Jefe Directo y RH pueden marcarse como subidas a nóminas.',
            ], 422);
        }

        $subido = (bool) $validated['subido'];
        $ahoraMx = now('America/Mexico_City');
        $nombreUsuario = $user->Nombre ?: ($user->Username ?: 'Usuario');

        $registro->update([
            'Subido_Nomina' => $subido,
            'Nomina_Por'    => $subido ? $user->ID : null,
            'Nomina_Nombre' => $subido ? $nombreUsuario : null,
            'Nomina_Fecha'  => $subido ? $ahoraMx : null,
        ]);

        $fechaFmt = Carbon::parse($registro->Fecha)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $registro->N_Empleado,
            'Cambio'     => $subido
                ? "Horas extras ({$registro->Horas} hrs el {$fechaFmt}) marcadas como subidas al sistema de nóminas."
                : "Horas extras ({$registro->Horas} hrs el {$fechaFmt}) marcadas como pendientes de subir al sistema de nóminas.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success'       => true,
            'subido_nomina' => $subido,
            'nomina_nombre' => $subido ? $nombreUsuario : null,
            'nomina_fecha'  => $subido ? $ahoraMx->format('d/m/Y H:i') : null,
            'message'       => $subido
                ? 'Marcadas como subidas al sistema de nóminas.'
                : 'Marcadas como pendientes en nóminas.',
        ]);
    }

    /**
     * Historial completo de horas extras de un empleado (modal al hacer clic en su fila).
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

        $registros = HoraExtra::where('N_Empleado', $nEmpleado)
            ->orderByDesc('Fecha')
            ->orderByDesc('id')
            ->get();

        $aprobados = $registros->where('Estatus', HoraExtra::ESTATUS_APROBADO);
        $totalHorasAprobadas = round((float) $aprobados->sum('Horas'), 2);
        $totalImporteAprobado = round((float) $aprobados->sum('Importe'), 2);

        $historial = $registros->map(function (HoraExtra $h) {
            return [
                'id'               => $h->id,
                'fecha'            => $h->Fecha ? Carbon::parse($h->Fecha)->format('d/m/Y') : '—',
                'horas'            => (float) $h->Horas,
                'costo_hora'       => (float) $h->Costo_Hora,
                'importe'          => (float) $h->Importe,
                'motivo'           => $h->Motivo ?: '—',
                'estatus'          => strtoupper((string) ($h->Estatus ?: 'PENDIENTE')),
                'vobo_jefe_nombre' => $h->VoBo_Jefe_Nombre ?: '',
                'vobo_jefe_fecha'  => $h->VoBo_Jefe_Fecha ? $h->VoBo_Jefe_Fecha->format('d/m/Y H:i') : '',
                'revisado_nombre'  => $h->Revisado_Nombre ?: '',
                'fecha_revision'   => $h->Fecha_Revision ? $h->Fecha_Revision->format('d/m/Y H:i') : '',
                'motivo_rechazo'   => $h->Motivo_Rechazo ?: '',
                'subido_nomina'    => (bool) $h->Subido_Nomina,
            ];
        })->values();

        return response()->json([
            'success'  => true,
            'empleado' => [
                'n_empleado'             => (int) $personal->N_Empleado,
                'nombre'                 => $personal->Nombre_Completo,
                'puesto'                 => $personal->laboral?->puesto?->Nombre_Puesto ?: '—',
                'departamento'           => $personal->laboral?->puesto?->Departamento ?: '—',
                'sucursal'               => $personal->laboral?->Fisica ?: '—',
                'jefe_directo'           => $personal->laboral?->jefeDirecto?->Nombre ?: 'Sin asignar',
                'total_registros'        => $registros->count(),
                'total_horas_aprobadas'  => $totalHorasAprobadas,
                'total_importe_aprobado' => $totalImporteAprobado,
            ],
            'historial' => $historial,
        ]);
    }
}
