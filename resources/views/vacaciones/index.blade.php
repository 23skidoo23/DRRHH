@extends('layouts.app')

@section('title', 'Vacaciones')
@section('page_title', 'Control de Vacaciones')

@section('content')
<div class="vac-container">
    <!-- Cabecera -->
    <div class="vac-header-card">
        <div class="vac-header-left">
            <div class="vac-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
            <div>
                <h1>Solicitudes y Control de Vacaciones</h1>
                <p>Envía solicitudes de vacaciones y gestiona su visto bueno por Recursos Humanos o Administración. Al aprobarse se reflejan automáticamente en la Matriz de Asistencia y el Diario.</p>
                @if(!auth()->user()->veTodoElPersonal())
                    <span style="display: inline-block; margin-top: 0.4rem; font-size: 0.76rem; font-weight: 600; color: #1d4ed8; background: rgba(37, 99, 235, 0.1); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                        Mostrando únicamente personal a tu cargo ({{ $empleadosActivos->count() }} empleado(s))
                    </span>
                @endif
            </div>
        </div>
        @can('actions.vacaciones_solicitar')
            <button type="button" class="btn-primary-action" onclick="openNewVacacionModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Nueva Solicitud
            </button>
        @endcan
    </div>

    <!-- Tarjetas KPI -->
    <div class="vac-kpi-grid">
        <div class="vac-kpi-card kpi-team" onclick="switchVacTab('vac-personal-tab')" title="Ver listado de empleados">
            <span class="kpi-label">{{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Empleados a tu Cargo' }}</span>
            <strong class="kpi-value">{{ $empleadosActivos->count() }}</strong>
        </div>
        <div class="vac-kpi-card kpi-pending" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('PENDIENTE')" title="Ver solicitudes pendientes">
            <span class="kpi-label">Pendientes de Visto Bueno</span>
            <strong class="kpi-value">{{ $kpis['pendientes'] }}</strong>
        </div>
        <div class="vac-kpi-card kpi-today" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('APROBADO')" title="Ver aprobadas">
            <span class="kpi-label">En Vacaciones Hoy</span>
            <strong class="kpi-value">{{ $kpis['en_vacaciones_hoy'] }}</strong>
        </div>
        <div class="vac-kpi-card kpi-approved" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('APROBADO')" title="Filtrar aprobadas">
            <span class="kpi-label">Aprobadas</span>
            <strong class="kpi-value">{{ $kpis['aprobadas'] }}</strong>
        </div>
        <div class="vac-kpi-card kpi-rejected" onclick="switchVacTab('vac-solicitudes-tab'); setVacStatusFilter('RECHAZADO')" title="Filtrar rechazadas">
            <span class="kpi-label">Rechazadas</span>
            <strong class="kpi-value">{{ $kpis['rechazadas'] }}</strong>
        </div>
    </div>

    <!-- Pestañas -->
    <div class="vac-tabs">
        <button type="button" class="vac-tab-btn active" data-tab="vac-personal-tab" onclick="switchVacTab('vac-personal-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            {{ auth()->user()->veTodoElPersonal() ? 'Personal y Saldos' : 'Personal a tu Cargo' }}
            <span class="vac-tab-count">{{ $empleadosActivos->count() }}</span>
        </button>
        <button type="button" class="vac-tab-btn" data-tab="vac-solicitudes-tab" onclick="switchVacTab('vac-solicitudes-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            Bandeja de Solicitudes
            @if($kpis['pendientes'] > 0)
                <span class="vac-tab-badge-pending">{{ $kpis['pendientes'] }}</span>
            @endif
        </button>
    </div>

    <!-- PESTAÑA 1: PERSONAL A CARGO / SALDOS -->
    <div id="vac-personal-tab" class="vac-tab-panel active">
        <div class="table-container-card">
            <div class="table-header-toolbar">
                <div class="flex-between" style="margin-bottom: 0.75rem;">
                    <h3 class="table-toolbar-title">{{ auth()->user()->veTodoElPersonal() ? 'Listado de Empleados y Días Disponibles' : 'Empleados a tu Cargo' }}</h3>
                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                        <div class="search-input-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" id="vacEmpSearch" onkeyup="empCurrentPage = 1; applyEmpTableView()" placeholder="Buscar por # EMP, nombre, puesto...">
                        </div>
                        <select id="vacEmpPageSize" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                            <option value="15">15</option>
                            <option value="30" selected>30</option>
                            <option value="100">100</option>
                            <option value="all">Todos</option>
                        </select>
                        <button type="button" class="btn-excel-export" onclick="exportVacPersonalToExcel()">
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
                        <select id="vacEmpSucursalFilter" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                            <option value="">Ubicación Física: Todas</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}">{{ $suc }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select id="vacEmpDeptoFilter" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                        <option value="">Departamento: Todos</option>
                        @foreach($departamentosList as $dep)
                            <option value="{{ $dep }}">{{ $dep }}</option>
                        @endforeach
                    </select>
                    <select id="vacEmpSubdeptoFilter" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                        <option value="">Subdepartamento: Todos</option>
                        @foreach($subdepartamentosList as $sub)
                            <option value="{{ $sub }}">{{ $sub }}</option>
                        @endforeach
                    </select>
                    <select id="vacEmpPuestoFilter" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                        <option value="">Puesto: Todos</option>
                        @foreach($puestosList as $pue)
                            <option value="{{ $pue }}">{{ $pue }}</option>
                        @endforeach
                    </select>
                    {{-- Tipo de pago (12-15): '—' = sin capturar --}}
                    <select id="vacEmpTipoPagoFilter" class="vac-mini-select" onchange="empCurrentPage = 1; applyEmpTableView()">
                        <option value="">Tipo de Pago: Todos</option>
                        <option value="Quincenal">Quincenal</option>
                        <option value="Semanal">Semanal</option>
                        <option value="—">Sin capturar</option>
                    </select>
                    <button type="button" class="btn-secondary" style="padding: 0.42rem 0.75rem; font-size: 0.78rem;" onclick="resetVacEmpFilters()">
                        Limpiar filtros
                    </button>
                </div>
            </div>

            <div class="vac-pagination-bar">
                <span id="vacEmpPageInfo">—</span>
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn-secondary" id="vacEmpPrevBtn" onclick="empCurrentPage--; applyEmpTableView()">« Anterior</button>
                    <button type="button" class="btn-secondary" id="vacEmpNextBtn" onclick="empCurrentPage++; applyEmpTableView()">Siguiente »</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="vacEmpleadosTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortVacEmpTable(0, 'num', this)"># EMP <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortVacEmpTable(1, 'text', this)">Nombre Completo <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortVacEmpTable(2, 'text', this)">Puesto / Departamento <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortVacEmpTable(7, 'text', this)">Razón Social <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortVacEmpTable(3, 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortVacEmpTable(4, 'text', this)">Jornada <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" style="text-align: center;" onclick="sortVacEmpTable(5, 'num', this)">Iniciales <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" style="text-align: center;" onclick="sortVacEmpTable(6, 'num', this)">Disponibles <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($empleadosActivos as $emp)
                            <tr class="vac-emp-row"
                                data-emp="{{ $emp['n_empleado'] }}"
                                data-nombre="{{ $emp['nombre'] }}"
                                data-razon="{{ $emp['razon_social'] }}"
                                data-sucursal="{{ $emp['sucursal'] }}"
                                data-tipo-pago="{{ $emp['tipo_pago'] }}"
                                data-departamento="{{ $emp['departamento'] }}"
                                data-subdepartamento="{{ $emp['subdepartamento'] }}"
                                data-puesto="{{ $emp['puesto'] }}"
                                data-jornada="{{ $emp['etiqueta_dias'] }}"
                                data-iniciales="{{ $emp['iniciales'] }}"
                                data-disponibles="{{ $emp['disponibles'] }}"
                                onclick="openEmpHistorialModal({{ $emp['n_empleado'] }})"
                                style="cursor: pointer;"
                                title="Clic para ver historial de vacaciones de {{ $emp['nombre'] }}">
                                <td class="font-semibold">{{ $emp['n_empleado'] }}</td>
                                <td>
                                    <div class="font-semibold" style="color: var(--primary); display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                                        <span>{{ $emp['nombre'] }}</span>
                                        @include('partials.badge-tipo-pago', ['tipo' => $emp['tipo_pago'] ?? null])
                                        @if($emp['en_vacaciones_hoy'])
                                            <span class="badge-hoy">En vacaciones hoy</span>
                                        @endif
                                        @if(($emp['pendientes_jefe'] ?? 0) > 0)
                                            <span class="badge-emp-pend-jefe"
                                                  onclick="event.stopPropagation(); irASolicitudesEmpleado('{{ $emp['n_empleado'] }}')"
                                                  title="Pendiente de visto bueno del Jefe Directo (clic para revisar)">
                                                ⏳ Pend. Jefe{{ $emp['pendientes_jefe'] > 1 ? ' (' . $emp['pendientes_jefe'] . ')' : '' }}
                                            </span>
                                        @endif
                                        @if(($emp['pendientes_rh'] ?? 0) > 0)
                                            <span class="badge-emp-pend-rh"
                                                  onclick="event.stopPropagation(); irASolicitudesEmpleado('{{ $emp['n_empleado'] }}')"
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
                                <td style="white-space: nowrap; font-size: 0.8rem; color: var(--text-muted);">{{ $emp['etiqueta_dias'] }}</td>
                                <td style="text-align: center; font-weight: 600;">{{ $emp['iniciales'] }}</td>
                                <td style="text-align: center;">
                                    <span class="badge-saldo {{ $emp['disponibles'] > 0 ? 'saldo-ok' : ($emp['disponibles'] < 0 ? 'saldo-neg' : 'saldo-zero') }}">
                                        {{ $emp['disponibles'] }} días
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                                        @can('actions.vacaciones_solicitar')
                                            <button type="button" class="btn-solicitar-row" onclick="event.stopPropagation(); openNewVacacionModal({{ $emp['n_empleado'] }})">
                                                + Solicitar
                                            </button>
                                        @endcan
                                        @can('actions.vacaciones_aprobar')
                                            <button type="button" class="btn-ajustar-dias-row" onclick="event.stopPropagation(); openAjustarDiasModal({{ $emp['n_empleado'] }})" title="Modificar días iniciales y disponibles">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                Ajustar
                                            </button>
                                        @endcan
                                        @if(!auth()->user()->can('actions.vacaciones_solicitar') && !auth()->user()->can('actions.vacaciones_aprobar'))
                                            <span style="color: var(--text-muted);">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="vac-emp-empty">
                                <td colspan="9" class="no-records-row">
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
    <div id="vac-solicitudes-tab" class="vac-tab-panel">
    <div class="table-container-card">
        <div class="table-header-toolbar flex-between">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Bandeja de Solicitudes</h3>
                <button type="button" class="vac-filter-pill {{ $kpis['pendientes'] > 0 ? 'active' : '' }}" data-status="PENDIENTE" onclick="setVacStatusFilter('PENDIENTE')">
                    Pendientes ({{ $kpis['pendientes'] }})
                </button>
                <button type="button" class="vac-filter-pill" data-status="APROBADO" onclick="setVacStatusFilter('APROBADO')">
                    Aprobadas
                </button>
                <button type="button" class="vac-filter-pill" data-status="PEND_NOMINA" onclick="setVacStatusFilter('PEND_NOMINA')">
                    Pend. Nómina ({{ $kpis['pendientes_nomina'] ?? 0 }})
                </button>
                <button type="button" class="vac-filter-pill" data-status="RECHAZADO" onclick="setVacStatusFilter('RECHAZADO')">
                    Rechazadas
                </button>
                <button type="button" class="vac-filter-pill {{ $kpis['pendientes'] === 0 ? 'active' : '' }}" data-status="ALL" onclick="setVacStatusFilter('ALL')">
                    Todas
                </button>
            </div>
            <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                <div class="search-input-box">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="vacSearch" onkeyup="applyVacFilter()" placeholder="Buscar empleado, sucursal, concepto...">
                </div>
                <button type="button" class="btn-excel-export" onclick="exportVacSolicitudesToExcel()">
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
            <table class="premium-table" id="vacacionesTable">
                <thead>
                    <tr>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('empleado', 'text', this)">Empleado <span class="sort-icon">⇅</span></th>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('ubicacion', 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('fecha', 'text', this)">Periodo <span class="sort-icon">⇅</span></th>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('dias', 'num', this)">Días / Saldo <span class="sort-icon">⇅</span></th>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('concepto', 'text', this)">Concepto <span class="sort-icon">⇅</span></th>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('solicitante', 'text', this)">Solicitado por <span class="sort-icon">⇅</span></th>
                        <th class="th-sortable" onclick="sortVacSolicitudesTable('estatus', 'text', this)">Estatus / Revisión <span class="sort-icon">⇅</span></th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitudes as $vac)
                        @php
                            $est = strtoupper((string) ($vac->Estatus ?: 'PENDIENTE'));
                            $esHoy = $est === 'APROBADO' && $hoyMx >= $vac->Fecha_Inicial && $hoyMx <= $vac->Fecha_Final;
                            $solicitanteNombre = $vac->solicitanteUsuario?->Nombre ?: ($vac->solicitanteUsuario?->Username ?: ($vac->Solicitante ? 'Usuario #' . $vac->Solicitante : '—'));
                            $solicitanteRol = $vac->solicitanteUsuario?->Rol ?: '';

                            $jefeDirectoId = $vac->personal?->laboral?->Jefe_Directo_ID ? (int) $vac->personal->laboral->Jefe_Directo_ID : null;
                            $jefeDirectoNombre = $vac->personal?->laboral?->jefeDirecto?->Nombre ?: null;
                            $faltaVoBoJefe = ($est === 'PENDIENTE' && $jefeDirectoId !== null && $vac->VoBo_Jefe_Fecha === null);
                            $soySuJefe = ($jefeDirectoId !== null && (int) auth()->user()->ID === $jefeDirectoId);
                            $puedeAprobarRh = auth()->user()->can('actions.vacaciones_aprobar');
                            $puedeNomina = $puedeAprobarRh || in_array(auth()->user()->Rol, ['Admin', 'RH', 'Nominas'], true);
                            $subidoNomina = (bool) ($vac->Subido_Nomina ?? false);
                        @endphp
                        <tr class="vac-row"
                            data-status="{{ $est }}"
                            data-nomina="{{ $subidoNomina ? '1' : '0' }}"
                            data-sort-empleado="{{ $vac->personal->Nombre_Completo ?? 'Empleado #' . $vac->N_Empleado }}"
                            data-sort-ubicacion="{{ $vac->personal->laboral->Fisica ?? '—' }}"
                            data-sort-fecha="{{ $vac->Fecha_Inicial }}"
                            data-sort-dias="{{ (int) $vac->Tomadas }}"
                            data-sort-concepto="{{ $vac->Concepto ?: '' }}"
                            data-sort-solicitante="{{ $solicitanteNombre }}"
                            data-sort-estatus="{{ $est }}"
                            data-exp-emp="{{ $vac->N_Empleado }}"
                            data-exp-nombre="{{ $vac->personal->Nombre_Completo ?? 'Empleado #' . $vac->N_Empleado }}"
                            data-exp-puesto="{{ $vac->personal->laboral->puesto->Nombre_Puesto ?? '—' }}"
                            data-exp-sucursal="{{ $vac->personal->laboral->Fisica ?? '—' }}"
                            data-exp-fi="{{ \Carbon\Carbon::parse($vac->Fecha_Inicial)->format('d/m/Y') }}"
                            data-exp-ff="{{ \Carbon\Carbon::parse($vac->Fecha_Final)->format('d/m/Y') }}"
                            data-exp-dias="{{ (int) $vac->Tomadas }}"
                            data-exp-saldo="{{ (int) $vac->Saldo }}"
                            data-exp-concepto="{{ $vac->Concepto ?: '—' }}"
                            data-exp-solicitante="{{ $solicitanteNombre }}"
                            data-exp-vobo="{{ $vac->VoBo_Jefe_Nombre ? $vac->VoBo_Jefe_Nombre . ($vac->VoBo_Jefe_Fecha ? ' (' . $vac->VoBo_Jefe_Fecha->format('d/m/Y H:i') . ')' : '') : ($jefeDirectoId === null ? 'Sin Jefe (Directo a RH)' : 'Pendiente') }}"
                            data-exp-rh="{{ $vac->Revisado_Nombre ? $vac->Revisado_Nombre . ($vac->Fecha_Revision ? ' (' . $vac->Fecha_Revision->format('d/m/Y H:i') . ')' : '') : 'Pendiente' }}"
                            id="vac-row-{{ $vac->ID }}">
                            <td>
                                <div class="font-semibold">
                                    #{{ $vac->N_Empleado }} — {{ $vac->personal->Nombre_Completo ?? 'Empleado #' . $vac->N_Empleado }}
                                    @if($esHoy)
                                        <span class="badge-hoy">En curso hoy</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    {{ $vac->personal->laboral->puesto->Nombre_Puesto ?? '—' }}
                                </div>
                            </td>
                            <td style="white-space: nowrap; font-weight: 600;">
                                {{ $vac->personal->laboral->Fisica ?? '—' }}
                            </td>
                            <td style="white-space: nowrap;">
                                <div class="font-semibold">
                                    {{ \Carbon\Carbon::parse($vac->Fecha_Inicial)->format('d/m/Y') }}
                                    <span style="color: var(--text-muted); margin: 0 0.2rem;">→</span>
                                    {{ \Carbon\Carbon::parse($vac->Fecha_Final)->format('d/m/Y') }}
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <span class="badge-dias">{{ (int) $vac->Tomadas }} día(s)</span>
                                <div style="font-size: 0.73rem; color: {{ (int) $vac->Saldo < 0 ? 'var(--baja)' : 'var(--text-muted)' }}; margin-top: 0.2rem;">
                                    {{ $est === 'PENDIENTE' ? 'Saldo est.:' : 'Saldo:' }} <strong>{{ (int) $vac->Saldo }}</strong>
                                </div>
                            </td>
                            <td style="max-width: 240px; font-size: 0.82rem; line-height: 1.35;">{{ $vac->Concepto ?: '—' }}</td>
                            <td style="font-size: 0.8rem;">
                                <div class="font-semibold">{{ $solicitanteNombre }}</div>
                                <div style="font-size: 0.72rem; color: var(--text-muted);">
                                    {{ $solicitanteRol ? $solicitanteRol . ($vac->Fecha_Solicitud ? ' · ' : '') : '' }}
                                    {{ $vac->Fecha_Solicitud ? $vac->Fecha_Solicitud->format('d/m/Y H:i') : '' }}
                                </div>
                            </td>
                            <td class="vac-stepper-cell">
                                @php
                                    // Determinar estado visual de cada uno de los 3 nodos del stepper: Solicitado -> Jefe Directo -> RH
                                    $rechazadoEnJefe = ($est === 'RECHAZADO' && $jefeDirectoId !== null && $vac->VoBo_Jefe_Fecha === null);

                                    // Nodo 1: Solicitado
                                    $s1Class = 'step-done';
                                    $s1Sub   = $solicitanteNombre;
                                    $s1Date  = $vac->Fecha_Solicitud ? $vac->Fecha_Solicitud->format('d/m H:i') : '';

                                    // Nodo 2: Jefe Directo
                                    if ($rechazadoEnJefe) {
                                        $s2Class = 'step-rejected';
                                        $s2Title = 'Rechazado';
                                        $s2Sub   = $vac->Revisado_Nombre ?: ($jefeDirectoNombre ?: 'Jefe');
                                        $s2Date  = $vac->Fecha_Revision ? $vac->Fecha_Revision->format('d/m H:i') : '';
                                    } elseif ($vac->VoBo_Jefe_Fecha !== null) {
                                        $s2Class = 'step-done';
                                        $s2Title = 'Jefe OK';
                                        $s2Sub   = $vac->VoBo_Jefe_Nombre ?: 'Jefe Directo';
                                        $s2Date  = $vac->VoBo_Jefe_Fecha->format('d/m H:i');
                                    } elseif ($jefeDirectoId === null) {
                                        $s2Class = 'step-skipped';
                                        $s2Title = 'Sin Jefe';
                                        $s2Sub   = 'Directo a RH';
                                        $s2Date  = '';
                                    } elseif ($est === 'APROBADO') {
                                        $s2Class = 'step-done';
                                        $s2Title = 'Jefe OK';
                                        $s2Sub   = $jefeDirectoNombre ?: 'Jefe Directo';
                                        $s2Date  = '';
                                    } else {
                                        $s2Class = 'step-waiting';
                                        $s2Title = 'En espera';
                                        $s2Sub   = $jefeDirectoNombre ?: 'Jefe Directo';
                                        $s2Date  = '';
                                    }

                                    // Nodo 3: RH / Admin
                                    if ($est === 'APROBADO') {
                                        $s3Class = 'step-done';
                                        $s3Title = 'Aprobado';
                                        $s3Sub   = $vac->Revisado_Nombre ?: 'RH / Admin';
                                        $s3Date  = $vac->Fecha_Revision ? $vac->Fecha_Revision->format('d/m H:i') : '';
                                    } elseif ($est === 'RECHAZADO' && !$rechazadoEnJefe) {
                                        $s3Class = 'step-rejected';
                                        $s3Title = 'Rechazado';
                                        $s3Sub   = $vac->Revisado_Nombre ?: 'RH / Admin';
                                        $s3Date  = $vac->Fecha_Revision ? $vac->Fecha_Revision->format('d/m H:i') : '';
                                    } elseif ($est === 'PENDIENTE' && !$faltaVoBoJefe) {
                                        $s3Class = 'step-waiting';
                                        $s3Title = 'En espera';
                                        $s3Sub   = 'RH / Admin';
                                        $s3Date  = '';
                                    } else {
                                        $s3Class = 'step-idle';
                                        $s3Title = 'RH / Admin';
                                        $s3Sub   = $rechazadoEnJefe ? 'Detenido' : 'Pendiente';
                                        $s3Date  = '';
                                    }

                                    // Clases de las 2 líneas conectoras (sólida verde, sólida gris o punteada gris)
                                    $line1Class = 'line-green';
                                    if ($s2Class === 'step-done') {
                                        $line2Class = ($s3Class === 'step-done' || $s3Class === 'step-waiting' || $s3Class === 'step-rejected') ? 'line-green' : 'line-dashed';
                                    } elseif ($s2Class === 'step-skipped') {
                                        $line2Class = 'line-gray';
                                    } else {
                                        $line2Class = 'line-dashed';
                                    }
                                @endphp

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

                                @if($est === 'RECHAZADO' && $vac->Motivo_Rechazo)
                                    <div style="font-size: 0.72rem; color: var(--baja); margin-top: 0.35rem; font-style: italic; text-align: center;">
                                        "{{ $vac->Motivo_Rechazo }}"
                                    </div>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                @if($est === 'PENDIENTE')
                                    @if($faltaVoBoJefe)
                                        <div class="vac-actions-wrap">
                                            @if($soySuJefe)
                                                <button type="button" class="vac-act-btn vac-act-vobo" onclick="voboJefeVacacion({{ $vac->ID }}, this)" title="Otorgar visto bueno de Jefe Directo">
                                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"/></svg>
                                                    <span>VoBo Jefe</span>
                                                </button>
                                                <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectVacModal({{ $vac->ID }})" title="Rechazar solicitud">
                                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                </button>
                                            @elseif($puedeAprobarRh)
                                                <span class="vac-wait-chip">Falta VoBo Jefe</span>
                                                <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectVacModal({{ $vac->ID }})" title="Rechazar solicitud">
                                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                </button>
                                            @else
                                                <span class="vac-wait-chip">En espera de Jefe</span>
                                            @endif
                                        </div>
                                    @else
                                        @if($puedeAprobarRh)
                                            <div class="vac-actions-wrap">
                                                <button type="button" class="vac-act-btn vac-act-approve" onclick="approveVacacion({{ $vac->ID }}, this)" title="Aprobar vacaciones (RH / Admin)">
                                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"/></svg>
                                                    <span>Aprobar</span>
                                                </button>
                                                <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectVacModal({{ $vac->ID }})" title="Rechazar solicitud">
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
                                            ? 'Subido a nóminas por ' . ($vac->Nomina_Nombre ?: 'Usuario') . ($vac->Nomina_Fecha ? ' · ' . $vac->Nomina_Fecha->format('d/m/Y H:i') : '')
                                            : 'Pendiente de subir al sistema de nóminas';
                                    @endphp
                                    @if($puedeNomina)
                                        <label class="vac-nomina-check {{ $subidoNomina ? 'is-checked' : '' }}" id="nomina-wrap-{{ $vac->ID }}" title="{{ $nominaTip }}">
                                            <input type="checkbox"
                                                   {{ $subidoNomina ? 'checked' : '' }}
                                                   onchange="toggleVacNomina({{ $vac->ID }}, this)">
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
                                @else
                                    <span style="color: var(--text-muted);">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="vac-empty-default">
                            <td colspan="8" class="no-records-row">No hay solicitudes de vacaciones registradas.</td>
                        </tr>
                    @endforelse
                    <tr id="vac-empty-filtered" class="hidden">
                        <td colspan="8" class="no-records-row">No hay solicitudes que coincidan con el filtro seleccionado.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    </div>
