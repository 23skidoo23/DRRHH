<?php

namespace App\Http\Controllers;

use App\Models\Puesto;
use App\Models\HistorialCambio;
use App\Models\Role;
use App\Models\LaboralEmpleado;
use App\Models\Ubicacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class PuestoController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->input('busqueda');

        $puestosQuery = Puesto::orderBy('Departamento')->orderBy('SubDepartamento')->orderBy('Nombre_Puesto');
        if (!empty($busqueda)) {
            $puestosQuery->where(function($q) use ($busqueda) {
                $q->where('Nombre_Puesto', 'like', '%' . $busqueda . '%')
                  ->orWhere('Departamento', 'like', '%' . $busqueda . '%')
                  ->orWhere('SubDepartamento', 'like', '%' . $busqueda . '%');
            });
        }
        $puestosTodos = $puestosQuery->get();
        $puestosGrouped = [];
        foreach ($puestosTodos as $puesto) {
            $dep = $puesto->Departamento ?: 'Sin departamento';
            $sub = $puesto->SubDepartamento ?: 'Sin subdepartamento';
            if (!isset($puestosGrouped[$dep])) $puestosGrouped[$dep] = [];
            if (!isset($puestosGrouped[$dep][$sub])) $puestosGrouped[$dep][$sub] = [];
            $puestosGrouped[$dep][$sub][] = $puesto;
        }

        // Listas para los <datalist> del modal (autocompletar con valores que ya existen)
        $nombresPuestos = Puesto::distinct()->whereNotNull('Nombre_Puesto')->where('Nombre_Puesto', '!=', '')->orderBy('Nombre_Puesto')->pluck('Nombre_Puesto');
        $departamentos = Puesto::distinct()->whereNotNull('Departamento')->where('Departamento', '!=', '')->orderBy('Departamento')->pluck('Departamento');
        $subdepartamentos = Puesto::distinct()->whereNotNull('SubDepartamento')->where('SubDepartamento', '!=', '')->orderBy('SubDepartamento')->pluck('SubDepartamento');

        return view('puestos.index', compact('puestosGrouped', 'busqueda', 'nombresPuestos', 'departamentos', 'subdepartamentos'));
    }

    public function organigrama(Request $request): View
    {
        // Las 2 pestañas usan ESTE método y la MISMA vista (organigrama.index), así se ven idénticas.
        // Solo cambia de dónde salen las personas a cargo de cada cuadro:
        //   Por estructura  (organigrama.index): usuarios según el modal (Departamento / SubDepartamento / Responsable)
        //   Por jefe directo (organigrama.jefes): usuarios que son jefe directo de alguien (laborales_empleado.Jefe_Directo_ID),
        //                                        en el depto/subdepto del PUESTO de su gente
        $modoJefes = $request->routeIs('organigrama.jefes');

        $puestosTodos = Puesto::orderBy('Departamento')->orderBy('SubDepartamento')->orderBy('Nombre_Puesto')->get();
        $hierarchy = [];
        foreach ($puestosTodos as $puesto) {
            $dep = $puesto->Departamento ?: 'Sin departamento';
            $sub = $puesto->SubDepartamento ?: 'Sin subdepartamento';
            if (!isset($hierarchy[$dep])) $hierarchy[$dep] = [];
            if (!isset($hierarchy[$dep][$sub])) $hierarchy[$dep][$sub] = [];
            $hierarchy[$dep][$sub][] = $puesto;
        }

        // --- Personas a cargo ---
        //   Jefe               -> todo su departamento (usuarios.Departamento)
        //   Encargado, Gerente -> su subdepartamento
        // De dónde sale el subdepartamento:
        //   1) usuarios.SubDepartamento: campo directo del modal (columna solo de DRRHH)
        //   2) si está vacío, el dato viejo: usuarios.Responsable -> responsables.SubDepartamento.
        //      Es un respaldo para los usuarios creados antes de la columna o desde el legacy,
        //      así nadie cambia de lugar por el cambio.
        // El Gerente ya NO se separa por sucursal (decisión del usuario, 12-08): solo subdepartamento.
        // LEFT JOIN para no perder usuarios sin Responsable.
        // En modo jefe directo no se usa (lista vacía): ahí las personas salen de personasPorJefeDirecto()
        $usuariosACargo = $modoJefes ? collect() : DB::table('usuarios as u')
            ->leftJoin('responsables as r', 'r.ID', '=', 'u.Responsable')
            ->whereIn('u.Rol', ['Jefe', 'Encargado', 'Gerente'])
            ->select('u.Nombre', 'u.Rol', 'u.Departamento', 'u.SubDepartamento')
            ->addSelect('r.Departamento as Dep_Responsable', 'r.SubDepartamento as Sub_Responsable')
            // Datos para abrir el modal Editar desde el nombre (la vista solo los pone con permiso de Usuarios)
            ->addSelect('u.ID', 'u.Username', 'u.Correo', 'u.Telefono', 'u.Responsable')
            ->orderBy('u.Nombre')
            ->get();

        // Normaliza textos para compararlos como MySQL (_ci): sin acentos, mayúsculas, sin espacios extra.
        // Así "Comercial " y "COMERCIAL" caen en el mismo nodo.
        $normalizar = fn ($texto) => Str::upper(Str::ascii(trim((string) $texto)));

        // Busca la llave ya existente en el árbol que coincida con el texto; si no hay, usa el texto tal cual
        $buscarLlave = function (array $llaves, string $texto) use ($normalizar) {
            foreach ($llaves as $llave) {
                if ($normalizar($llave) === $normalizar($texto)) {
                    return $llave;
                }
            }
            return trim($texto);
        };

        // Estructura: $aCargo[departamento] = ['jefes' => [], 'subs' => [sub => ['Encargado' => [], 'Gerente' => []]], 'sinAsignar' => []]
        $aCargo = [];
        foreach ($usuariosACargo as $u) {
            $depTexto = $u->Departamento ?: ($u->Dep_Responsable ?: 'Sin departamento');
            $dep = $buscarLlave(array_keys($hierarchy), $depTexto);

            // Si el departamento no tiene puestos, se agrega al árbol para que la persona se vea
            if (!isset($hierarchy[$dep])) {
                $hierarchy[$dep] = [];
            }
            $aCargo[$dep] ??= ['jefes' => [], 'subs' => [], 'sinAsignar' => []];

            if ($u->Rol === 'Jefe') {
                $aCargo[$dep]['jefes'][] = $u;
                continue;
            }

            // Primero el campo directo; si está vacío, el del responsable (respaldo)
            $subTexto = trim((string) $u->SubDepartamento) ?: trim((string) $u->Sub_Responsable);
            // Encargado / Gerente sin subdepartamento válido -> sección de pendientes
            if ($subTexto === '' || $normalizar($subTexto) === 'JEFE DE DEPARTAMENTO') {
                $aCargo[$dep]['sinAsignar'][] = $u;
                continue;
            }

            $sub = $buscarLlave(array_keys($hierarchy[$dep]), $subTexto);
            if (!isset($hierarchy[$dep][$sub])) {
                $hierarchy[$dep][$sub] = []; // Subdepartamento sin puestos: se muestra igual
            }
            $aCargo[$dep]['subs'][$sub][$u->Rol][] = $u;
        }

        // Modo jefe directo: las personas a cargo salen de los empleados (misma forma de $aCargo, así la vista no cambia)
        $sinJefe = 0;
        if ($modoJefes) {
            [$aCargo, $sinJefe] = $this->personasPorJefeDirecto($request, $hierarchy, $buscarLlave);
        }

        // Datos del modal "Agregar Usuario" (partial compartido con Usuarios). El botón solo se
        // muestra con permiso de Usuarios; si no lo tiene, no se consultan.
        $modal = [];
        if ($request->user()?->can('modules.usuarios')) {
            // Desde el organigrama solo se agregan/editan personas a cargo (y solo si el rol existe en /roles):
            // así no se convierte a alguien en Admin por accidente desde aquí
            $rolesACargo = Role::whereIn('name', ['Jefe', 'Encargado', 'Gerente'])->orderBy('name')->pluck('name');
            $modal = [
                'departamentos' => Puesto::distinct()->whereNotNull('Departamento')->where('Departamento', '!=', '')
                    ->orderBy('Departamento')->pluck('Departamento'),
                'rolesCrear' => $rolesACargo,
                'rolesEditar' => $rolesACargo,
                // Opciones del campo "Subdepartamento" directo del modal (salen de los puestos)
                'subdepartamentosPorDepartamento' => Puesto::subdepartamentosPorDepartamento(),
            ];
        }

        // Cuántos empleados ACTIVOS tiene cada puesto (contador que se ve junto al nombre del puesto).
        // Una sola consulta agrupada para todos los puestos. JOIN con personales como el legacy
        // (RH/get_employees.php): así el contador coincide con la lista que se despliega al dar clic.
        $conteoPuestos = DB::table('laborales_empleado as le')
            ->join('personales as p', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->where('le.Estatus', 'ACTIVO')
            ->groupBy('le.ID_Puesto')
            ->selectRaw('le.ID_Puesto, COUNT(*) as total')
            ->pluck('total', 'le.ID_Puesto');

        // Departamento a dejar abierto al cargar (al regresar de agregar a alguien)
        $abrir = (string) $request->query('abrir', '');

        return view('organigrama.index', array_merge(compact('hierarchy', 'aCargo', 'abrir', 'conteoPuestos', 'modoJefes', 'sinJefe'), $modal));
    }

    /**
     * Personas a cargo para la pestaña "Por jefe directo" del organigrama.
     * Usa el query que pidieron (laborales_empleado + usuarios + personales + puestos) para TODOS los jefes
     * y solo empleados ACTIVOS. Todo sale del EMPLEADO: su jefe (Jefe_Directo_ID) y su depto/subdepto (su puesto).
     * Así un jefe con gente en 2 subdepartamentos sale en los 2. Dinámico: nada guardado aparte.
     *
     * Devuelve [$aCargo, $sinJefe] con la MISMA forma que usa la vista organigrama.index:
     *   $aCargo[depto] = ['jefes' => [...], 'subs' => [subdepto => [Rol => [...]]], 'sinAsignar' => []]
     *   Rol "Jefe" → cuadro del departamento; Encargado, Gerente y cualquier otro rol → cuadro del subdepartamento.
     * Cada persona trae ID, Nombre, Rol y 'empleados' (su gente, para la columna que se abre con el clic).
     */
    private function personasPorJefeDirecto(Request $request, array &$hierarchy, callable $buscarLlave): array
    {
        // JOIN (INNER) con usuarios: los empleados sin jefe (Jefe_Directo_ID NULL) no salen aquí
        $filas = DB::table('laborales_empleado as le')
            ->join('usuarios as u', 'u.ID', '=', 'le.Jefe_Directo_ID')
            ->join('personales as p', 'le.N_Empleado', '=', 'p.N_Empleado')
            ->join('puestos as pu', 'pu.ID', '=', 'le.ID_Puesto')
            ->where('le.Estatus', 'ACTIVO')
            ->orderBy('u.Nombre')
            ->orderBy('p.Nombre_Completo')
            ->get([
                'p.N_Empleado', 'p.Nombre_Completo', 'u.Nombre',
                'pu.Departamento', 'pu.SubDepartamento', 'pu.Nombre_Puesto',
                'u.ID as Jefe_ID', 'u.Rol as Jefe_Rol', // ID para agrupar (el nombre se puede repetir), Rol para el cuadro
            ]);

        // El nombre del empleado enlaza a su expediente solo si tiene permiso del módulo Empleados
        $puedeVerDetalle = (bool) $request->user()?->can('modules.empleados');

        $aCargo = [];
        foreach ($filas as $fila) {
            // Mismo cuadro que en el árbol: se busca la llave ya existente (comparación sin acentos/mayúsculas)
            $dep = $buscarLlave(array_keys($hierarchy), trim((string) $fila->Departamento) ?: 'Sin departamento');
            $hierarchy[$dep] ??= [];
            $sub = $buscarLlave(array_keys($hierarchy[$dep]), trim((string) $fila->SubDepartamento) ?: 'Sin subdepartamento');
            $hierarchy[$dep][$sub] ??= [];
            $aCargo[$dep] ??= ['jefes' => [], 'subs' => [], 'sinAsignar' => []];

            $rol = $fila->Jefe_Rol ?: 'Sin rol';
            $esJefeDepartamento = $rol === 'Jefe'; // igual que la pestaña Por estructura

            // La primera vez que aparece este jefe en este cuadro se crea su persona (objeto: se comparte, no se copia)
            $persona = $esJefeDepartamento
                ? ($aCargo[$dep]['jefes'][$fila->Jefe_ID] ??= (object) ['ID' => $fila->Jefe_ID, 'Nombre' => trim((string) $fila->Nombre), 'Rol' => $rol, 'empleados' => []])
                : ($aCargo[$dep]['subs'][$sub][$rol][$fila->Jefe_ID] ??= (object) ['ID' => $fila->Jefe_ID, 'Nombre' => trim((string) $fila->Nombre), 'Rol' => $rol, 'empleados' => []]);

            // Tarjeta de la columna: nombre + puesto (el Jefe de depto puede tener gente en varios subdeptos: se agrega cuál)
            $detalle = trim((string) $fila->Nombre_Puesto) ?: 'Sin puesto';
            if ($esJefeDepartamento) {
                $detalle .= ' · ' . $sub;
            }
            $persona->empleados[] = [
                'nombre' => trim((string) $fila->Nombre_Completo),
                'sucursal' => $detalle, // "sucursal" es el texto chico de la tarjeta (nombre que ya usa el JS del organigrama)
                'url' => $puedeVerDetalle ? route('empleados.show', $fila->N_Empleado) : null,
            ];
        }

        // Aviso: empleados ACTIVOS sin jefe asignado (el JOIN de arriba no los puede mostrar)
        $sinJefe = DB::table('laborales_empleado')
            ->where('Estatus', 'ACTIVO')
            ->whereNull('Jefe_Directo_ID')
            ->count();

        return [$aCargo, $sinJefe];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'Nombre_Puesto' => ['required', 'string', 'max:250'],
            'Departamento' => ['required', 'string', 'max:255'],
            'SubDepartamento' => ['nullable', 'string', 'max:255'],
            'Descripcion' => ['nullable', 'string'],
        ]);

        $data['SubDepartamento'] = $data['SubDepartamento'] ?? '';
        $data['Descripcion'] = $data['Descripcion'] ?? '';
        $data = $this->normalizarYValidarDuplicado($data);

        Puesto::create($data);

        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Registro de Nuevo Puesto con Nombre: {$data['Nombre_Puesto']}",
            // Hora de México como el legacy (su date() usa date.timezone=America/Mexico_City); la app sigue en UTC
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);


        return redirect()->route('puestos.index')
            ->with('status', 'Puesto de trabajo creado correctamente.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $puesto = Puesto::findOrFail($id);

        $data = $request->validate([
            'Nombre_Puesto' => ['required', 'string', 'max:250'],
            'Departamento' => ['required', 'string', 'max:255'],
            'SubDepartamento' => ['nullable', 'string', 'max:255'],
            'Descripcion' => ['nullable', 'string'],
        ]);

        $data['SubDepartamento'] = $data['SubDepartamento'] ?? '';
        $data['Descripcion'] = $data['Descripcion'] ?? '';
        $data = $this->normalizarYValidarDuplicado($data, $puesto->ID);

        $puesto->update($data);

        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Actualizacion de Puesto con Nombre: {$data['Nombre_Puesto']}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('puestos.index')
            ->with('status', 'Puesto de trabajo actualizado correctamente.');
    }

    // Un puesto no se puede repetir: mismo nombre en el mismo departamento y subdepartamento.
    // Mayúsculas/minúsculas cuentan igual por la collation _ci de MySQL; los espacios dobles se juntan antes de comparar y guardar
    private function normalizarYValidarDuplicado(array $data, ?int $ignorarId = null): array
    {
        foreach (['Nombre_Puesto', 'Departamento', 'SubDepartamento'] as $campo) {
            $data[$campo] = preg_replace('/\s+/', ' ', trim($data[$campo]));
        }

        $existe = Puesto::where('Nombre_Puesto', $data['Nombre_Puesto'])
            ->where('Departamento', $data['Departamento'])
            ->where('SubDepartamento', $data['SubDepartamento'])
            ->when($ignorarId, fn ($q) => $q->where('ID', '!=', $ignorarId))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'Nombre_Puesto' => 'Ya existe el puesto "' . $data['Nombre_Puesto'] . '" en ' . $data['Departamento'] . ' / ' . ($data['SubDepartamento'] ?: 'sin subdepartamento') . '.',
            ]);
        }

        return $data;
    }

    public function destroy(string $id): RedirectResponse
    {
        $puesto = Puesto::findOrFail($id);

        $empleadosAsociados = LaboralEmpleado::where('ID_Puesto', $id)->count();
        if ($empleadosAsociados > 0) {
            return redirect()->route('puestos.index')
                ->with('error', "No es posible eliminar este puesto porque está asignado a {$empleadosAsociados} empleado(s).");
        }

        $puesto->delete();

        // El legacy no tiene "eliminar puesto"; se deja registro con el mismo estilo que su alta/edición
        // ("... de Puesto con Nombre: X", N_Empleado = 0 porque no es de un empleado). $puesto sigue en memoria tras delete()
        HistorialCambio::create([
            'Usuario_ID' => auth()->id(),
            'N_Empleado' => 0,
            'Cambio' => "Eliminacion de Puesto con Nombre: {$puesto->Nombre_Puesto}",
            'Fecha_Hora' => now('America/Mexico_City'),
        ]);

        return redirect()->route('puestos.index')
            ->with('status', 'Puesto de trabajo eliminado correctamente.');
    }

    // --- Endpoints de API para Carga Dinámica de Responsables ---

    public function apiSubdepartamentos(Request $request): JsonResponse
    {
        $departamento = $request->input('departamento');
        if (empty($departamento)) {
            return response()->json([]);
        }

        $subdepartamentos = Puesto::where('Departamento', $departamento)
            ->whereNotNull('SubDepartamento')
            ->where('SubDepartamento', '!=', '')
            ->distinct()
            ->orderBy('SubDepartamento')
            ->pluck('SubDepartamento');

        return response()->json($subdepartamentos);
    }

    /**
     * Organigrama: empleados ACTIVOS de un puesto, en JSON (solo lectura, no guarda nada).
     *
     * La página del organigrama NO trae a los empleados (son cientos): se piden aquí con fetch
     * solo cuando el usuario da clic en un puesto. Misma relación que el legacy
     * RH/get_employees.php (personales + laborales_empleado por ID_Puesto), pero solo activos.
     */
    public function empleadosPorPuesto(Request $request, int $puesto): JsonResponse
    {
        // 404 si el puesto no existe
        $registro = Puesto::findOrFail($puesto);

        // El nombre solo es enlace al detalle si el usuario tiene permiso del módulo Empleados
        $puedeVerDetalle = (bool) $request->user()?->can('modules.empleados');

        $empleados = DB::table('laborales_empleado as le')
            ->join('personales as p', 'p.N_Empleado', '=', 'le.N_Empleado')
            ->where('le.ID_Puesto', $registro->ID)
            ->where('le.Estatus', 'ACTIVO')
            // Por sucursal y luego por nombre: el JS agrupa por sucursal los puestos grandes
            ->orderBy('le.Fisica')
            ->orderBy('p.Nombre_Completo')
            ->get(['p.N_Empleado', 'p.Nombre_Completo', 'le.Fisica'])
            ->map(fn ($e) => [
                'nombre' => trim((string) $e->Nombre_Completo),
                'sucursal' => trim((string) $e->Fisica) ?: 'Sin sucursal',
                'url' => $puedeVerDetalle ? route('empleados.show', $e->N_Empleado) : null,
            ])
            ->values();

        return response()->json([
            'puesto' => $registro->Nombre_Puesto,
            'empleados' => $empleados,
        ]);
    }

    public function apiEmpleados(Request $request): JsonResponse
    {
        $departamento = $request->input('departamento');
        $subdepartamento = $request->input('subdepartamento');

        if (empty($departamento) || empty($subdepartamento)) {
            return response()->json([]);
        }

        if ($subdepartamento === 'JEFE DE DEPARTAMENTO') {
            $empleados = \App\Models\Personal::join('laborales_empleado as le', 'personales.N_Empleado', '=', 'le.N_Empleado')
                ->join('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
                ->where('pu.Departamento', $departamento)
                ->select('personales.N_Empleado', 'personales.Nombre_Completo')
                ->orderBy('personales.Nombre_Completo')
                ->get();
        } else {
            $empleados = \App\Models\Personal::join('laborales_empleado as le', 'personales.N_Empleado', '=', 'le.N_Empleado')
                ->join('puestos as pu', 'le.ID_Puesto', '=', 'pu.ID')
                ->where('pu.Departamento', $departamento)
                ->where('pu.SubDepartamento', $subdepartamento)
                ->where('le.Estatus', 'ACTIVO')
                ->select('personales.N_Empleado', 'personales.Nombre_Completo')
                ->orderBy('personales.Nombre_Completo')
                ->get();
        }

        return response()->json($empleados);
    }
}
