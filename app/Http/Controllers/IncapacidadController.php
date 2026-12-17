<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Incapacidad;
use App\Models\IncapacidadDocumento;
use App\Models\Incidencia;
use App\Models\LaboralEmpleado;
use App\Models\Personal;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

        // Fases (12-17): resumen de cada caso para el stepper de fases de la bandeja (Inicio → Extensión → Alta).
        // UNA sola consulta para todas las filas (no una por fila) para no hacer lenta la página.
        $casoIds = $solicitudes->map(fn ($i) => (int) ($i->Incapacidad_Origen_ID ?: $i->ID))->unique()->values();
        $casosResumen = $casoIds->isEmpty() ? collect() : Incapacidad::whereIn('ID', $casoIds)
            ->orWhereIn('Incapacidad_Origen_ID', $casoIds)
            ->get(['ID', 'Incapacidad_Origen_ID', 'Estatus', 'Fecha_Fin', 'Fecha_Alta'])
            ->groupBy(fn ($i) => (int) ($i->Incapacidad_Origen_ID ?: $i->ID))
            ->map(function ($filas) use ($hoyMx) {
                $inicio = $filas->first(fn ($f) => !$f->Incapacidad_Origen_ID);
                // Las extensiones rechazadas no cuentan (nunca existieron para el caso)
                $exts = $filas->filter(fn ($f) => $f->Incapacidad_Origen_ID && $f->Estatus !== Incapacidad::ESTATUS_RECHAZADO);
                $estatusInicio = $inicio?->Estatus ?: Incapacidad::ESTATUS_APROBADO;
                $extPend = $exts->where('Estatus', Incapacidad::ESTATUS_PENDIENTE)->count();
                $alta = $inicio?->Fecha_Alta?->format('d/m/Y');
                $ultimoFin = $filas->where('Estatus', Incapacidad::ESTATUS_APROBADO)->max('Fecha_Fin');

                // Estado del alta (UNA sola regla para el stepper de fases y para el filtro de la bandeja):
                // CON_ALTA = finalizado; SIN_REGISTRAR = sin alta, nada pendiente y el último periodo aprobado
                // ya terminó (históricas u olvidos, decisión del usuario 12-17); ABIERTO = sigue en curso.
                if ($estatusInicio === Incapacidad::ESTATUS_RECHAZADO) {
                    $estadoAlta = 'RECHAZADO';
                } elseif ($alta) {
                    $estadoAlta = 'CON_ALTA';
                } elseif ($estatusInicio === Incapacidad::ESTATUS_APROBADO && $extPend === 0
                    && $ultimoFin !== null && substr((string) $ultimoFin, 0, 10) < $hoyMx) {
                    $estadoAlta = 'SIN_REGISTRAR';
                } else {
                    $estadoAlta = 'ABIERTO';
                }

                return [
                    'inicio'      => $estatusInicio,
                    'ext_total'   => $exts->count(),
                    'ext_pend'    => $extPend,
                    'alta'        => $alta,
                    'estado_alta' => $estadoAlta,
                ];
            });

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
            'casosResumen',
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
            // Fases (12-17): tipo del documento inicial (ST7 / CERT_INICIAL / OTRO). Opcional: si no llega se elige solo
            'tipo_documento' => ['nullable', 'string', Rule::in(array_keys(IncapacidadDocumento::TIPOS))],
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

        // Validar el tipo de documento inicial contra los permitidos para este tipo de incapacidad (12-17)
        $permitidosInicio = Incapacidad::documentosPermitidos($validated['descripcion'], Incapacidad::FASE_INICIO);
        $tipoDocInicial = $validated['tipo_documento'] ?? array_key_first($permitidosInicio);
        if (!isset($permitidosInicio[$tipoDocInicial])) {
            return response()->json([
                'success' => false,
                'error'   => 'Ese tipo de documento no corresponde al inicio de esta incapacidad.',
            ], 422);
        }

        // Guardar archivo opcional en la misma carpeta del legacy (compatible con el Expediente)
        $rutaDocumento = '';
        $nombreOriginal = null;
        if ($request->hasFile('archivo')) {
            $nombreOriginal = $request->file('archivo')->getClientOriginalName();
            $rutaDocumento = $this->guardarArchivo($request->file('archivo'), $nEmpleado);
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
            'Fase'             => Incapacidad::FASE_INICIO,
            'Solicitante'      => (string) ($user?->ID ?? '0'),
            'Fecha_Solicitud'  => $ahoraMx,
            'VoBo_Jefe_Por'    => null,
            'VoBo_Jefe_Nombre' => null,
            'VoBo_Jefe_Fecha'  => null,
        ]);

        // El archivo inicial también queda en incapacidad_documentos (Ruta_Documento se conserva por el legacy)
        if ($rutaDocumento !== '') {
            $this->registrarDocumento($incapacidad, Incapacidad::FASE_INICIO, $tipoDocInicial, $rutaDocumento, $nombreOriginal);
        }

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

    /* =====================================================================
     * FASES DE INCAPACIDAD (12-17): INICIO → EXTENSION (0..n) → FIN
     * Basado en IMSS: ST-7 (inicio riesgo de trabajo), certificados subsecuentes (extensión)
     * y ST-2 / certificado de alta (fin). Función nueva, no existe en el legacy.
     * - Cada extensión es una fila nueva ligada al INICIO (Incapacidad_Origen_ID) y pasa por el
     *   mismo flujo PENDIENTE → VoBo jefe → RH (decisión del usuario).
     * - FIN no crea fila: llena Fecha_Alta en el INICIO y recorta los días si el alta llega antes.
     * - Documentos: RH (todos) y jefe directo (solo su gente) pueden subirlos en cada fase.
     * - Finalizar: SOLO RH / Admin (ruta con can:actions.incapacidades_aprobar), porque recorta días de nómina.
     * ===================================================================== */

    /**
     * Detalle de un caso (inicio + extensiones + documentos) para el modal de la bandeja.
     * Acepta el ID de cualquier fila del caso.
     */
    public function caso(int $id): JsonResponse
    {
        $inicio = $this->inicioDelCaso($id, false);
        if ($inicio instanceof JsonResponse) {
            return $inicio;
        }

        $filas = $this->filasDelCaso($inicio)->load('documentos');
        $estado = $this->estadoCaso($inicio, $filas);
        $legacyUrl = rtrim((string) config('legacy.url', ''), '/');

        $docToArray = fn (IncapacidadDocumento $d) => [
            'id'          => $d->ID,
            'fase'        => $d->Fase,
            'tipo'        => $d->Tipo_Documento,
            'tipo_label'  => IncapacidadDocumento::etiquetaTipo($d->Tipo_Documento),
            'nombre'      => $d->Nombre_Original ?: basename((string) $d->Ruta),
            'url'         => $legacyUrl !== '' ? $legacyUrl . '/' . ltrim((string) $d->Ruta, '/') : '',
            'subido_por'  => $d->Subido_Nombre ?: '—',
            'fecha'       => $d->Fecha_Subida ? $d->Fecha_Subida->format('d/m/Y H:i') : '',
        ];

        $fases = $filas->map(function (Incapacidad $inc) use ($docToArray, $legacyUrl) {
            // Documentos de esta fila sin la fase FIN (esos se muestran aparte, en "Alta")
            $docs = $inc->documentos->where('Fase', '!=', Incapacidad::FASE_FIN)->map($docToArray)->values();

            // Filas viejas o del legacy: el documento solo está en Ruta_Documento, se muestra igual
            if ($docs->isEmpty() && !empty($inc->Ruta_Documento) && $legacyUrl !== '') {
                $docs->push([
                    'id' => null, 'fase' => $inc->Fase ?: Incapacidad::FASE_INICIO, 'tipo' => 'OTRO',
                    'tipo_label' => 'Documento de la solicitud', 'nombre' => basename((string) $inc->Ruta_Documento),
                    'url' => $legacyUrl . '/' . ltrim((string) $inc->Ruta_Documento, '/'),
                    'subido_por' => '—', 'fecha' => '',
                ]);
            }

            return [
                'id'           => $inc->ID,
                'fase'         => $inc->Fase ?: Incapacidad::FASE_INICIO,
                'estatus'      => $inc->Estatus,
                'fecha_inicio' => Carbon::parse($inc->Fecha_Inicio)->format('d/m/Y'),
                'fecha_fin'    => Carbon::parse($inc->Fecha_Fin)->format('d/m/Y'),
                'fecha_inicio_iso' => Carbon::parse($inc->Fecha_Inicio)->toDateString(), // para el min del calendario de alta
                'total_dias'   => (int) $inc->Total_Dias,
                'motivo_rechazo' => $inc->Motivo_Rechazo ?: '',
                'documentos'   => $docs,
            ];
        })->values();

        $docsFin = $filas->flatMap(fn ($inc) => $inc->documentos)
            ->where('Fase', Incapacidad::FASE_FIN)->map($docToArray)->values();

        return response()->json([
            'success' => true,
            'caso'    => [
                'id'              => $inicio->ID,
                'n_empleado'      => (int) $inicio->N_Empleado,
                'nombre'          => $inicio->personal?->Nombre_Completo ?: "#{$inicio->N_Empleado}",
                'tipo'            => $inicio->Descripcion,
                'tipo_label'      => Incapacidad::etiquetaTipo($inicio->Descripcion),
                'riesgo_trabajo'  => Incapacidad::esRiesgoTrabajo($inicio->Descripcion),
                'fecha_alta'      => $inicio->Fecha_Alta ? $inicio->Fecha_Alta->format('d/m/Y') : '',
                'finalizado'      => $estado['finalizado'],
                'total_dias'      => (int) $filas->where('Estatus', Incapacidad::ESTATUS_APROBADO)->sum('Total_Dias'),
                'puede_extender'  => $estado['puede_extender'],
                // Finalizar solo RH / Admin (decisión del usuario 12-17); la ruta también lo exige
                'puede_finalizar' => $estado['puede_finalizar'] && (bool) auth()->user()?->can('actions.incapacidades_aprobar'),
                'motivo_bloqueo'  => $estado['motivo_bloqueo'],
                // Primer día de la siguiente extensión (día después de la última fase aprobada)
                'siguiente_inicio'=> $estado['siguiente_inicio']?->toDateString(),
                'documentos_fin'  => $docsFin,
                // Catálogo de documentos por fase para los <select> del modal
                'documentos_permitidos' => [
                    Incapacidad::FASE_INICIO    => Incapacidad::documentosPermitidos($inicio->Descripcion, Incapacidad::FASE_INICIO),
                    Incapacidad::FASE_EXTENSION => Incapacidad::documentosPermitidos($inicio->Descripcion, Incapacidad::FASE_EXTENSION),
                    Incapacidad::FASE_FIN       => Incapacidad::documentosPermitidos($inicio->Descripcion, Incapacidad::FASE_FIN),
                ],
            ],
            'fases' => $fases,
        ]);
    }

    /**
     * Extender: crea una fila EXTENSION en PENDIENTE que empieza el día después de la última fase aprobada.
     * Pasa por el mismo flujo que una solicitud nueva (VoBo jefe → RH).
     */
    public function extender(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'fecha_fin'      => ['required', 'date'],
            'archivo'        => ['nullable', 'file', 'max:10240', 'extensions:pdf,jpg,jpeg,png,doc,docx'],
            'tipo_documento' => ['nullable', 'string', Rule::in(array_keys(IncapacidadDocumento::TIPOS))],
        ], [
            'fecha_fin.required'   => 'Selecciona la nueva fecha de fin.',
            'archivo.extensions'   => 'El documento debe ser PDF, imagen (JPG/PNG) o Word (DOC/DOCX).',
        ]);

        $inicio = $this->inicioDelCaso($id, true);
        if ($inicio instanceof JsonResponse) {
            return $inicio;
        }

        $filas = $this->filasDelCaso($inicio);
        $estado = $this->estadoCaso($inicio, $filas);
        if (!$estado['puede_extender']) {
            return response()->json(['success' => false, 'error' => $estado['motivo_bloqueo']], 422);
        }

        $permitidos = Incapacidad::documentosPermitidos($inicio->Descripcion, Incapacidad::FASE_EXTENSION);
        $tipoDoc = $validated['tipo_documento'] ?? array_key_first($permitidos);
        if (!isset($permitidos[$tipoDoc])) {
            return response()->json(['success' => false, 'error' => 'Ese tipo de documento no corresponde a una extensión.'], 422);
        }

        // La extensión siempre es continua: empieza el día siguiente a la última fase aprobada
        $nuevoInicio = $estado['siguiente_inicio'];
        $nuevoFin = Carbon::parse($validated['fecha_fin'])->startOfDay();
        if ($nuevoFin->lt($nuevoInicio)) {
            return response()->json([
                'success' => false,
                'error'   => 'La extensión empieza el ' . $nuevoInicio->format('d/m/Y') . '; la fecha de fin debe ser ese día o después.',
            ], 422);
        }

        // Días naturales, contando ambos extremos (igual que la solicitud inicial)
        $totalDias = (int) $nuevoInicio->diffInDays($nuevoFin) + 1;
        if ($totalDias > 365) {
            return response()->json(['success' => false, 'error' => 'La extensión no puede ser mayor a 365 días.'], 422);
        }

        $traslape = Incapacidad::where('N_Empleado', $inicio->N_Empleado)
            ->whereIn('Estatus', [Incapacidad::ESTATUS_PENDIENTE, Incapacidad::ESTATUS_APROBADO])
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$nuevoInicio->toDateString(), $nuevoFin->toDateString()])
            ->first();
        if ($traslape) {
            return response()->json([
                'success' => false,
                'error'   => 'El empleado ya tiene otra incapacidad ' . $traslape->Estatus . ' en esas fechas (ID ' . $traslape->ID . ').',
            ], 422);
        }

        $rutaDocumento = '';
        $nombreOriginal = null;
        if ($request->hasFile('archivo')) {
            $nombreOriginal = $request->file('archivo')->getClientOriginalName();
            $rutaDocumento = $this->guardarArchivo($request->file('archivo'), (int) $inicio->N_Empleado);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');

        $extension = Incapacidad::create([
            'N_Empleado'            => $inicio->N_Empleado,
            'Descripcion'           => $inicio->Descripcion, // mismo tipo que el caso
            'Ruta_Documento'        => $rutaDocumento,       // el legacy la ve como una incapacidad normal
            'Fecha_Inicio'          => $nuevoInicio->toDateString(),
            'Fecha_Fin'             => $nuevoFin->toDateString(),
            'Total_Dias'            => $totalDias,
            'Estatus'               => Incapacidad::ESTATUS_PENDIENTE,
            'Fase'                  => Incapacidad::FASE_EXTENSION,
            'Incapacidad_Origen_ID' => $inicio->ID,
            'Solicitante'           => (string) ($user?->ID ?? '0'),
            'Fecha_Solicitud'       => $ahoraMx,
        ]);

        if ($rutaDocumento !== '') {
            $this->registrarDocumento($extension, Incapacidad::FASE_EXTENSION, $tipoDoc, $rutaDocumento, $nombreOriginal);
        }

        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $inicio->N_Empleado,
            'Cambio'     => 'Extensión de incapacidad solicitada (' . $nuevoInicio->format('d/m/Y') . ' al '
                . $nuevoFin->format('d/m/Y') . ", {$totalDias} día(s)). Caso #{$inicio->ID}.",
            'Fecha_Hora' => $ahoraMx,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Extensión enviada. Pasa por el mismo flujo: visto bueno del Jefe Directo y aprobación de RH.',
            'incapacidad' => $extension,
        ]);
    }

    /**
     * Finalizar (alta): llena Fecha_Alta en el INICIO. Fecha_Alta = día en que la persona regresa a trabajar.
     * Si regresa antes de lo aprobado se recortan las fases (decisión del usuario) para no pagar días de más.
     */
    public function finalizar(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'fecha_alta'     => ['required', 'date'],
            'archivo'        => ['nullable', 'file', 'max:10240', 'extensions:pdf,jpg,jpeg,png,doc,docx'],
            'tipo_documento' => ['nullable', 'string', Rule::in(array_keys(IncapacidadDocumento::TIPOS))],
        ], [
            'fecha_alta.required' => 'Selecciona la fecha de alta (día en que regresa a trabajar).',
            'archivo.extensions'  => 'El documento debe ser PDF, imagen (JPG/PNG) o Word (DOC/DOCX).',
        ]);

        $inicio = $this->inicioDelCaso($id, true);
        if ($inicio instanceof JsonResponse) {
            return $inicio;
        }

        $filas = $this->filasDelCaso($inicio);
        $estado = $this->estadoCaso($inicio, $filas);
        if (!$estado['puede_finalizar']) {
            return response()->json(['success' => false, 'error' => $estado['motivo_bloqueo']], 422);
        }

        $permitidos = Incapacidad::documentosPermitidos($inicio->Descripcion, Incapacidad::FASE_FIN);
        $tipoDoc = $validated['tipo_documento'] ?? array_key_first($permitidos);
        if (!isset($permitidos[$tipoDoc])) {
            return response()->json(['success' => false, 'error' => 'Ese tipo de documento no corresponde al alta de esta incapacidad.'], 422);
        }

        $alta = Carbon::parse($validated['fecha_alta'])->startOfDay();
        $primerDia = Carbon::parse($inicio->Fecha_Inicio)->startOfDay();
        $siguienteInicio = $estado['siguiente_inicio']; // día después de la última fase aprobada

        if ($alta->lte($primerDia)) {
            return response()->json([
                'success' => false,
                'error'   => 'La fecha de alta debe ser posterior al inicio de la incapacidad (' . $primerDia->format('d/m/Y') . ').',
            ], 422);
        }
        if ($alta->gt($siguienteInicio)) {
            // Habría días sin cubrir entre el fin aprobado y el alta: eso es una extensión, no un alta
            return response()->json([
                'success' => false,
                'error'   => 'Lo aprobado cubre hasta el ' . $siguienteInicio->copy()->subDay()->format('d/m/Y')
                    . '. Si el alta es después del ' . $siguienteInicio->format('d/m/Y') . ', primero registra una extensión.',
            ], 422);
        }

        $ultimoDia = $alta->copy()->subDay(); // último día de incapacidad
        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');
        $cambios = [];
        $avisoNomina = false;

        DB::transaction(function () use ($filas, $inicio, $alta, $ultimoDia, $ahoraMx, $user, $nombreUsuario, &$cambios, &$avisoNomina) {
            foreach ($filas->where('Estatus', Incapacidad::ESTATUS_APROBADO) as $fila) {
                $fi = Carbon::parse($fila->Fecha_Inicio)->startOfDay();
                $ff = Carbon::parse($fila->Fecha_Fin)->startOfDay();

                if ($fi->gt($ultimoDia)) {
                    // La fase completa queda después del alta: se deja sin efecto (no se borra, queda el rastro)
                    $datos = [
                        'Estatus'         => Incapacidad::ESTATUS_RECHAZADO,
                        'Motivo_Rechazo'  => 'Sin efecto: alta anticipada el ' . $alta->format('d/m/Y') . '.',
                        'Revisado_Por'    => $user?->ID,
                        'Revisado_Nombre' => $nombreUsuario,
                        'Fecha_Revision'  => $ahoraMx,
                    ];
                    $cambios[] = "fase #{$fila->ID} sin efecto";
                } elseif ($ff->gt($ultimoDia)) {
                    // Recortar al día anterior al alta
                    $datos = [
                        'Fecha_Fin'  => $ultimoDia->toDateString(),
                        'Total_Dias' => (int) $fi->diffInDays($ultimoDia) + 1,
                    ];
                    $cambios[] = "fase #{$fila->ID} recortada al " . $ultimoDia->format('d/m/Y');
                } else {
                    continue;
                }

                // Si ya se había capturado en nóminas, vuelve a pendiente para que lo corrijan
                if ($fila->Subido_Nomina) {
                    $datos += ['Subido_Nomina' => false, 'Nomina_Por' => null, 'Nomina_Nombre' => null, 'Nomina_Fecha' => null];
                    $avisoNomina = true;
                }

                $fila->update($datos);
            }

            $inicio->update(['Fecha_Alta' => $alta->toDateString()]);
        });

        if ($request->hasFile('archivo')) {
            $ruta = $this->guardarArchivo($request->file('archivo'), (int) $inicio->N_Empleado);
            $this->registrarDocumento($inicio, Incapacidad::FASE_FIN, $tipoDoc, $ruta, $request->file('archivo')->getClientOriginalName());
        }

        $detalle = $cambios ? ' Ajustes: ' . implode('; ', $cambios) . '.' : '';
        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $inicio->N_Empleado,
            'Cambio'     => "Incapacidad finalizada (caso #{$inicio->ID}), alta el " . $alta->format('d/m/Y') . ".{$detalle}",
            'Fecha_Hora' => $ahoraMx,
        ]);

        $mensaje = 'Incapacidad finalizada con alta el ' . $alta->format('d/m/Y') . '.';
        if ($cambios) {
            $mensaje .= ' Se ajustaron los días porque el alta fue antes de lo aprobado.';
        }
        if ($avisoNomina) {
            $mensaje .= ' Ojo: había días ya capturados en nóminas; quedaron como pendientes para corregirlos.';
        }

        return response()->json(['success' => true, 'message' => $mensaje]);
    }

    /**
     * Sube un documento a una fase del caso (RH a todos, jefe directo solo a su gente).
     * fase = INICIO / EXTENSION (se sube a esa fila) o FIN (solo si el caso ya se finalizó; se liga al INICIO).
     */
    public function subirDocumento(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'archivo'        => ['required', 'file', 'max:10240', 'extensions:pdf,jpg,jpeg,png,doc,docx'],
            'tipo_documento' => ['required', 'string', Rule::in(array_keys(IncapacidadDocumento::TIPOS))],
            'fase'           => ['required', 'string', Rule::in([Incapacidad::FASE_INICIO, Incapacidad::FASE_EXTENSION, Incapacidad::FASE_FIN])],
        ], [
            'archivo.required'    => 'Selecciona el archivo a subir.',
            'archivo.extensions'  => 'El documento debe ser PDF, imagen (JPG/PNG) o Word (DOC/DOCX).',
        ]);

        $inicio = $this->inicioDelCaso($id, true);
        if ($inicio instanceof JsonResponse) {
            return $inicio;
        }

        $fase = $validated['fase'];
        if ($fase === Incapacidad::FASE_FIN) {
            if ($inicio->Fecha_Alta === null) {
                return response()->json(['success' => false, 'error' => 'Primero finaliza el caso para subir el documento de alta.'], 422);
            }
            $destino = $inicio;
        } else {
            $destino = Incapacidad::find($id);
            if (($destino->Fase ?: Incapacidad::FASE_INICIO) !== $fase) {
                return response()->json(['success' => false, 'error' => 'La fase indicada no corresponde a este registro.'], 422);
            }
            if ($destino->Estatus === Incapacidad::ESTATUS_RECHAZADO) {
                return response()->json(['success' => false, 'error' => 'No se pueden subir documentos a una fase rechazada.'], 422);
            }
        }

        $permitidos = Incapacidad::documentosPermitidos($inicio->Descripcion, $fase);
        if (!isset($permitidos[$validated['tipo_documento']])) {
            return response()->json(['success' => false, 'error' => 'Ese tipo de documento no corresponde a esta fase.'], 422);
        }

        $ruta = $this->guardarArchivo($request->file('archivo'), (int) $inicio->N_Empleado);
        $documento = $this->registrarDocumento($destino, $fase, $validated['tipo_documento'], $ruta, $request->file('archivo')->getClientOriginalName());

        // Si la fila no tenía documento, se llena Ruta_Documento para que el legacy/Expediente también lo vea
        if ($fase !== Incapacidad::FASE_FIN && empty($destino->Ruta_Documento)) {
            $destino->update(['Ruta_Documento' => $ruta]);
        }

        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => $inicio->N_Empleado,
            'Cambio'     => 'Documento de incapacidad subido (' . IncapacidadDocumento::etiquetaTipo($validated['tipo_documento'])
                . ", fase {$fase}, caso #{$inicio->ID}).",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success'   => true,
            'message'   => 'Documento subido.',
            'documento' => $documento,
        ]);
    }

    /* ---------------- Ayudantes de fases (privados) ---------------- */

    /**
     * Busca la fila INICIO del caso a partir del ID de cualquier fila y revisa permisos:
     * alcance (jefe directo solo su gente) y, si es para modificar, el candado de tipo de pago.
     */
    private function inicioDelCaso(int $id, bool $paraModificar): Incapacidad|JsonResponse
    {
        $fila = Incapacidad::find($id);
        if (!$fila) {
            return response()->json(['success' => false, 'error' => 'Incapacidad no encontrada.'], 404);
        }

        $inicio = $fila->Incapacidad_Origen_ID ? Incapacidad::find($fila->Incapacidad_Origen_ID) : $fila;
        if (!$inicio) {
            return response()->json(['success' => false, 'error' => 'No se encontró el inicio de este caso.'], 404);
        }

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array((int) $inicio->N_Empleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo puedes gestionar incapacidades de empleados de los cuales eres jefe directo.',
            ], 403);
        }

        if ($paraModificar && ($bloqueo = $this->bloqueoTipoPago((int) $inicio->N_Empleado))) {
            return $bloqueo;
        }

        return $inicio;
    }

    /** Todas las filas del caso (INICIO + EXTENSIONes) en orden de fechas */
    private function filasDelCaso(Incapacidad $inicio): Collection
    {
        return Incapacidad::where('ID', $inicio->ID)
            ->orWhere('Incapacidad_Origen_ID', $inicio->ID)
            ->orderBy('Fecha_Inicio')
            ->orderBy('ID')
            ->get();
    }

    /**
     * Qué se puede hacer con el caso ahora.
     * Extender/finalizar solo si: no está finalizado, no hay una fase PENDIENTE y hay al menos una fase APROBADA.
     */
    private function estadoCaso(Incapacidad $inicio, Collection $filas): array
    {
        $finalizado = $inicio->Fecha_Alta !== null;
        $hayPendiente = $filas->contains(fn ($f) => $f->Estatus === Incapacidad::ESTATUS_PENDIENTE);
        $aprobadas = $filas->where('Estatus', Incapacidad::ESTATUS_APROBADO);

        $motivo = '';
        if ($finalizado) {
            $motivo = 'El caso ya está finalizado (alta el ' . $inicio->Fecha_Alta->format('d/m/Y') . ').';
        } elseif ($hayPendiente) {
            $motivo = 'Hay una fase pendiente de aprobar. Primero debe aprobarse o rechazarse.';
        } elseif ($aprobadas->isEmpty()) {
            $motivo = 'El caso no tiene fases aprobadas.';
        }

        $ultimoFin = $aprobadas->max('Fecha_Fin');
        $siguienteInicio = $ultimoFin ? Carbon::parse($ultimoFin)->startOfDay()->addDay() : null;

        return [
            'finalizado'       => $finalizado,
            'puede_extender'   => $motivo === '',
            'puede_finalizar'  => $motivo === '',
            'motivo_bloqueo'   => $motivo,
            'siguiente_inicio' => $siguienteInicio,
        ];
    }

    /** Guarda el archivo en la carpeta del legacy (RH/Incapacidades) y regresa la ruta relativa */
    private function guardarArchivo(UploadedFile $archivo, int $nEmpleado): string
    {
        $carpeta = rtrim((string) config('legacy.path'), '/') . '/RH/Incapacidades';
        if (!is_dir($carpeta)) {
            @mkdir($carpeta, 0755, true);
        }
        $ext = strtolower($archivo->getClientOriginalExtension());
        $nombreArchivo = uniqid("empleado_{$nEmpleado}_incapacidad") . '.' . $ext;
        $archivo->move($carpeta, $nombreArchivo);

        return 'RH/Incapacidades/' . $nombreArchivo;
    }

    /** Registra el documento en incapacidad_documentos con quién lo subió y cuándo */
    private function registrarDocumento(Incapacidad $incapacidad, string $fase, string $tipo, string $ruta, ?string $nombreOriginal): IncapacidadDocumento
    {
        $user = auth()->user();

        return IncapacidadDocumento::create([
            'Incapacidad_ID'  => $incapacidad->ID,
            'Fase'            => $fase,
            'Tipo_Documento'  => $tipo,
            'Ruta'            => $ruta,
            'Nombre_Original' => $nombreOriginal,
            'Subido_Por'      => $user?->ID,
            'Subido_Nombre'   => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Fecha_Subida'    => now('America/Mexico_City'),
        ]);
    }
}
