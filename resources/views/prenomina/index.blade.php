@extends('layouts.app')

@section('title', 'Prenómina')
@section('page_title', 'Calendario y Gestión de Prenómina')

@section('content')
<div class="pn-container">
    <!-- Barra superior unificada: Pestañas + KPIs compactos + Acción principal -->
    <div class="pn-top-shell">
        <div class="pn-top-left">
            <div class="pn-segmented-tabs">
                <button type="button" class="pn-tab-btn active" data-tab="pn-calendar-tab" onclick="switchPnTab('pn-calendar-tab')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Calendario
                </button>
                <button type="button" class="pn-tab-btn" data-tab="pn-list-tab" onclick="switchPnTab('pn-list-tab')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="8" y1="6" x2="21" y2="6"></line>
                        <line x1="8" y1="12" x2="21" y2="12"></line>
                        <line x1="8" y1="18" x2="21" y2="18"></line>
                        <line x1="3" y1="6" x2="3.01" y2="6"></line>
                        <line x1="3" y1="12" x2="3.01" y2="12"></line>
                        <line x1="3" y1="18" x2="3.01" y2="18"></line>
                    </svg>
                    Listado
                    <span class="pn-tab-count">{{ $prenominas->count() }}</span>
                </button>
            </div>

            <div class="pn-kpi-pills">
                <button type="button" class="pn-kpi-pill kpi-month" onclick="switchPnTab('pn-calendar-tab')" title="Prenóminas programadas este mes">
                    <i class="dot dot-programada"></i>
                    <span class="kp-lbl">Este mes</span>
                    <strong>{{ $kpis['mes_actual'] }}</strong>
                </button>
                <button type="button" class="pn-kpi-pill kpi-corr" onclick="switchPnTab('pn-list-tab'); setPnListFilter('CORRECCION')" title="Prenóminas con corrección pendiente">
                    <i class="dot dot-correccion"></i>
                    <span class="kp-lbl">Correcciones</span>
                    <strong>{{ $kpis['en_correccion'] }}</strong>
                </button>
                <button type="button" class="pn-kpi-pill kpi-active" onclick="switchPnTab('pn-list-tab'); setPnListFilter('EN_PROCESO')" title="Programadas o en proceso">
                    <i class="dot dot-proceso"></i>
                    <span class="kp-lbl">Activas</span>
                    <strong>{{ $kpis['activas'] }}</strong>
                </button>
                <button type="button" class="pn-kpi-pill kpi-closed" onclick="switchPnTab('pn-list-tab'); setPnListFilter('CERRADA')" title="Prenóminas cerradas">
                    <i class="dot dot-cerrada"></i>
                    <span class="kp-lbl">Cerradas</span>
                    <strong>{{ $kpis['cerradas'] }}</strong>
                </button>
            </div>
        </div>

        @can('actions.prenomina_gestionar')
            <button type="button" class="btn-primary-action pn-btn-new" onclick="openFormPrenominaModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Programar Prenómina
            </button>
        @endcan
    </div>

    <!-- PESTAÑA 1: CALENDARIO -->
    <div id="pn-calendar-tab" class="pn-tab-panel active">
        <div class="pn-cal-card">
            <div class="pn-cal-toolbar">
                <div class="pn-cal-nav">
                    <h2 id="pn-cal-title">Cargando...</h2>
                    <div class="pn-nav-group">
                        <button type="button" class="pn-nav-btn" onclick="changeCalMonth(-1)" title="Mes anterior">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        </button>
                        <button type="button" class="pn-nav-btn pn-nav-today" onclick="goCalToday()">Hoy</button>
                        <button type="button" class="pn-nav-btn" onclick="changeCalMonth(1)" title="Mes siguiente">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </button>
                    </div>
                </div>
                <div class="pn-cal-legend">
                    <span class="pn-legend-item"><i class="dot dot-programada"></i>Programada</span>
                    <span class="pn-legend-item"><i class="dot dot-proceso"></i>En proceso</span>
                    <span class="pn-legend-item"><i class="dot dot-correccion"></i>Con corrección</span>
                    <span class="pn-legend-item"><i class="dot dot-cerrada"></i>Cerrada</span>
                </div>
            </div>

            <div class="pn-cal-weekdays">
                <div>Lunes</div>
                <div>Martes</div>
                <div>Miércoles</div>
                <div>Jueves</div>
                <div>Viernes</div>
                <div>Sábado</div>
                <div>Domingo</div>
            </div>

            <div id="pn-cal-grid" class="pn-cal-grid"></div>
        </div>
    </div>

    <!-- PESTAÑA 2: LISTADO -->
    <div id="pn-list-tab" class="pn-tab-panel">
        <div class="table-container-card">
            <div class="table-header-toolbar flex-between">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h3 class="table-toolbar-title" style="margin-right: 0.5rem;">Historial de Prenóminas</h3>
                    <button type="button" class="pn-filter-pill active" data-status="ALL" onclick="setPnListFilter('ALL')">Todas</button>
                    <button type="button" class="pn-filter-pill" data-status="CORRECCION" onclick="setPnListFilter('CORRECCION')">Con Corrección ({{ $kpis['en_correccion'] }})</button>
                    <button type="button" class="pn-filter-pill" data-status="EN_PROCESO" onclick="setPnListFilter('EN_PROCESO')">En Proceso</button>
                    <button type="button" class="pn-filter-pill" data-status="PROGRAMADA" onclick="setPnListFilter('PROGRAMADA')">Programadas</button>
                    <button type="button" class="pn-filter-pill" data-status="CERRADA" onclick="setPnListFilter('CERRADA')">Cerradas</button>
                </div>
                <div class="search-input-box">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="search-icon">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="pnListSearch" onkeyup="applyPnListFilter()" placeholder="Buscar título, tipo, semana...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="premium-table" id="pnListTable">
                    <thead>
                        <tr>
                            <th>Fecha Prenómina</th>
                            <th>Título / Periodo</th>
                            <th>Tipo de Pago</th>
                            <th>Estatus</th>
                            <th>Actividad</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($prenominas as $p)
                            @php
                                $st = $p->Estatus;
                                $stLabel = $estatusLabels[$st] ?? $st;
                                $stClass = match ($st) {
                                    'CORRECCION' => 'pn-badge-corr',
                                    'EN_PROCESO' => 'pn-badge-proc',
                                    'CERRADA'    => 'pn-badge-cerr',
                                    default      => 'pn-badge-prog',
                                };
                            @endphp
                            <tr class="pn-list-row" data-status="{{ $st }}" onclick="openWorkspaceModal({{ $p->id }})" style="cursor: pointer;">
                                <td style="white-space: nowrap; font-weight: 700;">
                                    {{ \Carbon\Carbon::parse($p->Fecha_Cierre)->format('d/m/Y') }}
                                    @if($p->Numero_Semana)
                                        <div style="font-size: 0.72rem; font-weight: 500; color: var(--text-muted);">Semana {{ $p->Numero_Semana }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-semibold" style="color: var(--primary);">{{ $p->Titulo }}</div>
                                    @if($p->Periodo_Inicio && $p->Periodo_Fin)
                                        <div style="font-size: 0.74rem; color: var(--text-muted);">
                                            Periodo: {{ \Carbon\Carbon::parse($p->Periodo_Inicio)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($p->Periodo_Fin)->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td><span class="pn-tipo-chip">{{ $p->Tipo_Pago }}</span></td>
                                <td>
                                    <span class="pn-status-badge {{ $stClass }}">{{ $stLabel }}</span>
                                    @if($p->correcciones_pendientes_count > 0)
                                        <div style="font-size: 0.71rem; color: #dc2626; font-weight: 700; margin-top: 2px; display: flex; align-items: center; gap: 3px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                                            {{ $p->correcciones_pendientes_count }} corrección(es) pendiente(s)
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space: nowrap; font-size: 0.78rem; color: var(--text-muted);">
                                    <span style="display:inline-flex;align-items:center;gap:3px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                                        {{ $p->adjuntos_count }} doc(s)
                                    </span>
                                    &nbsp;·&nbsp;
                                    <span style="display:inline-flex;align-items:center;gap:3px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                        {{ $p->mensajes_count }} msg(s)
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('prenomina.detalle', $p->id) }}" class="btn-open-pn" style="text-decoration: none;" onclick="event.stopPropagation()">
                                        Ver detalles →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="no-records-row">Aún no hay prenóminas programadas. Haz clic en cualquier día del calendario para agregar una.</td>
                            </tr>
                        @endforelse
                        <tr id="pn-list-empty-filtered" class="hidden">
                            <td colspan="6" class="no-records-row">No hay prenóminas que coincidan con el filtro.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('actions.prenomina_gestionar')
<!-- MODAL: PROGRAMAR / EDITAR PRENÓMINA -->
<div id="formPrenominaModal" class="modal-overlay hidden" onclick="if (event.target === this) closeFormPrenominaModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4 id="fp-modal-title">Programar Fecha de Prenómina</h4>
            <button type="button" class="btn-close-modal" onclick="closeFormPrenominaModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="fp-id">

            <div class="form-group-modal">
                <label for="fp-titulo">Título de la Prenómina:</label>
                <input type="text" id="fp-titulo" class="form-control-modal" placeholder="Ej. Prenómina Semanal — Semana 51">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                <div class="form-group-modal">
                    <label for="fp-fecha-cierre">Día de Prenómina (Calendario):</label>
                    <input type="date" id="fp-fecha-cierre" class="form-control-modal" onchange="autoSuggestPrenominaMeta()">
                </div>
                <div class="form-group-modal">
                    <label for="fp-tipo-pago">Tipo de Pago:</label>
                    <select id="fp-tipo-pago" class="form-control-modal">
                        @foreach($tiposPago as $tp)
                            <option value="{{ $tp }}">{{ $tp }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 90px; gap: 0.75rem;">
                <div class="form-group-modal">
                    <label for="fp-periodo-inicio">Periodo Inicio (opc.):</label>
                    <input type="date" id="fp-periodo-inicio" class="form-control-modal">
                </div>
                <div class="form-group-modal">
                    <label for="fp-periodo-fin">Periodo Fin (opc.):</label>
                    <input type="date" id="fp-periodo-fin" class="form-control-modal">
                </div>
                <div class="form-group-modal">
                    <label for="fp-semana">Semana:</label>
                    <input type="number" id="fp-semana" class="form-control-modal" min="1" max="53" placeholder="Ej. 51">
                </div>
            </div>

            <div class="form-group-modal">
                <label for="fp-descripcion">Notas / Instrucciones iniciales (opcional):</label>
                <textarea id="fp-descripcion" rows="2" class="form-control-modal" placeholder="Ej. Incluir incidencias aprobadas hasta las 12:00 PM y archivo de horas extras..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeFormPrenominaModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" id="fp-submit-btn" onclick="submitFormPrenomina(this)">Guardar en Calendario</button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: VISTA PREVIA RÁPIDA DE LA PRENÓMINA -->
<div id="previewPrenominaModal" class="modal-overlay hidden" onclick="if (event.target === this) closePreviewModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <div style="min-width: 0;">
                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                    <h4 id="pv-titulo" style="margin: 0; font-size: 1.05rem;">Cargando...</h4>
                </div>
                <div style="display: flex; align-items: center; gap: 0.45rem; margin-top: 0.35rem; flex-wrap: wrap;">
                    <span id="pv-tipo-badge" class="pn-tipo-chip">—</span>
                    <span id="pv-estatus-badge" class="pn-status-badge pn-badge-prog">—</span>
                    <span id="pv-corr-badge" class="pn-corr-alert hidden">⚠️ 0 corrección(es)</span>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closePreviewModal()">&times;</button>
        </div>

        <div class="modal-body">
            <div class="pv-meta-grid">
                <div class="pv-meta-box">
                    <span class="pv-meta-lbl">Día de Prenómina</span>
                    <strong id="pv-fecha">—</strong>
                </div>
                <div class="pv-meta-box">
                    <span class="pv-meta-lbl">Semana</span>
                    <strong id="pv-semana">—</strong>
                </div>
                <div class="pv-meta-box">
                    <span class="pv-meta-lbl">Periodo</span>
                    <strong id="pv-periodo">—</strong>
                </div>
                <div class="pv-meta-box">
                    <span class="pv-meta-lbl">Programada por</span>
                    <strong id="pv-creado">—</strong>
                </div>
            </div>

            <div id="pv-desc-wrap" class="pv-desc-box hidden"></div>

            <div class="pv-stats-row">
                <div class="pv-stat-pill">
                    <span style="display:inline-flex;align-items:center;justify-content:center;gap:4px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                        Documentos
                    </span>
                    <strong id="pv-docs-count">0</strong>
                </div>
                <div class="pv-stat-pill">
                    <span style="display:inline-flex;align-items:center;justify-content:center;gap:4px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        Mensajes
                    </span>
                    <strong id="pv-msgs-count">0</strong>
                </div>
                <div class="pv-stat-pill pv-stat-corr">
                    <span style="display:inline-flex;align-items:center;justify-content:center;gap:4px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        Correcciones
                    </span>
                    <strong id="pv-corr-count">0</strong>
                </div>
            </div>

            <div id="pv-latest-wrap" class="pv-latest-box hidden">
                <span class="pv-meta-lbl" id="pv-latest-label">Última actividad</span>
                <div id="pv-latest-text" style="font-size: 0.82rem; color: var(--text-main); margin-top: 0.2rem;"></div>
            </div>
        </div>

        <div class="modal-footer" style="justify-content: space-between;">
            <button type="button" class="btn-secondary" onclick="closePreviewModal()">Cerrar</button>
            <a id="pv-detail-link" href="#" class="btn-primary-action" style="text-decoration: none;">
                Ver detalles completos →
            </a>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .pn-container {
        display: flex; flex-direction: column; gap: 0.75rem;
        min-height: calc(100vh - var(--topbar-height, 68px) - 2.75rem);
    }

    /* Barra superior moderna unificada */
    .pn-top-shell {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;
        background-color: var(--bg-card); border: 1px solid #cbd5e1; border-radius: 14px;
        padding: 0.6rem 0.95rem; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        flex-shrink: 0;
    }
    .pn-top-left { display: flex; align-items: center; gap: 0.9rem; flex-wrap: wrap; }

    .pn-segmented-tabs {
        display: inline-flex; align-items: center; gap: 0.2rem;
        background-color: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 10px; padding: 0.22rem;
    }
    .pn-tab-btn {
        background: transparent; border: none; padding: 0.42rem 0.85rem; font-size: 0.82rem; font-weight: 600;
        color: var(--text-muted); cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;
        border-radius: 8px; transition: all 0.15s ease;
    }
    .pn-tab-btn:hover { color: var(--text-main); }
    .pn-tab-btn.active {
        background-color: var(--bg-card); color: var(--primary);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
    }
    .pn-tab-count {
        font-size: 0.68rem; font-weight: 700; padding: 0.05rem 0.42rem; border-radius: 9999px;
        background-color: var(--bg-page); color: var(--text-muted);
    }
    .pn-tab-btn.active .pn-tab-count { background-color: rgba(37, 99, 235, 0.1); color: var(--primary); }

    .pn-kpi-pills { display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; }
    .pn-kpi-pill {
        display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.36rem 0.72rem;
        border-radius: 9999px; background-color: var(--bg-page); border: 1px solid var(--border-color);
        cursor: pointer; transition: all 0.15s ease; font-size: 0.76rem; color: var(--text-muted);
    }
    .pn-kpi-pill:hover { border-color: var(--primary); transform: translateY(-1px); }
    .pn-kpi-pill .kp-lbl { font-weight: 600; }
    .pn-kpi-pill strong { font-size: 0.84rem; font-weight: 800; color: var(--text-main); }
    .pn-kpi-pill.kpi-month strong { color: #1d4ed8; }
    .pn-kpi-pill.kpi-corr strong { color: #dc2626; }
    .pn-kpi-pill.kpi-active strong { color: #d97706; }
    .pn-kpi-pill.kpi-closed strong { color: #059669; }
    .pn-btn-new { border-radius: 10px; padding: 0.48rem 1rem; font-size: 0.82rem; }

    .pn-tab-panel { display: none; }
    .pn-tab-panel.active { display: flex; flex-direction: column; flex: 1; min-height: 0; }

    /* Calendario mensual moderno (ocupa 100% del alto restante) */
    .pn-cal-card {
        background-color: var(--bg-card); border: 1px solid #cbd5e1;
        border-radius: 16px; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
        overflow: hidden; display: flex; flex-direction: column; flex: 1; min-height: 540px;
    }
    .pn-cal-toolbar {
        padding: 0.7rem 1.15rem; border-bottom: 1px solid #cbd5e1;
        background-color: #f1f5f9;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.6rem;
        flex-shrink: 0;
    }
    .pn-cal-nav { display: flex; align-items: center; gap: 0.85rem; }
    .pn-cal-nav h2 { font-size: 1.12rem; font-weight: 800; letter-spacing: -0.01em; text-transform: capitalize; margin: 0; color: var(--text-main); }
    .pn-nav-group {
        display: inline-flex; align-items: center; background-color: var(--bg-card);
        border: 1px solid #cbd5e1; border-radius: 9px; overflow: hidden;
    }
    .pn-nav-btn {
        background: transparent; border: none; color: var(--text-main); padding: 0.34rem 0.58rem;
        cursor: pointer; display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.78rem; font-weight: 600; transition: background-color 0.12s ease;
    }
    .pn-nav-btn:hover { background-color: var(--bg-card-hover); color: var(--primary); }
    .pn-nav-today {
        border-left: 1px solid #cbd5e1; border-right: 1px solid #cbd5e1;
        padding: 0.34rem 0.75rem;
    }

    .pn-cal-legend { display: flex; align-items: center; gap: 0.9rem; flex-wrap: wrap; font-size: 0.74rem; color: var(--text-muted); font-weight: 600; }
    .pn-legend-item { display: inline-flex; align-items: center; gap: 0.35rem; }
    .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
    .dot-programada { background: #3b82f6; }
    .dot-proceso { background: #f59e0b; }
    .dot-correccion { background: #ef4444; }
    .dot-cerrada { background: #10b981; }

    .pn-cal-weekdays {
        display: grid; grid-template-columns: repeat(7, 1fr);
        background-color: #e2e8f0; border-bottom: 1px solid #cbd5e1;
        flex-shrink: 0;
    }
    .pn-cal-weekdays div {
        padding: 0.46rem 0.5rem; text-align: center; font-size: 0.7rem; font-weight: 800;
        color: #334155; text-transform: uppercase; letter-spacing: 0.05em;
    }

    .pn-cal-grid {
        display: grid; grid-template-columns: repeat(7, 1fr);
        grid-auto-rows: minmax(92px, 1fr); flex: 1;
    }
    .pn-cal-cell {
        border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;
        padding: 0.44rem 0.48rem; display: flex; flex-direction: column; gap: 0.3rem;
        background-color: var(--bg-card); position: relative; transition: background-color 0.14s ease;
    }
    .pn-cal-cell:nth-child(7n) { border-right: none; }
    .pn-cal-cell:nth-child(7n-1), .pn-cal-cell:nth-child(7n) { background-color: #f8fafc; }
    .pn-cal-cell.is-other-month { background-color: #f1f5f9; }
    .pn-cal-cell.is-other-month .pn-day-num { color: #94a3b8; font-weight: 500; }
    .pn-cal-cell.is-today {
        background: linear-gradient(180deg, rgba(37, 99, 235, 0.09) 0%, rgba(37, 99, 235, 0.02) 100%);
        box-shadow: inset 0 3px 0 0 var(--primary);
    }
    .pn-cal-cell:hover { background-color: rgba(37, 99, 235, 0.04); }
    .pn-cal-cell:hover .pn-day-add-btn { opacity: 1; }

    .pn-cal-day-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.08rem; }
    .pn-day-num {
        font-size: 0.76rem; font-weight: 700; color: var(--text-main);
        width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9999px;
    }
    .pn-cal-cell.is-today .pn-day-num {
        background-color: var(--primary); color: #ffffff;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35);
    }
    .pn-day-add-btn {
        opacity: 0; background: var(--bg-card); color: var(--primary); border: 1px solid rgba(37, 99, 235, 0.28);
        width: 22px; height: 22px; border-radius: 6px; font-size: 0.85rem; font-weight: 700;
        cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: all 0.14s ease;
    }
    .pn-day-add-btn:hover { background: var(--primary); color: #ffffff; border-color: var(--primary); }

    .pn-event-chip {
        border-radius: 8px; padding: 0.3rem 0.46rem; font-size: 0.7rem; cursor: pointer;
        border: 1px solid rgba(59, 130, 246, 0.24); border-left: 3.5px solid #3b82f6;
        background: rgba(59, 130, 246, 0.08); color: #1e3a8a;
        display: flex; flex-direction: column; gap: 3px;
        transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
    }
    .pn-event-chip:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08); }
    .pn-event-chip.st-EN_PROCESO { border-color: rgba(245, 158, 11, 0.28); border-left-color: #f59e0b; background: rgba(245, 158, 11, 0.1); color: #92400e; }
    .pn-event-chip.st-CORRECCION { border-color: rgba(239, 68, 68, 0.3); border-left-color: #ef4444; background: rgba(239, 68, 68, 0.1); color: #991b1b; }
    .pn-event-chip.st-CERRADA { border-color: rgba(16, 185, 129, 0.28); border-left-color: #10b981; background: rgba(16, 185, 129, 0.1); color: #065f46; }
    .pn-event-title { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2; }
    .pn-event-meta { font-size: 0.64rem; opacity: 0.86; display: flex; align-items: center; gap: 0.45rem; }

    /* Tabla Listado */
    .table-container-card {
        background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden;
    }
    .table-header-toolbar { padding: 1.15rem 1.25rem; border-bottom: 1px solid var(--border-color); }
    .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
    .table-toolbar-title { font-size: 1.02rem; font-weight: 700; }
    .pn-filter-pill {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.3rem 0.78rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;
    }
    .pn-filter-pill:hover { border-color: var(--primary); color: var(--primary); }
    .pn-filter-pill.active { background-color: var(--primary); border-color: var(--primary); color: #ffffff; }
    .search-input-box { position: relative; width: 100%; max-width: 280px; }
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

    .pn-tipo-chip {
        display: inline-flex; padding: 0.16rem 0.55rem; border-radius: 6px; font-size: 0.72rem; font-weight: 700;
        background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color);
    }
    .pn-status-badge { display: inline-flex; align-items: center; padding: 0.22rem 0.65rem; border-radius: 9999px; font-size: 0.72rem; font-weight: 700; }
    .pn-badge-prog { background: rgba(59, 130, 246, 0.12); color: #1d4ed8; }
    .pn-badge-proc { background: rgba(245, 158, 11, 0.14); color: #b45309; }
    .pn-badge-corr { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
    .pn-badge-cerr { background: rgba(16, 185, 129, 0.14); color: #047857; }

    .btn-open-pn {
        background: rgba(37, 99, 235, 0.1); color: var(--primary); border: 1px solid rgba(37, 99, 235, 0.25);
        border-radius: 7px; padding: 0.34rem 0.78rem; font-size: 0.76rem; font-weight: 600; cursor: pointer;
    }
    .btn-open-pn:hover { background: var(--primary); color: #ffffff; }

    /* Workspace Modal */
    .pn-workspace-dialog {
        max-width: 1060px !important; width: 96vw !important; max-height: 90vh;
        display: flex; flex-direction: column; overflow: hidden;
    }
    .pn-ws-header {
        padding: 1.05rem 1.35rem; border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
    }
    .pn-ws-header-actions { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
    .pn-ws-status-select {
        background-color: var(--bg-page); border: 1px solid var(--border-color); border-radius: 8px;
        padding: 0.36rem 0.65rem; font-size: 0.78rem; font-weight: 600; color: var(--text-main); outline: none;
    }
    .btn-ws-link {
        display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.38rem 0.75rem;
        border-radius: 8px; font-size: 0.76rem; font-weight: 600; text-decoration: none;
        background: rgba(29, 78, 216, 0.1); color: #1d4ed8; border: 1px solid rgba(29, 78, 216, 0.25);
    }
    .btn-ws-link:hover { background: #1d4ed8; color: #ffffff; }
    .btn-ws-delete {
        background: rgba(239, 68, 68, 0.1); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25);
        border-radius: 8px; padding: 0.35rem 0.6rem; font-size: 0.8rem; cursor: pointer;
    }
    .btn-ws-delete:hover { background: #dc2626; color: #ffffff; }

    .pn-ws-desc {
        padding: 0.65rem 1.35rem; background-color: var(--bg-page); border-bottom: 1px solid var(--border-color);
        font-size: 0.82rem; color: var(--text-muted);
    }

    .pn-ws-body {
        display: grid; grid-template-columns: 360px 1fr; flex: 1; min-height: 440px; overflow: hidden;
    }
    @media (max-width: 860px) {
        .pn-ws-body { grid-template-columns: 1fr; overflow-y: auto; }
    }
    .pn-ws-col { display: flex; flex-direction: column; overflow: hidden; }
    .pn-ws-docs { border-right: 1px solid var(--border-color); background-color: var(--bg-page); }
    .pn-ws-col-header {
        padding: 0.85rem 1.15rem; border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; background-color: var(--bg-card);
    }
    .pn-ws-col-header h5 { margin: 0; font-size: 0.86rem; font-weight: 700; display: flex; align-items: center; gap: 0.45rem; }
    .pn-mini-pill {
        font-size: 0.7rem; padding: 0.08rem 0.45rem; border-radius: 9999px;
        background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
    }
    .pn-corr-alert {
        font-size: 0.71rem; font-weight: 700; padding: 0.16rem 0.55rem; border-radius: 9999px;
        background: rgba(239, 68, 68, 0.14); color: #dc2626;
    }

    /* Adjuntos */
    .pn-upload-box {
        padding: 0.85rem 1.1rem; border-bottom: 1px solid var(--border-color);
        display: flex; flex-direction: column; gap: 0.35rem; align-items: stretch;
    }
    .btn-upload-doc {
        display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem;
        padding: 0.55rem 0.9rem; border-radius: 9px; font-size: 0.82rem; font-weight: 600;
        background-color: var(--bg-card); color: var(--primary); border: 1.5px dashed rgba(37, 99, 235, 0.45);
        cursor: pointer;
    }
    .btn-upload-doc:hover { background-color: rgba(37, 99, 235, 0.06); border-color: var(--primary); }
    .pn-upload-hint { font-size: 0.7rem; color: var(--text-muted); text-align: center; }
    .pn-docs-list { flex: 1; overflow-y: auto; padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.6rem; }
    .pn-doc-card {
        background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px;
        padding: 0.65rem 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 0.6rem;
    }
    .pn-doc-ext {
        width: 36px; height: 36px; border-radius: 8px; flex-shrink: 0;
        background: rgba(37, 99, 235, 0.1); color: #1d4ed8; font-size: 0.64rem; font-weight: 800;
        display: flex; align-items: center; justify-content: center;
    }
    .pn-doc-info { min-width: 0; flex: 1; }
    .pn-doc-name { font-size: 0.8rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pn-doc-meta { font-size: 0.69rem; color: var(--text-muted); }
    .pn-doc-actions { display: flex; align-items: center; gap: 0.3rem; flex-shrink: 0; }
    .pn-doc-btn {
        background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main);
        border-radius: 6px; padding: 0.25rem 0.48rem; font-size: 0.74rem; text-decoration: none; cursor: pointer;
    }
    .pn-doc-btn:hover { border-color: var(--primary); color: var(--primary); }
    .pn-doc-btn.del:hover { border-color: #dc2626; color: #dc2626; }

    /* Chat y Correcciones */
    .pn-chat-feed {
        flex: 1; overflow-y: auto; padding: 1rem 1.2rem; display: flex; flex-direction: column; gap: 0.75rem;
        background-color: var(--bg-card);
    }
    .pn-msg-system {
        align-self: center; font-size: 0.72rem; color: var(--text-muted);
        background: var(--bg-page); border: 1px solid var(--border-color);
        padding: 0.22rem 0.75rem; border-radius: 9999px; text-align: center;
    }
    .pn-msg-bubble {
        max-width: 85%; align-self: flex-start;
        background: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 12px; padding: 0.65rem 0.85rem;
    }
    .pn-msg-bubble.is-mine {
        align-self: flex-end; background: rgba(37, 99, 235, 0.08); border-color: rgba(37, 99, 235, 0.25);
    }
    .pn-msg-head { display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; margin-bottom: 0.25rem; }
    .pn-msg-author { font-size: 0.74rem; font-weight: 700; color: var(--text-main); }
    .pn-msg-role { font-size: 0.66rem; color: var(--text-muted); font-weight: 600; margin-left: 4px; }
    .pn-msg-date { font-size: 0.66rem; color: var(--text-muted); }
    .pn-msg-text { font-size: 0.84rem; color: var(--text-main); white-space: pre-wrap; line-height: 1.4; }

    .pn-msg-corr {
        align-self: stretch; border-radius: 12px; padding: 0.75rem 0.95rem;
        background: rgba(239, 68, 68, 0.07); border: 1.5px solid rgba(239, 68, 68, 0.35);
    }
    .pn-msg-corr.is-resolved {
        background: rgba(16, 185, 129, 0.06); border-color: rgba(16, 185, 129, 0.3);
    }
    .pn-corr-tag {
        display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.69rem; font-weight: 800;
        text-transform: uppercase; color: #dc2626; margin-bottom: 0.3rem;
    }
    .pn-msg-corr.is-resolved .pn-corr-tag { color: #047857; }
    .pn-corr-footer {
        display: flex; align-items: center; justify-content: space-between; margin-top: 0.5rem;
        padding-top: 0.45rem; border-top: 1px dashed rgba(0, 0, 0, 0.1); font-size: 0.72rem;
    }
    .btn-resolve-corr {
        background: #10b981; color: #ffffff; border: none; border-radius: 9999px;
        padding: 0.26rem 0.72rem; font-size: 0.72rem; font-weight: 700; cursor: pointer;
    }
    .btn-resolve-corr:hover { background: #059669; }

    .pn-chat-composer {
        padding: 0.8rem 1.15rem; border-top: 1px solid var(--border-color);
        background-color: var(--bg-page); display: flex; flex-direction: column; gap: 0.55rem;
    }
    .pn-composer-mode { display: flex; gap: 0.45rem; }
    .pn-mode-btn {
        background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.26rem 0.72rem; font-size: 0.74rem; font-weight: 700; cursor: pointer;
    }
    .pn-mode-btn.active { background: var(--primary); border-color: var(--primary); color: #ffffff; }
    .pn-mode-btn.mode-corr.active { background: #dc2626; border-color: #dc2626; color: #ffffff; }
    .pn-composer-row { display: flex; gap: 0.6rem; align-items: flex-end; }

    .pn-empty-mini { text-align: center; padding: 2rem 1rem; font-size: 0.82rem; color: var(--text-muted); font-style: italic; }

    /* Botones y Modales base */
    .btn-primary-action {
        background-color: var(--primary); color: #ffffff; border: none; border-radius: 8px;
        padding: 0.55rem 1.15rem; font-size: 0.875rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.45rem;
    }
    .btn-primary-action:hover { background-color: var(--primary-hover); }
    .btn-secondary {
        background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main);
        padding: 0.45rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; cursor: pointer;
    }
    .modal-overlay {
        position: fixed; inset: 0; background-color: rgba(0, 0, 0, 0.52); /* sin backdrop-filter (12-16): desenfocar páginas grandes hacía muy lentos los modales */
        z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 1.25rem;
    }
    .modal-content {
        width: 100%; max-width: 480px; background-color: var(--bg-card); border: 1px solid var(--border-color);
        border-radius: 16px; box-shadow: var(--shadow-lg); overflow: hidden;
    }
    .modal-header { padding: 1.05rem 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; }
    .modal-header h4 { font-size: 1.05rem; font-weight: 700; margin: 0; }
    .btn-close-modal { background: none; border: none; font-size: 1.5rem; color: var(--text-muted); cursor: pointer; line-height: 1; }
    .modal-body { padding: 1.15rem 1.25rem; display: flex; flex-direction: column; gap: 0.85rem; }
    .form-group-modal { display: flex; flex-direction: column; gap: 0.35rem; }
    .form-group-modal label { font-size: 0.78rem; font-weight: 600; color: var(--text-muted); }
    .form-control-modal {
        width: 100%; background-color: var(--bg-page); border: 1px solid var(--border-color);
        border-radius: 8px; padding: 0.52rem 0.75rem; font-family: inherit; font-size: 0.86rem; color: var(--text-main); outline: none;
    }
    .form-control-modal:focus { border-color: var(--primary); }
    .modal-footer { padding: 0.9rem 1.25rem; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 0.65rem; }
    .hidden { display: none !important; }

    /* Estilos Vista Previa Rápida */
    .pv-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; }
    .pv-meta-box {
        background: var(--bg-page); border: 1px solid var(--border-color); border-radius: 10px;
        padding: 0.6rem 0.8rem; display: flex; flex-direction: column; gap: 2px;
    }
    .pv-meta-lbl { font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.03em; }
    .pv-meta-box strong { font-size: 0.86rem; color: var(--text-main); }
    .pv-desc-box {
        background: var(--bg-page); border-left: 3px solid var(--primary); border-radius: 8px;
        padding: 0.6rem 0.8rem; font-size: 0.82rem; color: var(--text-muted); line-height: 1.4;
    }
    .pv-stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.6rem; }
    .pv-stat-pill {
        background: var(--bg-page); border: 1px solid var(--border-color); border-radius: 10px;
        padding: 0.55rem 0.65rem; text-align: center; display: flex; flex-direction: column; gap: 2px;
        font-size: 0.72rem; color: var(--text-muted); font-weight: 600;
    }
    .pv-stat-pill strong { font-size: 1.05rem; color: var(--text-main); }
    .pv-stat-pill.pv-stat-corr strong { color: #dc2626; }
    .pv-latest-box {
        background: rgba(37, 99, 235, 0.05); border: 1px solid rgba(37, 99, 235, 0.18);
        border-radius: 10px; padding: 0.65rem 0.85rem;
    }
    .pv-latest-box.is-corr { background: rgba(239, 68, 68, 0.06); border-color: rgba(239, 68, 68, 0.3); }

    /* Soporte completo de alto contraste para Modo Oscuro */
    [data-theme="dark"] .pn-top-shell,
    [data-theme="dark"] .pn-cal-card {
        border-color: #293548;
        box-shadow: 0 6px 24px rgba(0, 0, 0, 0.35);
    }
    [data-theme="dark"] .pn-cal-toolbar {
        background-color: #1b263b;
        border-bottom-color: #293548;
    }
    [data-theme="dark"] .pn-nav-group,
    [data-theme="dark"] .pn-nav-today {
        border-color: #334155;
    }
    [data-theme="dark"] .pn-cal-weekdays {
        background-color: #0f172a;
        border-bottom-color: #293548;
    }
    [data-theme="dark"] .pn-cal-weekdays div {
        color: #94a3b8;
    }
    [data-theme="dark"] .pn-cal-cell {
        background-color: #151f32;
        border-color: #24324a;
    }
    [data-theme="dark"] .pn-cal-cell:nth-child(7n-1),
    [data-theme="dark"] .pn-cal-cell:nth-child(7n) {
        background-color: #121b2c;
    }
    [data-theme="dark"] .pn-cal-cell.is-other-month {
        background-color: #0d1422;
    }
    [data-theme="dark"] .pn-cal-cell.is-other-month .pn-day-num {
        color: #475569;
    }
    [data-theme="dark"] .pn-cal-cell.is-today {
        background: linear-gradient(180deg, rgba(59, 130, 246, 0.18) 0%, rgba(59, 130, 246, 0.04) 100%);
    }
    [data-theme="dark"] .pn-cal-cell:hover {
        background-color: #1b2940;
    }
    [data-theme="dark"] .pn-event-chip {
        background: rgba(59, 130, 246, 0.22);
        border-color: rgba(96, 165, 250, 0.45);
        border-left-color: #60a5fa;
        color: #eff6ff;
    }
    [data-theme="dark"] .pn-event-chip.st-EN_PROCESO {
        background: rgba(245, 158, 11, 0.22);
        border-color: rgba(251, 191, 36, 0.45);
        border-left-color: #fbbf24;
        color: #fef3c7;
    }
    [data-theme="dark"] .pn-event-chip.st-CORRECCION {
        background: rgba(239, 68, 68, 0.25);
        border-color: rgba(248, 113, 113, 0.5);
        border-left-color: #f87171;
        color: #fee2e2;
    }
    [data-theme="dark"] .pn-event-chip.st-CERRADA {
        background: rgba(16, 185, 129, 0.22);
        border-color: rgba(52, 211, 153, 0.45);
        border-left-color: #34d399;
        color: #d1fae5;
    }
    [data-theme="dark"] .pn-kpi-pill.kpi-month strong { color: #60a5fa; }
    [data-theme="dark"] .pn-kpi-pill.kpi-corr strong { color: #f87171; }
    [data-theme="dark"] .pn-kpi-pill.kpi-active strong { color: #fbbf24; }
    [data-theme="dark"] .pn-kpi-pill.kpi-closed strong { color: #34d399; }
    [data-theme="dark"] .pn-badge-prog { background: rgba(59, 130, 246, 0.24); color: #bfdbfe; }
    [data-theme="dark"] .pn-badge-proc { background: rgba(245, 158, 11, 0.24); color: #fde68a; }
    [data-theme="dark"] .pn-badge-corr { background: rgba(239, 68, 68, 0.26); color: #fecaca; }
    [data-theme="dark"] .pn-badge-cerr { background: rgba(16, 185, 129, 0.24); color: #a7f3d0; }

    /* ===== Responsive Móvil ===== */
    @media (max-width: 768px) {
        .pn-container {
            min-height: auto;
            gap: 0.75rem;
        }
        .pn-top-shell {
            flex-direction: column;
            align-items: stretch;
            padding: 0.75rem;
            gap: 0.65rem;
        }
        .pn-top-left {
            flex-direction: column;
            align-items: stretch;
            gap: 0.6rem;
        }
        .pn-segmented-tabs {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .pn-tab-btn {
            justify-content: center;
            padding: 0.5rem 0.65rem;
        }
        .pn-kpi-pills {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.45rem;
        }
        .pn-kpi-pill {
            justify-content: space-between;
            padding: 0.35rem 0.6rem;
            font-size: 0.74rem;
        }
        .pn-btn-new {
            width: 100%;
            justify-content: center;
            padding: 0.6rem 1rem;
        }

        /* Calendario compacto en móvil */
        .pn-cal-card {
            min-height: auto;
            border-radius: 12px;
        }
        .pn-cal-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0.55rem;
            padding: 0.7rem 0.8rem;
        }
        .pn-cal-nav {
            justify-content: space-between;
        }
        .pn-cal-title {
            font-size: 0.98rem;
            min-width: 0;
        }
        .pn-cal-legend {
            gap: 0.5rem;
            font-size: 0.68rem;
            justify-content: flex-start;
        }
        .pn-cal-weekdays div {
            padding: 0.38rem 0.1rem;
            font-size: 0.58rem;
            letter-spacing: 0;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pn-cal-grid {
            grid-auto-rows: minmax(66px, auto);
        }
        .pn-cal-cell {
            padding: 0.2rem;
            min-height: 66px;
        }
        .pn-day-num {
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
        }
        .pn-day-add-btn {
            width: 18px;
            height: 18px;
            font-size: 0.75rem;
        }
        .pn-event-chip {
            padding: 0.18rem 0.25rem;
            border-left-width: 2px;
        }
        .pn-event-title {
            font-size: 0.62rem;
        }
        .pn-event-meta {
            display: none;
        }

        /* Listado de Prenóminas en tarjetas */
        .table-container-card {
            padding: 0.85rem;
        }
        .table-header-toolbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0.65rem;
        }
        .search-input-box {
            width: 100%;
        }
        .search-input-box input {
            width: 100%;
        }
        #pnListTable,
        #pnListTable tbody {
            display: block;
            width: 100%;
        }
        #pnListTable thead {
            display: none;
        }
        #pnListTable tbody tr.pn-list-row {
            display: block;
            background-color: var(--bg-page);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.85rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        #pnListTable tbody tr.pn-list-row td {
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
        #pnListTable tbody tr.pn-list-row td:nth-child(2) {
            display: block;
            text-align: left;
            padding: 0.45rem 0 !important;
        }
        #pnListTable tbody tr.pn-list-row td:nth-child(1)::before { content: "Fecha"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #pnListTable tbody tr.pn-list-row td:nth-child(3)::before { content: "Tipo"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #pnListTable tbody tr.pn-list-row td:nth-child(4)::before { content: "Estatus"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #pnListTable tbody tr.pn-list-row td:nth-child(5)::before { content: "Actividad"; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; }
        #pnListTable tbody tr.pn-list-row td:last-child {
            border-bottom: none;
            padding-top: 0.6rem !important;
            justify-content: flex-end;
        }
        #pnListTable tbody tr.pn-list-row td:last-child .btn-open-pn {
            width: 100%;
            text-align: center;
            justify-content: center;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    const PUEDE_GESTIONAR_PN = @json(auth()->user()->can('actions.prenomina_gestionar'));
    const PUEDE_PARTICIPAR_PN = @json(auth()->user()->can('actions.prenomina_participar'));
    const HOY_MX = @json($hoyMx);
    const MESES_ES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    let calYear = {{ $anioActual }};
    let calMonth = {{ $mesActual }}; // 1..12
    let calEvents = [];
    let currentPnListStatus = 'ALL';
    let currentWorkspacePn = null;
    let composerMode = 'COMENTARIO';

    function escapeHtmlPn(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function switchPnTab(tabId) {
        document.querySelectorAll('.pn-tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.pn-tab-btn').forEach(b => b.classList.toggle('active', b.getAttribute('data-tab') === tabId));
        document.getElementById(tabId)?.classList.add('active');
    }

    // --- CALENDARIO MENSUAL ---
    function changeCalMonth(delta) {
        calMonth += delta;
        if (calMonth < 1) { calMonth = 12; calYear--; }
        if (calMonth > 12) { calMonth = 1; calYear++; }
        loadCalendarMonth();
    }

    function goCalToday() {
        const parts = HOY_MX.split('-');
        calYear = parseInt(parts[0], 10);
        calMonth = parseInt(parts[1], 10);
        loadCalendarMonth();
    }

    async function loadCalendarMonth() {
        document.getElementById('pn-cal-title').textContent = `${MESES_ES[calMonth - 1]} ${calYear}`;
        try {
            const resp = await fetch(`{{ route('prenomina.eventos') }}?year=${calYear}&month=${calMonth}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json().catch(() => ({}));
            calEvents = Array.isArray(data.prenominas) ? data.prenominas : [];
        } catch (e) {
            calEvents = [];
        }
        renderCalendarGrid();
    }

    function renderCalendarGrid() {
        const grid = document.getElementById('pn-cal-grid');
        if (!grid) return;

        const firstDay = new Date(calYear, calMonth - 1, 1);
        const daysInMonth = new Date(calYear, calMonth, 0).getDate();
        const startOffset = (firstDay.getDay() + 6) % 7; // Lunes = 0
        const totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;
        const startDate = new Date(calYear, calMonth - 1, 1 - startOffset);

        const eventsByDate = {};
        calEvents.forEach(ev => {
            if (!eventsByDate[ev.fecha_cierre]) eventsByDate[ev.fecha_cierre] = [];
            eventsByDate[ev.fecha_cierre].push(ev);
        });

        let html = '';
        for (let i = 0; i < totalCells; i++) {
            const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            const iso = `${y}-${m}-${day}`;
            const isOther = (d.getMonth() + 1) !== calMonth;
            const isToday = iso === HOY_MX;

            const dayEvents = eventsByDate[iso] || [];
            const svgClip = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>';
            const svgMsg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>';
            const svgWarn = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
            const chipsHtml = dayEvents.map(ev => {
                const corrTag = ev.correcciones_pendientes > 0 ? `<span style="color:#dc2626;font-weight:800;display:inline-flex;align-items:center;gap:2px;">${svgWarn}${ev.correcciones_pendientes}</span>` : '';
                return `
                    <div class="pn-event-chip st-${escapeHtmlPn(ev.estatus)}" onclick="event.stopPropagation(); openWorkspaceModal(${ev.id})" title="${escapeHtmlPn(ev.titulo)} (${escapeHtmlPn(ev.estatus_label)})">
                        <span class="pn-event-title">${escapeHtmlPn(ev.titulo)}</span>
                        <span class="pn-event-meta">
                            <span>${escapeHtmlPn(ev.tipo_pago)}</span>
                            <span style="display:inline-flex;align-items:center;gap:2px;">${svgClip}${ev.adjuntos_count}</span>
                            <span style="display:inline-flex;align-items:center;gap:2px;">${svgMsg}${ev.mensajes_count}</span>
                            ${corrTag}
                        </span>
                    </div>
                `;
            }).join('');

            const addBtn = PUEDE_GESTIONAR_PN
                ? `<button type="button" class="pn-day-add-btn" onclick="event.stopPropagation(); openFormPrenominaModal('${iso}')" title="Programar prenómina el ${day}/${m}/${y}">+</button>`
                : '';

            html += `
                <div class="pn-cal-cell ${isOther ? 'is-other-month' : ''} ${isToday ? 'is-today' : ''}" ${PUEDE_GESTIONAR_PN ? `ondblclick="openFormPrenominaModal('${iso}')"` : ''}>
                    <div class="pn-cal-day-head">
                        <span class="pn-day-num">${d.getDate()}</span>
                        ${addBtn}
                    </div>
                    ${chipsHtml}
                </div>
            `;
        }
        grid.innerHTML = html;
    }

    // --- LISTADO ---
    function setPnListFilter(status) {
        currentPnListStatus = status;
        document.querySelectorAll('.pn-filter-pill').forEach(b => b.classList.toggle('active', b.getAttribute('data-status') === status));
        applyPnListFilter();
    }

    function applyPnListFilter() {
        const q = (document.getElementById('pnListSearch')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#pnListTable tbody tr.pn-list-row');
        let visible = 0;
        rows.forEach(r => {
            const st = r.getAttribute('data-status') || '';
            const okSt = currentPnListStatus === 'ALL' || st === currentPnListStatus;
            const okTxt = !q || (r.textContent || '').toLowerCase().includes(q);
            const show = okSt && okTxt;
            r.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        const emp = document.getElementById('pn-list-empty-filtered');
        if (emp && rows.length > 0) emp.classList.toggle('hidden', visible > 0);
    }

    // --- PROGRAMAR / EDITAR PRENÓMINA ---
    function getIsoWeek(dateStr) {
        const d = new Date(dateStr + 'T12:00:00');
        d.setUTCDate(d.getUTCDate() + 4 - (d.getUTCDay() || 7));
        const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
        return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
    }

    function autoSuggestPrenominaMeta() {
        const f = document.getElementById('fp-fecha-cierre')?.value;
        if (!f) return;
        const wk = getIsoWeek(f);
        const wkEl = document.getElementById('fp-semana');
        const titEl = document.getElementById('fp-titulo');
        if (wkEl && !wkEl.value) wkEl.value = wk;
        if (titEl && !titEl.value) titEl.value = `Prenómina Semanal — Semana ${wk}`;
    }

    function openFormPrenominaModal(preselectDate = null, editObj = null) {
        document.getElementById('fp-id').value = editObj ? editObj.id : '';
        document.getElementById('fp-modal-title').textContent = editObj ? 'Editar Prenómina' : 'Programar Fecha de Prenómina';
        document.getElementById('fp-submit-btn').textContent = editObj ? 'Guardar Cambios' : 'Guardar en Calendario';

        document.getElementById('fp-titulo').value = editObj ? editObj.titulo : '';
        document.getElementById('fp-tipo-pago').value = editObj ? editObj.tipo_pago : 'Semanal';
        document.getElementById('fp-fecha-cierre').value = editObj ? editObj.fecha_cierre : (preselectDate || HOY_MX);
        document.getElementById('fp-periodo-inicio').value = editObj ? (editObj.periodo_inicio || '') : '';
        document.getElementById('fp-periodo-fin').value = editObj ? (editObj.periodo_fin || '') : '';
        document.getElementById('fp-semana').value = editObj ? (editObj.numero_semana || '') : '';
        document.getElementById('fp-descripcion').value = editObj ? (editObj.descripcion || '') : '';

        if (!editObj) autoSuggestPrenominaMeta();
        document.getElementById('formPrenominaModal')?.classList.remove('hidden');
    }

    function closeFormPrenominaModal() {
        document.getElementById('formPrenominaModal')?.classList.add('hidden');
    }

    async function submitFormPrenomina(btnEl) {
        const id = document.getElementById('fp-id').value;
        const payload = {
            titulo: document.getElementById('fp-titulo').value.trim(),
            tipo_pago: document.getElementById('fp-tipo-pago').value,
            fecha_cierre: document.getElementById('fp-fecha-cierre').value,
            periodo_inicio: document.getElementById('fp-periodo-inicio').value || null,
            periodo_fin: document.getElementById('fp-periodo-fin').value || null,
            numero_semana: document.getElementById('fp-semana').value || null,
            descripcion: document.getElementById('fp-descripcion').value.trim() || null,
        };

        if (payload.titulo.length < 3) {
            Swal.fire({ icon: 'warning', title: 'Falta título', text: 'Ingresa un título para la prenómina.', confirmButtonText: 'Entendido' });
            return;
        }
        if (!payload.fecha_cierre) {
            Swal.fire({ icon: 'warning', title: 'Falta fecha', text: 'Selecciona el día en el calendario.', confirmButtonText: 'Entendido' });
            return;
        }

        btnEl.disabled = true;
        try {
            const url = id ? `/prenomina/${id}` : `{{ route('prenomina.store') }}`;
            const method = id ? 'PUT' : 'POST';
            const resp = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(payload)
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) {
                const msg = data.error || (data.errors ? Object.values(data.errors).flat()[0] : null) || 'No se pudo guardar.';
                throw new Error(msg);
            }

            closeFormPrenominaModal();
            await Swal.fire({ icon: 'success', title: id ? 'Prenómina actualizada' : 'Prenómina programada', text: data.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            location.reload();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    // --- MODAL VISTA PREVIA RÁPIDA ---
    async function openWorkspaceModal(id) {
        const modal = document.getElementById('previewPrenominaModal');
        document.getElementById('pv-titulo').textContent = 'Cargando vista previa...';
        document.getElementById('pv-detail-link').href = `/prenomina/${id}/detalle`;
        document.getElementById('pv-desc-wrap')?.classList.add('hidden');
        document.getElementById('pv-latest-wrap')?.classList.add('hidden');
        document.getElementById('pv-corr-badge')?.classList.add('hidden');
        modal?.classList.remove('hidden');

        try {
            const resp = await fetch(`/prenomina/${id}`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo cargar la prenómina.');
            const pn = data.prenomina;

            document.getElementById('pv-titulo').textContent = pn.titulo;
            document.getElementById('pv-tipo-badge').textContent = pn.tipo_pago;

            const stBadge = document.getElementById('pv-estatus-badge');
            stBadge.textContent = pn.estatus_label;
            stBadge.className = 'pn-status-badge ' + ({
                CORRECCION: 'pn-badge-corr',
                EN_PROCESO: 'pn-badge-proc',
                CERRADA: 'pn-badge-cerr',
                PROGRAMADA: 'pn-badge-prog'
            }[pn.estatus] || 'pn-badge-prog');

            const corrBadge = document.getElementById('pv-corr-badge');
            if (corrBadge) {
                if (pn.correcciones_pendientes > 0) {
                    corrBadge.textContent = `${pn.correcciones_pendientes} corrección(es)`;
                    corrBadge.classList.remove('hidden');
                } else {
                    corrBadge.classList.add('hidden');
                }
            }

            document.getElementById('pv-fecha').textContent = pn.fecha_cierre_fmt;
            document.getElementById('pv-semana').textContent = pn.numero_semana ? `Semana ${pn.numero_semana}` : '—';
            document.getElementById('pv-periodo').textContent = (pn.periodo_inicio_fmt && pn.periodo_fin_fmt)
                ? `${pn.periodo_inicio_fmt} → ${pn.periodo_fin_fmt}` : 'Sin definir';
            document.getElementById('pv-creado').textContent = pn.creado_nombre;

            const descWrap = document.getElementById('pv-desc-wrap');
            if (descWrap) {
                if (pn.descripcion) {
                    descWrap.textContent = pn.descripcion;
                    descWrap.classList.remove('hidden');
                } else {
                    descWrap.classList.add('hidden');
                }
            }

            const docs = Array.isArray(pn.adjuntos) ? pn.adjuntos : [];
            const msgs = Array.isArray(pn.mensajes) ? pn.mensajes : [];
            document.getElementById('pv-docs-count').textContent = docs.length;
            document.getElementById('pv-msgs-count').textContent = msgs.length;
            document.getElementById('pv-corr-count').textContent = pn.correcciones_pendientes || 0;

            const latestWrap = document.getElementById('pv-latest-wrap');
            const latestLabel = document.getElementById('pv-latest-label');
            const latestText = document.getElementById('pv-latest-text');
            const pendingCorr = [...msgs].reverse().find(m => m.tipo === 'CORRECCION' && !m.resuelto);
            const lastMsg = pendingCorr || [...msgs].reverse().find(m => m.tipo !== 'SISTEMA') || msgs[msgs.length - 1];

            if (latestWrap && lastMsg) {
                latestWrap.classList.toggle('is-corr', Boolean(pendingCorr));
                latestLabel.textContent = pendingCorr
                    ? `Corrección pendiente (${lastMsg.usuario_nombre} · ${lastMsg.fecha})`
                    : `Última actividad (${lastMsg.usuario_nombre} · ${lastMsg.fecha})`;
                latestText.textContent = lastMsg.mensaje;
                latestWrap.classList.remove('hidden');
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            closePreviewModal();
        }
    }

    function closePreviewModal() {
        document.getElementById('previewPrenominaModal')?.classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadCalendarMonth();
        applyPnListFilter();
    });
</script>
@endpush
