@extends('layouts.app')

@section('title', 'Horas Extras')
@section('page_title', 'Control de Horas Extras')

@section('content')
<div class="he-container">
    <!-- Cabecera -->
    <div class="he-header-card">
        <div class="he-header-left">
            <div class="he-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
            </div>
            <div>
                <h1>Solicitudes y Control de Horas Extras</h1>
                <p>Registra horas extras laboradas y gestiona su visto bueno (Jefe Directo → RH). Al aprobarse se incluyen automáticamente en la exportación de Prenómina.</p>
                @if(!auth()->user()->veTodoElPersonal())
                    <span style="display: inline-block; margin-top: 0.4rem; font-size: 0.76rem; font-weight: 600; color: #0284c7; background: rgba(2, 132, 199, 0.1); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                        Mostrando únicamente personal a tu cargo ({{ $empleadosActivos->count() }} empleado(s))
                    </span>
                @endif
            </div>
        </div>
        @can('actions.horas_extras_solicitar')
            <button type="button" class="btn-primary-action" onclick="openNewHeModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Registrar Horas Extras
            </button>
        @endcan
    </div>

    <!-- Tarjetas KPI -->
    <div class="he-kpi-grid">
        <div class="he-kpi-card kpi-team" onclick="switchHeTab('he-personal-tab')">
            <span class="kpi-label">{{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Empleados a tu Cargo' }}</span>
            <strong class="kpi-value">{{ $empleadosActivos->count() }}</strong>
        </div>
        <div class="he-kpi-card kpi-pending" onclick="switchHeTab('he-solicitudes-tab'); setHeStatusFilter('PENDIENTE')">
            <span class="kpi-label">Pendientes de VoBo</span>
            <strong class="kpi-value">{{ $kpis['pendientes'] }}</strong>
        </div>
        <div class="he-kpi-card kpi-hours" onclick="switchHeTab('he-solicitudes-tab'); setHeStatusFilter('APROBADO')">
            <span class="kpi-label">Horas Aprobadas ({{ $mesActualNombre }})</span>
            <strong class="kpi-value">{{ rtrim(rtrim(number_format($kpis['horas_mes_total'], 2, '.', ''), '0'), '.') }} h</strong>
        </div>
        <div class="he-kpi-card kpi-amount" onclick="switchHeTab('he-solicitudes-tab'); setHeStatusFilter('APROBADO')">
            <span class="kpi-label">Importe Mes ({{ $mesActualNombre }})</span>
            <strong class="kpi-value">${{ number_format($kpis['importe_mes_total'], 2) }}</strong>
        </div>
        <div class="he-kpi-card kpi-approved" onclick="switchHeTab('he-solicitudes-tab'); setHeStatusFilter('APROBADO')">
            <span class="kpi-label">Aprobadas</span>
            <strong class="kpi-value">{{ $kpis['aprobadas'] }}</strong>
        </div>
        <div class="he-kpi-card kpi-rejected" onclick="switchHeTab('he-solicitudes-tab'); setHeStatusFilter('RECHAZADO')">
            <span class="kpi-label">Rechazadas</span>
            <strong class="kpi-value">{{ $kpis['rechazadas'] }}</strong>
        </div>
    </div>

    <!-- Pestañas -->
    <div class="he-tabs">
        <button type="button" class="he-tab-btn active" data-tab="he-personal-tab" onclick="switchHeTab('he-personal-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            {{ auth()->user()->veTodoElPersonal() ? 'Personal Activo' : 'Personal a tu Cargo' }}
            <span class="he-tab-count">{{ $empleadosActivos->count() }}</span>
        </button>
        <button type="button" class="he-tab-btn" data-tab="he-solicitudes-tab" onclick="switchHeTab('he-solicitudes-tab')">
            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            Bandeja de Solicitudes
            @if($kpis['pendientes'] > 0)
                <span class="he-tab-badge-pending">{{ $kpis['pendientes'] }}</span>
            @endif
        </button>
    </div>

    <!-- PESTAÑA 1: PERSONAL -->
    <div id="he-personal-tab" class="he-tab-panel active">
        <div class="table-container-card">
            <div class="table-header-toolbar">
                <div class="flex-between" style="margin-bottom: 0.75rem;">
                    <h3 class="table-toolbar-title">{{ auth()->user()->veTodoElPersonal() ? 'Listado de Empleados y Horas Extras del Mes' : 'Empleados a tu Cargo' }}</h3>
                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                        <div class="search-input-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input type="text" id="heEmpSearch" onkeyup="heEmpCurrentPage = 1; applyHeEmpTableView()" placeholder="Buscar por # EMP, nombre, puesto...">
                        </div>
                        <select id="heEmpPageSize" class="he-mini-select" onchange="heEmpCurrentPage = 1; applyHeEmpTableView()">
                            <option value="15">15</option>
                            <option value="30" selected>30</option>
                            <option value="100">100</option>
                            <option value="all">Todos</option>
                        </select>
                        <button type="button" class="btn-excel-export" onclick="exportHePersonalToExcel()">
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
                        <select id="heEmpSucursalFilter" class="he-mini-select" onchange="heEmpCurrentPage = 1; applyHeEmpTableView()">
                            <option value="">Ubicación Física: Todas</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}">{{ $suc }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select id="heEmpDeptoFilter" class="he-mini-select" onchange="heEmpCurrentPage = 1; applyHeEmpTableView()">
                        <option value="">Departamento: Todos</option>
                        @foreach($departamentosList as $dep)
                            <option value="{{ $dep }}">{{ $dep }}</option>
                        @endforeach
                    </select>
                    <select id="heEmpSubdeptoFilter" class="he-mini-select" onchange="heEmpCurrentPage = 1; applyHeEmpTableView()">
                        <option value="">Subdepartamento: Todos</option>
                        @foreach($subdepartamentosList as $sub)
                            <option value="{{ $sub }}">{{ $sub }}</option>
                        @endforeach
                    </select>
                    <select id="heEmpPuestoFilter" class="he-mini-select" onchange="heEmpCurrentPage = 1; applyHeEmpTableView()">
                        <option value="">Puesto: Todos</option>
                        @foreach($puestosList as $pue)
                            <option value="{{ $pue }}">{{ $pue }}</option>
                        @endforeach
                    </select>
                    @if($tiposPagoList->count() > 0)
                        <select id="heEmpTipoPagoFilter" class="he-mini-select" onchange="heEmpCurrentPage = 1; applyHeEmpTableView()">
                            <option value="">Tipo de Pago: Todos</option>
                            @foreach($tiposPagoList as $tp)
                                <option value="{{ $tp }}">{{ $tp }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button type="button" class="btn-secondary" style="padding: 0.42rem 0.75rem; font-size: 0.78rem;" onclick="resetHeEmpFilters()">
                        Limpiar filtros
                    </button>
                </div>
            </div>

            <div class="he-pagination-bar">
                <span id="heEmpPageInfo">—</span>
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn-secondary" id="heEmpPrevBtn" onclick="heEmpCurrentPage--; applyHeEmpTableView()">« Anterior</button>
                    <button type="button" class="btn-secondary" id="heEmpNextBtn" onclick="heEmpCurrentPage++; applyHeEmpTableView()">Siguiente »</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="heEmpleadosTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortHeEmpTable(0, 'num', this)"># EMP <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeEmpTable(1, 'text', this)">Nombre Completo <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeEmpTable(2, 'text', this)">Puesto / Departamento <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeEmpTable(3, 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeEmpTable(4, 'text', this)">Tipo Pago <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" style="text-align: center;" onclick="sortHeEmpTable(5, 'num', this)">Horas Mes <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" style="text-align: right;" onclick="sortHeEmpTable(6, 'num', this)">Importe Mes <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($empleadosActivos as $emp)
                            <tr class="he-emp-row"
                                data-emp="{{ $emp['n_empleado'] }}"
                                data-nombre="{{ $emp['nombre'] }}"
                                data-razon="{{ $emp['razon_social'] }}"
                                data-sucursal="{{ $emp['sucursal'] }}"
                                data-departamento="{{ $emp['departamento'] }}"
                                data-subdepartamento="{{ $emp['subdepartamento'] }}"
                                data-puesto="{{ $emp['puesto'] }}"
                                data-tipo-pago="{{ $emp['tipo_pago'] }}"
                                data-horas-mes="{{ $emp['horas_mes'] }}"
                                data-importe-mes="{{ $emp['importe_mes'] }}"
                                onclick="openHeEmpHistorialModal({{ $emp['n_empleado'] }})"
                                style="cursor: pointer;"
                                title="Clic para ver historial de horas extras de {{ $emp['nombre'] }}">
                                <td class="font-semibold">{{ $emp['n_empleado'] }}</td>
                                <td>
                                    <div class="font-semibold" style="color: var(--primary); display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                                        <span>{{ $emp['nombre'] }}</span>
                                        @include('partials.badge-tipo-pago', ['tipo' => $emp['tipo_pago'] ?? null])
                                        @if(($emp['pendientes_jefe'] ?? 0) > 0)
                                            <span class="badge-emp-pend-jefe"
                                                  onclick="event.stopPropagation(); irASolicitudesHeEmpleado('{{ $emp['n_empleado'] }}')"
                                                  title="Pendiente de visto bueno del Jefe Directo (clic para revisar)">
                                                ⏳ Pend. Jefe{{ $emp['pendientes_jefe'] > 1 ? ' (' . $emp['pendientes_jefe'] . ')' : '' }}
                                            </span>
                                        @endif
                                        @if(($emp['pendientes_rh'] ?? 0) > 0)
                                            <span class="badge-emp-pend-rh"
                                                  onclick="event.stopPropagation(); irASolicitudesHeEmpleado('{{ $emp['n_empleado'] }}')"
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
                                <td style="white-space: nowrap; font-weight: 600;">{{ $emp['sucursal'] }}</td>
                                <td style="white-space: nowrap;">
                                    <span class="badge-pago">{{ $emp['tipo_pago'] }}</span>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <span class="badge-horas-mes {{ $emp['horas_mes'] > 0 ? 'has-hours' : '' }}">
                                        {{ rtrim(rtrim(number_format($emp['horas_mes'], 2, '.', ''), '0'), '.') }} h
                                    </span>
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-weight: 700; color: {{ $emp['importe_mes'] > 0 ? '#0f766e' : 'var(--text-muted)' }};">
                                    ${{ number_format($emp['importe_mes'], 2) }}
                                </td>
                                <td style="white-space: nowrap;">
                                    @can('actions.horas_extras_solicitar')
                                        <button type="button" class="btn-solicitar-row" onclick="event.stopPropagation(); openNewHeModal({{ $emp['n_empleado'] }})">
                                            + Registrar
                                        </button>
                                    @else
                                        <span style="color: var(--text-muted);">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="no-records-row">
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
    <div id="he-solicitudes-tab" class="he-tab-panel">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Bandeja de Solicitudes</h3>
                    <button type="button" class="he-filter-pill {{ $kpis['pendientes'] > 0 ? 'active' : '' }}" data-status="PENDIENTE" onclick="setHeStatusFilter('PENDIENTE')">
                        Pendientes ({{ $kpis['pendientes'] }})
                    </button>
                    <button type="button" class="he-filter-pill" data-status="APROBADO" onclick="setHeStatusFilter('APROBADO')">
                        Aprobadas
                    </button>
                    <button type="button" class="he-filter-pill" data-status="PEND_NOMINA" onclick="setHeStatusFilter('PEND_NOMINA')">
                        Pend. Nómina ({{ $kpis['pendientes_nomina'] ?? 0 }})
                    </button>
                    <button type="button" class="he-filter-pill" data-status="RECHAZADO" onclick="setHeStatusFilter('RECHAZADO')">
                        Rechazadas
                    </button>
                    <button type="button" class="he-filter-pill {{ $kpis['pendientes'] === 0 ? 'active' : '' }}" data-status="ALL" onclick="setHeStatusFilter('ALL')">
                        Todas
                    </button>
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="search-input-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="heSearch" onkeyup="applyHeFilter()" placeholder="Buscar empleado, ubicación, motivo...">
                    </div>
                    <button type="button" class="btn-excel-export" onclick="exportHeSolicitudesToExcel()">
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
                <table class="premium-table" id="horasExtrasTable">
                    <thead>
                        <tr>
                            <th class="th-sortable" onclick="sortHeSolicitudesTable('empleado', 'text', this)">Empleado <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeSolicitudesTable('ubicacion', 'text', this)">Ubicación Física <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeSolicitudesTable('fecha', 'text', this)">Fecha <span class="sort-icon">⇅</span></th>
                            <th class="th-sortable" onclick="sortHeSolicitudesTable('horas', 'num', this)">Horas / Importe <span class="sort-icon">⇅</span></th>
                            <th>Motivo</th>
                            <th class="th-sortable" onclick="sortHeSolicitudesTable('estatus', 'text', this)">Estatus / Revisión <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($solicitudes as $he)
                            @php
                                $est = strtoupper((string) ($he->Estatus ?: 'PENDIENTE'));
                                $solicitanteNombre = $he->Solicitado_Nombre ?: ($he->solicitanteUsuario?->Nombre ?: ($he->solicitanteUsuario?->Username ?: 'Usuario'));
                                $fechaFmt = $he->Fecha ? \Carbon\Carbon::parse($he->Fecha)->format('d/m/Y') : '—';
                                $horasFmt = rtrim(rtrim(number_format((float) $he->Horas, 2, '.', ''), '0'), '.');

                                $jefeDirectoId = $he->personal?->laboral?->Jefe_Directo_ID ? (int) $he->personal->laboral->Jefe_Directo_ID : null;
                                $jefeDirectoNombre = $he->personal?->laboral?->jefeDirecto?->Nombre ?: null;
                                $faltaVoBoJefe = ($est === 'PENDIENTE' && $jefeDirectoId !== null && $he->VoBo_Jefe_Fecha === null);
                                $soySuJefe = ($jefeDirectoId !== null && (int) auth()->user()->ID === $jefeDirectoId);
                                $puedeAprobarRh = auth()->user()->can('actions.horas_extras_aprobar');
                                $puedeNomina = $puedeAprobarRh || in_array(auth()->user()->Rol, ['Admin', 'RH', 'Nominas'], true);
                                $subidoNomina = (bool) ($he->Subido_Nomina ?? false);

                                // Stepper 3 nodos
                                $rechazadoEnJefe = ($est === 'RECHAZADO' && $jefeDirectoId !== null && $he->VoBo_Jefe_Fecha === null);
                                $s1Class = 'step-done';
                                $s1Sub   = $solicitanteNombre;
                                $s1Date  = $he->Fecha_Solicitud ? $he->Fecha_Solicitud->format('d/m H:i') : '';

                                if ($rechazadoEnJefe) {
                                    $s2Class = 'step-rejected'; $s2Title = 'Rechazado';
                                    $s2Sub = $he->Revisado_Nombre ?: ($jefeDirectoNombre ?: 'Jefe');
                                    $s2Date = $he->Fecha_Revision ? $he->Fecha_Revision->format('d/m H:i') : '';
                                } elseif ($he->VoBo_Jefe_Fecha !== null) {
                                    $s2Class = 'step-done'; $s2Title = 'Jefe OK';
                                    $s2Sub = $he->VoBo_Jefe_Nombre ?: 'Jefe Directo';
                                    $s2Date = $he->VoBo_Jefe_Fecha->format('d/m H:i');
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
                                    $s3Sub = $he->Revisado_Nombre ?: 'RH / Admin';
                                    $s3Date = $he->Fecha_Revision ? $he->Fecha_Revision->format('d/m H:i') : '';
                                } elseif ($est === 'RECHAZADO' && !$rechazadoEnJefe) {
                                    $s3Class = 'step-rejected'; $s3Title = 'Rechazado';
                                    $s3Sub = $he->Revisado_Nombre ?: 'RH / Admin';
                                    $s3Date = $he->Fecha_Revision ? $he->Fecha_Revision->format('d/m H:i') : '';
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
                            <tr class="he-row"
                                data-status="{{ $est }}"
                                data-nomina="{{ $subidoNomina ? '1' : '0' }}"
                                data-sort-empleado="{{ $he->personal->Nombre_Completo ?? 'Empleado #' . $he->N_Empleado }}"
                                data-sort-ubicacion="{{ $he->personal->laboral->Fisica ?? '—' }}"
                                data-sort-fecha="{{ $he->Fecha }}"
                                data-sort-horas="{{ (float) $he->Horas }}"
                                data-sort-estatus="{{ $est }}"
                                data-exp-emp="{{ $he->N_Empleado }}"
                                data-exp-nombre="{{ $he->personal->Nombre_Completo ?? 'Empleado #' . $he->N_Empleado }}"
                                data-exp-puesto="{{ $he->personal->laboral->puesto->Nombre_Puesto ?? '—' }}"
                                data-exp-ubicacion="{{ $he->personal->laboral->Fisica ?? '—' }}"
                                data-exp-fecha="{{ $fechaFmt }}"
                                data-exp-horas="{{ $horasFmt }}"
                                data-exp-costo="{{ number_format((float) $he->Costo_Hora, 2, '.', '') }}"
                                data-exp-importe="{{ number_format((float) $he->Importe, 2, '.', '') }}"
                                data-exp-motivo="{{ $he->Motivo ?: '' }}"
                                data-exp-solicitante="{{ $solicitanteNombre }}"
                                data-exp-vobo="{{ $he->VoBo_Jefe_Nombre ? $he->VoBo_Jefe_Nombre . ($he->VoBo_Jefe_Fecha ? ' (' . $he->VoBo_Jefe_Fecha->format('d/m/Y H:i') . ')' : '') : ($jefeDirectoId === null ? 'Sin Jefe (Directo a RH)' : 'Pendiente') }}"
                                data-exp-rh="{{ $he->Revisado_Nombre ? $he->Revisado_Nombre . ($he->Fecha_Revision ? ' (' . $he->Fecha_Revision->format('d/m/Y H:i') . ')' : '') : 'Pendiente' }}"
                                id="he-row-{{ $he->id }}">
                                <td>
                                    <div class="font-semibold">
                                        #{{ $he->N_Empleado }} — {{ $he->personal->Nombre_Completo ?? 'Empleado #' . $he->N_Empleado }}
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $he->personal->laboral->puesto->Nombre_Puesto ?? '—' }}
                                    </div>
                                </td>
                                <td style="white-space: nowrap; font-weight: 600;">
                                    {{ $he->personal->laboral->Fisica ?? '—' }}
                                </td>
                                <td style="white-space: nowrap; font-weight: 600;">
                                    {{ $fechaFmt }}
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                                        <span class="badge-horas">{{ $horasFmt }} hrs</span>
                                        <strong style="color: #0f766e;">${{ number_format((float) $he->Importe, 2) }}</strong>
                                    </div>
                                    <div style="font-size: 0.71rem; color: var(--text-muted); margin-top: 2px;">
                                        ${{ number_format((float) $he->Costo_Hora, 2) }} / hora
                                    </div>
                                </td>
                                <td style="max-width: 220px;">
                                    <div style="font-size: 0.8rem; color: var(--text-main); line-height: 1.35;">
                                        {{ $he->Motivo ?: '—' }}
                                    </div>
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
                                    @if($est === 'RECHAZADO' && $he->Motivo_Rechazo)
                                        <div style="font-size: 0.72rem; color: var(--baja); margin-top: 0.35rem; font-style: italic; text-align: center;">
                                            "{{ $he->Motivo_Rechazo }}"
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    @if($est === 'PENDIENTE')
                                        @if($faltaVoBoJefe)
                                            <div class="vac-actions-wrap">
                                                @if($soySuJefe)
                                                    <button type="button" class="vac-act-btn vac-act-vobo" onclick="voboJefeHe({{ $he->id }}, this)">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"/></svg>
                                                        <span>VoBo Jefe</span>
                                                    </button>
                                                    <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectHeModal({{ $he->id }})" title="Rechazar solicitud">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                    </button>
                                                @elseif($puedeAprobarRh)
                                                    <span class="vac-wait-chip">Falta VoBo Jefe</span>
                                                    <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectHeModal({{ $he->id }})" title="Rechazar solicitud">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="4" x2="12" y2="12"/><line x1="12" y1="4" x2="4" y2="12"/></svg>
                                                    </button>
                                                @else
                                                    <span class="vac-wait-chip">En espera de Jefe</span>
                                                @endif
                                            </div>
                                        @else
                                            @if($puedeAprobarRh)
                                                <div class="vac-actions-wrap">
                                                    <button type="button" class="vac-act-btn vac-act-approve" onclick="approveHe({{ $he->id }}, this)">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 8.5 6.5 12 13 4.5"/></svg>
                                                        <span>Aprobar</span>
                                                    </button>
                                                    <button type="button" class="vac-act-icon vac-act-reject" onclick="openRejectHeModal({{ $he->id }})" title="Rechazar solicitud">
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
                                                ? 'Subidas a nóminas por ' . ($he->Nomina_Nombre ?: 'Usuario') . ($he->Nomina_Fecha ? ' · ' . $he->Nomina_Fecha->format('d/m/Y H:i') : '')
                                                : 'Pendiente de subir al sistema de nóminas';
                                        @endphp
                                        @if($puedeNomina)
                                            <label class="vac-nomina-check {{ $subidoNomina ? 'is-checked' : '' }}" id="he-nomina-wrap-{{ $he->id }}" title="{{ $nominaTip }}">
                                                <input type="checkbox"
                                                       {{ $subidoNomina ? 'checked' : '' }}
                                                       onchange="toggleHeNomina({{ $he->id }}, this)">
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
                            <tr>
                                <td colspan="7" class="no-records-row">No hay solicitudes de horas extras registradas.</td>
                            </tr>
                        @endforelse
                        <tr id="he-empty-filtered" class="hidden">
                            <td colspan="7" class="no-records-row">No hay solicitudes que coincidan con el filtro seleccionado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('actions.horas_extras_solicitar')
<!-- MODAL: NUEVA SOLICITUD DE HORAS EXTRAS -->
<div id="newHeModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4>Registrar Solicitud de Horas Extras</h4>
            <button type="button" class="btn-close-modal" onclick="closeNewHeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="he-notice-box">
                Flujo de aprobación: <strong>1) VoBo del Jefe Directo</strong> → <strong>2) Aprobación final de RH/Admin</strong>. Al aprobarse se reflejan automáticamente en la Prenómina.
            </div>

            <div class="form-group-modal">
                <label for="nhe-emp-filter">Buscar y Seleccionar Empleado:</label>
                <input type="text" id="nhe-emp-filter" class="form-control-modal" placeholder="Escribe # EMP o nombre para filtrar..." oninput="filterHeEmpDropdown()">
                <select id="nhe-emp-select" data-tipo-pago-check class="form-control-modal" style="margin-top: 0.35rem;">
                    <option value="">-- Selecciona un empleado --</option>
                    @foreach($empleadosActivos as $emp)
                        <option value="{{ $emp['n_empleado'] }}" data-tipo-pago="{{ $emp['tipo_pago'] }}">
                            #{{ $emp['n_empleado'] }} — {{ $emp['nombre'] }} ({{ $emp['sucursal'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.75rem;">
                <div class="form-group-modal">
                    <label for="nhe-fecha">Fecha:</label>
                    <input type="date" id="nhe-fecha" class="form-control-modal">
                </div>
                <div class="form-group-modal">
                    <label for="nhe-horas">Horas:</label>
                    <input type="number" id="nhe-horas" class="form-control-modal" min="0.5" max="24" step="0.5" value="2" oninput="recalcHeImporte()">
                </div>
                <div class="form-group-modal">
                    <label for="nhe-costo">Costo / Hora ($):</label>
                    <input type="number" id="nhe-costo" class="form-control-modal" min="0" max="10000" step="0.5" value="50" oninput="recalcHeImporte()">
                </div>
            </div>

            <div class="he-importe-preview">
                <span>Importe estimado a pagar:</span>
                <strong id="nhe-importe-total">$100.00</strong>
            </div>

            <div class="form-group-modal">
                <label for="nhe-motivo">Motivo / Actividad realizada (obligatorio):</label>
                <textarea id="nhe-motivo" rows="3" class="form-control-modal" placeholder="Ej. Inventario mensual, descarga urgente de proveedor, cierre de pedidos..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeNewHeModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitNewHe(this)">
                Enviar Solicitud
            </button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: HISTORIAL DE HORAS EXTRAS DEL EMPLEADO -->
