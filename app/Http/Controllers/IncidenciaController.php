<?php

namespace App\Http\Controllers;

use App\Models\Personal;
use App\Models\LaboralEmpleado;
use App\Models\Vacacion;
use App\Models\Incapacidad;
use App\Models\HoraExtra;
use App\Models\Incidencia;
use App\Models\SolicitudIncidencia;
use App\Models\HistorialCambio;
use App\Models\Checador;
use App\Services\HikCentralService;
use App\Support\AsistenciaHelper;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class IncidenciaController extends Controller
{
    use ValidaTipoPago;

    public function __construct(
        private readonly HikCentralService $hikCentral
    ) {
    }
    /**
     * Vista principal de incidencias (Tablero, Matriz de Asistencias e Historial)
     */
    public function index(Request $request)
    {
        $hoyMx = now('America/Mexico_City');
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        // 1. Filtrado para el historial de incidencias guardadas (Pestaña 3)
        $start_date = $request->input('start_date', $hoyMx->copy()->startOfMonth()->toDateString());
        $end_date = $request->input('end_date', $hoyMx->copy()->endOfMonth()->toDateString());

        $savedIncidentsQuery = DB::table('incidencias')
            ->leftJoin('personales', 'incidencias.N_Empleado', '=', 'personales.N_Empleado')
            ->leftJoin('laborales_empleado', 'incidencias.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('incidencias.Incidencia_Activa', 1)
            ->whereBetween('incidencias.Fecha', [$start_date, $end_date]);
        if ($empleadosPermitidos !== null) {
            $savedIncidentsQuery->whereIn('incidencias.N_Empleado', $empleadosPermitidos);
        }
        $savedIncidents = $savedIncidentsQuery
            ->select([
                'incidencias.id',
                'incidencias.N_Empleado',
                'incidencias.Fecha',
                'incidencias.Tipo_Incidencia',
                'incidencias.Fecha_Creacion',
                'personales.Nombre_Completo',
                'puestos.Nombre_Puesto',
                'laborales_empleado.Fisica',
            ])
            ->orderBy('incidencias.Fecha', 'desc')
            ->orderBy('incidencias.N_Empleado', 'asc')
            ->get();

        // Puertas de HikCentral (solo verificamos si está configurado para la sincronización de la Matriz)
        $hikCentralConfigured = $this->hikCentral->isConfigured();

        // 2. Parámetros para la Matriz de Asistencia (Pestaña 2)
        $matrix_start_date = $request->input('matrix_start_date', $hoyMx->copy()->startOfMonth()->toDateString());
        $matrix_end_date = $request->input('matrix_end_date', $hoyMx->copy()->endOfMonth()->toDateString());

        $sel_sucursal = $request->input('matrix_sucursal');
        $sel_puesto = $request->input('matrix_puesto');
        $sel_departamento = $request->input('matrix_departamento');
        $sel_tipo_pago = $request->input('matrix_tipo_pago');

        // Cargar listas únicas para los dropdowns
        $sucursalesList = DB::table('laborales_empleado')
            ->whereNotNull('Fisica')
            ->where('Fisica', '!=', '')
            ->distinct()
            ->orderBy('Fisica')
            ->pluck('Fisica');

        $puestosList = DB::table('puestos')
            ->whereNotNull('Nombre_Puesto')
            ->where('Nombre_Puesto', '!=', '')
            ->distinct()
            ->orderBy('Nombre_Puesto')
            ->pluck('Nombre_Puesto');

        $departamentosList = DB::table('puestos')
            ->whereNotNull('Departamento')
            ->where('Departamento', '!=', '')
            ->distinct()
            ->orderBy('Departamento')
            ->pluck('Departamento');

        // Query para filtrar empleados de la matriz (activos + bajas cuya Fecha_Egreso o incidencias caen en el rango)
        $bajasEnRangoIds = DB::table('laborales_empleado as le')
            ->where('le.Estatus', 'BAJA')
            ->where(function ($q) use ($matrix_start_date, $matrix_end_date) {
                $q->whereExists(function ($sub) use ($matrix_start_date) {
                    $sub->select(DB::raw(1))
                        ->from('fechas_laborales as fl')
                        ->whereColumn('fl.N_Empleado', 'le.N_Empleado')
                        ->whereNotNull('fl.Fecha_Egreso')
                        ->where('fl.Fecha_Egreso', '>=', $matrix_start_date);
                })->orWhereExists(function ($sub) use ($matrix_start_date, $matrix_end_date) {
                    $sub->select(DB::raw(1))
                        ->from('incidencias as inc')
                        ->whereColumn('inc.N_Empleado', 'le.N_Empleado')
                        ->where('inc.Incidencia_Activa', 1)
                        ->whereBetween('inc.Fecha', [$matrix_start_date, $matrix_end_date]);
                });
            })
            ->pluck('le.N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->all();

        $matrixEmployeesQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where(function ($q) use ($bajasEnRangoIds) {
                $q->where('laborales_empleado.Estatus', 'ACTIVO');
                if (!empty($bajasEnRangoIds)) {
                    $q->orWhereIn('personales.N_Empleado', $bajasEnRangoIds);
                }
            });

        if ($empleadosPermitidos !== null) {
            $matrixEmployeesQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }

        if ($request->filled('matrix_sucursal')) {
            $matrixEmployeesQuery->where('laborales_empleado.Fisica', $sel_sucursal);
        }
        if ($request->filled('matrix_puesto')) {
            $matrixEmployeesQuery->where('puestos.Nombre_Puesto', $sel_puesto);
        }
        if ($request->filled('matrix_departamento')) {
            $matrixEmployeesQuery->where('puestos.Departamento', $sel_departamento);
        }
        if ($request->filled('matrix_tipo_pago')) {
            $matrixEmployeesQuery->where('laborales_empleado.Tipo_Pago', $sel_tipo_pago);
        }

        $matrixEmployees = $matrixEmployeesQuery->select([
            'personales.N_Empleado',
            'personales.Nombre_Completo',
            'laborales_empleado.Estatus as Estatus_Laboral',
            'laborales_empleado.Horario',
            'laborales_empleado.Fisica',
            'laborales_empleado.Nomeclatura',
            'laborales_empleado.KPI',
            'puestos.Nombre_Puesto',
            'puestos.Departamento'
        ])
            ->orderBy('personales.N_Empleado', 'asc')
            ->get();

        // Precargar fecha de baja y última checada real de los empleados en BAJA incluidos en el rango
        $bajasFechaMap = [];
        $ultimaChecadaBajaMap = [];
        if (!empty($bajasEnRangoIds)) {
            $bajasFechaMap = DB::table('fechas_laborales')
                ->whereIn('N_Empleado', $bajasEnRangoIds)
                ->whereNotNull('Fecha_Egreso')
                ->where('Fecha_Egreso', '!=', '')
                ->selectRaw('N_Empleado, MAX(Fecha_Egreso) as Fecha_Egreso')
                ->groupBy('N_Empleado')
                ->pluck('Fecha_Egreso', 'N_Empleado')
                ->all();

            $ultimasIncBaja = Incidencia::whereIn('N_Empleado', $bajasEnRangoIds)
                ->where('Incidencia_Activa', 1)
                ->where(function ($q) {
                    $q->where(fn ($s) => $s->whereNotNull('Primera_Checada')->where('Primera_Checada', '!=', ''))
                      ->orWhere(fn ($s) => $s->whereNotNull('Ultima_Checada')->where('Ultima_Checada', '!=', ''));
                })
                ->orderByDesc('Fecha')
                ->get(['N_Empleado', 'Fecha', 'Primera_Checada', 'Ultima_Checada']);

            foreach ($ultimasIncBaja as $uInc) {
                $idB = (int) $uInc->N_Empleado;
                if (!isset($ultimaChecadaBajaMap[$idB])) {
                    $horaUlt = !empty($uInc->Ultima_Checada) ? substr((string) $uInc->Ultima_Checada, 0, 5) : substr((string) $uInc->Primera_Checada, 0, 5);
                    $ultimaChecadaBajaMap[$idB] = Carbon::parse($uInc->Fecha)->format('d/m/Y') . ($horaUlt ? " {$horaUlt}" : '');
                }
            }
        }

        // Obtener incidencias, vacaciones e incapacidades en el rango para la matriz
        $incidentsMap = Incidencia::where('Incidencia_Activa', 1)
            ->whereBetween('Fecha', [$matrix_start_date, $matrix_end_date])
            ->get()
            ->groupBy(['N_Empleado', 'Fecha']);

        $vacations = Vacacion::where('Estatus', 'APROBADO')
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$matrix_start_date, $matrix_end_date])
            ->get();

        $vacationsMap = [];
        foreach ($vacations as $vac) {
            $vacationsMap[(int) $vac->N_Empleado][] = [
                'start' => $vac->Fecha_Inicial,
                'end' => $vac->Fecha_Final
            ];
        }

        $incapacities = Incapacidad::where('Estatus', 'APROBADO')
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$matrix_start_date, $matrix_end_date])
            ->get();

        $incapacitiesMap = [];
        foreach ($incapacities as $incap) {
            $incapacitiesMap[(int) $incap->N_Empleado][] = [
                'start' => $incap->Fecha_Inicio,
                'end' => $incap->Fecha_Fin
            ];
        }

        $horasExtrasMatrixMap = HoraExtra::where('Estatus', HoraExtra::ESTATUS_APROBADO)
            ->whereBetween('Fecha', [$matrix_start_date, $matrix_end_date])
            ->selectRaw('N_Empleado, SUM(Horas) as total_horas, SUM(Importe) as total_importe')
            ->groupBy('N_Empleado')
            ->get()
            ->keyBy(fn ($r) => (int) $r->N_Empleado);

        // Generar lista de fechas del rango
        $mStart = Carbon::parse($matrix_start_date);
        $mEnd = Carbon::parse($matrix_end_date);
        $matrixDates = [];
        for ($d = $mStart->copy(); $d->lte($mEnd); $d->addDay()) {
            $matrixDates[] = $d->toDateString();
        }

        // Cargar excepciones de días laborales en 1 consulta (por defecto: Lunes a Sábado; Domingo descanso)
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        // Solicitudes pendientes dentro del rango de la matriz (para mostrar indicador visual en las celdas)
        $pendingMatrixSolicitudes = SolicitudIncidencia::where('Estatus', SolicitudIncidencia::ESTATUS_PENDIENTE)
            ->whereBetween('Fecha', [$matrix_start_date, $matrix_end_date])
            ->orderBy('created_at', 'desc')
            ->get();

        $pendingMatrixMap = [];
        foreach ($pendingMatrixSolicitudes as $sol) {
            $eId = (int) $sol->N_Empleado;
            if (!isset($pendingMatrixMap[$eId][$sol->Fecha])) {
                $pendingMatrixMap[$eId][$sol->Fecha] = [
                    'id'                => $sol->id,
                    'tipo_solicitado'   => $sol->Tipo_Solicitado,
                    'justificacion'     => $sol->Justificacion,
                    'solicitado_nombre' => $sol->Solicitado_Nombre ?: 'Usuario',
                    'solicitado_rol'    => $sol->Solicitado_Rol ?: '',
                    'created_at'        => $sol->created_at ? $sol->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') : '',
                ];
            }
        }

        // Bandeja de solicitudes (todas las pendientes + las últimas 250 resueltas)
        $solicitudesPendientes = SolicitudIncidencia::with('personal.laboral.puesto')
            ->where('Estatus', SolicitudIncidencia::ESTATUS_PENDIENTE)
            ->when($empleadosPermitidos !== null, fn($q) => $q->whereIn('N_Empleado', $empleadosPermitidos))
            ->orderBy('created_at', 'desc')
            ->get();

        $solicitudesResueltas = SolicitudIncidencia::with('personal.laboral.puesto')
            ->where('Estatus', '!=', SolicitudIncidencia::ESTATUS_PENDIENTE)
            ->when($empleadosPermitidos !== null, fn($q) => $q->whereIn('N_Empleado', $empleadosPermitidos))
            ->orderByDesc('Fecha_Revision')
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $solicitudes = $solicitudesPendientes->concat($solicitudesResueltas);
        $pendingSolicitudesCount = $solicitudesPendientes->count();

        // Armar el grid estructurado
        $matrixGrid = [];
        foreach ($matrixEmployees as $emp) {
            $empId = (int) $emp->N_Empleado;
            $heEmp = $horasExtrasMatrixMap->get($empId);
            $esBaja = strtoupper((string) ($emp->Estatus_Laboral ?? '')) === 'BAJA';
            $fechaBaja = $esBaja ? ($bajasFechaMap[$empId] ?? null) : null;
            $row = [
                'n_empleado' => $emp->N_Empleado,
                'nombre' => $emp->Nombre_Completo,
                'razon_social' => $emp->Nomeclatura ?: '—',
                'sucursal' => $emp->Fisica ?: '—',
                'horario' => $emp->Horario ?: '—',
                'kpi' => $emp->KPI ?: 'NO',
                'es_baja' => $esBaja,
                'fecha_baja' => $fechaBaja,
                'fecha_baja_fmt' => $fechaBaja ? Carbon::parse($fechaBaja)->format('d/m/Y') : '',
                'ultima_checada_texto' => $esBaja ? ($ultimaChecadaBajaMap[$empId] ?? 'Sin checada') : '',
                'total_minutos_tarde' => 0,
                'horas_extras' => round((float) ($heEmp->total_horas ?? 0), 2),
                'importe_horas_extras' => round((float) ($heEmp->total_importe ?? 0), 2),
                'days' => []
            ];

            foreach ($matrixDates as $dateStr) {
                $code = '';
                $pChecada = '—';
                $uChecada = '—';
                $justificacion = '';
                $idIncidencia = null;

                $carbonDate = Carbon::parse($dateStr);
                $esDescanso = AsistenciaHelper::esDiaDescanso($empId, $carbonDate, $diasLaboralesMap);

                // 0. Si el empleado ya causó BAJA antes de este día, marcar B automáticamente
                if ($esBaja && $fechaBaja && $dateStr > $fechaBaja) {
                    $code = 'B';
                }

                // A. Prioridad 1: Vacaciones aprobadas (prevalecen sobre una Falta automática previa)
                if ($code === '' && isset($vacationsMap[$empId])) {
                    foreach ($vacationsMap[$empId] as $range) {
                        if ($dateStr >= $range['start'] && $dateStr <= $range['end']) {
                            $code = 'V';
                            break;
                        }
                    }
                }

                // B. Prioridad 2: Incapacidades aprobadas
                if ($code === '' && isset($incapacitiesMap[$empId])) {
                    foreach ($incapacitiesMap[$empId] as $range) {
                        if ($dateStr >= $range['start'] && $dateStr <= $range['end']) {
                            $code = 'I';
                            break;
                        }
                    }
                }

                // C. Prioridad 3: Incidencia guardada en BD (también conserva marcas de checada si existieran)
                if (isset($incidentsMap[$empId][$dateStr])) {
                    $incModel = $incidentsMap[$empId][$dateStr][0];
                    $type = (string) $incModel->Tipo_Incidencia;
                    if (!empty($incModel->Primera_Checada)) {
                        $pChecada = $incModel->Primera_Checada;
                    }
                    if (!empty($incModel->Ultima_Checada)) {
                        $uChecada = $incModel->Ultima_Checada;
                    }
                    $justificacion = $incModel->justificacion ?: '';
                    $idIncidencia = $incModel->id;

                    if ($code === '') {
                        if ($type === 'Retardo' || $type === '1') {
                            $code = 'R';
                        } elseif ($type === 'Falta' || $type === '2') {
                            $code = 'F';
                        } elseif ($type === 'Asistencia' || $type === 'A tiempo' || $type === '4') {
                            $code = 'A';
                        } elseif ($type === 'Justificado' || $type === '3' || $type === 'FJ') {
                            $code = 'J';
                        } elseif (in_array($type, ['PCS', 'PSS', 'SUSP', 'FEST', 'INC INT'], true)) {
                            $code = $type;
                        } else {
                            $code = 'J'; // Otro tipo justificado
                        }
                    }
                }

                // D. Fallback solo para días de descanso del empleado (por defecto Domingo; L–S laborales).
                // Días hábiles sin marca real quedan vacíos hasta que HikCentral los sincronice dinámicamente.
                if ($code === '' && $esDescanso) {
                    $code = 'D'; // Día de descanso
                }

                $minutosTardeDia = 0;
                if ($code === 'R' && $pChecada !== '—') {
                    $horaEntDia = AsistenciaHelper::horaEntradaParaFecha($emp->Horario, $empId, $carbonDate, $diasLaboralesMap);
                    $minutosTardeDia = AsistenciaHelper::minutosTarde($pChecada, $emp->Horario, $horaEntDia);
                    $row['total_minutos_tarde'] += $minutosTardeDia;
                }

                $row['days'][$dateStr] = [
                    'code' => $code,
                    'p_checada' => $pChecada,
                    'u_checada' => $uChecada,
                    'minutos_tarde' => $minutosTardeDia,
                    'justificacion' => $justificacion,
                    'id_incidencia' => $idIncidencia,
                    'pending_solicitud' => $pendingMatrixMap[$empId][$dateStr] ?? null,
                ];
            }

            $matrixGrid[] = $row;
        }

        return view('incidencias.index', compact(
            'savedIncidents',
            'hikCentralConfigured',
            'start_date',
            'end_date',
            'matrix_start_date',
            'matrix_end_date',
            'sel_sucursal',
            'sel_puesto',
            'sel_departamento',
            'sel_tipo_pago',
            'sucursalesList',
            'puestosList',
            'departamentosList',
            'matrixDates',
            'matrixGrid',
            'solicitudes',
            'pendingSolicitudesCount'
        ));
    }

    /**
     * Consulta las checadas vía HikCentral OpenAPI (preferido) o biométrico ISAPI (respaldo) y concilia con la BD.
     */
    public function consultarBiometrico(Request $request)
    {
        $fecha = $request->input('fecha', now('America/Mexico_City')->toDateString());
        $ip = trim((string) $request->input('ip', ''));

        // Modo HikCentral: todos los checadores ("hikcentral" o "all" si está configurado) o una puerta específica ("hikdoor:<id>")
        if (
            $ip === 'hikcentral'
            || str_starts_with($ip, 'hikdoor:')
            || ($ip === 'all' && $this->hikCentral->isConfigured())
        ) {
            $doorCodes = [];
            if (str_starts_with($ip, 'hikdoor:')) {
                $doorCode = trim(substr($ip, strlen('hikdoor:')));
                if ($doorCode !== '') {
                    $doorCodes = [$doorCode];
                }
            }

            return $this->consultarDesdeHikCentral($request, $fecha, $doorCodes);
        }

        // Respaldo ISAPI directo a un checador individual
        $checador = Checador::where('ip', $ip)->first();
        if (!$checador) {
            return response()->json(['error' => 'Dispositivo no registrado o IP no válida.'], 400);
        }
        if (!$checador->activo) {
            return response()->json(['error' => 'El dispositivo seleccionado está desactivado.'], 400);
        }

        // 1. Consultar el biométrico local (paginado, un checador puede tener más de 250 eventos/día)
        $events = [];
        try {
            $url = "http://{$checador->ip}:{$checador->puerto}/ISAPI/AccessControl/AcsEvent?format=json";
            $pageSize = 250;
            $pos = 0;
            $total = null;
            $searchId = "sync_" . time();

            do {
                $payload = [
                    "AcsEventCond" => [
                        "searchID" => $searchId,
                        "searchResultPosition" => $pos,
                        "maxResults" => $pageSize,
                        "major" => 0,
                        "minor" => 0,
                        "startTime" => $fecha . "T00:00:00-06:00",
                        "endTime" => $fecha . "T23:59:59-06:00"
                    ]
                ];

                // Petición Digest Auth con credenciales de la BD y timeout corto
                $response = Http::withDigestAuth($checador->usuario, $checador->password)
                    ->timeout(4) // 4 segundos de timeout
                    ->post($url, $payload);

                if (!$response->successful()) {
                    return response()->json([
                        'error' => "El checador respondió con un código de error HTTP: " . $response->status() . ". Verifique el estado de autenticación del dispositivo."
                    ], 500);
                }

                $page = $response->json()['AcsEvent'] ?? [];
                $total = $page['totalMatches'] ?? 0;
                $infoList = $page['InfoList'] ?? [];
                $events = array_merge($events, $infoList);

                // El dispositivo puede ignorar maxResults y devolver menos registros
                // por página; avanzar según lo realmente recibido evita saltarse eventos.
                $received = count($infoList);
                if ($received === 0)
                    break;
                $pos += $received;
            } while ($pos < $total);
        } catch (\Exception $e) {
            return response()->json([
                'error' => "No se pudo conectar al checador en la IP {$ip}. Verifique que el dispositivo esté encendido y conectado a la red local."
            ], 500);
        }

        // 2. Agrupar las checadas del biométrico por el número de empleado
        $checadasPorEmpleado = [];
        foreach ($events as $event) {
            $nEmp = $event['employeeNoString'] ?? null;
            if (!$nEmp)
                continue;

            $timeStr = $event['time'] ?? null; // ISO 8601 string
            if (!$timeStr)
                continue;

            $timeParsed = Carbon::parse($timeStr);
            $canon = HikCentralService::canonicalCode((string) $nEmp);

            $checadasPorEmpleado[$canon][] = [
                'hora' => $timeParsed->format('H:i:s'),
                'tipo_verificacion' => $event['currentVerifyMode'] ?? 'Desconocido',
                'puerta' => $checador->nombre,
                'timestamp' => $timeParsed->timestamp,
            ];
        }

        return response()->json(
            $this->conciliarEmpleadosParaFecha($request, $fecha, $checadasPorEmpleado, null)
        );
    }

    /**
     * Consulta checadas centralizadas desde HikCentral OpenAPI y concilia únicamente los empleados
     * encontrados en HikCentral (los no registrados en HikCentral se marcan aparte y no generan faltas falsas).
     */
    private function consultarDesdeHikCentral(Request $request, string $fecha, array $doorCodes = [])
    {
        $mapsRes = $this->hikCentral->getPersonIndexMaps($request->boolean('refresh'));
        if (!$mapsRes['ok']) {
            return response()->json([
                'error' => 'No se pudo obtener el catálogo de empleados de HikCentral: ' . ($mapsRes['msg'] ?? 'Error de conexión'),
            ], 502);
        }

        $eventsRes = $this->hikCentral->listDoorEventsForDate($fecha, $doorCodes);
        if (!$eventsRes['ok']) {
            return response()->json([
                'error' => 'No se pudieron consultar las checadas en HikCentral: ' . ($eventsRes['msg'] ?? 'Error de conexión'),
            ], 502);
        }

        $byPersonId = $mapsRes['data']['by_person_id'] ?? [];
        $codesCanonical = $mapsRes['data']['codes_canonical'] ?? [];

        $checadasPorEmpleado = [];
        foreach (($eventsRes['data']['events'] ?? []) as $ev) {
            $personId = (string) ($ev['personId'] ?? '');
            if ($personId === '' || !isset($byPersonId[$personId])) {
                continue;
            }

            $canon = $byPersonId[$personId]['code_canonical'] ?? '';
            if ($canon === '') {
                continue;
            }

            $timeStr = $ev['eventTime'] ?? $ev['deviceTime'] ?? null;
            if (!$timeStr) {
                continue;
            }

            $timeParsed = Carbon::parse($timeStr);
            $doorRaw = trim((string) ($ev['doorName'] ?? ''));
            $doorClean = preg_replace('/_Door_1$/i', '', $doorRaw) ?: $doorRaw;

            $checadasPorEmpleado[$canon][] = [
                'hora' => $timeParsed->format('H:i:s'),
                'tipo_verificacion' => match ((int) ($ev['eventType'] ?? 0)) {
                    HikCentralService::EVENT_TYPE_FACE_OK => 'Rostro',
                    HikCentralService::EVENT_TYPE_FINGERPRINT_OK => 'Huella',
                    HikCentralService::EVENT_TYPE_CARD_OK => 'Tarjeta',
                    default => 'Acceso',
                },
                'puerta' => $doorClean,
                'timestamp' => $timeParsed->timestamp,
            ];
        }

        $conciliated = $this->conciliarEmpleadosParaFecha($request, $fecha, $checadasPorEmpleado, $codesCanonical);

        return response()->json($conciliated);
    }

    /**
     * Cruza las checadas obtenidas (HikCentral o ISAPI) contra empleados activos, incidencias,
     * vacaciones e incapacidades en 3 consultas por lote.
     * Si $hikCodesCanonical !== null, marca encontrado_en_hikcentral y evita sugerir faltas a quienes no están en HikCentral.
     */
    private function conciliarEmpleadosParaFecha(
        Request $request,
        string $fecha,
        array $checadasPorEmpleado,
        ?array $hikCodesCanonical
    ): array {
        // Ordenar checadas cronológicamente por empleado
        foreach ($checadasPorEmpleado as &$arr) {
            usort($arr, fn($a, $b) => $a['timestamp'] <=> $b['timestamp']);
        }
        unset($arr);

        $employeesQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0);

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null) {
            $employeesQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }

        if ($request->filled('sucursal')) {
            $employeesQuery->where('laborales_empleado.Fisica', $request->input('sucursal'));
        }

        $employees = $employeesQuery->select([
            'personales.N_Empleado',
            'personales.Nombre_Completo',
            'laborales_empleado.Horario',
            'laborales_empleado.Fisica',
            'puestos.Nombre_Puesto',
        ])
            ->orderBy('personales.N_Empleado', 'asc')
            ->get();

        // Precargar en 3 consultas (en lugar de 3N dentro del loop)
        $savedIncidentsMap = Incidencia::where('Fecha', $fecha)
            ->where('Incidencia_Activa', 1)
            ->get()
            ->keyBy(fn($i) => HikCentralService::canonicalCode((string) $i->N_Empleado));

        $vacationsSet = Vacacion::where('Estatus', 'APROBADO')
            ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$fecha])
            ->pluck('N_Empleado')
            ->map(fn($n) => HikCentralService::canonicalCode((string) $n))
            ->flip();

        $incapacitiesSet = Incapacidad::where('Estatus', 'APROBADO')
            ->whereRaw('? BETWEEN Fecha_Inicio AND Fecha_Fin', [$fecha])
            ->pluck('N_Empleado')
            ->map(fn($n) => HikCentralService::canonicalCode((string) $n))
            ->flip();

        $pendingSolicitudesMap = SolicitudIncidencia::where('Fecha', $fecha)
            ->where('Estatus', SolicitudIncidencia::ESTATUS_PENDIENTE)
            ->get()
            ->keyBy(fn($s) => HikCentralService::canonicalCode((string) $s->N_Empleado));

        $soloEncontrados = $request->boolean('solo_encontrados', false);
        $carbonFecha = Carbon::parse($fecha);
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();
        $conciliatedList = [];

        foreach ($employees as $emp) {
            $canon = HikCentralService::canonicalCode((string) $emp->N_Empleado);
            $encontradoEnHik = $hikCodesCanonical === null ? true : isset($hikCodesCanonical[$canon]);
            $esDescanso = AsistenciaHelper::esDiaDescanso($emp->N_Empleado, $carbonFecha, $diasLaboralesMap);

            if ($soloEncontrados && !$encontradoEnHik) {
                continue;
            }

            $savedIncident = $savedIncidentsMap->get($canon);
            $pendingSolicitud = $pendingSolicitudesMap->get($canon);
            $onVacation = isset($vacationsSet[$canon]);
            $onIncapacity = isset($incapacitiesSet[$canon]);

            $logs = $checadasPorEmpleado[$canon] ?? [];
            $clasif = AsistenciaHelper::clasificarChecadasDelDia(array_map(
                fn($l) => ['hora' => $l['hora'], 'ts' => $l['timestamp']],
                $logs
            ));
            $firstCheckIn = $clasif['entrada'] ?: ($savedIncident ? $savedIncident->Primera_Checada : null);
            $lastCheckOut = $clasif['salida'] ?: ($savedIncident ? $savedIncident->Ultima_Checada : null);

            $puertasUsadas = array_values(array_unique(array_filter(array_column($logs, 'puerta'))));
            $puertaTexto = !empty($puertasUsadas) ? implode(', ', $puertasUsadas) : null;

            $horario = $emp->Horario;
            $horaEntradaEstablecida = AsistenciaHelper::horaEntradaParaFecha($horario, $emp->N_Empleado, $carbonFecha, $diasLaboralesMap);

            $estado = 'Falta';
            $sugiereIncidencia = null;
            $comentarios = '';

            if ($onVacation) {
                $estado = 'Vacaciones';
                $comentarios = 'El empleado cuenta con vacaciones aprobadas para esta fecha.';
            } elseif ($onIncapacity) {
                $estado = 'Incapacidad';
                $comentarios = 'El empleado cuenta con incapacidad médica vigente.';
            } elseif ($savedIncident && !in_array($savedIncident->Tipo_Incidencia, ['Asistencia', 'Retardo', 'Falta'])) {
                $estado = $savedIncident->Tipo_Incidencia;
                $comentarios = 'Incidencia registrada en la base de datos.';
            } elseif ($firstCheckIn) {
                $firstCheckCarbon = Carbon::createFromFormat('H:i:s', $firstCheckIn);
                $entradaCarbon = Carbon::createFromFormat('H:i', $horaEntradaEstablecida);
                $entradaConTolerancia = $entradaCarbon->copy()->addMinutes(10);

                if ($firstCheckCarbon->gt($entradaConTolerancia)) {
                    $estado = 'Retardo';
                    $sugiereIncidencia = 'Retardo';
                    $comentarios = "Entró a las {$firstCheckIn} (Horario límite de entrada: " . $entradaConTolerancia->format('H:i') . ").";
                } else {
                    $estado = 'A tiempo';
                    $comentarios = "Entró a las {$firstCheckIn} (Horario entrada: {$horaEntradaEstablecida}).";
                }
            } elseif (!$encontradoEnHik) {
                // No está registrado en HikCentral: no marcar Falta ni auto-guardar incidencia falsa
                $estado = 'Sin registro en HikCentral';
                $sugiereIncidencia = null;
                $comentarios = 'Este empleado no coincide aún en HikCentral (puedes darlo de alta desde Comparar con HikCentral).';
            } else {
                if ($esDescanso) {
                    $estado = 'Día de descanso';
                    $comentarios = 'Día de descanso según el calendario laboral del empleado.';
                } else {
                    $estado = 'Falta';
                    $sugiereIncidencia = 'Falta';
                    $comentarios = 'No se registran marcas del empleado en el checador.';
                }
            }

            $conciliatedList[] = [
                'n_empleado' => $emp->N_Empleado,
                'nombre' => $emp->Nombre_Completo,
                'puesto' => $emp->Nombre_Puesto ?: '—',
                'sucursal' => $emp->Fisica ?: '—',
                'puerta_checada' => $puertaTexto,
                'horario' => $horario ?: '—',
                'primera_checada' => $firstCheckIn ?: '—',
                'salida_comida' => $clasif['salida_comida'] ?: '—',
                'regreso_comida' => $clasif['regreso_comida'] ?: '—',
                'tiempo_comida' => $clasif['tiempo_comida_texto'] ?: '',
                'ultima_checada' => $lastCheckOut ?: ($firstCheckIn ? 'Sin salida' : '—'),
                'estado' => $estado,
                'sugiere_incidencia' => $sugiereIncidencia,
                'comentarios' => $comentarios,
                'id_incidencia_guardada' => $savedIncident ? $savedIncident->id : null,
                'solicitud_pendiente' => $pendingSolicitud ? [
                    'id'                => $pendingSolicitud->id,
                    'tipo_solicitado'   => $pendingSolicitud->Tipo_Solicitado,
                    'justificacion'     => $pendingSolicitud->Justificacion,
                    'solicitado_nombre' => $pendingSolicitud->Solicitado_Nombre ?: 'Usuario',
                ] : null,
                'encontrado_en_hikcentral' => $encontradoEnHik,
                'fuente' => $hikCodesCanonical !== null ? 'hikcentral' : 'isapi',
            ];
        }

        return $conciliatedList;
    }

    /**
     * Sincroniza dinámicamente un rango de fechas de la Matriz de Asistencia contra HikCentral.
     * - Solo sincroniza empleados encontrados en HikCentral (evita faltas falsas para los no registrados).
     * - Los días pasados ya sincronizados se cachean para que las recargas solo consulten el día actual (~300 ms).
     * - Solo persiste en BD si el usuario tiene permiso `actions.incidencias_editar` (y respeta justificaciones/bajas).
     */
    public function sincronizarMatrizHikCentral(Request $request)
    {
        if (!$this->hikCentral->isConfigured()) {
            return response()->json([
                'ok' => false,
                'error' => 'HikCentral no está configurado en el servidor.',
            ], 400);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
            'force' => ['nullable', 'boolean'],
        ]);

        $nowMx = now('America/Mexico_City');
        $todayStr = $nowMx->toDateString();
        $force = (bool) ($validated['force'] ?? false);

        $startCarbon = Carbon::parse($validated['start_date'])->startOfDay();
        $endCarbon = Carbon::parse($validated['end_date'])->startOfDay();
        $todayCarbon = Carbon::parse($todayStr)->startOfDay();

        if ($endCarbon->gt($todayCarbon)) {
            $endCarbon = $todayCarbon->copy();
        }

        // Si el rango completo es futuro, no hay nada que sincronizar todavía
        if ($startCarbon->gt($endCarbon)) {
            return response()->json([
                'ok' => true,
                'synced_days' => [],
                'saved_count' => 0,
                'cells' => new \stdClass(),
                'matched_emp_numbers' => [],
                'matched_count' => 0,
                'unmatched_count' => 0,
                'synced_at' => $nowMx->format('H:i:s'),
            ]);
        }

        // Tope de seguridad: máximo 35 días por petición
        if ($startCarbon->diffInDays($endCarbon) > 35) {
            $startCarbon = $endCarbon->copy()->subDays(34);
        }

        // 1. Obtener mapa de personas de HikCentral (personId <-> personCode)
        $mapsRes = $this->hikCentral->getPersonIndexMaps($force);
        if (!$mapsRes['ok']) {
            return response()->json([
                'ok' => false,
                'error' => 'No se pudo conectar con HikCentral: ' . ($mapsRes['msg'] ?? 'Error desconocido'),
            ], 502);
        }

        $byPersonId = $mapsRes['data']['by_person_id'] ?? [];
        $codesCanonical = $mapsRes['data']['codes_canonical'] ?? [];

        // 2. Cargar empleados activos + bajas dentro del rango de la BD local
        $rangeStartStr = $startCarbon->toDateString();
        $rangeEndStr = $endCarbon->toDateString();
        $bajasSyncIds = DB::table('laborales_empleado as le')
            ->where('le.Estatus', 'BAJA')
            ->where(function ($q) use ($rangeStartStr, $rangeEndStr) {
                $q->whereExists(function ($sub) use ($rangeStartStr) {
                    $sub->select(DB::raw(1))
                        ->from('fechas_laborales as fl')
                        ->whereColumn('fl.N_Empleado', 'le.N_Empleado')
                        ->whereNotNull('fl.Fecha_Egreso')
                        ->where('fl.Fecha_Egreso', '>=', $rangeStartStr);
                })->orWhereExists(function ($sub) use ($rangeStartStr, $rangeEndStr) {
                    $sub->select(DB::raw(1))
                        ->from('incidencias as inc')
                        ->whereColumn('inc.N_Empleado', 'le.N_Empleado')
                        ->where('inc.Incidencia_Activa', 1)
                        ->whereBetween('inc.Fecha', [$rangeStartStr, $rangeEndStr]);
                });
            })
            ->pluck('le.N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->all();

        $bajasSyncFechaMap = empty($bajasSyncIds)
            ? []
            : DB::table('fechas_laborales')
                ->whereIn('N_Empleado', $bajasSyncIds)
                ->whereNotNull('Fecha_Egreso')
                ->where('Fecha_Egreso', '!=', '')
                ->selectRaw('N_Empleado, MAX(Fecha_Egreso) as Fecha_Egreso')
                ->groupBy('N_Empleado')
                ->pluck('Fecha_Egreso', 'N_Empleado')
                ->all();

        $employees = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->where(function ($q) use ($bajasSyncIds) {
                $q->where('laborales_empleado.Estatus', 'ACTIVO');
                if (!empty($bajasSyncIds)) {
                    $q->orWhereIn('personales.N_Empleado', $bajasSyncIds);
                }
            })
            ->where('personales.N_Empleado', '>', 0)
            ->select([
                'personales.N_Empleado',
                'laborales_empleado.Estatus as Estatus_Laboral',
                'laborales_empleado.Horario',
                'laborales_empleado.Tipo_Pago', // candado por tipo de pago (12-15)
            ])
            ->get();

        $matchedEmpNumbers = [];
        $matchedEmployees = [];
        $unmatchedCount = 0;

        foreach ($employees as $emp) {
            $canon = HikCentralService::canonicalCode((string) $emp->N_Empleado);
            if (isset($codesCanonical[$canon])) {
                $matchedEmpNumbers[] = (string) $emp->N_Empleado;
                $matchedEmployees[] = ['emp' => $emp, 'canon' => $canon];
            } else {
                $unmatchedCount++;
            }
        }

        // 3. Determinar qué días del rango necesitan consulta a HikCentral (incremental: hoy siempre + pasados sin cache)
        $datesToSync = [];
        for ($d = $startCarbon->copy(); $d->lte($endCarbon); $d->addDay()) {
            $dStr = $d->toDateString();
            if ($force || $dStr === $todayStr || !Cache::has("hikcentral.matrix_synced.{$dStr}")) {
                $datesToSync[] = $dStr;
            }
        }

        if (empty($datesToSync)) {
            return response()->json([
                'ok' => true,
                'synced_days' => [],
                'saved_count' => 0,
                'cells' => new \stdClass(),
                'matched_emp_numbers' => $matchedEmpNumbers,
                'matched_count' => count($matchedEmployees),
                'unmatched_count' => $unmatchedCount,
                'synced_at' => $nowMx->format('H:i:s'),
                'from_cache' => true,
            ]);
        }

        $queryStart = $datesToSync[0];
        $queryEnd = end($datesToSync);

        // 4. Descargar checadas válidas del rango en una sola secuencia paginada (500/pág)
        $eventsRes = $this->hikCentral->listDoorEventsForRange($queryStart, $queryEnd);
        if (!$eventsRes['ok']) {
            return response()->json([
                'ok' => false,
                'error' => 'Error al obtener checadas de HikCentral: ' . ($eventsRes['msg'] ?? 'Error desconocido'),
            ], 502);
        }

        // Agrupar checadas por [codigo_canonico][YYYY-MM-DD]
        $eventsByEmpDate = [];
        foreach (($eventsRes['data']['events'] ?? []) as $ev) {
            $personId = (string) ($ev['personId'] ?? '');
            if ($personId === '' || !isset($byPersonId[$personId])) {
                continue;
            }
            $canon = $byPersonId[$personId]['code_canonical'] ?? '';
            if ($canon === '') {
                continue;
            }
            $timeStr = $ev['eventTime'] ?? $ev['deviceTime'] ?? null;
            if (!$timeStr) {
                continue;
            }

            $parsed = Carbon::parse($timeStr);
            $dStr = $parsed->toDateString();
            $eventsByEmpDate[$canon][$dStr][] = [
                'hora' => $parsed->format('H:i:s'),
                'ts' => $parsed->timestamp,
            ];
        }

        // 5. Precargar incidencias, vacaciones e incapacidades del rango consultado en 3 queries
        $existingIncidents = Incidencia::whereBetween('Fecha', [$queryStart, $queryEnd])->get();
        $incidentsByEmpDate = [];
        foreach ($existingIncidents as $inc) {
            $canon = HikCentralService::canonicalCode((string) $inc->N_Empleado);
            $incidentsByEmpDate[$canon][$inc->Fecha] = $inc;
        }

        $vacations = Vacacion::where('Estatus', 'APROBADO')
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$queryStart, $queryEnd])
            ->get();
        $vacationsMap = [];
        foreach ($vacations as $vac) {
            $canon = HikCentralService::canonicalCode((string) $vac->N_Empleado);
            $vacationsMap[$canon][] = ['start' => $vac->Fecha_Inicial, 'end' => $vac->Fecha_Final];
        }

        $incapacities = Incapacidad::where('Estatus', 'APROBADO')
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$queryStart, $queryEnd])
            ->get();
        $incapacitiesMap = [];
        foreach ($incapacities as $incap) {
            $canon = HikCentralService::canonicalCode((string) $incap->N_Empleado);
            $incapacitiesMap[$canon][] = ['start' => $incap->Fecha_Inicio, 'end' => $incap->Fecha_Fin];
        }

        $puedeGuardar = (bool) auth()->user()?->can('actions.incidencias_editar');
        // Candado por tipo de pago (12-15): se muestra la matriz de todos, pero solo se GUARDA lo de su grupo.
        // El día se marca como "ya sincronizado" (caché) solo si guardó a TODOS (rol con los dos tipos);
        // si no, otro usuario que sincronice después no guardaría al otro grupo.
        $usuarioSync = auth()->user();
        $guardaTodos = $puedeGuardar && count($usuarioSync?->tiposPagoPermitidos() ?? []) === 2;
        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();
        $savedCount = 0;
        $cells = [];

        foreach ($matchedEmployees as $item) {
            $emp = $item['emp'];
            $canon = $item['canon'];
            $nEmp = $emp->N_Empleado;
            $esBajaSync = strtoupper((string) ($emp->Estatus_Laboral ?? '')) === 'BAJA';
            $fechaBajaSync = $esBajaSync ? ($bajasSyncFechaMap[(int) $nEmp] ?? null) : null;

            foreach ($datesToSync as $dateStr) {
                // No pisar ni marcar faltas en días posteriores a la fecha de baja
                if ($esBajaSync && $fechaBajaSync && $dateStr > $fechaBajaSync) {
                    continue;
                }
                $horaEntrada = AsistenciaHelper::horaEntradaParaFecha($emp->Horario, $nEmp, $dateStr, $diasLaboralesMap);
                $existing = $incidentsByEmpDate[$canon][$dateStr] ?? null;

                // Respetar incidencias desactivadas con justificación o justificadas manualmente
                if ($existing) {
                    if ($existing->Incidencia_Activa == 0 && !empty($existing->Justificacion_Eliminacion)) {
                        continue;
                    }
                    if ($existing->Incidencia_Activa == 1 && !in_array($existing->Tipo_Incidencia, ['Asistencia', 'Retardo', 'Falta'])) {
                        continue;
                    }
                }

                // Respetar vacaciones aprobadas
                $enVacaciones = false;
                if (isset($vacationsMap[$canon])) {
                    foreach ($vacationsMap[$canon] as $rng) {
                        if ($dateStr >= $rng['start'] && $dateStr <= $rng['end']) {
                            $enVacaciones = true;
                            break;
                        }
                    }
                }
                if ($enVacaciones) {
                    continue;
                }

                // Respetar incapacidades vigentes
                $enIncapacidad = false;
                if (isset($incapacitiesMap[$canon])) {
                    foreach ($incapacitiesMap[$canon] as $rng) {
                        if ($dateStr >= $rng['start'] && $dateStr <= $rng['end']) {
                            $enIncapacidad = true;
                            break;
                        }
                    }
                }
                if ($enIncapacidad) {
                    continue;
                }

                $logs = $eventsByEmpDate[$canon][$dateStr] ?? [];
                $clasif = AsistenciaHelper::clasificarChecadasDelDia($logs);
                $firstCheckIn = $clasif['entrada'];
                $lastCheckOut = $clasif['salida'];

                $esDescanso = AsistenciaHelper::esDiaDescanso($nEmp, $dateStr, $diasLaboralesMap);
                $targetType = null;
                $code = '';

                if ($firstCheckIn !== null) {
                    $targetType = AsistenciaHelper::esRetardo($firstCheckIn, $emp->Horario, $horaEntrada) ? 'Retardo' : 'Asistencia';
                    $code = $targetType === 'Retardo' ? 'R' : 'A';
                } elseif (!$esDescanso) {
                    if ($dateStr < $todayStr) {
                        $targetType = 'Falta';
                        $code = 'F';
                    } else {
                        // Día de hoy: solo marcar Falta si ya pasó la hora límite de entrada (+10 min tolerancia)
                        $limiteHoy = Carbon::createFromFormat('Y-m-d H:i', "{$todayStr} {$horaEntrada}", 'America/Mexico_City')
                            ->addMinutes(10);
                        if ($nowMx->gt($limiteHoy)) {
                            $targetType = 'Falta';
                            $code = 'F';
                        }
                    }
                }

                if (!$targetType) {
                    continue;
                }

                if ($puedeGuardar && $usuarioSync->puedeGestionarTipoPago($emp->Tipo_Pago ?? null)) {
                    if (!$existing) {
                        Incidencia::create([
                            'N_Empleado' => $nEmp,
                            'Fecha' => $dateStr,
                            'Tipo_Incidencia' => $targetType,
                            'Primera_Checada' => $firstCheckIn,
                            'Ultima_Checada' => $lastCheckOut,
                            'Incidencia_Activa' => 1,
                            'Justificacion_Eliminacion' => null,
                        ]);
                        $savedCount++;
                    } else {
                        $newPrimera = $firstCheckIn ?: $existing->Primera_Checada;
                        $newUltima = $lastCheckOut ?: $existing->Ultima_Checada;
                        $changed = $existing->Tipo_Incidencia !== $targetType
                            || $existing->Primera_Checada !== $newPrimera
                            || $existing->Ultima_Checada !== $newUltima
                            || (int) $existing->Incidencia_Activa !== 1;

                        if ($changed) {
                            $existing->update([
                                'Tipo_Incidencia' => $targetType,
                                'Primera_Checada' => $newPrimera,
                                'Ultima_Checada' => $newUltima,
                                'Incidencia_Activa' => 1,
                            ]);
                            $savedCount++;
                        }
                    }
                }

                $pChecFinal = $firstCheckIn ?: ($existing?->Primera_Checada ?: '—');
                $minTardeLive = ($code === 'R' && $pChecFinal !== '—')
                    ? AsistenciaHelper::minutosTarde($pChecFinal, $emp->Horario, $horaEntrada)
                    : 0;

                $cells["{$nEmp}_{$dateStr}"] = [
                    'code' => $code,
                    'p_checada' => $pChecFinal,
                    'salida_comida' => $clasif['salida_comida'] ?: '—',
                    'regreso_comida' => $clasif['regreso_comida'] ?: '—',
                    'tiempo_comida' => $clasif['tiempo_comida_texto'] ?: '',
                    'u_checada' => $lastCheckOut ?: ($existing?->Ultima_Checada ?: ($firstCheckIn ? 'Sin salida' : '—')),
                    'minutos_tarde' => $minTardeLive,
                    'justificacion' => $existing?->justificacion ?: '',
                ];
            }
        }

        // Marcar días pasados como sincronizados en caché (12 h) si se persistió en BD (de todos los grupos)
        if ($guardaTodos) {
            foreach ($datesToSync as $dStr) {
                if ($dStr < $todayStr) {
                    Cache::put("hikcentral.matrix_synced.{$dStr}", true, now()->addHours(12));
                }
            }
        }

        return response()->json([
            'ok' => true,
            'synced_days' => $datesToSync,
            'saved_count' => $savedCount,
            'cells' => empty($cells) ? new \stdClass() : $cells,
            'matched_emp_numbers' => $matchedEmpNumbers,
            'matched_count' => count($matchedEmployees),
            'unmatched_count' => $unmatchedCount,
            'synced_at' => $nowMx->format('H:i:s'),
        ]);
    }

    /**
     * Sincroniza y guarda en lote las incidencias conciliadas del checador
     * para alimentar la base de datos y la Matriz de Asistencia
     */
    public function autoGuardarLote(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'registros' => 'required|array'
        ]);

        $fecha = $request->input('fecha');
        $registros = $request->input('registros');
        $guardados = 0;

        // Candado por tipo de pago (12-15): este guardado es automático, así que NO se detiene todo el lote:
        // solo se brincan los empleados de un grupo que su rol no puede editar. Tipos de pago en 1 consulta
        $usuario = auth()->user();
        $tiposPorEmpleado = LaboralEmpleado::whereIn('N_Empleado', collect($registros)->pluck('n_empleado')->filter()->all())
            ->pluck('Tipo_Pago', 'N_Empleado');

        foreach ($registros as $item) {
            $nEmp = $item['n_empleado'] ?? null;
            $sugiere = $item['sugiere_incidencia'] ?? null;
            $estado = $item['estado'] ?? null;
            $pChecada = (!empty($item['primera_checada']) && $item['primera_checada'] !== '—') ? $item['primera_checada'] : null;
            $uChecada = (!empty($item['ultima_checada']) && $item['ultima_checada'] !== '—' && $item['ultima_checada'] !== 'Sin salida') ? $item['ultima_checada'] : null;

            if (!$nEmp)
                continue;

            if (!$usuario?->puedeGestionarTipoPago($tiposPorEmpleado[$nEmp] ?? null)) {
                continue;
            }

            // Nunca auto-guardar incidencias para empleados que no están registrados en HikCentral
            if (array_key_exists('encontrado_en_hikcentral', $item) && $item['encontrado_en_hikcentral'] === false) {
                continue;
            }
            if ($estado === 'Sin registro en HikCentral') {
                continue;
            }

            $existing = Incidencia::where('N_Empleado', $nEmp)
                ->where('Fecha', $fecha)
                ->first();

            // Respetar incidencias ya justificadas o eliminadas manualmente
            if ($existing) {
                if ($existing->Incidencia_Activa == 0 && !empty($existing->Justificacion_Eliminacion)) {
                    continue;
                }
                if (!in_array($existing->Tipo_Incidencia, ['Asistencia', 'Retardo', 'Falta'])) {
                    // Solo completar checadas si faltaban, sin pisar el tipo justificado
                    if (($pChecada && empty($existing->Primera_Checada)) || ($uChecada && empty($existing->Ultima_Checada))) {
                        $existing->update([
                            'Primera_Checada' => $existing->Primera_Checada ?: $pChecada,
                            'Ultima_Checada' => $existing->Ultima_Checada ?: $uChecada,
                        ]);
                    }
                    continue;
                }
            }

            // Determinar si debemos registrar Tipo_Incidencia
            $targetType = null;
            if (in_array($sugiere, ['Retardo', 'Falta'])) {
                $targetType = $sugiere;
            } elseif ($estado === 'A tiempo') {
                $targetType = 'Asistencia';
            }

            if ($targetType) {
                if (!$existing) {
                    Incidencia::create([
                        'N_Empleado' => $nEmp,
                        'Fecha' => $fecha,
                        'Tipo_Incidencia' => $targetType,
                        'Primera_Checada' => $pChecada,
                        'Ultima_Checada' => $uChecada,
                        'Incidencia_Activa' => 1,
                        'Justificacion_Eliminacion' => null
                    ]);
                    $guardados++;
                } else {
                    $existing->update([
                        'Tipo_Incidencia' => $targetType,
                        'Primera_Checada' => $pChecada ?: $existing->Primera_Checada,
                        'Ultima_Checada' => $uChecada ?: $existing->Ultima_Checada,
                        'Incidencia_Activa' => 1
                    ]);
                    $guardados++;
                }
            } elseif (in_array($estado, ['Vacaciones', 'Incapacidad', 'Día de descanso'])) {
                if ($existing && $existing->Incidencia_Activa == 1 && empty($existing->Justificacion_Eliminacion)) {
                    $existing->update([
                        'Incidencia_Activa' => 0
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'guardados' => $guardados
        ]);
    }

    /**
     * Registra una solicitud de cambio/justificación de incidencia.
     * Todas las solicitudes siguen el mismo flujo sin importar el rol:
     * quedan en estatus PENDIENTE hasta que un usuario de RH/Admin les dé visto bueno.
     */
    public function guardarIncidencia(Request $request)
    {
        $validated = $request->validate([
            'n_empleado'      => ['required', 'integer'],
            'fecha'           => ['required', 'date'],
            'tipo_incidencia' => ['required', 'string', 'in:Asistencia,Retardo,Falta,Justificado'],
            'justificacion'   => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'justificacion.required' => 'Debes ingresar un motivo o justificación para enviar la solicitud.',
            'justificacion.min'      => 'La justificación debe tener al menos 4 caracteres.',
            'tipo_incidencia.in'     => 'El tipo de incidencia seleccionado no es válido.',
        ]);

        $nEmpleado = (int) $validated['n_empleado'];
        $fecha     = $validated['fecha'];

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();
        if ($empleadosPermitidos !== null && !in_array($nEmpleado, $empleadosPermitidos, true)) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo puedes solicitar cambios de incidencia para empleados de los cuales eres jefe directo.',
            ], 403);
        }

        // Evitar duplicar solicitudes pendientes para el mismo empleado y fecha
        $yaPendiente = SolicitudIncidencia::where('N_Empleado', $nEmpleado)
            ->where('Fecha', $fecha)
            ->where('Estatus', SolicitudIncidencia::ESTATUS_PENDIENTE)
            ->exists();

        if ($yaPendiente) {
            return response()->json([
                'success' => false,
                'error'   => 'Ya existe una solicitud pendiente para este empleado en esta fecha. Espera a que RH o Admin la revise.',
            ], 422);
        }

        $actual = Incidencia::where('N_Empleado', $nEmpleado)
            ->where('Fecha', $fecha)
            ->where('Incidencia_Activa', 1)
            ->first();

        $user = auth()->user();

        $solicitud = SolicitudIncidencia::create([
            'N_Empleado'        => $nEmpleado,
            'Fecha'             => $fecha,
            'Tipo_Anterior'     => $actual?->Tipo_Incidencia ?: 'Sin registro',
            'Tipo_Solicitado'   => $validated['tipo_incidencia'],
            'Justificacion'     => trim($validated['justificacion']),
            'Estatus'           => SolicitudIncidencia::ESTATUS_PENDIENTE,
            'Solicitado_Por'    => $user?->ID,
            'Solicitado_Nombre' => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Solicitado_Rol'    => $user?->Rol ?: null,
        ]);

        return response()->json([
            'success'   => true,
            'pendiente' => true,
            'message'   => 'Solicitud enviada. Queda pendiente de visto bueno por RH o Admin para aplicarse.',
            'solicitud' => $solicitud,
        ]);
    }

    /**
     * Aprueba una solicitud pendiente y aplica el cambio en la tabla incidencias (solo RH / Admin).
     */
    public function aprobarSolicitud(Request $request, int $id)
    {
        $validated = $request->validate([
            'comentario_revision' => ['nullable', 'string', 'max:1000'],
        ]);

        $solicitud = SolicitudIncidencia::find($id);
        if (!$solicitud) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($solicitud->N_Empleado)) {
            return $bloqueo;
        }

        if ($solicitud->Estatus !== SolicitudIncidencia::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();
        $ahoraMx = now('America/Mexico_City');

        DB::transaction(function () use ($solicitud, $user, $ahoraMx, $validated) {
            Incidencia::updateOrCreate(
                [
                    'N_Empleado' => $solicitud->N_Empleado,
                    'Fecha'      => $solicitud->Fecha,
                ],
                [
                    'Tipo_Incidencia'           => $solicitud->Tipo_Solicitado,
                    'Incidencia_Activa'         => 1,
                    'Justificacion_Eliminacion' => null,
                    'justificacion'             => $solicitud->Justificacion,
                ]
            );

            $solicitud->update([
                'Estatus'             => SolicitudIncidencia::ESTATUS_APROBADA,
                'Revisado_Por'        => $user?->ID,
                'Revisado_Nombre'     => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
                'Comentario_Revision' => isset($validated['comentario_revision']) && trim($validated['comentario_revision']) !== ''
                    ? trim($validated['comentario_revision'])
                    : null,
                'Fecha_Revision'      => $ahoraMx,
            ]);
        });

        return response()->json([
            'success'   => true,
            'message'   => 'Solicitud aprobada y aplicada correctamente.',
            'solicitud' => $solicitud->fresh(),
        ]);
    }

    /**
     * Rechaza una solicitud pendiente sin modificar la incidencia real (solo RH / Admin).
     */
    public function rechazarSolicitud(Request $request, int $id)
    {
        $validated = $request->validate([
            'comentario_revision' => ['required', 'string', 'min:4', 'max:1000'],
        ], [
            'comentario_revision.required' => 'Ingresa el motivo del rechazo.',
            'comentario_revision.min'      => 'El motivo del rechazo debe tener al menos 4 caracteres.',
        ]);

        $solicitud = SolicitudIncidencia::find($id);
        if (!$solicitud) {
            return response()->json(['success' => false, 'error' => 'Solicitud no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($solicitud->N_Empleado)) {
            return $bloqueo;
        }

        if ($solicitud->Estatus !== SolicitudIncidencia::ESTATUS_PENDIENTE) {
            return response()->json(['success' => false, 'error' => 'Esta solicitud ya fue revisada anteriormente.'], 422);
        }

        $user = auth()->user();

        $solicitud->update([
            'Estatus'             => SolicitudIncidencia::ESTATUS_RECHAZADA,
            'Revisado_Por'        => $user?->ID,
            'Revisado_Nombre'     => $user?->Nombre ?: ($user?->Username ?: 'Usuario'),
            'Comentario_Revision' => trim($validated['comentario_revision']),
            'Fecha_Revision'      => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success'   => true,
            'message'   => 'Solicitud rechazada. La incidencia original no fue modificada.',
            'solicitud' => $solicitud->fresh(),
        ]);
    }

    /**
     * Aplica directamente códigos especiales de RH/Prenómina (PCS, PSS, SUSP, FEST, INC INT)
     * sin pasar por flujo de solicitud/autorización (protegido por can:actions.incidencias_editar).
     */
    public function aplicarIncidenciaDirecta(Request $request)
    {
        $validated = $request->validate([
            'n_empleado'      => ['required', 'integer'],
            'fecha'           => ['required', 'date'],
            'tipo_incidencia' => ['required', 'string', 'in:PCS,PSS,SUSP,FEST,INC INT'],
            'justificacion'   => ['nullable', 'string', 'max:1000'],
        ], [
            'tipo_incidencia.in' => 'El código seleccionado no es válido para aplicación directa.',
        ]);

        $nEmpleado = (int) $validated['n_empleado'];
        $fecha     = $validated['fecha'];

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
            return $bloqueo;
        }
        $tipo      = $validated['tipo_incidencia'];
        $justif    = trim((string) ($validated['justificacion'] ?? ''));

        $incidencia = Incidencia::updateOrCreate(
            [
                'N_Empleado' => $nEmpleado,
                'Fecha'      => $fecha,
            ],
            [
                'Tipo_Incidencia'           => $tipo,
                'Incidencia_Activa'         => 1,
                'Justificacion_Eliminacion' => null,
                'justificacion'             => $justif !== '' ? $justif : null,
            ]
        );

        $user = auth()->user();
        HistorialCambio::create([
            'Usuario_ID' => $user?->ID,
            'N_Empleado' => $nEmpleado,
            'Cambio'     => "Código RH aplicado directo en incidencias ({$fecha}): {$tipo}" . ($justif !== '' ? " — {$justif}" : ''),
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return response()->json([
            'success'    => true,
            'message'    => "Código {$tipo} aplicado correctamente.",
            'incidencia' => $incidencia,
        ]);
    }

    /**
     * Desactiva (soft-delete) una incidencia activa justificando su eliminación
     */
    public function desactivarIncidencia(Request $request, $id)
    {
        $request->validate([
            'justificacion' => 'required|string|min:4'
        ]);

        $incidencia = Incidencia::find($id);

        if (!$incidencia) {
            return response()->json(['success' => false, 'error' => 'Incidencia no encontrada.'], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($incidencia->N_Empleado)) {
            return $bloqueo;
        }

        $incidencia->update([
            'Incidencia_Activa' => 0,
            'Justificacion_Eliminacion' => $request->input('justificacion')
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Reporte: empleados sin marca (falta completa, sin entrada o sin salida) en una fecha específica
     */
    public function reporteSinChecar(Request $request)
    {
        $fecha = $request->input('fecha', Carbon::today()->toDateString());
        $departamento = $request->input('departamento');
        $sucursal = $request->input('sucursal');
        $puesto = $request->input('puesto');

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        $empleados = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->join('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->when($empleadosPermitidos !== null, fn($q) => $q->whereIn('personales.N_Empleado', $empleadosPermitidos))
            ->when($departamento, fn($q) => $q->where('puestos.Departamento', $departamento))
            ->when($sucursal, fn($q) => $q->where('laborales_empleado.Fisica', $sucursal))
            ->when($puesto, fn($q) => $q->where('puestos.Nombre_Puesto', $puesto))
            ->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'laborales_empleado.Fisica',
                'puestos.Nombre_Puesto',
                'puestos.Departamento',
            ])
            ->orderBy('personales.N_Empleado')
            ->get();

        $incidenciasDelDia = Incidencia::where('Fecha', $fecha)->get()->keyBy('N_Empleado');

        $enVacaciones = Vacacion::where('Estatus', 'APROBADO')
            ->whereRaw('? BETWEEN Fecha_Inicial AND Fecha_Final', [$fecha])
            ->pluck('N_Empleado')->flip();

        $enIncapacidad = Incapacidad::where('Estatus', 'APROBADO')
            ->whereRaw('? BETWEEN Fecha_Inicio AND Fecha_Fin', [$fecha])
            ->pluck('N_Empleado')->flip();

        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        $resultado = ['falta_completa' => [], 'sin_entrada' => [], 'sin_salida' => [], 'sin_conciliar' => []];

        foreach ($empleados as $emp) {
            $nEmp = $emp->N_Empleado;

            if (AsistenciaHelper::esDiaDescanso($nEmp, $fecha, $diasLaboralesMap) || isset($enVacaciones[$nEmp]) || isset($enIncapacidad[$nEmp])) {
                continue;
            }

            $fila = [
                'n_empleado' => $nEmp,
                'nombre' => $emp->Nombre_Completo,
                'sucursal' => $emp->Fisica,
                'puesto' => $emp->Nombre_Puesto,
                'departamento' => $emp->Departamento,
            ];

            $incidencia = $incidenciasDelDia->get($nEmp);

            if (!$incidencia) {
                $resultado['sin_conciliar'][] = $fila;
            } elseif ($incidencia->Tipo_Incidencia === 'Falta') {
                $resultado['falta_completa'][] = $fila;
            } elseif (empty($incidencia->Primera_Checada)) {
                $resultado['sin_entrada'][] = $fila;
            } elseif (empty($incidencia->Ultima_Checada)) {
                $resultado['sin_salida'][] = $fila;
            }
        }

        return response()->json($resultado);
    }

    /**
     * Reporte: puntualidad por empleado y comparativa por departamento en un rango de fechas
     */
    public function reportePuntualidad(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $departamento = $request->input('departamento');

        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        $empleados = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->join('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->when($empleadosPermitidos !== null, fn($q) => $q->whereIn('personales.N_Empleado', $empleadosPermitidos))
            ->when($departamento, fn($q) => $q->where('puestos.Departamento', $departamento))
            ->select([
                'personales.N_Empleado',
                'personales.Nombre_Completo',
                'puestos.Departamento',
                'laborales_empleado.Horario',
            ])
            ->orderBy('personales.N_Empleado')
            ->get();

        $incidenciasPorEmpleado = Incidencia::whereIn('N_Empleado', $empleados->pluck('N_Empleado'))
            ->whereBetween('Fecha', [$startDate, $endDate])
            ->where('Incidencia_Activa', 1)
            ->get()
            ->groupBy('N_Empleado');

        $ranking = [];
        $acumuladoPorDepto = [];

        foreach ($empleados as $emp) {
            $registros = $incidenciasPorEmpleado->get($emp->N_Empleado, collect());

            $aTiempo = $registros->where('Tipo_Incidencia', 'Asistencia')->count();
            $retardos = $registros->where('Tipo_Incidencia', 'Retardo')->count();
            $faltas = $registros->where('Tipo_Incidencia', 'Falta')->count();

            $horaEntradaEstablecida = \App\Support\AsistenciaHelper::horaEntradaEstablecida($emp->Horario);
            $entradaTs = strtotime($horaEntradaEstablecida);

            $sumaChecadaSecs = 0;
            $diasConEntrada = 0;
            foreach ($registros as $r) {
                if (!empty($r->Primera_Checada)) {
                    $sumaChecadaSecs += strtotime($r->Primera_Checada);
                    $diasConEntrada++;
                }
            }

            $horaPromedioEntrada = $diasConEntrada > 0 ? date('H:i', intdiv($sumaChecadaSecs, $diasConEntrada)) : null;
            $minutosPromedioTarde = $diasConEntrada > 0
                ? round((($sumaChecadaSecs / $diasConEntrada) - $entradaTs) / 60, 1)
                : null;
            $porcentajePuntualidad = ($aTiempo + $retardos) > 0
                ? round($aTiempo / ($aTiempo + $retardos) * 100, 1)
                : null;

            $ranking[] = [
                'n_empleado' => $emp->N_Empleado,
                'nombre' => $emp->Nombre_Completo,
                'departamento' => $emp->Departamento,
                'hora_promedio_entrada' => $horaPromedioEntrada,
                'minutos_promedio_tarde' => $minutosPromedioTarde,
                'a_tiempo' => $aTiempo,
                'retardos' => $retardos,
                'faltas' => $faltas,
                'porcentaje_puntualidad' => $porcentajePuntualidad,
            ];

            $dept = $emp->Departamento ?: 'Sin Departamento';
            if (!isset($acumuladoPorDepto[$dept])) {
                $acumuladoPorDepto[$dept] = ['a_tiempo' => 0, 'retardos' => 0, 'faltas' => 0];
            }
            $acumuladoPorDepto[$dept]['a_tiempo'] += $aTiempo;
            $acumuladoPorDepto[$dept]['retardos'] += $retardos;
            $acumuladoPorDepto[$dept]['faltas'] += $faltas;
        }

        $porDepartamento = [];
        foreach ($acumuladoPorDepto as $dept => $d) {
            $totalConsiderado = $d['a_tiempo'] + $d['retardos'];
            $porDepartamento[] = [
                'departamento' => $dept,
                'a_tiempo' => $d['a_tiempo'],
                'retardos' => $d['retardos'],
                'faltas' => $d['faltas'],
                'porcentaje_puntualidad' => $totalConsiderado > 0 ? round($d['a_tiempo'] / $totalConsiderado * 100, 1) : null,
            ];
        }

        usort($porDepartamento, fn($a, $b) => ($b['porcentaje_puntualidad'] ?? -1) <=> ($a['porcentaje_puntualidad'] ?? -1));

        return response()->json([
            'ranking' => $ranking,
            'por_departamento' => $porDepartamento,
        ]);
    }

    /**
     * Vista de los Reportes de Asistencia (Módulo Independiente)
     */
    public function reportesVista(Request $request)
    {
        $sucursalesList = DB::table('laborales_empleado')
            ->whereNotNull('Fisica')
            ->where('Fisica', '!=', '')
            ->distinct()
            ->orderBy('Fisica')
            ->pluck('Fisica');

        $puestosList = DB::table('puestos')
            ->whereNotNull('Nombre_Puesto')
            ->where('Nombre_Puesto', '!=', '')
            ->distinct()
            ->orderBy('Nombre_Puesto')
            ->pluck('Nombre_Puesto');

        $departamentosList = DB::table('puestos')
            ->whereNotNull('Departamento')
            ->where('Departamento', '!=', '')
            ->distinct()
            ->orderBy('Departamento')
            ->pluck('Departamento');

        return view('incidencias.reportes', compact('sucursalesList', 'puestosList', 'departamentosList'));
    }

    /**
     * Genera y descarga el archivo nativo de Prenómina (.xlsx) con el formato institucional
     * (Miércoles a Martes, nomenclatura, fórmulas de DÍAS / SÉPTIMO / TOTAL y columnas de Horas Extras).
     */
    public function exportarPrenomina(Request $request)
    {
        $hoyMx = now('America/Mexico_City');

        // Por defecto: semana Miércoles → Martes actual
        $defaultStart = $hoyMx->copy();
        while ($defaultStart->dayOfWeekIso !== 3) { // 3 = Miércoles
            $defaultStart->subDay();
        }
        $defaultEnd = $defaultStart->copy()->addDays(6);

        $startDate = $request->input('start_date', $defaultStart->toDateString());
        $endDate   = $request->input('end_date', $defaultEnd->toDateString());
        $tipoPago  = trim((string) $request->input('tipo_pago', 'Semanal'));

        // Candado por tipo de pago (12-15): la prenómina es parte del proceso de nómina → solo de su grupo.
        // "Todos" solo con los dos permisos (incluye a los que no tienen tipo de pago capturado)
        $usuarioPn = auth()->user();
        $todosPn = $tipoPago === '' || strcasecmp($tipoPago, 'Todos') === 0;
        if ($todosPn ? count($usuarioPn?->tiposPagoPermitidos() ?? []) !== 2 : !$usuarioPn?->puedeGestionarTipoPago($tipoPago)) {
            abort(403, $todosPn
                ? 'Para exportar la prenómina de "Todos" tu rol necesita permiso de personal Quincenal y Semanal.'
                : ($usuarioPn?->avisoParaTipoPago($tipoPago) ?? 'Sin permiso.'));
        }
        $sucursal  = trim((string) $request->input('sucursal', ''));
        $depto     = trim((string) $request->input('departamento', ''));

        $startCarbon = Carbon::parse($startDate)->startOfDay();
        $endCarbon   = Carbon::parse($endDate)->startOfDay();
        if ($endCarbon->lt($startCarbon)) {
            [$startCarbon, $endCarbon] = [$endCarbon, $startCarbon];
        }
        if ($startCarbon->diffInDays($endCarbon) > 15) {
            $endCarbon = $startCarbon->copy()->addDays(15);
        }

        $startStr = $startCarbon->toDateString();
        $endStr   = $endCarbon->toDateString();
        $semana   = (int) ($request->input('semana') ?: $endCarbon->isoWeek());
        $anio     = $endCarbon->year;

        $dates = [];
        for ($d = $startCarbon->copy(); $d->lte($endCarbon); $d->addDay()) {
            $dates[] = $d->copy();
        }
        $numDays = count($dates);

        // Consultar empleados activos filtrados por Tipo_Pago / Sucursal / Departamento (sin columna Gerente)
        $empleadosPermitidos = auth()->user()?->empleadosACargoIds();

        // Incluir activos + bajas con Fecha_Egreso >= inicio del periodo o incidencias dentro del periodo
        $bajasPnIds = DB::table('laborales_empleado as le')
            ->where('le.Estatus', 'BAJA')
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereExists(function ($sub) use ($startStr) {
                    $sub->select(DB::raw(1))
                        ->from('fechas_laborales as fl')
                        ->whereColumn('fl.N_Empleado', 'le.N_Empleado')
                        ->whereNotNull('fl.Fecha_Egreso')
                        ->where('fl.Fecha_Egreso', '>=', $startStr);
                })->orWhereExists(function ($sub) use ($startStr, $endStr) {
                    $sub->select(DB::raw(1))
                        ->from('incidencias as inc')
                        ->whereColumn('inc.N_Empleado', 'le.N_Empleado')
                        ->where('inc.Incidencia_Activa', 1)
                        ->whereBetween('inc.Fecha', [$startStr, $endStr]);
                });
            })
            ->pluck('le.N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->all();

        $empQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->leftJoin('usuarios as jefe', 'laborales_empleado.Jefe_Directo_ID', '=', 'jefe.ID')
            ->where(function ($q) use ($bajasPnIds) {
                $q->where('laborales_empleado.Estatus', 'ACTIVO');
                if (!empty($bajasPnIds)) {
                    $q->orWhereIn('personales.N_Empleado', $bajasPnIds);
                }
            })
            ->where('personales.N_Empleado', '>', 0);

        if ($empleadosPermitidos !== null) {
            $empQuery->whereIn('personales.N_Empleado', $empleadosPermitidos);
        }
        if ($tipoPago !== '' && strcasecmp($tipoPago, 'Todos') !== 0) {
            $empQuery->where('laborales_empleado.Tipo_Pago', $tipoPago);
        }
        if ($sucursal !== '') {
            $empQuery->where('laborales_empleado.Fisica', $sucursal);
        }
        if ($depto !== '') {
            $empQuery->where('puestos.Departamento', $depto);
        }

        $empleados = $empQuery->select([
            'personales.N_Empleado',
            'personales.Nombre_Completo',
            'laborales_empleado.Estatus as Estatus_Laboral',
            'laborales_empleado.Nomeclatura',
            'laborales_empleado.Fisica',
            'puestos.Nombre_Puesto',
            'jefe.Nombre as Responsable_Nombre',
        ])
            ->orderBy('personales.Nombre_Completo')
            ->get();

        $bajasPnFechaMap = [];
        $ultChecadaPnMap = [];
        if (!empty($bajasPnIds)) {
            $bajasPnFechaMap = DB::table('fechas_laborales')
                ->whereIn('N_Empleado', $bajasPnIds)
                ->whereNotNull('Fecha_Egreso')
                ->where('Fecha_Egreso', '!=', '')
                ->selectRaw('N_Empleado, MAX(Fecha_Egreso) as Fecha_Egreso')
                ->groupBy('N_Empleado')
                ->pluck('Fecha_Egreso', 'N_Empleado')
                ->all();

            $ultIncPn = Incidencia::whereIn('N_Empleado', $bajasPnIds)
                ->where('Incidencia_Activa', 1)
                ->where(function ($q) {
                    $q->where(fn ($s) => $s->whereNotNull('Primera_Checada')->where('Primera_Checada', '!=', ''))
                      ->orWhere(fn ($s) => $s->whereNotNull('Ultima_Checada')->where('Ultima_Checada', '!=', ''));
                })
                ->orderByDesc('Fecha')
                ->get(['N_Empleado', 'Fecha', 'Primera_Checada', 'Ultima_Checada']);

            foreach ($ultIncPn as $uInc) {
                $idB = (int) $uInc->N_Empleado;
                if (!isset($ultChecadaPnMap[$idB])) {
                    $horaUlt = !empty($uInc->Ultima_Checada) ? substr((string) $uInc->Ultima_Checada, 0, 5) : substr((string) $uInc->Primera_Checada, 0, 5);
                    $ultChecadaPnMap[$idB] = Carbon::parse($uInc->Fecha)->format('d/m/Y') . ($horaUlt ? " {$horaUlt}" : '');
                }
            }
        }

        // Precargar incidencias, vacaciones aprobadas, incapacidades y días laborales
        $incidentsMap = Incidencia::where('Incidencia_Activa', 1)
            ->whereBetween('Fecha', [$startStr, $endStr])
            ->get()
            ->groupBy(['N_Empleado', 'Fecha']);

        $vacations = Vacacion::where('Estatus', 'APROBADO')
            ->whereRaw('NOT (Fecha_Final < ? OR Fecha_Inicial > ?)', [$startStr, $endStr])
            ->get();
        $vacationsMap = [];
        foreach ($vacations as $vac) {
            $vacationsMap[(int) $vac->N_Empleado][] = [
                'start' => $vac->Fecha_Inicial,
                'end'   => $vac->Fecha_Final,
            ];
        }

        $incapacities = Incapacidad::where('Estatus', 'APROBADO')
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$startStr, $endStr])->get();
        $incapacitiesMap = [];
        foreach ($incapacities as $incap) {
            $incapacitiesMap[(int) $incap->N_Empleado][] = [
                'start' => $incap->Fecha_Inicio,
                'end'   => $incap->Fecha_Fin,
                'desc'  => mb_strtolower((string) ($incap->Descripcion ?? ''), 'UTF-8'),
            ];
        }

        $horasExtrasMap = HoraExtra::where('Estatus', HoraExtra::ESTATUS_APROBADO)
            ->whereBetween('Fecha', [$startStr, $endStr])
            ->get()
            ->groupBy(fn ($h) => (int) $h->N_Empleado);

        $diasLaboralesMap = AsistenciaHelper::cargarMapaDiasLaborales();

        // Mapeo de incapacidad a código de Prenómina
        $mapIncapacidadCode = function (string $desc): string {
            if (str_contains($desc, 'trayecto')) {
                return 'RTRAY';
            }
            if (str_contains($desc, 'trabajo') || str_contains($desc, 'riesgo') || str_contains($desc, 'accidente')) {
                return 'RTRAB';
            }
            if (str_contains($desc, 'interna')) {
                return 'INC INT';
            }

            return 'ENFG';
        };

        $mesesEs = [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SEPTIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];
        $diasEs = [
            1 => 'LUNES', 2 => 'MARTES', 3 => 'MIERCOLES',
            4 => 'JUEVES', 5 => 'VIERNES', 6 => 'SABADO', 7 => 'DOMINGO',
        ];

        $rangoTexto = $startCarbon->month === $endCarbon->month
            ? sprintf('%02d AL %02d %s %d', $startCarbon->day, $endCarbon->day, $mesesEs[$endCarbon->month], $anio)
            : sprintf('%02d %s AL %02d %s %d', $startCarbon->day, $mesesEs[$startCarbon->month], $endCarbon->day, $mesesEs[$endCarbon->month], $anio);

        // Construir Spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PRENOMINA');

        // Encabezado superior (Filas 1–11)
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', 'INCIDENCIAS PRENOMINA');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->setCellValue('A5', 'TIPO DE PAGO:');
        $sheet->setCellValue('B5', strtoupper($tipoPago ?: 'TODOS'));
        $sheet->setCellValue('A6', 'INCIDENCIAS');
        $sheet->setCellValue('A7', 'EJERCICIO ' . $anio);
        $sheet->setCellValue('A9', 'SEMANA:');
        $sheet->setCellValue('B9', $semana);
        $sheet->mergeCells('C9:G9');
        $sheet->setCellValue('C9', $rangoTexto);
        $sheet->getStyle('A5:G9')->getFont()->setBold(true)->setSize(10);

        // Nomenclatura de códigos (Cols. H–M)
        $leyendaIzq = [
            2 => ['FJ', 'FALTA JUSTIFICADA'],
            3 => ['A', 'ASISTENCIA'],
            4 => ['VAC', 'VACACIONES'],
            5 => ['FI', 'FALTA INJUSTIFICADA'],
            6 => ['PCS', 'PERMISO CON GOCE DE SUELDO'],
            7 => ['PSS', 'PERMISO SIN GOCE DE SUELDO'],
            8 => ['B', 'BAJA'],
            9 => ['INC INT', 'INCAPACIDAD INTERNA'],
            10 => ['SUSP', 'SUSPENSION'],
            11 => ['FEST', 'FESTIVO'],
        ];
        foreach ($leyendaIzq as $rowNum => [$cod, $desc]) {
            $sheet->setCellValue("H{$rowNum}", $cod);
            $sheet->setCellValue("I{$rowNum}", $desc);
            $sheet->getStyle("H{$rowNum}")->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle("I{$rowNum}")->getFont()->setSize(9);
        }

        $leyendaDer = [
            2 => ['RTRAB', 'RIESGO DE TRABAJO'],
            3 => ['RTRAY', 'RIESGO DE TRAYECTO'],
            4 => ['ENFG', 'ENFERMEDAD GENERAL'],
            5 => ['D', 'DESCANSO'],
        ];
        foreach ($leyendaDer as $rowNum => [$cod, $desc]) {
            $sheet->setCellValue("L{$rowNum}", $cod);
            $sheet->setCellValue("M{$rowNum}", $desc);
            $sheet->getStyle("L{$rowNum}")->getFont()->setBold(true)->setSize(9);
            $sheet->getStyle("M{$rowNum}")->getFont()->setSize(9);
        }

        // Notas (Col. P)
        $sheet->setCellValue('P3', 'NOTAS:');
        $sheet->setCellValue('P4', 'GENERADO DESDE SISTEMA DRRHH');
        $sheet->setCellValue('P5', 'SOPORTAR CON MEMORANDUM O PAPELETAS VACACIONES, PCS, PSS E INCAPACIDADES');
        $sheet->setCellValue('P6', 'HRS EXTRA Y COSTO CARGADOS AUTOMATICAMENTE DEL MODULO HORAS EXTRAS (IMPORTE CON FORMULA)');
        $sheet->getStyle('P3')->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('P4:P6')->getFont()->setSize(8)->getColor()->setRGB('475569');

        // Índices de columnas (sin Gerente):
        // 1=A Consecutivo, 2=B Num Emp, 3=C Nombre, 4=D Puesto, 5=E Razon Social, 6=F Sucursal, 7=G Responsable
        // 8 .. (7 + numDays): Días de la semana
        $firstDayColIdx = 8;
        $lastDayColIdx  = $firstDayColIdx + $numDays - 1;
        $colDiasIdx     = $lastDayColIdx + 1;
        $colSeptimoIdx  = $lastDayColIdx + 2;
        $colTotalIdx    = $lastDayColIdx + 3;
        $colSpacerIdx   = $lastDayColIdx + 4;
        $colHrsExtraIdx = $lastDayColIdx + 5;
        $colCostoIdx    = $lastDayColIdx + 6;
        $colImporteIdx  = $lastDayColIdx + 7;
        $colComentIdx   = $lastDayColIdx + 8;

        $firstDayCol = Coordinate::stringFromColumnIndex($firstDayColIdx);
        $lastDayCol  = Coordinate::stringFromColumnIndex($lastDayColIdx);
        $colDias     = Coordinate::stringFromColumnIndex($colDiasIdx);
        $colSeptimo  = Coordinate::stringFromColumnIndex($colSeptimoIdx);
        $colTotal    = Coordinate::stringFromColumnIndex($colTotalIdx);
        $colHrsExtra = Coordinate::stringFromColumnIndex($colHrsExtraIdx);
        $colCosto    = Coordinate::stringFromColumnIndex($colCostoIdx);
        $colImporte  = Coordinate::stringFromColumnIndex($colImporteIdx);
        $colComent   = Coordinate::stringFromColumnIndex($colComentIdx);

        // Fila 12: números de día sobre cada columna de fecha
        foreach ($dates as $i => $dCarbon) {
            $colL = Coordinate::stringFromColumnIndex($firstDayColIdx + $i);
            $sheet->setCellValue("{$colL}12", (int) $dCarbon->day);
            $sheet->getStyle("{$colL}12")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '1E3A8A']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
        }

        // Fila 13: encabezados de tabla
        $headersBase = [
            1 => 'CONSECUTIVO',
            2 => 'NUMERO EMPLEADO',
            3 => 'NOMBRE DEL TRABAJADOR',
            4 => 'PUESTO',
            5 => 'RAZON SOCIAL',
            6 => 'SUCURSAL',
            7 => 'RESPONSABLE',
        ];
        foreach ($headersBase as $idx => $label) {
            $colL = Coordinate::stringFromColumnIndex($idx);
            $sheet->setCellValue("{$colL}13", $label);
        }
        foreach ($dates as $i => $dCarbon) {
            $colL = Coordinate::stringFromColumnIndex($firstDayColIdx + $i);
            $sheet->setCellValue("{$colL}13", $diasEs[$dCarbon->dayOfWeekIso]);
        }
        $sheet->setCellValue("{$colDias}13", 'DIAS');
        $sheet->setCellValue("{$colSeptimo}13", 'SEPTIMO');
        $sheet->setCellValue("{$colTotal}13", 'TOTAL');
        $sheet->setCellValue("{$colHrsExtra}13", 'HRS EXTRA');
        $sheet->setCellValue("{$colCosto}13", 'COSTO');
        $sheet->setCellValue("{$colImporte}13", 'IMPORTE A PAGAR DE HORAS EXTRAS');
        $sheet->setCellValue("{$colComent}13", 'COMENTARIOS');

        $headerStyle = [
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $sheet->getStyle("A13:{$colTotal}13")->applyFromArray($headerStyle);
        $sheet->getStyle("{$colHrsExtra}13:{$colComent}13")->applyFromArray($headerStyle);
        $sheet->getRowDimension(13)->setRowHeight(28);

        // Colores por código de celda
        $codeFillColors = [
            'A'       => 'DCFCE7',
            'VAC'     => 'DBEAFE',
            'FJ'      => 'E0F2FE',
            'PCS'     => 'E0F2FE',
            'FEST'    => 'E0E7FF',
            'FI'      => 'FEE2E2',
            'PSS'     => 'FFEDD5',
            'SUSP'    => 'FECACA',
            'RTRAB'   => 'F3E8FF',
            'RTRAY'   => 'F3E8FF',
            'ENFG'    => 'F3E8FF',
            'INC INT' => 'F3E8FF',
            'D'       => 'F1F5F9',
            'B'       => 'FFE4E6',
        ];

        // Filas de datos (14+)
        $rowNum = 14;
        $consecutivo = 1;

        foreach ($empleados as $emp) {
            $empId = (int) $emp->N_Empleado;
            $esBaja = strtoupper((string) ($emp->Estatus_Laboral ?? '')) === 'BAJA';
            $fechaBaja = $esBaja ? ($bajasPnFechaMap[$empId] ?? null) : null;
            $nombreCelda = $emp->Nombre_Completo . ($esBaja ? ' [BAJA' . ($fechaBaja ? ' ' . Carbon::parse($fechaBaja)->format('d/m/Y') : '') . ']' : '');

            $sheet->setCellValue("A{$rowNum}", $consecutivo++);
            $sheet->setCellValue("B{$rowNum}", $empId);
            $sheet->setCellValue("C{$rowNum}", $nombreCelda);
            $sheet->setCellValue("D{$rowNum}", $emp->Nombre_Puesto ?: '');
            $sheet->setCellValue("E{$rowNum}", $emp->Nomeclatura ?: '');
            $sheet->setCellValue("F{$rowNum}", $emp->Fisica ?: '');
            $sheet->setCellValue("G{$rowNum}", $emp->Responsable_Nombre ?: '');

            $comentariosSemana = [];
            if ($esBaja) {
                $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('FFF1F2');
                $sheet->getStyle("C{$rowNum}")->getFont()->setBold(true)->getColor()->setRGB('BE123C');
                $fBajaTxt = $fechaBaja ? Carbon::parse($fechaBaja)->format('d/m/Y') : 'Sin fecha';
                $ultTxt = $ultChecadaPnMap[$empId] ?? 'Sin checada';
                $comentariosSemana[] = "• BAJA ({$fBajaTxt}) — Últ. checada: {$ultTxt}";
            }

            foreach ($dates as $i => $dCarbon) {
                $dateStr = $dCarbon->toDateString();
                $colL = Coordinate::stringFromColumnIndex($firstDayColIdx + $i);
                $esDescanso = AsistenciaHelper::esDiaDescanso($empId, $dCarbon, $diasLaboralesMap);
                $code = '';

                // Prioridad 0: Días posteriores a la baja
                if ($esBaja && $fechaBaja && $dateStr > $fechaBaja) {
                    $code = 'B';
                }

                // Prioridad 1: Vacaciones aprobadas
                if ($code === '' && isset($vacationsMap[$empId])) {
                    foreach ($vacationsMap[$empId] as $rng) {
                        if ($dateStr >= $rng['start'] && $dateStr <= $rng['end']) {
                            $code = 'VAC';
                            break;
                        }
                    }
                }

                // Prioridad 2: Incapacidades aprobadas
                if ($code === '' && isset($incapacitiesMap[$empId])) {
                    foreach ($incapacitiesMap[$empId] as $rng) {
                        if ($dateStr >= $rng['start'] && $dateStr <= $rng['end']) {
                            $code = $mapIncapacidadCode($rng['desc']);
                            break;
                        }
                    }
                }

                // Prioridad 3: Incidencias guardadas en BD
                if (isset($incidentsMap[$empId][$dateStr])) {
                    $incModel = $incidentsMap[$empId][$dateStr][0];
                    $type = (string) $incModel->Tipo_Incidencia;

                    if ($code === '') {
                        if ($type === 'Asistencia' || $type === 'A tiempo' || $type === '4' || $type === 'Retardo' || $type === '1') {
                            $code = 'A';
                        } elseif ($type === 'Falta' || $type === '2') {
                            $code = 'FI';
                        } elseif ($type === 'Justificado' || $type === '3' || $type === 'FJ') {
                            $code = 'FJ';
                        } elseif (in_array($type, ['PCS', 'PSS', 'SUSP', 'FEST', 'INC INT'], true)) {
                            $code = $type;
                        } else {
                            $code = 'FJ';
                        }
                    }
                }

                if ($code === '' && $esDescanso) {
                    $code = 'D';
                }

                $sheet->setCellValue("{$colL}{$rowNum}", $code);
                $sheet->getStyle("{$colL}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if (isset($codeFillColors[$code])) {
                    $sheet->getStyle("{$colL}{$rowNum}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB($codeFillColors[$code]);
                }
            }

            // Fórmulas vivas de Prenómina: DIAS pagados, SEPTIMO proporcional y TOTAL
            $dayRange = "{$firstDayCol}{$rowNum}:{$lastDayCol}{$rowNum}";
            $sheet->setCellValue(
                "{$colDias}{$rowNum}",
                "=COUNTIF({$dayRange},\"A\")+COUNTIF({$dayRange},\"VAC\")+COUNTIF({$dayRange},\"FJ\")+COUNTIF({$dayRange},\"PCS\")+COUNTIF({$dayRange},\"FEST\")"
            );
            $sheet->setCellValue("{$colSeptimo}{$rowNum}", "=ROUND({$colDias}{$rowNum}/6,2)");
            $sheet->setCellValue("{$colTotal}{$rowNum}", "={$colDias}{$rowNum}+{$colSeptimo}{$rowNum}");

            // Horas extras aprobadas en la semana (con fórmula viva en IMPORTE)
            $heList = $horasExtrasMap->get($empId);
            if ($heList && $heList->isNotEmpty()) {
                $totalHoras = round((float) $heList->sum('Horas'), 2);
                $totalImporte = round((float) $heList->sum('Importe'), 2);
                if ($totalHoras > 0) {
                    $costoUnit = round($totalImporte / $totalHoras, 2);
                    $sheet->setCellValue("{$colHrsExtra}{$rowNum}", $totalHoras);
                    $sheet->setCellValue("{$colCosto}{$rowNum}", $costoUnit);
                }
                foreach ($heList as $heRow) {
                    $fHe = $heRow->Fecha ? Carbon::parse($heRow->Fecha)->format('d/m/Y') : '';
                    $hrsFmt = rtrim(rtrim(number_format((float) $heRow->Horas, 2, '.', ''), '0'), '.');
                    $motivoHe = trim((string) ($heRow->Motivo ?: 'Sin motivo especificado'));
                    $prefijoFecha = $fHe ? "[{$fHe}] " : '';
                    $comentariosSemana[] = "• {$prefijoFecha}{$hrsFmt} hrs — {$motivoHe}";
                }
            }
            $comentariosUnicos = array_values(array_unique($comentariosSemana));
            $textoComentarios = implode("\n", $comentariosUnicos);
            $sheet->setCellValue("{$colImporte}{$rowNum}", "=IF(AND(ISNUMBER({$colHrsExtra}{$rowNum}),ISNUMBER({$colCosto}{$rowNum})),{$colHrsExtra}{$rowNum}*{$colCosto}{$rowNum},\"\")");
            $sheet->setCellValue("{$colComent}{$rowNum}", $textoComentarios);

            $sheet->getStyle("A{$rowNum}:B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$colDias}{$rowNum}:{$colTotal}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$colHrsExtra}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$colTotal}{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("{$colCosto}{$rowNum}:{$colImporte}{$rowNum}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle("{$colComent}{$rowNum}")->getAlignment()
                ->setWrapText(true)
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);

            if (!empty($comentariosUnicos)) {
                // Calcular altura estimada considerando saltos de línea y longitud (~46 chars por línea)
                $lineasEstimadas = 0;
                foreach ($comentariosUnicos as $linea) {
                    $lineasEstimadas += max(1, (int) ceil(mb_strlen($linea, 'UTF-8') / 46));
                }
                $sheet->getRowDimension($rowNum)->setRowHeight(max(20, $lineasEstimadas * 15 + 6));
            }

            $rowNum++;
        }

        $lastDataRow = max(14, $rowNum - 1);
        $borderStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            'font' => ['size' => 9],
        ];
        $sheet->getStyle("A14:{$colTotal}{$lastDataRow}")->applyFromArray($borderStyle);
        $sheet->getStyle("{$colHrsExtra}14:{$colComent}{$lastDataRow}")->applyFromArray($borderStyle);
        $sheet->getStyle("A14:{$colComent}{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        // Anchos de columna y congelar encabezados
        $widths = [
            'A' => 12, 'B' => 14, 'C' => 34, 'D' => 26, 'E' => 14, 'F' => 16, 'G' => 26,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        for ($c = $firstDayColIdx; $c <= $lastDayColIdx; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(11);
        }
        $sheet->getColumnDimension($colDias)->setWidth(8);
        $sheet->getColumnDimension($colSeptimo)->setWidth(10);
        $sheet->getColumnDimension($colTotal)->setWidth(9);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($colSpacerIdx))->setWidth(3);
        $sheet->getColumnDimension($colHrsExtra)->setWidth(11);
        $sheet->getColumnDimension($colCosto)->setWidth(10);
        $sheet->getColumnDimension($colImporte)->setWidth(18);
        $sheet->getColumnDimension($colComent)->setWidth(50);

        $sheet->freezePane('D14');

        $filename = "PRE_NOMINA_SEMANA_{$semana}_{$anio}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