</div>

@can('actions.vacaciones_solicitar')
<!-- MODAL: NUEVA SOLICITUD DE VACACIONES -->
<div id="newVacacionModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4>Nueva Solicitud de Vacaciones</h4>
            <button type="button" class="btn-close-modal" onclick="closeNewVacacionModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="vac-notice-box">
                Flujo de aprobación: <strong>1) VoBo del Jefe Directo</strong> → <strong>2) Aprobación final de RH/Admin</strong>. El saldo solo se descuenta al completarse ambos vistos buenos.
            </div>

            <div class="form-group-modal">
                <label for="nv-emp-filter">Buscar y Seleccionar Empleado:</label>
                <input type="text" id="nv-emp-filter" class="form-control-modal" placeholder="Escribe # EMP o nombre para filtrar..." oninput="filterEmpDropdown()">
                <select id="nv-emp-select" data-tipo-pago-check class="form-control-modal" style="margin-top: 0.35rem;" onchange="onEmpSelected()">
                    <option value="">-- Selecciona un empleado --</option>
                    @foreach($empleadosActivos as $emp)
                        <option value="{{ $emp['n_empleado'] }}" data-tipo-pago="{{ $emp['tipo_pago'] }}">
                            #{{ $emp['n_empleado'] }} — {{ $emp['nombre'] }} (Disp: {{ $emp['disponibles'] }} días)
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Resumen del empleado seleccionado -->
            <div id="nv-emp-info" class="vac-emp-summary hidden">
                <div>
                    <span class="vac-mini-label">Iniciales</span>
                    <strong id="nv-info-iniciales">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Disponibles</span>
                    <strong id="nv-info-disponibles" style="color: var(--primary);">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Jornada</span>
                    <strong id="nv-info-jornada">Lun–Sáb</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Saldo Resultante</span>
                    <strong id="nv-info-resultante">—</strong>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div class="form-group-modal">
                    <label for="nv-fecha-inicial">Fecha Inicial:</label>
                    <input type="date" id="nv-fecha-inicial" class="form-control-modal" onchange="recalcVacationDays()">
                </div>
                <div class="form-group-modal">
                    <label for="nv-fecha-final">Fecha Final:</label>
                    <input type="date" id="nv-fecha-final" class="form-control-modal" onchange="recalcVacationDays()">
                </div>
            </div>

            <div class="form-group-modal">
                <label for="nv-tomadas">Días a descontar (editable):</label>
                <input type="number" id="nv-tomadas" class="form-control-modal" min="1" max="365" value="1" oninput="updateProjectedBalance()">
                <span id="nv-calc-hint" style="font-size: 0.74rem; color: var(--text-muted);">
                    Se calcula automáticamente según los días laborales del empleado (excluyendo descansos). Puedes ajustarlo manualmente si aplica.
                </span>
                <span id="nv-saldo-warning" class="error-msg-modal hidden">
                    ⚠️ Atención: los días solicitados superan el saldo disponible actual del empleado (quedará en saldo negativo si RH/Admin aprueba).
                </span>
            </div>

            <div class="form-group-modal">
                <label for="nv-concepto">Concepto / Observaciones:</label>
                <textarea id="nv-concepto" rows="2" class="form-control-modal" placeholder="Ej. Vacaciones anuales correspondientes al periodo...">Vacaciones tomadas</textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeNewVacacionModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" id="btn-submit-vacacion" onclick="submitNewVacacion(this)">
                Enviar Solicitud
            </button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: HISTORIAL DE VACACIONES DEL EMPLEADO -->
