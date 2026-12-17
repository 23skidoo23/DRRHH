@extends('layouts.app')

@section('title', 'Incidencias & Asistencia')

@section('content')
<div class="incidencias-container">
    <!-- Encabezado de Página -->
    <div class="incidencias-header-card">
        <div class="header-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
        </div>
        <div class="header-text-box">
            <h1>Control de Incidencias y Asistencias</h1>
            <p>Monitoreo y conciliación de marcas registradas en los checadores biométricos vía HikCentral.</p>
            @if(!auth()->user()->veTodoElPersonal())
                <span style="display: inline-block; margin-top: 0.4rem; font-size: 0.76rem; font-weight: 600; color: #1d4ed8; background: rgba(37, 99, 235, 0.1); padding: 0.2rem 0.6rem; border-radius: 9999px;">
                    Mostrando únicamente personal a tu cargo (Jefe directo)
                </span>
            @endif
        </div>
    </div>

    <!-- Pestañas (Tabs) -->
    <div class="incidencias-tabs">
        <button class="tab-btn active" onclick="switchTab('matriz-tab', this)">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="9" y1="3" x2="9" y2="21"></line>
                <line x1="15" y1="3" x2="15" y2="21"></line>
                <line x1="3" y1="9" x2="21" y2="9"></line>
                <line x1="3" y1="15" x2="21" y2="15"></line>
            </svg>
            Matriz de Asistencia
        </button>
        <button class="tab-btn" onclick="switchTab('solicitudes-tab', this)">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
            Solicitudes
            @if(($pendingSolicitudesCount ?? 0) > 0)
                <span class="tab-badge-pending" id="tab-pending-count">{{ $pendingSolicitudesCount }}</span>
            @endif
        </button>
        <button class="tab-btn" onclick="switchTab('historial-tab', this)">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="8" y1="6" x2="21" y2="6"></line>
                <line x1="8" y1="12" x2="21" y2="12"></line>
                <line x1="8" y1="18" x2="21" y2="18"></line>
                <line x1="3" y1="6" x2="3.01" y2="6"></line>
                <line x1="3" y1="12" x2="3.01" y2="12"></line>
                <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
            Historial de Incidencias
        </button>
    </div>

    <!-- PESTAÑA 1: MATRIZ DE ASISTENCIA -->
    <div id="matriz-tab" class="tab-content active">
        <div class="control-filters-card">
            <form method="GET" action="{{ route('incidencias.index') }}" class="filters-form" id="matrixFilterForm">
                <input type="hidden" name="tab" value="matriz-tab">
                
                <div class="filters-grid" style="align-items: flex-end;">
                    <div class="filter-group">
                        <label for="matrix_start_date">Fecha de Inicio:</label>
                        <input type="date" id="matrix_start_date" name="matrix_start_date" value="{{ $matrix_start_date }}" class="form-control">
                    </div>

                    <div class="filter-group">
                        <label for="matrix_end_date">Fecha de Fin:</label>
                        <input type="date" id="matrix_end_date" name="matrix_end_date" value="{{ $matrix_end_date }}" class="form-control">
                    </div>

                    <div class="filter-group">
                        <label for="matrix_departamento">Departamento:</label>
                        <select id="matrix_departamento" name="matrix_departamento" class="form-control">
                            <option value="">-- Todos --</option>
                            @foreach($departamentosList as $dep)
                                <option value="{{ $dep }}" {{ $sel_departamento == $dep ? 'selected' : '' }}>{{ $dep }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="matrix_sucursal">Sucursal (Física):</label>
                        <select id="matrix_sucursal" name="matrix_sucursal" class="form-control">
                            <option value="">-- Todas --</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}" {{ $sel_sucursal == $suc ? 'selected' : '' }}>{{ $suc }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="matrix_puesto">Puesto:</label>
                        <select id="matrix_puesto" name="matrix_puesto" class="form-control">
                            <option value="">-- Todos --</option>
                            @foreach($puestosList as $pue)
                                <option value="{{ $pue }}" {{ $sel_puesto == $pue ? 'selected' : '' }}>{{ $pue }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="matrix_tipo_pago">Tipo de Pago:</label>
                        <select id="matrix_tipo_pago" name="matrix_tipo_pago" class="form-control" style="min-width: 140px;">
                            <option value="">-- Todos --</option>
                            <option value="Semanal" {{ ($sel_tipo_pago ?? '') === 'Semanal' ? 'selected' : '' }}>Semanal</option>
                            <option value="Quincenal" {{ ($sel_tipo_pago ?? '') === 'Quincenal' ? 'selected' : '' }}>Quincenal</option>
                        </select>
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
                        <button type="submit" class="btn-primary-action">
                            Consultar
                        </button>
                        <button type="button" class="btn-excel-export" onclick="exportMatrixToExcel()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                            Exportar a Excel
                        </button>
                        @can('actions.incidencias_editar')
                        <button type="button" class="btn-prenomina-export" onclick="openPrenominaModal()" title="Descargar formato institucional de Prenómina (.xlsx)">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            Prenómina (.xlsx)
                        </button>
                        @endcan
                    </div>
                </div>
            </form>
        </div>

        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title">Cuadrícula de Asistencia</h3>
                    @if(!empty($hikCentralConfigured))
                        <span id="matrixSyncPill" style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.78rem; color: var(--text-muted); background: var(--bg-page); border: 1px solid var(--border-color); padding: 0.25rem 0.65rem; border-radius: 9999px;">
                            ⏳ Sincronizando con HikCentral...
                        </span>
                        <button type="button" id="matrixForceSyncBtn" onclick="syncMatrixWithHikCentral(true)" title="Volver a sincronizar todo el rango desde HikCentral" style="background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main); border-radius: 8px; padding: 0.28rem 0.6rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;">
                            ↻ Resincronizar
                        </button>
                    @endif
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    @if(!empty($hikCentralConfigured))
                        <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; color: var(--text-main); font-weight: 600; cursor: pointer; user-select: none; white-space: nowrap;">
                            <input type="checkbox" id="matrixOnlyHikToggle" checked onchange="filterMatrixTable()">
                            <span>Solo en HikCentral</span>
                        </label>
                    @endif
                    <div class="search-input-box compact">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="matrixSearch" onkeyup="filterMatrixTable()" placeholder="Buscar empleado...">
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <label for="matrixPageSize" style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap;">Mostrar:</label>
                        <select id="matrixPageSize" class="form-control" style="min-width: auto;" onchange="matrixChangePageSize()">
                            <option value="10">10</option>
                            <option value="100" selected>100</option>
                            <option value="all">Todos</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Leyenda de Nomenclatura -->
            <div class="matrix-legend-bar">
                <span class="matrix-legend-title">Nomenclatura:</span>
                <div class="matrix-legend-items">
                    <span class="legend-item"><span class="matrix-badge m-asistencia">A</span> Asistencia</span>
                    <span class="legend-item"><span class="matrix-badge m-retardo">R</span> Retardo</span>
                    <span class="legend-item"><span class="matrix-badge m-falta">F</span> Falta (FI)</span>
                    <span class="legend-item"><span class="matrix-badge m-justificado">J</span> Justificado (FJ)</span>
                    <span class="legend-item"><span class="matrix-badge m-vacacion">V</span> Vacaciones (VAC)</span>
                    <span class="legend-item"><span class="matrix-badge m-incapacity">I</span> Incapacidad</span>
                    <span class="legend-item"><span class="matrix-badge m-descanso">D</span> Descanso</span>
                    <span class="legend-item"><span class="matrix-badge m-baja">B</span> Baja</span>
                    <span class="legend-item"><span class="matrix-badge m-rh-code">PCS</span> Permiso c/ goce</span>
                    <span class="legend-item"><span class="matrix-badge m-rh-code">PSS</span> Permiso s/ goce</span>
                    <span class="legend-item"><span class="matrix-badge m-rh-code">SUSP</span> Suspensión</span>
                    <span class="legend-item"><span class="matrix-badge m-rh-code">FEST</span> Festivo</span>
                    <span class="legend-item"><span class="matrix-badge m-rh-code">INC</span> Incap. interna</span>
                    <span class="legend-item"><span class="legend-pending-dot"></span> Solicitud pendiente</span>
                </div>
            </div>

            <div class="matrix-pagination-bar">
                <span id="matrixPaginationInfo">—</span>
                <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn-secondary" onclick="matrixChangePage(-1)" id="matrixPrevBtn">« Anterior</button>
                    <button type="button" class="btn-secondary" onclick="matrixChangePage(1)" id="matrixNextBtn">Siguiente »</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table matrix-grid-table" id="matrixGridTable">
                    <thead>
                        <tr>
                            <th class="sticky-col first-header" onclick="sortMatrixTable(0, true)" style="cursor: pointer; user-select: none;" title="Ordenar por número de empleado"># EMP <span class="sort-icon">⇅</span></th>
                            <th class="sticky-col second-header" onclick="sortMatrixTable(1, false)" style="cursor: pointer; user-select: none;" title="Ordenar por nombre completo">Nombre Completo <span class="sort-icon">⇅</span></th>
                            <th onclick="sortMatrixTable(2, false)" style="cursor: pointer; user-select: none;" title="Ordenar por razón social">Razón Social <span class="sort-icon">⇅</span></th>
                            <th onclick="sortMatrixTable(3, false)" style="cursor: pointer; user-select: none;" title="Ordenar por sucursal física">Física <span class="sort-icon">⇅</span></th>
                            <th onclick="sortMatrixTable(4, false)" style="cursor: pointer; user-select: none;" title="Ordenar por horario">Horario <span class="sort-icon">⇅</span></th>
                            <th onclick="sortMatrixTable(5, true)" style="cursor: pointer; user-select: none; text-align: center; white-space: nowrap;" title="Ordenar por total de minutos tarde en el rango">Min. Tarde <span class="sort-icon">⇅</span></th>
                            @php
                                $diasCortos = [1 => 'L', 2 => 'Ma', 3 => 'Mi', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];
                            @endphp
                            @foreach($matrixDates as $index => $dateStr)
                                @php
                                    $cDate = \Carbon\Carbon::parse($dateStr);
                                    $diaLetra = $diasCortos[$cDate->dayOfWeekIso] ?? '';
                                    $esDomHeader = $cDate->dayOfWeekIso === 7;
                                @endphp
                                <th class="date-header-cell" title="Ordenar por la asistencia del {{ $cDate->locale('es')->isoFormat('dddd DD/MM/YYYY') }}" onclick="sortMatrixTable({{ 6 + $index }}, false)" style="cursor: pointer; user-select: none; text-align: center; vertical-align: middle; padding: 0.4rem 0.25rem;">
                                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1px; min-width: 24px;">
                                        <span style="font-size: 0.8rem; font-weight: 700;">{{ $cDate->format('d') }}</span>
                                        <span style="font-size: 0.64rem; font-weight: 700; color: {{ $esDomHeader ? '#dc2626' : 'var(--text-muted)' }}; line-height: 1;">{{ $diaLetra }}</span>
                                        <span class="sort-icon" style="font-size: 0.6rem; opacity: 0.45;">⇅</span>
                                    </div>
                                </th>
                            @endforeach
                            <th onclick="sortMatrixTable({{ 6 + count($matrixDates) }}, true)" style="cursor: pointer; user-select: none; text-align: center; white-space: nowrap;" title="Total de horas extras aprobadas en el rango">Hrs. Extra <span class="sort-icon">⇅</span></th>
                            <th onclick="sortMatrixTable({{ 7 + count($matrixDates) }}, true)" style="cursor: pointer; user-select: none; text-align: right; white-space: nowrap;" title="Importe total de horas extras aprobadas en el rango">Importe HE <span class="sort-icon">⇅</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($matrixGrid as $row)
                            <tr data-emp="{{ $row['n_empleado'] }}" class="{{ !empty($row['es_baja']) ? 'matrix-row-baja' : '' }}">
                                <td class="sticky-col first-cell font-semibold">{{ $row['n_empleado'] }}</td>
                                <td class="sticky-col second-cell font-semibold text-main">
                                    <div>
                                        {{ $row['nombre'] }}
                                        @if(!empty($row['es_baja']))
                                            <span class="badge-emp-baja" title="Empleado dado de baja{{ !empty($row['fecha_baja_fmt']) ? ' el ' . $row['fecha_baja_fmt'] : '' }}">
                                                BAJA{{ !empty($row['fecha_baja_fmt']) ? ' · ' . $row['fecha_baja_fmt'] : '' }}
                                            </span>
                                        @endif
                                    </div>
                                    @if(!empty($row['es_baja']))
                                        <div class="baja-last-punch">Últ. checada: {{ $row['ultima_checada_texto'] ?: 'Sin checada' }}</div>
                                    @endif
                                </td>
                                <td>{{ $row['razon_social'] }}</td>
                                <td>{{ $row['sucursal'] }}</td>
                                <td style="font-size: 0.8rem; white-space: nowrap;">{{ $row['horario'] }}</td>
                                <td class="text-center matrix-total-tarde-cell" data-emp="{{ $row['n_empleado'] }}" style="white-space: nowrap;">
                                    @php $totMinTarde = (int) ($row['total_minutos_tarde'] ?? 0); @endphp
                                    @if($totMinTarde > 0)
                                        <span class="badge-min-tarde">{{ $totMinTarde }} min</span>
                                    @else
                                        <span class="badge-min-tarde-zero">0 min</span>
                                    @endif
                                </td>
                                @foreach($matrixDates as $dateStr)
                                    @php 
                                        $dayData = $row['days'][$dateStr] ?? ['code' => '', 'p_checada' => '—', 'u_checada' => '—', 'minutos_tarde' => 0, 'justificacion' => '', 'id_incidencia' => null, 'pending_solicitud' => null];
                                        $code = is_array($dayData) ? ($dayData['code'] ?? '') : $dayData;
                                        $pChecada = is_array($dayData) ? ($dayData['p_checada'] ?? '—') : '—';
                                        $uChecada = is_array($dayData) ? ($dayData['u_checada'] ?? '—') : '—';
                                        $minTarde = is_array($dayData) ? (int) ($dayData['minutos_tarde'] ?? 0) : 0;
                                        $horaCorta = ($pChecada && $pChecada !== '—' && strlen($pChecada) >= 5) ? substr($pChecada, 0, 5) : '';
                                        $justificacion = is_array($dayData) ? ($dayData['justificacion'] ?? '') : '';
                                        $idIncidencia = is_array($dayData) ? ($dayData['id_incidencia'] ?? null) : null;
                                        $pendingSol = is_array($dayData) ? ($dayData['pending_solicitud'] ?? null) : null;
                                    @endphp
                                    <td class="text-center matrix-cell-code {{ $pendingSol ? 'has-pending-solicitud' : '' }}" 
                                        data-emp="{{ $row['n_empleado'] }}"
                                        data-name="{{ addslashes($row['nombre']) }}"
                                        data-sucursal="{{ addslashes($row['sucursal']) }}"
                                        data-horario="{{ addslashes($row['horario']) }}"
                                        data-fecha="{{ $dateStr }}"
                                        data-code="{{ $code }}"
                                        data-pchecada="{{ $pChecada }}"
                                        data-uchecada="{{ $uChecada }}"
                                        data-minutos-tarde="{{ $minTarde }}"
                                        data-justificacion="{{ addslashes($justificacion) }}"
                                        data-incidencia-id="{{ $idIncidencia }}"
                                        data-pending-solicitud="{{ $pendingSol ? e(json_encode($pendingSol)) : '' }}"
                                        onclick="openMatrixCellModal(this)"
                                        title="Ver detalle de {{ $row['nombre'] }} - {{ \Carbon\Carbon::parse($dateStr)->format('d/m/Y') }}{{ $code === 'R' && $pChecada !== '—' ? ' (Checó: ' . $pChecada . ')' : '' }}{{ $pendingSol ? ' (Solicitud pendiente: ' . $pendingSol['tipo_solicitado'] . ')' : '' }}">
                                        @if($code === 'A')
                                            <span class="matrix-badge m-asistencia" title="A tiempo / Asistencia">A</span>
                                        @elseif($code === 'R')
                                            <div class="matrix-retardo-wrap">
                                                <span class="matrix-badge m-retardo" title="Retardo{{ $pChecada !== '—' ? ' - Checó: ' . $pChecada : '' }}{{ $minTarde > 0 ? ' (' . $minTarde . ' min tarde)' : '' }}">R</span>
                                                @if($minTarde > 0)
                                                    <span class="matrix-retardo-hora">+{{ $minTarde }}m</span>
                                                @endif
                                            </div>
                                        @elseif($code === 'F')
                                            <span class="matrix-badge m-falta" title="Falta">F</span>
                                        @elseif($code === 'J')
                                            <span class="matrix-badge m-justificado" title="Justificado">J</span>
                                        @elseif($code === 'V')
                                            <span class="matrix-badge m-vacacion" title="Vacaciones">V</span>
                                        @elseif($code === 'I')
                                            <span class="matrix-badge m-incapacity" title="Incapacidad">I</span>
                                        @elseif($code === 'D')
                                            <span class="matrix-badge m-descanso" title="Día de descanso">D</span>
                                        @elseif($code === 'B')
                                            <span class="matrix-badge m-baja" title="Baja del empleado">B</span>
                                        @elseif(in_array($code, ['PCS', 'PSS', 'SUSP', 'FEST', 'INC INT'], true))
                                            <span class="matrix-badge m-rh-code" title="{{ $code }}">{{ $code === 'INC INT' ? 'INC' : $code }}</span>
                                        @endif
                                        @if($pendingSol)
                                            <span class="pending-dot" title="Solicitud pendiente: {{ $pendingSol['tipo_solicitado'] }}"></span>
                                        @endif
                                    </td>
                                @endforeach
                                @php
                                    $heHrs = (float) ($row['horas_extras'] ?? 0);
                                    $heImp = (float) ($row['importe_horas_extras'] ?? 0);
                                    $heHrsFmt = rtrim(rtrim(number_format($heHrs, 2, '.', ''), '0'), '.');
                                @endphp
                                <td class="text-center" style="white-space: nowrap; font-weight: 700; color: {{ $heHrs > 0 ? '#0284c7' : 'var(--text-muted)' }};">
                                    {{ $heHrs > 0 ? $heHrsFmt . ' h' : '0' }}
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-weight: 700; color: {{ $heImp > 0 ? '#0f766e' : 'var(--text-muted)' }};">
                                    {{ $heImp > 0 ? '$' . number_format($heImp, 2) : '$0.00' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 9 + count($matrixDates) }}" class="no-records-row">No hay registros que coincidan con los filtros establecidos.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PESTAÑA: SOLICITUDES DE INCIDENCIAS (VISTO BUENO RH/ADMIN) -->
    <div id="solicitudes-tab" class="tab-content">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Solicitudes de Incidencias</h3>
                    <button type="button" class="sol-filter-pill active" data-status="PENDIENTE" onclick="filterSolicitudesStatus('PENDIENTE', this)">
                        Pendientes ({{ $pendingSolicitudesCount ?? 0 }})
                    </button>
                    <button type="button" class="sol-filter-pill" data-status="APROBADA" onclick="filterSolicitudesStatus('APROBADA', this)">
                        Aprobadas
                    </button>
                    <button type="button" class="sol-filter-pill" data-status="RECHAZADA" onclick="filterSolicitudesStatus('RECHAZADA', this)">
                        Rechazadas
                    </button>
                    <button type="button" class="sol-filter-pill" data-status="ALL" onclick="filterSolicitudesStatus('ALL', this)">
                        Todas
                    </button>
                </div>
                <div class="search-input-box compact">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="solicitudesSearch" onkeyup="applySolicitudesFilter()" placeholder="Buscar empleado, solicitante, motivo...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="solicitudesTable">
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th>Fecha</th>
                            <th>Cambio Solicitado</th>
                            <th>Justificación / Motivo</th>
                            <th>Solicitado por</th>
                            <th>Estatus / Revisión</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($solicitudes ?? [] as $sol)
                            <tr class="solicitud-row" data-status="{{ $sol->Estatus }}" id="solicitud-row-{{ $sol->id }}">
                                <td>
                                    <div class="font-semibold">#{{ $sol->N_Empleado }} — {{ $sol->personal->Nombre_Completo ?? 'Empleado #' . $sol->N_Empleado }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        {{ $sol->personal->laboral->puesto->Nombre_Puesto ?? '—' }} · {{ $sol->personal->laboral->Fisica ?? '—' }}
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">{{ \Carbon\Carbon::parse($sol->Fecha)->format('d/m/Y') }}</td>
                                <td style="white-space: nowrap;">
                                    <span style="font-size: 0.78rem; color: var(--text-muted);">{{ $sol->Tipo_Anterior ?: 'Sin registro' }}</span>
                                    <span style="margin: 0 0.25rem; color: var(--text-muted);">→</span>
                                    <span class="event-type-pill @if($sol->Tipo_Solicitado === 'Retardo') pill-retardo @elseif($sol->Tipo_Solicitado === 'Falta') pill-falta @elseif($sol->Tipo_Solicitado === 'Asistencia') pill-asistencia @else pill-justificado @endif">
                                        {{ $sol->Tipo_Solicitado }}
                                    </span>
                                </td>
                                <td style="max-width: 280px; font-size: 0.82rem; line-height: 1.35;">{{ $sol->Justificacion }}</td>
                                <td style="font-size: 0.8rem;">
                                    <div class="font-semibold">{{ $sol->Solicitado_Nombre ?: 'Usuario' }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">
                                        {{ $sol->Solicitado_Rol ? $sol->Solicitado_Rol . ' · ' : '' }}{{ $sol->created_at ? $sol->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') : '—' }}
                                    </div>
                                </td>
                                <td>
                                    @if($sol->Estatus === 'PENDIENTE')
                                        <span class="status-badge badge-pending-req">⏳ Pendiente</span>
                                    @elseif($sol->Estatus === 'APROBADA')
                                        <span class="status-badge badge-ontime">✓ Aprobada</span>
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">
                                            Por {{ $sol->Revisado_Nombre ?: 'RH/Admin' }}
                                            @if($sol->Fecha_Revision) · {{ $sol->Fecha_Revision->format('d/m/Y H:i') }} @endif
                                        </div>
                                    @else
                                        <span class="status-badge badge-falta">✕ Rechazada</span>
                                        <div style="font-size: 0.72rem; color: var(--text-muted); margin-top: 0.2rem;">
                                            Por {{ $sol->Revisado_Nombre ?: 'RH/Admin' }}
                                            @if($sol->Fecha_Revision) · {{ $sol->Fecha_Revision->format('d/m/Y H:i') }} @endif
                                        </div>
                                        @if($sol->Comentario_Revision)
                                            <div style="font-size: 0.74rem; color: var(--baja); margin-top: 0.2rem; font-style: italic;">
                                                "{{ $sol->Comentario_Revision }}"
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    @if($sol->Estatus === 'PENDIENTE')
@can('actions.incidencias_aprobar')
                                            <div style="display: flex; gap: 0.4rem;">
                                                <button type="button" class="btn-action-approve" onclick="approveSolicitud({{ $sol->id }}, this)">
                                                    Aprobar
                                                </button>
                                                <button type="button" class="btn-action-delete" onclick="openRejectSolicitudModal({{ $sol->id }})">
                                                    Rechazar
                                                </button>
                                            </div>
                                        @else
                                            <span style="font-size: 0.75rem; color: var(--text-muted);">En espera de RH/Admin</span>
                                        @endcan
                                    @else
                                        <span style="color: var(--text-muted);">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="solicitudes-empty-default">
                                <td colspan="7" class="no-records-row">No hay solicitudes de incidencias registradas.</td>
                            </tr>
                        @endforelse
                        <tr id="solicitudes-empty-filtered" class="hidden">
                            <td colspan="7" class="no-records-row">No hay solicitudes que coincidan con el filtro seleccionado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PESTAÑA 2: HISTORIAL DE INCIDENCIAS -->
    <div id="historial-tab" class="tab-content">
        <div class="control-filters-card">
            <form method="GET" action="{{ route('incidencias.index') }}" class="filters-form">
                <input type="hidden" name="tab" value="historial-tab">
                
                <div class="filter-group">
                    <label for="start_date">Desde:</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $start_date }}" class="form-control">
                </div>

                <div class="filter-group">
                    <label for="end_date">Hasta:</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $end_date }}" class="form-control">
                </div>

                <button type="submit" class="btn-filter-submit">
                    Filtrar Incidencias
                </button>
            </form>
        </div>

        <div class="table-container-card">
            <div class="table-header-toolbar">
                <div class="search-input-box">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="historialSearch" onkeyup="filterHistorialTable()" placeholder="Buscar por empleado, puesto, tipo de incidencia...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="historialTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable('historialTable', 0, true)" style="cursor: pointer; user-select: none;" title="Ordenar por número de empleado">N_Emp <span class="sort-icon">⇅</span></th>
                            <th onclick="sortTable('historialTable', 1, false)" style="cursor: pointer; user-select: none;" title="Ordenar por empleado">Empleado <span class="sort-icon">⇅</span></th>
                            <th onclick="sortTable('historialTable', 2, false)" style="cursor: pointer; user-select: none;" title="Ordenar por puesto">Puesto <span class="sort-icon">⇅</span></th>
                            <th onclick="sortTable('historialTable', 3, false)" style="cursor: pointer; user-select: none;" title="Ordenar por sucursal">Sucursal <span class="sort-icon">⇅</span></th>
                            <th onclick="sortTable('historialTable', 4, false, true)" style="cursor: pointer; user-select: none;" title="Ordenar por fecha">Fecha <span class="sort-icon">⇅</span></th>
                            <th onclick="sortTable('historialTable', 5, false)" style="cursor: pointer; user-select: none;" title="Ordenar por tipo de incidencia">Incidencia <span class="sort-icon">⇅</span></th>
                            <th onclick="sortTable('historialTable', 6, false, true)" style="cursor: pointer; user-select: none;" title="Ordenar por fecha de registro">Fecha de Registro <span class="sort-icon">⇅</span></th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($savedIncidents as $inc)
                            <tr id="incident-row-{{ $inc->id }}">
                                <td>{{ $inc->N_Empleado }}</td>
                                <td class="font-semibold">{{ $inc->Nombre_Completo ?: 'Empleado #' . $inc->N_Empleado }}</td>
                                <td>{{ $inc->Nombre_Puesto ?: '—' }}</td>
                                <td>{{ $inc->Fisica ?: '—' }}</td>
                                <td>{{ \Carbon\Carbon::parse($inc->Fecha)->format('d/m/Y') }}</td>
                                <td>
                                    <span class="event-type-pill @if($inc->Tipo_Incidencia === 'Retardo') pill-retardo @elseif($inc->Tipo_Incidencia === 'Falta') pill-falta @elseif($inc->Tipo_Incidencia === 'Asistencia') pill-asistencia @else pill-justificado @endif">
                                        <span class="matrix-badge @if($inc->Tipo_Incidencia === 'Retardo') m-retardo @elseif($inc->Tipo_Incidencia === 'Falta') m-falta @elseif($inc->Tipo_Incidencia === 'Asistencia') m-asistencia @else m-justificado @endif" style="width: 16px; height: 16px; font-size: 0.65rem; margin-right: 0.35rem; display: inline-flex; vertical-align: middle; border-radius: 4px;">
                                            @if($inc->Tipo_Incidencia === 'Retardo') R
                                            @elseif($inc->Tipo_Incidencia === 'Falta') F
                                            @elseif($inc->Tipo_Incidencia === 'Asistencia') A
                                            @else J
                                            @endif
                                        </span>
                                        {{ $inc->Tipo_Incidencia }}
                                    </span>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($inc->Fecha_Creacion)->format('d/m/Y H:i') }}</td>
                                <td>
                                    @can('actions.incidencias_editar')
                                        <button type="button" class="btn-action-delete" onclick="openDeleteModal({{ $inc->id }})">
                                            Eliminar
                                        </button>
                                    @else
                                        —
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="no-records-row">No hay incidencias registradas en este rango de fechas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


