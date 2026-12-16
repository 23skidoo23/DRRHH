<?php

namespace App\Http\Controllers;

use App\Models\HistorialCambio;
use App\Models\Personal;
use App\Models\RutaDocumento;
use App\Services\HikCentralService;
use App\Support\LegacyFile;
use App\Http\Controllers\Concerns\ValidaTipoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ChecadorSyncController extends Controller
{
    use ValidaTipoPago;

    public function __construct(
        private readonly HikCentralService $hikCentral
    ) {}

    /**
     * Pantalla principal del Comparador / Conciliador de Empleados (BD Local vs HikCentral).
     */
    public function index()
    {
        return view('checadores.comparar-hikcentral', [
            'isConfigured' => $this->hikCentral->isConfigured(),
            'hostLabel' => $this->hikCentral->getHostLabel(),
        ]);
    }

    /**
     * Descarga el padrón de HikCentral y lo cruza contra la BD local (personales + laborales_empleado + rutas_documentos).
     */
    public function datos(): JsonResponse
    {
        $personsRes = $this->hikCentral->listAllPersons(200);
        if (!$personsRes['ok']) {
            return response()->json([
                'ok' => false,
                'error' => $personsRes['msg'] ?? 'No se pudo consultar el padrón de HikCentral.',
            ], 502);
        }

        $hikList = $personsRes['data']['list'] ?? [];

        // Organizaciones de HikCentral (sucursales) para mostrar nombre y permitir altas dirigidas
        $orgs = [];
        $orgsById = [];
        $orgsByNormName = [];
        $orgsRes = $this->hikCentral->listOrganizations();
        if ($orgsRes['ok']) {
            foreach (($orgsRes['data']['list'] ?? []) as $org) {
                $id = (string) ($org['orgIndexCode'] ?? '');
                $name = trim((string) ($org['orgName'] ?? ''));
                if ($id === '') {
                    continue;
                }
                $orgs[] = [
                    'orgIndexCode' => $id,
                    'orgName' => $name,
                    'parentOrgIndexCode' => (string) ($org['parentOrgIndexCode'] ?? ''),
                ];
                $orgsById[$id] = $name;
                $orgsByNormName[$this->normalizeSimple($name)] = $id;
            }
        }

        // Cargar empleados locales (excluye fila de sistema N_Empleado = 0)
        $localModels = Personal::with(['laboral.puesto', 'rutaDocumentos'])
            ->where('N_Empleado', '>', 0)
            ->orderBy('N_Empleado')
            ->get();

        $localEntries = [];
        foreach ($localModels as $emp) {
            $nEmp = (string) $emp->N_Empleado;
            $nombre = trim(preg_replace('/\s+/', ' ', (string) $emp->Nombre_Completo));
            $estatus = $emp->laboral?->Estatus ? strtoupper(trim((string) $emp->laboral->Estatus)) : 'SIN_ESTATUS';
            $sucursal = trim((string) ($emp->laboral?->Fisica ?? ''));
            $puesto = trim((string) ($emp->laboral?->puesto?->Nombre_Puesto ?? ''));
            $rutaFoto = trim((string) ($emp->rutaDocumentos?->Ruta_Foto_Empleado ?? ''));
            $tieneFoto = $this->hasRealLocalPhoto($rutaFoto);
            $fotoUrl = $tieneFoto ? LegacyFile::url($rutaFoto) : null;
            $split = HikCentralService::splitLocalName($nombre);

            $localEntries[] = [
                'n_empleado' => $nEmp,
                'code_canonical' => $this->canonicalCode($nEmp),
                'nombre' => $nombre,
                'tokens' => $this->nameTokens($nombre),
                'token_key' => $this->nameTokenKey($nombre),
                'estatus' => $estatus,
                'sucursal' => $sucursal,
                'puesto' => $puesto,
                'sexo' => (string) ($emp->Sexo ?? ''),
                'ruta_foto' => $tieneFoto ? $rutaFoto : null,
                'tiene_foto' => $tieneFoto,
                'foto_url' => $fotoUrl,
                'sugerencia_given' => $split['given'],
                'sugerencia_family' => $split['family'],
                'sugerencia_org' => $this->matchOrgForSucursal($sucursal, $orgsByNormName),
            ];
        }

        // Normalizar registros de HikCentral e indexar por código canónico
        $hikEntries = [];
        $hikByCanonical = [];
        $hikDuplicateExtras = [];

        foreach ($hikList as $idx => $hp) {
            $personId = (string) ($hp['personId'] ?? '');
            $personCodeRaw = trim((string) ($hp['personCode'] ?? ''));
            $given = trim(preg_replace('/\s+/', ' ', (string) ($hp['personGivenName'] ?? '')));
            $family = trim(preg_replace('/\s+/', ' ', (string) ($hp['personFamilyName'] ?? '')));
            $personName = trim(preg_replace('/\s+/', ' ', (string) ($hp['personName'] ?? trim("{$given} {$family}"))));
            $orgId = (string) ($hp['orgIndexCode'] ?? '');
            $picUri = trim((string) ($hp['personPhoto']['picUri'] ?? ''));
            $tieneFoto = $picUri !== '';
            $nombreFormatoLocal = HikCentralService::formatAsLocalName($given, $family, $personName);

            $entry = [
                'idx' => $idx,
                'person_id' => $personId,
                'person_code' => $personCodeRaw,
                'code_canonical' => $this->canonicalCode($personCodeRaw),
                'person_name' => $personName,
                'given_name' => $given,
                'family_name' => $family,
                'nombre_formato_local' => $nombreFormatoLocal,
                'tokens' => $this->nameTokens($personName !== '' ? $personName : "{$given} {$family}"),
                'token_key' => $this->nameTokenKey($personName !== '' ? $personName : "{$given} {$family}"),
                'org_index_code' => $orgId,
                'org_name' => $orgsById[$orgId] ?? ($orgId !== '' ? "Org #{$orgId}" : '—'),
                'pic_uri' => $tieneFoto ? $picUri : null,
                'tiene_foto' => $tieneFoto,
                'foto_url' => $tieneFoto
                    ? route('checadores.hikcentral.foto', ['person_id' => $personId, 'pic_uri' => $picUri])
                    : null,
                'begin_time' => $hp['beginTime'] ?? null,
                'end_time' => $hp['endTime'] ?? null,
                'duplicado_en_hikcentral' => false,
            ];

            $hikEntries[$idx] = $entry;

            if ($entry['code_canonical'] !== '') {
                if (!isset($hikByCanonical[$entry['code_canonical']])) {
                    $hikByCanonical[$entry['code_canonical']] = $idx;
                } else {
                    $hikEntries[$idx]['duplicado_en_hikcentral'] = true;
                    $hikDuplicateExtras[] = $idx;
                }
            }
        }

        // NIVEL 1: Cruce principal por número de empleado (N_Empleado <-> personCode)
        $records = [];
        $matchedHikIdx = [];
        $unmatchedLocals = [];

        foreach ($localEntries as $local) {
            $canon = $local['code_canonical'];
            if ($canon !== '' && isset($hikByCanonical[$canon])) {
                $hIdx = $hikByCanonical[$canon];
                $hik = $hikEntries[$hIdx];
                $matchedHikIdx[$hIdx] = true;

                $diffs = $this->evaluateDiffs($local, $hik);
                $hasAnyDiff = $diffs['codigo_formato_distinto']
                    || $diffs['nombre_diferente']
                    || $diffs['falta_foto_local']
                    || $diffs['falta_foto_hikcentral']
                    || $diffs['baja_en_hikcentral'];

                $records[] = [
                    'row_id' => "match_{$local['n_empleado']}_{$hik['person_id']}",
                    'categoria' => $hasAnyDiff ? 'con_diferencias' : 'coinciden',
                    'local' => $local,
                    'hikcentral' => $hik,
                    'diffs' => $diffs,
                ];
            } else {
                $unmatchedLocals[] = $local;
            }
        }

        // NIVEL 2: Cruce secundario por nombre normalizado (palabras ordenadas sin acentos)
        // para detectar empleados que existen en ambos lados pero con número distinto.
        $unmatchedHikByTokenKey = [];
        foreach ($hikEntries as $idx => $hik) {
            if (isset($matchedHikIdx[$idx])) {
                continue;
            }
            if (count($hik['tokens']) >= 2 && $hik['token_key'] !== '') {
                $unmatchedHikByTokenKey[$hik['token_key']][] = $idx;
            }
        }

        $stillUnmatchedLocals = [];
        foreach ($unmatchedLocals as $local) {
            $tKey = $local['token_key'];
            if (count($local['tokens']) >= 2 && $tKey !== '' && !empty($unmatchedHikByTokenKey[$tKey])) {
                $hIdx = array_shift($unmatchedHikByTokenKey[$tKey]);
                $hik = $hikEntries[$hIdx];
                $matchedHikIdx[$hIdx] = true;

                $diffs = $this->evaluateDiffs($local, $hik);
                $diffs['numero_distinto'] = true;

                $records[] = [
                    'row_id' => "name_{$local['n_empleado']}_{$hik['person_id']}",
                    'categoria' => 'posible_coincidencia',
                    'local' => $local,
                    'hikcentral' => $hik,
                    'diffs' => $diffs,
                ];
            } else {
                $stillUnmatchedLocals[] = $local;
            }
        }

        // Restantes solo en BD Local
        foreach ($stillUnmatchedLocals as $local) {
            $records[] = [
                'row_id' => "local_{$local['n_empleado']}",
                'categoria' => 'solo_local',
                'local' => $local,
                'hikcentral' => null,
                'diffs' => [
                    'solo_local' => true,
                    'falta_foto_local' => !$local['tiene_foto'],
                ],
            ];
        }

        // Restantes solo en HikCentral (incluye duplicados de código)
        foreach ($hikEntries as $idx => $hik) {
            if (isset($matchedHikIdx[$idx])) {
                continue;
            }
            $records[] = [
                'row_id' => "hik_{$hik['person_id']}",
                'categoria' => 'solo_hikcentral',
                'local' => null,
                'hikcentral' => $hik,
                'diffs' => [
                    'solo_hikcentral' => true,
                    'duplicado_en_hikcentral' => $hik['duplicado_en_hikcentral'],
                    'falta_foto_hikcentral' => !$hik['tiene_foto'],
                ],
            ];
        }

        // Conteos para resumen
        $counts = [
            'total_local' => count($localEntries),
            'total_local_activos' => count(array_filter($localEntries, fn ($e) => $e['estatus'] === 'ACTIVO')),
            'total_hikcentral' => count($hikEntries),
            'con_diferencias' => 0,
            'posible_coincidencia' => 0,
            'solo_local' => 0,
            'solo_local_activos' => 0,
            'solo_local_bajas' => 0,
            'solo_hikcentral' => 0,
            'coinciden' => 0,
        ];

        foreach ($records as $r) {
            $cat = $r['categoria'];
            if (isset($counts[$cat])) {
                $counts[$cat]++;
            }
            if ($cat === 'solo_local') {
                if (($r['local']['estatus'] ?? '') === 'ACTIVO') {
                    $counts['solo_local_activos']++;
                } elseif (($r['local']['estatus'] ?? '') === 'BAJA') {
                    $counts['solo_local_bajas']++;
                }
            }
        }

        return response()->json([
            'ok' => true,
            'summary' => $counts,
            'orgs' => $orgs,
            'records' => $records,
            'generated_at' => now('America/Mexico_City')->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Proxy seguro de foto biométrica de HikCentral (no expone AK/SK al navegador).
     */
    public function hikcentralPhoto(Request $request): Response
    {
        $personId = trim((string) $request->query('person_id', ''));
        $picUri = trim((string) $request->query('pic_uri', ''));

        if ($personId === '' || $picUri === '') {
            abort(404);
        }

        $res = $this->hikCentral->getPersonPhoto($personId, $picUri);
        if (!$res['ok']) {
            abort(404);
        }

        return response($res['data']['binary'], 200, [
            'Content-Type' => $res['data']['mime'],
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Aplica datos/foto de HikCentral hacia la BD local (y carpeta RH/Fotos_Empleados).
     */
    public function aplicarALocal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'n_empleado' => ['required', 'string', 'max:50'],
            'actualizar_nombre' => ['boolean'],
            'actualizar_foto' => ['boolean'],
            'nombre_nuevo' => ['nullable', 'string', 'max:255'],
            'person_id' => ['nullable', 'string', 'max:100'],
            'pic_uri' => ['nullable', 'string', 'max:255'],
        ]);

        $actualizarNombre = (bool) ($data['actualizar_nombre'] ?? false);
        $actualizarFoto = (bool) ($data['actualizar_foto'] ?? false);

        if (!$actualizarNombre && !$actualizarFoto) {
            return response()->json(['ok' => false, 'error' => 'Selecciona al menos nombre o foto para aplicar a la BD local.'], 422);
        }

        $personal = Personal::where('N_Empleado', $data['n_empleado'])->first();
        if (!$personal) {
            return response()->json(['ok' => false, 'error' => "No se encontró el empleado #{$data['n_empleado']} en la BD local."], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($personal->N_Empleado)) {
            return $bloqueo;
        }

        $acciones = [];

        if ($actualizarNombre) {
            $nombreNuevo = trim(preg_replace('/\s+/', ' ', (string) ($data['nombre_nuevo'] ?? '')));
            if ($nombreNuevo === '') {
                return response()->json(['ok' => false, 'error' => 'El nombre nuevo no puede quedar vacío.'], 422);
            }

            $nombreAnterior = trim((string) $personal->Nombre_Completo);
            $personal->Nombre_Completo = $nombreNuevo;
            $personal->save();

            HistorialCambio::create([
                'Usuario_ID' => auth()->id(),
                'N_Empleado' => $personal->N_Empleado,
                'Cambio' => "Sincronización HikCentral → Local (nombre): {$nombreAnterior} => {$nombreNuevo}",
                'Fecha_Hora' => now('America/Mexico_City'),
            ]);

            $acciones[] = 'nombre actualizado en BD local';
        }

        $nuevaFotoUrl = null;
        if ($actualizarFoto) {
            $personId = trim((string) ($data['person_id'] ?? ''));
            $picUri = trim((string) ($data['pic_uri'] ?? ''));
            if ($personId === '' || $picUri === '') {
                return response()->json(['ok' => false, 'error' => 'Faltan person_id o pic_uri para descargar la foto de HikCentral.'], 422);
            }

            $photoRes = $this->hikCentral->getPersonPhoto($personId, $picUri);
            if (!$photoRes['ok']) {
                return response()->json(['ok' => false, 'error' => $photoRes['msg'] ?? 'No se pudo descargar la foto desde HikCentral.'], 502);
            }

            $saved = $this->savePhotoToLegacyFolder(
                (string) $personal->N_Empleado,
                (string) $personal->Nombre_Completo,
                $photoRes['data']['binary'],
                $photoRes['data']['mime']
            );

            $nuevaFotoUrl = $saved['url'];

            HistorialCambio::create([
                'Usuario_ID' => auth()->id(),
                'N_Empleado' => $personal->N_Empleado,
                'Cambio' => "Sincronización HikCentral → Local (foto importada): {$saved['ruta']}",
                'Fecha_Hora' => now('America/Mexico_City'),
            ]);

            $acciones[] = 'foto importada a RH/Fotos_Empleados';
        }

        return response()->json([
            'ok' => true,
            'msg' => 'Empleado #' . $personal->N_Empleado . ': ' . implode(' y ', $acciones) . '.',
            'local_nombre' => $personal->Nombre_Completo,
            'local_foto_url' => $nuevaFotoUrl,
        ]);
    }

    /**
     * Envía datos y/o foto de la BD local hacia HikCentral (actualizar existente o dar de alta nuevo).
     */
    public function aplicarAHikcentral(Request $request): JsonResponse
    {
        $data = $request->validate([
            'n_empleado' => ['required', 'string', 'max:50'],
            'modo' => ['required', 'in:update,create'],
            'person_id' => ['nullable', 'string', 'max:100'],
            'actualizar_datos' => ['boolean'],
            'actualizar_foto' => ['boolean'],
            'person_code' => ['nullable', 'string', 'max:64'],
            'person_given_name' => ['nullable', 'string', 'max:120'],
            'person_family_name' => ['nullable', 'string', 'max:120'],
            'org_index_code' => ['nullable', 'string', 'max:64'],
        ]);

        $modo = $data['modo'];
        $actualizarDatos = (bool) ($data['actualizar_datos'] ?? false);
        $actualizarFoto = (bool) ($data['actualizar_foto'] ?? false);

        if ($modo === 'update' && !$actualizarDatos && !$actualizarFoto) {
            return response()->json(['ok' => false, 'error' => 'Selecciona al menos datos o foto para enviar a HikCentral.'], 422);
        }

        $personal = Personal::with(['laboral', 'rutaDocumentos'])->where('N_Empleado', $data['n_empleado'])->first();
        if (!$personal) {
            return response()->json(['ok' => false, 'error' => "No se encontró el empleado #{$data['n_empleado']} en la BD local."], 404);
        }

        // Candado por tipo de pago (12-15): solo si su rol tiene prendido el grupo de este empleado
        if ($bloqueo = $this->bloqueoTipoPago($personal->N_Empleado)) {
            return $bloqueo;
        }

        $split = HikCentralService::splitLocalName((string) $personal->Nombre_Completo);
        $personCode = trim((string) ($data['person_code'] ?? $personal->N_Empleado));
        $givenName = trim((string) ($data['person_given_name'] ?? $split['given']));
        $familyName = trim((string) ($data['person_family_name'] ?? $split['family']));
        $orgIndexCode = trim((string) ($data['org_index_code'] ?? config('hikcentral.default_org_index_code', '1')));

        $gender = 0;
        $sexoLower = strtolower(trim((string) ($personal->Sexo ?? '')));
        if (str_starts_with($sexoLower, 'masc') || $sexoLower === 'h') {
            $gender = 1;
        } elseif (str_starts_with($sexoLower, 'fem') || $sexoLower === 'm') {
            $gender = 2;
        }

        $personId = trim((string) ($data['person_id'] ?? ''));
        $acciones = [];

        if ($modo === 'create') {
            if ($givenName === '' && $familyName === '') {
                return response()->json(['ok' => false, 'error' => 'El nombre no puede estar vacío al crear en HikCentral.'], 422);
            }

            $nowMx = now('America/Mexico_City');
            $payload = [
                'personCode' => $personCode,
                'personGivenName' => $givenName !== '' ? $givenName : $familyName,
                'personFamilyName' => $givenName !== '' ? $familyName : '',
                'orgIndexCode' => $orgIndexCode !== '' ? $orgIndexCode : '1',
                'gender' => $gender,
                'beginTime' => $nowMx->format('Y-m-d\TH:i:sP'),
                'endTime' => $nowMx->copy()->addYears(10)->endOfDay()->format('Y-m-d\TH:i:sP'),
            ];

            $addRes = $this->hikCentral->addPerson($payload);
            if (!$addRes['ok']) {
                return response()->json([
                    'ok' => false,
                    'error' => 'HikCentral rechazó el alta: ' . ($addRes['msg'] ?? 'Error desconocido') . ($addRes['code'] ? " (code: {$addRes['code']})" : ''),
                ], 502);
            }

            $createdData = $addRes['data'];
            if (is_array($createdData)) {
                $personId = (string) ($createdData['personId'] ?? '');
            } elseif (is_string($createdData) || is_numeric($createdData)) {
                $personId = (string) $createdData;
            }

            $acciones[] = "creado en HikCentral (personId: {$personId})";
        } else {
            if ($personId === '') {
                return response()->json(['ok' => false, 'error' => 'Falta person_id para actualizar en HikCentral.'], 422);
            }

            if ($actualizarDatos) {
                // Consultar estado actual para conservar campos que no tocamos (vigencia, correo, teléfono, org)
                $existingRes = $this->hikCentral->getPersonById($personId);
                $existing = ($existingRes['ok'] && is_array($existingRes['data'])) ? $existingRes['data'] : [];

                $payload = [
                    'personId' => $personId,
                    'personCode' => $personCode,
                    'personGivenName' => $givenName !== '' ? $givenName : ($existing['personGivenName'] ?? ''),
                    'personFamilyName' => $familyName,
                    'orgIndexCode' => $orgIndexCode !== '' ? $orgIndexCode : (string) ($existing['orgIndexCode'] ?? config('hikcentral.default_org_index_code', '1')),
                    'gender' => $existing['gender'] ?? $gender,
                ];

                if (!empty($existing['phoneNo'])) {
                    $payload['phoneNo'] = $existing['phoneNo'];
                }
                if (!empty($existing['email'])) {
                    $payload['email'] = $existing['email'];
                }
                if (!empty($existing['beginTime'])) {
                    $payload['beginTime'] = $existing['beginTime'];
                }
                if (!empty($existing['endTime'])) {
                    $payload['endTime'] = $existing['endTime'];
                }

                $updRes = $this->hikCentral->updatePerson($payload);
                if (!$updRes['ok']) {
                    return response()->json([
                        'ok' => false,
                        'error' => 'HikCentral rechazó la actualización de datos: ' . ($updRes['msg'] ?? 'Error desconocido') . ($updRes['code'] ? " (code: {$updRes['code']})" : ''),
                    ], 502);
                }

                $acciones[] = 'datos actualizados en HikCentral';
            }
        }

        if ($actualizarFoto) {
            if ($personId === '') {
                return response()->json([
                    'ok' => false,
                    'error' => 'No se obtuvo personId para subir la foto facial a HikCentral.',
                ], 502);
            }

            $rutaFoto = trim((string) ($personal->rutaDocumentos?->Ruta_Foto_Empleado ?? ''));
            if (!$this->hasRealLocalPhoto($rutaFoto)) {
                return response()->json([
                    'ok' => false,
                    'error' => 'El empleado no tiene una foto local válida para enviar a HikCentral.',
                ], 422);
            }

            $binary = $this->readLocalPhotoBinary($rutaFoto);
            if ($binary === null) {
                return response()->json([
                    'ok' => false,
                    'error' => 'No se pudo leer el archivo de foto local (verifica LEGACY_PATH / LEGACY_URL).',
                ], 404);
            }

            $faceBase64 = $this->prepareFaceBase64($binary);
            $faceRes = $this->hikCentral->updatePersonFace($personId, $faceBase64);

            if (!$faceRes['ok']) {
                $prefix = !empty($acciones) ? implode(', ', $acciones) . '; pero ' : '';
                $extra = ((string) ($faceRes['code'] ?? '') === '8')
                    ? ' Tu servidor HikCentral Professional V3.0.0 tiene deshabilitado/no soportado el endpoint OpenAPI de subida de rostros (/person/face/update). Sube la foto directamente desde el portal web de HikCentral o revisa el paquete/licencia de OpenAPI.'
                    : '';

                return response()->json([
                    'ok' => false,
                    'error' => $prefix . 'HikCentral rechazó la foto facial: ' . ($faceRes['msg'] ?? 'Error desconocido') . ($faceRes['code'] ? " (code: {$faceRes['code']})" : '') . '.' . $extra,
                ], 502);
            }

            $acciones[] = 'foto facial enviada a HikCentral';
        }

        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => $personal->N_Empleado,
            'Cambio' => 'Sincronización Local → HikCentral: ' . implode(', ', $acciones),
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        HikCentralService::clearPersonCache();

        return response()->json([
            'ok' => true,
            'msg' => 'Empleado #' . $personal->N_Empleado . ': ' . implode(' y ', $acciones) . '.',
            'person_id' => $personId,
        ]);
    }

    /**
     * Evalúa diferencias entre un empleado local y su contraparte en HikCentral.
     */
    private function evaluateDiffs(array $local, array $hik): array
    {
        $codigoFormatoDistinto = trim($local['n_empleado']) !== trim($hik['person_code']);
        $mismoConjuntoPalabras = $local['token_key'] !== '' && $local['token_key'] === $hik['token_key'];
        $nombreDiferente = !$mismoConjuntoPalabras;

        $exactoOrden = $this->normalizeSimple($local['nombre']) === $this->normalizeSimple($hik['person_name']);
        $nombreOrdenDistinto = $mismoConjuntoPalabras && !$exactoOrden;

        return [
            'codigo_formato_distinto' => $codigoFormatoDistinto,
            'numero_distinto' => $local['code_canonical'] !== $hik['code_canonical'],
            'nombre_diferente' => $nombreDiferente,
            'nombre_orden_distinto' => $nombreOrdenDistinto,
            'falta_foto_local' => !$local['tiene_foto'] && $hik['tiene_foto'],
            'falta_foto_hikcentral' => $local['tiene_foto'] && !$hik['tiene_foto'],
            'sin_foto_ambos' => !$local['tiene_foto'] && !$hik['tiene_foto'],
            'ambos_tienen_foto' => $local['tiene_foto'] && $hik['tiene_foto'],
            'baja_en_hikcentral' => $local['estatus'] === 'BAJA',
        ];
    }

    private function hasRealLocalPhoto(string $ruta): bool
    {
        if ($ruta === '') {
            return false;
        }
        $lower = strtolower(str_replace('\\', '/', $ruta));

        return !str_contains($lower, 'avatar.png');
    }

    private function canonicalCode(string $code): string
    {
        $trimmed = trim($code);
        if ($trimmed === '') {
            return '';
        }
        if (ctype_digit($trimmed)) {
            $stripped = ltrim($trimmed, '0');

            return $stripped === '' ? '0' : $stripped;
        }

        return strtoupper($trimmed);
    }

    private function normalizeSimple(string $text): string
    {
        $ascii = Str::ascii($text);
        $clean = preg_replace('/[^A-Za-z0-9\s]+/', ' ', $ascii);

        return strtoupper(trim(preg_replace('/\s+/', ' ', (string) $clean)));
    }

    private function nameTokens(string $name): array
    {
        $norm = $this->normalizeSimple($name);
        if ($norm === '') {
            return [];
        }
        $parts = explode(' ', $norm);
        sort($parts);

        return $parts;
    }

    private function nameTokenKey(string $name): string
    {
        return implode(' ', $this->nameTokens($name));
    }

    private function matchOrgForSucursal(string $sucursal, array $orgsByNormName): string
    {
        $default = (string) config('hikcentral.default_org_index_code', '1');
        $norm = $this->normalizeSimple($sucursal);
        if ($norm === '') {
            return $default;
        }

        if (isset($orgsByNormName[$norm])) {
            return $orgsByNormName[$norm];
        }

        // Coincidencia parcial (ej. "ESPAÑA" vs "BODEGA ESPAÑA")
        foreach ($orgsByNormName as $orgNorm => $orgId) {
            if ($orgNorm !== '' && (str_contains($orgNorm, $norm) || str_contains($norm, $orgNorm))) {
                return $orgId;
            }
        }

        return $default;
    }

    /**
     * Guarda la foto descargada de HikCentral en RH/Fotos_Empleados con la misma convención
     * que EmpleadoFotoController (<N_Empleado>_<NOMBRE>_<AAAAMMDDHHMMSS>.<ext>), sin borrar la anterior.
     */
    private function savePhotoToLegacyFolder(string $nEmpleado, string $nombreCompleto, string $binary, string $mime): array
    {
        $carpeta = rtrim((string) config('legacy.path'), '/') . '/Fotos_Empleados';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $extension = match (strtolower($mime)) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };

        $nombre = strtoupper(Str::slug($nombreCompleto, '_'));
        $nombre = trim(substr($nombre, 0, 60), '_');
        $fecha = now('America/Mexico_City')->format('YmdHis');

        $base = $nombre !== '' ? "{$nEmpleado}_{$nombre}_{$fecha}" : "{$nEmpleado}_{$fecha}";
        $nombreArchivo = "{$base}.{$extension}";
        $i = 1;
        while (file_exists($carpeta . '/' . $nombreArchivo)) {
            $nombreArchivo = "{$base}_{$i}.{$extension}";
            $i++;
        }

        file_put_contents($carpeta . '/' . $nombreArchivo, $binary);

        $rutaRelativa = '/RH/Fotos_Empleados/' . $nombreArchivo;
        RutaDocumento::updateOrCreate(
            ['N_Empleado' => $nEmpleado],
            ['Ruta_Foto_Empleado' => $rutaRelativa]
        );

        return [
            'ruta' => $rutaRelativa,
            'url' => LegacyFile::url($rutaRelativa),
        ];
    }

    /**
     * Lee los bytes de la foto local (primero desde disco, y si no existe localmente, desde LEGACY_URL).
     */
    private function readLocalPhotoBinary(string $rutaFoto): ?string
    {
        $path = LegacyFile::path($rutaFoto);
        if ($path && is_file($path)) {
            $bytes = @file_get_contents($path);
            if ($bytes !== false && $bytes !== '') {
                return $bytes;
            }
        }

        $url = LegacyFile::url($rutaFoto);
        if ($url && preg_match('#^https?://#i', $url)) {
            try {
                $resp = Http::timeout(10)->withOptions(['verify' => false])->get($url);
                if ($resp->successful() && $resp->body() !== '') {
                    return $resp->body();
                }
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Prepara una foto en Base64 JPEG optimizado para el límite de HikCentral (~200 KB).
     */
    private function prepareFaceBase64(string $binary): string
    {
        if (!function_exists('imagecreatefromstring')) {
            return base64_encode($binary);
        }

        $isJpeg = str_starts_with($binary, "\xFF\xD8\xFF");
        if ($isJpeg && strlen($binary) <= 180 * 1024) {
            return base64_encode($binary);
        }

        $img = @imagecreatefromstring($binary);
        if (!$img) {
            return base64_encode($binary);
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $maxDim = 800;

        if ($w > $maxDim || $h > $maxDim) {
            $ratio = min($maxDim / $w, $maxDim / $h);
            $newW = max(1, (int) round($w * $ratio));
            $newH = max(1, (int) round($h * $ratio));
            $resized = imagecreatetruecolor($newW, $newH);
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }

        $encoded = '';
        foreach ([85, 75, 65, 50] as $quality) {
            ob_start();
            imagejpeg($img, null, $quality);
            $encoded = (string) ob_get_clean();
            if (strlen($encoded) <= 180 * 1024) {
                break;
            }
        }

        imagedestroy($img);

        return base64_encode($encoded !== '' ? $encoded : $binary);
    }
}