<div id="empHistorialModal" class="modal-overlay hidden" onclick="if (event.target === this) closeEmpHistorialModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 780px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div>
                <h4 id="eh-nombre">Historial de Vacaciones</h4>
                <div id="eh-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeEmpHistorialModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <div class="vac-emp-summary" style="grid-template-columns: repeat(4, 1fr);">
                <div>
                    <span class="vac-mini-label">Días Iniciales</span>
                    <strong id="eh-iniciales">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Tomadas (Aprob.)</span>
                    <strong id="eh-tomadas" style="color: #d97706;">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Disponibles</span>
                    <strong id="eh-disponibles" style="color: var(--primary);">0</strong>
                </div>
                <div>
                    <span class="vac-mini-label">Jefe Directo</span>
                    <strong id="eh-jefe" style="font-size: 0.8rem;">—</strong>
                </div>
            </div>

            <div id="eh-loader" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.88rem;">
                Cargando historial de vacaciones...
            </div>

            <div id="eh-table-wrap" class="table-responsive hidden" style="border: 1px solid var(--border-color); border-radius: 10px;">
                <table class="premium-table">
                    <thead>
                        <tr>
                            <th>Periodo</th>
                            <th>Días</th>
                            <th>Saldo</th>
                            <th>Concepto</th>
                            <th>Estatus / Revisión</th>
                        </tr>
                    </thead>
                    <tbody id="eh-tbody"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                @can('actions.vacaciones_solicitar')
                    <button type="button" class="btn-primary-action" id="eh-btn-solicitar" onclick="solicitarDesdeHistorial()" style="padding: 0.48rem 0.95rem; font-size: 0.82rem;">
                        + Nueva Solicitud
                    </button>
                @endcan
                @can('actions.vacaciones_aprobar')
                    <button type="button" class="btn-secondary" onclick="ajustarDiasDesdeHistorial()" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.46rem 0.85rem; font-size: 0.82rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        Ajustar Días
                    </button>
                @endcan
            </div>
            <button type="button" class="btn-secondary" onclick="closeEmpHistorialModal()">Cerrar</button>
        </div>
    </div>
</div>