</div>

<!-- MODAL PARA INGRESAR JUSTIFICACIÓN DE ELIMINACIÓN -->
<div id="deleteIncidentModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Justificación de Eliminación</h4>
            <button type="button" class="btn-close-modal" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Por favor ingresa la justificación obligatoria para anular esta incidencia.</p>
            <input type="hidden" id="delete-incident-id">
            
            <div class="form-group-modal">
                <label for="delete-justification">Motivo / Justificación:</label>
                <textarea id="delete-justification" rows="3" placeholder="Ej. El empleado justificó el retardo con pase médico o aviso de transporte..." class="form-control-modal"></textarea>
                <span class="error-msg-modal hidden" id="justification-error">La justificación debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeDeleteModal()">Cancelar</button>
            <button type="button" class="btn-danger" onclick="submitDeleteIncident()">Confirmar Eliminación</button>
        </div>
    </div>
</div>

<!-- MODAL PARA VER DETALLE DE ASISTENCIA/INCIDENCIA DESDE LA MATRIZ -->
<div id="matrixDetailModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 520px;">
        <div class="modal-header">
            <h4>Detalle de Asistencia</h4>
            <button type="button" class="btn-close-modal" onclick="closeMatrixDetailModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 0.85rem;">
                <div>
                    <span id="md-emp-id" class="font-semibold" style="color: var(--primary); font-size: 0.85rem;"># ---</span>
                    <h3 id="md-emp-name" style="font-size: 1.1rem; font-weight: 700; margin: 0.15rem 0;">---</h3>
                    <p id="md-emp-meta" style="font-size: 0.8rem; color: var(--text-muted); margin: 0;">---</p>
                </div>
                <div id="md-badge-container">
                    <!-- Dynamic Badge -->
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; margin-top: 0.5rem;">
                <div style="background-color: var(--bg-page); padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border-color);">
                    <span style="font-size: 0.725rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Fecha</span>
                    <div id="md-fecha" style="font-size: 0.9rem; font-weight: 700; margin-top: 0.2rem;">---</div>
                </div>
                <div style="background-color: var(--bg-page); padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border-color);">
                    <span style="font-size: 0.725rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Horario</span>
                    <div id="md-horario" style="font-size: 0.9rem; font-weight: 700; margin-top: 0.2rem;">---</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; margin-top: 0.5rem;">
                <div style="background-color: rgba(22, 163, 74, 0.05); padding: 0.75rem; border-radius: 8px; border: 1px solid rgba(22, 163, 74, 0.2);">
                    <span style="font-size: 0.725rem; font-weight: 600; color: var(--activo); text-transform: uppercase;">1ª Checada (Entrada)</span>
                    <div id="md-pchecada" style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 0.2rem;">—</div>
                </div>
                <div style="background-color: rgba(37, 99, 235, 0.05); padding: 0.75rem; border-radius: 8px; border: 1px solid rgba(37, 99, 235, 0.2);">
                    <span style="font-size: 0.725rem; font-weight: 600; color: #2563eb; text-transform: uppercase;">Última Checada (Salida)</span>
                    <div id="md-uchecada" style="font-size: 1.05rem; font-weight: 800; color: var(--text-main); margin-top: 0.2rem;">—</div>
                </div>
            </div>

            <div id="md-comida-section" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; margin-top: 0.5rem;">
                <div style="background-color: rgba(245, 158, 11, 0.07); padding: 0.7rem; border-radius: 8px; border: 1px solid rgba(245, 158, 11, 0.25);">
                    <span style="font-size: 0.72rem; font-weight: 600; color: #b45309; text-transform: uppercase;">Salida a comer</span>
                    <div id="md-salida-comida" style="font-size: 0.98rem; font-weight: 800; color: var(--text-main); margin-top: 0.2rem;">—</div>
                </div>
                <div style="background-color: rgba(14, 165, 233, 0.07); padding: 0.7rem; border-radius: 8px; border: 1px solid rgba(14, 165, 233, 0.25);">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.35rem;">
                        <span style="font-size: 0.72rem; font-weight: 600; color: #0369a1; text-transform: uppercase;">Regreso de comer</span>
                        <span id="md-tiempo-comida" style="font-size: 0.7rem; font-weight: 700; color: #0369a1;"></span>
                    </div>
                    <div id="md-regreso-comida" style="font-size: 0.98rem; font-weight: 800; color: var(--text-main); margin-top: 0.2rem;">—</div>
                </div>
            </div>

            <div style="background-color: var(--bg-page); padding: 0.85rem; border-radius: 8px; border: 1px solid var(--border-color); margin-top: 0.5rem;">
                <span style="font-size: 0.725rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Estado y Observaciones</span>
                <p id="md-obs" style="font-size: 0.85rem; color: var(--text-main); margin-top: 0.35rem; line-height: 1.4;">---</p>
            </div>

            <!-- Justificación registrada (visible para todos si existe) -->
            <div id="md-justification-view-section" style="margin-top: 0.75rem; border-top: 1px solid var(--border-color); padding-top: 0.75rem; display: none;">
                <span style="font-size: 0.725rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Justificación registrada</span>
                <p id="md-justification-view-text" style="font-size: 0.85rem; color: var(--text-main); margin-top: 0.25rem; font-style: italic; background-color: rgba(0, 0, 0, 0.02); padding: 0.5rem; border-radius: 6px; border: 1px dashed var(--border-color);"></p>
            </div>

            <!-- Solicitud pendiente de visto bueno (visible si existe una para este día) -->
            <div id="md-pending-section" style="margin-top: 0.75rem; background-color: rgba(217, 119, 6, 0.08); border: 1px solid rgba(217, 119, 6, 0.35); border-radius: 10px; padding: 0.85rem; display: none;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.4rem;">
                    <span style="font-size: 0.75rem; font-weight: 700; color: #b45309; text-transform: uppercase;">⏳ Solicitud pendiente de visto bueno</span>
                    <span id="md-pending-tipo" class="event-type-pill pill-retardo">---</span>
                </div>
                <p id="md-pending-justificacion" style="font-size: 0.84rem; color: var(--text-main); margin: 0.25rem 0; line-height: 1.4;"></p>
                <div id="md-pending-meta" style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.35rem;"></div>