<div id="heEmpHistorialModal" class="modal-overlay hidden" onclick="if (event.target === this) closeHeEmpHistorialModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 820px; max-height: 88vh; display: flex; flex-direction: column;">
        <div class="modal-header">
            <div>
                <h4 id="heh-nombre">Historial de Horas Extras</h4>
                <div id="heh-meta" style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.15rem;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeHeEmpHistorialModal()">&times;</button>
        </div>
        <div class="modal-body" style="overflow-y: auto;">
            <div class="he-emp-summary">
                <div>
                    <span class="he-mini-label">Registros</span>
                    <strong id="heh-registros">0</strong>
                </div>
                <div>
                    <span class="he-mini-label">Horas Aprobadas</span>
                    <strong id="heh-horas" style="color: #0284c7;">0 h</strong>
                </div>
                <div>
                    <span class="he-mini-label">Importe Aprobado</span>
                    <strong id="heh-importe" style="color: #0f766e;">$0.00</strong>
                </div>
                <div>
                    <span class="he-mini-label">Jefe Directo</span>
                    <strong id="heh-jefe" style="font-size: 0.82rem;">—</strong>
                </div>
            </div>

            <div id="heh-loader" style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.88rem;">
                Cargando historial de horas extras...
            </div>

            <div id="heh-table-wrap" class="table-responsive hidden" style="border: 1px solid var(--border-color); border-radius: 10px;">
                <table class="premium-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Horas / Importe</th>
                            <th>Motivo</th>
                            <th>Estatus / Revisión</th>
                        </tr>
                    </thead>
                    <tbody id="heh-tbody"></tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <div>
                @can('actions.horas_extras_solicitar')
                    <button type="button" class="btn-primary-action" onclick="registrarHeDesdeHistorial()" style="padding: 0.48rem 0.95rem; font-size: 0.82rem;">
                        + Registrar Horas Extras
                    </button>
                @endcan
            </div>
            <button type="button" class="btn-secondary" onclick="closeHeEmpHistorialModal()">Cerrar</button>
        </div>
    </div>