@can('actions.vacaciones_aprobar')
<!-- MODAL: AJUSTAR DÍAS DE VACACIONES (INICIALES Y DISPONIBLES) -->
<div id="ajustarDiasModal" class="modal-overlay hidden" onclick="if (event.target === this) closeAjustarDiasModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 480px;">
        <div class="modal-header">
            <div>
                <h4 style="margin: 0;">Ajustar Días de Vacaciones</h4>
                <div id="ad-emp-label" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 2px;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeAjustarDiasModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="ad-n-emp">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; background: var(--bg-page); border: 1px solid var(--border-color); border-radius: 10px; padding: 0.65rem 0.85rem; text-align: center;">
                <div>
                    <span style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Iniciales actuales</span>
                    <strong id="ad-cur-ini" style="font-size: 1.05rem;">0</strong>
                </div>
                <div>
                    <span style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Disponibles actuales</span>
                    <strong id="ad-cur-disp" style="font-size: 1.05rem; color: var(--primary);">0</strong>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div class="form-group-modal">
                    <label for="ad-new-ini">Días Iniciales (que le corresponden):</label>
                    <input type="number" id="ad-new-ini" class="form-control-modal" min="0" max="365" step="1">
                </div>
                <div class="form-group-modal">
                    <label for="ad-new-disp">Días Disponibles (que le quedan):</label>
                    <input type="number" id="ad-new-disp" class="form-control-modal" min="-365" max="365" step="1">
                </div>
            </div>

            <div class="form-group-modal">
                <label for="ad-motivo">Motivo del ajuste (obligatorio — queda en bitácora):</label>
                <textarea id="ad-motivo" rows="3" class="form-control-modal" placeholder="Ej. Corrección por aniversario laboral, días adelantados o convenio especial..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeAjustarDiasModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitAjustarDias(this)">Guardar Ajuste</button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: RECHAZAR SOLICITUD DE VACACIONES (Jefe Directo o RH/Admin) -->
