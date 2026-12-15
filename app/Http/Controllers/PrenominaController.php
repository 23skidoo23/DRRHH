<?php

namespace App\Http\Controllers;

use App\Models\HoraExtra;
use App\Models\Incapacidad;
use App\Models\Incidencia;
use App\Models\Personal;
use App\Models\Prenomina;
use App\Models\PrenominaAdjunto;
use App\Models\PrenominaMensaje;
use App\Models\Vacacion;
use App\Support\AsistenciaHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrenominaController extends Controller
{
    /**
     * Pantalla principal del módulo de Prenómina (Calendario + Listado + Workspace).
     */
    public function index(): View
    {
        $ahoraMx = now('America/Mexico_City');
        $hoyMx = $ahoraMx->toDateString();
        $mesActual = $ahoraMx->month;
        $anioActual = $ahoraMx->year;

        $prenominas = Prenomina::withCount([
                'adjuntos',
                'mensajes',
                'mensajes as correcciones_pendientes_count' => fn ($q) => $q
                    ->where('Tipo', PrenominaMensaje::TIPO_CORRECCION)
                    ->where('Resuelto', false),
            ])
            ->orderByDesc('Fecha_Cierre')
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $kpis = [
            'mes_actual' => Prenomina::whereYear('Fecha_Cierre', $anioActual)
                ->whereMonth('Fecha_Cierre', $mesActual)
                ->count(),
            'en_correccion' => Prenomina::where('Estatus', Prenomina::ESTATUS_CORRECCION)->count(),
            'activas'       => Prenomina::whereIn('Estatus', [Prenomina::ESTATUS_PROGRAMADA, Prenomina::ESTATUS_EN_PROCESO])->count(),
            'cerradas'      => Prenomina::where('Estatus', Prenomina::ESTATUS_CERRADA)->count(),
        ];

        $tiposPago = Prenomina::TIPOS_PAGO;
        $estatusLabels = Prenomina::ESTATUS_LABELS;

        return view('prenomina.index', compact(
            'prenominas',
            'kpis',
            'hoyMx',
            'mesActual',
            'anioActual',
            'tiposPago',
            'estatusLabels'
        ));
    }

    /**
     * Feed JSON de prenóminas para el calendario mensual.
     */
    public function eventos(Request $request): JsonResponse
    {
        $anio = (int) $request->query('year', now('America/Mexico_City')->year);
        $mes  = (int) $request->query('month', now('America/Mexico_City')->month);

        $inicio = Carbon::create($anio, $mes, 1)->startOfMonth()->subDays(7)->toDateString();
        $fin    = Carbon::create($anio, $mes, 1)->endOfMonth()->addDays(7)->toDateString();

        $items = Prenomina::withCount([
                'adjuntos',
                'mensajes',
                'mensajes as correcciones_pendientes_count' => fn ($q) => $q
                    ->where('Tipo', PrenominaMensaje::TIPO_CORRECCION)
                    ->where('Resuelto', false),
            ])
            ->whereBetween('Fecha_Cierre', [$inicio, $fin])
            ->orderBy('Fecha_Cierre')
            ->orderBy('id')
            ->get()
            ->map(fn (Prenomina $p) => $this->serializeSummary($p))
            ->values();

        return response()->json([
            'success'    => true,
            'prenominas' => $items,
        ]);
    }

    /**
     * Devuelve en vivo la tabla de Prenómina/Incidencias del periodo de esta prenómina
     * (misma lógica que exportarPrenomina: Vacaciones, Incapacidades, Incidencias y Horas Extras aprobadas).
     */
    public function incidenciasData(int $id): JsonResponse
    {
        $prenomina = Prenomina::find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        if (empty($prenomina->Periodo_Inicio) || empty($prenomina->Periodo_Fin)) {
            return response()->json([
                'success'    => true,
                'has_period' => false,
                'message'    => 'Define el Periodo Inicio y Periodo Fin (en Editar) para cargar automáticamente las incidencias y horas extras.',
            ]);
        }

        $startCarbon = Carbon::parse($prenomina->Periodo_Inicio)->startOfDay();
        $endCarbon = Carbon::parse($prenomina->Periodo_Fin)->startOfDay();
        if ($endCarbon->lt($startCarbon)) {
            [$startCarbon, $endCarbon] = [$endCarbon, $startCarbon];
        }
        if ($startCarbon->diffInDays($endCarbon) > 31) {
            $endCarbon = $startCarbon->copy()->addDays(31);
        }

        $startStr = $startCarbon->toDateString();
        $endStr = $endCarbon->toDateString();

        $diasCortos = [1 => 'L', 2 => 'Ma', 3 => 'Mi', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];
        $dates = [];
        for ($d = $startCarbon->copy(); $d->lte($endCarbon); $d->addDay()) {
            $dates[] = [
                'iso'        => $d->toDateString(),
                'day'        => $d->format('d'),
                'weekday'    => $diasCortos[$d->dayOfWeekIso] ?? '',
                'is_sunday'  => $d->dayOfWeekIso === 7,
                'full_label' => $d->format('d/m/Y'),
            ];
        }

        $empQuery = Personal::join('laborales_empleado', 'personales.N_Empleado', '=', 'laborales_empleado.N_Empleado')
            ->leftJoin('puestos', 'laborales_empleado.ID_Puesto', '=', 'puestos.ID')
            ->where('laborales_empleado.Estatus', 'ACTIVO')
            ->where('personales.N_Empleado', '>', 0);

        $tipoPago = trim((string) $prenomina->Tipo_Pago);
        if (in_array($tipoPago, ['Semanal', 'Quincenal'], true)) {
            $empQuery->where('laborales_empleado.Tipo_Pago', $tipoPago);
        }

        $empleados = $empQuery->select([
            'personales.N_Empleado',
            'personales.Nombre_Completo',
            'laborales_empleado.Fisica',
            'laborales_empleado.Nomeclatura',
            'laborales_empleado.Tipo_Pago',
            'puestos.Nombre_Puesto',
        ])
            ->orderBy('personales.Nombre_Completo')
            ->get();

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
            ->whereRaw('NOT (Fecha_Fin < ? OR Fecha_Inicio > ?)', [$startStr, $endStr])
            ->get();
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

        $paidCodes = ['A', 'VAC', 'FJ', 'PCS', 'FEST'];
        $rows = [];
        $sucursalesSet = [];
        $totFaltas = 0;
        $totVac = 0;
        $totIncap = 0;
        $totHrsExtra = 0.0;
        $totImporteHe = 0.0;

        foreach ($empleados as $emp) {
            $empId = (int) $emp->N_Empleado;
            $sucursal = $emp->Fisica ?: '—';
            if ($sucursal !== '—') {
                $sucursalesSet[$sucursal] = true;
            }

            $dayCodes = [];
            $diasPagados = 0;
            $tieneNovedad = false;

            foreach ($dates as $dInfo) {
                $dateStr = $dInfo['iso'];
                $esDescanso = AsistenciaHelper::esDiaDescanso($empId, $dateStr, $diasLaboralesMap);
                $code = '';

                if (isset($vacationsMap[$empId])) {
                    foreach ($vacationsMap[$empId] as $rng) {
                        if ($dateStr >= $rng['start'] && $dateStr <= $rng['end']) {
                            $code = 'VAC';
                            break;
                        }
                    }
                }

                if ($code === '' && isset($incapacitiesMap[$empId])) {
                    foreach ($incapacitiesMap[$empId] as $rng) {
                        if ($dateStr >= $rng['start'] && $dateStr <= $rng['end']) {
                            $code = $mapIncapacidadCode($rng['desc']);
                            break;
                        }
                    }
                }

                if ($code === '' && isset($incidentsMap[$empId][$dateStr])) {
                    $type = (string) $incidentsMap[$empId][$dateStr][0]->Tipo_Incidencia;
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

                if ($code === '' && $esDescanso) {
                    $code = 'D';
                }

                if (in_array($code, $paidCodes, true)) {
                    $diasPagados++;
                }
                if ($code === 'FI') {
                    $totFaltas++;
                    $tieneNovedad = true;
                } elseif ($code === 'VAC') {
                    $totVac++;
                    $tieneNovedad = true;
                } elseif (in_array($code, ['ENFG', 'RTRAB', 'RTRAY', 'INC INT'], true)) {
                    $totIncap++;
                    $tieneNovedad = true;
                } elseif (in_array($code, ['FJ', 'PCS', 'PSS', 'SUSP', 'FEST'], true)) {
                    $tieneNovedad = true;
                }

                $dayCodes[] = $code;
            }

            $septimo = round($diasPagados / 6, 2);
            $totalDias = round($diasPagados + $septimo, 2);

            $heList = $horasExtrasMap->get($empId);
            $hrsExtra = 0.0;
            $costoHora = 0.0;
            $importeHe = 0.0;
            $comentariosHe = [];

            if ($heList && $heList->isNotEmpty()) {
                $hrsExtra = round((float) $heList->sum('Horas'), 2);
                $importeHe = round((float) $heList->sum('Importe'), 2);
                if ($hrsExtra > 0) {
                    $costoHora = round($importeHe / $hrsExtra, 2);
                    $tieneNovedad = true;
                }
                foreach ($heList as $heRow) {
                    $fHe = $heRow->Fecha ? Carbon::parse($heRow->Fecha)->format('d/m/Y') : '';
                    $hrsFmt = rtrim(rtrim(number_format((float) $heRow->Horas, 2, '.', ''), '0'), '.');
                    $motivoHe = trim((string) ($heRow->Motivo ?: 'Sin motivo'));
                    $comentariosHe[] = ($fHe ? "[{$fHe}] " : '') . "{$hrsFmt} hrs — {$motivoHe}";
                }
                $totHrsExtra += $hrsExtra;
                $totImporteHe += $importeHe;
            }

            $rows[] = [
                'n_empleado'     => $empId,
                'nombre'         => $emp->Nombre_Completo,
                'puesto'         => $emp->Nombre_Puesto ?: '—',
                'razon_social'   => $emp->Nomeclatura ?: '—',
                'sucursal'       => $sucursal,
                'tipo_pago'      => $emp->Tipo_Pago ?: '—',
                'days'           => $dayCodes,
                'dias'           => $diasPagados,
                'septimo'        => $septimo,
                'total'          => $totalDias,
                'hrs_extra'      => $hrsExtra,
                'costo_hora'     => $costoHora,
                'importe_he'     => $importeHe,
                'comentarios_he' => $comentariosHe,
                'tiene_novedad'  => $tieneNovedad,
            ];
        }

        $sucursales = array_keys($sucursalesSet);
        sort($sucursales);

        return response()->json([
            'success'      => true,
            'has_period'   => true,
            'periodo'      => [
                'start'     => $startStr,
                'end'       => $endStr,
                'start_fmt' => $startCarbon->format('d/m/Y'),
                'end_fmt'   => $endCarbon->format('d/m/Y'),
                'tipo_pago' => $tipoPago,
                'semana'    => $prenomina->Numero_Semana ?: $startCarbon->isoWeek(),
            ],
            'dates'        => $dates,
            'sucursales'   => $sucursales,
            'summary'      => [
                'empleados'     => count($rows),
                'faltas'        => $totFaltas,
                'vacaciones'    => $totVac,
                'incapacidades' => $totIncap,
                'hrs_extra'     => round($totHrsExtra, 2),
                'importe_he'    => round($totImporteHe, 2),
            ],
            'rows'         => $rows,
        ]);
    }

    /**
     * Página dedicada de detalle completo de una prenómina (estatus, adjuntos con vista previa, chat y correcciones).
     */
    public function detalle(int $id): View
    {
        $prenomina = Prenomina::with(['adjuntos', 'mensajes'])->findOrFail($id);
        $prenominaData = $this->serializeDetail($prenomina);
        $tiposPago = Prenomina::TIPOS_PAGO;
        $estatusLabels = Prenomina::ESTATUS_LABELS;

        return view('prenomina.show', compact(
            'prenomina',
            'prenominaData',
            'tiposPago',
            'estatusLabels'
        ));
    }

    /**
     * Detalle completo de una prenómina (datos + adjuntos + hilo de conversación y correcciones).
     */
    public function show(int $id): JsonResponse
    {
        $prenomina = Prenomina::with(['adjuntos', 'mensajes'])->find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        return response()->json([
            'success'   => true,
            'prenomina' => $this->serializeDetail($prenomina),
        ]);
    }

    /**
     * Programa una nueva fecha de prenómina en el calendario (RH / Admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titulo'         => ['required', 'string', 'min:3', 'max:160'],
            'tipo_pago'      => ['required', 'string', Rule::in(Prenomina::TIPOS_PAGO)],
            'fecha_cierre'   => ['required', 'date'],
            'periodo_inicio' => ['nullable', 'date'],
            'periodo_fin'    => ['nullable', 'date', 'after_or_equal:periodo_inicio'],
            'numero_semana'  => ['nullable', 'integer', 'min:1', 'max:53'],
            'descripcion'    => ['nullable', 'string', 'max:2000'],
        ], [
            'titulo.required'            => 'Ingresa un título para la prenómina.',
            'fecha_cierre.required'      => 'Selecciona el día en que se realiza la prenómina.',
            'periodo_fin.after_or_equal' => 'El fin del periodo debe ser igual o posterior al inicio.',
        ]);

        $user = auth()->user();
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');

        $fechaCierre = $validated['fecha_cierre'];
        $numSemana = $validated['numero_semana'] ?? Carbon::parse($fechaCierre)->isoWeek();

        $prenomina = Prenomina::create([
            'Titulo'         => trim($validated['titulo']),
            'Tipo_Pago'      => $validated['tipo_pago'],
            'Fecha_Cierre'   => $fechaCierre,
            'Periodo_Inicio' => $validated['periodo_inicio'] ?: null,
            'Periodo_Fin'    => $validated['periodo_fin'] ?: null,
            'Numero_Semana'  => $numSemana,
            'Estatus'        => Prenomina::ESTATUS_PROGRAMADA,
            'Descripcion'    => $validated['descripcion'] ? trim($validated['descripcion']) : null,
            'Creado_Por'     => $user?->ID,
            'Creado_Nombre'  => $nombreUsuario,
        ]);

        PrenominaMensaje::create([
            'prenomina_id'   => $prenomina->id,
            'Tipo'           => PrenominaMensaje::TIPO_SISTEMA,
            'Mensaje'        => "Prenómina programada para el " . Carbon::parse($fechaCierre)->format('d/m/Y') . " ({$prenomina->Tipo_Pago}).",
            'Usuario_ID'     => $user?->ID,
            'Usuario_Nombre' => $nombreUsuario,
            'Usuario_Rol'    => $user?->Rol ?: '',
        ]);

        $prenomina->load(['adjuntos', 'mensajes']);

        return response()->json([
            'success'   => true,
            'message'   => 'Fecha de prenómina programada en el calendario.',
            'prenomina' => $this->serializeDetail($prenomina),
        ]);
    }

    /**
     * Edita datos o estatus de una prenómina (RH / Admin).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $prenomina = Prenomina::find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        $validated = $request->validate([
            'titulo'         => ['sometimes', 'required', 'string', 'min:3', 'max:160'],
            'tipo_pago'      => ['sometimes', 'required', 'string', Rule::in(Prenomina::TIPOS_PAGO)],
            'fecha_cierre'   => ['sometimes', 'required', 'date'],
            'periodo_inicio' => ['nullable', 'date'],
            'periodo_fin'    => ['nullable', 'date', 'after_or_equal:periodo_inicio'],
            'numero_semana'  => ['nullable', 'integer', 'min:1', 'max:53'],
            'estatus'        => ['sometimes', 'required', 'string', Rule::in(array_keys(Prenomina::ESTATUS_LABELS))],
            'descripcion'    => ['nullable', 'string', 'max:2000'],
        ]);

        $user = auth()->user();
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');
        $estatusAnterior = $prenomina->Estatus;

        $updates = [];
        if (array_key_exists('titulo', $validated)) {
            $updates['Titulo'] = trim($validated['titulo']);
        }
        if (array_key_exists('tipo_pago', $validated)) {
            $updates['Tipo_Pago'] = $validated['tipo_pago'];
        }
        if (array_key_exists('fecha_cierre', $validated)) {
            $updates['Fecha_Cierre'] = $validated['fecha_cierre'];
        }
        if (array_key_exists('periodo_inicio', $validated)) {
            $updates['Periodo_Inicio'] = $validated['periodo_inicio'] ?: null;
        }
        if (array_key_exists('periodo_fin', $validated)) {
            $updates['Periodo_Fin'] = $validated['periodo_fin'] ?: null;
        }
        if (array_key_exists('numero_semana', $validated)) {
            $updates['Numero_Semana'] = $validated['numero_semana'] ?: null;
        }
        if (array_key_exists('descripcion', $validated)) {
            $updates['Descripcion'] = $validated['descripcion'] ? trim($validated['descripcion']) : null;
        }
        if (array_key_exists('estatus', $validated)) {
            $updates['Estatus'] = $validated['estatus'];
            if ($validated['estatus'] === Prenomina::ESTATUS_CERRADA) {
                $updates['Cerrado_Por'] = $user?->ID;
                $updates['Cerrado_Nombre'] = $nombreUsuario;
                $updates['Cerrado_Fecha'] = now('America/Mexico_City');
            } elseif ($estatusAnterior === Prenomina::ESTATUS_CERRADA) {
                $updates['Cerrado_Por'] = null;
                $updates['Cerrado_Nombre'] = null;
                $updates['Cerrado_Fecha'] = null;
            }
        }

        $prenomina->update($updates);

        if (isset($updates['Estatus']) && $updates['Estatus'] !== $estatusAnterior) {
            $labelNuevo = Prenomina::ESTATUS_LABELS[$updates['Estatus']] ?? $updates['Estatus'];
            PrenominaMensaje::create([
                'prenomina_id'   => $prenomina->id,
                'Tipo'           => PrenominaMensaje::TIPO_SISTEMA,
                'Mensaje'        => "Estatus actualizado a: {$labelNuevo}.",
                'Usuario_ID'     => $user?->ID,
                'Usuario_Nombre' => $nombreUsuario,
                'Usuario_Rol'    => $user?->Rol ?: '',
            ]);
        }

        $prenomina->load(['adjuntos', 'mensajes']);

        return response()->json([
            'success'   => true,
            'message'   => 'Prenómina actualizada correctamente.',
            'prenomina' => $this->serializeDetail($prenomina),
        ]);
    }

    /**
     * Elimina una prenómina y sus archivos adjuntos (RH / Admin).
     */
    public function destroy(int $id): JsonResponse
    {
        $prenomina = Prenomina::with('adjuntos')->find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        foreach ($prenomina->adjuntos as $adj) {
            if ($adj->Ruta_Archivo && Storage::disk('local')->exists($adj->Ruta_Archivo)) {
                Storage::disk('local')->delete($adj->Ruta_Archivo);
            }
        }
        Storage::disk('local')->deleteDirectory("prenominas/{$prenomina->id}");

        $prenomina->delete();

        return response()->json([
            'success' => true,
            'message' => 'Prenómina eliminada del calendario.',
        ]);
    }

    /**
     * Sube un documento adjunto dentro de una prenómina.
     */
    public function subirAdjunto(Request $request, int $id): JsonResponse
    {
        $prenomina = Prenomina::find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        $request->validate([
            'archivo' => [
                'required',
                'file',
                'max:20480',
                'extensions:pdf,xlsx,xls,csv,doc,docx,jpg,jpeg,png,zip',
            ],
        ], [
            'archivo.required'   => 'Selecciona un archivo para adjuntar.',
            'archivo.max'        => 'El archivo no puede exceder los 20 MB.',
            'archivo.extensions' => 'Formato permitido: PDF, Excel (XLSX/XLS/CSV), Word (DOC/DOCX), imagen (JPG/PNG) o ZIP.',
        ]);

        $file = $request->file('archivo');
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension());
        $safeBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'documento';
        $storedName = now('America/Mexico_City')->format('Ymd_His') . '_' . Str::random(6) . '_' . Str::limit($safeBase, 60, '') . '.' . $ext;
        $path = $file->storeAs("prenominas/{$prenomina->id}", $storedName, 'local');

        $user = auth()->user();
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');

        $adjunto = PrenominaAdjunto::create([
            'prenomina_id'    => $prenomina->id,
            'Nombre_Original' => $originalName,
            'Ruta_Archivo'    => $path,
            'Mime_Type'       => $file->getClientMimeType(),
            'Tamano_Bytes'    => (int) $file->getSize(),
            'Subido_Por'      => $user?->ID,
            'Subido_Nombre'   => $nombreUsuario,
            'Subido_Rol'      => $user?->Rol ?: '',
        ]);

        // Si estaba PROGRAMADA, al subir el primer documento pasa automáticamente a EN_PROCESO
        if ($prenomina->Estatus === Prenomina::ESTATUS_PROGRAMADA) {
            $prenomina->update(['Estatus' => Prenomina::ESTATUS_EN_PROCESO]);
        }

        PrenominaMensaje::create([
            'prenomina_id'   => $prenomina->id,
            'Tipo'           => PrenominaMensaje::TIPO_SISTEMA,
            'Mensaje'        => "Adjuntó el documento: {$originalName}",
            'Usuario_ID'     => $user?->ID,
            'Usuario_Nombre' => $nombreUsuario,
            'Usuario_Rol'    => $user?->Rol ?: '',
        ]);

        $prenomina->load(['adjuntos', 'mensajes']);

        return response()->json([
            'success'   => true,
            'message'   => 'Documento adjuntado correctamente.',
            'adjunto'   => $adjunto,
            'prenomina' => $this->serializeDetail($prenomina),
        ]);
    }

    /**
     * Descarga un documento adjunto de una prenómina.
     */
    public function descargarAdjunto(int $id, int $adjuntoId): StreamedResponse
    {
        $adjunto = PrenominaAdjunto::where('prenomina_id', $id)->findOrFail($adjuntoId);

        if (!$adjunto->Ruta_Archivo || !Storage::disk('local')->exists($adjunto->Ruta_Archivo)) {
            abort(404, 'El archivo ya no existe en el servidor.');
        }

        return Storage::disk('local')->download($adjunto->Ruta_Archivo, $adjunto->Nombre_Original);
    }

    /**
     * Sirve un adjunto inline (PDF o imagen) para la vista previa integrada.
     */
    public function verAdjunto(int $id, int $adjuntoId): BinaryFileResponse
    {
        $adjunto = PrenominaAdjunto::where('prenomina_id', $id)->findOrFail($adjuntoId);

        if (!$adjunto->Ruta_Archivo || !Storage::disk('local')->exists($adjunto->Ruta_Archivo)) {
            abort(404, 'El archivo ya no existe en el servidor.');
        }

        $fullPath = Storage::disk('local')->path($adjunto->Ruta_Archivo);
        $mime = $adjunto->Mime_Type ?: (mime_content_type($fullPath) ?: 'application/octet-stream');

        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($adjunto->Nombre_Original) . '"',
        ]);
    }

    /**
     * Genera una vista previa JSON (hasta 120 filas) de un adjunto Excel/CSV usando PhpSpreadsheet.
     */
    public function previewExcel(int $id, int $adjuntoId): JsonResponse
    {
        $adjunto = PrenominaAdjunto::where('prenomina_id', $id)->findOrFail($adjuntoId);

        if (!$adjunto->Ruta_Archivo || !Storage::disk('local')->exists($adjunto->Ruta_Archivo)) {
            return response()->json(['success' => false, 'error' => 'El archivo ya no existe en el servidor.'], 404);
        }

        $ext = strtolower(pathinfo($adjunto->Nombre_Original, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return response()->json(['success' => false, 'error' => 'Este archivo no es una hoja de cálculo.'], 422);
        }

        try {
            $fullPath = Storage::disk('local')->path($adjunto->Ruta_Archivo);
            $reader = IOFactory::createReaderForFile($fullPath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($fullPath);
            $sheet = $spreadsheet->getActiveSheet();

            $highestRow = min((int) $sheet->getHighestRow(), 120);
            $highestColIndex = min(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn()), 30);

            $rows = [];
            for ($r = 1; $r <= $highestRow; $r++) {
                $rowVals = [];
                $hasData = false;
                for ($c = 1; $c <= $highestColIndex; $c++) {
                    $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c) . $r;
                    $val = $sheet->getCell($coord)->getFormattedValue();
                    $strVal = is_scalar($val) ? (string) $val : '';
                    if ($strVal !== '') {
                        $hasData = true;
                    }
                    $rowVals[] = $strVal;
                }
                if ($hasData) {
                    $rows[] = $rowVals;
                }
            }

            return response()->json([
                'success'    => true,
                'sheet_name' => $sheet->getTitle(),
                'total_rows' => (int) $sheet->getHighestRow(),
                'truncated'  => (int) $sheet->getHighestRow() > 120,
                'rows'       => $rows,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => 'No se pudo generar la vista previa del archivo Excel: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Elimina un documento adjunto (quien lo subió o quien tiene permiso de gestionar prenóminas).
     */
    public function eliminarAdjunto(int $id, int $adjuntoId): JsonResponse
    {
        $adjunto = PrenominaAdjunto::where('prenomina_id', $id)->find($adjuntoId);
        if (!$adjunto) {
            return response()->json(['success' => false, 'error' => 'Documento no encontrado.'], 404);
        }

        $user = auth()->user();
        $puedeEliminar = $user && (
            $user->can('actions.prenomina_gestionar')
            || (int) $adjunto->Subido_Por === (int) $user->ID
        );

        if (!$puedeEliminar) {
            return response()->json([
                'success' => false,
                'error'   => 'Solo quien subió el documento o RH/Admin puede eliminarlo.',
            ], 403);
        }

        $nombreDoc = $adjunto->Nombre_Original;
        if ($adjunto->Ruta_Archivo && Storage::disk('local')->exists($adjunto->Ruta_Archivo)) {
            Storage::disk('local')->delete($adjunto->Ruta_Archivo);
        }
        $adjunto->delete();

        $nombreUsuario = $user->Nombre ?: ($user->Username ?: 'Usuario');
        PrenominaMensaje::create([
            'prenomina_id'   => $id,
            'Tipo'           => PrenominaMensaje::TIPO_SISTEMA,
            'Mensaje'        => "Eliminó el documento: {$nombreDoc}",
            'Usuario_ID'     => $user->ID,
            'Usuario_Nombre' => $nombreUsuario,
            'Usuario_Rol'    => $user->Rol ?: '',
        ]);

        $prenomina = Prenomina::with(['adjuntos', 'mensajes'])->find($id);

        return response()->json([
            'success'   => true,
            'message'   => 'Documento eliminado.',
            'prenomina' => $prenomina ? $this->serializeDetail($prenomina) : null,
        ]);
    }

    /**
     * Publica un comentario o una notificación de corrección dentro del hilo de la prenómina.
     */
    public function enviarMensaje(Request $request, int $id): JsonResponse
    {
        $prenomina = Prenomina::find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        $validated = $request->validate([
            'tipo'    => ['required', 'string', Rule::in([PrenominaMensaje::TIPO_COMENTARIO, PrenominaMensaje::TIPO_CORRECCION])],
            'mensaje' => ['required', 'string', 'min:2', 'max:3000'],
        ], [
            'mensaje.required' => 'Escribe un mensaje antes de enviar.',
            'mensaje.min'      => 'El mensaje es demasiado corto.',
        ]);

        $user = auth()->user();
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');
        $tipo = $validated['tipo'];

        PrenominaMensaje::create([
            'prenomina_id'   => $prenomina->id,
            'Tipo'           => $tipo,
            'Mensaje'        => trim($validated['mensaje']),
            'Resuelto'       => false,
            'Usuario_ID'     => $user?->ID,
            'Usuario_Nombre' => $nombreUsuario,
            'Usuario_Rol'    => $user?->Rol ?: '',
        ]);

        // Al notificar una corrección, marcar la prenómina en estatus CORRECCION (si no está cerrada)
        if ($tipo === PrenominaMensaje::TIPO_CORRECCION && $prenomina->Estatus !== Prenomina::ESTATUS_CERRADA) {
            $prenomina->update(['Estatus' => Prenomina::ESTATUS_CORRECCION]);
        } elseif ($prenomina->Estatus === Prenomina::ESTATUS_PROGRAMADA) {
            $prenomina->update(['Estatus' => Prenomina::ESTATUS_EN_PROCESO]);
        }

        $prenomina->load(['adjuntos', 'mensajes']);

        return response()->json([
            'success'   => true,
            'message'   => $tipo === PrenominaMensaje::TIPO_CORRECCION
                ? 'Corrección notificada en la prenómina.'
                : 'Comentario publicado.',
            'prenomina' => $this->serializeDetail($prenomina),
        ]);
    }

    /**
     * Marca una notificación de corrección como resuelta.
     */
    public function resolverCorreccion(Request $request, int $id, int $mensajeId): JsonResponse
    {
        $prenomina = Prenomina::find($id);
        if (!$prenomina) {
            return response()->json(['success' => false, 'error' => 'Prenómina no encontrada.'], 404);
        }

        $msg = PrenominaMensaje::where('prenomina_id', $id)
            ->where('Tipo', PrenominaMensaje::TIPO_CORRECCION)
            ->find($mensajeId);

        if (!$msg) {
            return response()->json(['success' => false, 'error' => 'Notificación de corrección no encontrada.'], 404);
        }

        $user = auth()->user();
        $nombreUsuario = $user?->Nombre ?: ($user?->Username ?: 'Usuario');
        $ahoraMx = now('America/Mexico_City');

        $msg->update([
            'Resuelto'        => true,
            'Resuelto_Por'    => $user?->ID,
            'Resuelto_Nombre' => $nombreUsuario,
            'Resuelto_Fecha'  => $ahoraMx,
        ]);

        // Si ya no quedan correcciones pendientes y el estatus era CORRECCION, volver a EN_PROCESO
        $restantes = PrenominaMensaje::where('prenomina_id', $id)
            ->where('Tipo', PrenominaMensaje::TIPO_CORRECCION)
            ->where('Resuelto', false)
            ->count();

        if ($restantes === 0 && $prenomina->Estatus === Prenomina::ESTATUS_CORRECCION) {
            $prenomina->update(['Estatus' => Prenomina::ESTATUS_EN_PROCESO]);
        }

        PrenominaMensaje::create([
            'prenomina_id'   => $id,
            'Tipo'           => PrenominaMensaje::TIPO_SISTEMA,
            'Mensaje'        => "Marcó como resuelta la corrección: \"" . Str::limit($msg->Mensaje, 90) . "\"",
            'Usuario_ID'     => $user?->ID,
            'Usuario_Nombre' => $nombreUsuario,
            'Usuario_Rol'    => $user?->Rol ?: '',
        ]);

        $prenomina->load(['adjuntos', 'mensajes']);

        return response()->json([
            'success'   => true,
            'message'   => 'Corrección marcada como resuelta.',
            'prenomina' => $this->serializeDetail($prenomina),
        ]);
    }

    /**
     * Serializa el resumen para tarjetas del calendario.
     */
    private function serializeSummary(Prenomina $p): array
    {
        return [
            'id'                      => $p->id,
            'titulo'                  => $p->Titulo,
            'tipo_pago'               => $p->Tipo_Pago,
            'fecha_cierre'            => $p->Fecha_Cierre,
            'fecha_cierre_fmt'        => Carbon::parse($p->Fecha_Cierre)->format('d/m/Y'),
            'periodo_inicio'          => $p->Periodo_Inicio,
            'periodo_fin'             => $p->Periodo_Fin,
            'numero_semana'           => $p->Numero_Semana,
            'estatus'                 => $p->Estatus,
            'estatus_label'           => Prenomina::ESTATUS_LABELS[$p->Estatus] ?? $p->Estatus,
            'adjuntos_count'          => (int) ($p->adjuntos_count ?? 0),
            'mensajes_count'          => (int) ($p->mensajes_count ?? 0),
            'correcciones_pendientes' => (int) ($p->correcciones_pendientes_count ?? 0),
        ];
    }

    /**
     * Serializa el detalle completo (cabecera + adjuntos + mensajes).
     */
    private function serializeDetail(Prenomina $p): array
    {
        $userId = (int) (auth()->user()?->ID ?? 0);
        $puedeGestionar = (bool) auth()->user()?->can('actions.prenomina_gestionar');

        $correccionesPendientes = $p->mensajes
            ->where('Tipo', PrenominaMensaje::TIPO_CORRECCION)
            ->where('Resuelto', false)
            ->count();

        return [
            'id'                      => $p->id,
            'titulo'                  => $p->Titulo,
            'tipo_pago'               => $p->Tipo_Pago,
            'fecha_cierre'            => $p->Fecha_Cierre,
            'fecha_cierre_fmt'        => Carbon::parse($p->Fecha_Cierre)->format('d/m/Y'),
            'periodo_inicio'          => $p->Periodo_Inicio,
            'periodo_inicio_fmt'      => $p->Periodo_Inicio ? Carbon::parse($p->Periodo_Inicio)->format('d/m/Y') : null,
            'periodo_fin'             => $p->Periodo_Fin,
            'periodo_fin_fmt'         => $p->Periodo_Fin ? Carbon::parse($p->Periodo_Fin)->format('d/m/Y') : null,
            'numero_semana'           => $p->Numero_Semana,
            'estatus'                 => $p->Estatus,
            'estatus_label'           => Prenomina::ESTATUS_LABELS[$p->Estatus] ?? $p->Estatus,
            'descripcion'             => $p->Descripcion ?: '',
            'creado_nombre'           => $p->Creado_Nombre ?: 'RH',
            'cerrado_nombre'          => $p->Cerrado_Nombre ?: '',
            'cerrado_fecha'           => $p->Cerrado_Fecha ? $p->Cerrado_Fecha->format('d/m/Y H:i') : '',
            'correcciones_pendientes' => $correccionesPendientes,
            'adjuntos'                => $p->adjuntos->map(function (PrenominaAdjunto $a) use ($p, $puedeGestionar, $userId) {
                $ext = strtolower(pathinfo($a->Nombre_Original, PATHINFO_EXTENSION));
                $previewType = match (true) {
                    $ext === 'pdf' => 'pdf',
                    in_array($ext, ['jpg', 'jpeg', 'png'], true) => 'image',
                    in_array($ext, ['xlsx', 'xls', 'csv'], true) => 'excel',
                    default => 'none',
                };

                return [
                    'id'              => $a->id,
                    'nombre'          => $a->Nombre_Original,
                    'tamano_texto'    => $this->formatBytes((int) $a->Tamano_Bytes),
                    'ext'             => strtoupper($ext),
                    'preview_type'    => $previewType,
                    'subido_nombre'   => $a->Subido_Nombre ?: 'Usuario',
                    'subido_rol'      => $a->Subido_Rol ?: '',
                    'fecha'           => $a->created_at ? $a->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') : '',
                    'download_url'    => route('prenomina.adjuntos.descargar', ['id' => $p->id, 'adjuntoId' => $a->id]),
                    'view_url'        => route('prenomina.adjuntos.ver', ['id' => $p->id, 'adjuntoId' => $a->id]),
                    'excel_url'       => route('prenomina.adjuntos.previewExcel', ['id' => $p->id, 'adjuntoId' => $a->id]),
                    'puede_eliminar'  => $puedeGestionar || ((int) $a->Subido_Por === $userId && $userId > 0),
                ];
            })->values(),
            'mensajes'                => $p->mensajes->map(fn (PrenominaMensaje $m) => [
                'id'              => $m->id,
                'tipo'            => $m->Tipo,
                'mensaje'         => $m->Mensaje,
                'resuelto'        => (bool) $m->Resuelto,
                'resuelto_nombre' => $m->Resuelto_Nombre ?: '',
                'resuelto_fecha'  => $m->Resuelto_Fecha ? $m->Resuelto_Fecha->format('d/m/Y H:i') : '',
                'usuario_nombre'  => $m->Usuario_Nombre ?: 'Usuario',
                'usuario_rol'     => $m->Usuario_Rol ?: '',
                'es_mio'          => (int) $m->Usuario_ID === $userId && $userId > 0,
                'fecha'           => $m->created_at ? $m->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') : '',
            ])->values(),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