</div>

<!-- MODAL: RECHAZAR HORAS EXTRAS -->
<div id="rejectHeModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Rechazar Solicitud de Horas Extras</h4>
            <button type="button" class="btn-close-modal" onclick="closeRejectHeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Indica el motivo del rechazo. Estas horas extras no se incluirán en la Prenómina.</p>
            <input type="hidden" id="reject-he-id">
            <div class="form-group-modal">
                <label for="reject-he-reason">Motivo de rechazo (obligatorio):</label>
                <textarea id="reject-he-reason" rows="3" class="form-control-modal" placeholder="Ej. No fueron autorizadas previamente o no coinciden con las checadas..."></textarea>
                <span class="error-msg-modal hidden" id="reject-he-error">El motivo debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeRejectHeModal()">Cancelar</button>
            <button type="button" class="btn-danger" onclick="submitRejectHe(this)">Confirmar Rechazo</button>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .he-container { display: flex; flex-direction: column; gap: 1.25rem; }

    .he-header-card {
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

    .he-header-left { display: flex; align-items: center; gap: 1.15rem; max-width: 780px; }

    .he-icon-box {
        width: 54px;
        height: 54px;
        border-radius: 12px;
        background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .he-header-left h1 { font-size: 1.35rem; font-weight: 700; margin-bottom: 0.2rem; }
    .he-header-left p { font-size: 0.86rem; color: var(--text-muted); }

    .he-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
        gap: 1rem;
    }

    .he-kpi-card {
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
    .he-kpi-card:hover { transform: translateY(-2px); border-color: var(--primary); }
    .kpi-label { font-size: 0.72rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; }
    .kpi-value { font-size: 1.5rem; font-weight: 800; line-height: 1.1; }
    .kpi-team .kpi-value { color: #0f172a; }
    .kpi-pending .kpi-value { color: #d97706; }
    .kpi-hours .kpi-value { color: #0284c7; }
    .kpi-amount .kpi-value { color: #0f766e; }
    .kpi-approved .kpi-value { color: #16a34a; }
    .kpi-rejected .kpi-value { color: #dc2626; }

    .he-tabs { display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1px; }
    .he-tab-btn {
        background: none; border: none; padding: 0.8rem 1.15rem; font-size: 0.9rem; font-weight: 600;
        color: var(--text-muted); cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;
        border-bottom: 2px solid transparent;
    }
    .he-tab-btn:hover, .he-tab-btn.active { color: var(--primary); }
    .he-tab-btn.active { border-bottom-color: var(--primary); }
    .he-tab-count {
        font-size: 0.72rem; font-weight: 700; padding: 0.1rem 0.5rem;
        border-radius: 9999px; background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
    }
    .he-tab-badge-pending {
        display: inline-flex; align-items: center; justify-content: center; min-width: 20px; height: 20px; padding: 0 6px;
        border-radius: 9999px; background-color: #f59e0b; color: #ffffff; font-size: 0.72rem; font-weight: 700;
    }
    .he-tab-panel { display: none; }
    .he-tab-panel.active { display: block; }

    .table-container-card {
        background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden;
    }
    .table-header-toolbar { padding: 1.15rem 1.25rem; border-bottom: 1px solid var(--border-color); }
    .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
    .table-toolbar-title { font-size: 1.02rem; font-weight: 700; }

    .he-mini-select {
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 8px;
        padding: 0.45rem 0.65rem; font-size: 0.82rem; color: var(--text-main); outline: none;
    }
    .he-pagination-bar {
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;
        padding: 0.7rem 1.25rem; border-bottom: 1px solid var(--border-color); font-size: 0.8rem; color: var(--text-muted);
    }
    .he-pagination-bar .btn-secondary:disabled { opacity: 0.45; cursor: not-allowed; }

    .he-filter-pill {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.3rem 0.78rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;
    }
    .he-filter-pill:hover { border-color: var(--primary); color: var(--primary); }
    .he-filter-pill.active { background-color: var(--primary); border-color: var(--primary); color: #ffffff; }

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

    .badge-pago {
        display: inline-flex; padding: 0.16rem 0.5rem; border-radius: 6px; font-size: 0.72rem; font-weight: 600;
        background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color);
    }
    .badge-horas {
        display: inline-flex; padding: 0.18rem 0.52rem; border-radius: 6px;
        font-size: 0.76rem; font-weight: 700; background-color: rgba(2, 132, 199, 0.1); color: #0284c7;
        border: 1px solid rgba(2, 132, 199, 0.25);
    }
    .badge-horas-mes {
        display: inline-flex; padding: 0.22rem 0.6rem; border-radius: 9999px; font-size: 0.76rem; font-weight: 700;
        background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color);
    }
    .badge-horas-mes.has-hours { background-color: rgba(2, 132, 199, 0.12); color: #0284c7; border-color: rgba(2, 132, 199, 0.25); }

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
        background-color: rgba(2, 132, 199, 0.1); color: #0284c7; border: 1px solid rgba(2, 132, 199, 0.28);
        border-radius: 7px; padding: 0.35rem 0.75rem; font-size: 0.76rem; font-weight: 600; cursor: pointer;
    }
    .btn-solicitar-row:hover { background-color: #0284c7; color: #ffffff; }

    /* Stepper horizontal minimalista (idéntico a Vacaciones e Incapacidades) */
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

    .he-notice-box {
        background-color: rgba(2, 132, 199, 0.08); border: 1px solid rgba(2, 132, 199, 0.25); color: #075985;
        padding: 0.65rem 0.85rem; border-radius: 8px; font-size: 0.8rem; line-height: 1.35;
    }
    .he-importe-preview {
        display: flex; align-items: center; justify-content: space-between;
        background-color: rgba(15, 118, 110, 0.08); border: 1px solid rgba(15, 118, 110, 0.25);
        border-radius: 10px; padding: 0.65rem 0.9rem; font-size: 0.84rem; color: #0f766e;
    }
    .he-importe-preview strong { font-size: 1.15rem; font-weight: 800; }

    .he-emp-summary {
        display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem;
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 10px;
        padding: 0.7rem 0.85rem; text-align: center;
    }
    .he-mini-label { display: block; font-size: 0.68rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.15rem; }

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

    /* ===== RESPONSIVE MÓVIL (TARJETAS) ===== */
    @media (max-width: 768px) {
        .he-header-card { padding: 1rem; flex-direction: column; align-items: stretch; }
        .he-header-left { gap: 0.75rem; }
        .he-icon-box { width: 42px; height: 42px; }
        .he-header-left h1 { font-size: 1.1rem; }
        .he-header-card .btn-primary-action { width: 100%; justify-content: center; }

        .he-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; }
        .he-kpi-card { padding: 0.8rem 0.9rem; }
        .kpi-value { font-size: 1.25rem; }

        .he-tabs { overflow-x: auto; -webkit-overflow-scrolling: touch; gap: 0.25rem; }
        .he-tab-btn { padding: 0.65rem 0.85rem; font-size: 0.82rem; white-space: nowrap; }

        .table-header-toolbar { padding: 0.85rem; }
        .search-input-box { max-width: 100%; width: 100%; }
        .he-mini-select { flex: 1 1 46%; min-width: 135px; }
        .he-pagination-bar { padding: 0.6rem 0.85rem; font-size: 0.75rem; }

        /* Convertir tablas a tarjetas limpias */
        #heEmpleadosTable, #heEmpleadosTable tbody,
        #horasExtrasTable, #horasExtrasTable tbody { display: block; width: 100%; }
        #heEmpleadosTable thead, #horasExtrasTable thead { display: none; }
        #heEmpleadosTable tbody, #horasExtrasTable tbody { padding: 0.65rem; display: flex; flex-direction: column; gap: 0.65rem; }
        #heEmpleadosTable tr.he-emp-row,
        #horasExtrasTable tr.he-row {
            display: flex; flex-direction: column; gap: 0.4rem;
            background: var(--bg-page); border: 1px solid var(--border-color);
            border-radius: 12px; padding: 0.8rem 0.9rem;
        }
        #heEmpleadosTable tr.he-emp-row td,
        #horasExtrasTable tr.he-row td {
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.35rem;
            padding: 0.2rem 0; border-bottom: none; white-space: normal !important; text-align: left !important; max-width: 100% !important;
        }
        #heEmpleadosTable tr.he-emp-row td:first-child { display: none; }
        #heEmpleadosTable tr.he-emp-row td:nth-child(6)::before { content: "Horas mes:"; font-size: 0.73rem; color: var(--text-muted); font-weight: 600; }
        #heEmpleadosTable tr.he-emp-row td:nth-child(7)::before { content: "Importe mes:"; font-size: 0.73rem; color: var(--text-muted); font-weight: 600; }
        #heEmpleadosTable tr.he-emp-row td:last-child { padding-top: 0.45rem; border-top: 1px solid var(--border-color); justify-content: flex-end; }

        #horasExtrasTable tr.he-row td.vac-stepper-cell {
            min-width: 0; width: 100%; justify-content: center;
            padding: 0.5rem 0; border-top: 1px dashed var(--border-color); border-bottom: 1px dashed var(--border-color);
        }
        #horasExtrasTable tr.he-row td:last-child { padding-top: 0.35rem; justify-content: flex-end; }
        .vac-step { width: 66px; }
        .vac-step-sub { max-width: 66px; }
        .he-emp-summary { grid-template-columns: repeat(2, 1fr); }
    }
</style>
@endpush

@push('scripts')
<script>
    const EMPLEADOS_HE = @json($empleadosActivos);
    const EMPLEADOS_HE_MAP = {};
    EMPLEADOS_HE.forEach(e => { EMPLEADOS_HE_MAP[String(e.n_empleado)] = e; });

    let currentHeStatus = @json($kpis['pendientes'] > 0 ? 'PENDIENTE' : 'ALL');
    let heEmpCurrentPage = 1;
    let heSolSortState = { key: null, dir: 'asc' };
    let heEmpSortState = { col: null, dir: 'asc' };
    let currentHeHistEmpId = null;

    function escapeHtmlHe(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function formatMoneyHe(val) {
        return '$' + (Number(val) || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function switchHeTab(tabId) {
        document.querySelectorAll('.he-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.he-tab-btn').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tabId));
        document.getElementById(tabId)?.classList.add('active');
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);
    }

    function irASolicitudesHeEmpleado(nEmpleado) {
        switchHeTab('he-solicitudes-tab');
        setHeStatusFilter('PENDIENTE');
        const inp = document.getElementById('heSearch');
        if (inp) { inp.value = `#${nEmpleado}`; applyHeFilter(); }
    }

    function resetHeEmpFilters() {
        ['heEmpSearch', 'heEmpSucursalFilter', 'heEmpDeptoFilter', 'heEmpSubdeptoFilter', 'heEmpPuestoFilter', 'heEmpTipoPagoFilter'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        heEmpCurrentPage = 1;
        applyHeEmpTableView();
    }

    function applyHeEmpTableView() {
        const search = (document.getElementById('heEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('heEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('heEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('heEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('heEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('heEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#heEmpleadosTable tbody tr.he-emp-row'));
        const infoEl = document.getElementById('heEmpPageInfo');
        const prevBtn = document.getElementById('heEmpPrevBtn');
        const nextBtn = document.getElementById('heEmpNextBtn');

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

        const pageSizeVal = document.getElementById('heEmpPageSize')?.value || '30';
        const pageSize = pageSizeVal === 'all' ? Math.max(1, matches.length) : parseInt(pageSizeVal, 10);
        const totalPages = Math.max(1, Math.ceil(matches.length / pageSize));
        heEmpCurrentPage = Math.min(Math.max(1, heEmpCurrentPage), totalPages);

        const start = pageSizeVal === 'all' ? 0 : (heEmpCurrentPage - 1) * pageSize;
        const end = pageSizeVal === 'all' ? matches.length : start + pageSize;
        const visibleSet = new Set(matches.slice(start, end));

        rows.forEach(r => { r.style.display = visibleSet.has(r) ? '' : 'none'; });

        if (infoEl) {
            infoEl.textContent = matches.length === 0
                ? 'Sin coincidencias para la búsqueda.'
                : `Mostrando ${start + 1}–${Math.min(end, matches.length)} de ${matches.length} empleado(s) (página ${heEmpCurrentPage} de ${totalPages})`;
        }
        if (prevBtn) prevBtn.disabled = heEmpCurrentPage <= 1;
        if (nextBtn) nextBtn.disabled = heEmpCurrentPage >= totalPages;
    }

    function setHeStatusFilter(status) {
        currentHeStatus = status;
        document.querySelectorAll('.he-filter-pill').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-status') === status);
        });
        applyHeFilter();
    }

    function applyHeFilter() {
        const search = (document.getElementById('heSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#horasExtrasTable tbody tr.he-row');
        let visible = 0;

        rows.forEach(row => {
            const st = row.getAttribute('data-status') || '';
            const nom = row.getAttribute('data-nomina') || '0';
            let statusOk = false;
            if (currentHeStatus === 'ALL') statusOk = true;
            else if (currentHeStatus === 'PEND_NOMINA') statusOk = (st === 'APROBADO' && nom === '0');
            else statusOk = (st === currentHeStatus);

            const textOk = search === '' || (row.textContent || '').toLowerCase().includes(search);
            const show = statusOk && textOk;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        const emptyFiltered = document.getElementById('he-empty-filtered');
        if (emptyFiltered && rows.length > 0) {
            emptyFiltered.classList.toggle('hidden', visible > 0);
        }
    }

    // --- NUEVA SOLICITUD ---
    function openNewHeModal(preselectEmp = null) {
        document.getElementById('nhe-emp-filter').value = '';
        filterHeEmpDropdown();
        document.getElementById('nhe-emp-select').value = preselectEmp ? String(preselectEmp) : '';
        document.getElementById('nhe-fecha').value = @json($hoyMx);
        document.getElementById('nhe-horas').value = '2';
        document.getElementById('nhe-costo').value = '50';
        document.getElementById('nhe-motivo').value = '';
        recalcHeImporte();
        document.getElementById('newHeModal').classList.remove('hidden');
    }

    function closeNewHeModal() {
        document.getElementById('newHeModal')?.classList.add('hidden');
    }

    function filterHeEmpDropdown() {
        const q = (document.getElementById('nhe-emp-filter')?.value || '').toLowerCase().trim();
        const select = document.getElementById('nhe-emp-select');
        if (!select) return;
        const cur = select.value;
        select.innerHTML = '<option value="">-- Selecciona un empleado --</option>';
        EMPLEADOS_HE.forEach(emp => {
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

    function recalcHeImporte() {
        const hrs = parseFloat(document.getElementById('nhe-horas')?.value || '0') || 0;
        const costo = parseFloat(document.getElementById('nhe-costo')?.value || '0') || 0;
        const el = document.getElementById('nhe-importe-total');
        if (el) el.textContent = formatMoneyHe(hrs * costo);
    }

    async function submitNewHe(btnEl) {
        const nEmp = document.getElementById('nhe-emp-select').value;
        const fecha = document.getElementById('nhe-fecha').value;
        const horas = parseFloat(document.getElementById('nhe-horas').value || '0');
        const costo = parseFloat(document.getElementById('nhe-costo').value || '0');
        const motivo = document.getElementById('nhe-motivo').value.trim();

        if (!nEmp) {
            Swal.fire({ icon: 'warning', title: 'Falta empleado', text: 'Selecciona un empleado.', confirmButtonText: 'Entendido' });
            return;
        }
        // Candado por tipo de pago (12-15): avisa y detiene si la persona es de otro grupo
        if (detenerPorTipoPago(document.getElementById('nhe-emp-select').selectedOptions[0]?.dataset.tipoPago)) {
            return;
        }
        if (!fecha) {
            Swal.fire({ icon: 'warning', title: 'Falta fecha', text: 'Selecciona la fecha en que se laboraron las horas extras.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!horas || horas < 0.5 || horas > 24) {
            Swal.fire({ icon: 'warning', title: 'Horas inválidas', text: 'Ingresa una cantidad entre 0.5 y 24 horas.', confirmButtonText: 'Entendido' });
            return;
        }
        if (isNaN(costo) || costo < 0) {
            Swal.fire({ icon: 'warning', title: 'Costo inválido', text: 'Ingresa un costo por hora válido.', confirmButtonText: 'Entendido' });
            return;
        }
        if (motivo.length < 4) {
            Swal.fire({ icon: 'warning', title: 'Falta motivo', text: 'Describe el motivo o actividad realizada (mínimo 4 caracteres).', confirmButtonText: 'Entendido' });
            return;
        }

        btnEl.disabled = true;
        const orig = btnEl.textContent;
        btnEl.textContent = 'Enviando...';

        try {
            const resp = await fetch(`{{ route('horas-extras.store') }}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ n_empleado: nEmp, fecha, horas, costo_hora: costo, motivo })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                const msg = payload.error || (payload.errors ? Object.values(payload.errors).flat()[0] : null) || 'No se pudo enviar la solicitud.';
                throw new Error(msg);
            }

            closeNewHeModal();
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
    async function voboJefeHe(id, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Dar visto bueno de Jefe Directo?',
            text: 'La solicitud pasará a Recursos Humanos para su aprobación final.',
            showCancelButton: true, confirmButtonText: 'Sí, dar VoBo', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/horas-extras/${id}/vobo-jefe`, {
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

    async function approveHe(id, btnEl) {
        const res = await Swal.fire({
            icon: 'question', title: '¿Aprobar horas extras?',
            text: 'Al aprobarse se incluirán automáticamente al exportar la Prenómina de esa semana.',
            showCancelButton: true, confirmButtonText: 'Sí, aprobar', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#10b981', cancelButtonColor: '#64748b'
        });
        if (!res.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/horas-extras/${id}/aprobar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo aprobar.');
            await Swal.fire({ icon: 'success', title: 'Horas extras aprobadas', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#10b981' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    function openRejectHeModal(id) {
        document.getElementById('reject-he-id').value = id;
        document.getElementById('reject-he-reason').value = '';
        document.getElementById('reject-he-error').classList.add('hidden');
        document.getElementById('rejectHeModal').classList.remove('hidden');
    }

    function closeRejectHeModal() {
        document.getElementById('rejectHeModal')?.classList.add('hidden');
    }

    async function submitRejectHe(btnEl) {
        const id = document.getElementById('reject-he-id').value;
        const motivo = document.getElementById('reject-he-reason').value.trim();
        const errEl = document.getElementById('reject-he-error');
        if (motivo.length < 4) { errEl.classList.remove('hidden'); return; }
        errEl.classList.add('hidden');

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/horas-extras/${id}/rechazar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ motivo_rechazo: motivo })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) throw new Error(payload.error || 'No se pudo rechazar.');
            closeRejectHeModal();
            await Swal.fire({ icon: 'info', title: 'Solicitud rechazada', text: payload.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function toggleHeNomina(id, checkboxEl) {
        const subido = Boolean(checkboxEl.checked);
        const confirmRes = await Swal.fire({
            icon: 'question',
            title: subido ? '¿Confirmar subida a Nóminas?' : '¿Regresar a Pendiente de Nóminas?',
            text: subido
                ? 'Confirma que estas horas extras ya fueron capturadas en el sistema de nóminas.'
                : 'Se marcarán nuevamente como pendientes de subir al sistema de nóminas.',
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

        const wrap = document.getElementById(`he-nomina-wrap-${id}`);
        const row = document.getElementById(`he-row-${id}`);
        checkboxEl.disabled = true;

        try {
            const resp = await fetch(`/horas-extras/${id}/nomina`, {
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
                    ? `Subidas a nóminas por ${payload.nomina_nombre || 'Usuario'}${payload.nomina_fecha ? ' · ' + payload.nomina_fecha : ''}`
                    : 'Pendiente de subir al sistema de nóminas';
            }
            if (row) row.setAttribute('data-nomina', subido ? '1' : '0');

            Swal.fire({ toast: true, position: 'top-end', icon: subido ? 'success' : 'info', title: payload.message, showConfirmButton: false, timer: 2000 });
            if (currentHeStatus === 'PEND_NOMINA') applyHeFilter();
        } catch (err) {
            checkboxEl.checked = !subido;
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            checkboxEl.disabled = false;
        }
    }

    // --- HISTORIAL DEL EMPLEADO ---
    async function openHeEmpHistorialModal(nEmp) {
        currentHeHistEmpId = nEmp;
        const modal = document.getElementById('heEmpHistorialModal');
        const loader = document.getElementById('heh-loader');
        const wrap = document.getElementById('heh-table-wrap');
        const tbody = document.getElementById('heh-tbody');

        const c = EMPLEADOS_HE_MAP[String(nEmp)];
        document.getElementById('heh-nombre').textContent = c ? `#${c.n_empleado} — ${c.nombre}` : `Empleado #${nEmp}`;
        document.getElementById('heh-meta').textContent = c ? `${c.puesto} · ${c.departamento} · ${c.sucursal}` : 'Cargando...';
        tbody.innerHTML = '';
        wrap.classList.add('hidden');
        loader.textContent = 'Cargando historial de horas extras...';
        loader.classList.remove('hidden');
        modal.classList.remove('hidden');

        try {
            const resp = await fetch(`/horas-extras/empleado/${nEmp}/historial`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo cargar el historial.');

            const emp = data.empleado;
            document.getElementById('heh-nombre').textContent = `#${emp.n_empleado} — ${emp.nombre}`;
            document.getElementById('heh-meta').textContent = `${emp.puesto} · ${emp.departamento} · ${emp.sucursal}`;
            document.getElementById('heh-registros').textContent = emp.total_registros;
            document.getElementById('heh-horas').textContent = `${emp.total_horas_aprobadas} h`;
            document.getElementById('heh-importe').textContent = formatMoneyHe(emp.total_importe_aprobado);
            document.getElementById('heh-jefe').textContent = emp.jefe_directo;

            const list = Array.isArray(data.historial) ? data.historial : [];
            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" class="no-records-row">Este empleado no tiene horas extras registradas.</td></tr>`;
            } else {
                tbody.innerHTML = list.map(item => {
                    let estHtml = '';
                    if (item.estatus === 'APROBADO') {
                        estHtml = `<span class="status-badge badge-ontime">✓ Aprobado</span>`;
                        if (item.revisado_nombre) estHtml += `<div style="font-size:0.71rem;color:var(--text-muted);margin-top:2px;">RH: ${escapeHtmlHe(item.revisado_nombre)}</div>`;
                    } else if (item.estatus === 'RECHAZADO') {
                        estHtml = `<span class="status-badge badge-falta">✕ Rechazado</span>`;
                        if (item.motivo_rechazo) estHtml += `<div style="font-size:0.72rem;color:var(--baja);font-style:italic;margin-top:2px;">"${escapeHtmlHe(item.motivo_rechazo)}"</div>`;
                    } else {
                        estHtml = item.vobo_jefe_fecha
                            ? `<span class="status-badge badge-step2">✓ Jefe OK · ⏳ RH</span>`
                            : `<span class="status-badge badge-pending-req">⏳ Pendiente</span>`;
                    }

                    return `
                        <tr>
                            <td style="white-space:nowrap;font-weight:600;">${escapeHtmlHe(item.fecha)}</td>
                            <td style="white-space:nowrap;">
                                <span class="badge-horas">${item.horas} hrs</span>
                                <strong style="color:#0f766e;margin-left:4px;">${formatMoneyHe(item.importe)}</strong>
                                <div style="font-size:0.7rem;color:var(--text-muted);">${formatMoneyHe(item.costo_hora)}/hr</div>
                            </td>
                            <td style="font-size:0.8rem;">${escapeHtmlHe(item.motivo)}</td>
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

    function closeHeEmpHistorialModal() {
        document.getElementById('heEmpHistorialModal')?.classList.add('hidden');
    }

    function registrarHeDesdeHistorial() {
        const id = currentHeHistEmpId;
        closeHeEmpHistorialModal();
        if (id) openNewHeModal(id);
    }

    // --- ORDENAMIENTO Y EXCEL ---
    function sortHeSolicitudesTable(key, type, thEl) {
        const tbody = document.querySelector('#horasExtrasTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.he-row'));
        if (!rows.length) return;
        const dir = (heSolSortState.key === key && heSolSortState.dir === 'asc') ? 'desc' : 'asc';
        heSolSortState = { key, dir };

        document.querySelectorAll('#horasExtrasTable thead th.th-sortable').forEach(th => {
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

        const emptyFiltered = document.getElementById('he-empty-filtered');
        rows.forEach(r => tbody.insertBefore(r, emptyFiltered || null));
        applyHeFilter();
    }

    function sortHeEmpTable(colIdx, type, thEl) {
        const tbody = document.querySelector('#heEmpleadosTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr.he-emp-row'));
        if (!rows.length) return;
        const dir = (heEmpSortState.col === colIdx && heEmpSortState.dir === 'asc') ? 'desc' : 'asc';
        heEmpSortState = { col: colIdx, dir };

        document.querySelectorAll('#heEmpleadosTable thead th.th-sortable').forEach(th => {
            th.classList.remove('sort-active');
            const ic = th.querySelector('.sort-icon'); if (ic) ic.textContent = '⇅';
        });
        if (thEl) {
            thEl.classList.add('sort-active');
            const ic = thEl.querySelector('.sort-icon'); if (ic) ic.textContent = dir === 'asc' ? '↑' : '↓';
        }

        const map = { 0: 'data-emp', 1: 'data-nombre', 2: 'data-puesto', 3: 'data-sucursal', 4: 'data-tipo-pago', 5: 'data-horas-mes', 6: 'data-importe-mes' };
        const attr = map[colIdx];
        rows.sort((a, b) => {
            const va = (a.getAttribute(attr) || '').trim();
            const vb = (b.getAttribute(attr) || '').trim();
            const cmp = type === 'num' ? ((parseFloat(va) || 0) - (parseFloat(vb) || 0)) : va.localeCompare(vb, 'es', { sensitivity: 'base' });
            return dir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(r => tbody.appendChild(r));
        heEmpCurrentPage = 1;
        applyHeEmpTableView();
    }

    function downloadHeExcel(headers, dataRows, filename) {
        let html = '<table border="1"><thead><tr>';
        headers.forEach(h => { html += `<th style="background-color:#f1f5f9;font-weight:bold;">${escapeHtmlHe(h)}</th>`; });
        html += '</tr></thead><tbody>';
        dataRows.forEach(cols => {
            html += '<tr>';
            cols.forEach(v => { html += `<td>${escapeHtmlHe(v)}</td>`; });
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

    function exportHeSolicitudesToExcel() {
        const rows = Array.from(document.querySelectorAll('#horasExtrasTable tbody tr.he-row')).filter(r => r.style.display !== 'none');
        if (!rows.length) {
            Swal.fire({ icon: 'info', title: 'Sin registros', text: 'No hay solicitudes visibles para exportar.', confirmButtonText: 'Entendido' });
            return;
        }
        const headers = ['# EMP', 'Empleado', 'Puesto', 'Ubicación Física', 'Fecha', 'Horas', 'Costo/Hora', 'Importe', 'Motivo', 'Solicitado Por', 'Estatus', 'VoBo Jefe', 'Revisión RH', 'Subido a Nóminas'];
        const data = rows.map(r => {
            const st = r.getAttribute('data-status') || '';
            const nom = r.getAttribute('data-nomina') === '1' ? 'Sí' : (st === 'APROBADO' ? 'Pendiente' : 'N/A');
            return [
                r.getAttribute('data-exp-emp'), r.getAttribute('data-exp-nombre'), r.getAttribute('data-exp-puesto'),
                r.getAttribute('data-exp-ubicacion'), r.getAttribute('data-exp-fecha'), r.getAttribute('data-exp-horas'),
                r.getAttribute('data-exp-costo'), r.getAttribute('data-exp-importe'), r.getAttribute('data-exp-motivo'),
                r.getAttribute('data-exp-solicitante'), st, r.getAttribute('data-exp-vobo'), r.getAttribute('data-exp-rh'), nom
            ];
        });
        downloadHeExcel(headers, data, `Horas_Extras_Solicitudes_${@json($hoyMx)}.xls`);
    }

    function exportHePersonalToExcel() {
        const search = (document.getElementById('heEmpSearch')?.value || '').toLowerCase().trim();
        const sucursal = document.getElementById('heEmpSucursalFilter')?.value || '';
        const depto = document.getElementById('heEmpDeptoFilter')?.value || '';
        const subdepto = document.getElementById('heEmpSubdeptoFilter')?.value || '';
        const puesto = document.getElementById('heEmpPuestoFilter')?.value || '';
        const tipoPago = document.getElementById('heEmpTipoPagoFilter')?.value || '';
        const rows = Array.from(document.querySelectorAll('#heEmpleadosTable tbody tr.he-emp-row')).filter(row => {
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
        const headers = ['# EMP', 'Nombre Completo', 'Razón Social', 'Puesto', 'Departamento', 'Subdepartamento', 'Ubicación Física', 'Tipo de Pago', 'Horas Mes', 'Importe Mes'];
        const data = rows.map(r => [
            r.getAttribute('data-emp'), r.getAttribute('data-nombre'), r.getAttribute('data-razon'),
            r.getAttribute('data-puesto'), r.getAttribute('data-departamento'), r.getAttribute('data-subdepartamento'),
            r.getAttribute('data-sucursal'), r.getAttribute('data-tipo-pago'), r.getAttribute('data-horas-mes'), r.getAttribute('data-importe-mes')
        ]);
        downloadHeExcel(headers, data, `Horas_Extras_Personal_${@json($hoyMx)}.xls`);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        if (urlTab === 'he-solicitudes-tab' || urlTab === 'he-personal-tab') switchHeTab(urlTab);
        applyHeEmpTableView();
        applyHeFilter();
    });
</script>
@endpush