<div id="rejectVacModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Rechazar Solicitud de Vacaciones</h4>
            <button type="button" class="btn-close-modal" onclick="closeRejectVacModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Indica el motivo del rechazo. El saldo de días disponibles del empleado no se modificará.</p>
            <input type="hidden" id="reject-vac-id">
            <div class="form-group-modal">
                <label for="reject-vac-reason">Motivo de rechazo (obligatorio):</label>
                <textarea id="reject-vac-reason" rows="3" class="form-control-modal" placeholder="Ej. Empalme de personal en sucursal o falta de días disponibles..."></textarea>
                <span class="error-msg-modal hidden" id="reject-vac-error">El motivo debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeRejectVacModal()">Cancelar</button>
            <button type="button" class="btn-danger" onclick="submitRejectVac(this)">Confirmar Rechazo</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .vac-container {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .btn-ajustar-dias-row {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        background-color: var(--bg-page);
        color: var(--text-main);
        border: 1px solid var(--border-color);
        border-radius: 7px;
        padding: 0.34rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-ajustar-dias-row:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .vac-header-card {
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

    .vac-header-left {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        max-width: 760px;
    }

    .vac-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .vac-header-left h1 {
        font-size: 1.35rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }

    .vac-header-left p {
        font-size: 0.86rem;
        color: var(--text-muted);
    }

    .vac-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
    }

    .vac-kpi-card {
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

    .vac-kpi-card:hover {
        transform: translateY(-2px);
        border-color: var(--primary);
    }

    .kpi-label {
        font-size: 0.76rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .kpi-team .kpi-value { color: #0f172a; }
    .kpi-pending .kpi-value { color: #d97706; }
    .kpi-today .kpi-value { color: #2563eb; }
    .kpi-approved .kpi-value { color: #16a34a; }
    .kpi-rejected .kpi-value { color: #dc2626; }

    .vac-tabs {
        display: flex;
        gap: 0.5rem;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 1px;
    }

    .vac-tab-btn {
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
        transition: all 0.15s ease;
    }

    .vac-tab-btn:hover, .vac-tab-btn.active {
        color: var(--primary);
    }

    .vac-tab-btn.active {
        border-bottom-color: var(--primary);
    }

    .vac-tab-count {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.1rem 0.5rem;
        border-radius: 9999px;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
    }

    .vac-tab-badge-pending {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 9999px;
        background-color: #f59e0b;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
    }

    .vac-tab-panel { display: none; }
    .vac-tab-panel.active { display: block; }

    .vac-mini-select {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.45rem 0.65rem;
        font-size: 0.82rem;
        color: var(--text-main);
        outline: none;
    }

    .vac-pagination-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.7rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.8rem;
        color: var(--text-muted);
    }

    .vac-pagination-bar .btn-secondary:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .badge-saldo {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 700;
    }
    .saldo-ok { background-color: rgba(22, 163, 74, 0.12); color: #15803d; }
    .saldo-zero { background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color); }
    .saldo-neg { background-color: rgba(220, 38, 38, 0.12); color: #dc2626; }

    .btn-solicitar-row {
        background-color: rgba(37, 99, 235, 0.1);
        color: var(--primary);
        border: 1px solid rgba(37, 99, 235, 0.25);
        border-radius: 7px;
        padding: 0.35rem 0.75rem;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-solicitar-row:hover {
        background-color: var(--primary);
        color: #ffffff;
    }

    .table-container-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .table-header-toolbar {
        padding: 1.15rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
    }

    .flex-between {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .table-toolbar-title {
        font-size: 1.02rem;
        font-weight: 700;
    }

    .vac-filter-pill {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        border-radius: 9999px;
        padding: 0.3rem 0.78rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .vac-filter-pill:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .vac-filter-pill.active {
        background-color: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
    }

    .search-input-box {
        position: relative;
        width: 100%;
        max-width: 310px;
    }

    .search-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
    }

    .search-input-box input {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.5rem 0.9rem 0.5rem 2.2rem;
        font-size: 0.85rem;
        color: var(--text-main);
        outline: none;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .premium-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.86rem;
    }

    .premium-table th {
        background-color: var(--bg-page);
        color: var(--text-muted);
        font-weight: 600;
        padding: 0.8rem 1.15rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.78rem;
        text-transform: uppercase;
    }

    .premium-table td {
        padding: 0.85rem 1.15rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
    }

    .premium-table tr:last-child td {
        border-bottom: none;
    }

    .premium-table tr:hover td {
        background-color: var(--bg-card-hover);
    }

    .font-semibold { font-weight: 600; }

    .no-records-row {
        text-align: center;
        padding: 2.5rem !important;
        color: var(--text-muted);
        font-style: italic;
    }

    .badge-hoy {
        display: inline-flex;
        align-items: center;
        margin-left: 0.4rem;
        padding: 0.12rem 0.5rem;
        border-radius: 9999px;
        font-size: 0.68rem;
        font-weight: 700;
        background-color: rgba(37, 99, 235, 0.12);
        color: #2563eb;
    }

    .badge-emp-pend-jefe {
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
        padding: 0.14rem 0.52rem;
        border-radius: 9999px;
        font-size: 0.69rem;
        font-weight: 700;
        background-color: rgba(245, 158, 11, 0.16);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.4);
        cursor: pointer;
    }
    .badge-emp-pend-jefe:hover { background-color: rgba(245, 158, 11, 0.28); }

    .badge-emp-pend-rh {
        display: inline-flex;
        align-items: center;
        gap: 0.2rem;
        padding: 0.14rem 0.52rem;
        border-radius: 9999px;
        font-size: 0.69rem;
        font-weight: 700;
        background-color: rgba(37, 99, 235, 0.12);
        color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, 0.35);
        cursor: pointer;
    }
    .badge-emp-pend-rh:hover { background-color: rgba(37, 99, 235, 0.22); }

    .badge-dias {
        display: inline-flex;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.24rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.725rem;
        font-weight: 700;
    }

    .badge-pending-req {
        background-color: rgba(245, 158, 11, 0.14);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.35);
    }
    .badge-step2 {
        background-color: rgba(37, 99, 235, 0.12);
        color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, 0.3);
    }
    .btn-action-vobo {
        padding: 0.35rem 0.7rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        background-color: rgba(37, 99, 235, 0.1);
        color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, 0.28);
    }
    .btn-action-vobo:hover { background-color: #2563eb; color: #ffffff; }

    /* Stepper horizontal minimalista y moderno (Solicitado -> Jefe Directo -> RH) */
    .vac-stepper-cell {
        min-width: 265px;
    }

    .vac-stepper {
        display: flex;
        align-items: flex-start;
        justify-content: center;
    }

    .vac-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        width: 74px;
        flex-shrink: 0;
        position: relative;
        z-index: 2;
    }

    .vac-step-dot {
        width: 19px;
        height: 19px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 0.3rem;
        background-color: var(--bg-card);
        border: 2px solid #cbd5e1;
        color: #ffffff;
        box-sizing: border-box;
    }

    .vac-step-dot svg {
        width: 10px;
        height: 10px;
    }

    .vac-step.step-done .vac-step-dot {
        background-color: #10b981;
        border-color: #10b981;
    }

    .vac-step.step-waiting .vac-step-dot {
        background-color: #fcd34d;
        border-color: #f59e0b;
    }

    .vac-step.step-rejected .vac-step-dot {
        background-color: #ef4444;
        border-color: #ef4444;
    }

    .vac-step.step-skipped .vac-step-dot {
        background-color: #e2e8f0;
        border-color: #cbd5e1;
    }

    .vac-step.step-idle .vac-step-dot {
        background-color: var(--bg-card);
        border-color: #cbd5e1;
    }

    .vac-step-line {
        flex: 1 1 28px;
        min-width: 22px;
        height: 0;
        margin: 8.5px -27px 0 -27px;
        position: relative;
        z-index: 1;
    }

    .vac-step-line.line-green {
        border-top: 2px solid #6ee7b7;
    }

    .vac-step-line.line-gray {
        border-top: 2px solid #cbd5e1;
    }

    .vac-step-line.line-dashed {
        border-top: 2px dashed #cbd5e1;
    }

    .vac-step-title {
        font-size: 0.7rem;
        font-weight: 700;
        color: var(--text-main);
        line-height: 1.2;
        letter-spacing: -0.01em;
    }

    .vac-step.step-idle .vac-step-title,
    .vac-step.step-skipped .vac-step-title {
        color: var(--text-muted);
        font-weight: 600;
    }

    .vac-step-sub {
        font-size: 0.63rem;
        color: var(--text-muted);
        line-height: 1.2;
        max-width: 74px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        margin-top: 1px;
    }

    /* Botones modernos en columna Acción y Check de Nóminas */
    .vac-actions-wrap {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .vac-act-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        padding: 0.36rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
    }

    .vac-act-btn svg {
        width: 13px;
        height: 13px;
        flex-shrink: 0;
    }

    .vac-act-vobo {
        background-color: #2563eb;
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
    }
    .vac-act-vobo:hover { background-color: #1d4ed8; transform: translateY(-1px); }

    .vac-act-approve {
        background-color: #10b981;
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(16, 185, 129, 0.25);
    }
    .vac-act-approve:hover { background-color: #059669; transform: translateY(-1px); }

    .vac-act-icon {
        width: 28px;
        height: 28px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
    }

    .vac-act-icon svg {
        width: 13px;
        height: 13px;
    }

    .vac-act-reject {
        background-color: rgba(239, 68, 68, 0.08);
        color: #dc2626;
        border-color: rgba(239, 68, 68, 0.2);
    }
    .vac-act-reject:hover {
        background-color: #ef4444;
        color: #ffffff;
        border-color: #ef4444;
    }

    .vac-wait-chip {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--text-muted);
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        padding: 0.22rem 0.6rem;
        border-radius: 9999px;
    }

    .vac-nomina-check {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.3rem 0.72rem;
        border-radius: 9999px;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        background-color: rgba(245, 158, 11, 0.1);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.32);
        transition: all 0.15s ease;
    }

    .vac-nomina-check input {
        display: none;
    }

    .vac-nomina-box {
        width: 15px;
        height: 15px;
        border-radius: 4px;
        border: 1.8px solid #d97706;
        background-color: var(--bg-card);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        transition: all 0.15s ease;
    }

    .vac-nomina-box svg {
        width: 10px;
        height: 10px;
    }

    .vac-nomina-check.is-checked {
        background-color: rgba(16, 185, 129, 0.12);
        color: #047857;
        border-color: rgba(16, 185, 129, 0.35);
    }

    .vac-nomina-check.is-checked .vac-nomina-box {
        background-color: #10b981;
        border-color: #10b981;
        color: #ffffff;
    }

    .vac-nomina-static {
        display: inline-flex;
        align-items: center;
        padding: 0.26rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        background-color: rgba(245, 158, 11, 0.1);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.28);
    }

    .vac-nomina-static.is-checked {
        background-color: rgba(16, 185, 129, 0.12);
        color: #047857;
        border-color: rgba(16, 185, 129, 0.3);
    }

    .th-sortable {
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        transition: color 0.15s ease;
    }

    .th-sortable:hover {
        color: var(--primary);
    }

    .sort-icon {
        font-size: 0.78rem;
        opacity: 0.55;
        margin-left: 3px;
    }

    .th-sortable.sort-active {
        color: var(--primary);
    }

    .th-sortable.sort-active .sort-icon {
        opacity: 1;
    }

    .btn-excel-export {
        background-color: #16a34a;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 0.48rem 0.9rem;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        white-space: nowrap;
        transition: background-color 0.15s ease;
    }

    .btn-excel-export:hover {
        background-color: #15803d;
    }
    .badge-ontime { background-color: rgba(22, 163, 74, 0.1); color: var(--activo); }
    .badge-falta { background-color: rgba(220, 38, 38, 0.1); color: var(--baja); }

    .btn-primary-action {
        background-color: var(--primary);
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.15rem;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
    .btn-primary-action:hover { background-color: var(--primary-hover); }

    .btn-action-approve {
        padding: 0.35rem 0.7rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        background-color: rgba(22, 163, 74, 0.1);
        color: var(--activo);
        border: 1px solid rgba(22, 163, 74, 0.25);
    }
    .btn-action-approve:hover { background-color: var(--activo); color: #ffffff; }

    .btn-action-delete {
        padding: 0.35rem 0.7rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        background-color: rgba(220, 38, 38, 0.08);
        color: var(--baja);
        border: 1px solid rgba(220, 38, 38, 0.2);
    }
    .btn-action-delete:hover { background-color: var(--baja); color: #ffffff; }

    .vac-notice-box {
        background-color: rgba(217, 119, 6, 0.08);
        border: 1px solid rgba(217, 119, 6, 0.25);
        color: #92400e;
        padding: 0.65rem 0.85rem;
        border-radius: 8px;
        font-size: 0.8rem;
        line-height: 1.35;
    }

    .vac-emp-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.5rem;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 0.7rem 0.85rem;
        text-align: center;
    }

    .vac-mini-label {
        display: block;
        font-size: 0.68rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        margin-bottom: 0.15rem;
    }

    /* Modales */
    .modal-overlay {
        position: fixed;
        inset: 0;
        background-color: rgba(0, 0, 0, 0.5);
        /* sin backdrop-filter (12-16): desenfocar páginas grandes hacía muy lentos los modales */
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }

    .modal-content {
        width: 100%;
        max-width: 480px;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-lg);
        overflow: hidden;
    }

    .modal-header {
        padding: 1.1rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .modal-header h4 { font-size: 1.05rem; font-weight: 700; }

    .btn-close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: var(--text-muted);
        cursor: pointer;
        line-height: 1;
    }

    .modal-body {
        padding: 1.15rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }

    .modal-desc { font-size: 0.85rem; color: var(--text-muted); }

    .form-group-modal {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .form-group-modal label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--text-muted);
    }

    .form-control-modal {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-family: inherit;
        font-size: 0.875rem;
        color: var(--text-main);
        outline: none;
    }

    .form-control-modal:focus { border-color: var(--primary); }

    .error-msg-modal {
        font-size: 0.76rem;
        color: var(--baja);
        font-weight: 500;
    }

    .modal-footer {
        padding: 0.95rem 1.25rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 0.65rem;
    }

    .btn-secondary {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-main);
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.825rem;
        font-weight: 600;
        cursor: pointer;
    }

    .btn-danger {
        background-color: var(--baja);
        color: #ffffff;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.825rem;
        font-weight: 600;
        cursor: pointer;
    }

    .hidden { display: none !important; }

    /* ===== Responsive Móvil (tarjetas y vista compacta) ===== */
    @media (max-width: 768px) {
        .vac-container { gap: 0.85rem; }
        .vac-header-card {
            padding: 1rem;
            flex-direction: column;
            align-items: stretch;
            gap: 0.85rem;
        }
        .vac-header-info { gap: 0.75rem; }
        .vac-header-info h3 { font-size: 1.05rem; }
        .vac-header-info p { font-size: 0.78rem; }
        .btn-new-vac {
            width: 100%;
            justify-content: center;
            padding: 0.65rem 1rem;
        }
        .vac-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.65rem;
        }
        .vac-kpi-card { padding: 0.8rem 0.9rem; }
        .vac-kpi-value { font-size: 1.35rem; }
        .vac-kpi-label { font-size: 0.68rem; }

        .vac-tabs {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            gap: 0.15rem;
        }
        .vac-tab-btn {
            white-space: nowrap;
            padding: 0.65rem 0.85rem;
            font-size: 0.8rem;
        }

        .vac-table-card { padding: 0.9rem; border-radius: 12px; }
        .vac-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0.65rem;
        }
        .vac-search-input { width: 100% !important; min-width: 0; }
        .vac-mini-select { width: 100%; min-width: 0; }
        .vac-emp-filters-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.5rem;
        }
        .vac-filter-group {
            overflow-x: auto;
            flex-wrap: nowrap;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 0.25rem;
        }
        .vac-filter-pill { white-space: nowrap; flex-shrink: 0; }
        .vac-pagination-bar {
            flex-direction: column;
            align-items: stretch;
            gap: 0.5rem;
            text-align: center;
        }
        .vac-pagination-bar > div { justify-content: center; }

        /* Tablas a tarjetas en móvil */
        #vacEmpleadosTable,
        #vacEmpleadosTable tbody,
        #vacacionesTable,
        #vacacionesTable tbody {
            display: block;
            width: 100%;
        }
        #vacEmpleadosTable thead,
        #vacacionesTable thead {
            display: none;
        }
        #vacEmpleadosTable tbody tr,
        #vacacionesTable tbody tr {
            display: block;
            background-color: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.85rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        #vacEmpleadosTable tbody tr td,
        #vacacionesTable tbody tr td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.35rem 0 !important;
            border-bottom: 1px dashed var(--border-color);
            white-space: normal !important;
            max-width: none !important;
            text-align: right !important;
            font-size: 0.82rem;
        }
        #vacEmpleadosTable tbody tr td:last-child,
        #vacacionesTable tbody tr td:last-child {
            border-bottom: none;
            padding-top: 0.6rem !important;
            justify-content: flex-end;
        }

        /* Tarjeta de Empleados (#vacEmpleadosTable) */
        /* Ocultar columnas redundantes en móvil (# EMP, Razón Social duplicada, Jornada) */
        #vacEmpleadosTable tbody tr td:nth-child(1),
        #vacEmpleadosTable tbody tr td:nth-child(4),
        #vacEmpleadosTable tbody tr td:nth-child(6) {
            display: none;
        }
        #vacEmpleadosTable tbody tr td:nth-child(2) {
            display: block;
            text-align: left !important;
            padding-top: 0 !important;
            padding-bottom: 0.55rem !important;
            border-bottom: 1px solid var(--border-color);
        }
        #vacEmpleadosTable tbody tr td:nth-child(3) {
            display: block;
            text-align: left !important;
        }
        #vacEmpleadosTable tbody tr td:nth-child(5)::before { content: "Ubicación"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #vacEmpleadosTable tbody tr td:nth-child(7)::before { content: "Iniciales"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #vacEmpleadosTable tbody tr td:nth-child(8)::before { content: "Disponibles"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #vacEmpleadosTable tbody tr td:nth-child(9) > div {
            width: 100%;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        /* Tarjeta de Solicitudes (#vacacionesTable) */
        #vacacionesTable tbody tr td:nth-child(1) {
            display: block;
            text-align: left !important;
            padding-top: 0 !important;
            padding-bottom: 0.55rem !important;
            border-bottom: 1px solid var(--border-color);
        }
        #vacacionesTable tbody tr td:nth-child(2)::before { content: "Ubicación"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #vacacionesTable tbody tr td:nth-child(3)::before { content: "Periodo"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #vacacionesTable tbody tr td:nth-child(4)::before { content: "Días / Saldo"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #vacacionesTable tbody tr td:nth-child(5)::before { content: "Concepto"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; flex-shrink: 0; }
        #vacacionesTable tbody tr td:nth-child(6)::before { content: "Solicitado por"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; flex-shrink: 0; }
        #vacacionesTable tbody tr td:nth-child(7) {
            display: block;
            text-align: left !important;
            padding: 0.55rem 0 !important;
        }
        #vacacionesTable tbody tr td:nth-child(8) {
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .vac-emp-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>
@endpush

