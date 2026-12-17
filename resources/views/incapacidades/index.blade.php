@extends('layouts.app')

@section('title', 'Incapacidades')
@section('page_title', 'Control de Incapacidades')

@section('content')
<div class="inc-container">
    <!-- Cabecera -->
    <div class="inc-header-card">
        <div class="inc-header-left">
            <div class="inc-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                </svg>
            </div>
            <div>
                <h1>Solicitudes y Control de Incapacidades</h1>
                <p>Registra incapacidades médicas y gestiona su visto bueno (Jefe Directo → RH). Al aprobarse se reflejan automáticamente en la Matriz de Asistencia, Prenómina y Diario.</p>
                @if(!auth()->user()->veTodoElPersonal())
                    <span style="display: inline-block; margin-top: 0.4rem; font-size: 0.76rem; font-weight: 600; color: #7c3aed; background: rgba(124, 58, 237, 0.1); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                        Mostrando únicamente personal a tu cargo ({{ $empleadosActivos->count() }} empleado(s))
                    </span>
                @endif
            </div>
        </div>
        @can('actions.incapacidades_solicitar')
            <button type="button" class="btn-primary-action" onclick="openNewIncapModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Nueva Incapacidad
            </button>
        @endcan
    </div>

    <!-- Tarjetas KPI -->
    <div class="inc-kpi-grid">
        <div class="inc-kpi-card kpi-team" onclick="switchIncTab('inc-personal-tab')">
            <span class="kpi-label">{{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Empleados a tu Cargo' }}</span>
            <strong class="kpi-value">{{ $empleadosActivos->count() }}</strong>
        </div>
        <div class="inc-kpi-card kpi-pending" onclick="switchIncTab('inc-solicitudes-tab'); setIncStatusFilter('PENDIENTE')">
            <span class="kpi-label">Pendientes de Visto Bueno</span>
            <strong class="kpi-value">{{ $kpis['pendientes'] }}</strong>
        </div>
        <div class="inc-kpi-card kpi-today" onclick="switchIncTab('inc-solicitudes-tab'); setIncStatusFilter('APROBADO')">
            <span class="kpi-label">En Incapacidad Hoy</span>
            <strong class="kpi-value">{{ $kpis['en_incapacidad_hoy'] }}</strong>
        </div>
        <div class="inc-kpi-card kpi-approved" onclick="switchIncTab('inc-solicitudes-tab'); setIncStatusFilter('APROBADO')">
            <span class="kpi-label">Aprobadas</span>
            <strong class="kpi-value">{{ $kpis['aprobadas'] }}</strong>
        </div>
        <div class="inc-kpi-card kpi-rejected" onclick="switchIncTab('inc-solicitudes-tab'); setIncStatusFilter('RECHAZADO')">
            <span class="kpi-label">Rechazadas</span>
            <strong class="kpi-value">{{ $kpis['rechazadas'] }}</strong>
        </div>
    </div>

    <!-- Pestañas -->
    <div class="inc-tabs">
        <button type="button" class="inc-tab-btn active" data-tab="inc-personal-tab" onclick="switchIncTab('inc-personal-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            {{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Personal a tu Cargo' }}
            <span class="inc-tab-count">{{ $empleadosActivos->count() }}</span>
        </button>
        <button type="button" class="inc-tab-btn" data-tab="inc-solicitudes-tab" onclick="switchIncTab('inc-solicitudes-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            Bandeja de Solicitudes
            @if($kpis['pendientes'] > 0)
                <span class="inc-tab-badge-pending">{{ $kpis['pendientes'] }}</span>
            @endif
        </button>
    </div>

    <!-- PESTAÑA 1: PERSONAL -->
    <div id="inc-personal-tab" class="inc-tab-panel active">
        <div class="table-container-card">
            <div class="table-header-toolbar">
                <div class="flex-between" style="margin-bottom: 0.75rem;">
                    <h3 class="table-toolbar-title">{{ auth()->user()->veTodoElPersonal() ? 'Listado de Empleados e Incapacidades' : 'Empleados a tu Cargo' }}</h3>
                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                        <div class="search-input-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" id="incEmpSearch" onkeyup="empCurrentPage = 1; applyIncEmpTableView()" placeholder="Buscar por # EMP, nombre, puesto...">
                        </div>
                        <select id="incEmpPageSize" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                            <option value="15">15</option>
                            <option value="30" selected>30</option>
                            <option value="100">100</option>
                            <option value="all">Todos</option>
                        </select>
                        <button type="button" class="btn-excel-export" onclick="exportIncPersonalToExcel()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                            Exportar Excel
                        </button>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    @if($sucursalesList->count() > 0)
                        <select id="incEmpSucursalFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                            <option value="">Ubicación Física: Todas</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}">{{ $suc }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select id="incEmpDeptoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Departamento: Todos</option>
                        @foreach($departamentosList as $dep)
                            <option value="{{ $dep }}">{{ $dep }}</option>
                        @endforeach
                    </select>
                    <select id="incEmpSubdeptoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Subdepartamento: Todos</option>
                        @foreach($subdepartamentosList as $sub)
                            <option value="{{ $sub }}">{{ $sub }}</option>
                        @endforeach
                    </select>
                    <select id="incEmpPuestoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Puesto: Todos</option>
                        @foreach($puestosList as $pue)
                            <option value="{{ $pue }}">{{ $pue }}</option>
                        @endforeach
                    </select>
                    {{-- Tipo de pago (12-15): '—' = sin capturar --}}
                    <select id="incEmpTipoPagoFilter" class="inc-mini-select" onchange="empCurrentPage = 1; applyIncEmpTableView()">
                        <option value="">Tipo de Pago: Todos</option>
                        <option value="Quincenal">Quincenal</option>
                        <option value="Semanal">Semanal</option>
                        <option value="—">Sin capturar</option>
                    </select>
                    <button type="button" class="btn-secondary" style="padding: 0.42rem 0.75rem; font-size: 0.78rem;" onclick="resetIncEmpFilters()">
                        Limpiar filtros
                    </button>
                </div>
            </div>

            <div class="inc-pagination-bar">
                <span id="incEmpPageInfo">—</span>
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn-secondary" id="incEmpPrevBtn" onclick="empCurrentPage--; applyIncEmpTableView()">« Anterior</button>
                    <button type="button" class="btn-secondary" id="incEmpNextBtn" onclick="empCurrentPage++; applyIncEmpTableView()">Siguiente »</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="incEmpleadosTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortIncEmpTable(0, 'num', this)"># EMP <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(1, 'text', this)">Nombre Completo <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(2, 'text', this)">Puesto / Departamento <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(7, 'text', this)">Razón Social <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncEmpTable(3, 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" style="text-align: center;" onclick="sortIncEmpTable(5, 'num', this)">Días {{ $anioActual }} <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($empleadosActivos as $emp)
                            <tr class="inc-emp-row"
                                data-emp="{{ $emp['n_empleado'] }}"
                                data-nombre="{{ $emp['nombre'] }}"
                                data-razon="{{ $emp['razon_social'] }}"
                                data-sucursal="{{ $emp['sucursal'] }}"
                                data-tipo-pago="{{ $emp['tipo_pago'] }}"
                                data-departamento="{{ $emp['departamento'] }}"
                                data-subdepartamento="{{ $emp['subdepartamento'] }}"
                                data-puesto="{{ $emp['puesto'] }}"
                                data-dias-anio="{{ $emp['dias_anio'] }}"
                                onclick="openIncEmpHistorialModal({{ $emp['n_empleado'] }})"
                                style="cursor: pointer;"
                                title="Clic para ver historial de incapacidades de {{ $emp['nombre'] }}">
                                <td class="font-semibold">{{ $emp['n_empleado'] }}</td>
                                <td>
                                    <div class="font-semibold" style="color: var(--primary); display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                                        <span>{{ $emp['nombre'] }}</span>
                                        @include('partials.badge-tipo-pago', ['tipo' => $emp['tipo_pago'] ?? null])
                                        @if($emp['en_incapacidad_hoy'])
                                            <span class="badge-inc-hoy">En incapacidad hoy</span>
                                        @endif
                                        @if(($emp['pendientes_jefe'] ?? 0) > 0)
                                            <span class="badge-emp-pend-jefe"
                                                  onclick="event.stopPropagation(); irASolicitudesIncEmpleado('{{ $emp['n_empleado'] }}')"
                                                  title="Pendiente de visto bueno del Jefe Directo (clic para revisar)">
                                                ⏳ Pend. Jefe{{ $emp['pendientes_jefe'] > 1 ? ' (' . $emp['pendientes_jefe'] . ')' : '' }}
                                            </span>
                                        @endif
                                        @if(($emp['pendientes_rh'] ?? 0) > 0)
                                            <span class="badge-emp-pend-rh"
                                                  onclick="event.stopPropagation(); irASolicitudesIncEmpleado('{{ $emp['n_empleado'] }}')"
                                                  title="Pendiente de aprobación final por RH (clic para revisar)">
                                                🛡️ Pend. RH{{ $emp['pendientes_rh'] > 1 ? ' (' . $emp['pendientes_rh'] . ')' : '' }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $emp['razon_social'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $emp['puesto'] }}</div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">
                                        {{ $emp['departamento'] }}{{ $emp['subdepartamento'] && $emp['subdepartamento'] !== '—' ? ' · ' . $emp['subdepartamento'] : '' }}
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">{{ $emp['razon_social'] }}</td>
                                <td style="white-space: nowrap; font-weight: 600;">{{ $emp['sucursal'] }}</td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <span class="badge-dias-anio {{ $emp['dias_anio'] > 0 ? 'has-days' : '' }}">
                                        {{ $emp['dias_anio'] }} día(s)
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    @can('actions.incapacidades_solicitar')
                                        <button type="button" class="btn-solicitar-row" onclick="event.stopPropagation(); openNewIncapModal({{ $emp['n_empleado'] }})">
                                            + Registrar
                                        </button>
                                    @else
                                        <span style="color: var(--text-muted);">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="no-records-row">
                                    {{ auth()->user()->veTodoElPersonal() ? 'No hay empleados activos registrados.' : 'No tienes empleados asignados como jefe directo todavía.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PESTAÑA 2: BANDEJA DE SOLICITUDES -->
    <div id="inc-solicitudes-tab" class="inc-tab-panel">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Bandeja de Solicitudes</h3>
                    <button type="button" class="inc-filter-pill {{ $kpis['pendientes'] > 0 ? 'active' : '' }}" data-status="PENDIENTE" onclick="setIncStatusFilter('PENDIENTE')">
                        Pendientes ({{ $kpis['pendientes'] }})
                    </button>
                    <button type="button" class="inc-filter-pill" data-status="APROBADO" onclick="setIncStatusFilter('APROBADO')">
                        Aprobadas
                    </button>
                    <button type="button" class="inc-filter-pill" data-status="PEND_NOMINA" onclick="setIncStatusFilter('PEND_NOMINA')">
                        Pend. Nómina ({{ $kpis['pendientes_nomina'] ?? 0 }})
                    </button>
                    <button type="button" class="inc-filter-pill" data-status="RECHAZADO" onclick="setIncStatusFilter('RECHAZADO')">
                        Rechazadas
                    </button>
                    <button type="button" class="inc-filter-pill {{ $kpis['pendientes'] === 0 ? 'active' : '' }}" data-status="ALL" onclick="setIncStatusFilter('ALL')">
                        Todas
                    </button>
                    {{-- Fases (12-17): segunda fila compacta, pegada a la de estatus; se combina con estatus y buscador --}}
                    <div class="inc-fase-filtros">
                        <span class="inc-fase-filtros-lbl">Fase:</span>
                        <button type="button" class="inc-fase-pill active" data-fase-filtro="ALL" onclick="setIncFaseFilter('ALL')">Todas</button>
                        <button type="button" class="inc-fase-pill" data-fase-filtro="INICIO" onclick="setIncFaseFilter('INICIO')">Inicio</button>
                        <button type="button" class="inc-fase-pill" data-fase-filtro="EXTENSION" onclick="setIncFaseFilter('EXTENSION')">Extensión</button>
                        <button type="button" class="inc-fase-pill" data-fase-filtro="CON_ALTA" onclick="setIncFaseFilter('CON_ALTA')">Con alta</button>
                        <button type="button" class="inc-fase-pill" data-fase-filtro="SIN_REGISTRAR" onclick="setIncFaseFilter('SIN_REGISTRAR')" title="El periodo aprobado ya terminó y no se registró el alta">Alta sin registrar</button>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="search-input-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="incSearch" onkeyup="applyIncFilter()" placeholder="Buscar empleado, ubicación, tipo...">
                    </div>
                    <button type="button" class="btn-excel-export" onclick="exportIncSolicitudesToExcel()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                        Exportar Excel
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="incapacidadesTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('empleado', 'text', this)">Empleado <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('ubicacion', 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('tipo', 'text', this)">Tipo / Doc. <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('fecha', 'text', this)">Periodo <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('dias', 'num', this)">Días <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortIncSolicitudesTable('estatus', 'text', this)">Estatus / Revisión <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($solicitudes as $inc)
                            @php
                                $est = strtoupper((string) ($inc->Estatus ?: 'APROBADO'));
                                $esHoy = $est === 'APROBADO' && $hoyMx >= $inc->Fecha_Inicio && $hoyMx <= $inc->Fecha_Fin;
                                $solicitanteNombre = $inc->solicitanteUsuario?->Nombre ?: ($inc->solicitanteUsuario?->Username ?: ($inc->Solicitante ? 'Usuario #' . $inc->Solicitante : 'Histórico'));
                                $tipoLabel = \App\Models\Incapacidad::etiquetaTipo($inc->Descripcion);
                                $tipoCode  = \App\Models\Incapacidad::codigoPrenomina($inc->Descripcion);
                                $docUrl = (!empty($inc->Ruta_Documento) && $legacyUrl !== '')
                                    ? $legacyUrl . '/' . ltrim($inc->Ruta_Documento, '/')
                                    : '';

                                $jefeDirectoId = $inc->personal?->laboral?->Jefe_Directo_ID ? (int) $inc->personal->laboral->Jefe_Directo_ID : null;
                                $jefeDirectoNombre = $inc->personal?->laboral?->jefeDirecto?->Nombre ?: null;
                                $faltaVoBoJefe = ($est === 'PENDIENTE' && $jefeDirectoId !== null && $inc->VoBo_Jefe_Fecha === null);
                                $soySuJefe = ($jefeDirectoId !== null && (int) auth()->user()->ID === $jefeDirectoId);
                                $puedeAprobarRh = auth()->user()->can('actions.incapacidades_aprobar');
                                $puedeNomina = $puedeAprobarRh || in_array(auth()->user()->Rol, ['Admin', 'RH', 'Nominas'], true);
                                $subidoNomina = (bool) ($inc->Subido_Nomina ?? false);
                                // Fases (12-17): resumen del caso (stepper de fases y filtro "Fase:")
                                $resumenCaso = $casosResumen->get((int) ($inc->Incapacidad_Origen_ID ?: $inc->ID));
                                $faseFila = $inc->Fase ?: \App\Models\Incapacidad::FASE_INICIO;

                                // Stepper 3 nodos
                                $rechazadoEnJefe = ($est === 'RECHAZADO' && $jefeDirectoId !== null && $inc->VoBo_Jefe_Fecha === null);
                                $s1Class = 'step-done';
                                $s1Sub   = $solicitanteNombre;
                                $s1Date  = $inc->Fecha_Solicitud ? $inc->Fecha_Solicitud->format('d/m H:i') : '';

                                if ($rechazadoEnJefe) {
                                    $s2Class = 'step-rejected'; $s2Title = 'Rechazado';
                                    $s2Sub = $inc->Revisado_Nombre ?: ($jefeDirectoNombre ?: 'Jefe');
                                    $s2Date = $inc->Fecha_Revision ? $inc->Fecha_Revision->format('d/m H:i') : '';
                                } elseif ($inc->VoBo_Jefe_Fecha !== null) {
                                    $s2Class = 'step-done'; $s2Title = 'Jefe OK';
                                    $s2Sub = $inc->VoBo_Jefe_Nombre ?: 'Jefe Directo';
                                    $s2Date = $inc->VoBo_Jefe_Fecha->format('d/m H:i');
                                } elseif ($jefeDirectoId === null) {
                                    $s2Class = 'step-skipped'; $s2Title = 'Sin Jefe';
                                    $s2Sub = 'Directo a RH'; $s2Date = '';
                                } elseif ($est === 'APROBADO') {
                                    $s2Class = 'step-done'; $s2Title = 'Jefe OK';
                                    $s2Sub = $jefeDirectoNombre ?: 'Jefe Directo'; $s2Date = '';
                                } else {
                                    $s2Class = 'step-waiting'; $s2Title = 'En espera';
                                    $s2Sub = $jefeDirectoNombre ?: 'Jefe Directo'; $s2Date = '';
                                }

                                if ($est === 'APROBADO') {
                                    $s3Class = 'step-done'; $s3Title = 'Aprobado';
                                    $s3Sub = $inc->Revisado_Nombre ?: 'RH / Admin';
                                    $s3Date = $inc->Fecha_Revision ? $inc->Fecha_Revision->format('d/m H:i') : '';
                                } elseif ($est === 'RECHAZADO' && !$rechazadoEnJefe) {
                                    $s3Class = 'step-rejected'; $s3Title = 'Rechazado';
                                    $s3Sub = $inc->Revisado_Nombre ?: 'RH / Admin';
                                    $s3Date = $inc->Fecha_Revision ? $inc->Fecha_Revision->format('d/m H:i') : '';
                                } elseif ($est === 'PENDIENTE' && !$faltaVoBoJefe) {
                                    $s3Class = 'step-waiting'; $s3Title = 'En espera';
                                    $s3Sub = 'RH / Admin'; $s3Date = '';
                                } else {
                                    $s3Class = 'step-idle'; $s3Title = 'RH / Admin';
                                    $s3Sub = $rechazadoEnJefe ? 'Detenido' : 'Pendiente'; $s3Date = '';
                                }

                                $line1Class = 'line-green';
                                if ($s2Class === 'step-done') {
                                    $line2Class = ($s3Class === 'step-done' || $s3Class === 'step-waiting' || $s3Class === 'step-rejected') ? 'line-green' : 'line-dashed';
                                } elseif ($s2Class === 'step-skipped') {
                                    $line2Class = 'line-gray';
                                } else {
                                    $line2Class = 'line-dashed';
                                }
                            @endphp
                            <tr class="inc-row"
                                data-status="{{ $est }}"
                                data-nomina="{{ $subidoNomina ? '1' : '0' }}"
                                data-fase="{{ $faseFila }}"
                                data-alta="{{ $resumenCaso['estado_alta'] ?? 'ABIERTO' }}"
                                data-sort-empleado="{{ $inc->personal->Nombre_Completo ?? 'Empleado #' . $inc->N_Empleado }}"
                                data-sort-ubicacion="{{ $inc->personal->laboral->Fisica ?? '—' }}"
                                data-sort-tipo="{{ $tipoLabel }}"
                                data-sort-fecha="{{ $inc->Fecha_Inicio }}"
                                data-sort-dias="{{ (int) $inc->Total_Dias }}"
                                data-sort-estatus="{{ $est }}"
                                data-exp-emp="{{ $inc->N_Empleado }}"
                                data-exp-nombre="{{ $inc->personal->Nombre_Completo ?? 'Empleado #' . $inc->N_Empleado }}"
                                data-exp-puesto="{{ $inc->personal->laboral->puesto->Nombre_Puesto ?? '—' }}"
                                data-exp-ubicacion="{{ $inc->personal->laboral->Fisica ?? '—' }}"
                                data-exp-tipo="{{ $tipoLabel }} ({{ $tipoCode }})"
                                data-exp-fi="{{ \Carbon\Carbon::parse($inc->Fecha_Inicio)->format('d/m/Y') }}"
                                data-exp-ff="{{ \Carbon\Carbon::parse($inc->Fecha_Fin)->format('d/m/Y') }}"
                                data-exp-dias="{{ (int) $inc->Total_Dias }}"
                                data-exp-solicitante="{{ $solicitanteNombre }}"
                                data-exp-vobo="{{ $inc->VoBo_Jefe_Nombre ? $inc->VoBo_Jefe_Nombre . ($inc->VoBo_Jefe_Fecha ? ' (' . $inc->VoBo_Jefe_Fecha->format('d/m/Y H:i') . ')' : '') : ($jefeDirectoId === null ? 'Sin Jefe (Directo a RH)' : 'Pendiente') }}"
                                data-exp-rh="{{ $inc->Revisado_Nombre ? $inc->Revisado_Nombre . ($inc->Fecha_Revision ? ' (' . $inc->Fecha_Revision->format('d/m/Y H:i') . ')' : '') : ($est === 'APROBADO' ? 'Histórico' : 'Pendiente') }}"
                                id="inc-row-{{ $inc->ID }}">
                                <td>
                                    <div class="font-semibold">
                                        #{{ $inc->N_Empleado }} — {{ $inc->personal->Nombre_Completo ?? 'Empleado #' . $inc->N_Empleado }}
                                        @if($esHoy)
                                            <span class="badge-inc-hoy">En curso hoy</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $inc->personal->laboral->puesto->Nombre_Puesto ?? '—' }}
                                    </div>
                                </td>
                                <td style="white-space: nowrap; font-weight: 600;">
                                    {{ $inc->personal->laboral->Fisica ?? '—' }}
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                                        <span class="badge-inc-code">{{ $tipoCode }}</span>
                                        <span style="font-size: 0.8rem; font-weight: 600;">{{ $tipoLabel }}</span>
                                    </div>
                                    @if($docUrl !== '')
                                        <a href="{{ $docUrl }}" target="_blank" rel="noopener" style="font-size: 0.72rem; color: var(--primary); text-decoration: none; font-weight: 600;">
                                            📎 Ver documento
                                        </a>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    <div class="font-semibold">
                                        {{ \Carbon\Carbon::parse($inc->Fecha_Inicio)->format('d/m/Y') }}
                                        <span style="color: var(--text-muted); margin: 0 0.2rem;">→</span>
                                        {{ \Carbon\Carbon::parse($inc->Fecha_Fin)->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="badge-dias">{{ (int) $inc->Total_Dias }} día(s)</span>
                                </td>
                                <td class="vac-stepper-cell">
                                    <div class="vac-stepper">
                                        <div class="vac-step {{ $s1Class }}" title="Solicitado por {{ $s1Sub }}{{ $s1Date ? ' · ' . $s1Date : '' }}">
                                            <span class="vac-step-dot">
                                                <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="2.5 6.5 5 9 9.5 3.5"/></svg>
                                            </span>
                                            <span class="vac-step-title">Solicitado</span>
                                            <span class="vac-step-sub">{{ $s1Date ?: $s1Sub }}</span>
                                        </div>
                                        <span class="vac-step-line {{ $line1Class }}"></span>
                                        <div class="vac-step {{ $s2Class }}" title="{{ $s2Title }}: {{ $s2Sub }}{{ $s2Date ? ' · ' . $s2Date : '' }}">
                                            <span class="vac-step-dot">
                                                @if($s2Class === 'step-done')
                                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="2.5 6.5 5 9 9.5 3.5"/></svg>
                                                @elseif($s2Class === 'step-rejected')
                                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="3" x2="9" y2="9"/><line x1="9" y1="3" x2="3" y2="9"/></svg>
                                                @endif
                                            </span>
                                            <span class="vac-step-title">{{ $s2Title }}</span>
                                            <span class="vac-step-sub">{{ $s2Date ?: $s2Sub }}</span>
                                        </div>
                                        <span class="vac-step-line {{ $line2Class }}"></span>
                                        <div class="vac-step {{ $s3Class }}" title="{{ $s3Title }}: {{ $s3Sub }}{{ $s3Date ? ' · ' . $s3Date : '' }}">
                                            <span class="vac-step-dot">
                                                @if($s3Class === 'step-done')
                                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="2.5 6.5 5 9 9.5 3.5"/></svg>
                                                @elseif($s3Class === 'step-rejected')
                                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="3" x2="9" y2="9"/><line x1="9" y1="3" x2="3" y2="9"/></svg>
                                                @endif
                                            </span>
                                            <span class="vac-step-title">{{ $s3Title }}</span>
                                            <span class="vac-step-sub">{{ $s3Date ?: $s3Sub }}</span>
                                        </div>
                                    </div>
                                    {{-- Fases (12-17): segundo stepper con las 3 fases del caso (Inicio → Extensión → Alta) --}}
                                    @include('incapacidades._fases-caso', ['inc' => $inc, 'resumen' => $resumenCaso])
                                    @if($est === 'RECHAZADO' && $inc->Motivo_Rechazo)
                                        <div style="font-size: 0.72rem; color: var(--baja); margin-top: 0.35rem; font-style: italic; text-align: center;">
                                            "{{ $inc->Motivo_Rechazo }}"
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    @if($est === 'PENDIENTE')
                                        @if($faltaVoBoJefe)
                                            <div class="vac-actions-wrap">
                                                @if($soySuJefe)
                                                    <button type="button" class="vac-act-btn vac-act-vobo" onclick="voboJefeInc({{ $inc->ID }}, this)">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"/></svg>
                                                        <span>VoBo Jefe</span>
                                                    </button>
                                                    <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectIncModal({{ $inc->ID }})" title="Rechazar solicitud">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                    </button>
                                                @elseif($puedeAprobarRh)
                                                    <span class="vac-wait-chip">Falta VoBo Jefe</span>
                                                    <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectIncModal({{ $inc->ID }})" title="Rechazar solicitud">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                    </button>
                                                @else
                                                    <span class="vac-wait-chip">En espera de Jefe</span>
                                                @endif
                                            </div>
                                        @else
                                            @if($puedeAprobarRh)
                                                <div class="vac-actions-wrap">
                                                    <button type="button" class="vac-act-btn vac-act-approve" onclick="approveInc({{ $inc->ID }}, this)">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"/></svg>
                                                        <span>Aprobar</span>
                                                    </button>
                                                    <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectIncModal({{ $inc->ID }})" title="Rechazar solicitud">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="vac-wait-chip">En espera de RH</span>
                                            @endif
                                        @endif
                                    @elseif($est === 'APROBADO')
                                        @php
                                            $nominaTip = $subidoNomina
                                                ? 'Subida a nóminas por ' . ($inc->Nomina_Nombre ?: 'Usuario') . ($inc->Nomina_Fecha ? ' · ' . $inc->Nomina_Fecha->format('d/m/Y H:i') : '')
                                                : 'Pendiente de subir al sistema de nóminas';
                                        @endphp
                                        @if($puedeNomina)
                                            <label class="vac-nomina-check {{ $subidoNomina ? 'is-checked' : '' }}" id="inc-nomina-wrap-{{ $inc->ID }}" title="{{ $nominaTip }}">
                                                <input type="checkbox"
                                                       {{ $subidoNomina ? 'checked' : '' }}
                                                       onchange="toggleIncNomina({{ $inc->ID }}, this)">
                                                <span class="vac-nomina-box">
                                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="2.5 6.5 5 9 9.5 3.5"/></svg>
                                                </span>
                                                <span class="vac-nomina-label">{{ $subidoNomina ? 'En Nómina' : 'Pend. Nómina' }}</span>
                                            </label>
                                        @else
                                            <span class="vac-nomina-static {{ $subidoNomina ? 'is-checked' : '' }}" title="{{ $nominaTip }}">
                                                {{ $subidoNomina ? '✓ En Nómina' : '⏳ Pend. Nómina' }}
                                            </span>
                                        @endif
                                    @endif
                                    {{-- Fases (12-17): ver el caso completo (inicio, extensiones, alta y documentos) --}}
                                    <button type="button" class="inc-caso-btn" onclick="openIncCasoModal({{ $inc->ID }})" title="Fases y documentos del caso">
                                        📂 Caso
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="no-records-row">No hay incapacidades registradas.</td>
                            </tr>
                        @endforelse
                        <tr id="inc-empty-filtered" class="hidden">
                            <td colspan="7" class="no-records-row">No hay solicitudes que coincidan con el filtro seleccionado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('actions.incapacidades_solicitar')
<!-- MODAL: NUEVA SOLICITUD DE INCAPACIDAD -->
<div id="newIncapModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4>Registrar Solicitud de Incapacidad</h4>
            <button type="button" class="btn-close-modal" onclick="closeNewIncapModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="inc-notice-box">
                Flujo de aprobación: <strong>1) VoBo del Jefe Directo</strong> → <strong>2) Aprobación final de RH/Admin</strong>. Al aprobarse se refleja automáticamente en Incidencias y Prenómina.
            </div>

            <div class="form-group-modal">
                <label for="ni-emp-filter">Buscar y Seleccionar Empleado:</label>
                <input type="text" id="ni-emp-filter" class="form-control-modal" placeholder="Escribe # EMP o nombre para filtrar..." oninput="filterIncEmpDropdown()">
                <select id="ni-emp-select" data-tipo-pago-check class="form-control-modal" style="margin-top: 0.35rem;">
                    <option value="">-- Selecciona un empleado --</option>
                    @foreach($empleadosActivos as $emp)
                        <option value="{{ $emp['n_empleado'] }}" data-tipo-pago="{{ $emp['tipo_pago'] }}">
                            #{{ $emp['n_empleado'] }} — {{ $emp['nombre'] }} ({{ $emp['sucursal'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group-modal">
                <label for="ni-tipo">Tipo de Incapacidad:</label>
                <select id="ni-tipo" class="form-control-modal" onchange="actualizarTipoDocInicialInc()">
                    @foreach($tiposIncapacidad as $clave => $info)
                        <option value="{{ $clave }}">{{ $info['label'] }} ({{ $info['code'] }})</option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div class="form-group-modal">
                    <label for="ni-fecha-inicio">Fecha de Inicio:</label>
                    <input type="date" id="ni-fecha-inicio" class="form-control-modal" onchange="recalcIncDays()">
                </div>
                <div class="form-group-modal">
                    <label for="ni-fecha-fin">Fecha de Fin:</label>
                    <input type="date" id="ni-fecha-fin" class="form-control-modal" onchange="recalcIncDays()">
                </div>
            </div>

            <div class="form-group-modal">
                <label for="ni-total-dias">Total de Días (editable):</label>
                <input type="number" id="ni-total-dias" class="form-control-modal" min="1" max="365" value="1">
                <span style="font-size: 0.74rem; color: var(--text-muted);">
                    Calculado en días calendario (IMSS). Puedes ajustarlo manualmente si aplica.
                </span>
            </div>

            <div class="form-group-modal">
                <label for="ni-archivo">Documento de Incapacidad (opcional — PDF, JPG, PNG, DOC):</label>
                <input type="file" id="ni-archivo" class="form-control-modal" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            </div>

            {{-- Fases (12-17): qué documento es (riesgo de trabajo = ST-7; demás = certificado inicial) --}}
            <div class="form-group-modal">
                <label for="ni-tipo-doc">Tipo de documento (si adjuntas uno):</label>
                <select id="ni-tipo-doc" class="form-control-modal"></select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeNewIncapModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitNewIncap(this)">
                Enviar Solicitud
            </button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: HISTORIAL DE INCAPACIDADES DEL EMPLEADO -->
<div id="incEmpHistorialModal" class="modal-overlay hidden" onclick="if (event.target === this) closeIncEmpHistorialModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 780px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div>
                <h4 id="ieh-nombre">Historial de Incapacidades</h4>
                <div id="ieh-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeIncEmpHistorialModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <div class="inc-emp-summary">
                <div>
                    <span class="inc-mini-label">Total Registros</span>
                    <strong id="ieh-eventos">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Días Aprobados</span>
                    <strong id="ieh-dias" style="color: #7c3aed;">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Jefe Directo</span>
                    <strong id="ieh-jefe" style="font-size: 0.82rem;">—</strong>
                </div>
            </div>

            <div id="ieh-loader" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.88rem;">
                Cargando historial de incapacidades...
            </div>

            <div id="ieh-table-wrap" class="table-responsive hidden" style="border: 1px solid var(--border-color); border-radius: 10px;">
                <table class="premium-table">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Periodo</th>
                            <th>Días</th>
                            <th>Documento</th>
                            <th>Estatus / Revisión</th>
                        </tr>
                    </thead>
                    <tbody id="ieh-tbody"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <div>
                @can('actions.incapacidades_solicitar')
                    <button type="button" class="btn-primary-action" onclick="registrarIncDesdeHistorial()" style="padding: 0.48rem 0.95rem; font-size: 0.82rem;">
                        + Registrar Incapacidad
                    </button>
                @endcan
            </div>
            <button type="button" class="btn-secondary" onclick="closeIncEmpHistorialModal()">Cerrar</button>
        </div>
    </div>
</div>

<!-- MODAL: RECHAZAR INCAPACIDAD -->
<div id="rejectIncModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Rechazar Solicitud de Incapacidad</h4>
            <button type="button" class="btn-close-modal" onclick="closeRejectIncModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Indica el motivo del rechazo. La incapacidad no se reflejará en Incidencias ni en Prenómina.</p>
            <input type="hidden" id="reject-inc-id">
            <div class="form-group-modal">
                <label for="reject-inc-reason">Motivo de rechazo (obligatorio):</label>
                <textarea id="reject-inc-reason" rows="3" class="form-control-modal" placeholder="Ej. Falta certificado oficial del IMSS o fechas incorrectas..."></textarea>
                <span class="error-msg-modal hidden" id="reject-inc-error">El motivo debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeRejectIncModal()">Cancelar</button>
            <button type="button" class="btn-danger" onclick="submitRejectInc(this)">Confirmar Rechazo</button>
        </div>
    </div>
</div>

<!-- MODAL: CASO DE INCAPACIDAD (12-17) — fases INICIO → EXTENSIÓN → ALTA con sus documentos (ST-7 / ST-2 IMSS) -->
<div id="incCasoModal" class="modal-overlay hidden" onclick="if (event.target === this) closeIncCasoModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 720px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div>
                <h4 id="caso-titulo">Caso de incapacidad</h4>
                <div id="caso-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeIncCasoModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <div class="inc-notice-box" id="caso-nota-imss"></div>

            <div class="inc-emp-summary">
                <div>
                    <span class="inc-mini-label">Días aprobados</span>
                    <strong id="caso-dias" style="color: #7c3aed;">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Fases</span>
                    <strong id="caso-nfases">0</strong>
                </div>
                <div>
                    <span class="inc-mini-label">Estado</span>
                    <strong id="caso-estado" style="font-size: 0.82rem;">—</strong>
                </div>
            </div>

            <div id="caso-loader" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.88rem;">
                Cargando caso...
            </div>
            <div id="caso-timeline" class="caso-timeline hidden"></div>
            <div id="caso-bloqueo" class="caso-bloqueo hidden"></div>
        </div>
        <div class="modal-footer" style="justify-content: space-between; flex-wrap: wrap;">
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @can('actions.incapacidades_solicitar')
                    <button type="button" id="caso-btn-extender" class="btn-primary-action hidden" onclick="extenderIncCaso()" style="padding: 0.48rem 0.95rem; font-size: 0.82rem;">
                        + Extender
                    </button>
                @endcan
                {{-- Finalizar (alta) solo RH / Admin (decisión del usuario 12-17) --}}
                @can('actions.incapacidades_aprobar')
                    <button type="button" id="caso-btn-finalizar" class="btn-finalizar-inc hidden" onclick="finalizarIncCaso()">
                        ✓ Finalizar (alta)
                    </button>
                @endcan
            </div>
            <button type="button" class="btn-secondary" onclick="closeIncCasoModal()">Cerrar</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .inc-container { display: flex; flex-direction: column; gap: 1.25rem; }

    .inc-header-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.35rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: var(--shadow-sm);
    }

    .inc-header-left { display: flex; align-items: center; gap: 1.15rem; max-width: 780px; }

    .inc-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: linear-gradient(135deg, #7c3aed 0%, #a855f7 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .inc-header-left h1 { font-size: 1.35rem; font-weight: 700; margin-bottom: 0.2rem; }
    .inc-header-left p { font-size: 0.86rem; color: var(--text-muted); }

    .inc-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 1rem;
    }

    .inc-kpi-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 1rem 1.2rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        cursor: pointer;
        box-shadow: var(--shadow-sm);
        transition: transform 0.15s ease, border-color 0.15s ease;
    }
    .inc-kpi-card:hover { transform: translateY(-2px); border-color: var(--primary); }
    .kpi-label { font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; }
    .kpi-value { font-size: 1.65rem; font-weight: 800; line-height: 1.1; }
    .kpi-team .kpi-value { color: #0f172a; }
    .kpi-pending .kpi-value { color: #d97706; }
    .kpi-today .kpi-value { color: #7c3aed; }
    .kpi-approved .kpi-value { color: #16a34a; }
    .kpi-rejected .kpi-value { color: #dc2626; }

    .inc-tabs { display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1px; }
    .inc-tab-btn {
        background: none;
        border: none;
        padding: 0.8rem 1.15rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        border-bottom: 2px solid transparent;
    }
    .inc-tab-btn:hover, .inc-tab-btn.active { color: var(--primary); }
    .inc-tab-btn.active { border-bottom-color: var(--primary); }
    .inc-tab-count {
        font-size: 0.72rem; font-weight: 700; padding: 0.1rem 0.5rem;
        border-radius: 9999px; background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
    }
    .inc-tab-badge-pending {
        display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; padding: 0 6px;
        border-radius: 9999px; background-color: #f59e0b; color: #ffffff; font-size: 0.72rem; font-weight: 700;
    }
    .inc-tab-panel { display: none; }
    .inc-tab-panel.active { display: block; }

    .table-container-card {
        background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden;
    }
    .table-header-toolbar { padding: 1.15rem 1.25rem; border-bottom: 1px solid var(--border-color); }
    .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
    .table-toolbar-title { font-size: 1.02rem; font-weight: 700; }

    .inc-mini-select {
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 8px;
        padding: 0.45rem 0.65rem; font-size: 0.82rem; color: var(--text-main); outline: none;
    }
    .inc-pagination-bar {
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;
        padding: 0.7rem 1.25rem; border-bottom: 1px solid var(--border-color); font-size: 0.8rem; color: var(--text-muted);
    }
    .inc-pagination-bar .btn-secondary:disabled { opacity: 0.45; cursor: not-allowed; }

    .inc-filter-pill {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.3rem 0.78rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;
    }
    .inc-filter-pill:hover { border-color: var(--primary); color: var(--primary); }
    .inc-filter-pill.active { background-color: var(--primary); border-color: var(--primary); color: #ffffff; }

    /* Filtro de fase (12-17): fila compacta pegada a la de estatus; morado para distinguirla del estatus (azul) */
    .inc-fase-filtros { flex-basis: 100%; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: -0.1rem; }
    .inc-fase-filtros-lbl { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-right: 0.15rem; }
    .inc-fase-pill {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.18rem 0.6rem; font-size: 0.72rem; font-weight: 600; cursor: pointer;
    }
    .inc-fase-pill:hover { border-color: #7c3aed; color: #7c3aed; }
    .inc-fase-pill.active { background-color: #7c3aed; border-color: #7c3aed; color: #ffffff; }

    .search-input-box { position: relative; width: 100%; max-width: 300px; }
    .search-icon { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
    .search-input-box input {
        width: 100%; background-color: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 8px; padding: 0.5rem 0.9rem 0.5rem 2.2rem; font-size: 0.85rem; color: var(--text-main); outline: none;
    }

    .table-responsive { width: 100%; overflow-x: auto; }
    .premium-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.86rem; }
    .premium-table th {
        background-color: var(--bg-page); color: var(--text-muted); font-weight: 600;
        padding: 0.8rem 1.1rem; border-bottom: 1px solid var(--border-color); font-size: 0.78rem; text-transform: uppercase;
    }
    .premium-table td { padding: 0.85rem 1.1rem; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
    .premium-table tr:last-child td { border-bottom: none; }
    .premium-table tr:hover td { background-color: var(--bg-card-hover); }
    .font-semibold { font-weight: 600; }
    .no-records-row { text-align: center; padding: 2.5rem !important; color: var(--text-muted); font-style: italic; }

    .th-sortable { cursor: pointer; user-select: none; white-space: nowrap; }
    .th-sortable:hover, .th-sortable.sort-active { color: var(--primary); }
    .sort-icon { font-size: 0.78rem; opacity: 0.55; margin-left: 3px; }
    .th-sortable.sort-active .sort-icon { opacity: 1; }

    .badge-inc-hoy {
        display: inline-flex; align-items: center; padding: 0.14rem 0.52rem; border-radius: 9999px;
        font-size: 0.68rem; font-weight: 700; background-color: rgba(124, 58, 237, 0.12); color: #7c3aed;
    }
    .badge-inc-code {
        display: inline-flex; padding: 0.14rem 0.45rem; border-radius: 5px;
        font-size: 0.68rem; font-weight: 800; background-color: #f3e8ff; color: #7c3aed; border: 1px solid rgba(124, 58, 237, 0.25);
    }
    .badge-dias {
        display: inline-flex; padding: 0.2rem 0.55rem; border-radius: 6px;
        font-size: 0.78rem; font-weight: 700; background-color: var(--bg-page); border: 1px solid var(--border-color);
    }
    .badge-dias-anio {
        display: inline-flex; padding: 0.22rem 0.6rem; border-radius: 9999px; font-size: 0.76rem; font-weight: 700;
        background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color);
    }
    .badge-dias-anio.has-days { background-color: rgba(124, 58, 237, 0.12); color: #7c3aed; border-color: rgba(124, 58, 237, 0.25); }

    .badge-emp-pend-jefe {
        display: inline-flex; align-items: center; padding: 0.14rem 0.52rem; border-radius: 9999px;
        font-size: 0.69rem; font-weight: 700; background-color: rgba(245, 158, 11, 0.16); color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.4); cursor: pointer;
    }
    .badge-emp-pend-rh {
        display: inline-flex; align-items: center; padding: 0.14rem 0.52rem; border-radius: 9999px;
        font-size: 0.69rem; font-weight: 700; background-color: rgba(37, 99, 235, 0.12); color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, 0.35); cursor: pointer;
    }

    .status-badge { display: inline-flex; align-items: center; padding: 0.24rem 0.65rem; border-radius: 9999px; font-size: 0.725rem; font-weight: 700; }
    .badge-pending-req { background-color: rgba(245, 158, 11, 0.14); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.35); }
    .badge-step2 { background-color: rgba(37, 99, 235, 0.12); color: #1d4ed8; border: 1px solid rgba(37, 99, 235, 0.3); }
    .badge-ontime { background-color: rgba(22, 163, 74, 0.1); color: var(--activo); }
    .badge-falta { background-color: rgba(220, 38, 38, 0.1); color: var(--baja); }

    .btn-primary-action {
        background-color: var(--primary); color: #ffffff; border: none; border-radius: 8px;
        padding: 0.55rem 1.15rem; font-size: 0.875rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.45rem;
    }
    .btn-primary-action:hover { background-color: var(--primary-hover); }

    .btn-excel-export {
        background-color: #16a34a; color: #ffffff; border: none; border-radius: 8px;
        padding: 0.48rem 0.9rem; font-size: 0.8rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.4rem; white-space: nowrap;
    }
    .btn-excel-export:hover { background-color: #15803d; }

    .btn-solicitar-row {
        background-color: rgba(124, 58, 237, 0.1); color: #7c3aed; border: 1px solid rgba(124, 58, 237, 0.28);
        border-radius: 7px; padding: 0.35rem 0.75rem; font-size: 0.76rem; font-weight: 600; cursor: pointer;
    }
    .btn-solicitar-row:hover { background-color: #7c3aed; color: #ffffff; }

    /* Stepper horizontal minimalista (idéntico a Vacaciones) */
    .vac-stepper-cell { min-width: 265px; }
    .vac-stepper { display: flex; align-items: flex-start; justify-content: center; }
    .vac-step { display: flex; flex-direction: column; align-items: center; text-align: center; width: 74px; flex-shrink: 0; position: relative; z-index: 2; }
    .vac-step-dot {
        width: 19px; height: 19px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
        margin-bottom: 0.3rem; background-color: var(--bg-card); border: 2px solid #cbd5e1; color: #ffffff; box-sizing: border-box;
    }
    .vac-step-dot svg { width: 10px; height: 10px; }
    .vac-step.step-done .vac-step-dot { background-color: #10b981; border-color: #10b981; }
    .vac-step.step-waiting .vac-step-dot { background-color: #fcd34d; border-color: #f59e0b; }
    .vac-step.step-rejected .vac-step-dot { background-color: #ef4444; border-color: #ef4444; }
    .vac-step.step-skipped .vac-step-dot { background-color: #e2e8f0; border-color: #cbd5e1; }
    .vac-step.step-idle .vac-step-dot { background-color: var(--bg-card); border-color: #cbd5e1; }
    .vac-step-line { flex: 1 1 28px; min-width: 22px; height: 0; margin: 8.5px -27px 0 -27px; position: relative; z-index: 1; }
    .vac-step-line.line-green { border-top: 2px solid #6ee7b7; }
    .vac-step-line.line-gray { border-top: 2px solid #cbd5e1; }
    .vac-step-line.line-dashed { border-top: 2px dashed #cbd5e1; }
    .vac-step-title { font-size: 0.7rem; font-weight: 700; color: var(--text-main); line-height: 1.2; }
    .vac-step.step-idle .vac-step-title, .vac-step.step-skipped .vac-step-title { color: var(--text-muted); font-weight: 600; }
    .vac-step-sub { font-size: 0.63rem; color: var(--text-muted); max-width: 74px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 1px; }

    /* Botones modernos Acción y Check Nóminas */
    .vac-actions-wrap { display: inline-flex; align-items: center; gap: 0.35rem; }
    .vac-act-btn {
        display: inline-flex; align-items: center; gap: 0.32rem; padding: 0.36rem 0.75rem;
        border-radius: 9999px; font-size: 0.75rem; font-weight: 600; cursor: pointer; border: 1px solid transparent;
    }
    .vac-act-btn svg { width: 13px; height: 13px; }
    .vac-act-vobo { background-color: #2563eb; color: #ffffff; }
    .vac-act-vobo:hover { background-color: #1d4ed8; }
    .vac-act-approve { background-color: #10b981; color: #ffffff; }
    .vac-act-approve:hover { background-color: #059669; }
    .vac-act-icon {
        width: 28px; height: 28px; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; border: 1px solid transparent;
    }
    .vac-act-icon svg { width: 13px; height: 13px; }
    .vac-act-reject { background-color: rgba(239, 68, 68, 0.08); color: #dc2626; border-color: rgba(239, 68, 68, 0.2); }
    .vac-act-reject:hover { background-color: #ef4444; color: #ffffff; }
    .vac-wait-chip {
        font-size: 0.72rem; font-weight: 600; color: var(--text-muted); background-color: var(--bg-page);
        border: 1px solid var(--border-color); padding: 0.22rem 0.6rem; border-radius: 9999px;
    }
    .vac-nomina-check {
        display: inline-flex; align-items: center; gap: 0.42rem; padding: 0.3rem 0.72rem; border-radius: 9999px;
        font-size: 0.74rem; font-weight: 600; cursor: pointer; user-select: none;
        background-color: rgba(245, 158, 11, 0.1); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.32);
    }
    .vac-nomina-check input { display: none; }
    .vac-nomina-box {
        width: 15px; height: 15px; border-radius: 4px; border: 1.8px solid #d97706; background-color: var(--bg-card);
        display: inline-flex; align-items: center; justify-content: center; color: transparent;
    }
    .vac-nomina-box svg { width: 10px; height: 10px; }
    .vac-nomina-check.is-checked { background-color: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.35); }
    .vac-nomina-check.is-checked .vac-nomina-box { background-color: #10b981; border-color: #10b981; color: #ffffff; }
    .vac-nomina-static {
        display: inline-flex; align-items: center; padding: 0.26rem 0.65rem; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 600; background-color: rgba(245, 158, 11, 0.1); color: #b45309; border: 1px solid rgba(245, 158, 11, 0.28);
    }
    .vac-nomina-static.is-checked { background-color: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.3); }

    .inc-notice-box {
        background-color: rgba(124, 58, 237, 0.08); border: 1px solid rgba(124, 58, 237, 0.25); color: #5b21b6;
        padding: 0.65rem 0.85rem; border-radius: 8px; font-size: 0.8rem; line-height: 1.35;
    }
    .inc-emp-summary {
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem;
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 10px;
        padding: 0.7rem 0.85rem; text-align: center;
    }
    .inc-mini-label { display: block; font-size: 0.68rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.15rem; }

    /* Modales */
    .modal-overlay {
        position: fixed; inset: 0; background-color: rgba(0, 0, 0, 0.5); /* sin backdrop-filter (12-16): desenfocar páginas grandes hacía muy lentos los modales */
        z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 1.25rem;
    }
    .modal-content {
        width: 100%; max-width: 480px; background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-lg); overflow: hidden;
    }
    .modal-header { padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; }
    .modal-header h4 { font-size: 1.05rem; font-weight: 700; }
    .btn-close-modal { background: none; border: none; font-size: 1.5rem; color: var(--text-muted); cursor: pointer; line-height: 1; }
    .modal-body { padding: 1.15rem 1.25rem; display: flex; flex-direction: column; gap: 0.9rem; }
    .modal-desc { font-size: 0.85rem; color: var(--text-muted); }
    .form-group-modal { display: flex; flex-direction: column; gap: 0.35rem; }
    .form-group-modal label { font-size: 0.78rem; font-weight: 600; color: var(--text-muted); }
    .form-control-modal {
        width: 100%; background-color: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 8px; padding: 0.55rem 0.75rem; font-family: inherit; font-size: 0.875rem; color: var(--text-main); outline: none;
    }
    .form-control-modal:focus { border-color: var(--primary); }
    .error-msg-modal { font-size: 0.76rem; color: var(--baja); font-weight: 500; }
    .modal-footer { padding: 0.95rem 1.25rem; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 0.65rem; }
    .btn-secondary {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main);
        padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.825rem; font-weight: 600; cursor: pointer;
    }
    .btn-danger {
        background-color: var(--baja); color: #ffffff; border: none; padding: 0.5rem 1rem;
        border-radius: 8px; font-size: 0.825rem; font-weight: 600; cursor: pointer;
    }
    .hidden { display: none !important; }

    /* ===== FASES DEL CASO (12-17): Inicio / Extensión / Alta ===== */
    /* Stepper de fases del caso (partial _fases-caso): cuadros = fases; círculos (arriba) = aprobación */
    .inc-fases-box { width: 100%; margin-top: 0.5rem; padding-top: 0.45rem; border-top: 1px dashed var(--border-color); }
    .inc-fases-tit {
        font-size: 0.6rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
        color: var(--text-muted); text-align: center; margin-bottom: 0.25rem;
    }
    .inc-fases { display: flex; align-items: flex-start; justify-content: center; }
    .inc-fs { display: flex; flex-direction: column; align-items: center; width: 70px; text-align: center; }
    .inc-fs-dot {
        width: 14px; height: 14px; border-radius: 4px; display: flex; align-items: center; justify-content: center;
        font-size: 9px; line-height: 1; color: #ffffff; background: var(--border-color);
    }
    .inc-fs-t { font-size: 0.64rem; font-weight: 700; margin-top: 0.2rem; }
    .inc-fs-s { font-size: 0.6rem; color: var(--text-muted); white-space: nowrap; }
    .inc-fs.fs-hecho .inc-fs-dot { background: #7c3aed; }            /* Inicio aprobado: morado */
    .inc-fs.fs-hecho.fs-ext .inc-fs-dot { background: #2563eb; }     /* Extensión aprobada: azul */
    .inc-fs.fs-hecho.fs-alta .inc-fs-dot { background: var(--activo); } /* Alta: verde */
    .inc-fs.fs-espera .inc-fs-dot { background: #d97706; }           /* Pendiente: ámbar */
    .inc-fs.fs-rechazo .inc-fs-dot { background: var(--baja); }      /* Inicio rechazado: rojo */
    .inc-fs.fs-nada .inc-fs-dot { background: transparent; border: 1.5px dashed var(--text-muted); } /* Todavía no pasa */
    .inc-fs.fs-salto .inc-fs-dot { opacity: 0.6; }                    /* No tuvo / no aplica: gris */
    .inc-fs.fs-nada .inc-fs-t, .inc-fs.fs-salto .inc-fs-t { color: var(--text-muted); }
    .inc-fs.fs-esta .inc-fs-dot { box-shadow: 0 0 0 2px var(--bg-card), 0 0 0 4px #a78bfa; } /* Fase de ESTA fila */
    .inc-fs.fs-esta .inc-fs-t { color: #7c3aed; }
    .inc-fl { width: 26px; height: 2px; margin-top: 6px; flex-shrink: 0; }
    .inc-fl.fl-llena { background: var(--text-muted); opacity: 0.55; }
    .inc-fl.fl-punteada { background: repeating-linear-gradient(90deg, var(--text-muted) 0 4px, transparent 4px 8px); opacity: 0.55; }

    .inc-caso-btn {
        display: inline-flex; align-items: center; gap: 0.25rem; margin-top: 0.35rem;
        background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main);
        padding: 0.25rem 0.6rem; border-radius: 8px; font-size: 0.74rem; font-weight: 600; cursor: pointer;
    }
    .inc-caso-btn:hover { border-color: var(--primary); color: var(--primary); }

    .caso-timeline { display: flex; flex-direction: column; gap: 0.65rem; }
    .caso-fase-card {
        border: 1px solid var(--border-color); border-left: 4px solid #7c3aed; border-radius: 10px;
        padding: 0.7rem 0.85rem; background: var(--bg-page);
    }
    .caso-fase-card.is-extension { border-left-color: #2563eb; }
    .caso-fase-card.is-fin { border-left-color: var(--activo); }
    .caso-fase-card.is-rechazado { opacity: 0.65; border-left-color: var(--baja); }
    .caso-fase-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.4rem; }
    .caso-fase-title { font-weight: 700; font-size: 0.88rem; }
    .caso-fase-periodo { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem; }
    .caso-docs { display: flex; flex-direction: column; gap: 0.3rem; margin-top: 0.5rem; }
    .caso-doc { font-size: 0.76rem; display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: baseline; }
    .caso-doc a { color: var(--primary); font-weight: 600; text-decoration: none; }
    .caso-doc-meta { color: var(--text-muted); font-size: 0.7rem; }
    .caso-sin-docs { font-size: 0.74rem; color: var(--text-muted); font-style: italic; margin-top: 0.4rem; }
    .caso-subir-btn {
        margin-top: 0.45rem; background: none; border: 1px dashed var(--border-color); color: var(--primary);
        padding: 0.22rem 0.6rem; border-radius: 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;
    }
    .caso-subir-btn:hover { border-color: var(--primary); }
    .caso-bloqueo {
        font-size: 0.78rem; color: #b45309; background: rgba(245, 158, 11, 0.1);
        border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 8px; padding: 0.5rem 0.7rem;
    }
    .btn-finalizar-inc {
        background-color: var(--activo); color: #ffffff; border: none; padding: 0.48rem 0.95rem;
        border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer;
    }
    /* Formularios dentro de SweetAlert (extender / finalizar / subir documento) */
    .swal-inc-form { display: flex; flex-direction: column; gap: 0.45rem; text-align: left; font-size: 0.85rem; }
    .swal-inc-form label { font-size: 0.78rem; font-weight: 600; color: #64748b; margin-top: 0.3rem; }
    .swal-inc-hint { font-size: 0.76rem; color: #64748b; }
    .swal-inc-warn { font-size: 0.78rem; color: #b45309; }

    /* ===== RESPONSIVE MÓVIL (TARJETAS) ===== */
    @media (max-width: 768px) {
        .inc-header-card { padding: 1rem; flex-direction: column; align-items: stretch; }
        .inc-header-left { gap: 0.75rem; }
        .inc-icon-box { width: 42px; height: 42px; }
        .inc-header-left h1 { font-size: 1.1rem; }
        .inc-header-card .btn-primary-action { width: 100%; justify-content: center; }

        .inc-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; }
        .inc-kpi-card { padding: 0.8rem 0.9rem; }
        .kpi-value { font-size: 1.35rem; }

        .inc-tabs { overflow-x: auto; -webkit-overflow-scrolling: touch; gap: 0.25rem; }
        .inc-tab-btn { padding: 0.65rem 0.85rem; font-size: 0.82rem; white-space: nowrap; }

        .table-header-toolbar { padding: 0.85rem; }
        .search-input-box { max-width: 100%; width: 100%; }
        .inc-mini-select { flex: 1 1 46%; min-width: 135px; }
        .inc-pagination-bar { padding: 0.6rem 0.85rem; font-size: 0.75rem; }

        /* Convertir tablas a tarjetas limpias */
        #incEmpleadosTable, #incEmpleadosTable tbody,
        #incapacidadesTable, #incapacidadesTable tbody { display: block; width: 100%; }
        #incEmpleadosTable thead, #incapacidadesTable thead { display: none; }
        #incEmpleadosTable tbody, #incapacidadesTable tbody { padding: 0.65rem; display: flex; flex-direction: column; gap: 0.65rem; }
        #incEmpleadosTable tr.inc-emp-row,
        #incapacidadesTable tr.inc-row {
            display: flex; flex-direction: column; gap: 0.4rem;
            background: var(--bg-page); border: 1px solid var(--border-color);
            border-radius: 12px; padding: 0.8rem 0.9rem;
        }
        #incEmpleadosTable tr.inc-emp-row td,
        #incapacidadesTable tr.inc-row td {
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.35rem;
            padding: 0.2rem 0; border-bottom: none; white-space: normal !important; text-align: left !important;
        }
        #incEmpleadosTable tr.inc-emp-row td:first-child { display: none; }
        #incEmpleadosTable tr.inc-emp-row td:nth-child(4) { display: none; }
        #incEmpleadosTable tr.inc-emp-row td:nth-child(6)::before { content: "Acumulado:"; font-size: 0.73rem; color: var(--text-muted); font-weight: 600; }
        #incEmpleadosTable tr.inc-emp-row td:last-child { padding-top: 0.45rem; border-top: 1px solid var(--border-color); justify-content: flex-end; }

        #incapacidadesTable tr.inc-row td.vac-stepper-cell {
            min-width: 0; width: 100%; justify-content: center;
            padding: 0.5rem 0; border-top: 1px dashed var(--border-color); border-bottom: 1px dashed var(--border-color);
        }
        #incapacidadesTable tr.inc-row td:last-child { padding-top: 0.35rem; justify-content: flex-end; }
        .vac-step { width: 66px; }
        .vac-step-sub { max-width: 66px; }

        /* Fases (12-17): en celular el botón Caso ocupa todo el ancho y el pie del modal se apila */
        .inc-caso-btn { width: 100%; justify-content: center; }
        .inc-fs { width: 66px; }
        .inc-fl { width: 18px; }
        #incCasoModal .modal-footer > div { width: 100%; }
        #incCasoModal .modal-footer button { flex: 1 1 auto; }
    }
</style>
@endpush

@push('scripts')
<script>
    const EMPLEADOS_INC = @json($empleadosActivos);
    const EMPLEADOS_INC_MAP = {};
    EMPLEADOS_INC.forEach(e => { EMPLEADOS_INC_MAP[String(e.n_empleado)] = e; });

    let currentIncStatus = @json($kpis['pendientes'] > 0 ? 'PENDIENTE' : 'ALL');
    let empCurrentPage = 1;
    let incSolSortState = { key: null, dir: 'asc' };
    let incEmpSortState = { col: null, dir: 'asc' };
    let currentIncHistEmpId = null;

    function escapeHtmlInc(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function switchIncTab(tabId) {
        document.querySelectorAll('.inc-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.inc-tab-btn').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tabId));
        document.getElementById(tabId)?.classList.add('active');
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);
    }

    function irASolicitudesIncEmpleado(nEmpleado) {
        switchIncTab('inc-solicitudes-tab');
        setIncStatusFilter('PENDIENTE');
        const inp = document.getElementById('incSearch');
        if (inp) { inp.value = `#${nEmpleado}`; applyIncFilter(); }
    }

    function resetIncEmpFilters() {
        ['incEmpSearch', 'incEmpSucursalFilter', 'incEmpDeptoFilter', 'incEmpSubdeptoFilter', 'incEmpPuestoFilter', 'incEmpTipoPagoFilter'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        empCurrentPage = 1;
        applyIncEmpTableView();
    }

    function applyIncEmpTableView() {
        const search = (document.getElementById('incEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('incEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('incEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('incEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('incEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('incEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#incEmpleadosTable tbody tr.inc-emp-row'));
        const infoEl = document.getElementById('incEmpPageInfo');
        const prevBtn = document.getElementById('incEmpPrevBtn');
        const nextBtn = document.getElementById('incEmpNextBtn');

        if (rows.length === 0) {
            if (infoEl) infoEl.textContent = 'Sin empleados para mostrar.';
            if (prevBtn) prevBtn.disabled = true;
            if (nextBtn) nextBtn.disabled = true;
            return;
        }

        const matches = rows.filter(row => {
            if (sucursal && row.getAttribute('data-sucursal') !== sucursal) return false;
            if (depto && row.getAttribute('data-departamento') !== depto) return false;
            if (subdepto && row.getAttribute('data-subdepartamento') !== subdepto) return false;
            if (puesto && row.getAttribute('data-puesto') !== puesto) return false;
            if (tipoPago && row.getAttribute('data-tipo-pago') !== tipoPago) return false;
            if (search && !(row.textContent || '').toLowerCase().includes(search)) return false;
            return true;
        });

        const pageSizeVal = document.getElementById('incEmpPageSize')?.value || '30';
        const pageSize = pageSizeVal === 'all' ? Math.max(1, matches.length) : parseInt(pageSizeVal, 10);
        const totalPages = Math.max(1, Math.ceil(matches.length / pageSize));
        empCurrentPage = Math.min(Math.max(1, empCurrentPage), totalPages);

        const start = pageSizeVal === 'all' ? 0 : (empCurrentPage - 1) * pageSize;
        const end = pageSizeVal === 'all' ? matches.length : start + pageSize;
        const visibleSet = new Set(matches.slice(start, end));

        rows.forEach(r => { r.style.display = visibleSet.has(r) ? '' : 'none'; });

        if (infoEl) {
            infoEl.textContent = matches.length === 0
                ? 'Sin coincidencias para la búsqueda.'
                : `Mostrando ${start + 1}–${Math.min(end, matches.length)} de ${matches.length} empleado(s) (página ${empCurrentPage} de ${totalPages})`;
        }
        if (prevBtn) prevBtn.disabled = empCurrentPage <= 1;
        if (nextBtn) nextBtn.disabled = empCurrentPage >= totalPages;
    }

    function setIncStatusFilter(status) {
        currentIncStatus = status;
        document.querySelectorAll('.inc-filter-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-status') === status);
        });
        applyIncFilter();
    }

    // Fases (12-17): filtro de fase, se combina con el de estatus y el buscador
    let currentIncFase = 'ALL';
    function setIncFaseFilter(fase) {
        currentIncFase = fase;
        document.querySelectorAll('.inc-fase-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-fase-filtro') === fase);
        });
        applyIncFilter();
    }

    function applyIncFilter() {
        const search = (document.getElementById('incSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#incapacidadesTable tbody tr.inc-row');
        let visible = 0;

        rows.forEach(row => {
            const st = row.getAttribute('data-status') || '';
            const nom = row.getAttribute('data-nomina') || '0';
            let statusOk = false;
            if (currentIncStatus === 'ALL') statusOk = true;
            else if (currentIncStatus === 'PEND_NOMINA') statusOk = (st === 'APROBADO' && nom === '0');
            else statusOk = (st === currentIncStatus);

            // Inicio / Extensión miran la fase de la fila; Con alta / Sin registrar miran el estado del caso
            const fase = row.getAttribute('data-fase') || 'INICIO';
            const alta = row.getAttribute('data-alta') || '';
            let faseOk = true;
            if (currentIncFase === 'INICIO' || currentIncFase === 'EXTENSION') faseOk = (fase === currentIncFase);
            else if (currentIncFase !== 'ALL') faseOk = (alta === currentIncFase);

            const textOk = search === '' || (row.textContent || '').toLowerCase().includes(search);
            const show = statusOk && faseOk && textOk;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        const emptyFiltered = document.getElementById('inc-empty-filtered');
        if (emptyFiltered && rows.length > 0) {
            emptyFiltered.classList.toggle('hidden', visible > 0);
        }
    }

    // --- NUEVA INCAPACIDAD ---
    function openNewIncapModal(preselectEmp = null) {
        document.getElementById('ni-emp-filter').value = '';
        filterIncEmpDropdown();
        document.getElementById('ni-emp-select').value = preselectEmp ? String(preselectEmp) : '';
        document.getElementById('ni-fecha-inicio').value = @json($hoyMx);
        document.getElementById('ni-fecha-fin').value = @json($hoyMx);
        document.getElementById('ni-total-dias').value = 1;
        const fileInp = document.getElementById('ni-archivo');
        if (fileInp) fileInp.value = '';
        document.getElementById('newIncapModal').classList.remove('hidden');
    }

    function closeNewIncapModal() {
        document.getElementById('newIncapModal')?.classList.add('hidden');
    }

    function filterIncEmpDropdown() {
        const q = (document.getElementById('ni-emp-filter')?.value || '').toLowerCase().trim();
        const select = document.getElementById('ni-emp-select');
        if (!select) return;
        const cur = select.value;
        select.innerHTML = '<option value="">-- Selecciona un empleado --</option>';
        EMPLEADOS_INC.forEach(emp => {
            const label = `#${emp.n_empleado} — ${emp.nombre} (${emp.sucursal})`;
            if (q === '' || label.toLowerCase().includes(q)) {
                const opt = document.createElement('option');
                opt.value = emp.n_empleado;
                opt.dataset.tipoPago = emp.tipo_pago || ''; // conservar tipo de pago para el aviso Quincenal/Semanal (el buscador recrea las opciones)
                opt.textContent = label;
                select.appendChild(opt);
            }
        });
        if (cur && Array.from(select.options).some(o => o.value === cur)) select.value = cur;
    }

    function recalcIncDays() {
        const fi = document.getElementById('ni-fecha-inicio').value;
        const ff = document.getElementById('ni-fecha-fin').value;
        if (fi && ff && ff >= fi) {
            const d1 = new Date(fi + 'T12:00:00');
            const d2 = new Date(ff + 'T12:00:00');
            const diff = Math.round((d2 - d1) / 86400000) + 1;
            document.getElementById('ni-total-dias').value = Math.max(1, diff);
        }
    }

    async function submitNewIncap(btnEl) {
        const nEmp = document.getElementById('ni-emp-select').value;
        const desc = document.getElementById('ni-tipo').value;
        const fi = document.getElementById('ni-fecha-inicio').value;
        const ff = document.getElementById('ni-fecha-fin').value;
        const dias = parseInt(document.getElementById('ni-total-dias').value || '0', 10);
        const fileInp = document.getElementById('ni-archivo');

        if (!nEmp) {
            Swal.fire({ icon: 'warning', title: 'Falta empleado', text: 'Selecciona un empleado.', confirmButtonText: 'Entendido' });
            return;
        }
        // Candado por tipo de pago (12-15): avisa y detiene si la persona es de otro grupo
        if (detenerPorTipoPago(document.getElementById('ni-emp-select').selectedOptions[0]?.dataset.tipoPago)) {
            return;
        }
        if (!fi || !ff || ff < fi) {
            Swal.fire({ icon: 'warning', title: 'Fechas inválidas', text: 'La fecha final debe ser igual o posterior a la inicial.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!dias || dias < 1) {
            Swal.fire({ icon: 'warning', title: 'Días inválidos', text: 'Debe ser al menos 1 día.', confirmButtonText: 'Entendido' });
            return;
        }

        const fd = new FormData();
        fd.append('n_empleado', nEmp);
        fd.append('descripcion', desc);
        fd.append('fecha_inicio', fi);
        fd.append('fecha_fin', ff);
        fd.append('total_dias', dias);
        if (fileInp && fileInp.files && fileInp.files[0]) {
            fd.append('archivo', fileInp.files[0]);
            // Fases (12-17): tipo del documento inicial (ST-7 / certificado inicial / otro)
            const tipoDoc = document.getElementById('ni-tipo-doc')?.value;
            if (tipoDoc) fd.append('tipo_documento', tipoDoc);
        }

        btnEl.disabled = true;
        const orig = btnEl.textContent;
        btnEl.textContent = 'Enviando...';

        try {
            const resp = await fetch(`{{ route('incapacidades.store') }}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                const msg = payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo enviar la solicitud.';
                throw new Error(msg);
            }

            closeNewIncapModal();
            await Swal.fire({
                icon: 'success', title: 'Solicitud enviada',
                text: payload.message || 'Queda pendiente de visto bueno.',
                confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'warning', title: 'No se pudo registrar', text: err.message || 'Error de conexión.', confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
            btnEl.textContent = orig;
        }
    }

    // --- VOBO JEFE / APROBAR RH / RECHAZAR / CHECK NÓMINA ---
    async function voboJefeInc(id, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Dar visto bueno de Jefe Directo?',
            text: 'La solicitud pasará a Recursos Humanos para su aprobación final.',
            showCancelButton: true, confirmButtonText: 'Sí, dar VoBo', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/vobo-jefe`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo registrar el VoBo.');
            await Swal.fire({ icon: 'success', title: 'VoBo registrado', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function approveInc(id, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Aprobar incapacidad?',
            text: 'Al aprobarse se reflejará automáticamente en la Matriz de Asistencia, Prenómina y Diario.',
            showCancelButton: true, confirmButtonText: 'Sí, aprobar', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#10b981', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/aprobar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo aprobar.');
            await Swal.fire({ icon: 'success', title: 'Incapacidad aprobada', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#10b981' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    function openRejectIncModal(id) {
        document.getElementById('reject-inc-id').value = id;
        document.getElementById('reject-inc-reason').value = '';
        document.getElementById('reject-inc-error').classList.add('hidden');
        document.getElementById('rejectIncModal').classList.remove('hidden');
    }

    function closeRejectIncModal() {
        document.getElementById('rejectIncModal')?.classList.add('hidden');
    }

    async function submitRejectInc(btnEl) {
        const id = document.getElementById('reject-inc-id').value;
        const motivo = document.getElementById('reject-inc-reason').value.trim();
        const errEl = document.getElementById('reject-inc-error');
        if (motivo.length < 4) { errEl.classList.remove('hidden'); return; }
        errEl.classList.add('hidden');

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/incapacidades/${id}/rechazar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ motivo_rechazo: motivo })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo rechazar.');
            closeRejectIncModal();
            await Swal.fire({ icon: 'info', title: 'Solicitud rechazada', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function toggleIncNomina(id, checkboxEl) {
        const subido = Boolean(checkboxEl.checked);
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: subido ? '¿Confirmar subida a Nóminas?' : '¿Regresar a Pendiente de Nóminas?',
            text: subido
                ? 'Confirma que esta incapacidad ya fue capturada en el sistema de nóminas.'
                : 'Se marcará nuevamente como pendiente de subir al sistema de nóminas.',
            showCancelButton: true,
            confirmButtonText: subido ? 'Sí, ya está en Nóminas' : 'Sí, marcar pendiente',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: subido ? '#10b981' : '#d97706',
            cancelButtonColor: '#64748b'
        });

        if (!confirmRes.isConfirmed) {
            checkboxEl.checked = !subido;
            return;
        }

        const wrap = document.getElementById(`inc-nomina-wrap-${id}`);
        const row = document.getElementById(`inc-row-${id}`);
        checkboxEl.disabled = true;

        try {
            const resp = await fetch(`/incapacidades/${id}/nomina`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ subido })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo actualizar.');

            if (wrap) {
                wrap.classList.toggle('is-checked', subido);
                const lbl = wrap.querySelector('.vac-nomina-label');
                if (lbl) lbl.textContent = subido ? 'En Nómina' : 'Pend. Nómina';
                wrap.title = subido
                    ? `Subida a nóminas por ${payload.nomina_nombre || 'Usuario'}${payload.nomina_fecha ? ' · ' + payload.nomina_fecha : ''}`
                    : 'Pendiente de subir al sistema de nóminas';
            }
            if (row) row.setAttribute('data-nomina', subido ? '1' : '0');

            Swal.fire({ toast: true, position: 'top-end', icon: subido ? 'success' : 'info', title: payload.message, showConfirmButton: false, timer: 2000 });
            if (currentIncStatus === 'PEND_NOMINA') applyIncFilter();
        } catch (err) {
            checkboxEl.checked = !subido;
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            checkboxEl.disabled = false;
        }
    }

    // --- HISTORIAL DEL EMPLEADO ---
    async function openIncEmpHistorialModal(nEmp) {
        currentIncHistEmpId = nEmp;
        const modal = document.getElementById('incEmpHistorialModal');
        const loader = document.getElementById('ieh-loader');
        const wrap = document.getElementById('ieh-table-wrap');
        const tbody = document.getElementById('ieh-tbody');

        const c = EMPLEADOS_INC_MAP[String(nEmp)];
        document.getElementById('ieh-nombre').textContent = c ? `#${c.n_empleado} — ${c.nombre}` : `Empleado #${nEmp}`;
        document.getElementById('ieh-meta').textContent = c ? `${c.puesto} · ${c.departamento} · ${c.sucursal}` : 'Cargando...';
        tbody.innerHTML = '';
        wrap.classList.add('hidden');
        loader.textContent = 'Cargando historial de incapacidades...';
        loader.classList.remove('hidden');
        modal.classList.remove('hidden');

        try {
            const resp = await fetch(`/incapacidades/empleado/${nEmp}/historial`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo cargar el historial.');

            const emp = data.empleado;
            document.getElementById('ieh-nombre').textContent = `#${emp.n_empleado} — ${emp.nombre}`;
            document.getElementById('ieh-meta').textContent = `${emp.puesto} · ${emp.departamento} · ${emp.sucursal}`;
            document.getElementById('ieh-eventos').textContent = emp.total_eventos;
            document.getElementById('ieh-dias').textContent = emp.total_dias_aprobados;
            document.getElementById('ieh-jefe').textContent = emp.jefe_directo;

            const list = Array.isArray(data.historial) ? data.historial : [];
            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="no-records-row">Este empleado no tiene incapacidades registradas.</td></tr>`;
            } else {
                tbody.innerHTML = list.map(item => {
                    const docHtml = item.doc_url
                        ? `<a href="${escapeHtmlInc(item.doc_url)}" target="_blank" rel="noopener" style="color:var(--primary);font-weight:600;text-decoration:none;">📎 Ver</a>`
                        : `<span style="color:var(--text-muted);">—</span>`;

                    let estHtml = '';
                    if (item.estatus === 'APROBADO') {
                        estHtml = `<span class="status-badge badge-ontime">✓ Aprobado</span>`;
                        if (item.revisado_nombre) estHtml += `<div style="font-size:0.71rem;color:var(--text-muted);margin-top:2px;">RH: ${escapeHtmlInc(item.revisado_nombre)}</div>`;
                    } else if (item.estatus === 'RECHAZADO') {
                        estHtml = `<span class="status-badge badge-falta">✕ Rechazado</span>`;
                        if (item.motivo_rechazo) estHtml += `<div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlInc(item.motivo_rechazo)}"</div>`;
                    } else {
                        estHtml = item.vobo_jefe_fecha
                            ? `<span class="status-badge badge-step2">✓ Jefe OK · ⏳ RH</span>`
                            : `<span class="status-badge badge-pending-req">⏳ Pendiente</span>`;
                    }

                    return `
                        <tr>
                            <td style="white-space:nowrap;"><span class="badge-inc-code">${escapeHtmlInc(item.tipo_code)}</span> ${escapeHtmlInc(item.tipo_label)}</td>
                            <td style="white-space:nowrap;font-weight:600;">${escapeHtmlInc(item.fecha_inicio)} → ${escapeHtmlInc(item.fecha_fin)}</td>
                            <td><span class="badge-dias">${item.total_dias} día(s)</span></td>
                            <td>${docHtml}</td>
                            <td>${estHtml}</td>
                        </tr>
                    `;
                }).join('');
            }
            loader.classList.add('hidden');
            wrap.classList.remove('hidden');
        } catch (err) {
            loader.textContent = '⚠️ ' + (err.message || 'Error al cargar.');
        }
    }

    function closeIncEmpHistorialModal() {
        document.getElementById('incEmpHistorialModal')?.classList.add('hidden');
    }

    function registrarIncDesdeHistorial() {
        const id = currentIncHistEmpId;
        closeIncEmpHistorialModal();
        if (id) openNewIncapModal(id);
    }

    // =====================================================================
    // FASES DEL CASO (12-17): INICIO → EXTENSIÓN (0..n) → ALTA
    // Basado en IMSS: ST-7 (inicio riesgo de trabajo), certificado subsecuente (extensión), ST-2 (alta).
    // RH (todos) y jefe directo (su gente) extienden, finalizan y suben documentos.
    // =====================================================================
    @php
        // Documentos permitidos al INICIO por tipo de incapacidad (para el select de la solicitud nueva).
        // Se arma aquí porque @json() de Blade separa por comas y no acepta expresiones largas.
        $docsInicioPorTipo = [];
        foreach (array_keys($tiposIncapacidad) as $claveTipo) {
            $docsInicioPorTipo[$claveTipo] = \App\Models\Incapacidad::documentosPermitidos($claveTipo, \App\Models\Incapacidad::FASE_INICIO);
        }
    @endphp
    const PUEDE_GESTIONAR_FASES_INC = @json(auth()->user()->can('actions.incapacidades_solicitar'));
    const PUEDE_FINALIZAR_INC = @json(auth()->user()->can('actions.incapacidades_aprobar')); // solo RH / Admin
    const DOCS_INICIO_INC = @json($docsInicioPorTipo);
    const ACCEPT_DOCS_INC = '.pdf,.jpg,.jpeg,.png,.doc,.docx';
    let casoIncActual = null; // última respuesta de /incapacidades/{id}/caso

    // Fechas: se trabaja con texto ISO (aaaa-mm-dd) para no tener problemas de zona horaria
    const fmtFechaInc = iso => iso ? iso.split('-').reverse().join('/') : '';
    function isoLocalInc(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    function sumarDiasInc(iso, n) {
        const d = new Date(iso + 'T00:00:00');
        d.setDate(d.getDate() + n);
        return isoLocalInc(d);
    }
    // Días naturales contando ambos extremos (igual que el servidor)
    function diasEntreInc(desde, hasta) {
        return Math.round((new Date(hasta + 'T00:00:00') - new Date(desde + 'T00:00:00')) / 86400000) + 1;
    }

    function opcionesDocInc(permitidos) {
        return Object.entries(permitidos || {})
            .map(([clave, label]) => `<option value="${escapeHtmlInc(clave)}">${escapeHtmlInc(label)}</option>`)
            .join('');
    }

    // Solicitud nueva: el select de documento cambia según el tipo (riesgo de trabajo = ST-7)
    function actualizarTipoDocInicialInc() {
        const tipo = document.getElementById('ni-tipo')?.value;
        const sel = document.getElementById('ni-tipo-doc');
        if (!sel) return;
        sel.innerHTML = opcionesDocInc(DOCS_INICIO_INC[tipo]);
    }
    actualizarTipoDocInicialInc(); // el modal ya está en el HTML arriba de este script

    // Candado de tipo de pago en el navegador (el servidor también lo revisa)
    function casoBloqueadoPorTipoPagoInc() {
        const emp = EMPLEADOS_INC_MAP[String(casoIncActual?.caso?.n_empleado)];
        return emp ? detenerPorTipoPago(emp.tipo_pago) : false;
    }

    async function openIncCasoModal(id) {
        const modal = document.getElementById('incCasoModal');
        const loader = document.getElementById('caso-loader');
        document.getElementById('caso-timeline').classList.add('hidden');
        document.getElementById('caso-bloqueo').classList.add('hidden');
        document.getElementById('caso-btn-extender')?.classList.add('hidden');
        document.getElementById('caso-btn-finalizar')?.classList.add('hidden'); // ?. = no existe si no es RH
        loader.textContent = 'Cargando caso...';
        loader.classList.remove('hidden');
        modal.classList.remove('hidden');

        try {
            const resp = await fetch(`/incapacidades/${id}/caso`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo cargar el caso.');
            casoIncActual = data;
            renderIncCaso(data);
            loader.classList.add('hidden');
        } catch (err) {
            loader.textContent = '⚠️ ' + (err.message || 'Error al cargar.');
        }
    }

    function closeIncCasoModal() {
        document.getElementById('incCasoModal')?.classList.add('hidden');
    }

    function estatusBadgeInc(est) {
        if (est === 'APROBADO') return `<span class="status-badge badge-ontime">✓ Aprobado</span>`;
        if (est === 'RECHAZADO') return `<span class="status-badge badge-falta">✕ Rechazado</span>`;
        return `<span class="status-badge badge-pending-req">⏳ Pendiente</span>`;
    }

    function docsHtmlInc(docs) {
        if (!docs || docs.length === 0) return `<div class="caso-sin-docs">Sin documentos.</div>`;
        return `<div class="caso-docs">` + docs.map(d => `
            <div class="caso-doc">
                ${d.url ? `<a href="${escapeHtmlInc(d.url)}" target="_blank" rel="noopener">📎 ${escapeHtmlInc(d.tipo_label)}</a>` : `📎 ${escapeHtmlInc(d.tipo_label)}`}
                <span class="caso-doc-meta">${escapeHtmlInc(d.nombre)}${d.fecha ? ' · ' + escapeHtmlInc(d.subido_por) + ' · ' + escapeHtmlInc(d.fecha) : ''}</span>
            </div>`).join('') + `</div>`;
    }

    function renderIncCaso(data) {
        const c = data.caso;
        const fases = data.fases || [];

        document.getElementById('caso-titulo').textContent = `#${c.n_empleado} — ${c.nombre}`;
        document.getElementById('caso-meta').textContent = `Caso #${c.id} · ${c.tipo_label}${c.riesgo_trabajo ? ' · Riesgo de trabajo' : ''}`;
        document.getElementById('caso-nota-imss').innerHTML = c.riesgo_trabajo
            ? 'Riesgo de trabajo (IMSS): <strong>inicio con ST-7</strong> → extensiones con <strong>certificado subsecuente</strong> → <strong>alta con ST-2</strong>.'
            : 'IMSS: <strong>inicio con certificado inicial</strong> → extensiones con <strong>certificado subsecuente</strong> → <strong>alta</strong> con su certificado o constancia.';
        document.getElementById('caso-dias').textContent = c.total_dias;
        document.getElementById('caso-nfases').textContent = fases.length;
        document.getElementById('caso-estado').textContent = c.finalizado ? `Alta ${c.fecha_alta}` : 'En curso';

        let nExt = 0;
        let html = fases.map(f => {
            const esExt = f.fase === 'EXTENSION';
            const titulo = esExt ? `Extensión ${++nExt}` : 'Inicio';
            const clases = ['caso-fase-card', esExt ? 'is-extension' : '', f.estatus === 'RECHAZADO' ? 'is-rechazado' : ''].join(' ');
            const puedeSubir = PUEDE_GESTIONAR_FASES_INC && f.estatus !== 'RECHAZADO';
            return `
                <div class="${clases}">
                    <div class="caso-fase-head">
                        <span class="caso-fase-title">${titulo} <span class="caso-doc-meta">#${f.id}</span></span>
                        ${estatusBadgeInc(f.estatus)}
                    </div>
                    <div class="caso-fase-periodo">${escapeHtmlInc(f.fecha_inicio)} → ${escapeHtmlInc(f.fecha_fin)} · ${f.total_dias} día(s)</div>
                    ${f.motivo_rechazo ? `<div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlInc(f.motivo_rechazo)}"</div>` : ''}
                    ${docsHtmlInc(f.documentos)}
                    ${puedeSubir ? `<button type="button" class="caso-subir-btn" onclick="subirDocIncCaso(${f.id}, '${f.fase}')">+ Subir documento</button>` : ''}
                </div>`;
        }).join('');

        // Tarjeta de alta (fase FIN): solo existe cuando el caso ya se finalizó
        if (c.finalizado) {
            html += `
                <div class="caso-fase-card is-fin">
                    <div class="caso-fase-head">
                        <span class="caso-fase-title">Alta</span>
                        <span class="status-badge badge-ontime">Regresa el ${escapeHtmlInc(c.fecha_alta)}</span>
                    </div>
                    ${docsHtmlInc(c.documentos_fin)}
                    ${PUEDE_GESTIONAR_FASES_INC ? `<button type="button" class="caso-subir-btn" onclick="subirDocIncCaso(${c.id}, 'FIN')">+ Subir documento de alta</button>` : ''}
                </div>`;
        }

        const timeline = document.getElementById('caso-timeline');
        timeline.innerHTML = html;
        timeline.classList.remove('hidden');

        // Botones Extender / Finalizar, o el motivo por el que no se puede
        const bloqueo = document.getElementById('caso-bloqueo');
        // ?. porque cada botón solo existe si el usuario tiene su permiso (Finalizar = solo RH)
        document.getElementById('caso-btn-extender')?.classList.toggle('hidden', !c.puede_extender);
        document.getElementById('caso-btn-finalizar')?.classList.toggle('hidden', !c.puede_finalizar);
        if (PUEDE_GESTIONAR_FASES_INC || PUEDE_FINALIZAR_INC) {
            let aviso = c.finalizado ? '' : (c.motivo_bloqueo || '');
            // Jefe directo: puede extender pero el alta la registra RH
            if (!aviso && !c.finalizado && !PUEDE_FINALIZAR_INC) {
                aviso = 'El alta (finalizar el caso) la registra RH. Tú puedes extender y subir documentos.';
            }
            bloqueo.textContent = aviso;
            bloqueo.classList.toggle('hidden', !aviso);
        }
    }

    // Envía un FormData a extender / finalizar / documentos. recargar = true cuando cambia la bandeja
    async function enviarFaseInc(url, fd, tituloOk, recargar) {
        try {
            const resp = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo guardar.');
            }
            await Swal.fire({ icon: 'success', title: tituloOk, text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            if (recargar) {
                location.reload();
            } else {
                openIncCasoModal(casoIncActual.caso.id);
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Error de conexión.', confirmButtonText: 'Entendido' });
        }
    }

    async function extenderIncCaso() {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const c = casoIncActual.caso;
        const ini = c.siguiente_inicio; // la extensión siempre empieza el día siguiente a lo aprobado

        const res = await Swal.fire({
            title: 'Extender incapacidad',
            html: `
                <div class="swal-inc-form">
                    <div>La extensión inicia el <strong>${fmtFechaInc(ini)}</strong> (día siguiente a lo aprobado).</div>
                    <label for="sw-ext-fin">Nueva fecha de fin</label>
                    <input type="date" id="sw-ext-fin" class="form-control-modal" min="${ini}" value="${ini}">
                    <div id="sw-ext-dias" class="swal-inc-hint">1 día(s)</div>
                    <label for="sw-ext-tipo">Tipo de documento</label>
                    <select id="sw-ext-tipo" class="form-control-modal">${opcionesDocInc(c.documentos_permitidos.EXTENSION)}</select>
                    <label for="sw-ext-archivo">Documento (opcional)</label>
                    <input type="file" id="sw-ext-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                    <div class="swal-inc-hint">Pasa por el mismo flujo: VoBo del Jefe Directo y aprobación de RH.</div>
                </div>`,
            showCancelButton: true, confirmButtonText: 'Enviar extensión', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b', focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('sw-ext-fin');
                inp.addEventListener('change', () => {
                    const ok = inp.value && inp.value >= ini;
                    document.getElementById('sw-ext-dias').textContent = ok ? `${diasEntreInc(ini, inp.value)} día(s)` : '—';
                });
            },
            preConfirm: () => {
                const fin = document.getElementById('sw-ext-fin').value;
                if (!fin || fin < ini) {
                    Swal.showValidationMessage(`La fecha de fin debe ser el ${fmtFechaInc(ini)} o después.`);
                    return false;
                }
                const fd = new FormData();
                fd.append('fecha_fin', fin);
                const file = document.getElementById('sw-ext-archivo').files[0];
                if (file) {
                    fd.append('archivo', file);
                    fd.append('tipo_documento', document.getElementById('sw-ext-tipo').value);
                }
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        await enviarFaseInc(`/incapacidades/${c.id}/extender`, res.value, 'Extensión enviada', true);
    }

    async function finalizarIncCaso() {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const c = casoIncActual.caso;
        const fases = casoIncActual.fases || [];
        const minAlta = sumarDiasInc(fases[0].fecha_inicio_iso, 1); // al menos 1 día de incapacidad
        const maxAlta = c.siguiente_inicio;                          // día siguiente a lo aprobado
        const ultimoAprobado = sumarDiasInc(maxAlta, -1);

        const res = await Swal.fire({
            title: 'Finalizar incapacidad (alta)',
            html: `
                <div class="swal-inc-form">
                    <div>Lo aprobado cubre hasta el <strong>${fmtFechaInc(ultimoAprobado)}</strong>.</div>
                    <label for="sw-fin-alta">Fecha de alta (día en que regresa a trabajar)</label>
                    <input type="date" id="sw-fin-alta" class="form-control-modal" min="${minAlta}" max="${maxAlta}" value="${maxAlta}">
                    <div id="sw-fin-aviso" class="swal-inc-warn"></div>
                    <label for="sw-fin-tipo">Tipo de documento</label>
                    <select id="sw-fin-tipo" class="form-control-modal">${opcionesDocInc(c.documentos_permitidos.FIN)}</select>
                    <label for="sw-fin-archivo">Documento de alta (opcional)</label>
                    <input type="file" id="sw-fin-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                    <div class="swal-inc-hint">Después de finalizar ya no se puede extender este caso.</div>
                </div>`,
            showCancelButton: true, confirmButtonText: 'Finalizar caso', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a', cancelButtonColor: '#64748b', focusConfirm: false,
            didOpen: () => {
                const inp = document.getElementById('sw-fin-alta');
                inp.addEventListener('change', () => {
                    // Si regresa antes de lo aprobado, avisar cuántos días se recortan
                    const aviso = document.getElementById('sw-fin-aviso');
                    aviso.textContent = (inp.value && inp.value < maxAlta)
                        ? `Regresa antes de lo aprobado: se recortarán ${diasEntreInc(inp.value, ultimoAprobado)} día(s).`
                        : '';
                });
            },
            preConfirm: () => {
                const alta = document.getElementById('sw-fin-alta').value;
                if (!alta || alta < minAlta || alta > maxAlta) {
                    Swal.showValidationMessage(`La fecha de alta debe estar entre el ${fmtFechaInc(minAlta)} y el ${fmtFechaInc(maxAlta)}. Si es después, primero registra una extensión.`);
                    return false;
                }
                const fd = new FormData();
                fd.append('fecha_alta', alta);
                const file = document.getElementById('sw-fin-archivo').files[0];
                if (file) {
                    fd.append('archivo', file);
                    fd.append('tipo_documento', document.getElementById('sw-fin-tipo').value);
                }
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        await enviarFaseInc(`/incapacidades/${c.id}/finalizar`, res.value, 'Caso finalizado', true);
    }

    async function subirDocIncCaso(id, fase) {
        if (!casoIncActual || casoBloqueadoPorTipoPagoInc()) return;
        const permitidos = casoIncActual.caso.documentos_permitidos[fase];
        const nombreFase = { INICIO: 'inicio', EXTENSION: 'extensión', FIN: 'alta' }[fase] || fase;

        const res = await Swal.fire({
            title: `Subir documento (${nombreFase})`,
            html: `
                <div class="swal-inc-form">
                    <label for="sw-doc-tipo">Tipo de documento</label>
                    <select id="sw-doc-tipo" class="form-control-modal">${opcionesDocInc(permitidos)}</select>
                    <label for="sw-doc-archivo">Archivo (PDF, JPG, PNG, DOC)</label>
                    <input type="file" id="sw-doc-archivo" class="form-control-modal" accept="${ACCEPT_DOCS_INC}">
                </div>`,
            showCancelButton: true, confirmButtonText: 'Subir', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b', focusConfirm: false,
            preConfirm: () => {
                const file = document.getElementById('sw-doc-archivo').files[0];
                if (!file) {
                    Swal.showValidationMessage('Selecciona el archivo.');
                    return false;
                }
                const fd = new FormData();
                fd.append('fase', fase);
                fd.append('tipo_documento', document.getElementById('sw-doc-tipo').value);
                fd.append('archivo', file);
                return fd;
            }
        });
        if (!res.isConfirmed) return;
        // Subir un documento no cambia la bandeja: solo se refresca el modal
        await enviarFaseInc(`/incapacidades/${id}/documentos`, res.value, 'Documento subido', false);
    }

    // --- ORDENAMIENTO Y EXCEL ---
    function sortIncSolicitudesTable(key, type, thEl) {
        const tbody = document.querySelector('#incapacidadesTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.inc-row'));
        if (!rows.length) return;
        const dir = (incSolSortState.key === key && incSolSortState.dir === 'asc') ? 'desc' : 'asc';
        incSolSortState = { key, dir };

        document.querySelectorAll('#incapacidadesTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon'); if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon'); if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const attr = `data-sort-${key}`;
        rows.sort((a, b) => {
            const va = (a.getAttribute(attr) || '').trim();
            const vb = (b.getAttribute(attr) || '').trim();
            const cmp = type === 'num' ? ((parseFloat(va) || 0) - (parseFloat(vb) || 0)) : va.localeCompare(vb, 'es', { sensitivity: 'base' });
            return dir === 'asc' ? cmp : -cmp;
        });

        const emptyFiltered = document.getElementById('inc-empty-filtered');
        rows.forEach(r => tbody.insertBefore(r, emptyFiltered || null));
        applyIncFilter();
    }

    function sortIncEmpTable(colIdx, type, thEl) {
        const tbody = document.querySelector('#incEmpleadosTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.inc-emp-row'));
        if (!rows.length) return;
        const dir = (incEmpSortState.col === colIdx && incEmpSortState.dir === 'asc') ? 'desc' : 'asc';
        incEmpSortState = { col: colIdx, dir };

        document.querySelectorAll('#incEmpleadosTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon'); if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon'); if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const map = { 0: 'data-emp', 1: 'data-nombre', 2: 'data-puesto', 3: 'data-sucursal', 5: 'data-dias-anio', 7: 'data-razon' };
        const attr = map[colIdx];
        rows.sort((a, b) => {
            const va = (a.getAttribute(attr) || '').trim();
            const vb = (b.getAttribute(attr) || '').trim();
            const cmp = type === 'num' ? ((parseFloat(va) || 0) - (parseFloat(vb) || 0)) : va.localeCompare(vb, 'es', { sensitivity: 'base' });
            return dir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(r => tbody.appendChild(r));
        empCurrentPage = 1;
        applyIncEmpTableView();
    }

    function downloadIncExcel(headers, dataRows, filename) {
        let html = '<table border="1"><thead><tr>';
        headers.forEach(h => { html += `<th style="background-color:#f1f5f9;font-weight:bold;">${escapeHtmlInc(h)}</th>`; });
        html += '</tr></thead><tbody>';
        dataRows.forEach(cols => {
            html += '<tr>';
            cols.forEach(v => { html += `<td>${escapeHtmlInc(v)}</td>`; });
            html += '</tr>';
        });
        html += '</tbody></table>';
        const link = document.createElement('a');
        link.href = 'data:application/vnd.ms-excel;charset=utf-8,\uFEFF' + encodeURIComponent(html);
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function exportIncSolicitudesToExcel() {
        const rows = Array.from(document.querySelectorAll('#incapacidadesTable tbody tr.inc-row')).filter(r => r.style.display !== 'none');
        if (!rows.length) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay solicitudes visibles para exportar.', confirmButtonText: 'Entendido' });
            return;
        }
        const headers = ['# EMP', 'Empleado', 'Puesto', 'Ubicación Física', 'Tipo', 'Fecha Inicio', 'Fecha Fin', 'Días', 'Solicitado Por', 'Estatus', 'VoBo Jefe', 'Revisión RH', 'Subido a Nóminas'];
        const data = rows.map(r => {
            const st = r.getAttribute('data-status') || '';
            const nom = r.getAttribute('data-nomina') === '1' ? 'Sí' : (st === 'APROBADO' ? 'Pendiente' : 'N/A');
            return [
                r.getAttribute('data-exp-emp'), r.getAttribute('data-exp-nombre'), r.getAttribute('data-exp-puesto'),
                r.getAttribute('data-exp-ubicacion'), r.getAttribute('data-exp-tipo'), r.getAttribute('data-exp-fi'),
                r.getAttribute('data-exp-ff'), r.getAttribute('data-exp-dias'), r.getAttribute('data-exp-solicitante'),
                st, r.getAttribute('data-exp-vobo'), r.getAttribute('data-exp-rh'), nom
            ];
        });
        downloadIncExcel(headers, data, `Incapacidades_Solicitudes_${@json($hoyMx)}.xls`);
    }

    function exportIncPersonalToExcel() {
        const search = (document.getElementById('incEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('incEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('incEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('incEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('incEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('incEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#incEmpleadosTable tbody tr.inc-emp-row')).filter(row => {
            if (sucursal && row.getAttribute('data-sucursal') !== sucursal) return false;
            if (depto && row.getAttribute('data-departamento') !== depto) return false;
            if (subdepto && row.getAttribute('data-subdepartamento') !== subdepto) return false;
            if (puesto && row.getAttribute('data-puesto') !== puesto) return false;
            if (tipoPago && row.getAttribute('data-tipo-pago') !== tipoPago) return false;
            if (search && !(row.textContent || '').toLowerCase().includes(search)) return false;
            return true;
        });
        if (!rows.length) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay empleados visibles para exportar.', confirmButtonText: 'Entendido' });
            return;
        }
        const headers = ['# EMP', 'Nombre Completo', 'Razón Social', 'Puesto', 'Departamento', 'Subdepartamento', 'Ubicación Física', `Días Incapacidad ${@json($anioActual)}`];
        const data = rows.map(r => [
            r.getAttribute('data-emp'), r.getAttribute('data-nombre'), r.getAttribute('data-razon'),
            r.getAttribute('data-puesto'), r.getAttribute('data-departamento'), r.getAttribute('data-subdepartamento'),
            r.getAttribute('data-sucursal'), r.getAttribute('data-dias-anio')
        ]);
        downloadIncExcel(headers, data, `Incapacidades_Personal_${@json($hoyMx)}.xls`);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        if (urlTab === 'inc-solicitudes-tab' || urlTab === 'inc-personal-tab') switchIncTab(urlTab);
        applyIncEmpTableView();
        applyIncFilter();
    });
</script>
@endpush
