<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Incapacidad;
use App\Models\Incidencia;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncapacidadController extends Controller
{
    use ValidaTipoPago;

    /**
     * Pantalla principal de Incapacidades: Personal a cargo / activo + Bandeja de Solicitudes.
     */
    public function index(): View
    {
        $hoyMx = now('America/Mexico_City')->toDateString();
        $anioActual = now('America/Mexico_City')->year;
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        $empleadosQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0);

        if ($empleadosPermitidos !== null) {
            $empleadosQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }

        $enIncapacidadHoySet = Incapacidad::where('Estatus', Incapacidad::ESTATUS_APROBADO)
            ->whereRaw('? BETWEEN Fecha_Inicio AND Fecha_Fin', [$hoyMx])
            ->pluck('N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->flip();

        $pendientesPorEmp = Incapacidad::where('Estatus', Incapacidad::ESTATUS_PENDIENTE)
            ->get(['N_Empleado', 'VoBo_Jefe_Fecha'])
            ->groupBy(fn ($i) => (int) $i->N_Empleado);

        $diasAnioPorEmp = Incapacidad::where('Estatus', Incapacidad::ESTATUS_APROBADO)
            ->whereYear('Fecha_Inicio', $anioActual)
            ->selectRaw('N_Empleado, SUM(Total_Dias) as dias_anio, COUNT(*) as eventos_anio')
            ->groupBy('N_Empleado')
            ->get()
            ->keyBy(fn ($r) => (int) $r->N_Empleado);

        $empleadosActivos = $empleadosQuery->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'laborales_empleado.Tipo_Pago', // filtro y candado por tipo de pago (12-15)
                'laborales_empleado.Nomeclatura',
                'laborales_empleado.Jefe_Directo_ID',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
                'puestos.SubDepartamento',
            ])
            ->orderBy('personales.Nombre_Completo')
            ->get()
            ->map(function ($emp) use ($diasLaboralesMap, $enIncapacidadHoySet, $pendientesPorEmp, $diasAnioPorEmp) {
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

                $resAnio = $diasAnioPorEmp->get($nEmp);

                return [
                    'n_empleado'        => $nEmp,
                    'nombre'            => $emp->Nombre_Completo,
                    'puesto'            => $emp->Nombre_Puesto ?: '—',
                    'departamento'      => $emp->Departamento ?: '—',
                    'subdepartamento'   => $emp->SubDepartamento ?: '—',
                    'sucursal'          => $emp->Fisica ?: '—',
                    'tipo_pago'         => $emp->Tipo_Pago ?: '—', // '—' = sin capturar
                    'razon_social'      => $emp->Nomeclatura ?: '—',
                    'etiqueta_dias'     => AsistenciaHelper::etiquetaDias($dias),
                    'en_incapacidad_hoy'=> isset($enIncapacidadHoySet[$nEmp]),
                    'dias_anio'         => (int) ($resAnio->dias_anio ?? 0),
                    'eventos_anio'      => (int) ($resAnio->eventos_anio ?? 0),
                    'pendientes_jefe'   => $pendJefe,
                    'pendientes_rh'     => $pendRh,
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

        $solicitudesQuery = Incapacidad::with(['personal.laboral.puesto', 'personal.laboral.jefeDirecto', 'solicitanteUsuario']);
        if ($empleadosPermitidos !== null) {
            $solicitudesQuery->whereIn('N_Empleado', $empleadosPermitidos);
        }
        $solicitudes = $solicitudesQuery
            ->orderByRaw("CASE WHEN Estatus = 'PENDIENTE' THEN 0 WHEN Estatus = 'APROBADO' THEN 1 ELSE 2 END")
            ->orderByDesc('ID')
            ->limit(500)
            ->get();

        $baseKpi = fn () => Incapacidad::when(
            $empleadosPermitidos !== null,
            fn ($q) => $q->whereIn('N_Empleado', $empleadosPermitidos)
        );

        $kpis = [
            'pendientes'        => $baseKpi()->where('Estatus', Incapacidad::ESTATUS_PENDIENTE)->count(),
            'aprobadas'         => $baseKpi()->where('Estatus', Incapacidad::ESTATUS_APROBADO)->count(),
            'rechazadas'        => $baseKpi()->where('Estatus', Incapacidad::ESTATUS_RECHAZADO)->count(),
            'pendientes_nomina' => $baseKpi()->where('Estatus', Incapacidad::ESTATUS_APROBADO)
                ->where(fn ($q) => $q->whereNull('Subido_Nomina')->orWhere('Subido_Nomina', 0))
                ->count(),
            'en_incapacidad_hoy'=> $baseKpi()->where('Estatus', Incapacidad::ESTATUS_APROBADO)
                ->whereRaw('? BETWEEN Fecha_Inicio AND Fecha_Fin', [$hoyMx])
                ->count(),
        ];

        $tiposIncapacidad = Incapacidad::TIPOS;
        $legacyUrl = rtrim((string) config('legacy.url', ''), '/');

        return view('incapacidades.index', compact(
            'empleadosActivos',
            'sucursalesList',
            'departamentosList',
            'subdepartamentosList',
            'puestosList',
            'solicitudes',
            'kpis',
            'hoyMx',
            'anioActual',
            'tiposIncapacidad',
            'legacyUrl'
        ));
    }

    /**
     * Registra una nueva solicitud de incapacidad en estatus PENDIENTE (Paso 1: Jefe Directo -> Paso 2: RH).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'n_empleado'   => ['required', 'integer'],
            'descripcion'  => ['required', 'string', Rule::in(array_keys(Incapacidad::TIPOS))],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin'    => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'total_dias'   => ['required', 'integer', 'min:1', 'max:365'],
            'archivo'      => ['nullable', 'file', 'max:10240', 'extensions:pdf,jpg,jpeg,png,doc,docx'],
        ], [
            'n_empleado.required'      => 'Selecciona un empleado.',
            'descripcion.required'     => 'Selecciona el tipo de incapacidad.',
            'descripcion.in'           => 'El tipo de incapacidad seleccionado no es válido.',
            'fecha_inicio.required'    => 'Selecciona la fecha de inicio.',
            'fecha_fin.required'       => 'Selecciona la fecha de fin.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'total_dias.min'           => 'La incapacidad debe ser de al menos 1 día.',
            'archivo.extensions'       => 'El documento debe ser PDF, imagen (JPG/PNG) o Word (DOC/DOCX).',
        ]);

        $nEmpleado   = (int) $validated['n_empleado'];

        // Candado por tipo de pago (12-15): no se solicita para empleados de otro grupo
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }
        $fechaInicio = $validated['fecha_inicio'];
        $fechaFin    = $validated['fecha_fin'];
        $totalDias   = (int) $validated['total_dias'];

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo puedes registrar incapacidades para empleados de los cuales eres jefe directo.',
            ], 403);
        }

        $laboral = LaboralEmpleado::where('N_Empleado', $nEmpleado)->first();
        if (!$laboral) {
            return response()->json([
                'success' => false,
                'error'   => "No se encontraron datos laborales para el empleado #{$nEmpleado}.",
            ], 404);
        }

        // Evitar traslapes con incapacidades ya aprobadas o pendientes del mismo empleado
        $traslape = Incapacidad::where('N_Empleado', $nEmpleado)
            ->whereIn('Estatus', [Incapacidad::ESTATUS_PENDIENTE, Incapacidad::ESTATUS_APROBADO])
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$fechaInicio, $fechaFin])
            ->first();

        if ($traslape) {
            $fi = Carbon::parse($traslape->Fecha_Inicio)->format('d/m/Y');
            $ff = Carbon::parse($traslape->Fecha_Fin)->format('d/m/Y');

            return response()->json([
                'success' => false,
                'error'   => "El empleado ya tiene una incapacidad {$traslape->Estatus} que se empalma con esas fechas ({$fi} al {$ff}).",
            ], 422);
        }

        // Guardar archivo opcional en la misma carpeta del legacy (compatible con el Expediente)
        $rutaDocumento = '';
        if ($request->hasFile('archivo')) {
            $archivo = $request->file('archivo');
            $carpeta = rtrim((string) config('legacy.path'), '/') . '/RH/Incapacidades';
            if (!is_dir($carpeta)) {
                @mkdir($carpeta, 0755, true);
            }
            $ext = strtolower($archivo->getClientOriginalExtension());
            $nombreArchivo = uniqid("empleado_{$nEmpleado}_incapacidad") . '.' . $ext;
            $archivo->move($carpeta, $nombreArchivo);
            $rutaDocumento = 'RH/Incapacidades/' . $nombreArchivo;
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');
        $jefeDirectoId = $laboral->Jefe_Directo_ID ? (int) $laboral->Jefe_Directo_ID : null;

        $incapacidad = Incapacidad::create([
            'N_Empleado'       => $nEmpleado,
            'Descripcion'      => $validated['descripcion'],
            'Ruta_Documento'   => $rutaDocumento,
            'Fecha_Inicio'     => $fechaInicio,
            'Fecha_Fin'        => $fechaFin,
            'Total_Dias'       => $totalDias,
            'Estatus'          => Incapacidad::ESTATUS_PENDIENTE,
            'Solicitante'      => (string) ($user?->ID ?? '0'),
            'Fecha_Solicitud'  => $ahoraMx,
            'VoBo_Jefe_Por'    => null,
            'VoBo_Jefe_Nombre' => null,
            'VoBo_Jefe_Fecha'  => null,
        ]);

        $mensaje = $jefeDirectoId !== null
            ? 'Solicitud de incapacidad enviada. Primero requiere el visto bueno del Jefe Directo y después la aprobación final de RH.'
            : 'Solicitud de incapacidad enviada. Queda pendiente de visto bueno por RH.';

        return response()->json([
            'success'     => true,
            'message'     => $mensaje,
            'incapacidad' => $incapacidad,
        ]);
    }

    /**
     * Paso 1: Visto bueno del Jefe Directo.
     */
    public function voboJefe(Request $request, int $id): JsonResponse
    {
        $incapacidad = Incapacidad::with('personal.laboral.jefeDirecto')->find($id);
        if (!$incapacidad) {
            return response()->json(['success' => false, 'error' => 'Incapacidad no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($incapacidad->N_Empleado)) {
            return $bloqueo;
        }

        if ($incapacidad->Estatus !== Incapacidad::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        if ($incapacidad->VoBo_Jefe_Fecha !== null) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya cuenta con el visto bueno del Jefe Directo.'], 422);
        }

        $user = auth()->user();
        $jefeDirectoId = $incapacidad->personal?->laboral?->Jefe_Directo_ID
            ? (int) $incapacidad->personal->laboral->Jefe_Directo_ID
            : null;

        if ($jefeDirectoId === null || !$user || (int) $user->ID !== $jefeDirectoId) {
            $nombreJefe = $incapacidad->personal?->laboral?->jefeDirecto?->Nombre ?: 'el jefe directo asignado';

            return response()->json([
                'success' => false,
                'error'   => "Solo {$nombreJefe} puede otorgar el visto bueno de Jefe Directo para este empleado.",
            ], 403);
        }

        $ahoraMx = now('America/Mexico_City');
        $nombreRevisor = $user->Nombre ?: ($user->Username ?: 'Jefe Directo');

        $incapacidad->update([
            'VoBo_Jefe_Por'    => $user->ID,
            'VoBo_Jefe_Nombre' => $nombreRevisor,
            'VoBo_Jefe_Fecha'  => $ahoraMx,
        ]);

        $fi = Carbon::parse($incapacidad->Fecha_Inicio)->format('d/m/Y');
        $ff = Carbon::parse($incapacidad->Fecha_Fin)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $incapacidad->N_Empleado,
            'Cambio'     => "VoBo de Jefe Directo otorgado para incapacidad ({$fi} al {$ff}, {$incapacidad->Total_Dias} día(s)). Pendiente de aprobación final de RH.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Visto bueno de Jefe Directo registrado. Ahora queda lista para aprobación final de RH.',
        ]);
    }

    /**
     * Paso 2: Aprobación final de RH / Admin. Al aprobarse se refleja automáticamente en Incidencias y Prenómina.
     */
    public function aprobar(Request $request, int $id): JsonResponse
    {
        $incapacidad = Incapacidad::with('personal.laboral.jefeDirecto')->find($id);
        if (!$incapacidad) {
            return response()->json(['success' => false, 'error' => 'Incapacidad no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($incapacidad->N_Empleado)) {
            return $bloqueo;
        }

        if ($incapacidad->Estatus !== Incapacidad::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $jefeDirectoId = $incapacidad->personal?->laboral?->Jefe_Directo_ID
            ? (int) $incapacidad->personal->laboral->Jefe_Directo_ID
            : null;
        if ($jefeDirectoId !== null && $incapacidad->VoBo_Jefe_Fecha === null) {
            $nombreJefe = $incapacidad->personal?->laboral?->jefeDirecto?->Nombre ?: 'el Jefe Directo';

            return response()->json([
                'success' => false,
                'error'   => "Primero se requiere el visto bueno de {$nombreJefe} (Jefe Directo) antes de que RH pueda aprobar esta solicitud.",
            ], 422);
        }

        $traslape = Incapacidad::where('N_Empleado', $incapacidad->N_Empleado)
            ->where('ID', '!=', $incapacidad->ID)
            ->where('Estatus', Incapacidad::ESTATUS_APROBADO)
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$incapacidad->Fecha_Inicio, $incapacidad->Fecha_Fin])
            ->exists();

        if ($traslape) {
            return response()->json([
                'success' => false,
                'error'   => 'No se puede aprobar porque el empleado ya tiene otra incapacidad aprobada en esas fechas.',
            ], 422);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');

        $incapacidad->update([
            'Estatus'         => Incapacidad::ESTATUS_APROBADO,
            'Revisado_Por'    => $user?->ID,
            'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'RH/Admin'),
            'Fecha_Revision'  => $ahoraMx,
        ]);

        // Desactivar faltas automáticas previas en ese rango para que no contaminen Historial/Reportes
        Incidencia::where('N_Empleado', $incapacidad->N_Empleado)
            ->whereBetween('Fecha', [$incapacidad->Fecha_Inicio, $incapacidad->Fecha_Fin])
            ->where('Incidencia_Activa', 1)
            ->where('Tipo_Incidencia', 'Falta')
            ->update(['Incidencia_Activa' => 0]);

        $fi = Carbon::parse($incapacidad->Fecha_Inicio)->format('d/m/Y');
        $ff = Carbon::parse($incapacidad->Fecha_Fin)->format('d/m/Y');
        $tipoLabel = Incapacidad::etiquetaTipo($incapacidad->Descripcion);

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $incapacidad->N_Empleado,
            'Cambio'     => "Incapacidad aprobada ({$tipoLabel}, {$fi} al {$ff}, {$incapacidad->Total_Dias} día(s)).",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Incapacidad aprobada. Ya se refleja en la Matriz de Asistencia, Prenómina y Diario.',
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

        $incapacidad = Incapacidad::with('personal.laboral')->find($id);
        if (!$incapacidad) {
            return response()->json(['success' => false, 'error' => 'Incapacidad no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($incapacidad->N_Empleado)) {
            return $bloqueo;
        }

        if ($incapacidad->Estatus !== Incapacidad::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();
        $puedeAprobarRh = (bool) $user?->can('actions.incapacidades_aprobar');
        $jefeDirectoId = $incapacidad->personal?->laboral?->Jefe_Directo_ID
            ? (int) $incapacidad->personal->laboral->Jefe_Directo_ID
            : null;
        $esSuJefeEnPaso1 = $jefeDirectoId !== null && $user && (int) $user->ID === $jefeDirectoId && $incapacidad->VoBo_Jefe_Fecha === null;

        if (!$puedeAprobarRh && !$esSuJefeEnPaso1) {
            return response()->json([
                'success' => false,
                'error'   => 'No tienes permiso para rechazar esta solicitud en su etapa actual.',
            ], 403);
        }

        $ahoraMx = now('America/Mexico_City');
        $motivo = trim($validated['motivo_rechazo']);

        $incapacidad->update([
            'Estatus'         => Incapacidad::ESTATUS_RECHAZADO,
            'Motivo_Rechazo'  => $motivo,
            'Revisado_Por'    => $user?->ID,
            'Revisado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Fecha_Revision'  => $ahoraMx,
        ]);

        $fi = Carbon::parse($incapacidad->Fecha_Inicio)->format('d/m/Y');
        $ff = Carbon::parse($incapacidad->Fecha_Fin)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $incapacidad->N_Empleado,
            'Cambio'     => "Solicitud de incapacidad rechazada ({$fi} al {$ff}). Motivo: {$motivo}",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de incapacidad rechazada.',
        ]);
    }

    /**
     * Marca o desmarca si una incapacidad APROBADA ya fue capturada en el sistema de nóminas (Admin / RH / Nóminas).
     */
    public function toggleNomina(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'subido' => ['required', 'boolean'],
        ]);

        $user = auth()->user();
        $puedeGestionarNomina = $user && (
            in_array($user->Rol, ['Admin', 'RH', 'Nominas'], true)
            || $user->can('actions.incapacidades_aprobar')
        );

        if (!$puedeGestionarNomina) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo Admin, RH o Nóminas pueden actualizar el estatus en el sistema de nóminas.',
            ], 403);
        }

        $incapacidad = Incapacidad::find($id);
        if (!$incapacidad) {
            return response()->json(['success' => false, 'error' => 'Incapacidad no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($incapacidad->N_Empleado)) {
            return $bloqueo;
        }

        if ($incapacidad->Estatus !== Incapacidad::ESTATUS_APROBADO) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo las incapacidades aprobadas por Jefe Directo y RH pueden marcarse como subidas a nóminas.',
            ], 422);
        }

        $subido = (bool) $validated['subido'];
        $ahoraMx = now('America/Mexico_City');
        $nombreUsuario = $user->Nombre ?: ($user->Username ?: 'Usuario');

        $incapacidad->update([
            'Subido_Nomina' => $subido,
            'Nomina_Por'    => $subido ? $user->ID : null,
            'Nomina_Nombre' => $subido ? $nombreUsuario : null,
            'Nomina_Fecha'  => $subido ? $ahoraMx : null,
        ]);

        $fi = Carbon::parse($incapacidad->Fecha_Inicio)->format('d/m/Y');
        $ff = Carbon::parse($incapacidad->Fecha_Fin)->format('d/m/Y');

        HistorialCambio::create([
            'Usuario_ID' => $user->ID,
            'N_Empleado' => $incapacidad->N_Empleado,
            'Cambio'     => $subido
                ? "Incapacidad ({$fi} al {$ff}) marcada como subida al sistema de nóminas."
                : "Incapacidad ({$fi} al {$ff}) marcada como pendiente de subir al sistema de nóminas.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success'       => true,
            'subido_nomina' => $subido,
            'nomina_nombre' => $subido ? $nombreUsuario : null,
            'nomina_fecha'  => $subido ? $ahoraMx->format('d/m/Y H:i') : null,
            'message'       => $subido
                ? 'Marcada como subida al sistema de nóminas.'
                : 'Marcada como pendiente en nóminas.',
        ]);
    }

    /**
     * Historial completo de incapacidades de un empleado (para el modal al hacer clic en su fila).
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

        $registros = Incapacidad::with('solicitanteUsuario')
            ->where('N_Empleado', $nEmpleado)
            ->orderByDesc('Fecha_Inicio')
            ->orderByDesc('ID')
            ->get();

        $totalDiasAprobados = (int) $registros
            ->where('Estatus', Incapacidad::ESTATUS_APROBADO)
            ->sum('Total_Dias');

        $legacyUrl = rtrim((string) config('legacy.url', ''), '/');

        $historial = $registros->map(function (Incapacidad $inc) use ($legacyUrl) {
            $docUrl = '';
            if (!empty($inc->Ruta_Documento) && $legacyUrl !== '') {
                $docUrl = $legacyUrl . '/' . ltrim($inc->Ruta_Documento, '/');
            }

            return [
                'id'               => $inc->ID,
                'tipo_label'       => Incapacidad::etiquetaTipo($inc->Descripcion),
                'tipo_code'        => Incapacidad::codigoPrenomina($inc->Descripcion),
                'fecha_inicio'     => $inc->Fecha_Inicio ? Carbon::parse($inc->Fecha_Inicio)->format('d/m/Y') : '—',
                'fecha_fin'        => $inc->Fecha_Fin ? Carbon::parse($inc->Fecha_Fin)->format('d/m/Y') : '—',
                'total_dias'       => (int) $inc->Total_Dias,
                'doc_url'          => $docUrl,
                'estatus'          => strtoupper((string) ($inc->Estatus ?: 'APROBADO')),
                'vobo_jefe_nombre' => $inc->VoBo_Jefe_Nombre ?: '',
                'vobo_jefe_fecha'  => $inc->VoBo_Jefe_Fecha ? $inc->VoBo_Jefe_Fecha->format('d/m/Y H:i') : '',
                'revisado_nombre'  => $inc->Revisado_Nombre ?: '',
                'fecha_revision'   => $inc->Fecha_Revision ? $inc->Fecha_Revision->format('d/m/Y H:i') : '',
                'motivo_rechazo'   => $inc->Motivo_Rechazo ?: '',
            ];
        })->values();

        return response()->json([
            'success'  => true,
            'empleado' => [
                'n_empleado'           => (int) $personal->N_Empleado,
                'nombre'               => $personal->Nombre_Completo,
                'puesto'               => $personal->laboral?->puesto?->Nombre_Puesto ?: '—',
                'departamento'         => $personal->laboral?->puesto?->Departamento ?: '—',
                'sucursal'             => $personal->laboral?->Fisica ?: '—',
                'jefe_directo'         => $personal->laboral?->jefeDirecto?->Nombre ?: 'Sin asignar',
                'total_eventos'        => $registros->count(),
                'total_dias_aprobados' => $totalDiasAprobados,
            ],
            'historial' => $historial,
        ]);
    }
}