@push('scripts')
<script>
    const EMPLEADOS_VAC = @json($empleadosActivos);
    const EMPLEADOS_MAP = {};
    EMPLEADOS_VAC.forEach(e => { EMPLEADOS_MAP[String(e.n_empleado)] = e; });

    let currentVacStatus = @json($kpis['pendientes'] > 0 ? 'PENDIENTE' : 'ALL');
    let empCurrentPage = 1;

    function irASolicitudesEmpleado(nEmpleado) {
        switchVacTab('vac-solicitudes-tab');
        setVacStatusFilter('PENDIENTE');
        const searchInput = document.getElementById('vacSearch');
        if (searchInput) {
            searchInput.value = `#${nEmpleado}`;
            applyVacFilter();
        }
    }

    function switchVacTab(tabId) {
        document.querySelectorAll('.vac-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.vac-tab-btn').forEach(b => {
            b.classList.toggle('active', b.getAttribute('data-tab') === tabId);
        });
        const target = document.getElementById(tabId);
        if (target) target.classList.add('active');

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);
    }

    function resetVacEmpFilters() {
        ['vacEmpSearch', 'vacEmpSucursalFilter', 'vacEmpDeptoFilter', 'vacEmpSubdeptoFilter', 'vacEmpPuestoFilter', 'vacEmpTipoPagoFilter'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        empCurrentPage = 1;
        applyEmpTableView();
    }

    function applyEmpTableView() {
        const search = (document.getElementById('vacEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('vacEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('vacEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('vacEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('vacEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('vacEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#vacEmpleadosTable tbody tr.vac-emp-row'));
        const infoEl = document.getElementById('vacEmpPageInfo');
        const prevBtn = document.getElementById('vacEmpPrevBtn');
        const nextBtn = document.getElementById('vacEmpNextBtn');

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

        const pageSizeVal = document.getElementById('vacEmpPageSize')?.value || '30';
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

    function setVacStatusFilter(status) {
        currentVacStatus = status;
        document.querySelectorAll('.vac-filter-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-status') === status);
        });
        applyVacFilter();
    }

    function applyVacFilter() {
        const search = (document.getElementById('vacSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#vacacionesTable tbody tr.vac-row');
        let visible = 0;

        rows.forEach(row => {
            const st = row.getAttribute('data-status') || '';
            const nom = row.getAttribute('data-nomina') || '0';
            let statusOk = false;
            if (currentVacStatus === 'ALL') {
                statusOk = true;
            } else if (currentVacStatus === 'PEND_NOMINA') {
                statusOk = (st === 'APROBADO' && nom === '0');
            } else {
                statusOk = (st === currentVacStatus);
            }
            const textOk = search === '' || (row.textContent || '').toLowerCase().includes(search);
            const show = statusOk && textOk;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        const emptyFiltered = document.getElementById('vac-empty-filtered');
        if (emptyFiltered && rows.length > 0) {
            emptyFiltered.classList.toggle('hidden', visible > 0);
        }
    }

    // --- MODAL HISTORIAL DE VACACIONES DEL EMPLEADO ---
    let currentHistEmpId = null;

    function escapeHtmlVac(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function openEmpHistorialModal(nEmpleado) {
        currentHistEmpId = nEmpleado;
        const modal = document.getElementById('empHistorialModal');
        const loader = document.getElementById('eh-loader');
        const tableWrap = document.getElementById('eh-table-wrap');
        const tbody = document.getElementById('eh-tbody');

        const empCache = EMPLEADOS_MAP[String(nEmpleado)];
        document.getElementById('eh-nombre').textContent = empCache
            ? `#${empCache.n_empleado} — ${empCache.nombre}`
            : `Empleado #${nEmpleado}`;
        document.getElementById('eh-meta').textContent = empCache
            ? `${empCache.puesto} · ${empCache.departamento} · ${empCache.sucursal}`
            : 'Cargando...';
        document.getElementById('eh-iniciales').textContent = empCache ? empCache.iniciales : '—';
        document.getElementById('eh-disponibles').textContent = empCache ? empCache.disponibles : '—';
        document.getElementById('eh-tomadas').textContent = '—';
        document.getElementById('eh-jefe').textContent = '—';

        tbody.innerHTML = '';
        tableWrap.classList.add('hidden');
        loader.textContent = 'Cargando historial de vacaciones...';
        loader.classList.remove('hidden');
        modal.classList.remove('hidden');

        try {
            const resp = await fetch(`/vacaciones/empleado/${nEmpleado}/historial`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) {
                throw new Error(data.error || 'No se pudo cargar el historial.');
            }

            const emp = data.empleado;
            document.getElementById('eh-nombre').textContent = `#${emp.n_empleado} — ${emp.nombre}`;
            document.getElementById('eh-meta').textContent = `${emp.puesto} · ${emp.departamento} · ${emp.sucursal}`;
            document.getElementById('eh-iniciales').textContent = emp.iniciales;
            document.getElementById('eh-tomadas').textContent = emp.total_tomadas_aprobadas;
            document.getElementById('eh-disponibles').textContent = emp.disponibles;
            document.getElementById('eh-jefe').textContent = emp.jefe_directo;

            const list = Array.isArray(data.historial) ? data.historial : [];
            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="no-records-row">Este empleado no tiene solicitudes ni registros de vacaciones todavía.</td></tr>`;
            } else {
                tbody.innerHTML = list.map(item => {
                    let estHtml = '';
                    if (item.estatus === 'APROBADO') {
                        estHtml = `<span class="status-badge badge-ontime">✓ Aprobado</span>`;
                        if (item.vobo_jefe_nombre) {
                            estHtml += `<div style="font-size:0.71rem;color:var(--text-muted);margin-top:2px;">1) Jefe: ${escapeHtmlVac(item.vobo_jefe_nombre)}</div>`;
                        }
                        if (item.revisado_nombre) {
                            estHtml += `<div style="font-size:0.71rem;color:var(--text-muted);">2) RH: ${escapeHtmlVac(item.revisado_nombre)}${item.fecha_revision ? ' · ' + escapeHtmlVac(item.fecha_revision) : ''}</div>`;
                        }
                    } else if (item.estatus === 'RECHAZADO') {
                        estHtml = `<span class="status-badge badge-falta">✕ Rechazado</span>`;
                        if (item.revisado_nombre) {
                            estHtml += `<div style="font-size:0.71rem;color:var(--text-muted);margin-top:2px;">Por ${escapeHtmlVac(item.revisado_nombre)}${item.fecha_revision ? ' · ' + escapeHtmlVac(item.fecha_revision) : ''}</div>`;
                        }
                        if (item.motivo_rechazo) {
                            estHtml += `<div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlVac(item.motivo_rechazo)}"</div>`;
                        }
                    } else {
                        estHtml = item.vobo_jefe_fecha
                            ? `<span class="status-badge badge-step2">✓ Jefe OK · ⏳ Esperando RH</span>`
                            : `<span class="status-badge badge-pending-req">⏳ Pendiente</span>`;
                    }

                    return `
                        <tr>
                            <td style="white-space: nowrap; font-weight: 600;">${escapeHtmlVac(item.fecha_inicial)} → ${escapeHtmlVac(item.fecha_final)}</td>
                            <td style="white-space: nowrap;"><span class="badge-dias">${item.tomadas} día(s)</span></td>
                            <td style="font-weight: 600; color: ${item.saldo < 0 ? 'var(--baja)' : 'var(--text-main)'};">${item.saldo}</td>
                            <td style="font-size: 0.81rem;">${escapeHtmlVac(item.concepto)}</td>
                            <td>${estHtml}</td>
                        </tr>
                    `;
                }).join('');
            }

            loader.classList.add('hidden');
            tableWrap.classList.remove('hidden');
        } catch (err) {
            loader.textContent = '⚠️ ' + (err.message || 'Error al cargar el historial.');
        }
    }

    function closeEmpHistorialModal() {
        document.getElementById('empHistorialModal').classList.add('hidden');
    }

    function solicitarDesdeHistorial() {
        const empId = currentHistEmpId;
        closeEmpHistorialModal();
        if (empId) openNewVacacionModal(empId);
    }

    function ajustarDiasDesdeHistorial() {
        const empId = currentHistEmpId;
        closeEmpHistorialModal();
        if (empId) openAjustarDiasModal(empId);
    }

    function openAjustarDiasModal(nEmp) {
        const emp = EMPLEADOS_MAP[String(nEmp)];
        if (!emp) return;
        document.getElementById('ad-n-emp').value = emp.n_empleado;
        document.getElementById('ad-emp-label').textContent = `#${emp.n_empleado} — ${emp.nombre} (${emp.sucursal})`;
        document.getElementById('ad-cur-ini').textContent = `${emp.iniciales} días`;
        document.getElementById('ad-cur-disp').textContent = `${emp.disponibles} días`;
        document.getElementById('ad-new-ini').value = emp.iniciales;
        document.getElementById('ad-new-disp').value = emp.disponibles;
        document.getElementById('ad-motivo').value = '';
        document.getElementById('ajustarDiasModal')?.classList.remove('hidden');
    }

    function closeAjustarDiasModal() {
        document.getElementById('ajustarDiasModal')?.classList.add('hidden');
    }

    async function submitAjustarDias(btnEl) {
        const nEmp = document.getElementById('ad-n-emp').value;
        const emp = EMPLEADOS_MAP[String(nEmp)];
        const iniNuevo = parseInt(document.getElementById('ad-new-ini').value, 10);
        const dispNuevo = parseInt(document.getElementById('ad-new-disp').value, 10);
        const motivo = document.getElementById('ad-motivo').value.trim();

        if (isNaN(iniNuevo) || iniNuevo < 0 || iniNuevo > 365) {
            Swal.fire({ icon: 'warning', title: 'Dato inválido', text: 'Los días iniciales deben estar entre 0 y 365.', confirmButtonText: 'Entendido' });
            return;
        }
        if (isNaN(dispNuevo) || dispNuevo < -365 || dispNuevo > 365) {
            Swal.fire({ icon: 'warning', title: 'Dato inválido', text: 'Los días disponibles deben estar entre -365 y 365.', confirmButtonText: 'Entendido' });
            return;
        }
        if (motivo.length < 4) {
            Swal.fire({ icon: 'warning', title: 'Falta motivo', text: 'Ingresa el motivo del ajuste (mínimo 4 caracteres).', confirmButtonText: 'Entendido' });
            return;
        }

        const c = await Swal.fire({
            icon: 'question',
            title: '¿Confirmar ajuste de días?',
            html: `Empleado <strong>#${escapeHtml(nEmp)} — ${escapeHtml(emp?.nombre || '')}</strong><br>` +
                  `Iniciales: <strong>${emp?.iniciales ?? 0}</strong> → <strong>${iniNuevo}</strong><br>` +
                  `Disponibles: <strong>${emp?.disponibles ?? 0}</strong> → <strong>${dispNuevo}</strong>`,
            showCancelButton: true,
            confirmButtonText: 'Sí, guardar ajuste',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b'
        });
        if (!c.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/vacaciones/empleado/${nEmp}/dias`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({
                    dias_iniciales: iniNuevo,
                    dias_disponibles: dispNuevo,
                    motivo
                })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) {
                const msg = data.error || (data.errors ? Object.values(data.errors).flat()[0] : null) || 'No se pudo guardar el ajuste.';
                throw new Error(msg);
            }

            closeAjustarDiasModal();
            await Swal.fire({ icon: 'success', title: 'Saldo actualizado', text: data.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    // --- MODAL NUEVA SOLICITUD ---
    function openNewVacacionModal(preselectEmp = null) {
        document.getElementById('nv-emp-filter').value = '';
        filterEmpDropdown();
        document.getElementById('nv-emp-select').value = preselectEmp ? String(preselectEmp) : '';
        document.getElementById('nv-fecha-inicial').value = @json($hoyMx);
        document.getElementById('nv-fecha-final').value = @json($hoyMx);
        document.getElementById('nv-tomadas').value = 1;
        document.getElementById('nv-concepto').value = 'Vacaciones tomadas';
        document.getElementById('nv-saldo-warning').classList.add('hidden');
        if (preselectEmp) {
            onEmpSelected();
        } else {
            document.getElementById('nv-emp-info').classList.add('hidden');
        }
        document.getElementById('newVacacionModal').classList.remove('hidden');
    }

    function closeNewVacacionModal() {
        document.getElementById('newVacacionModal').classList.add('hidden');
    }

    function filterEmpDropdown() {
        const q = (document.getElementById('nv-emp-filter')?.value || '').toLowerCase().trim();
        const select = document.getElementById('nv-emp-select');
        if (!select) return;
        const currentVal = select.value;

        select.innerHTML = '<option value="">-- Selecciona un empleado --</option>';
        EMPLEADOS_VAC.forEach(emp => {
            const label = `#${emp.n_empleado} — ${emp.nombre} (Disp: ${emp.disponibles} días)`;
            if (q === '' || label.toLowerCase().includes(q) || (emp.sucursal || '').toLowerCase().includes(q)) {
                const opt = document.createElement('option');
                opt.value = emp.n_empleado;
                opt.dataset.tipoPago = emp.tipo_pago || ''; // conservar tipo de pago para el aviso Quincenal/Semanal (el buscador recrea las opciones)
                opt.textContent = label;
                select.appendChild(opt);
            }
        });
        if (currentVal && Array.from(select.options).some(o => o.value === currentVal)) {
            select.value = currentVal;
        }
    }

    function onEmpSelected() {
        const nEmp = document.getElementById('nv-emp-select').value;
        const infoBox = document.getElementById('nv-emp-info');
        const emp = EMPLEADOS_MAP[String(nEmp)];

        if (!emp) {
            infoBox.classList.add('hidden');
            return;
        }

        document.getElementById('nv-info-iniciales').textContent = emp.iniciales;
        document.getElementById('nv-info-disponibles').textContent = emp.disponibles;
        document.getElementById('nv-info-jornada').textContent = emp.etiqueta_dias;
        infoBox.classList.remove('hidden');

        recalcVacationDays();
    }

    function recalcVacationDays() {
        const fi = document.getElementById('nv-fecha-inicial').value;
        const ff = document.getElementById('nv-fecha-final').value;
        const nEmp = document.getElementById('nv-emp-select').value;
        const emp = EMPLEADOS_MAP[String(nEmp)];
        const diasLaborales = emp && Array.isArray(emp.dias_laborales) ? emp.dias_laborales : [1, 2, 3, 4, 5, 6];

        if (fi && ff && ff >= fi) {
            const start = new Date(fi + 'T12:00:00');
            const end = new Date(ff + 'T12:00:00');
            let count = 0;
            let totalCal = 0;

            for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
                totalCal++;
                // JS getDay(): 0=Dom..6=Sab -> ISO: 1=Lun..7=Dom
                const isoDay = d.getDay() === 0 ? 7 : d.getDay();
                if (diasLaborales.includes(isoDay)) {
                    count++;
                }
            }

            document.getElementById('nv-tomadas').value = Math.max(1, count);
            const hint = document.getElementById('nv-calc-hint');
            if (hint) {
                const descansos = totalCal - count;
                hint.textContent = `Calculado automáticamente: ${count} día(s) laboral(es) de ${totalCal} calendario (${descansos} descanso(s) excluido(s)). Puedes editarlo manualmente.`;
            }
        }

        updateProjectedBalance();
    }

    function updateProjectedBalance() {
        const nEmp = document.getElementById('nv-emp-select').value;
        const emp = EMPLEADOS_MAP[String(nEmp)];
        const tomadas = parseInt(document.getElementById('nv-tomadas').value || '0', 10) || 0;
        const resEl = document.getElementById('nv-info-resultante');
        const warnEl = document.getElementById('nv-saldo-warning');

        if (!emp) {
            if (warnEl) warnEl.classList.add('hidden');
            return;
        }

        const resultante = emp.disponibles - tomadas;
        if (resEl) {
            resEl.textContent = resultante;
            resEl.style.color = resultante < 0 ? 'var(--baja)' : 'var(--activo)';
        }
        if (warnEl) {
            warnEl.classList.toggle('hidden', resultante >= 0);
        }
    }

    async function submitNewVacacion(btnEl) {
        const nEmpleado = document.getElementById('nv-emp-select').value;
        const fechaInicial = document.getElementById('nv-fecha-inicial').value;
        const fechaFinal = document.getElementById('nv-fecha-final').value;
        const tomadas = parseInt(document.getElementById('nv-tomadas').value || '0', 10);
        const concepto = document.getElementById('nv-concepto').value.trim();

        if (!nEmpleado) {
            Swal.fire({ icon: 'warning', title: 'Falta empleado', text: 'Selecciona un empleado para crear la solicitud.', confirmButtonText: 'Entendido' });
            return;
        }
        // Candado por tipo de pago (12-15): avisa y detiene si la persona es de otro grupo
        if (detenerPorTipoPago(document.getElementById('nv-emp-select').selectedOptions[0]?.dataset.tipoPago)) {
            return;
        }
        if (!fechaInicial || !fechaFinal || fechaFinal < fechaInicial) {
            Swal.fire({ icon: 'warning', title: 'Fechas inválidas', text: 'Verifica que la fecha final sea igual o posterior a la fecha inicial.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!tomadas || tomadas < 1) {
            Swal.fire({ icon: 'warning', title: 'Días inválidos', text: 'Los días a descontar deben ser al menos 1.', confirmButtonText: 'Entendido' });
            return;
        }
        if (concepto.length < 3) {
            Swal.fire({ icon: 'warning', title: 'Concepto requerido', text: 'Ingresa un concepto o motivo de al menos 3 caracteres.', confirmButtonText: 'Entendido' });
            return;
        }

        btnEl.disabled = true;
        const origText = btnEl.textContent;
        btnEl.textContent = 'Enviando...';

        try {
            const resp = await fetch(`{{ route('vacaciones.store') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    n_empleado: parseInt(nEmpleado, 10),
                    fecha_inicial: fechaInicial,
                    fecha_final: fechaFinal,
                    tomadas: tomadas,
                    concepto: concepto
                })
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                const msg = payload.error
                    || (payload.errors ? Object.values(payload.errors).flat()[0] : null)
                    || 'No se pudo enviar la solicitud.';
                throw new Error(msg);
            }

            closeNewVacacionModal();
            await Swal.fire({
                icon: 'success',
                title: 'Solicitud enviada',
                text: payload.message || 'Queda pendiente de visto bueno por RH o Admin.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'warning',
                title: 'No se pudo registrar',
                text: err.message || 'Error de conexión.',
                confirmButtonText: 'Entendido'
            });
            btnEl.disabled = false;
            btnEl.textContent = origText;
        }
    }

    // --- CHECK DE SUBIDA A NÓMINAS (SOLO EN APROBADAS) ---
    async function toggleVacNomina(id, checkboxEl) {
        const subido = Boolean(checkboxEl.checked);
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: subido ? '¿Confirmar subida a Nóminas?' : '¿Regresar a Pendiente de Nóminas?',
            text: subido
                ? 'Confirma que estas vacaciones ya fueron capturadas en el sistema de nóminas.'
                : 'Se marcarán nuevamente como pendientes de subir al sistema de nóminas.',
            showCancelButton: true,
            confirmButtonText: subido ? 'Sí, ya están en Nóminas' : 'Sí, marcar pendiente',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: subido ? '#10b981' : '#d97706',
            cancelButtonColor: '#64748b'
        });

        if (!confirmRes.isConfirmed) {
            checkboxEl.checked = !subido;
            return;
        }

        const wrap = document.getElementById(`nomina-wrap-${id}`);
        const row = document.getElementById(`vac-row-${id}`);
        checkboxEl.disabled = true;

        try {
            const resp = await fetch(`/vacaciones/${id}/nomina`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ subido })
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo actualizar el estatus de nóminas.');
            }

            if (wrap) {
                wrap.classList.toggle('is-checked', subido);
                const lbl = wrap.querySelector('.vac-nomina-label');
                if (lbl) lbl.textContent = subido ? 'En Nómina' : 'Pend. Nómina';
                wrap.title = subido
                    ? `Subido a nóminas por ${payload.nomina_nombre || 'Usuario'}${payload.nomina_fecha ? ' · ' + payload.nomina_fecha : ''}`
                    : 'Pendiente de subir al sistema de nóminas';
            }
            if (row) {
                row.setAttribute('data-nomina', subido ? '1' : '0');
            }

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: subido ? 'success' : 'info',
                title: payload.message || (subido ? 'Subido a nóminas' : 'Pendiente en nóminas'),
                showConfirmButton: false,
                timer: 2000
            });

            if (currentVacStatus === 'PEND_NOMINA') {
                applyVacFilter();
            }
        } catch (err) {
            checkboxEl.checked = !subido;
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'No se pudo actualizar el estatus de nóminas.',
                confirmButtonText: 'Entendido'
            });
        } finally {
            checkboxEl.disabled = false;
        }
    }

    // --- PASO 1: VOBO JEFE DIRECTO ---
    async function voboJefeVacacion(id, btnEl) {
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: '¿Dar visto bueno de Jefe Directo?',
            text: 'La solicitud pasará a Recursos Humanos para su aprobación final.',
            showCancelButton: true,
            confirmButtonText: 'Sí, dar VoBo',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b'
        });
        if (!confirmRes.isConfirmed) return;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Guardando...';
        }

        try {
            const resp = await fetch(`/vacaciones/${id}/vobo-jefe`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({})
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo registrar el visto bueno.');
            }

            await Swal.fire({
                icon: 'success',
                title: 'VoBo registrado',
                text: payload.message || 'Ahora queda pendiente de aprobación final de RH.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Error al registrar el visto bueno.',
                confirmButtonText: 'Entendido'
            });
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = '✓ Dar VoBo (Jefe)';
            }
        }
    }

    // --- PASO 2: APROBAR / RECHAZAR (RH / ADMIN) ---
    async function approveVacacion(id, btnEl) {
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: '¿Aprobar vacaciones?',
            text: 'Se descontarán los días del saldo disponible del empleado y se marcarán en la Matriz de Asistencia y el Diario.',
            showCancelButton: true,
            confirmButtonText: 'Sí, aprobar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b'
        });
        if (!confirmRes.isConfirmed) return;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Aprobando...';
        }

        try {
            const resp = await fetch(`/vacaciones/${id}/aprobar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({})
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo aprobar la solicitud.');
            }

            await Swal.fire({
                icon: 'success',
                title: 'Vacaciones aprobadas',
                text: payload.message || 'Aprobadas correctamente.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#16a34a'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Error al aprobar la solicitud.',
                confirmButtonText: 'Entendido'
            });
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Aprobar';
            }
        }
    }

    function openRejectVacModal(id) {
        document.getElementById('reject-vac-id').value = id;
        document.getElementById('reject-vac-reason').value = '';
        document.getElementById('reject-vac-error').classList.add('hidden');
        document.getElementById('rejectVacModal').classList.remove('hidden');
    }

    function closeRejectVacModal() {
        document.getElementById('rejectVacModal').classList.add('hidden');
    }

    async function submitRejectVac(btnEl) {
        const id = document.getElementById('reject-vac-id').value;
        const motivo = document.getElementById('reject-vac-reason').value.trim();
        const errEl = document.getElementById('reject-vac-error');

        if (motivo.length < 4) {
            errEl.classList.remove('hidden');
            return;
        }
        errEl.classList.add('hidden');

        btnEl.disabled = true;
        btnEl.textContent = 'Rechazando...';

        try {
            const resp = await fetch(`/vacaciones/${id}/rechazar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ motivo_rechazo: motivo })
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo rechazar la solicitud.');
            }

            closeRejectVacModal();
            await Swal.fire({
                icon: 'info',
                title: 'Solicitud rechazada',
                text: payload.message || 'El saldo del empleado no fue modificado.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Error al rechazar la solicitud.',
                confirmButtonText: 'Entendido'
            });
            btnEl.disabled = false;
            btnEl.textContent = 'Confirmar Rechazo';
        }
    }

    // --- ORDENAMIENTO ASC / DESC Y EXPORTAR A EXCEL ---
    let vacSolSortState = { key: null, dir: 'asc' };
    let vacEmpSortState = { col: null, dir: 'asc' };

    function sortVacSolicitudesTable(key, type, thEl) {
        const tbody = document.querySelector('#vacacionesTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.vac-row'));
        if (rows.length === 0) return;

        const dir = (vacSolSortState.key === key && vacSolSortState.dir === 'asc') ? 'desc' : 'asc';
        vacSolSortState = { key, dir };

        document.querySelectorAll('#vacacionesTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon');
            if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon');
            if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const attrName = `data-sort-${key}`;
        rows.sort((a, b) => {
            const va = (a.getAttribute(attrName) || '').trim();
            const vb = (b.getAttribute(attrName) || '').trim();
            let cmp = 0;
            if (type === 'num') {
                cmp = (parseFloat(va) || 0) - (parseFloat(vb) || 0);
            } else {
                cmp = va.localeCompare(vb, 'es', { sensitivity: 'base' });
            }
            return dir === 'asc' ? cmp : -cmp;
        });

        const emptyFiltered = document.getElementById('vac-empty-filtered');
        rows.forEach(r => tbody.insertBefore(r, emptyFiltered || null));
        applyVacFilter();
    }

    function sortVacEmpTable(colIdx, type, thEl) {
        const tbody = document.querySelector('#vacEmpleadosTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.vac-emp-row'));
        if (rows.length === 0) return;

        const dir = (vacEmpSortState.col === colIdx && vacEmpSortState.dir === 'asc') ? 'desc' : 'asc';
        vacEmpSortState = { col: colIdx, dir };

        document.querySelectorAll('#vacEmpleadosTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon');
            if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon');
            if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const attrMap = {
            0: 'data-emp',
            1: 'data-nombre',
            2: 'data-puesto',
            3: 'data-sucursal',
            4: 'data-jornada',
            5: 'data-iniciales',
            6: 'data-disponibles',
            7: 'data-razon'
        };
        const attrName = attrMap[colIdx];

        rows.sort((a, b) => {
            const va = (a.getAttribute(attrName) || '').trim();
            const vb = (b.getAttribute(attrName) || '').trim();
            let cmp = 0;
            if (type === 'num') {
                cmp = (parseFloat(va) || 0) - (parseFloat(vb) || 0);
            } else {
                cmp = va.localeCompare(vb, 'es', { sensitivity: 'base' });
            }
            return dir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(r => tbody.appendChild(r));
        empCurrentPage = 1;
        applyEmpTableView();
    }

    function downloadExcelHtmlTable(headers, dataRows, filename) {
        let html = '<table border="1"><thead><tr>';
        headers.forEach(h => {
            html += `<th style="background-color:#f1f5f9;font-weight:bold;">${escapeHtmlVac(h)}</th>`;
        });
        html += '</tr></thead><tbody>';
        dataRows.forEach(cols => {
            html += '<tr>';
            cols.forEach(val => {
                html += `<td>${escapeHtmlVac(val)}</td>`;
            });
            html += '</tr>';
        });
        html += '</tbody></table>';

        const url = 'data:application/vnd.ms-excel;charset=utf-8,\uFEFF' + encodeURIComponent(html);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function exportVacSolicitudesToExcel() {
        const rows = Array.from(document.querySelectorAll('#vacacionesTable tbody tr.vac-row'))
            .filter(r => r.style.display !== 'none');

        if (rows.length === 0) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay solicitudes visibles con el filtro actual para exportar.', confirmButtonText: 'Entendido' });
            return;
        }

        const headers = [
            '# EMP', 'Empleado', 'Puesto', 'Ubicación Física',
            'Fecha Inicial', 'Fecha Final', 'Días', 'Saldo',
            'Concepto', 'Solicitado Por', 'Estatus',
            'VoBo Jefe Directo', 'Revisión RH', 'Subido a Nóminas'
        ];

        const dataRows = rows.map(r => {
            const st = r.getAttribute('data-status') || '';
            const nom = r.getAttribute('data-nomina') === '1' ? 'Sí' : (st === 'APROBADO' ? 'Pendiente' : 'N/A');
            return [
                r.getAttribute('data-exp-emp') || '',
                r.getAttribute('data-exp-nombre') || '',
                r.getAttribute('data-exp-puesto') || '',
                r.getAttribute('data-exp-sucursal') || '',
                r.getAttribute('data-exp-fi') || '',
                r.getAttribute('data-exp-ff') || '',
                r.getAttribute('data-exp-dias') || '',
                r.getAttribute('data-exp-saldo') || '',
                r.getAttribute('data-exp-concepto') || '',
                r.getAttribute('data-exp-solicitante') || '',
                st,
                r.getAttribute('data-exp-vobo') || '',
                r.getAttribute('data-exp-rh') || '',
                nom
            ];
        });

        const hoy = @json($hoyMx);
        downloadExcelHtmlTable(headers, dataRows, `Solicitudes_Vacaciones_${hoy}.xls`);
    }

    function exportVacPersonalToExcel() {
        const search = (document.getElementById('vacEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('vacEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('vacEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('vacEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('vacEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('vacEmpTipoPagoFilter')?.value || '';

        const rows = Array.from(document.querySelectorAll('#vacEmpleadosTable tbody tr.vac-emp-row')).filter(row => {
            if (sucursal && row.getAttribute('data-sucursal') !== sucursal) return false;
            if (depto && row.getAttribute('data-departamento') !== depto) return false;
            if (subdepto && row.getAttribute('data-subdepartamento') !== subdepto) return false;
            if (puesto && row.getAttribute('data-puesto') !== puesto) return false;
            if (tipoPago && row.getAttribute('data-tipo-pago') !== tipoPago) return false;
            if (search && !(row.textContent || '').toLowerCase().includes(search)) return false;
            return true;
        });

        if (rows.length === 0) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay empleados visibles con los filtros actuales para exportar.', confirmButtonText: 'Entendido' });
            return;
        }

        const headers = [
            '# EMP', 'Nombre Completo', 'Razón Social', 'Puesto',
            'Departamento', 'Subdepartamento', 'Ubicación Física', 'Jornada',
            'Días Iniciales', 'Días Disponibles'
        ];

        const dataRows = rows.map(r => [
            r.getAttribute('data-emp') || '',
            r.getAttribute('data-nombre') || '',
            r.getAttribute('data-razon') || '',
            r.getAttribute('data-puesto') || '',
            r.getAttribute('data-departamento') || '',
            r.getAttribute('data-subdepartamento') || '',
            r.getAttribute('data-sucursal') || '',
            r.getAttribute('data-jornada') || '',
            r.getAttribute('data-iniciales') || '0',
            r.getAttribute('data-disponibles') || '0'
        ]);

        const hoy = @json($hoyMx);
        downloadExcelHtmlTable(headers, dataRows, `Saldos_Vacaciones_${hoy}.xls`);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        if (urlTab === 'vac-solicitudes-tab' || urlTab === 'vac-personal-tab') {
            switchVacTab(urlTab);
        }
        applyEmpTableView();
        applyVacFilter();
    });
</script>
@endpush