@can('actions.incidencias_aprobar')
                    <div style="display: flex; gap: 0.5rem; margin-top: 0.75rem;">
                        <button type="button" class="btn-action-approve" onclick="approveCurrentModalSolicitud(this)" style="padding: 0.45rem 0.9rem; font-size: 0.8rem;">
                            ✓ Aprobar y Aplicar
                        </button>
                        <button type="button" class="btn-action-delete" onclick="rejectCurrentModalSolicitud()" style="padding: 0.45rem 0.9rem; font-size: 0.8rem;">
                            ✕ Rechazar
                        </button>
                    </div>
                @endcan
            </div>
        </div>
        <div class="modal-footer">
            <div style="display: flex; justify-content: space-between; width: 100%; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    @can('actions.incidencias_solicitar')
                    <button type="button" id="md-btn-solicitar" class="btn-primary-action" onclick="openMatrixEditFromDetail()" style="padding: 0.5rem 0.95rem; font-size: 0.82rem; height: auto;">
                        Solicitar cambio / Justificar
                    </button>
                    @endcan
                    @can('actions.incidencias_editar')
                    <button type="button" class="btn-rh-direct" onclick="openDirectRhCodeFromDetail()">
                        Código RH (PCS/PSS/SUSP/FEST)
                    </button>
                    @endcan
                </div>
                <button type="button" class="btn-secondary" onclick="closeMatrixDetailModal()">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@can('actions.incidencias_solicitar')
<!-- MODAL PARA SOLICITAR CAMBIO/JUSTIFICACIÓN DE ASISTENCIA -->
<div id="matrixEditModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 480px;">
        <div class="modal-header">
            <h4>Solicitar Cambio / Justificación</h4>
            <button type="button" class="btn-close-modal" onclick="closeMatrixEditModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; margin-bottom: 0.25rem;">
                <h5 id="me-emp-name" style="font-size: 0.95rem; font-weight: 700; margin: 0; color: var(--text-main);">---</h5>
                <p id="me-emp-meta" style="font-size: 0.8rem; color: var(--text-muted); margin: 0.15rem 0 0 0;">Fecha: ---</p>
            </div>

            <div style="background-color: rgba(217, 119, 6, 0.08); border: 1px solid rgba(217, 119, 6, 0.25); color: #92400e; padding: 0.6rem 0.75rem; border-radius: 8px; font-size: 0.78rem; line-height: 1.35;">
                Esta solicitud se enviará a revisión y <strong>solo se aplicará cuando RH o Admin le dé el visto bueno</strong>.
            </div>
            
            <input type="hidden" id="me-edit-emp">
            <input type="hidden" id="me-edit-fecha">
            
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div>
                    <label for="me-edit-tipo" style="font-size: 0.8rem; font-weight: 600; color: var(--text-main);">Estado solicitado:</label>
                    <select id="me-edit-tipo" class="form-control" style="width: 100%; margin-top: 0.25rem; padding: 0.45rem; border: 1px solid var(--border-color); border-radius: 6px; background-color: var(--bg-card); color: var(--text-main);">
                        <option value="Asistencia">Asistencia</option>
                        <option value="Falta">Falta</option>
                        <option value="Justificado">Justificado</option>
                    </select>
                </div>
                <div>
                    <label for="me-edit-justificacion-text" style="font-size: 0.8rem; font-weight: 600; color: var(--text-main);">Justificación / Motivo (obligatorio):</label>
                    <textarea id="me-edit-justificacion-text" class="form-control" rows="3" style="width: 100%; margin-top: 0.25rem; padding: 0.45rem; border: 1px solid var(--border-color); border-radius: 6px; background-color: var(--bg-card); color: var(--text-main); font-family: inherit;" placeholder="Ej. Presentó justificante médico o aviso de retraso..."></textarea>
                    <span class="error-msg-modal hidden" id="me-justificacion-error">La justificación debe tener al menos 4 caracteres.</span>
                </div>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 0.5rem;">
            <button type="button" class="btn-secondary" onclick="closeMatrixEditModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="saveMatrixJustification(this)" style="height: auto; padding: 0.55rem 1.25rem;">
                Enviar Solicitud
            </button>
        </div>
    </div>
</div>
@endcan

@can('actions.incidencias_editar')
<!-- MODAL PARA APLICAR CÓDIGO RH DIRECTO (SIN AUTORIZACIÓN) -->
<div id="directRhCodeModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in" style="max-width: 470px;">
        <div class="modal-header">
            <h4>Aplicar Código RH Directo</h4>
            <button type="button" class="btn-close-modal" onclick="closeDirectRhCodeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem;">
                <h5 id="drh-emp-name" style="font-size: 0.95rem; font-weight: 700; margin: 0; color: var(--text-main);">---</h5>
                <p id="drh-emp-meta" style="font-size: 0.8rem; color: var(--text-muted); margin: 0.15rem 0 0 0;">Fecha: ---</p>
            </div>

            <div style="background-color: rgba(37, 99, 235, 0.08); border: 1px solid rgba(37, 99, 235, 0.25); color: #1e40af; padding: 0.6rem 0.75rem; border-radius: 8px; font-size: 0.78rem; line-height: 1.35;">
                Estos códigos especiales se aplican <strong>directamente</strong> en la asistencia y en el formato de Prenómina (sin pasar por solicitud).
            </div>

            <input type="hidden" id="drh-emp">
            <input type="hidden" id="drh-fecha">

            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <div>
                    <label for="drh-tipo" style="font-size: 0.8rem; font-weight: 600; color: var(--text-main);">Código de Prenómina:</label>
                    <select id="drh-tipo" class="form-control" style="width: 100%; margin-top: 0.25rem;">
                        <option value="PCS">PCS — Permiso con goce de sueldo</option>
                        <option value="PSS">PSS — Permiso sin goce de sueldo</option>
                        <option value="SUSP">SUSP — Suspensión</option>
                        <option value="FEST">FEST — Día festivo</option>
                        <option value="INC INT">INC INT — Incapacidad interna</option>
                    </select>
                </div>
                <div>
                    <label for="drh-justificacion" style="font-size: 0.8rem; font-weight: 600; color: var(--text-main);">Comentario / Nota (opcional):</label>
                    <textarea id="drh-justificacion" rows="3" class="form-control-modal" placeholder="Ej. Memorándum autorizado, día festivo oficial..."></textarea>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeDirectRhCodeModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitDirectRhCode(this)" style="height: auto; padding: 0.55rem 1.2rem;">
                Aplicar Directamente
            </button>
        </div>
    </div>
</div>

