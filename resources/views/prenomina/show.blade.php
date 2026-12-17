@extends('layouts.app')

@section('title', 'Detalle de Prenómina')
@section('page_title', 'Detalle de Prenómina')

@section('content')
<div class="pnd-container">
    <!-- Barra superior de navegación -->
    <div class="pnd-topbar">
        <a href="{{ route('prenomina.index') }}" class="btn-back-cal">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Volver al Calendario de Prenómina
        </a>
        <div class="pnd-topbar-actions">
            <a id="pnd-incidencias-link" href="#" class="btn-ws-link hidden" title="Abrir Matriz de Incidencias en este periodo">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                Ver Incidencias del Periodo
            </a>
            @can('actions.prenomina_gestionar')
                <div class="pnd-status-control">
                    <label for="pnd-estatus-select">Estatus:</label>
                    <select id="pnd-estatus-select" class="pnd-status-select" onchange="changeDetailStatus(this.value)">
                        @foreach($estatusLabels as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="btn-secondary" onclick="openEditDetailModal()">Editar</button>
                <button type="button" class="btn-ws-delete" onclick="deleteDetailPrenomina()" title="Eliminar prenómina">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    Eliminar
                </button>
            @endcan
        </div>
    </div>

    <!-- Tarjeta de Resumen Principal -->
    <div class="pnd-hero-card">
        <div class="pnd-hero-top">
            <div>
                <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                    <h1 id="pnd-titulo">{{ $prenominaData['titulo'] }}</h1>
                    <span id="pnd-tipo-badge" class="pn-tipo-chip">{{ $prenominaData['tipo_pago'] }}</span>
                    <span id="pnd-estatus-badge" class="pn-status-badge pn-badge-prog">{{ $prenominaData['estatus_label'] }}</span>
                    <span id="pnd-corr-banner" class="pn-corr-alert hidden">0 corrección(es) pendiente(s)</span>
                </div>
                <p id="pnd-descripcion" class="pnd-desc-text {{ empty($prenominaData['descripcion']) ? 'hidden' : '' }}">
                    {{ $prenominaData['descripcion'] }}
                </p>
            </div>
        </div>

        <div class="pnd-info-strip">
            <div class="pnd-info-item">
                <span class="pnd-info-lbl">Día de Prenómina</span>
                <strong id="pnd-fecha-cierre">{{ $prenominaData['fecha_cierre_fmt'] }}</strong>
            </div>
            <div class="pnd-info-item">
                <span class="pnd-info-lbl">Semana</span>
                <strong id="pnd-semana">{{ $prenominaData['numero_semana'] ? 'Semana ' . $prenominaData['numero_semana'] : '—' }}</strong>
            </div>
            <div class="pnd-info-item">
                <span class="pnd-info-lbl">Periodo Cubierto</span>
                <strong id="pnd-periodo">
                    @if($prenominaData['periodo_inicio_fmt'] && $prenominaData['periodo_fin_fmt'])
                        {{ $prenominaData['periodo_inicio_fmt'] }} → {{ $prenominaData['periodo_fin_fmt'] }}
                    @else
                        Sin definir
                    @endif
                </strong>
            </div>
            <div class="pnd-info-item">
                <span class="pnd-info-lbl">Programada por</span>
                <strong id="pnd-creado-por">{{ $prenominaData['creado_nombre'] }}</strong>
            </div>
            <div class="pnd-info-item" id="pnd-cerrado-wrap" style="{{ empty($prenominaData['cerrado_nombre']) ? 'display:none;' : '' }}">
                <span class="pnd-info-lbl">Cerrada por</span>
                <strong id="pnd-cerrado-por">{{ $prenominaData['cerrado_nombre'] }} {{ $prenominaData['cerrado_fecha'] ? '· ' . $prenominaData['cerrado_fecha'] : '' }}</strong>
            </div>
        </div>
    </div>

    <!-- Layout Principal: Documentos + Checklist | Conversación y Correcciones -->
    <div class="pnd-main-grid">
        <!-- Columna Izquierda: Checklist + Documentos Adjuntos -->
        <div style="display: flex; flex-direction: column; gap: 1rem; min-width: 0;">
            <!-- Checklist de control -->
            <div class="pnd-card">
                <div class="pnd-card-header" style="padding: 0.7rem 1.05rem;">
                    <h3>
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                        Checklist de Control <span id="pnd-chk-progress" class="pn-mini-pill">0/5</span>
                    </h3>
                </div>
                <div id="pnd-checklist-wrap" class="pnd-checklist-wrap"></div>
            </div>

            <!-- Documentos Adjuntos -->
            <div class="pnd-card pnd-docs-card">
            <div class="pnd-card-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                    Documentos Adjuntos <span id="pnd-docs-count" class="pn-mini-pill">0</span>
                </h3>
                @can('actions.prenomina_participar')
                    <div>
                        <input type="file" id="pnd-file-input" class="hidden" accept=".pdf,.xlsx,.xls,.csv,.doc,.docx,.jpg,.jpeg,.png,.zip" onchange="uploadDetailFile(this)">
                        <button type="button" class="btn-primary-action" id="pnd-upload-btn" style="padding: 0.42rem 0.85rem; font-size: 0.78rem;" onclick="document.getElementById('pnd-file-input').click()">
                            + Adjuntar archivo
                        </button>
                    </div>
                @endcan
            </div>
            <div id="pnd-docs-list" class="pnd-docs-list">
                <div class="pn-empty-mini">Sin documentos adjuntos todavía.</div>
            </div>
        </div>
        </div>

        <!-- Columna Derecha: Conversación y Notificaciones de Corrección -->
        <div class="pnd-card pnd-chat-card">
            <div class="pnd-card-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    Conversación y Correcciones <span id="pnd-msgs-count" class="pn-mini-pill">0</span>
                    <span class="pnd-live-pill" title="Actualización automática en vivo cada 4 segundos"><i class="pnd-live-dot"></i>En vivo</span>
                </h3>
                <span id="pnd-chat-corr-pill" class="pn-corr-alert hidden">0 pendiente(s)</span>
            </div>

            <div id="pnd-chat-feed" class="pnd-chat-feed">
                <div class="pn-empty-mini">Inicia la conversación o notifica una corrección aquí.</div>
            </div>

            @can('actions.prenomina_participar')
                <div class="pn-chat-composer">
                    <div class="pn-composer-mode">
                        <button type="button" class="pn-mode-btn active" id="pnd-mode-comentario" onclick="setDetailComposerMode('COMENTARIO')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            Comentario
                        </button>
                        <button type="button" class="pn-mode-btn mode-corr" id="pnd-mode-correccion" onclick="setDetailComposerMode('CORRECCION')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                            Notificar Corrección
                        </button>
                    </div>
                    <div class="pn-composer-row">
                        <textarea id="pnd-msg-input" rows="3" class="form-control-modal" placeholder="Escribe un comentario para el equipo de RH / Nóminas..."></textarea>
                        <button type="button" class="btn-primary-action" id="pnd-send-btn" onclick="sendDetailMessage(this)" style="align-self: flex-end; white-space: nowrap;">
                            Enviar
                        </button>
                    </div>
                </div>
            @endcan
        </div>
    </div>

    <!-- Tabla en vivo de Prenómina e Incidencias (en la parte inferior) -->
    <div class="pnd-card pnd-inc-card">
        <div class="pnd-card-header">
            <div>
                <h3 style="margin: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                    Prenómina e Incidencias del Periodo <span id="pnd-inc-badge" class="pn-mini-pill">En vivo</span>
                </h3>
                <div id="pnd-inc-sub" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                    Sincronizado directamente con Incidencias, Vacaciones, Incapacidades y Horas Extras aprobadas.
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" class="btn-secondary" id="pnd-inc-refresh-btn" onclick="loadPrenominaIncidencias()" title="Recargar datos en vivo desde la base de datos" style="display:inline-flex;align-items:center;gap:0.35rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                    Actualizar
                </button>
                @can('actions.incidencias_editar')
                    <a id="pnd-inc-export-btn" href="#" class="btn-excel-export hidden" style="text-decoration: none;" title="Descargar formato oficial de Prenómina (.xlsx)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        Descargar Excel (.xlsx)
                    </a>
                @endcan
            </div>
        </div>

        <!-- Semáforo de Pre-validación (Pendientes) y Foto Congelada -->
        <div id="pnd-snapshot-bar" class="pnd-snapshot-bar hidden"></div>
        <div id="pnd-pendientes-bar" class="pnd-pendientes-bar hidden"></div>

        <!-- Resumen rápido -->
        <div id="pnd-inc-summary" class="pnd-inc-summary hidden">
            <span class="pnd-sum-chip">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                <strong id="sum-emp">0</strong> empleados
            </span>
            <span class="pnd-sum-chip sum-fi">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                <strong id="sum-fi">0</strong> falta(s)
            </span>
            <span class="pnd-sum-chip sum-vac">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                <strong id="sum-vac">0</strong> día(s) vac.
            </span>
            <span class="pnd-sum-chip sum-inc">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>
                <strong id="sum-inc">0</strong> día(s) incap.
            </span>
            <span class="pnd-sum-chip sum-he">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                <strong id="sum-he">0</strong> hrs extra (<strong id="sum-he-imp">$0.00</strong>)
            </span>
            <span class="pnd-sum-chip sum-baja hidden" id="sum-baja-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="18" y1="8" x2="23" y2="13"></line><line x1="23" y1="8" x2="18" y2="13"></line></svg>
                <strong id="sum-bajas">0</strong> baja(s)
            </span>
        </div>

        <!-- Filtros de la tabla -->
        <div id="pnd-inc-toolbar" class="pnd-inc-toolbar hidden">
            <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                <input type="text" id="pnd-inc-search" class="pnd-mini-input" placeholder="Buscar # EMP, nombre, puesto..." oninput="pndIncPage = 1; renderIncidenciasTable()">
                <select id="pnd-inc-sucursal" class="pnd-mini-input" onchange="pndIncPage = 1; renderIncidenciasTable()">
                    <option value="">Ubicación Física: Todas</option>
                </select>
                <label class="pnd-nov-check">
                    <input type="checkbox" id="pnd-inc-solo-nov" onchange="pndIncPage = 1; renderIncidenciasTable()">
                    <span>Solo con faltas, permisos, vac., incap. o HE</span>
                </label>
            </div>
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; color: var(--text-muted);">
                <span id="pnd-inc-page-info">—</span>
                <select id="pnd-inc-page-size" class="pnd-mini-input" style="padding: 0.3rem 0.45rem;" onchange="pndIncPage = 1; renderIncidenciasTable()">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="all">Todos</option>
                </select>
                <button type="button" class="btn-secondary" id="pnd-inc-prev" style="padding: 0.3rem 0.6rem;" onclick="pndIncPage--; renderIncidenciasTable()">«</button>
                <button type="button" class="btn-secondary" id="pnd-inc-next" style="padding: 0.3rem 0.6rem;" onclick="pndIncPage++; renderIncidenciasTable()">»</button>
            </div>
        </div>

        <div id="pnd-inc-state" class="pn-empty-mini">Cargando tabla de incidencias del periodo...</div>

        <div id="pnd-inc-table-wrap" class="pnd-inc-table-wrap hidden">
            <table class="pnd-inc-table" id="pndIncTable">
                <thead id="pnd-inc-thead"></thead>
                <tbody id="pnd-inc-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: AJUSTE RÁPIDO DE CELDA DESDE PRENÓMINA (RH/ADMIN) -->
@can('actions.incidencias_editar')
<div id="cellEditModal" class="modal-overlay hidden" onclick="if (event.target === this) closeCellEditModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 440px;">
        <div class="modal-header">
            <div>
                <h4 style="margin: 0; font-size: 1rem;">Ajustar Incidencia del Día</h4>
                <div id="ce-subtitle" style="font-size: 0.76rem; color: var(--text-muted); margin-top: 2px;">—</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeCellEditModal()">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="ce-emp">
            <input type="hidden" id="ce-fecha">
            <div class="form-group-modal">
                <label for="ce-tipo">Código / Tipo de Incidencia:</label>
                <select id="ce-tipo" class="form-control-modal">
                    <option value="Asistencia">A — Asistencia</option>
                    <option value="Justificado">FJ — Falta Justificada</option>
                    <option value="Falta">FI — Falta Injustificada</option>
                    <option value="PCS">PCS — Permiso con goce de sueldo</option>
                    <option value="PSS">PSS — Permiso sin goce de sueldo</option>
                    <option value="SUSP">SUSP — Suspensión</option>
                    <option value="FEST">FEST — Festivo</option>
                    <option value="INC INT">INC INT — Incapacidad Interna</option>
                </select>
            </div>
            <div class="form-group-modal">
                <label for="ce-justif">Nota / Justificación (opcional):</label>
                <textarea id="ce-justif" rows="2" class="form-control-modal" placeholder="Ej. Se recibió comprobante médico / autorización de gerencia..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeCellEditModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitCellEdit(this)">Guardar Ajuste</button>
        </div>
    </div>
</div>
@endcan

<!-- MODAL: VISTA PREVIA DE DOCUMENTO ADJUNTO -->
<div id="docPreviewModal" class="modal-overlay hidden" onclick="if (event.target === this) closeDocPreviewModal()">
    <div class="modal-content pnd-preview-dialog card animate-fade-in">
        <div class="modal-header">
            <div style="min-width: 0;">
                <h4 style="margin: 0; font-size: 1rem; display: flex; align-items: center; gap: 0.45rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    Vista Previa del Documento
                </h4>
                <div id="pnd-preview-filename" style="font-size: 0.76rem; color: var(--text-muted); margin-top: 2px;">—</div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.45rem;">
                <div id="pnd-preview-actions" class="hidden" style="display: flex; gap: 0.4rem;">
                    <a id="pnd-preview-open-tab" href="#" target="_blank" rel="noopener" class="btn-secondary hidden" style="padding: 0.36rem 0.7rem; font-size: 0.76rem; text-decoration: none;">Abrir aparte</a>
                    <a id="pnd-preview-download" href="#" class="btn-primary-action" style="padding: 0.36rem 0.78rem; font-size: 0.76rem; text-decoration: none;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        Descargar
                    </a>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeDocPreviewModal()">&times;</button>
            </div>
        </div>
        <div id="pnd-preview-stage" class="pnd-preview-stage"></div>
    </div>
</div>

@can('actions.prenomina_gestionar')
<!-- MODAL: EDITAR PRENÓMINA -->
<div id="editDetailModal" class="modal-overlay hidden" onclick="if (event.target === this) closeEditDetailModal()">
    <div class="modal-content card animate-fade-in" style="max-width: 540px;">
        <div class="modal-header">
            <h4>Editar Datos de la Prenómina</h4>
            <button type="button" class="btn-close-modal" onclick="closeEditDetailModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group-modal">
                <label for="ed-titulo">Título:</label>
                <input type="text" id="ed-titulo" class="form-control-modal">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                <div class="form-group-modal">
                    <label for="ed-fecha-cierre">Día de Prenómina:</label>
                    <input type="date" id="ed-fecha-cierre" class="form-control-modal">
                </div>
                <div class="form-group-modal">
                    <label for="ed-tipo-pago">Tipo de Pago:</label>
                    <select id="ed-tipo-pago" class="form-control-modal">
                        @foreach($tiposPago as $tp)
                            <option value="{{ $tp }}">{{ $tp }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 90px; gap: 0.75rem;">
                <div class="form-group-modal">
                    <label for="ed-periodo-inicio">Periodo Inicio:</label>
                    <input type="date" id="ed-periodo-inicio" class="form-control-modal">
                </div>
                <div class="form-group-modal">
                    <label for="ed-periodo-fin">Periodo Fin:</label>
                    <input type="date" id="ed-periodo-fin" class="form-control-modal">
                </div>
                <div class="form-group-modal">
                    <label for="ed-semana">Semana:</label>
                    <input type="number" id="ed-semana" class="form-control-modal" min="1" max="53">
                </div>
            </div>
            <div class="form-group-modal">
                <label for="ed-descripcion">Notas / Instrucciones:</label>
                <textarea id="ed-descripcion" rows="2" class="form-control-modal"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeEditDetailModal()">Cancelar</button>
            <button type="button" class="btn-primary-action" onclick="submitEditDetail(this)">Guardar Cambios</button>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<style>
    .pnd-container { display: flex; flex-direction: column; gap: 1.15rem; }

    .pnd-topbar {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;
    }
    .btn-back-cal {
        display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.84rem; font-weight: 700;
        color: var(--text-main); text-decoration: none; background: var(--bg-card);
        border: 1px solid var(--border-color); padding: 0.48rem 0.9rem; border-radius: 10px;
    }
    .btn-back-cal:hover { border-color: var(--primary); color: var(--primary); }
    .pnd-topbar-actions { display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap; }
    .pnd-status-control {
        display: inline-flex; align-items: center; gap: 0.4rem; background: var(--bg-card);
        border: 1px solid var(--border-color); padding: 0.25rem 0.65rem; border-radius: 9px;
    }
    .pnd-status-control label { font-size: 0.75rem; font-weight: 700; color: var(--text-muted); }
    .pnd-status-select {
        border: none; background: transparent; font-size: 0.8rem; font-weight: 700; color: var(--text-main); outline: none; cursor: pointer;
    }

    .pnd-hero-card {
        background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px;
        padding: 1.25rem 1.45rem; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; gap: 1rem;
    }
    .pnd-hero-top h1 { font-size: 1.35rem; font-weight: 800; margin: 0; }
    .pnd-desc-text { font-size: 0.86rem; color: var(--text-muted); margin: 0.45rem 0 0; }
    .pnd-info-strip {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: 0.75rem;
        padding-top: 0.85rem; border-top: 1px solid var(--border-color);
    }
    .pnd-info-item { display: flex; flex-direction: column; gap: 2px; }
    .pnd-info-lbl { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.03em; }
    .pnd-info-item strong { font-size: 0.88rem; color: var(--text-main); }

    .pnd-main-grid {
        display: grid; grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr); gap: 1.15rem; align-items: stretch;
    }
    @media (max-width: 1080px) {
        .pnd-main-grid { grid-template-columns: 1fr; }
    }

    .pnd-card {
        background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px;
        box-shadow: var(--shadow-sm); overflow: hidden; display: flex; flex-direction: column;
    }
    .pnd-card-header {
        padding: 0.9rem 1.15rem; border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap;
    }
    .pnd-card-header h3 { font-size: 0.92rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 0.45rem; }

    /* Adjuntos */
    .pnd-docs-card { min-height: 220px; max-height: 270px; }
    .pnd-docs-list {
        padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.55rem; flex: 1; overflow-y: auto;
    }

    /* VoBo Bilateral */
    .pnd-vobo-bar {
        display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;
        padding-top: 0.9rem; border-top: 1px solid var(--border-color);
    }
    .pnd-vobo-step {
        flex: 1; min-width: 240px; display: flex; align-items: center; gap: 0.7rem;
        background: var(--bg-page); border: 1.5px solid var(--border-color); border-radius: 12px;
        padding: 0.65rem 0.9rem;
    }
    .pnd-vobo-step.is-done { background: rgba(16, 185, 129, 0.06); border-color: rgba(16, 185, 129, 0.35); }
    .pnd-vobo-dot {
        width: 26px; height: 26px; border-radius: 50%; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.75rem; font-weight: 800; background: var(--bg-card); border: 2px solid #cbd5e1; color: var(--text-muted);
    }
    .pnd-vobo-step.is-done .pnd-vobo-dot { background: #10b981; border-color: #10b981; color: #ffffff; }
    .pnd-vobo-info { display: flex; flex-direction: column; flex: 1; min-width: 0; }
    .pnd-vobo-title { font-size: 0.78rem; font-weight: 700; color: var(--text-main); }
    .pnd-vobo-sub { font-size: 0.7rem; color: var(--text-muted); }
    .pnd-vobo-arrow { color: var(--text-muted); flex-shrink: 0; }
    .btn-vobo-rh, .btn-vobo-nom {
        display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.36rem 0.75rem;
        border-radius: 9999px; font-size: 0.73rem; font-weight: 700; border: none; cursor: pointer; white-space: nowrap;
    }
    .btn-vobo-rh { background: #2563eb; color: #ffffff; }
    .btn-vobo-rh:hover { background: #1d4ed8; }
    .btn-vobo-nom { background: #10b981; color: #ffffff; }
    .btn-vobo-nom:hover { background: #059669; }

    /* Checklist */
    .pnd-checklist-wrap { padding: 0.6rem 1rem; display: flex; flex-direction: column; gap: 0.42rem; }
    .pnd-chk-row {
        display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;
        padding: 0.36rem 0.55rem; border-radius: 8px; background: var(--bg-page);
        font-size: 0.78rem; cursor: pointer; user-select: none;
    }
    .pnd-chk-row.is-checked { background: rgba(16, 185, 129, 0.07); }
    .pnd-chk-row.is-checked .pnd-chk-label { text-decoration: line-through; color: var(--text-muted); }
    .pnd-chk-left { display: flex; align-items: center; gap: 0.5rem; }
    .pnd-chk-meta { font-size: 0.66rem; color: var(--text-muted); white-space: nowrap; }

    /* Semáforo de pendientes y Snapshot */
    .pnd-snapshot-bar {
        padding: 0.6rem 1.15rem; background: rgba(37, 99, 235, 0.07); border-bottom: 1px solid rgba(37, 99, 235, 0.2);
        color: #1e40af; font-size: 0.78rem; font-weight: 600; display: flex; align-items: center; gap: 0.45rem;
    }
    .pnd-pendientes-bar {
        padding: 0.6rem 1.15rem; border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap; font-size: 0.76rem;
    }
    .pnd-pendientes-bar.is-ok { background: rgba(16, 185, 129, 0.07); color: #047857; font-weight: 700; }
    .pnd-pendientes-bar.has-warn { background: rgba(245, 158, 11, 0.09); color: #92400e; }
    .pnd-pend-chip {
        display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.2rem 0.6rem; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 700; text-decoration: none;
        background: var(--bg-card); border: 1px solid rgba(217, 119, 6, 0.35); color: #b45309;
    }
    .pnd-pend-chip:hover { background: #d97706; color: #ffffff; }
    .pnd-cell-editable { cursor: pointer; transition: background-color 0.12s ease; }
    .pnd-cell-editable:hover { background-color: rgba(37, 99, 235, 0.1) !important; }
    .pn-doc-card {
        background: var(--bg-page); border: 1.5px solid var(--border-color); border-radius: 10px;
        padding: 0.6rem 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 0.6rem;
        cursor: pointer; transition: border-color 0.14s ease, background-color 0.14s ease;
    }
    .pn-doc-card:hover { border-color: var(--primary); }
    .pn-doc-card.is-selected { border-color: var(--primary); background: rgba(37, 99, 235, 0.06); }
    .pn-doc-ext {
        width: 36px; height: 36px; border-radius: 8px; flex-shrink: 0;
        background: rgba(37, 99, 235, 0.12); color: #1d4ed8; font-size: 0.64rem; font-weight: 800;
        display: flex; align-items: center; justify-content: center;
    }
    .pn-doc-ext.ext-xls { background: rgba(22, 163, 74, 0.12); color: #15803d; }
    .pn-doc-ext.ext-pdf { background: rgba(220, 38, 38, 0.12); color: #b91c1c; }
    .pn-doc-info { min-width: 0; flex: 1; }
    .pn-doc-name { font-size: 0.82rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pn-doc-meta { font-size: 0.7rem; color: var(--text-muted); }
    .pn-doc-actions { display: flex; align-items: center; gap: 0.3rem; flex-shrink: 0; }
    .pn-doc-btn {
        background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main);
        border-radius: 6px; padding: 0.25rem 0.5rem; font-size: 0.74rem; text-decoration: none; cursor: pointer;
    }
    .pn-doc-btn:hover { border-color: var(--primary); color: var(--primary); }
    .pn-doc-btn.del:hover { border-color: #dc2626; color: #dc2626; }

    /* Modal de Vista Previa */
    .pnd-preview-dialog {
        max-width: 1040px !important; width: 94vw !important; max-height: 90vh;
        display: flex; flex-direction: column;
    }
    .pnd-preview-stage {
        min-height: 420px; max-height: 76vh; overflow: auto; background: var(--bg-page);
        display: flex; flex-direction: column; flex: 1;
    }
    .pnd-preview-empty {
        flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
        text-align: center; padding: 2.5rem 1.5rem; color: var(--text-muted); font-size: 0.84rem;
    }
    .pnd-preview-iframe { width: 100%; height: 72vh; border: none; background: #ffffff; }
    .pnd-preview-img-wrap { padding: 1.25rem; display: flex; justify-content: center; align-items: center; }
    .pnd-preview-img-wrap img { max-width: 100%; max-height: 70vh; border-radius: 10px; box-shadow: var(--shadow-sm); }
    .pnd-excel-meta {
        padding: 0.5rem 0.9rem; font-size: 0.74rem; color: var(--text-muted);
        background: var(--bg-card); border-bottom: 1px solid var(--border-color);
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.4rem;
    }
    .pnd-excel-table { width: 100%; border-collapse: collapse; font-size: 0.75rem; background: var(--bg-card); }
    .pnd-excel-table td {
        border: 1px solid var(--border-color); padding: 0.34rem 0.5rem; white-space: nowrap; color: var(--text-main);
    }
    .pnd-excel-table tr:first-child td { font-weight: 700; background: var(--bg-page); }

    /* Chat */
    .pnd-chat-card { min-height: 490px; max-height: 550px; }
    .pnd-chat-feed {
        flex: 1; overflow-y: auto; padding: 1rem 1.15rem; display: flex; flex-direction: column; gap: 0.75rem;
    }
    .pn-msg-system {
        align-self: center; font-size: 0.72rem; color: var(--text-muted);
        background: var(--bg-page); border: 1px solid var(--border-color);
        padding: 0.22rem 0.75rem; border-radius: 9999px; text-align: center;
    }
    .pn-msg-bubble {
        max-width: 86%; align-self: flex-start;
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
    .pn-msg-text { font-size: 0.84rem; color: var(--text-main); white-space: pre-wrap; line-height: 1.42; }

    .pn-msg-corr {
        align-self: stretch; border-radius: 12px; padding: 0.75rem 0.95rem;
        background: rgba(239, 68, 68, 0.07); border: 1.5px solid rgba(239, 68, 68, 0.35);
    }
    .pn-msg-corr.is-resolved { background: rgba(16, 185, 129, 0.06); border-color: rgba(16, 185, 129, 0.3); }
    .pn-corr-tag {
        display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.69rem; font-weight: 800;
        text-transform: uppercase; color: #dc2626; margin-bottom: 0.3rem;
    }
    .pn-msg-corr.is-resolved .pn-corr-tag { color: #047857; }
    .pn-corr-footer {
        display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;
        margin-top: 0.5rem; padding-top: 0.45rem; border-top: 1px dashed rgba(0, 0, 0, 0.1); font-size: 0.72rem;
    }
    .btn-resolve-corr {
        background: #10b981; color: #ffffff; border: none; border-radius: 9999px;
        padding: 0.26rem 0.72rem; font-size: 0.72rem; font-weight: 700; cursor: pointer;
    }
    .btn-resolve-corr:hover { background: #059669; }

    .pn-chat-composer {
        padding: 0.85rem 1.15rem; border-top: 1px solid var(--border-color);
        background-color: var(--bg-page); display: flex; flex-direction: column; gap: 0.55rem;
    }
    .pn-composer-mode { display: flex; gap: 0.45rem; }
    .pn-mode-btn {
        background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-muted);
        border-radius: 9999px; padding: 0.28rem 0.75rem; font-size: 0.74rem; font-weight: 700; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.35rem;
    }
    .pn-mode-btn.active { background: var(--primary); border-color: var(--primary); color: #ffffff; }
    .pn-mode-btn.mode-corr.active { background: #dc2626; border-color: #dc2626; color: #ffffff; }
    .pn-composer-row { display: flex; gap: 0.6rem; align-items: flex-end; }

    /* Badges y botones compartidos */
    .pn-tipo-chip {
        display: inline-flex; padding: 0.16rem 0.55rem; border-radius: 6px; font-size: 0.72rem; font-weight: 700;
        background-color: var(--bg-page); color: var(--text-muted); border: 1px solid var(--border-color);
    }
    .pn-status-badge { display: inline-flex; align-items: center; padding: 0.22rem 0.65rem; border-radius: 9999px; font-size: 0.72rem; font-weight: 700; }
    .pn-badge-prog { background: rgba(59, 130, 246, 0.12); color: #1d4ed8; }
    .pn-badge-proc { background: rgba(245, 158, 11, 0.14); color: #b45309; }
    .pn-badge-corr { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
    .pn-badge-cerr { background: rgba(16, 185, 129, 0.14); color: #047857; }
    .pn-mini-pill {
        font-size: 0.7rem; padding: 0.08rem 0.45rem; border-radius: 9999px;
        background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted);
    }
    .pn-corr-alert {
        font-size: 0.72rem; font-weight: 700; padding: 0.18rem 0.6rem; border-radius: 9999px;
        background: rgba(239, 68, 68, 0.14); color: #dc2626;
    }
    .pn-empty-mini { text-align: center; padding: 1.75rem 1rem; font-size: 0.82rem; color: var(--text-muted); font-style: italic; }

    .btn-ws-link {
        display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.44rem 0.82rem;
        border-radius: 9px; font-size: 0.78rem; font-weight: 600; text-decoration: none;
        background: rgba(29, 78, 216, 0.1); color: #1d4ed8; border: 1px solid rgba(29, 78, 216, 0.25);
    }
    .btn-ws-link:hover { background: #1d4ed8; color: #ffffff; }
    .btn-ws-delete {
        background: rgba(239, 68, 68, 0.1); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25);
        border-radius: 8px; padding: 0.42rem 0.72rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.35rem;
    }
    .btn-ws-delete:hover { background: #dc2626; color: #ffffff; }
    .btn-primary-action {
        background-color: var(--primary); color: #ffffff; border: none; border-radius: 8px;
        padding: 0.55rem 1.15rem; font-size: 0.85rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.45rem;
    }
    .btn-primary-action:hover { background-color: var(--primary-hover); }
    .btn-secondary {
        background-color: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main);
        padding: 0.44rem 0.85rem; border-radius: 8px; font-size: 0.8rem; font-weight: 600; cursor: pointer;
    }

    /* Modales */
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

    /* Tabla en vivo de Incidencias / Prenómina */
    .btn-excel-export {
        background-color: #16a34a; color: #ffffff; border: none; border-radius: 8px;
        padding: 0.44rem 0.85rem; font-size: 0.78rem; font-weight: 600; cursor: pointer;
        display: inline-flex; align-items: center; gap: 0.35rem; white-space: nowrap;
    }
    .btn-excel-export:hover { background-color: #15803d; }
    .pnd-inc-summary {
        padding: 0.65rem 1.15rem; background: var(--bg-page); border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;
    }
    .pnd-sum-chip {
        display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.76rem; font-weight: 600;
        padding: 0.24rem 0.65rem; border-radius: 9999px; background: var(--bg-card);
        border: 1px solid var(--border-color); color: var(--text-main);
    }
    .pnd-sum-chip.sum-fi { border-color: rgba(220, 38, 38, 0.3); color: #b91c1c; background: rgba(239, 68, 68, 0.06); }
    .pnd-sum-chip.sum-vac { border-color: rgba(37, 99, 235, 0.3); color: #1d4ed8; background: rgba(59, 130, 246, 0.06); }
    .pnd-sum-chip.sum-inc { border-color: rgba(124, 58, 237, 0.3); color: #6d28d9; background: rgba(139, 92, 246, 0.06); }
    .pnd-sum-chip.sum-he { border-color: rgba(15, 118, 110, 0.3); color: #0f766e; background: rgba(20, 184, 166, 0.08); }

    .pnd-inc-toolbar {
        padding: 0.7rem 1.15rem; border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem;
    }
    .pnd-mini-input {
        background: var(--bg-page); border: 1px solid var(--border-color); border-radius: 8px;
        padding: 0.4rem 0.65rem; font-size: 0.8rem; color: var(--text-main); outline: none;
    }
    .pnd-nov-check {
        display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.78rem; font-weight: 600;
        color: var(--text-muted); cursor: pointer; user-select: none;
    }
    .pnd-inc-table-wrap { width: 100%; overflow-x: auto; }
    .pnd-inc-table { width: 100%; border-collapse: collapse; font-size: 0.78rem; text-align: left; }
    .pnd-inc-table th {
        position: sticky; top: 0; z-index: 3; background: #1e3a8a; color: #ffffff;
        padding: 0.55rem 0.55rem; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
        border-right: 1px solid rgba(255, 255, 255, 0.14); white-space: nowrap;
    }
    .pnd-inc-table td {
        padding: 0.5rem 0.55rem; border-bottom: 1px solid var(--border-color);
        border-right: 1px solid var(--border-color); vertical-align: middle;
    }
    .pnd-inc-table tr:hover td { background-color: var(--bg-card-hover); }
    .pnd-inc-table .st-col-1 { position: sticky; left: 0; z-index: 2; background: var(--bg-card); }
    .pnd-inc-table thead .st-col-1 { z-index: 4; background: #1e3a8a; }

    .pnc-badge {
        display: inline-flex; align-items: center; justify-content: center; min-width: 24px;
        padding: 0.14rem 0.35rem; border-radius: 5px; font-size: 0.69rem; font-weight: 800;
    }
    .pnc-A { background: #dcfce7; color: #15803d; }
    .pnc-VAC { background: #dbeafe; color: #1d4ed8; }
    .pnc-FJ, .pnc-PCS, .pnc-FEST { background: #e0f2fe; color: #0369a1; }
    .pnc-FI, .pnc-SUSP { background: #fee2e2; color: #b91c1c; }
    .pnc-PSS { background: #ffedd5; color: #c2410c; }
    .pnc-ENFG, .pnc-RTRAB, .pnc-RTRAY, .pnc-INC { background: #f3e8ff; color: #7c3aed; }
    .pnc-D { background: #f1f5f9; color: #64748b; }
    .pnc-B { background: #ffe4e6; color: #be123c; border: 1px solid #fda4af; }

    .pnd-sum-chip.sum-baja { border-color: rgba(225, 29, 72, 0.35); color: #be123c; background: rgba(244, 63, 94, 0.08); }
    [data-theme="dark"] .pnd-sum-chip.sum-baja { color: #fda4af; }
    tr.pnd-row-baja td { background-color: rgba(244, 63, 94, 0.055) !important; }
    tr.pnd-row-baja td.st-col-1 { background-color: #fff1f2 !important; }
    [data-theme="dark"] tr.pnd-row-baja td { background-color: rgba(244, 63, 94, 0.12) !important; }
    [data-theme="dark"] tr.pnd-row-baja td.st-col-1 { background-color: #2b1822 !important; }
    .pnd-baja-badge {
        display: inline-flex; align-items: center; margin-left: 5px; padding: 0.08rem 0.42rem;
        border-radius: 9999px; font-size: 0.62rem; font-weight: 800;
        background: #ffe4e6; color: #be123c; border: 1px solid #fda4af; vertical-align: middle;
    }
    [data-theme="dark"] .pnd-baja-badge { background: rgba(244, 63, 94, 0.25); color: #fda4af; border-color: rgba(244, 63, 94, 0.45); }
    .pnd-baja-punch { font-size: 0.67rem; font-weight: 600; color: #be123c; margin-top: 2px; }
    [data-theme="dark"] .pnd-baja-punch { color: #fda4af; }

    .btn-emp-corr {
        background: rgba(239, 68, 68, 0.08); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25);
        border-radius: 6px; padding: 0.22rem 0.48rem; font-size: 0.7rem; font-weight: 700; cursor: pointer;
        white-space: nowrap; display: inline-flex; align-items: center; gap: 0.25rem;
    }
    .btn-emp-corr:hover { background: #dc2626; color: #ffffff; }
    .btn-emp-corr.has-pend { background: #dc2626; color: #ffffff; border-color: #dc2626; }
    .btn-emp-corr.has-pend:hover { background: #b91c1c; }
    .btn-emp-corr.has-done { background: rgba(16, 185, 129, 0.12); color: #047857; border-color: rgba(16, 185, 129, 0.35); }
    .btn-emp-corr.has-done:hover { background: #10b981; color: #ffffff; }
    .pnd-emp-corr-pill {
        display: inline-flex; align-items: center; gap: 3px; font-size: 0.64rem; font-weight: 700;
        padding: 0.08rem 0.42rem; border-radius: 9999px; margin-left: 4px; vertical-align: middle;
    }
    .pnd-emp-corr-pill.is-pend { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
    .pnd-emp-corr-pill.is-done { background: rgba(16, 185, 129, 0.14); color: #047857; }

    /* Contraste completo en Modo Oscuro */
    [data-theme="dark"] .pn-badge-prog { background: rgba(59, 130, 246, 0.24); color: #bfdbfe; }
    [data-theme="dark"] .pn-badge-proc { background: rgba(245, 158, 11, 0.24); color: #fde68a; }
    [data-theme="dark"] .pn-badge-corr { background: rgba(239, 68, 68, 0.26); color: #fecaca; }
    [data-theme="dark"] .pn-badge-cerr { background: rgba(16, 185, 129, 0.24); color: #a7f3d0; }
    [data-theme="dark"] .pnd-pendientes-bar.is-ok { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; }
    [data-theme="dark"] .pnd-pendientes-bar.has-warn { background: rgba(245, 158, 11, 0.16); color: #fde68a; }
    [data-theme="dark"] .pnd-pend-chip { color: #fde68a; border-color: rgba(251, 191, 36, 0.4); }
    [data-theme="dark"] .pnd-snapshot-bar { background: rgba(59, 130, 246, 0.18); color: #bfdbfe; border-bottom-color: rgba(96, 165, 250, 0.3); }
    [data-theme="dark"] .pnd-sum-chip.sum-fi { color: #fca5a5; }
    [data-theme="dark"] .pnd-sum-chip.sum-vac { color: #93c5fd; }
    [data-theme="dark"] .pnd-sum-chip.sum-inc { color: #d8b4fe; }
    [data-theme="dark"] .pnd-sum-chip.sum-he { color: #5eead4; }
    [data-theme="dark"] .pn-corr-tag { color: #fca5a5; }
    [data-theme="dark"] .pn-msg-corr.is-resolved .pn-corr-tag { color: #6ee7b7; }
    [data-theme="dark"] .btn-ws-link { color: #93c5fd; border-color: rgba(96, 165, 250, 0.35); background: rgba(59, 130, 246, 0.18); }

    .pnd-live-pill {
        display: inline-flex; align-items: center; gap: 5px; font-size: 0.66rem; font-weight: 700;
        padding: 0.12rem 0.48rem; border-radius: 9999px;
        background: rgba(16, 185, 129, 0.12); color: #059669;
    }
    [data-theme="dark"] .pnd-live-pill { background: rgba(16, 185, 129, 0.2); color: #6ee7b7; }
    .pnd-live-dot {
        width: 7px; height: 7px; border-radius: 50%; background: #10b981; display: inline-block;
        animation: pndPulse 2s ease-in-out infinite;
    }
    @keyframes pndPulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.8); }
    }

    /* ===== Responsive Móvil ===== */
    @media (max-width: 768px) {
        .pnd-container { gap: 0.85rem; }
        .pnd-topbar {
            flex-direction: column;
            align-items: stretch;
            gap: 0.6rem;
        }
        .pnd-back-btn {
            justify-content: center;
        }
        .pnd-topbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }
        .pnd-topbar-actions > * {
            flex: 1 1 auto;
            justify-content: center;
        }
        .pnd-hero-card {
            padding: 0.95rem 1rem;
        }
        .pnd-hero-title {
            font-size: 1.05rem;
        }
        .pnd-info-strip {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.7rem;
            padding-top: 0.75rem;
        }
        .pnd-docs-card,
        .pnd-chat-card {
            height: auto;
            min-height: 320px;
            max-height: 520px;
        }
        .pnd-panel-head {
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.75rem 0.9rem;
        }
        .pnd-doc-item {
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .pnd-composer-controls {
            flex-direction: column;
            align-items: stretch;
        }
        .pnd-composer-controls .btn-primary-action {
            width: 100%;
            justify-content: center;
        }
        .pnd-inc-header {
            flex-direction: column;
            align-items: stretch;
            gap: 0.65rem;
            padding: 0.85rem;
        }
        .pnd-inc-actions {
            flex-direction: column;
            align-items: stretch;
            gap: 0.5rem;
        }
        .pnd-mini-input {
            width: 100% !important;
            min-width: 0;
        }
        .pnd-inc-summary {
            padding: 0.6rem 0.85rem;
            gap: 0.4rem;
        }
        .pnd-inc-table th.st-col-1,
        .pnd-inc-table td.st-col-1 {
            min-width: 145px;
            max-width: 165px;
            font-size: 0.72rem;
            padding: 0.45rem 0.5rem;
        }
        .pnd-inc-table th,
        .pnd-inc-table td {
            padding: 0.42rem 0.45rem;
            font-size: 0.73rem;
        }
        .pnd-preview-modal-card {
            width: 96vw;
            height: 88vh;
        }
        .pnd-preview-bar {
            flex-wrap: wrap;
            gap: 0.45rem;
            padding: 0.65rem 0.85rem;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    const PUEDE_PARTICIPAR_PND = @json(auth()->user()->can('actions.prenomina_participar'));
    const PUEDE_EDITAR_CELDAS = @json(auth()->user()->can('actions.incidencias_editar'));
    let currentDetailPn = @json($prenominaData);
    let detailComposerMode = 'COMENTARIO';
    let selectedPreviewDocId = null;

    const SVG_WARN = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
    const SVG_EYE = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    const SVG_DL = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>';
    const SVG_CHECK = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
    const SVG_FILE = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>';

    function escapeHtmlPnd(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function renderDetailPage(pn, autoSelectFirstDoc = false) {
        currentDetailPn = pn;

        document.getElementById('pnd-titulo').textContent = pn.titulo;
        document.getElementById('pnd-tipo-badge').textContent = pn.tipo_pago;
        document.getElementById('pnd-fecha-cierre').textContent = pn.fecha_cierre_fmt;
        document.getElementById('pnd-semana').textContent = pn.numero_semana ? `Semana ${pn.numero_semana}` : '—';
        document.getElementById('pnd-periodo').textContent = (pn.periodo_inicio_fmt && pn.periodo_fin_fmt)
            ? `${pn.periodo_inicio_fmt} → ${pn.periodo_fin_fmt}` : 'Sin definir';
        document.getElementById('pnd-creado-por').textContent = pn.creado_nombre;

        const descEl = document.getElementById('pnd-descripcion');
        if (descEl) {
            descEl.textContent = pn.descripcion || '';
            descEl.classList.toggle('hidden', !pn.descripcion);
        }

        const cerrWrap = document.getElementById('pnd-cerrado-wrap');
        if (cerrWrap) {
            if (pn.cerrado_nombre) {
                cerrWrap.style.display = '';
                document.getElementById('pnd-cerrado-por').textContent = `${pn.cerrado_nombre}${pn.cerrado_fecha ? ' · ' + pn.cerrado_fecha : ''}`;
            } else {
                cerrWrap.style.display = 'none';
            }
        }

        const stBadge = document.getElementById('pnd-estatus-badge');
        stBadge.textContent = pn.estatus_label;
        stBadge.className = 'pn-status-badge ' + ({
            CORRECCION: 'pn-badge-corr',
            EN_PROCESO: 'pn-badge-proc',
            CERRADA: 'pn-badge-cerr',
            PROGRAMADA: 'pn-badge-prog'
        }[pn.estatus] || 'pn-badge-prog');

        const stSel = document.getElementById('pnd-estatus-select');
        if (stSel) stSel.value = pn.estatus;

        const incLink = document.getElementById('pnd-incidencias-link');
        if (incLink) {
            if (pn.periodo_inicio && pn.periodo_fin) {
                incLink.href = `{{ route('incidencias.index') }}?tab=matrix-tab&matrix_start_date=${pn.periodo_inicio}&matrix_end_date=${pn.periodo_fin}`;
                incLink.classList.remove('hidden');
            } else {
                incLink.classList.add('hidden');
            }
        }

        // Alertas de correcciones
        const corrBanner = document.getElementById('pnd-corr-banner');
        const corrPill = document.getElementById('pnd-chat-corr-pill');
        if (pn.correcciones_pendientes > 0) {
            if (corrBanner) { corrBanner.innerHTML = `${SVG_WARN} ${pn.correcciones_pendientes} corrección(es) pendiente(s)`; corrBanner.classList.remove('hidden'); }
            if (corrPill) { corrPill.innerHTML = `${SVG_WARN} ${pn.correcciones_pendientes} pendiente(s)`; corrPill.classList.remove('hidden'); }
        } else {
            corrBanner?.classList.add('hidden');
            corrPill?.classList.add('hidden');
        }

        // Checklist de control
        renderChecklist(pn.checklist || []);

        // Documentos
        const docs = Array.isArray(pn.adjuntos) ? pn.adjuntos : [];
        document.getElementById('pnd-docs-count').textContent = docs.length;
        const docsList = document.getElementById('pnd-docs-list');
        if (!docs.length) {
            docsList.innerHTML = '<div class="pn-empty-mini">Sin documentos adjuntos todavía.</div>';
        } else {
            docsList.innerHTML = docs.map(d => {
                const extCls = d.preview_type === 'excel' ? 'ext-xls' : (d.preview_type === 'pdf' ? 'ext-pdf' : '');
                return `
                    <div class="pn-doc-card" onclick="previewDocument(${d.id})" title="Clic para abrir vista previa">
                        <div class="pn-doc-ext ${extCls}">${escapeHtmlPnd(d.ext || 'DOC')}</div>
                        <div class="pn-doc-info">
                            <div class="pn-doc-name" title="${escapeHtmlPnd(d.nombre)}">${escapeHtmlPnd(d.nombre)}</div>
                            <div class="pn-doc-meta">${escapeHtmlPnd(d.tamano_texto)} · ${escapeHtmlPnd(d.subido_nombre)} · ${escapeHtmlPnd(d.fecha)}</div>
                        </div>
                        <div class="pn-doc-actions">
                            <button type="button" class="pn-doc-btn" onclick="event.stopPropagation(); previewDocument(${d.id})" title="Vista previa">${SVG_EYE}</button>
                            <a href="${escapeHtmlPnd(d.download_url)}" class="pn-doc-btn" onclick="event.stopPropagation()" title="Descargar">${SVG_DL}</a>
                            ${d.puede_eliminar ? `<button type="button" class="pn-doc-btn del" onclick="event.stopPropagation(); deleteDetailFile(${d.id})" title="Eliminar">✕</button>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Conversación y Correcciones
        const msgs = Array.isArray(pn.mensajes) ? pn.mensajes : [];
        document.getElementById('pnd-msgs-count').textContent = msgs.length;
        const feed = document.getElementById('pnd-chat-feed');
        if (!msgs.length) {
            feed.innerHTML = '<div class="pn-empty-mini">Inicia la conversación o notifica una corrección aquí.</div>';
        } else {
            feed.innerHTML = msgs.map(m => {
                if (m.tipo === 'SISTEMA') {
                    return `<div class="pn-msg-system">${escapeHtmlPnd(m.usuario_nombre)} · ${escapeHtmlPnd(m.mensaje)} <span style="opacity:0.75;">(${escapeHtmlPnd(m.fecha)})</span></div>`;
                }
                if (m.tipo === 'CORRECCION') {
                    const footerRight = m.resuelto
                        ? `<span style="color:#047857;font-weight:700;display:inline-flex;align-items:center;gap:4px;">${SVG_CHECK} Resuelta por ${escapeHtmlPnd(m.resuelto_nombre)} (${escapeHtmlPnd(m.resuelto_fecha)})</span>`
                        : (PUEDE_PARTICIPAR_PND ? `<button type="button" class="btn-resolve-corr" onclick="resolveDetailCorrection(${m.id}, this)">Marcar resuelta</button>` : `<span style="color:#dc2626;font-weight:700;">Pendiente</span>`);

                    return `
                        <div class="pn-msg-corr ${m.resuelto ? 'is-resolved' : ''}">
                            <div class="pn-corr-tag">${m.resuelto ? `${SVG_CHECK} Corrección Resuelta` : `${SVG_WARN} Notificación de Corrección`}</div>
                            <div class="pn-msg-text">${escapeHtmlPnd(m.mensaje)}</div>
                            <div class="pn-corr-footer">
                                <span style="color:var(--text-muted);">${escapeHtmlPnd(m.usuario_nombre)} (${escapeHtmlPnd(m.usuario_rol)}) · ${escapeHtmlPnd(m.fecha)}</span>
                                ${footerRight}
                            </div>
                        </div>
                    `;
                }
                return `
                    <div class="pn-msg-bubble ${m.es_mio ? 'is-mine' : ''}">
                        <div class="pn-msg-head">
                            <span class="pn-msg-author">${escapeHtmlPnd(m.usuario_nombre)}<span class="pn-msg-role">${escapeHtmlPnd(m.usuario_rol)}</span></span>
                            <span class="pn-msg-date">${escapeHtmlPnd(m.fecha)}</span>
                        </div>
                        <div class="pn-msg-text">${escapeHtmlPnd(m.mensaje)}</div>
                    </div>
                `;
            }).join('');
            feed.scrollTop = feed.scrollHeight;
        }

        // Si la tabla de incidencias ya está cargada, refrescar contadores de correcciones por empleado
        if (typeof pndIncPayload !== 'undefined' && pndIncPayload) {
            renderIncidenciasTable();
        }
    }

    function closeDocPreviewModal() {
        document.getElementById('docPreviewModal')?.classList.add('hidden');
        document.getElementById('pnd-preview-stage').innerHTML = '';
        selectedPreviewDocId = null;
    }

    async function previewDocument(docId) {
        const doc = (currentDetailPn.adjuntos || []).find(d => d.id === docId);
        if (!doc) return;
        selectedPreviewDocId = docId;

        document.getElementById('docPreviewModal')?.classList.remove('hidden');

        document.getElementById('pnd-preview-filename').textContent = `${doc.nombre} (${doc.tamano_texto})`;
        const actionsWrap = document.getElementById('pnd-preview-actions');
        const dlBtn = document.getElementById('pnd-preview-download');
        const openBtn = document.getElementById('pnd-preview-open-tab');
        if (actionsWrap) actionsWrap.classList.remove('hidden');
        if (dlBtn) dlBtn.href = doc.download_url;
        if (openBtn) {
            if (doc.preview_type === 'pdf' || doc.preview_type === 'image') {
                openBtn.href = doc.view_url;
                openBtn.classList.remove('hidden');
            } else {
                openBtn.classList.add('hidden');
            }
        }

        const stage = document.getElementById('pnd-preview-stage');
        if (doc.preview_type === 'pdf') {
            stage.innerHTML = `<iframe class="pnd-preview-iframe" src="${escapeHtmlPnd(doc.view_url)}"></iframe>`;
        } else if (doc.preview_type === 'image') {
            stage.innerHTML = `<div class="pnd-preview-img-wrap"><img src="${escapeHtmlPnd(doc.view_url)}" alt="${escapeHtmlPnd(doc.nombre)}"></div>`;
        } else if (doc.preview_type === 'excel') {
            stage.innerHTML = `<div class="pnd-preview-empty">Cargando vista previa de hoja de cálculo...</div>`;
            try {
                const resp = await fetch(doc.excel_url, { headers: { 'Accept': 'application/json' } });
                const data = await resp.json().catch(() => ({}));
                if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo leer el Excel.');
                const rows = Array.isArray(data.rows) ? data.rows : [];
                if (!rows.length) {
                    stage.innerHTML = `<div class="pnd-preview-empty">La hoja de cálculo está vacía.</div>`;
                    return;
                }
                const trs = rows.map(r => `<tr>${r.map(c => `<td>${escapeHtmlPnd(c)}</td>`).join('')}</tr>`).join('');
                stage.innerHTML = `
                    <div class="pnd-excel-meta">
                        <span>Hoja: <strong>${escapeHtmlPnd(data.sheet_name || 'Hoja1')}</strong> (${data.total_rows} fila(s))</span>
                        ${data.truncated ? '<span style="color:#d97706;font-weight:600;">Mostrando las primeras 120 filas — descarga el archivo para verlo completo.</span>' : ''}
                    </div>
                    <div style="overflow:auto;flex:1;">
                        <table class="pnd-excel-table"><tbody>${trs}</tbody></table>
                    </div>
                `;
            } catch (err) {
                stage.innerHTML = `<div class="pnd-preview-empty">⚠️ ${escapeHtmlPnd(err.message)}</div>`;
            }
        } else {
            stage.innerHTML = `
                <div class="pnd-preview-empty">
                    <div style="margin-bottom: 0.5rem; color: var(--text-muted);">${SVG_FILE}</div>
                    <div style="margin-bottom: 0.75rem;">Vista previa no disponible para archivos <strong>.${escapeHtmlPnd(doc.ext)}</strong>.</div>
                    <a href="${escapeHtmlPnd(doc.download_url)}" class="btn-primary-action" style="text-decoration:none;">${SVG_DL} Descargar archivo</a>
                </div>
            `;
        }
    }

    function setDetailComposerMode(mode) {
        detailComposerMode = mode;
        document.getElementById('pnd-mode-comentario')?.classList.toggle('active', mode === 'COMENTARIO');
        document.getElementById('pnd-mode-correccion')?.classList.toggle('active', mode === 'CORRECCION');
        const inp = document.getElementById('pnd-msg-input');
        const btn = document.getElementById('pnd-send-btn');
        if (inp) {
            inp.placeholder = mode === 'CORRECCION'
                ? 'Describe claramente qué debe corregirse (ej. Falta justificar empleado #145, revisar horas extras...)...'
                : 'Escribe un comentario para el equipo de RH / Nóminas...';
        }
        if (btn) {
            btn.textContent = mode === 'CORRECCION' ? 'Notificar Corrección' : 'Enviar';
            btn.style.backgroundColor = mode === 'CORRECCION' ? '#dc2626' : '';
        }
    }

    async function sendDetailMessage(btnEl) {
        const inp = document.getElementById('pnd-msg-input');
        const texto = (inp?.value || '').trim();
        if (texto.length < 2) {
            Swal.fire({ icon: 'warning', title: 'Mensaje vacío', text: 'Escribe un comentario o detalle de corrección.', confirmButtonText: 'Entendido' });
            return;
        }
        if (detailComposerMode === 'CORRECCION') {
            const c = await Swal.fire({
                icon: 'warning',
                title: '¿Notificar corrección?',
                text: 'Se registrará la alerta en el hilo y el estatus de la prenómina pasará a "Con corrección".',
                showCancelButton: true,
                confirmButtonText: 'Sí, notificar corrección',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b'
            });
            if (!c.isConfirmed) return;
        }
        btnEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/mensajes`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ tipo: detailComposerMode, mensaje: texto })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo enviar.');
            inp.value = '';
            setDetailComposerMode('COMENTARIO');
            renderDetailPage(data.prenomina);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 1800 });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            btnEl.disabled = false;
        }
    }

    async function resolveDetailCorrection(msgId, btnEl) {
        const c = await Swal.fire({
            icon: 'question',
            title: '¿Marcar corrección como resuelta?',
            text: 'Confirma que el ajuste solicitado ya fue aplicado y verificado.',
            showCancelButton: true,
            confirmButtonText: 'Sí, marcar resuelta',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b'
        });
        if (!c.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/correcciones/${msgId}/resolver`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo marcar como resuelta.');
            renderDetailPage(data.prenomina);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 1800 });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function uploadDetailFile(inputEl) {
        if (!inputEl.files || !inputEl.files[0]) return;
        const fd = new FormData();
        fd.append('archivo', inputEl.files[0]);

        const btn = document.getElementById('pnd-upload-btn');
        if (btn) { btn.disabled = true; btn.textContent = 'Subiendo...'; }

        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/adjuntos`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: fd
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) {
                const msg = data.error || (data.errors ? Object.values(data.errors).flat()[0] : null) || 'No se pudo subir el archivo.';
                throw new Error(msg);
            }
            renderDetailPage(data.prenomina);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 1800 });
        } catch (err) {
            Swal.fire({ icon: 'warning', title: 'Error al adjuntar', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            inputEl.value = '';
            if (btn) { btn.disabled = false; btn.textContent = '+ Adjuntar archivo'; }
        }
    }

    async function deleteDetailFile(adjuntoId) {
        const c = await Swal.fire({
            icon: 'warning', title: '¿Eliminar documento?', text: 'El archivo se eliminará permanentemente de esta prenómina.',
            showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#dc2626'
        });
        if (!c.isConfirmed) return;

        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/adjuntos/${adjuntoId}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo eliminar.');
            if (data.prenomina) renderDetailPage(data.prenomina);
            Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: data.message, showConfirmButton: false, timer: 1800 });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        }
    }

    const ESTATUS_LABELS_PND = @json($estatusLabels);

    async function changeDetailStatus(newStatus) {
        const prevStatus = currentDetailPn.estatus;
        if (newStatus === prevStatus) return;

        const labelNuevo = ESTATUS_LABELS_PND[newStatus] || newStatus;
        const esCierre = newStatus === 'CERRADA';
        const c = await Swal.fire({
            icon: esCierre ? 'warning' : 'question',
            title: `¿Cambiar estatus a "${labelNuevo}"?`,
            text: esCierre
                ? 'Se registrará la fecha y responsable del cierre de esta prenómina.'
                : `La prenómina cambiará de "${currentDetailPn.estatus_label}" a "${labelNuevo}".`,
            showCancelButton: true,
            confirmButtonText: esCierre ? 'Sí, cerrar prenómina' : 'Sí, cambiar estatus',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: esCierre ? '#10b981' : '#2563eb',
            cancelButtonColor: '#64748b'
        });

        const sel = document.getElementById('pnd-estatus-select');
        if (!c.isConfirmed) {
            if (sel) sel.value = prevStatus;
            return;
        }

        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ estatus: newStatus })
            });
            const data = await resp.json().catch(() => ({}));
            if (resp.status === 422 && data.requires_force) {
                const forceRes = await Swal.fire({
                    icon: 'warning',
                    title: 'Hay pendientes en este periodo',
                    text: data.error,
                    showCancelButton: true,
                    confirmButtonText: 'Sí, cerrar de todas formas',
                    cancelButtonText: 'Cancelar y revisar',
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b'
                });
                if (!forceRes.isConfirmed) {
                    if (sel) sel.value = prevStatus;
                    return;
                }
                const resp2 = await fetch(`/prenomina/${currentDetailPn.id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ estatus: newStatus, forzar_cierre: true })
                });
                const data2 = await resp2.json().catch(() => ({}));
                if (!resp2.ok || !data2.success) throw new Error(data2.error || 'No se pudo cerrar la prenómina.');
                renderDetailPage(data2.prenomina);
                loadPrenominaIncidencias();
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Prenómina cerrada y congelada', showConfirmButton: false, timer: 2000 });
                return;
            }
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar el estatus.');
            renderDetailPage(data.prenomina);
            loadPrenominaIncidencias();
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Estatus actualizado', showConfirmButton: false, timer: 1600 });
        } catch (err) {
            if (sel) sel.value = prevStatus;
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        }
    }

    function renderChecklist(lista) {
        const wrap = document.getElementById('pnd-checklist-wrap');
        const prog = document.getElementById('pnd-chk-progress');
        if (!wrap) return;
        const doneCount = lista.filter(i => i.checked).length;
        if (prog) prog.textContent = `${doneCount}/${lista.length}`;

        wrap.innerHTML = lista.map(item => `
            <label class="pnd-chk-row ${item.checked ? 'is-checked' : ''}">
                <span class="pnd-chk-left">
                    <input type="checkbox" ${item.checked ? 'checked' : ''} ${PUEDE_PARTICIPAR_PND ? '' : 'disabled'} onchange="toggleChecklistItem('${escapeHtmlPnd(item.key)}', this)">
                    <span class="pnd-chk-label">${escapeHtmlPnd(item.label)}</span>
                </span>
                <span class="pnd-chk-meta">${item.checked && item.usuario ? escapeHtmlPnd(item.usuario) + ' · ' + escapeHtmlPnd(item.fecha) : ''}</span>
            </label>
        `).join('');
    }

    async function toggleChecklistItem(key, checkboxEl) {
        const checked = Boolean(checkboxEl.checked);
        checkboxEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/checklist`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ key, checked })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar el checklist.');
            currentDetailPn.checklist = data.checklist;
            renderChecklist(data.checklist);
        } catch (err) {
            checkboxEl.checked = !checked;
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            checkboxEl.disabled = false;
        }
    }

    async function grantVoboRh(btnEl) {
        const c = await Swal.fire({
            icon: 'question',
            title: '¿Liberar prenómina a Nóminas?',
            text: 'Confirmas que las incidencias, vacaciones, incapacidades y horas extras de RH están completas y listas para Nóminas.',
            showCancelButton: true,
            confirmButtonText: 'Sí, liberar a Nóminas',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b'
        });
        if (!c.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/vobo-rh`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo registrar el VoBo de RH.');
            renderDetailPage(data.prenomina);
            Swal.fire({ icon: 'success', title: 'VoBo de RH registrado', text: data.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    async function grantVoboNomina(btnEl) {
        const c = await Swal.fire({
            icon: 'question',
            title: '¿Validar VoBo de Nóminas?',
            text: 'Al confirmar, todas las vacaciones, incapacidades y horas extras aprobadas de este periodo se marcarán automáticamente como "En Nómina".',
            showCancelButton: true,
            confirmButtonText: 'Sí, validar y marcar En Nómina',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b'
        });
        if (!c.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/vobo-nomina`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({})
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo registrar el VoBo de Nóminas.');
            renderDetailPage(data.prenomina);
            Swal.fire({ icon: 'success', title: 'VoBo de Nóminas registrado', text: data.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#10b981' });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
            btnEl.disabled = false;
        }
    }

    function openCellEditModal(nEmp, nombre, fechaIso, fechaFmt, currentCode) {
        if (!PUEDE_EDITAR_CELDAS || currentDetailPn.estatus === 'CERRADA') return;
        document.getElementById('ce-emp').value = nEmp;
        document.getElementById('ce-fecha').value = fechaIso;
        document.getElementById('ce-subtitle').textContent = `#${nEmp} — ${nombre} · ${fechaFmt}`;
        const mapCodeToTipo = {
            A: 'Asistencia', FJ: 'Justificado', FI: 'Falta',
            PCS: 'PCS', PSS: 'PSS', SUSP: 'SUSP', FEST: 'FEST', 'INC INT': 'INC INT'
        };
        document.getElementById('ce-tipo').value = mapCodeToTipo[currentCode] || 'Justificado';
        document.getElementById('ce-justif').value = '';
        document.getElementById('cellEditModal')?.classList.remove('hidden');
    }

    function closeCellEditModal() {
        document.getElementById('cellEditModal')?.classList.add('hidden');
    }

    async function submitCellEdit(btnEl) {
        const nEmp = document.getElementById('ce-emp').value;
        const fecha = document.getElementById('ce-fecha').value;
        const tipo = document.getElementById('ce-tipo').value;
        const justif = document.getElementById('ce-justif').value.trim();

        const c = await Swal.fire({
            icon: 'question',
            title: `¿Aplicar "${tipo}"?`,
            text: `Se actualizará la incidencia del empleado #${nEmp} para el ${fecha} directamente en el sistema.`,
            showCancelButton: true,
            confirmButtonText: 'Sí, aplicar ajuste',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b'
        });
        if (!c.isConfirmed) return;

        btnEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/celda`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ n_empleado: nEmp, fecha, tipo, justificacion: justif || null })
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo guardar el ajuste.');
            closeCellEditModal();
            if (data.prenomina) renderDetailPage(data.prenomina);
            loadPrenominaIncidencias();
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 1800 });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            btnEl.disabled = false;
        }
    }

    function openEditDetailModal() {
        document.getElementById('ed-titulo').value = currentDetailPn.titulo || '';
        document.getElementById('ed-fecha-cierre').value = currentDetailPn.fecha_cierre || '';
        document.getElementById('ed-tipo-pago').value = currentDetailPn.tipo_pago || 'Semanal';
        document.getElementById('ed-periodo-inicio').value = currentDetailPn.periodo_inicio || '';
        document.getElementById('ed-periodo-fin').value = currentDetailPn.periodo_fin || '';
        document.getElementById('ed-semana').value = currentDetailPn.numero_semana || '';
        document.getElementById('ed-descripcion').value = currentDetailPn.descripcion || '';
        document.getElementById('editDetailModal')?.classList.remove('hidden');
    }

    function closeEditDetailModal() {
        document.getElementById('editDetailModal')?.classList.add('hidden');
    }

    async function submitEditDetail(btnEl) {
        const payload = {
            titulo: document.getElementById('ed-titulo').value.trim(),
            fecha_cierre: document.getElementById('ed-fecha-cierre').value,
            tipo_pago: document.getElementById('ed-tipo-pago').value,
            periodo_inicio: document.getElementById('ed-periodo-inicio').value || null,
            periodo_fin: document.getElementById('ed-periodo-fin').value || null,
            numero_semana: document.getElementById('ed-semana').value || null,
            descripcion: document.getElementById('ed-descripcion').value.trim() || null,
        };
        if (payload.titulo.length < 3) {
            Swal.fire({ icon: 'warning', title: 'Falta título', text: 'Ingresa un título válido.', confirmButtonText: 'Entendido' });
            return;
        }
        btnEl.disabled = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(payload)
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar.');
            closeEditDetailModal();
            renderDetailPage(data.prenomina);
            loadPrenominaIncidencias();
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 1800 });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        } finally {
            btnEl.disabled = false;
        }
    }

    async function deleteDetailPrenomina() {
        const c = await Swal.fire({
            icon: 'warning', title: '¿Eliminar prenómina?',
            text: `Se eliminará "${currentDetailPn.titulo}" junto con sus documentos y conversación.`,
            showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#dc2626'
        });
        if (!c.isConfirmed) return;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudo eliminar.');
            await Swal.fire({ icon: 'success', title: 'Eliminada', text: data.message, confirmButtonText: 'Aceptar', confirmButtonColor: '#2563eb' });
            window.location.href = `{{ route('prenomina.index') }}`;
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message, confirmButtonText: 'Entendido' });
        }
    }

    // --- TABLA EN VIVO DE INCIDENCIAS Y HORAS EXTRAS ---
    let pndIncPayload = null;
    let pndIncPage = 1;

    async function loadPrenominaIncidencias() {
        const stateEl = document.getElementById('pnd-inc-state');
        const wrapEl = document.getElementById('pnd-inc-table-wrap');
        const sumEl = document.getElementById('pnd-inc-summary');
        const tbEl = document.getElementById('pnd-inc-toolbar');
        const expBtn = document.getElementById('pnd-inc-export-btn');
        const refBtn = document.getElementById('pnd-inc-refresh-btn');

        if (refBtn) refBtn.disabled = true;
        if (stateEl) { stateEl.textContent = 'Cargando incidencias y horas extras del periodo...'; stateEl.classList.remove('hidden'); }
        wrapEl?.classList.add('hidden');

        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}/incidencias`, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.success) throw new Error(data.error || 'No se pudieron cargar las incidencias.');

            if (!data.has_period) {
                pndIncPayload = null;
                sumEl?.classList.add('hidden');
                tbEl?.classList.add('hidden');
                expBtn?.classList.add('hidden');
                if (stateEl) {
                    stateEl.innerHTML = `${escapeHtmlPnd(data.message)} ${@json(auth()->user()->can('actions.prenomina_gestionar')) ? '<button type="button" class="btn-secondary" style="margin-left:0.5rem;" onclick="openEditDetailModal()">Definir periodo</button>' : ''}`;
                    stateEl.classList.remove('hidden');
                }
                return;
            }

            pndIncPayload = data;
            document.getElementById('pnd-inc-badge').textContent = `${data.periodo.start_fmt} → ${data.periodo.end_fmt} (${data.periodo.tipo_pago})`;

            // Banner de foto congelada (Snapshot)
            const snapBar = document.getElementById('pnd-snapshot-bar');
            if (snapBar) {
                if (data.is_snapshot) {
                    snapBar.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg> Foto congelada al cierre (${escapeHtmlPnd(data.snapshot_fecha || 'Cerrada')}) — Los datos históricos quedan protegidos aunque se modifiquen incidencias posteriores.`;
                    snapBar.classList.remove('hidden');
                } else {
                    snapBar.classList.add('hidden');
                }
            }

            // Semáforo de pendientes de pre-validación
            const pendBar = document.getElementById('pnd-pendientes-bar');
            const pend = data.pendientes || null;
            if (pendBar && pend) {
                if (pend.total === 0) {
                    pendBar.className = 'pnd-pendientes-bar is-ok';
                    pendBar.innerHTML = `${SVG_CHECK} Sin solicitudes ni correcciones pendientes en este periodo — Lista para cierre.`;
                } else {
                    pendBar.className = 'pnd-pendientes-bar has-warn';
                    const chips = [];
                    if (pend.incidencias > 0) chips.push(`<a href="{{ route('incidencias.index') }}?tab=solicitudes-tab" class="pnd-pend-chip">${pend.incidencias} Incidencia(s) pend.</a>`);
                    if (pend.vacaciones > 0) chips.push(`<a href="{{ route('vacaciones.index') }}?tab=vac-solicitudes-tab" class="pnd-pend-chip">${pend.vacaciones} Vacación(es) pend.</a>`);
                    if (pend.incapacidades > 0) chips.push(`<a href="{{ route('incapacidades.index') }}?tab=inc-solicitudes-tab" class="pnd-pend-chip">${pend.incapacidades} Incapacidad(es) pend.</a>`);
                    if (pend.horas_extras > 0) chips.push(`<a href="{{ route('horas-extras.index') }}?tab=he-solicitudes-tab" class="pnd-pend-chip">${pend.horas_extras} Horas Extra pend.</a>`);
                    if (pend.correcciones > 0) chips.push(`<a href="#pnd-chat-feed" class="pnd-pend-chip">${pend.correcciones} Corrección(es) en chat</a>`);
                    pendBar.innerHTML = `<span style="display:inline-flex;align-items:center;gap:4px;font-weight:700;">${SVG_WARN} Pendientes por aprobar (${pend.total}):</span> ${chips.join('')}`;
                }
                pendBar.classList.remove('hidden');
            }

            document.getElementById('sum-emp').textContent = data.summary.empleados;
            document.getElementById('sum-fi').textContent = data.summary.faltas;
            document.getElementById('sum-vac').textContent = data.summary.vacaciones;
            document.getElementById('sum-inc').textContent = data.summary.incapacidades;
            document.getElementById('sum-he').textContent = data.summary.hrs_extra;
            document.getElementById('sum-he-imp').textContent = '$' + Number(data.summary.importe_he || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const bajasCnt = Number(data.summary.bajas || 0);
            const bajasWrap = document.getElementById('sum-baja-wrap');
            if (bajasWrap) {
                document.getElementById('sum-bajas').textContent = bajasCnt;
                bajasWrap.classList.toggle('hidden', bajasCnt <= 0);
            }

            if (expBtn) {
                const tpParam = (data.periodo.tipo_pago === 'Semanal' || data.periodo.tipo_pago === 'Quincenal') ? data.periodo.tipo_pago : '';
                expBtn.href = `{{ route('incidencias.exportarPrenomina') }}?start_date=${encodeURIComponent(data.periodo.start)}&end_date=${encodeURIComponent(data.periodo.end)}&tipo_pago=${encodeURIComponent(tpParam)}&semana=${encodeURIComponent(data.periodo.semana)}`;
                expBtn.classList.remove('hidden');
            }

            // Poblar dropdown de sucursales
            const sucSel = document.getElementById('pnd-inc-sucursal');
            if (sucSel) {
                const prev = sucSel.value;
                sucSel.innerHTML = '<option value="">Ubicación Física: Todas</option>' +
                    (data.sucursales || []).map(s => `<option value="${escapeHtmlPnd(s)}">${escapeHtmlPnd(s)}</option>`).join('');
                if (prev && (data.sucursales || []).includes(prev)) sucSel.value = prev;
            }

            // Renderizar encabezados de días
            const thead = document.getElementById('pnd-inc-thead');
            const dayThs = (data.dates || []).map(d => `
                <th style="text-align:center;" title="${escapeHtmlPnd(d.full_label)}">
                    <div>${escapeHtmlPnd(d.day)}</div>
                    <div style="font-size:0.62rem;opacity:0.85;color:${d.is_sunday ? '#fecaca' : '#e2e8f0'};">${escapeHtmlPnd(d.weekday)}</div>
                </th>
            `).join('');

            thead.innerHTML = `
                <tr>
                    <th class="st-col-1"># EMP / Trabajador</th>
                    <th>Ubicación</th>
                    ${dayThs}
                    <th style="text-align:center;">Días</th>
                    <th style="text-align:center;">Séptimo</th>
                    <th style="text-align:center;">Total</th>
                    <th style="text-align:center;">Hrs Extra</th>
                    <th style="text-align:right;">Importe HE</th>
                    <th>Comentarios HE</th>
                    ${PUEDE_PARTICIPAR_PND ? '<th style="text-align:center;">Corregir</th>' : ''}
                </tr>
            `;

            sumEl?.classList.remove('hidden');
            tbEl?.classList.remove('hidden');
            stateEl?.classList.add('hidden');
            wrapEl?.classList.remove('hidden');
            pndIncPage = 1;
            renderIncidenciasTable();
        } catch (err) {
            if (stateEl) { stateEl.textContent = '⚠️ ' + (err.message || 'Error al cargar.'); stateEl.classList.remove('hidden'); }
        } finally {
            if (refBtn) refBtn.disabled = false;
        }
    }

    function getCorreccionesPorEmpleado() {
        const map = {};
        const msgs = (currentDetailPn && Array.isArray(currentDetailPn.mensajes)) ? currentDetailPn.mensajes : [];
        msgs.forEach(m => {
            const txt = String(m.mensaje || '');
            if (m.tipo === 'CORRECCION') {
                const matches = txt.match(/#(\d+)\b/g);
                if (matches) {
                    const uniqueEmps = new Set(matches.map(s => s.slice(1)));
                    uniqueEmps.forEach(empId => {
                        if (!map[empId]) map[empId] = { total: 0, pendientes: 0, resueltas: 0, ajustes: 0 };
                        map[empId].total++;
                        if (m.resuelto) map[empId].resueltas++;
                        else map[empId].pendientes++;
                    });
                }
            } else if (m.tipo === 'SISTEMA' && txt.startsWith('Ajustó incidencia de #')) {
                const match = txt.match(/#(\d+)\b/);
                if (match) {
                    const empId = match[1];
                    if (!map[empId]) map[empId] = { total: 0, pendientes: 0, resueltas: 0, ajustes: 0 };
                    map[empId].total++;
                    map[empId].ajustes++;
                }
            }
        });
        return map;
    }

    function renderIncidenciasTable() {
        if (!pndIncPayload) return;
        const corrMap = getCorreccionesPorEmpleado();
        const q = (document.getElementById('pnd-inc-search')?.value || '').toLowerCase().trim();
        const suc = document.getElementById('pnd-inc-sucursal')?.value || '';
        const soloNov = Boolean(document.getElementById('pnd-inc-solo-nov')?.checked);

        const filtered = (pndIncPayload.rows || []).filter(r => {
            if (suc && r.sucursal !== suc) return false;
            if (soloNov && !r.tiene_novedad) return false;
            if (q && !(`${r.n_empleado} ${r.nombre} ${r.puesto} ${r.sucursal}`).toLowerCase().includes(q)) return false;
            return true;
        });

        const sizeVal = document.getElementById('pnd-inc-page-size')?.value || '25';
        const pageSize = sizeVal === 'all' ? Math.max(1, filtered.length) : parseInt(sizeVal, 10);
        const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
        pndIncPage = Math.min(Math.max(1, pndIncPage), totalPages);
        const start = sizeVal === 'all' ? 0 : (pndIncPage - 1) * pageSize;
        const end = sizeVal === 'all' ? filtered.length : start + pageSize;
        const slice = filtered.slice(start, end);

        document.getElementById('pnd-inc-page-info').textContent = filtered.length === 0
            ? '0 resultados'
            : `${start + 1}–${Math.min(end, filtered.length)} de ${filtered.length}`;
        document.getElementById('pnd-inc-prev').disabled = pndIncPage <= 1;
        document.getElementById('pnd-inc-next').disabled = pndIncPage >= totalPages;

        const tbody = document.getElementById('pnd-inc-tbody');
        const colSpan = 9 + (pndIncPayload.dates || []).length + (PUEDE_PARTICIPAR_PND ? 1 : 0);
        if (!slice.length) {
            tbody.innerHTML = `<tr><td colspan="${colSpan}" class="pn-empty-mini">Sin empleados que coincidan con el filtro.</td></tr>`;
            return;
        }

        const canClickCell = PUEDE_EDITAR_CELDAS && !pndIncPayload.is_snapshot && currentDetailPn.estatus !== 'CERRADA';
        tbody.innerHTML = slice.map(r => {
            const safeName = escapeHtmlPnd(r.nombre).replace(/'/g, "\\'");
            const daysTds = (r.days || []).map((code, idx) => {
                const dInfo = (pndIncPayload.dates || [])[idx] || {};
                const clickAttr = canClickCell
                    ? `class="pnd-cell-editable" onclick="openCellEditModal(${r.n_empleado}, '${safeName}', '${escapeHtmlPnd(dInfo.iso || '')}', '${escapeHtmlPnd(dInfo.full_label || '')}', '${escapeHtmlPnd(code)}')" title="Clic para ajustar incidencia (${escapeHtmlPnd(dInfo.full_label || '')})"`
                    : '';
                if (!code) return `<td ${clickAttr} style="text-align:center;color:var(--text-muted);">—</td>`;
                const cls = code === 'INC INT' ? 'pnc-INC' : `pnc-${code}`;
                return `<td ${clickAttr} style="text-align:center;"><span class="pnc-badge ${cls}">${escapeHtmlPnd(code)}</span></td>`;
            }).join('');

            const heImpFmt = r.importe_he > 0
                ? '$' + Number(r.importe_he).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : '—';
            const comHtml = (r.comentarios_he || []).length
                ? (r.comentarios_he || []).map(c => `<div style="font-size:0.71rem;line-height:1.3;">• ${escapeHtmlPnd(c)}</div>`).join('')
                : '<span style="color:var(--text-muted);">—</span>';

            const empCorr = corrMap[String(r.n_empleado)] || { total: 0, pendientes: 0, resueltas: 0, ajustes: 0 };
            const corrTipParts = [];
            if (empCorr.pendientes > 0) corrTipParts.push(`${empCorr.pendientes} pendiente(s)`);
            if (empCorr.resueltas > 0) corrTipParts.push(`${empCorr.resueltas} resuelta(s)`);
            if (empCorr.ajustes > 0) corrTipParts.push(`${empCorr.ajustes} ajuste(s) directo(s)`);
            const corrTip = empCorr.total > 0
                ? `${empCorr.total} corrección(es) en esta prenómina (${corrTipParts.join(', ')}) — Clic para notificar otra`
                : 'Notificar corrección sobre este empleado';

            const empNameBadge = empCorr.total > 0
                ? `<span class="pnd-emp-corr-pill ${empCorr.pendientes > 0 ? 'is-pend' : 'is-done'}" title="${escapeHtmlPnd(corrTip)}">${empCorr.pendientes > 0 ? SVG_WARN : SVG_CHECK}${empCorr.total}</span>`
                : '';

            const btnCls = empCorr.pendientes > 0 ? 'has-pend' : (empCorr.total > 0 ? 'has-done' : '');
            const btnCountHtml = empCorr.total > 0 ? `<span>${empCorr.total}</span>` : '';
            const corrTd = PUEDE_PARTICIPAR_PND
                ? `<td style="text-align:center;"><button type="button" class="btn-emp-corr ${btnCls}" onclick="notifyEmployeeCorrection(${r.n_empleado}, '${safeName}')" title="${escapeHtmlPnd(corrTip)}">${SVG_WARN}${btnCountHtml}</button></td>`
                : '';

            const bajaBadge = r.es_baja
                ? `<span class="pnd-baja-badge">BAJA${r.fecha_baja_fmt ? ' · ' + escapeHtmlPnd(r.fecha_baja_fmt) : ''}</span>`
                : '';
            const bajaPunch = r.es_baja
                ? `<div class="pnd-baja-punch">Últ. checada: ${escapeHtmlPnd(r.ultima_checada_texto || 'Sin checada')}</div>`
                : '';

            return `
                <tr class="${r.es_baja ? 'pnd-row-baja' : ''}">
                    <td class="st-col-1" style="min-width:210px;">
                        <div style="font-weight:700;color:var(--text-main);">#${r.n_empleado} — ${escapeHtmlPnd(r.nombre)}${bajaBadge}${empNameBadge}</div>
                        <div style="font-size:0.69rem;color:var(--text-muted);">${escapeHtmlPnd(r.puesto)} · ${escapeHtmlPnd(r.razon_social)}</div>
                        ${bajaPunch}
                    </td>
                    <td style="white-space:nowrap;font-weight:600;">${escapeHtmlPnd(r.sucursal)}</td>
                    ${daysTds}
                    <td style="text-align:center;font-weight:600;">${r.dias}</td>
                    <td style="text-align:center;color:var(--text-muted);">${r.septimo}</td>
                    <td style="text-align:center;font-weight:800;color:var(--primary);">${r.total}</td>
                    <td style="text-align:center;font-weight:700;color:${r.hrs_extra > 0 ? '#0284c7' : 'var(--text-muted)'};">${r.hrs_extra > 0 ? r.hrs_extra + ' h' : '—'}</td>
                    <td style="text-align:right;font-weight:700;color:${r.importe_he > 0 ? '#0f766e' : 'var(--text-muted)'};white-space:nowrap;">${heImpFmt}</td>
                    <td style="min-width:190px;max-width:280px;">${comHtml}</td>
                    ${corrTd}
                </tr>
            `;
        }).join('');
    }

    function notifyEmployeeCorrection(nEmp, nombre) {
        setDetailComposerMode('CORRECCION');
        const inp = document.getElementById('pnd-msg-input');
        if (inp) {
            const prefix = `Empleado #${nEmp} (${nombre}): `;
            inp.value = prefix;
            inp.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => { inp.focus(); inp.setSelectionRange(prefix.length, prefix.length); }, 250);
        }
    }

    // --- ACTUALIZACIÓN EN VIVO (POLLING INTELIGENTE CADA 4s) ---
    let livePollBusy = false;

    function getPrenominaSignature(pn) {
        if (!pn) return '';
        const msgs = Array.isArray(pn.mensajes) ? pn.mensajes : [];
        const docs = Array.isArray(pn.adjuntos) ? pn.adjuntos : [];
        const chk = Array.isArray(pn.checklist) ? pn.checklist : [];
        const lastMsg = msgs.length ? msgs[msgs.length - 1] : null;
        const resolvedCount = msgs.filter(m => m.tipo === 'CORRECCION' && m.resuelto).length;
        const chkSig = chk.map(c => c.checked ? '1' : '0').join('');
        return [
            pn.estatus,
            pn.titulo,
            pn.fecha_cierre,
            pn.periodo_inicio || '',
            pn.periodo_fin || '',
            docs.length,
            docs.map(d => d.id).join(','),
            msgs.length,
            lastMsg ? lastMsg.id : 0,
            resolvedCount,
            chkSig
        ].join('|');
    }

    async function pollPrenominaLive() {
        if (livePollBusy || document.visibilityState !== 'visible' || !currentDetailPn?.id) return;
        livePollBusy = true;
        try {
            const resp = await fetch(`/prenomina/${currentDetailPn.id}`, {
                headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' }
            });
            if (!resp.ok) return;
            const data = await resp.json().catch(() => ({}));
            if (!data.success || !data.prenomina) return;

            const oldSig = getPrenominaSignature(currentDetailPn);
            const newSig = getPrenominaSignature(data.prenomina);
            if (oldSig !== newSig) {
                const feed = document.getElementById('pnd-chat-feed');
                const wasNearBottom = !feed || (feed.scrollHeight - feed.scrollTop - feed.clientHeight < 90);
                const prevScrollTop = feed ? feed.scrollTop : 0;
                const oldEstatus = currentDetailPn.estatus;

                renderDetailPage(data.prenomina);

                if (feed && !wasNearBottom) {
                    feed.scrollTop = prevScrollTop;
                }
                if (oldEstatus !== data.prenomina.estatus) {
                    loadPrenominaIncidencias();
                }
            }
        } catch (_) {
            // Silencioso para no molestar en fallos transitorios de red
        } finally {
            livePollBusy = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderDetailPage(currentDetailPn, true);
        loadPrenominaIncidencias();

        // Atajo Ctrl+Enter para enviar mensaje rápido
        document.getElementById('pnd-msg-input')?.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                const btn = document.getElementById('pnd-send-btn');
                if (btn && !btn.disabled) sendDetailMessage(btn);
            }
        });

        setInterval(pollPrenominaLive, 4000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') pollPrenominaLive();
        });
    });
</script>
@endpush