<!-- MODAL PARA DESCARGAR PRENÓMINA (.XLSX) -->
<div id="prenominaExportModal" class="modal-overlay hidden" onclick="if (event.target === this) closePrenominaModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 500px;">
        <div class="modal-header">
            <h4>Descargar Prenómina (.xlsx)</h4>
            <button type="button" class="btn-close-modal" onclick="closePrenominaModal()">&times;</button>
        </div>
        <form method="GET" action="{{ route('incidencias.exportarPrenomina') }}" onsubmit="closePrenominaModal()">
            <div class="modal-body">
                <p class="modal-desc">Genera el archivo nativo de Excel con la estructura semanal de Prenómina (nomenclatura, fórmulas de DÍAS / SÉPTIMO / TOTAL y columnas de Horas Extras).</p>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group-modal">
                        <label for="pn-start">Inicio (Miércoles):</label>
                        <input type="date" id="pn-start" name="start_date" class="form-control-modal" required onchange="onPrenominaStartChange()">
                    </div>
                    <div class="form-group-modal">
                        <label for="pn-end">Fin (Martes):</label>
                        <input type="date" id="pn-end" name="end_date" class="form-control-modal" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group-modal">
                        <label for="pn-semana">Número de Semana:</label>
                        <input type="number" id="pn-semana" name="semana" min="1" max="53" class="form-control-modal" required>
                    </div>
                    <div class="form-group-modal">
                        <label for="pn-tipo-pago">Tipo de Pago:</label>
                        {{-- Candado por tipo de pago (12-15): solo los grupos que su rol puede gestionar;
                             "Todos" solo con los dos (el servidor revisa lo mismo) --}}
                        @php $tiposPn = auth()->user()?->tiposPagoPermitidos() ?? []; @endphp
                        <select id="pn-tipo-pago" name="tipo_pago" class="form-control-modal">
                            @if(in_array('Semanal', $tiposPn, true))<option value="Semanal" selected>Semanal</option>@endif
                            @if(in_array('Quincenal', $tiposPn, true))<option value="Quincenal">Quincenal</option>@endif
                            @if(count($tiposPn) === 2)<option value="Todos">Todos</option>@endif
                            @if(count($tiposPn) === 0)<option value="" disabled selected>Tu rol no puede exportar prenómina (sin permiso Quincenal/Semanal)</option>@endif
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group-modal">
                        <label for="pn-sucursal">Sucursal (opcional):</label>
                        <select id="pn-sucursal" name="sucursal" class="form-control-modal">
                            <option value="">-- Todas --</option>
                            @foreach($sucursalesList as $suc)
                                <option value="{{ $suc }}" {{ $sel_sucursal == $suc ? 'selected' : '' }}>{{ $suc }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group-modal">
                        <label for="pn-depto">Departamento (opcional):</label>
                        <select id="pn-depto" name="departamento" class="form-control-modal">
                            <option value="">-- Todos --</option>
                            @foreach($departamentosList as $dep)
                                <option value="{{ $dep }}" {{ $sel_departamento == $dep ? 'selected' : '' }}>{{ $dep }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closePrenominaModal()">Cancelar</button>
                <button type="submit" class="btn-prenomina-export" style="height: auto; padding: 0.55rem 1.2rem;">
                    Descargar .xlsx
                </button>
            </div>
        </form>
    </div>
</div>
@endcan

@can('actions.incidencias_aprobar')
<!-- MODAL PARA RECHAZAR SOLICITUD DE INCIDENCIA -->
<div id="rejectSolicitudModal" class="modal-overlay hidden">
    <div class="modal-content card animate-fade-in">
        <div class="modal-header">
            <h4>Rechazar Solicitud de Incidencia</h4>
            <button type="button" class="btn-close-modal" onclick="closeRejectSolicitudModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-desc">Indica el motivo del rechazo. La incidencia original del empleado permanecerá sin cambios.</p>
            <input type="hidden" id="reject-solicitud-id">
            <div class="form-group-modal">
                <label for="reject-solicitud-reason">Motivo de rechazo (obligatorio):</label>
                <textarea id="reject-solicitud-reason" rows="3" placeholder="Ej. No cuenta con comprobante o el aviso fue fuera de tiempo..." class="form-control-modal"></textarea>
                <span class="error-msg-modal hidden" id="reject-solicitud-error">El motivo debe tener al menos 4 caracteres.</span>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeRejectSolicitudModal()">Cancelar</button>
            <button type="button" class="btn-danger" id="btn-confirm-reject-solicitud" onclick="submitRejectSolicitud(this)">Confirmar Rechazo</button>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<style>
    /* Estilos del Módulo de Incidencias */
    .incidencias-container {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        animation: fadeIn 0.4s ease;
    }

    .sort-icon {
        font-size: 0.85rem;
        opacity: 0.6;
        margin-left: 4px;
        user-select: none;
    }

    /* Sticky columns para la matriz de asistencia */
    .matrix-grid-table {
        position: relative;
    }

    .matrix-grid-table th.sticky-col {
        position: sticky;
        left: 0;
        z-index: 10;
        background-color: var(--bg-page);
        border-right: 1px solid var(--border-color);
    }

    .matrix-grid-table td.sticky-col {
        position: sticky;
        left: 0;
        z-index: 8;
        background-color: var(--bg-card);
        border-right: 1px solid var(--border-color);
    }

    .matrix-grid-table th.first-header, 
    .matrix-grid-table td.first-cell {
        left: 0;
        min-width: 80px;
        z-index: 11; /* mayor que second-cell para superponerse */
    }

    .matrix-grid-table th.second-header, 
    .matrix-grid-table td.second-cell {
        left: 80px;
        min-width: 240px;
        box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
    }

    /* Badges de la matriz */
    .matrix-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        border-radius: 4px;
        font-size: 0.7rem;
        font-weight: 800;
        line-height: 1;
    }

    .m-asistencia { background-color: #dcfce7; color: #16a34a; border: 1px solid rgba(22, 163, 74, 0.2); }
    .m-retardo { background-color: #fef9c3; color: #ca8a04; border: 1px solid rgba(202, 138, 4, 0.2); }
    .m-falta { background-color: #fee2e2; color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.2); }
    .m-justificado { background-color: #e0f2fe; color: #0369a1; border: 1px solid rgba(3, 105, 161, 0.2); }
    .m-vacacion { background-color: #dbeafe; color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.2); }
    .m-incapacity { background-color: #f3e8ff; color: #9333ea; border: 1px solid rgba(147, 51, 234, 0.2); }
    .m-descanso { background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color); opacity: 0.6; }
    .m-baja { background-color: #ffe4e6; color: #be123c; border: 1px solid #fda4af; }
    tr.matrix-row-baja td { background-color: rgba(244, 63, 94, 0.055) !important; }
    tr.matrix-row-baja td.sticky-col { background-color: #fff1f2 !important; }
    [data-theme="dark"] tr.matrix-row-baja td { background-color: rgba(244, 63, 94, 0.12) !important; }
    [data-theme="dark"] tr.matrix-row-baja td.sticky-col { background-color: #2b1822 !important; }
    .badge-emp-baja {
        display: inline-flex; align-items: center; margin-left: 5px; padding: 0.1rem 0.42rem;
        border-radius: 9999px; font-size: 0.64rem; font-weight: 800;
        background-color: #ffe4e6; color: #be123c; border: 1px solid #fda4af; vertical-align: middle;
    }
    [data-theme="dark"] .badge-emp-baja { background-color: rgba(244, 63, 94, 0.25); color: #fda4af; border-color: rgba(244, 63, 94, 0.45); }
    .baja-last-punch { font-size: 0.68rem; font-weight: 600; color: #be123c; margin-top: 2px; }
    [data-theme="dark"] .baja-last-punch { color: #fda4af; }
    .m-rh-code {
        background-color: #ede9fe;
        color: #5b21b6;
        border: 1px solid rgba(109, 40, 217, 0.25);
        width: auto;
        min-width: 24px;
        padding: 0 4px;
        font-size: 0.62rem;
    }

    .btn-prenomina-export {
        background-color: #1d4ed8;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.1rem;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        height: 38px;
        transition: background-color var(--transition-speed) ease;
    }
    .btn-prenomina-export:hover { background-color: #1e40af; }

    .btn-rh-direct {
        background-color: rgba(109, 40, 217, 0.1);
        color: #5b21b6;
        border: 1px solid rgba(109, 40, 217, 0.28);
        border-radius: 8px;
        padding: 0.5rem 0.85rem;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-rh-direct:hover { background-color: #6d28d9; color: #ffffff; }

    .matrix-retardo-wrap {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
        line-height: 1;
    }

    .matrix-retardo-hora {
        font-size: 0.62rem;
        font-weight: 700;
        color: #a16207;
        letter-spacing: -0.02em;
        white-space: nowrap;
    }

    .badge-min-tarde {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.2rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 700;
        background-color: #fef3c7;
        color: #b45309;
        border: 1px solid rgba(217, 119, 6, 0.28);
    }

    .badge-min-tarde-zero {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
        opacity: 0.75;
    }

    .date-header-cell {
        text-align: center;
        min-width: 34px;
        padding: 0.5rem 0.25rem !important;
        font-size: 0.725rem !important;
    }

    .matrix-cell-code {
        position: relative;
        padding: 0.35rem 0.25rem !important;
        cursor: pointer;
        transition: background-color var(--transition-speed) ease;
    }

    .matrix-cell-code.has-pending-solicitud {
        background-color: rgba(245, 158, 11, 0.12);
    }

    .pending-dot {
        position: absolute;
        top: 3px;
        right: 3px;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #f59e0b;
        box-shadow: 0 0 0 2px var(--bg-card);
    }

    .tab-badge-pending {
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
        line-height: 1;
    }

    .sol-filter-pill {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        border-radius: 9999px;
        padding: 0.3rem 0.75rem;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all var(--transition-speed) ease;
    }

    .sol-filter-pill:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .sol-filter-pill.active {
        background-color: var(--primary);
        border-color: var(--primary);
        color: #ffffff;
    }

    .badge-pending-req {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.725rem;
        font-weight: 700;
        background-color: rgba(245, 158, 11, 0.14);
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.35);
    }

    .btn-action-approve {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.35rem 0.65rem;
        font-size: 0.725rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        background-color: rgba(22, 163, 74, 0.1);
        color: var(--activo);
        border: 1px solid rgba(22, 163, 74, 0.25);
        transition: all var(--transition-speed) ease;
    }

    .btn-action-approve:hover {
        background-color: var(--activo);
        color: #ffffff;
    }

    .matrix-cell-code:hover {
        background-color: rgba(59, 130, 246, 0.12) !important;
    }

    .btn-excel-export {
        background-color: #16a34a;
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.25rem;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        height: 38px;
        transition: background-color var(--transition-speed) ease;
    }

    .btn-excel-export:hover {
        background-color: #15803d;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Cabecera del Panel */
    .incidencias-header-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        box-shadow: var(--shadow-sm);
    }

    .header-icon-box {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, var(--baja) 0%, #a855f7 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.15);
    }

    .header-text-box h1 {
        font-size: 1.4rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        margin-bottom: 0.25rem;
    }

    .header-text-box p {
        font-size: 0.875rem;
        color: var(--text-muted);
    }

    /* Pestañas */
    .incidencias-tabs {
        display: flex;
        gap: 0.5rem;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 1px;
    }

    .tab-btn {
        background: none;
        border: none;
        padding: 0.85rem 1.25rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        border-bottom: 2px solid transparent;
        transition: all var(--transition-speed) ease;
    }

    .tab-btn svg {
        color: var(--text-muted);
        transition: color var(--transition-speed) ease;
    }

    .tab-btn:hover {
        color: var(--primary);
    }

    .tab-btn:hover svg {
        color: var(--primary);
    }

    .tab-btn.active {
        color: var(--primary);
        border-bottom-color: var(--primary);
    }

    .tab-btn.active svg {
        color: var(--primary);
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }

    /* Tarjeta de Controles */
    .control-filters-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 1.25rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1rem;
    }

    .filters-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        align-items: flex-end;
    }

    .filters-form {
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        align-items: flex-end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .filter-group label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }

    .form-control {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        font-family: inherit;
        font-size: 0.875rem;
        color: var(--text-main);
        outline: none;
        min-width: 180px;
        transition: border-color var(--transition-speed) ease;
    }

    .form-control:focus {
        border-color: var(--primary);
    }

    /* Botones principales */
    .btn-primary-action, .btn-filter-submit {
        background-color: var(--primary);
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.25rem;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        height: 38px;
        transition: background-color var(--transition-speed) ease;
    }

    .btn-primary-action:hover, .btn-filter-submit:hover {
        background-color: var(--primary-hover);
    }

    /* Caja de Alerta */
    .alert-box-error {
        background-color: rgba(220, 38, 38, 0.05);
        border: 1px solid rgba(220, 38, 38, 0.15);
        color: var(--baja);
        padding: 1rem;
        border-radius: 12px;
        display: flex;
        gap: 0.75rem;
        align-items: center;
        margin-bottom: 1rem;
        animation: fadeIn 0.3s ease;
    }

    .alert-box-warning {
        background-color: rgba(217, 119, 6, 0.05);
        border: 1px solid rgba(217, 119, 6, 0.15);
        color: #b45309;
        padding: 1rem;
        border-radius: 12px;
        display: flex;
        gap: 0.75rem;
        align-items: center;
        margin-bottom: 1rem;
        animation: fadeIn 0.3s ease;
    }

    .alert-icon {
        font-size: 1.25rem;
    }

    .alert-message {
        font-size: 0.85rem;
        line-height: 1.4;
    }

    /* Contenedor de Tabla */
    .table-container-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .table-header-toolbar {
        padding: 1.25rem;
        border-bottom: 1px solid var(--border-color);
    }

    .flex-between {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .matrix-pagination-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.75rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.8rem;
        color: var(--text-muted);
    }

    .matrix-legend-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.55rem 0.9rem;
        padding: 0.65rem 1.25rem;
        background-color: var(--bg-page);
        border-bottom: 1px solid var(--border-color);
        font-size: 0.74rem;
        color: var(--text-muted);
    }

    .matrix-legend-title {
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--text-main);
        font-size: 0.7rem;
    }

    .matrix-legend-items {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem 0.85rem;
    }

    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        white-space: nowrap;
        font-weight: 500;
    }

    .legend-pending-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background-color: #f59e0b;
    }

    .matrix-pagination-bar .btn-secondary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .table-toolbar-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--text-main);
    }

    .search-input-box {
        position: relative;
        width: 100%;
        max-width: 480px;
    }

    .search-input-box.compact {
        max-width: 320px;
    }

    .search-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        pointer-events: none;
    }

    .search-input-box input {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.5rem 1rem 0.5rem 2.25rem;
        font-family: inherit;
        font-size: 0.85rem;
        color: var(--text-main);
        outline: none;
        transition: border-color var(--transition-speed) ease;
    }

    .search-input-box input:focus {
        border-color: var(--primary);
    }

    /* Tabla */
    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .premium-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.875rem;
    }

    .premium-table th {
        background-color: var(--bg-page);
        color: var(--text-muted);
        font-weight: 600;
        padding: 0.85rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .premium-table td {
        padding: 0.85rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
        color: var(--text-main);
    }

    .premium-table tr:last-child td {
        border-bottom: none;
    }

    .premium-table tr:hover td {
        background-color: var(--bg-card-hover);
    }

    .font-semibold {
        font-weight: 600;
    }

    .no-records-row {
        text-align: center;
        padding: 3rem !important;
        color: var(--text-muted);
        font-style: italic;
    }

    /* Loader */
    .loader-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 4rem 1rem;
        gap: 0.75rem;
        color: var(--text-muted);
        text-align: center;
    }

    .spinner {
        width: 36px;
        height: 36px;
        border: 3px solid var(--border-color);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Progreso por checador dentro del loader de "Todos los Checadores" */
    .loader-progress-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 0.4rem;
        max-width: 700px;
        width: 100%;
        margin-top: 0.75rem;
    }

    .loader-progress-item {
        font-size: 0.8rem;
        color: var(--text-muted);
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.4rem 0.65rem;
        text-align: left;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .loader-progress-icon {
        margin-right: 0.3rem;
    }

    .loader-progress-error {
        font-size: 0.7rem;
        color: var(--baja);
    }

    /* Caja de estado vacío */
    .empty-state-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 4rem 1rem;
        gap: 0.5rem;
        color: var(--text-muted);
    }

    .empty-state-icon {
        font-size: 2.5rem;
    }

    .empty-state-card h4 {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--text-main);
    }

    .empty-state-card p {
        font-size: 0.875rem;
        max-width: 320px;
    }

    /* Badges de Estado */
    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.725rem;
        font-weight: 700;
    }

    .badge-ontime { background-color: rgba(22, 163, 74, 0.1); color: var(--activo); }
    .badge-retardo { background-color: rgba(217, 119, 6, 0.1); color: var(--pendiente); }
    .badge-falta { background-color: rgba(220, 38, 38, 0.1); color: var(--baja); }
    .badge-vacation { background-color: rgba(59, 130, 246, 0.1); color: #2563eb; }
    .badge-incapacity { background-color: rgba(168, 85, 247, 0.1); color: #9333ea; }
    .badge-off { background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted); }

    /* Pillas de incidencias */
    .event-type-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.725rem;
        font-weight: 700;
    }

    .pill-retardo { background-color: #fef9c3; color: #ca8a04; border: 1px solid rgba(202, 138, 4, 0.2); }
    .pill-falta { background-color: #fee2e2; color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.2); }
    .pill-asistencia { background-color: #dcfce7; color: #16a34a; border: 1px solid rgba(22, 163, 74, 0.2); }
    .pill-justificado { background-color: #e0f2fe; color: #0369a1; border: 1px solid rgba(3, 105, 161, 0.2); }

    /* Chips de resumen del reporte "Sin checar" */
    .chips-row-reportes {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
    }

    .chip-reporte {
        padding: 0.4rem 0.85rem;
        border-radius: 9999px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .chip-falta { background-color: rgba(220, 38, 38, 0.1); color: var(--baja); }
    .chip-entrada { background-color: rgba(217, 119, 6, 0.1); color: var(--pendiente); }
    .chip-salida { background-color: rgba(217, 119, 6, 0.1); color: var(--pendiente); }
    .chip-sinconciliar { background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted); }

    /* Botones de acción */
    .btn-action-retardo, .btn-action-falta, .btn-action-justificado, .btn-action-delete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.35rem 0.65rem;
        font-size: 0.725rem;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all var(--transition-speed) ease;
    }

    .btn-action-retardo {
        background-color: rgba(217, 119, 6, 0.08);
        color: var(--pendiente);
        border-color: rgba(217, 119, 6, 0.15);
    }
    .btn-action-retardo:hover {
        background-color: var(--pendiente);
        color: white;
    }

    .btn-action-falta {
        background-color: rgba(220, 38, 38, 0.08);
        color: var(--baja);
        border-color: rgba(220, 38, 38, 0.15);
    }
    .btn-action-falta:hover {
        background-color: var(--baja);
        color: white;
    }

    .btn-action-justificado {
        background-color: var(--bg-page);
        color: var(--text-muted);
        border-color: var(--border-color);
    }
    .btn-action-justificado:hover {
        border-color: var(--primary);
        color: var(--primary);
        background-color: var(--primary-light);
    }

    .btn-action-delete {
        background-color: rgba(220, 38, 38, 0.08);
        color: var(--baja);
        border: 1px solid rgba(220, 38, 38, 0.15);
    }

    .btn-action-delete:hover {
        background-color: var(--baja);
        color: white;
    }

    .badge-logged {
        font-size: 0.725rem;
        font-weight: 700;
        color: var(--activo);
        background-color: rgba(22, 163, 74, 0.08);
        padding: 0.25rem 0.5rem;
        border-radius: 6px;
        border: 1px solid rgba(22, 163, 74, 0.15);
    }

    /* ----- MODAL STYLES ----- */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        /* sin backdrop-filter (12-16): desenfocar páginas grandes hacía muy lentos los modales */
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        transition: opacity var(--transition-speed) ease;
    }

    .modal-content {
        max-width: 480px;
        width: 100%;
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .modal-header {
        padding: 1.25rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .modal-header h4 {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--text-main);
    }

    .btn-close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: var(--text-muted);
        cursor: pointer;
        line-height: 1;
    }

    .btn-close-modal:hover {
        color: var(--baja);
    }

    .modal-body {
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .modal-desc {
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    .form-group-modal {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .form-group-modal label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-muted);
    }

    .form-control-modal {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.6rem 0.75rem;
        font-family: inherit;
        font-size: 0.875rem;
        color: var(--text-main);
        outline: none;
        resize: vertical;
        transition: border-color var(--transition-speed) ease;
    }

    .form-control-modal:focus {
        border-color: var(--primary);
    }

    .error-msg-modal {
        font-size: 0.75rem;
        color: var(--baja);
        font-weight: 500;
        margin-top: 0.15rem;
    }

    .modal-footer {
        padding: 1rem 1.25rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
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
        transition: all var(--transition-speed) ease;
    }

    .btn-secondary:hover {
        background-color: var(--bg-card-hover);
    }

    .btn-danger {
        background-color: var(--baja);
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.825rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color var(--transition-speed) ease;
    }

    .btn-danger:hover {
        background-color: #b91c1c;
    }

    .hidden {
        display: none !important;
    }

    /* ===== Responsive Móvil ===== */
    @media (max-width: 768px) {
        .incidencias-container { gap: 0.9rem; }
        .incidencias-header-card {
            padding: 1rem;
            gap: 0.85rem;
        }
        .header-icon-box {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
        }
        .header-text-box h1 { font-size: 1.08rem; }
        .header-text-box p { font-size: 0.78rem; }

        .incidencias-tabs {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            gap: 0.15rem;
        }
        .tab-btn {
            white-space: nowrap;
            padding: 0.65rem 0.85rem;
            font-size: 0.8rem;
        }

        .control-filters-card { padding: 0.9rem; }
        .filters-form {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.65rem;
        }
        .filter-group {
            width: 100%;
            min-width: 0;
        }
        .filter-group .form-control {
            width: 100%;
        }
        .btn-filter-submit,
        .btn-excel-export {
            width: 100%;
            justify-content: center;
        }

        .table-container-card { padding: 0.85rem; border-radius: 12px; }
        .table-header-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0.65rem;
        }
        .search-input-box,
        .search-input-box.compact {
            width: 100% !important;
            max-width: none !important;
        }
        .search-input-box input { width: 100%; }
        .matrix-legend-bar {
            padding: 0.55rem 0.65rem;
            gap: 0.35rem;
            font-size: 0.7rem;
        }

        /* Matriz de Asistencia: ocultar columnas secundarias y dejar solo Nombre fijo + Min. Tarde + Días */
        .matrix-grid-table th:nth-child(1),
        .matrix-grid-table td:nth-child(1),
        .matrix-grid-table th:nth-child(3),
        .matrix-grid-table td:nth-child(3),
        .matrix-grid-table th:nth-child(4),
        .matrix-grid-table td:nth-child(4),
        .matrix-grid-table th:nth-child(5),
        .matrix-grid-table td:nth-child(5) {
            display: none;
        }
        .matrix-grid-table th.second-header,
        .matrix-grid-table td.second-cell {
            left: 0 !important;
            min-width: 145px !important;
            max-width: 170px !important;
            font-size: 0.74rem;
            padding: 0.5rem 0.55rem !important;
            white-space: normal;
            line-height: 1.25;
        }
        .matrix-grid-table th,
        .matrix-grid-table td {
            padding: 0.45rem 0.35rem !important;
            font-size: 0.74rem;
        }

        /* Solicitudes e Historial a tarjetas en móvil */
        #solicitudesTable,
        #solicitudesTable tbody,
        #historialTable,
        #historialTable tbody {
            display: block;
            width: 100%;
        }
        #solicitudesTable thead,
        #historialTable thead {
            display: none;
        }
        #solicitudesTable tbody tr.solicitud-row,
        #historialTable tbody tr {
            display: block;
            background-color: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.85rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        #solicitudesTable tbody tr.solicitudes-empty-default,
        #solicitudesTable tbody tr#solicitudes-empty-filtered {
            display: block;
            background: none;
            border: none;
            padding: 0;
        }
        #solicitudesTable tbody tr.solicitud-row td,
        #historialTable tbody tr td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            padding: 0.35rem 0 !important;
            border-bottom: 1px dashed var(--border-color);
            white-space: normal !important;
            text-align: right;
            font-size: 0.82rem;
        }
        #solicitudesTable tbody tr.solicitud-row td:last-child,
        #historialTable tbody tr td:last-child {
            border-bottom: none;
            padding-top: 0.6rem !important;
            justify-content: flex-end;
        }

        /* Tarjeta de Solicitudes (#solicitudesTable) */
        #solicitudesTable tbody tr.solicitud-row td:nth-child(1) {
            display: block;
            text-align: left;
            padding-top: 0 !important;
            padding-bottom: 0.5rem !important;
            border-bottom: 1px solid var(--border-color);
        }
        #solicitudesTable tbody tr.solicitud-row td:nth-child(2)::before { content: "Fecha"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #solicitudesTable tbody tr.solicitud-row td:nth-child(3)::before { content: "Cambio"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #solicitudesTable tbody tr.solicitud-row td:nth-child(4)::before { content: "Motivo"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; flex-shrink: 0; }
        #solicitudesTable tbody tr.solicitud-row td:nth-child(5)::before { content: "Solicitó"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; flex-shrink: 0; }
        #solicitudesTable tbody tr.solicitud-row td:nth-child(6)::before { content: "Estatus"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; flex-shrink: 0; }

        /* Tarjeta de Historial (#historialTable) */
        #historialTable tbody tr td:nth-child(1) { display: none; }
        #historialTable tbody tr td:nth-child(2) {
            display: block;
            text-align: left;
            padding-top: 0 !important;
            padding-bottom: 0.5rem !important;
            border-bottom: 1px solid var(--border-color);
        }
        #historialTable tbody tr td:nth-child(3)::before { content: "Puesto"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; flex-shrink: 0; }
        #historialTable tbody tr td:nth-child(4)::before { content: "Sucursal"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #historialTable tbody tr td:nth-child(5)::before { content: "Fecha"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #historialTable tbody tr td:nth-child(6)::before { content: "Incidencia"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #historialTable tbody tr td:nth-child(7)::before { content: "Registro"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Lo calcula el servidor según los permisos del rol
    const PUEDE_EDITAR_INCIDENCIAS = @json(auth()->user()->can('actions.incidencias_editar'));
    const PUEDE_SOLICITAR_INCIDENCIAS = @json(auth()->user()->can('actions.incidencias_solicitar'));
    const PUEDE_APROBAR_INCIDENCIAS = @json(auth()->user()->can('actions.incidencias_aprobar'));
    const HIKCENTRAL_CONFIGURED = @json(!empty($hikCentralConfigured));
    const HOY_MX = @json(now('America/Mexico_City')->toDateString());
    window.hikMatchedEmpSet = null;
    let matrixSyncInFlight = false;
    // Conmutar pestañas (Tabs)
    function switchTab(tabId, buttonEl) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
        
        document.getElementById(tabId).classList.add('active');
        buttonEl.classList.add('active');

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);

        // Reportes de Asistencia solo lee de la BD (nunca llama al checador), se puede cargar solo.
        if (tabId === 'reportes-tab') {
            fetchReporteSinChecar();
            fetchReportePuntualidad();
        }
    }

    window.liveChecadas = window.liveChecadas || {};

    // --- PESTAÑA 2: HISTORIAL DE INCIDENCIAS ---

    // Filtrar tabla historial localmente en tiempo real
    function filterHistorialTable() {
        const input = document.getElementById("historialSearch").value.toLowerCase();
        const table = document.getElementById("historialTable");
        const rows = table.getElementsByTagName("tbody")[0].getElementsByTagName("tr");

        for (let i = 0; i < rows.length; i++) {
            let cells = rows[i].getElementsByTagName("td");
            let rowContainsFilter = false;

            // Buscador en todas las celdas
            for (let j = 0; j < cells.length; j++) {
                if (cells[j]) {
                    let cellText = cells[j].textContent || cells[j].innerText;
                    if (cellText.toLowerCase().includes(input)) {
                        rowContainsFilter = true;
                        break;
                    }
                }
            }

            if (rows[i].cells[0].classList.contains('no-records-row')) continue;
            rows[i].style.display = rowContainsFilter ? "" : "none";
        }
    }

    // --- LÓGICA DE MODAL DE ELIMINACIÓN DE INCIDENCIAS ---

    function openDeleteModal(id) {
        document.getElementById('delete-incident-id').value = id;
        document.getElementById('delete-justification').value = '';
        document.getElementById('justification-error').classList.add('hidden');
        document.getElementById('deleteIncidentModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('deleteIncidentModal').classList.add('hidden');
    }

    function submitDeleteIncident() {
        const id = document.getElementById('delete-incident-id').value;
        const justification = document.getElementById('delete-justification').value.trim();
        const errorMsg = document.getElementById('justification-error');

        if (justification.length < 4) {
            errorMsg.classList.remove('hidden');
            return;
        }

        errorMsg.classList.add('hidden');

        fetch(`/incidencias/${id}/desactivar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                justificacion: justification
            })
        })
        .then(response => {
            if (!response.ok) throw new Error('Error al desactivar');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                closeDeleteModal();
                // Remover la fila de la tabla en tiempo real con animación
                const row = document.getElementById(`incident-row-${id}`);
                if (row) {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        // Si ya no quedan filas en la tabla, mostrar el aviso de vacío
                        const tbody = document.querySelector('#historialTable tbody');
                        if (tbody.querySelectorAll('tr').length === 0) {
                            tbody.innerHTML = `
                                <tr>
                                    <td colspan="8" class="no-records-row">No hay incidencias registradas en este rango de fechas.</td>
                                </tr>
                            `;
                        }
                    }, 300);
                }
                Swal.fire({
                    icon: 'success',
                    title: 'Incidencia eliminada',
                    text: 'La incidencia fue anulada correctamente.',
                    timer: 1800,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo eliminar la incidencia.',
                    confirmButtonText: 'Entendido'
                });
            }
        })
        .catch(error => {
            console.error(error);
            Swal.fire({
                icon: 'error',
                title: 'Error de conexión',
                text: 'No se pudo eliminar la incidencia.',
                confirmButtonText: 'Entendido'
            });
        });
    }

    // Filtrar tabla matriz localmente en tiempo real
    let matrixCurrentPage = 1;

    function filterMatrixTable() {
        matrixCurrentPage = 1;
        applyMatrixTableView();
        applySolicitudesFilter();
    }

    function sortMatrixTable(columnIndex, esNumerico) {
        sortTable('matrixGridTable', columnIndex, esNumerico);
        applyMatrixTableView();
        applySolicitudesFilter();
    }

    function matrixChangePageSize() {
        matrixCurrentPage = 1;
        applyMatrixTableView();
        applySolicitudesFilter();
    }

    function matrixChangePage(delta) {
        matrixCurrentPage += delta;
        applyMatrixTableView();
        applySolicitudesFilter();
    }

    function applyMatrixTableView() {
        const input = document.getElementById("matrixSearch").value.toLowerCase();
        const table = document.getElementById("matrixGridTable");
        const tbody = table.getElementsByTagName("tbody")[0];
        const allRows = Array.from(tbody.getElementsByTagName("tr"));

        if (allRows.length === 1 && allRows[0].cells[0].classList.contains('no-records-row')) {
            document.getElementById('matrixPaginationInfo').textContent = 'Sin registros.';
            document.getElementById('matrixPrevBtn').disabled = true;
            document.getElementById('matrixNextBtn').disabled = true;
            return;
        }

        // Filtrar por búsqueda (N_Emp y Nombre Completo) + filtro "Solo en HikCentral"
        const onlyHik = document.getElementById('matrixOnlyHikToggle')?.checked && window.hikMatchedEmpSet;
        const matches = allRows.filter(row => {
            if (onlyHik && !row.classList.contains('matrix-row-baja')) {
                const empNum = row.getAttribute('data-emp') || '';
                if (!window.hikMatchedEmpSet.has(empNum)) {
                    return false;
                }
            }
            if (input === '') return true;
            const cells = row.getElementsByTagName("td");
            for (let j = 0; j < 2; j++) {
                if (cells[j] && cells[j].textContent.toLowerCase().includes(input)) {
                    return true;
                }
            }
            return false;
        });

        const pageSizeValue = document.getElementById('matrixPageSize').value;
        const pageSize = pageSizeValue === 'all' ? matches.length : parseInt(pageSizeValue, 10);
        const totalPages = pageSize > 0 ? Math.max(1, Math.ceil(matches.length / pageSize)) : 1;

        if (matrixCurrentPage > totalPages) matrixCurrentPage = totalPages;
        if (matrixCurrentPage < 1) matrixCurrentPage = 1;

        const start = pageSizeValue === 'all' ? 0 : (matrixCurrentPage - 1) * pageSize;
        const end = pageSizeValue === 'all' ? matches.length : start + pageSize;
        const visibleSet = new Set(matches.slice(start, end));

        allRows.forEach(row => {
            row.style.display = visibleSet.has(row) ? "" : "none";
        });

        const info = document.getElementById('matrixPaginationInfo');
        if (matches.length === 0) {
            info.textContent = 'Sin resultados para la búsqueda.';
        } else {
            info.textContent = `Mostrando ${start + 1}–${Math.min(end, matches.length)} de ${matches.length} empleados (página ${matrixCurrentPage} de ${totalPages})`;
        }

        document.getElementById('matrixPrevBtn').disabled = matrixCurrentPage <= 1;
        document.getElementById('matrixNextBtn').disabled = matrixCurrentPage >= totalPages;
    }

    // Exportar matriz a Excel
    function exportMatrixToExcel() {
        const table = document.getElementById("matrixGridTable");
        
        // Clonar la tabla para no modificar la original en pantalla
        const tableClone = table.cloneNode(true);

        // La paginación oculta filas con display:none; el export siempre debe llevar TODO, no solo la página actual.
        tableClone.querySelectorAll('tr').forEach(row => {
            row.style.display = '';
        });

        // Quitar las clases 'sticky-col' y otros estilos para que Excel lo interprete plano y limpio
        tableClone.querySelectorAll('.sticky-col').forEach(el => {
            el.style.position = 'static';
            el.style.backgroundColor = 'transparent';
        });

        // Convertir la tabla HTML a un archivo Excel descargable
        const html = tableClone.outerHTML;
        
        // Usar tipo MIME compatible con XLS de Excel
        const url = 'data:application/vnd.ms-excel;charset=utf-8,\uFEFF' + encodeURIComponent(html);
        
        const downloadLink = document.createElement("a");
        document.body.appendChild(downloadLink);
        
        const fechaInicio = document.getElementById("matrix_start_date").value;
        const fechaFin = document.getElementById("matrix_end_date").value;
        
        downloadLink.href = url;
        downloadLink.download = `Matriz_Asistencias_${fechaInicio}_al_${fechaFin}.xls`;
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }

    // Mostrar modal de detalle de asistencia al hacer clic en celda de la matriz
    function openMatrixCellModal(cellEl) {
        const nEmp = cellEl.getAttribute('data-emp');
        const empName = cellEl.getAttribute('data-name');
        const sucursal = cellEl.getAttribute('data-sucursal');
        const horario = cellEl.getAttribute('data-horario');
        const fechaStr = cellEl.getAttribute('data-fecha');
        const code = cellEl.getAttribute('data-code');
        let pChecada = cellEl.getAttribute('data-pchecada');
        let uChecada = cellEl.getAttribute('data-uchecada');

        const key = `${nEmp}_${fechaStr}`;
        let salidaComida = cellEl.getAttribute('data-salidacomida') || '—';
        let regresoComida = cellEl.getAttribute('data-regresocomida') || '—';
        let tiempoComida = cellEl.getAttribute('data-tiempocomida') || '';

        if (window.liveChecadas && window.liveChecadas[key]) {
            if (window.liveChecadas[key].primera && window.liveChecadas[key].primera !== '—') {
                pChecada = window.liveChecadas[key].primera;
            }
            if (window.liveChecadas[key].ultima && window.liveChecadas[key].ultima !== '—') {
                uChecada = window.liveChecadas[key].ultima;
            }
            if (window.liveChecadas[key].salida_comida && window.liveChecadas[key].salida_comida !== '—') {
                salidaComida = window.liveChecadas[key].salida_comida;
            }
            if (window.liveChecadas[key].regreso_comida && window.liveChecadas[key].regreso_comida !== '—') {
                regresoComida = window.liveChecadas[key].regreso_comida;
            }
            if (window.liveChecadas[key].tiempo_comida) {
                tiempoComida = window.liveChecadas[key].tiempo_comida;
            }
        }

        const comidaSection = document.getElementById('md-comida-section');
        const salidaComidaEl = document.getElementById('md-salida-comida');
        const regresoComidaEl = document.getElementById('md-regreso-comida');
        const tiempoComidaEl = document.getElementById('md-tiempo-comida');
        if (comidaSection) {
            comidaSection.style.display = 'grid';
            salidaComidaEl.textContent = salidaComida || '—';
            regresoComidaEl.textContent = regresoComida || '—';
            tiempoComidaEl.textContent = tiempoComida ? `(${tiempoComida})` : '';
        }

        document.getElementById('md-emp-id').textContent = `# EMP: ${nEmp}`;
        document.getElementById('md-emp-name').textContent = empName;
        document.getElementById('md-emp-meta').textContent = `Sucursal: ${sucursal}`;
        document.getElementById('md-horario').textContent = horario;
        
        const pChecadaEl = document.getElementById('md-pchecada');
        const uChecadaEl = document.getElementById('md-uchecada');

        pChecadaEl.textContent = (pChecada && pChecada !== 'null' && pChecada !== 'undefined' && pChecada !== '') ? pChecada : '—';
        uChecadaEl.textContent = (uChecada && uChecada !== 'null' && uChecada !== 'undefined' && uChecada !== '') ? uChecada : '—';

        const parts = fechaStr.split('-');
        const formattedDate = (parts.length === 3) ? `${parts[2]}/${parts[1]}/${parts[0]}` : fechaStr;
        document.getElementById('md-fecha').textContent = formattedDate;

        const badgeContainer = document.getElementById('md-badge-container');
        const obsEl = document.getElementById('md-obs');

        let badgeHtml = '';
        let obsText = '';

        switch (code) {
            case 'A':
                badgeHtml = `<span class="status-badge badge-ontime">A tiempo / Asistencia</span>`;
                obsText = `El empleado registró su asistencia en el checador biométrico dentro del horario establecido (o cumplió su jornada sin incidencias registradas).`;
                break;
            case 'R':
                badgeHtml = `<span class="status-badge badge-retardo">Retardo</span>`;
                obsText = `El empleado registró su entrada posterior al horario límite con tolerancia de 10 minutos. Incidencia registrada en el sistema.`;
                break;
            case 'F':
                badgeHtml = `<span class="status-badge badge-falta">Falta</span>`;
                obsText = `No se registraron checadas de entrada ni justificación autorizada para esta jornada laboral.`;
                break;
            case 'J':
                badgeHtml = `<span class="status-badge badge-ontime">Justificado</span>`;
                obsText = `La incidencia correspondiente a esta fecha fue justificada formalmente por Recursos Humanos.`;
                break;
            case 'V':
                badgeHtml = `<span class="status-badge badge-vacation">Vacaciones</span>`;
                obsText = `El empleado cuenta con vacaciones autorizadas programadas para esta fecha.`;
                break;
            case 'I':
                badgeHtml = `<span class="status-badge badge-incapacity">Incapacidad</span>`;
                obsText = `El empleado cuenta con incapacidad médica oficial registrada para esta fecha.`;
                break;
            case 'D':
                badgeHtml = `<span class="status-badge badge-off">Día de descanso</span>`;
                obsText = `Día no laborable / Fin de semana según la programación de la jornada.`;
                break;
            case 'PCS':
            case 'PSS':
            case 'SUSP':
            case 'FEST':
            case 'INC INT': {
                const labelsRh = {
                    'PCS': 'Permiso con goce de sueldo (PCS)',
                    'PSS': 'Permiso sin goce de sueldo (PSS)',
                    'SUSP': 'Suspensión (SUSP)',
                    'FEST': 'Día festivo (FEST)',
                    'INC INT': 'Incapacidad interna (INC INT)'
                };
                badgeHtml = `<span class="status-badge badge-incapacity">${labelsRh[code] || code}</span>`;
                obsText = `Código especial aplicado directamente por Recursos Humanos para Prenómina.`;
                break;
            }
            default:
                badgeHtml = `<span class="status-badge badge-off">Sin registro</span>`;
                obsText = `Sin marcas de asistencia registradas aún para esta fecha.`;
                break;
        }

        badgeContainer.innerHTML = badgeHtml;
        obsEl.textContent = obsText;

        // Cargar justificación en la sección de solo lectura
        const justificacion = cellEl.getAttribute('data-justificacion') || '';
        const viewSection = document.getElementById('md-justification-view-section');
        const viewText = document.getElementById('md-justification-view-text');
        if (viewSection && viewText) {
            if (justificacion) {
                viewText.textContent = justificacion;
                viewSection.style.display = 'block';
            } else {
                viewSection.style.display = 'none';
            }
        }

        // Cargar solicitud pendiente si existe en esta celda
        let pendingSol = null;
        const pendingAttr = cellEl.getAttribute('data-pending-solicitud');
        if (pendingAttr) {
            try { pendingSol = JSON.parse(pendingAttr); } catch (e) { pendingSol = null; }
        }

        const pendingSection = document.getElementById('md-pending-section');
        const btnSolicitar = document.getElementById('md-btn-solicitar');
        if (pendingSection) {
            if (pendingSol) {
                document.getElementById('md-pending-tipo').textContent = `Solicita: ${pendingSol.tipo_solicitado}`;
                document.getElementById('md-pending-justificacion').textContent = pendingSol.justificacion || '';
                const rolTxt = pendingSol.solicitado_rol ? ` (${pendingSol.solicitado_rol})` : '';
                const fechaTxt = pendingSol.created_at ? ` · ${pendingSol.created_at}` : '';
                document.getElementById('md-pending-meta').textContent = `Solicitado por ${pendingSol.solicitado_nombre}${rolTxt}${fechaTxt}`;
                pendingSection.style.display = 'block';
                if (btnSolicitar) btnSolicitar.style.display = 'none';
            } else {
                pendingSection.style.display = 'none';
                if (btnSolicitar) btnSolicitar.style.display = '';
            }
        }

        // Guardar referencia en variable global para la edición / aprobación
        window.currentCellData = {
            nEmp: nEmp,
            empName: empName,
            fechaStr: fechaStr,
            code: code,
            justificacion: justificacion,
            pendingSol: pendingSol
        };

        document.getElementById('matrixDetailModal').classList.remove('hidden');

        // Búsqueda de respaldo en tiempo real para completar marcas de entrada/salida y horario de comida
        const yaCargadoComida = Boolean(window.liveChecadas && window.liveChecadas[key] && window.liveChecadas[key].loadedComida);
        const necesitaConsultaHik = HIKCENTRAL_CONFIGURED && !yaCargadoComida && (code === 'A' || code === 'R' || code === 'J');

        if (necesitaConsultaHik || ((!pChecada || pChecada === '—') && (code === 'A' || code === 'R'))) {
            if (!pChecada || pChecada === '—') pChecadaEl.textContent = 'Buscando...';
            if (salidaComidaEl && (!salidaComida || salidaComida === '—')) salidaComidaEl.textContent = 'Buscando...';
            if (regresoComidaEl && (!regresoComida || regresoComida === '—')) regresoComidaEl.textContent = 'Buscando...';

            window.hikDayFetchPromises = window.hikDayFetchPromises || {};
            if (!window.hikDayFetchPromises[fechaStr]) {
                const fuente = HIKCENTRAL_CONFIGURED ? 'hikcentral' : 'all';
                window.hikDayFetchPromises[fechaStr] = fetch(`{{ route('incidencias.biometrico') }}?fecha=${fechaStr}&ip=${fuente}`)
                    .then(res => res.json())
                    .then(list => {
                        if (Array.isArray(list)) {
                            list.forEach(item => {
                                const kItem = `${item.n_empleado}_${fechaStr}`;
                                window.liveChecadas[kItem] = {
                                    primera: item.primera_checada || '—',
                                    ultima: item.ultima_checada || '—',
                                    salida_comida: item.salida_comida || '—',
                                    regreso_comida: item.regreso_comida || '—',
                                    tiempo_comida: item.tiempo_comida || '',
                                    loadedComida: true
                                };
                            });
                        }
                        return list;
                    })
                    .catch(err => {
                        delete window.hikDayFetchPromises[fechaStr];
                        throw err;
                    });
            }

            window.hikDayFetchPromises[fechaStr]
                .then(list => {
                    const cached = window.liveChecadas[key];
                    const modalSigueEnEstaCelda = window.currentCellData
                        && String(window.currentCellData.nEmp) === String(nEmp)
                        && window.currentCellData.fechaStr === fechaStr;

                    if (cached) {
                        if (cached.primera && cached.primera !== '—') {
                            cellEl.setAttribute('data-pchecada', cached.primera);
                            if (modalSigueEnEstaCelda) pChecadaEl.textContent = cached.primera;
                        } else if (modalSigueEnEstaCelda && pChecadaEl.textContent === 'Buscando...') {
                            pChecadaEl.textContent = '—';
                        }
                        if (cached.ultima && cached.ultima !== '—') {
                            cellEl.setAttribute('data-uchecada', cached.ultima);
                            if (modalSigueEnEstaCelda) uChecadaEl.textContent = cached.ultima;
                        }
                        cellEl.setAttribute('data-salidacomida', cached.salida_comida || '—');
                        cellEl.setAttribute('data-regresocomida', cached.regreso_comida || '—');
                        cellEl.setAttribute('data-tiempocomida', cached.tiempo_comida || '');
                        if (modalSigueEnEstaCelda && salidaComidaEl && regresoComidaEl) {
                            salidaComidaEl.textContent = cached.salida_comida || '—';
                            regresoComidaEl.textContent = cached.regreso_comida || '—';
                            if (tiempoComidaEl) tiempoComidaEl.textContent = cached.tiempo_comida ? `(${cached.tiempo_comida})` : '';
                        }
                    } else if (modalSigueEnEstaCelda) {
                        if (pChecadaEl.textContent === 'Buscando...') pChecadaEl.textContent = '—';
                        if (salidaComidaEl && salidaComidaEl.textContent === 'Buscando...') salidaComidaEl.textContent = '—';
                        if (regresoComidaEl && regresoComidaEl.textContent === 'Buscando...') regresoComidaEl.textContent = '—';
                    }
                })
                .catch(() => {
                    if (pChecadaEl.textContent === 'Buscando...') pChecadaEl.textContent = '—';
                    if (salidaComidaEl && salidaComidaEl.textContent === 'Buscando...') salidaComidaEl.textContent = '—';
                    if (regresoComidaEl && regresoComidaEl.textContent === 'Buscando...') regresoComidaEl.textContent = '—';
                });
        }
    }

    function closeMatrixDetailModal() {
        document.getElementById('matrixDetailModal').classList.add('hidden');
    }

    function openMatrixEditFromDetail() {
        closeMatrixDetailModal();

        const data = window.currentCellData;
        if (!data) return;

        // Rellenar modal de edición
        const nameEl = document.getElementById('me-emp-name');
        if (nameEl) nameEl.textContent = data.empName;
        
        const metaEl = document.getElementById('me-emp-meta');
        if (metaEl) {
            const parts = data.fechaStr.split('-');
            const formattedDate = (parts.length === 3) ? `${parts[2]}/${parts[1]}/${parts[0]}` : data.fechaStr;
            metaEl.textContent = `Fecha: ${formattedDate} | # EMP: ${data.nEmp}`;
        }

        const empInput = document.getElementById('me-edit-emp');
        if (empInput) empInput.value = data.nEmp;
        
        const fechaInput = document.getElementById('me-edit-fecha');
        if (fechaInput) fechaInput.value = data.fechaStr;

        const editTipo = document.getElementById('me-edit-tipo');
        if (editTipo) {
            let selectValue = 'Asistencia';
            if (data.code === 'R') selectValue = 'Justificado';
            else if (data.code === 'F') selectValue = 'Falta';
            else if (data.code === 'J') selectValue = 'Justificado';
            editTipo.value = selectValue;
        }

        const editJust = document.getElementById('me-edit-justificacion-text');
        if (editJust) {
            editJust.value = data.justificacion;
        }

        // Mostrar modal de edición
        const editModal = document.getElementById('matrixEditModal');
        if (editModal) editModal.classList.remove('hidden');
    }

    // --- CÓDIGO RH DIRECTO (PCS/PSS/SUSP/FEST/INC INT) ---
    function openDirectRhCodeFromDetail() {
        closeMatrixDetailModal();
        const data = window.currentCellData;
        if (!data) return;

        document.getElementById('drh-emp-name').textContent = data.empName;
        const parts = data.fechaStr.split('-');
        const fmt = (parts.length === 3) ? `${parts[2]}/${parts[1]}/${parts[0]}` : data.fechaStr;
        document.getElementById('drh-emp-meta').textContent = `Fecha: ${fmt} | # EMP: ${data.nEmp}`;
        document.getElementById('drh-emp').value = data.nEmp;
        document.getElementById('drh-fecha').value = data.fechaStr;
        const tipoSel = document.getElementById('drh-tipo');
        if (['PCS', 'PSS', 'SUSP', 'FEST', 'INC INT'].includes(data.code)) {
            tipoSel.value = data.code;
        } else {
            tipoSel.value = 'PCS';
        }
        document.getElementById('drh-justificacion').value = data.justificacion || '';
        document.getElementById('directRhCodeModal').classList.remove('hidden');
    }

    function closeDirectRhCodeModal() {
        document.getElementById('directRhCodeModal')?.classList.add('hidden');
    }

    async function submitDirectRhCode(btnEl) {
        const nEmpleado = document.getElementById('drh-emp').value;
        const fecha = document.getElementById('drh-fecha').value;
        const tipo = document.getElementById('drh-tipo').value;
        const justificacion = document.getElementById('drh-justificacion').value.trim();

        btnEl.disabled = true;
        const orig = btnEl.textContent;
        btnEl.textContent = 'Aplicando...';

        try {
            const resp = await fetch(`{{ route('incidencias.aplicarDirecto') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    n_empleado: parseInt(nEmpleado, 10),
                    fecha: fecha,
                    tipo_incidencia: tipo,
                    justificacion: justificacion
                })
            });
            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok || !payload.success) {
                throw new Error(payload.error || 'No se pudo aplicar el código.');
            }

            closeDirectRhCodeModal();
            await Swal.fire({
                icon: 'success',
                title: 'Código aplicado',
                text: payload.message || `Se aplicó ${tipo} correctamente.`,
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Error al aplicar el código.', confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
            btnEl.textContent = orig;
        }
    }

    // --- MODAL DE DESCARGA DE PRENÓMINA (.XLSX) ---
    function isoWeekNumber(dateObj) {
        const d = new Date(Date.UTC(dateObj.getFullYear(), dateObj.getMonth(), dateObj.getDate()));
        const dayNum = d.getUTCDay() || 7;
        d.setUTCDate(d.getUTCDate() + 4 - dayNum);
        const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
        return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
    }

    function openPrenominaModal() {
        const startInput = document.getElementById('pn-start');
        const endInput = document.getElementById('pn-end');
        const semInput = document.getElementById('pn-semana');
        if (startInput && !startInput.value) {
            // Calcular el Miércoles más reciente
            const d = new Date(HOY_MX + 'T12:00:00');
            while (d.getDay() !== 3) { // 3 = Miércoles
                d.setDate(d.getDate() - 1);
            }
            startInput.value = d.toISOString().slice(0, 10);
            onPrenominaStartChange();
        }
        document.getElementById('prenominaExportModal')?.classList.remove('hidden');
    }

    function onPrenominaStartChange() {
        const startVal = document.getElementById('pn-start')?.value;
        if (!startVal) return;
        const start = new Date(startVal + 'T12:00:00');
        const end = new Date(start);
        end.setDate(end.getDate() + 6);
        document.getElementById('pn-end').value = end.toISOString().slice(0, 10);
        document.getElementById('pn-semana').value = isoWeekNumber(end);
    }

    function closePrenominaModal() {
        document.getElementById('prenominaExportModal')?.classList.add('hidden');
    }

    function closeMatrixEditModal() {
        const editModal = document.getElementById('matrixEditModal');
        if (editModal) editModal.classList.add('hidden');
    }

    function saveMatrixJustification(btnEl) {
        const nEmpleado = document.getElementById('me-edit-emp').value;
        const fecha = document.getElementById('me-edit-fecha').value;
        const tipoIncidencia = document.getElementById('me-edit-tipo').value;
        const justificacion = document.getElementById('me-edit-justificacion-text').value.trim();
        const errEl = document.getElementById('me-justificacion-error');

        if (justificacion.length < 4) {
            if (errEl) errEl.classList.remove('hidden');
            return;
        }
        if (errEl) errEl.classList.add('hidden');

        btnEl.disabled = true;
        const originalText = btnEl.textContent;
        btnEl.textContent = 'Enviando...';

        fetch(`{{ route('incidencias.guardar') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                n_empleado: nEmpleado,
                fecha: fecha,
                tipo_incidencia: tipoIncidencia,
                justificacion: justificacion
            })
        })
        .then(async response => {
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const msg = payload.error
                    || (payload.errors ? Object.values(payload.errors).flat()[0] : null)
                    || 'No se pudo enviar la solicitud.';
                throw new Error(msg);
            }
            return payload;
        })
        .then(data => {
            if (data.success) {
                closeMatrixEditModal();
                Swal.fire({
                    icon: 'success',
                    title: 'Solicitud enviada',
                    text: data.message || 'Queda pendiente de visto bueno por RH o Admin para aplicarse.',
                    confirmButtonText: 'Aceptar',
                    confirmButtonColor: '#2563eb'
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'No se pudo enviar',
                    text: data.error || 'No se pudo enviar la solicitud.',
                    confirmButtonText: 'Entendido'
                });
                btnEl.disabled = false;
                btnEl.textContent = originalText;
            }
        })
        .catch(error => {
            console.error(error);
            Swal.fire({
                icon: 'warning',
                title: 'Atención',
                text: error.message || 'Error de conexión al enviar la solicitud.',
                confirmButtonText: 'Entendido'
            });
            btnEl.disabled = false;
            btnEl.textContent = originalText;
        });
    }

    // --- BANDEJA DE SOLICITUDES (FILTRO, APROBACIÓN Y RECHAZO) ---
    let currentSolicitudesStatusFilter = 'PENDIENTE';

    function filterSolicitudesStatus(status, btnEl) {
        currentSolicitudesStatusFilter = status;
        document.querySelectorAll('.sol-filter-pill').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        applySolicitudesFilter();
    }

    function applySolicitudesFilter() {
        const searchInput = (document.getElementById('solicitudesSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#solicitudesTable tbody tr.solicitud-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const rowStatus = row.getAttribute('data-status') || '';
            const statusOk = currentSolicitudesStatusFilter === 'ALL' || rowStatus === currentSolicitudesStatusFilter;
            const textOk = searchInput === '' || (row.textContent || '').toLowerCase().includes(searchInput);
            const show = statusOk && textOk;
            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        const emptyFiltered = document.getElementById('solicitudes-empty-filtered');
        if (emptyFiltered && rows.length > 0) {
            emptyFiltered.classList.toggle('hidden', visibleCount > 0);
        }
    }

    async function approveSolicitud(id, btnEl) {
        const result = await Swal.fire({
            icon: 'question',
            title: '¿Aprobar solicitud?',
            text: 'Se aplicará el cambio de incidencia en la asistencia del empleado.',
            showCancelButton: true,
            confirmButtonText: 'Sí, aprobar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b'
        });
        if (!result.isConfirmed) return;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Aprobando...';
        }

        fetch(`/incidencias/solicitudes/${id}/aprobar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({})
        })
        .then(async res => {
            const payload = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(payload.error || 'No se pudo aprobar la solicitud.');
            return payload;
        })
        .then(data => {
            Swal.fire({
                icon: 'success',
                title: 'Solicitud aprobada',
                text: data.message || 'La incidencia se aplicó correctamente.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#16a34a'
            }).then(() => {
                location.reload();
            });
        })
        .catch(err => {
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
        });
    }

    function openRejectSolicitudModal(id) {
        document.getElementById('reject-solicitud-id').value = id;
        document.getElementById('reject-solicitud-reason').value = '';
        document.getElementById('reject-solicitud-error').classList.add('hidden');
        document.getElementById('rejectSolicitudModal').classList.remove('hidden');
    }

    function closeRejectSolicitudModal() {
        document.getElementById('rejectSolicitudModal').classList.add('hidden');
    }

    function submitRejectSolicitud(btnEl) {
        const id = document.getElementById('reject-solicitud-id').value;
        const reason = document.getElementById('reject-solicitud-reason').value.trim();
        const errEl = document.getElementById('reject-solicitud-error');

        if (reason.length < 4) {
            errEl.classList.remove('hidden');
            return;
        }
        errEl.classList.add('hidden');

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Rechazando...';
        }

        fetch(`/incidencias/solicitudes/${id}/rechazar`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ comentario_revision: reason })
        })
        .then(async res => {
            const payload = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(payload.error || 'No se pudo rechazar la solicitud.');
            return payload;
        })
        .then(data => {
            closeRejectSolicitudModal();
            Swal.fire({
                icon: 'info',
                title: 'Solicitud rechazada',
                text: data.message || 'La incidencia original no fue modificada.',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#2563eb'
            }).then(() => {
                location.reload();
            });
        })
        .catch(err => {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: err.message || 'Error al rechazar la solicitud.',
                confirmButtonText: 'Entendido'
            });
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Confirmar Rechazo';
            }
        });
    }

    function approveCurrentModalSolicitud(btnEl) {
        const sol = window.currentCellData?.pendingSol;
        if (!sol || !sol.id) return;
        approveSolicitud(sol.id, btnEl);
    }

    function rejectCurrentModalSolicitud() {
        const sol = window.currentCellData?.pendingSol;
        if (!sol || !sol.id) return;
        closeMatrixDetailModal();
        openRejectSolicitudModal(sol.id);
    }

    // --- SINCRONIZACIÓN DINÁMICA DE LA MATRIZ CON HIKCENTRAL ---
    function renderMatrixBadgeHtml(code, pChecada = '—', minutosTarde = 0) {
        switch (code) {
            case 'A': return '<span class="matrix-badge m-asistencia" title="A tiempo / Asistencia">A</span>';
            case 'R': {
                const mins = parseInt(minutosTarde || 0, 10);
                const minHtml = mins > 0 ? `<span class="matrix-retardo-hora">+${mins}m</span>` : '';
                const titleAttr = (pChecada && pChecada !== '—' ? `Retardo - Checó: ${pChecada}` : 'Retardo') + (mins > 0 ? ` (${mins} min tarde)` : '');
                return `<div class="matrix-retardo-wrap"><span class="matrix-badge m-retardo" title="${titleAttr}">R</span>${minHtml}</div>`;
            }
            case 'F': return '<span class="matrix-badge m-falta" title="Falta">F</span>';
            case 'J': return '<span class="matrix-badge m-justificado" title="Justificado">J</span>';
            case 'V': return '<span class="matrix-badge m-vacacion" title="Vacaciones">V</span>';
            case 'I': return '<span class="matrix-badge m-incapacity" title="Incapacidad">I</span>';
            case 'D': return '<span class="matrix-badge m-descanso" title="Día de descanso">D</span>';
            case 'B': return '<span class="matrix-badge m-baja" title="Baja del empleado">B</span>';
            default: return '';
        }
    }

    function recalcRowMinutosTarde(rowEl) {
        if (!rowEl) return;
        let total = 0;
        rowEl.querySelectorAll('.matrix-cell-code').forEach(td => {
            if (td.getAttribute('data-code') === 'R') {
                const mins = parseInt(td.getAttribute('data-minutos-tarde') || '0', 10);
                if (!isNaN(mins) && mins > 0) total += mins;
            }
        });
        const totalCell = rowEl.querySelector('.matrix-total-tarde-cell');
        if (totalCell) {
            totalCell.innerHTML = total > 0
                ? `<span class="badge-min-tarde">${total} min</span>`
                : `<span class="badge-min-tarde-zero">0 min</span>`;
        }
    }

    async function syncMatrixWithHikCentral(force = false) {
        if (!HIKCENTRAL_CONFIGURED || matrixSyncInFlight) return;

        const startInput = document.getElementById('matrix_start_date');
        const endInput = document.getElementById('matrix_end_date');
        const pill = document.getElementById('matrixSyncPill');
        const btn = document.getElementById('matrixForceSyncBtn');
        if (!startInput || !endInput) return;

        matrixSyncInFlight = true;
        if (pill) {
            pill.textContent = force
                ? '⏳ Resincronizando rango completo con HikCentral...'
                : '⏳ Sincronizando con HikCentral...';
            pill.style.color = 'var(--primary)';
        }
        if (btn) btn.disabled = true;

        try {
            const resp = await fetch(`{{ route('incidencias.sincronizarMatriz') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    start_date: startInput.value,
                    end_date: endInput.value,
                    force: Boolean(force)
                })
            });

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo sincronizar con HikCentral.');
            }

            if (Array.isArray(data.matched_emp_numbers) && data.matched_emp_numbers.length > 0) {
                window.hikMatchedEmpSet = new Set(data.matched_emp_numbers.map(String));
            }

            // Actualizar celdas de la Matriz en vivo sin recargar la página
            const cellsMap = data.cells || {};
            const keys = Object.keys(cellsMap);
            if (keys.length > 0) {
                const domIndex = {};
                document.querySelectorAll('#matrixGridTable .matrix-cell-code').forEach(td => {
                    const k = `${td.getAttribute('data-emp')}_${td.getAttribute('data-fecha')}`;
                    domIndex[k] = td;
                });

                const touchedRows = new Set();
                keys.forEach(k => {
                    const info = cellsMap[k];
                    const td = domIndex[k];
                    if (info) {
                        window.liveChecadas[k] = {
                            primera: info.p_checada || '—',
                            ultima: info.u_checada || '—',
                            salida_comida: info.salida_comida || '—',
                            regreso_comida: info.regreso_comida || '—',
                            tiempo_comida: info.tiempo_comida || '',
                            loadedComida: true
                        };
                    }
                    if (td && info) {
                        td.setAttribute('data-code', info.code || '');
                        td.setAttribute('data-pchecada', info.p_checada || '—');
                        td.setAttribute('data-uchecada', info.u_checada || '—');
                        td.setAttribute('data-salidacomida', info.salida_comida || '—');
                        td.setAttribute('data-regresocomida', info.regreso_comida || '—');
                        td.setAttribute('data-tiempocomida', info.tiempo_comida || '');
                        td.setAttribute('data-minutos-tarde', String(info.minutos_tarde ?? 0));
                        if (info.justificacion) {
                            td.setAttribute('data-justificacion', info.justificacion);
                        }
                        const hasPendingDot = td.classList.contains('has-pending-solicitud');
                        td.innerHTML = renderMatrixBadgeHtml(info.code || '', info.p_checada || '—', info.minutos_tarde ?? 0) + (hasPendingDot ? '<span class="pending-dot" title="Solicitud pendiente de visto bueno"></span>' : '');
                        const tr = td.closest('tr');
                        if (tr) touchedRows.add(tr);
                    }
                });
                touchedRows.forEach(tr => recalcRowMinutosTarde(tr));
            }

            applyMatrixTableView();
        applySolicitudesFilter();

            if (pill) {
                const matched = data.matched_count ?? 0;
                const unmatched = data.unmatched_count ?? 0;
                pill.innerHTML = `<span style="color:var(--activo); font-weight:700;">✓</span> HikCentral (${data.synced_at || ''}) · <strong>${matched}</strong> activos` +
                    (unmatched > 0 ? ` · ${unmatched} sin registro` : '');
                pill.style.color = 'var(--text-muted)';
            }
        } catch (err) {
            if (pill) {
                pill.textContent = '⚠ ' + err.message;
                pill.style.color = 'var(--baja)';
            }
        } finally {
            matrixSyncInFlight = false;
            if (btn) btn.disabled = false;
        }
    }

    // Inicializar Tab activa por URL al cargar la página
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab') || 'matriz-tab';
        const btn = document.querySelector(`.tab-btn[onclick*="${tabParam}"]`);
        if (btn) {
            btn.click();
        }
        applyMatrixTableView();
        applySolicitudesFilter();

        // Sincronizar Matriz dinámicamente con HikCentral al abrir la pantalla
        if (HIKCENTRAL_CONFIGURED) {
            syncMatrixWithHikCentral(false);

            // Auto-actualizar cada 2 minutos si el rango incluye hoy y la pestaña está visible
            setInterval(() => {
                if (document.visibilityState !== 'visible') return;
                const endVal = document.getElementById('matrix_end_date')?.value || '';
                const startVal = document.getElementById('matrix_start_date')?.value || '';
                if (startVal <= HOY_MX && endVal >= HOY_MX) {
                    syncMatrixWithHikCentral(false);
                }
            }, 120000);
        }
    });

    // Función de ordenación genérica para cualquier tabla
    function sortTable(tableId, columnIndex, esNumerico, esFecha = false) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        // Ignorar fila vacía o de carga/sin registros
        if (rows.length === 1 && (rows[0].querySelector('.no-records-row') || rows[0].textContent.includes('Consultando...') || rows[0].textContent.includes('cargando...'))) {
            return;
        }

        const currentSortedCol = table.getAttribute('data-sort-col');
        let asc = table.getAttribute('data-sort-dir') !== 'asc';
        
        if (currentSortedCol !== String(columnIndex)) {
            asc = true;
        }

        rows.sort((a, b) => {
            if (a.cells.length <= columnIndex || b.cells.length <= columnIndex) return 0;
            const cellA = a.cells[columnIndex].textContent.trim();
            const cellB = b.cells[columnIndex].textContent.trim();

            if (esNumerico) {
                const cleanA = cellA.replace(/[^\d.-]/g, '');
                const cleanB = cellB.replace(/[^\d.-]/g, '');
                const numA = parseFloat(cleanA);
                const numB = parseFloat(cleanB);
                
                const valA = isNaN(numA) ? -Infinity : numA;
                const valB = isNaN(numB) ? -Infinity : numB;
                return asc ? valA - valB : valB - valA;
            } else if (esFecha) {
                const parseDate = (str) => {
                    if (!str || str === '—' || str === '-') return new Date(0);
                    if (str.includes('/')) {
                        const parts = str.split(' ')[0].split('/');
                        if (parts.length === 3) {
                            const timePart = str.split(' ')[1] || '00:00';
                            const timeParts = timePart.split(':');
                            return new Date(parts[2], parts[1] - 1, parts[0], timeParts[0] || 0, timeParts[1] || 0);
                        }
                    }
                    return new Date(str);
                };
                const dateA = parseDate(cellA);
                const dateB = parseDate(cellB);
                return asc ? dateA - dateB : dateB - dateA;
            } else {
                return asc ? cellA.localeCompare(cellB, 'es', { sensitivity: 'base' }) : cellB.localeCompare(cellA, 'es', { sensitivity: 'base' });
            }
        });

        // Limpiar iconos anteriores en los headers de esta tabla
        const headers = table.querySelectorAll('thead th');
        headers.forEach(h => {
            const icon = h.querySelector('.sort-icon');
            if (icon) icon.textContent = '⇅';
        });

        // Actualizar el icono de la columna ordenada
        const activeHeader = headers[columnIndex];
        if (activeHeader) {
            const activeIcon = activeHeader.querySelector('.sort-icon');
            if (activeIcon) {
                activeIcon.textContent = asc ? ' ▲' : ' ▼';
            }
        }

        // Reinsertar las filas en el orden correcto
        rows.forEach(row => tbody.appendChild(row));

        // Guardar estado del ordenamiento
        table.setAttribute('data-sort-dir', asc ? 'asc' : 'desc');
        table.setAttribute('data-sort-col', columnIndex);
    }
</script>
@endpush
