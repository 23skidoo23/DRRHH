@extends('layouts.app')

@section('title', 'Comparador BD Local vs HikCentral')
@section('page_title', 'Comparar Empleados con HikCentral')

@section('content')
<div class="hik-layout">
    <!-- Encabezado -->
    <div class="hik-header-card">
        <div class="hik-header-left">
            <div class="hik-icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <polyline points="17 11 19 13 23 9"></polyline>
                </svg>
            </div>
            <div>
                <h1 class="hik-title">Comparador de Empleados: BD Local vs HikCentral</h1>
                <p class="hik-subtitle">
                    Compara número de empleado, nombre y fotografía lado a lado entre DRRHH y HikCentral antes de migrar incidencias. Nada se sobrescribe sin tu confirmación.
                </p>
            </div>
        </div>
        <div class="hik-header-actions">
            <span class="hik-host-pill" title="Servidor HikCentral configurado en .env">
                <span class="hik-host-dot {{ $isConfigured ? 'ok' : 'err' }}"></span>
                {{ $hostLabel }}
            </span>
            <button type="button" class="btn-secondary-hik" onclick="exportCurrentCsv()" id="btnExportCsv" disabled>
                Exportar CSV
            </button>
            <button type="button" class="btn-primary-hik" onclick="loadComparison()" id="btnReload">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                </svg>
                Recargar Comparación
            </button>
        </div>
    </div>

    <!-- Banner de error -->
    <div id="hikErrorBanner" class="hik-alert-error hidden">
        <strong>Error al consultar HikCentral:</strong>
        <span id="hikErrorText"></span>
    </div>

    <!-- Tarjetas / Pestañas de resumen -->
    <div class="hik-kpi-grid">
        <button type="button" class="hik-kpi-card active" data-tab="con_diferencias" onclick="switchTab('con_diferencias')">
            <span class="kpi-label">Con diferencias</span>
            <span class="kpi-value kpi-warn" id="kpiDiff">—</span>
            <span class="kpi-hint">Nombre, foto, formato o bajas</span>
        </button>
        <button type="button" class="hik-kpi-card" data-tab="posible_coincidencia" onclick="switchTab('posible_coincidencia')">
            <span class="kpi-label">Posible coincidencia</span>
            <span class="kpi-value kpi-purple" id="kpiPossible">—</span>
            <span class="kpi-hint">Mismo nombre, # distinto</span>
        </button>
        <button type="button" class="hik-kpi-card" data-tab="solo_local" onclick="switchTab('solo_local')">
            <span class="kpi-label">Solo en BD Local</span>
            <span class="kpi-value kpi-blue" id="kpiSoloLocal">—</span>
            <span class="kpi-hint" id="kpiSoloLocalHint">Activos y bajas sin HikCentral</span>
        </button>
        <button type="button" class="hik-kpi-card" data-tab="solo_hikcentral" onclick="switchTab('solo_hikcentral')">
            <span class="kpi-label">Solo en HikCentral</span>
            <span class="kpi-value kpi-red" id="kpiSoloHik">—</span>
            <span class="kpi-hint">No existen en BD Local</span>
        </button>
        <button type="button" class="hik-kpi-card" data-tab="coinciden" onclick="switchTab('coinciden')">
            <span class="kpi-label">Coinciden 100%</span>
            <span class="kpi-value kpi-ok" id="kpiOk">—</span>
            <span class="kpi-hint">Número, nombre y foto alineados</span>
        </button>
    </div>

    <!-- Contenedor principal de tabla -->
    <div class="hik-table-card">
        <div class="hik-toolbar">
            <div class="hik-toolbar-left">
                <div class="hik-search-box">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="hik-search-icon">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="hikSearch" oninput="onSearchInput()" placeholder="Buscar por # empleado, nombre o sucursal...">
                </div>

                <!-- Subfiltros dinámicos según pestaña -->
                <div id="subfiltersWrap" class="hik-subfilters"></div>
            </div>

            <div class="hik-toolbar-right">
                <span class="hik-meta-count" id="hikMetaCount">Cargando...</span>
            </div>
        </div>

        <!-- Loader -->
        <div id="hikLoader" class="hik-loader">
            <div class="hik-spinner"></div>
            <p>Consultando padrón de HikCentral y cruzando contra la base de datos local...</p>
            <span class="hik-loader-sub">Esto suele tardar 1 a 3 segundos.</span>
        </div>

        <!-- Tabla -->
        <div id="hikTableWrap" class="hik-table-responsive hidden">
            <table class="hik-table">
                <thead>
                    <tr>
                        <th style="width: 31%;">BD Local (DRRHH)</th>
                        <th style="width: 31%;">HikCentral (Biométricos)</th>
                        <th style="width: 22%;">Diagnóstico</th>
                        <th style="width: 16%; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="hikTbody"></tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div id="hikPagination" class="hik-pagination hidden">
            <span id="hikPageInfo" class="hik-page-info"></span>
            <div class="hik-page-btns">
                <button type="button" class="btn-secondary-hik btn-sm" id="btnPrevPage" onclick="changePage(-1)">← Anterior</button>
                <button type="button" class="btn-secondary-hik btn-sm" id="btnNextPage" onclick="changePage(1)">Siguiente →</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DE CONCILIACIÓN LADO A LADO -->
<div id="syncModal" class="hik-modal-overlay hidden" onclick="if(event.target === this) closeSyncModal()">
    <div class="hik-modal-box">
        <div class="hik-modal-header">
            <div>
                <h3 id="syncModalTitle">Conciliar Empleado</h3>
                <p id="syncModalSubtitle" class="hik-modal-sub"></p>
            </div>
            <button type="button" class="hik-modal-close" onclick="closeSyncModal()">&times;</button>
        </div>

        <div id="syncModalFeedback" class="hik-modal-feedback hidden"></div>

        <div class="hik-modal-body">
            <!-- Comparativa visual lado a lado -->
            <div class="hik-compare-grid">
                <!-- Columna Izquierda: BD Local -->
                <div class="hik-side-panel">
                    <div class="hik-side-header">
                        <span class="hik-side-badge badge-local">BD LOCAL (DRRHH)</span>
                        <span id="modalLocalStatus"></span>
                    </div>
                    <div class="hik-side-photo-wrap">
                        <img id="modalLocalPhoto" class="hik-side-photo hidden" alt="Foto BD Local">
                        <div id="modalLocalNoPhoto" class="hik-no-photo-lg">Sin foto local</div>
                    </div>
                    <div class="hik-side-fields">
                        <div class="hik-field-row">
                            <span class="hik-field-lbl"># Empleado</span>
                            <span class="hik-field-val text-mono" id="modalLocalCode">—</span>
                        </div>
                        <div class="hik-field-row">
                            <span class="hik-field-lbl">Nombre_Completo</span>
                            <span class="hik-field-val" id="modalLocalName">—</span>
                        </div>
                        <div class="hik-field-row">
                            <span class="hik-field-lbl">Sucursal / Puesto</span>
                            <span class="hik-field-val" id="modalLocalMeta">—</span>
                        </div>
                    </div>
                </div>

                <!-- Columna Derecha: HikCentral -->
                <div class="hik-side-panel">
                    <div class="hik-side-header">
                        <span class="hik-side-badge badge-hik">HIKCENTRAL</span>
                        <span id="modalHikId" class="text-mono" style="font-size: 0.75rem; color: var(--text-muted);"></span>
                    </div>
                    <div class="hik-side-photo-wrap">
                        <img id="modalHikPhoto" class="hik-side-photo hidden" alt="Foto HikCentral">
                        <div id="modalHikNoPhoto" class="hik-no-photo-lg">Sin foto en HikCentral</div>
                    </div>
                    <div class="hik-side-fields">
                        <div class="hik-field-row">
                            <span class="hik-field-lbl">personCode</span>
                            <span class="hik-field-val text-mono" id="modalHikCode">—</span>
                        </div>
                        <div class="hik-field-row">
                            <span class="hik-field-lbl">personName</span>
                            <span class="hik-field-val" id="modalHikName">—</span>
                        </div>
                        <div class="hik-field-row">
                            <span class="hik-field-lbl">Organización</span>
                            <span class="hik-field-val" id="modalHikOrg">—</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paneles de acción independientes -->
            <div class="hik-actions-grid">
                <!-- Acción 1: Quedarse con HikCentral -> Actualizar BD Local -->
                <div class="hik-action-card" id="panelToLocal">
                    <h4>← Aplicar de HikCentral a BD Local</h4>
                    <p class="hik-action-desc">Actualiza el registro en DRRHH usando los datos y/o fotografía biométrica de HikCentral.</p>

                    <label class="hik-check-row">
                        <input type="checkbox" id="chkLocalNombre" onchange="toggleLocalInputs()">
                        <span>Actualizar <strong>Nombre_Completo</strong> en BD Local</span>
                    </label>
                    <div id="wrapLocalNombre" class="hik-input-group hidden">
                        <label for="inpLocalNombre">Nombre que se guardará en BD Local:</label>
                        <input type="text" id="inpLocalNombre" class="hik-input">
                    </div>

                    <label class="hik-check-row" id="lblLocalFoto">
                        <input type="checkbox" id="chkLocalFoto">
                        <span>Importar <strong>foto de HikCentral</strong> a <code>RH/Fotos_Empleados</code> (sin borrar la anterior)</span>
                    </label>

                    <button type="button" class="btn-apply-local" id="btnApplyToLocal" onclick="submitToLocal()">
                        Aplicar selección a BD Local
                    </button>
                </div>

                <!-- Acción 2: Quedarse con BD Local -> Enviar a HikCentral -->
                <div class="hik-action-card" id="panelToHik">
                    <h4 id="titleToHik">Enviar de BD Local a HikCentral →</h4>
                    <p class="hik-action-desc" id="descToHik">Actualiza el registro en HikCentral usando el número, nombre y/o foto de DRRHH.</p>

                    <label class="hik-check-row" id="lblHikDatos">
                        <input type="checkbox" id="chkHikDatos" onchange="toggleHikInputs()">
                        <span id="txtHikDatos">Actualizar <strong>código y nombre</strong> en HikCentral</span>
                    </label>
                    <div id="wrapHikDatos" class="hik-input-stack hidden">
                        <div class="hik-input-row-2">
                            <div class="hik-input-group">
                                <label for="inpHikCode">personCode (# Empleado):</label>
                                <input type="text" id="inpHikCode" class="hik-input text-mono">
                            </div>
                            <div class="hik-input-group">
                                <label for="inpHikOrg">Organización (Sucursal):</label>
                                <select id="inpHikOrg" class="hik-input"></select>
                            </div>
                        </div>
                        <div class="hik-input-row-2">
                            <div class="hik-input-group">
                                <label for="inpHikGiven">Nombre(s) (personGivenName):</label>
                                <input type="text" id="inpHikGiven" class="hik-input">
                            </div>
                            <div class="hik-input-group">
                                <label for="inpHikFamily">Apellidos (personFamilyName):</label>
                                <input type="text" id="inpHikFamily" class="hik-input">
                            </div>
                        </div>
                    </div>

                    <label class="hik-check-row" id="lblHikFoto">
                        <input type="checkbox" id="chkHikFoto">
                        <span>Subir <strong>foto local</strong> a HikCentral (optimizada a JPEG para facial)</span>
                    </label>

                    <button type="button" class="btn-apply-hik" id="btnApplyToHik" onclick="submitToHikcentral()">
                        Aplicar selección a HikCentral
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- LIGHTBOX DE FOTO -->
<div id="photoLightbox" class="hik-modal-overlay hidden" onclick="this.classList.add('hidden')">
    <div class="hik-lightbox-content" onclick="event.stopPropagation()">
        <div class="hik-lightbox-head">
            <span id="lightboxCaption"></span>
            <button type="button" class="hik-modal-close" onclick="document.getElementById('photoLightbox').classList.add('hidden')">&times;</button>
        </div>
        <img id="lightboxImg" src="" alt="Vista previa">
    </div>
</div>

<!-- TOAST -->
<div id="hikToast" class="hik-toast hidden"></div>
@endsection

@push('styles')
<style>
    .hik-layout {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .hik-header-card {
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

    .hik-header-left {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
    }

    .hik-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background-color: var(--primary-light);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .hik-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 0.2rem;
    }

    .hik-subtitle {
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    .hik-header-actions {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    .hik-host-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.45rem 0.75rem;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 9999px;
        font-size: 0.78rem;
        font-family: monospace;
        color: var(--text-muted);
    }

    .hik-host-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }
    .hik-host-dot.ok { background-color: var(--activo); }
    .hik-host-dot.err { background-color: var(--baja); }

    .btn-primary-hik {
        background-color: var(--primary);
        color: #fff;
        border: none;
        border-radius: 9px;
        padding: 0.55rem 1rem;
        font-family: inherit;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        transition: background-color 0.2s ease;
    }
    .btn-primary-hik:hover { background-color: var(--primary-hover); }
    .btn-primary-hik:disabled { opacity: 0.55; cursor: not-allowed; }

    .btn-secondary-hik {
        background-color: var(--bg-page);
        color: var(--text-main);
        border: 1px solid var(--border-color);
        border-radius: 9px;
        padding: 0.52rem 0.9rem;
        font-family: inherit;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: all 0.2s ease;
    }
    .btn-secondary-hik:hover:not(:disabled) {
        background-color: var(--bg-card-hover);
        border-color: var(--primary);
        color: var(--primary);
    }
    .btn-secondary-hik:disabled { opacity: 0.5; cursor: not-allowed; }
    .btn-sm { padding: 0.4rem 0.75rem; font-size: 0.8rem; }

    .hik-alert-error {
        background-color: rgba(220, 38, 38, 0.08);
        border: 1px solid rgba(220, 38, 38, 0.25);
        color: var(--baja);
        border-radius: 12px;
        padding: 0.9rem 1.15rem;
        font-size: 0.875rem;
    }

    /* KPI Tabs */
    .hik-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 0.85rem;
    }

    @media (max-width: 1100px) {
        .hik-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 560px) {
        .hik-kpi-grid { grid-template-columns: 1fr; }
    }

    .hik-kpi-card {
        background-color: var(--bg-card);
        border: 1.5px solid var(--border-color);
        border-radius: 14px;
        padding: 1rem 1.1rem;
        text-align: left;
        cursor: pointer;
        font-family: inherit;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        transition: all 0.2s ease;
        box-shadow: var(--shadow-sm);
    }
    .hik-kpi-card:hover {
        border-color: var(--primary);
        transform: translateY(-1px);
    }
    .hik-kpi-card.active {
        border-color: var(--primary);
        background-color: var(--primary-light);
        box-shadow: 0 0 0 3px var(--primary-glow);
    }
    .kpi-label { font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; }
    .kpi-value { font-size: 1.65rem; font-weight: 700; line-height: 1.15; }
    .kpi-hint { font-size: 0.74rem; color: var(--text-muted); }
    .kpi-warn { color: var(--pendiente); }
    .kpi-purple { color: #7c3aed; }
    .kpi-blue { color: var(--primary); }
    .kpi-red { color: var(--baja); }
    .kpi-ok { color: var(--activo); }

    /* Table Card */
    .hik-table-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .hik-toolbar {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .hik-toolbar-left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        flex: 1;
    }

    .hik-search-box {
        position: relative;
        min-width: 260px;
        flex: 0 1 340px;
    }
    .hik-search-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        pointer-events: none;
    }
    .hik-search-box input {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.5rem 0.9rem 0.5rem 2.2rem;
        font-family: inherit;
        font-size: 0.85rem;
        color: var(--text-main);
        outline: none;
    }
    .hik-search-box input:focus { border-color: var(--primary); }

    .hik-subfilters {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex-wrap: wrap;
    }

    .hik-chip {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        color: var(--text-muted);
        border-radius: 9999px;
        padding: 0.32rem 0.75rem;
        font-family: inherit;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .hik-chip:hover { border-color: var(--primary); color: var(--primary); }
    .hik-chip.active {
        background-color: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }

    .hik-meta-count {
        font-size: 0.82rem;
        color: var(--text-muted);
        font-weight: 500;
    }

    /* Loader */
    .hik-loader {
        padding: 3.5rem 1.5rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.65rem;
        color: var(--text-main);
    }
    .hik-loader-sub { font-size: 0.8rem; color: var(--text-muted); }
    .hik-spinner {
        width: 34px;
        height: 34px;
        border: 3px solid var(--border-color);
        border-top-color: var(--primary);
        border-radius: 50%;
        animation: hikSpin 0.8s linear infinite;
    }
    @keyframes hikSpin { to { transform: rotate(360deg); } }

    /* Table */
    .hik-table-responsive { width: 100%; overflow-x: auto; }
    .hik-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
        text-align: left;
    }
    .hik-table th {
        background-color: var(--bg-page);
        color: var(--text-muted);
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.8rem 1rem;
        border-bottom: 1px solid var(--border-color);
    }
    .hik-table td {
        padding: 0.8rem 1rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
        color: var(--text-main);
    }
    .hik-table tr:hover td { background-color: var(--bg-card-hover); }

    .hik-person-cell {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: 230px;
    }
    .hik-thumb {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        object-fit: cover;
        border: 1px solid var(--border-color);
        background-color: var(--bg-page);
        cursor: zoom-in;
        flex-shrink: 0;
    }
    .hik-no-thumb {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        border: 1px dashed var(--border-color);
        background-color: var(--bg-page);
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        font-weight: 600;
        text-align: center;
        line-height: 1.1;
        flex-shrink: 0;
    }
    .hik-person-info { min-width: 0; }
    .hik-person-name {
        font-weight: 600;
        color: var(--text-main);
        line-height: 1.25;
        word-break: break-word;
    }
    .hik-person-meta {
        font-size: 0.75rem;
        color: var(--text-muted);
        margin-top: 0.18rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex-wrap: wrap;
    }
    .hik-emp-link {
        color: var(--primary);
        font-weight: 700;
        text-decoration: none;
        font-family: monospace;
    }
    .hik-emp-link:hover { text-decoration: underline; }
    .text-mono { font-family: monospace; }

    .hik-empty-side {
        color: var(--text-muted);
        font-style: italic;
        font-size: 0.8rem;
    }

    /* Badges */
    .hik-badges-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
    }
    .hik-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.71rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .b-ok { background: rgba(22, 163, 74, 0.12); color: var(--activo); }
    .b-warn { background: rgba(217, 119, 6, 0.14); color: var(--pendiente); }
    .b-danger { background: rgba(220, 38, 38, 0.12); color: var(--baja); }
    .b-info { background: rgba(37, 99, 235, 0.12); color: var(--primary); }
    .b-purple { background: rgba(124, 58, 237, 0.13); color: #7c3aed; }
    .b-neutral { background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted); }

    .btn-row-sync {
        background-color: var(--primary-light);
        color: var(--primary);
        border: 1px solid rgba(29, 78, 216, 0.22);
        border-radius: 8px;
        padding: 0.42rem 0.75rem;
        font-family: inherit;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .btn-row-sync:hover {
        background-color: var(--primary);
        color: #fff;
    }

    /* Pagination */
    .hik-pagination {
        padding: 0.85rem 1.25rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
    }
    .hik-page-info { font-size: 0.8rem; color: var(--text-muted); }
    .hik-page-btns { display: flex; gap: 0.5rem; }

    /* Modal */
    .hik-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        /* sin backdrop-filter (12-16): desenfocar páginas grandes hacía muy lentos los modales */
        z-index: 400;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        overflow-y: auto;
    }

    .hik-modal-box {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        width: 100%;
        max-width: 880px;
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 24px 48px rgba(0, 0, 0, 0.28);
    }

    .hik-modal-header {
        padding: 1.1rem 1.4rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
    }
    .hik-modal-header h3 { font-size: 1.1rem; font-weight: 700; color: var(--text-main); }
    .hik-modal-sub { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem; }
    .hik-modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        line-height: 1;
        color: var(--text-muted);
        cursor: pointer;
    }
    .hik-modal-close:hover { color: var(--text-main); }

    .hik-modal-feedback {
        margin: 0.85rem 1.4rem 0;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        font-size: 0.84rem;
        font-weight: 600;
    }
    .hik-modal-feedback.ok { background: rgba(22, 163, 74, 0.12); color: var(--activo); border: 1px solid rgba(22, 163, 74, 0.25); }
    .hik-modal-feedback.err { background: rgba(220, 38, 38, 0.1); color: var(--baja); border: 1px solid rgba(220, 38, 38, 0.25); }

    .hik-modal-body {
        padding: 1.25rem 1.4rem 1.4rem;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .hik-compare-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    @media (max-width: 720px) {
        .hik-compare-grid, .hik-actions-grid { grid-template-columns: 1fr !important; }
    }

    .hik-side-panel {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }
    .hik-side-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .hik-side-badge {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.22rem 0.6rem;
        border-radius: 6px;
        letter-spacing: 0.03em;
    }
    .badge-local { background: rgba(29, 78, 216, 0.12); color: var(--primary); }
    .badge-hik { background: rgba(124, 58, 237, 0.14); color: #7c3aed; }

    .hik-side-photo-wrap {
        display: flex;
        justify-content: center;
    }
    .hik-side-photo {
        width: 170px;
        height: 170px;
        object-fit: cover;
        border-radius: 12px;
        border: 2px solid var(--border-color);
        cursor: zoom-in;
        background-color: var(--bg-card);
    }
    .hik-no-photo-lg {
        width: 170px;
        height: 170px;
        border-radius: 12px;
        border: 2px dashed var(--border-color);
        background-color: var(--bg-card);
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        font-weight: 600;
        text-align: center;
        padding: 0.5rem;
    }

    .hik-side-fields { display: flex; flex-direction: column; gap: 0.45rem; }
    .hik-field-row {
        display: flex;
        flex-direction: column;
        gap: 0.08rem;
        border-top: 1px solid var(--border-color);
        padding-top: 0.4rem;
    }
    .hik-field-lbl { font-size: 0.7rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; }
    .hik-field-val { font-size: 0.86rem; font-weight: 600; color: var(--text-main); word-break: break-word; }

    .hik-actions-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }
    .hik-action-card {
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
        background-color: var(--bg-card);
    }
    .hik-action-card h4 { font-size: 0.92rem; font-weight: 700; color: var(--text-main); }
    .hik-action-desc { font-size: 0.78rem; color: var(--text-muted); }

    .hik-check-row {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        font-size: 0.82rem;
        color: var(--text-main);
        cursor: pointer;
    }
    .hik-check-row input { margin-top: 0.2rem; }
    .hik-check-row.disabled { opacity: 0.45; cursor: not-allowed; }

    .hik-input-stack { display: flex; flex-direction: column; gap: 0.55rem; }
    .hik-input-row-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.55rem; }
    .hik-input-group { display: flex; flex-direction: column; gap: 0.25rem; }
    .hik-input-group label { font-size: 0.73rem; font-weight: 600; color: var(--text-muted); }
    .hik-input {
        width: 100%;
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 0.45rem 0.65rem;
        font-family: inherit;
        font-size: 0.82rem;
        color: var(--text-main);
        outline: none;
    }
    .hik-input:focus { border-color: var(--primary); }

    .btn-apply-local {
        margin-top: auto;
        background-color: #0f766e;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 0.6rem 0.9rem;
        font-family: inherit;
        font-size: 0.83rem;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-apply-local:hover:not(:disabled) { background-color: #115e59; }
    .btn-apply-local:disabled { opacity: 0.45; cursor: not-allowed; }

    .btn-apply-hik {
        margin-top: auto;
        background-color: var(--primary);
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 0.6rem 0.9rem;
        font-family: inherit;
        font-size: 0.83rem;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-apply-hik:hover:not(:disabled) { background-color: var(--primary-hover); }
    .btn-apply-hik:disabled { opacity: 0.45; cursor: not-allowed; }

    /* Lightbox */
    .hik-lightbox-content {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 0.85rem;
        max-width: 90vw;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
    }
    .hik-lightbox-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .hik-lightbox-content img {
        max-width: 78vw;
        max-height: 75vh;
        border-radius: 10px;
        object-fit: contain;
    }

    /* Toast */
    .hik-toast {
        position: fixed;
        bottom: 1.5rem;
        right: 1.5rem;
        z-index: 500;
        background-color: var(--text-main);
        color: var(--bg-card);
        padding: 0.75rem 1.15rem;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.22);
    }
</style>
@endpush

@push('scripts')
<script>
    const URL_DATOS = @json(route('checadores.hikcentral.datos'));
    const URL_APLICAR_LOCAL = @json(route('checadores.hikcentral.aplicarLocal'));
    const URL_APLICAR_HIK = @json(route('checadores.hikcentral.aplicarHikcentral'));
    const URL_EMPLEADO_BASE = @json(url('/empleados'));
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const PAGE_SIZE = 50;

    let allRecords = [];
    let allOrgs = [];
    let currentTab = 'con_diferencias';
    let currentSubfilter = 'all';
    let currentPage = 1;
    let activeRecord = null;
    let toastTimer = null;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));
    }

    function showToast(msg) {
        const el = document.getElementById('hikToast');
        el.textContent = msg;
        el.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.add('hidden'), 3800);
    }

    async function loadComparison() {
        const loader = document.getElementById('hikLoader');
        const tableWrap = document.getElementById('hikTableWrap');
        const pagination = document.getElementById('hikPagination');
        const errBanner = document.getElementById('hikErrorBanner');
        const btnReload = document.getElementById('btnReload');

        errBanner.classList.add('hidden');
        tableWrap.classList.add('hidden');
        pagination.classList.add('hidden');
        loader.classList.remove('hidden');
        btnReload.disabled = true;

        try {
            const resp = await fetch(URL_DATOS, { headers: { 'Accept': 'application/json' } });
            const data = await resp.json();

            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo obtener la comparación desde HikCentral.');
            }

            allRecords = data.records || [];
            allOrgs = data.orgs || [];
            updateSummaryKpis(data.summary || {});
            populateOrgSelect();
            document.getElementById('btnExportCsv').disabled = false;

            renderSubfilters();
            renderTable();
        } catch (err) {
            document.getElementById('hikErrorText').textContent = err.message;
            errBanner.classList.remove('hidden');
            document.getElementById('hikMetaCount').textContent = 'Sin datos';
        } finally {
            loader.classList.add('hidden');
            btnReload.disabled = false;
        }
    }

    function updateSummaryKpis(s) {
        document.getElementById('kpiDiff').textContent = s.con_diferencias ?? 0;
        document.getElementById('kpiPossible').textContent = s.posible_coincidencia ?? 0;
        document.getElementById('kpiSoloLocal').textContent = s.solo_local ?? 0;
        document.getElementById('kpiSoloLocalHint').textContent =
            `${s.solo_local_activos ?? 0} activos · ${s.solo_local_bajas ?? 0} bajas`;
        document.getElementById('kpiSoloHik').textContent = s.solo_hikcentral ?? 0;
        document.getElementById('kpiOk').textContent = s.coinciden ?? 0;
    }

    function populateOrgSelect() {
        const sel = document.getElementById('inpHikOrg');
        if (!allOrgs.length) {
            sel.innerHTML = '<option value="1">1 — Organización raíz</option>';
            return;
        }
        sel.innerHTML = allOrgs.map(o =>
            `<option value="${esc(o.orgIndexCode)}">${esc(o.orgName)} (ID ${esc(o.orgIndexCode)})</option>`
        ).join('');
    }

    function switchTab(tab) {
        currentTab = tab;
        currentSubfilter = (tab === 'solo_local') ? 'activos' : 'all';
        currentPage = 1;

        document.querySelectorAll('.hik-kpi-card').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });

        renderSubfilters();
        renderTable();
    }

    function setSubfilter(sf) {
        currentSubfilter = sf;
        currentPage = 1;
        renderSubfilters();
        renderTable();
    }

    function renderSubfilters() {
        const wrap = document.getElementById('subfiltersWrap');
        let chips = [];

        if (currentTab === 'con_diferencias') {
            chips = [
                { id: 'all', label: 'Todas' },
                { id: 'nombre', label: 'Nombre distinto' },
                { id: 'falta_local', label: 'Falta foto Local' },
                { id: 'falta_hik', label: 'Falta foto HikCentral' },
                { id: 'ambos_foto', label: 'Ambos con foto' },
                { id: 'baja', label: 'Baja en Local' },
            ];
        } else if (currentTab === 'solo_local') {
            chips = [
                { id: 'activos', label: 'Solo ACTIVOS' },
                { id: 'bajas', label: 'Solo BAJAS' },
                { id: 'all', label: 'Todos' },
            ];
        } else if (currentTab === 'coinciden') {
            chips = [
                { id: 'all', label: 'Todos' },
                { id: 'ambos_foto', label: 'Ambos con foto (revisar visualmente)' },
                { id: 'sin_foto', label: 'Sin foto en ambos' },
            ];
        }

        wrap.innerHTML = chips.map(c =>
            `<button type="button" class="hik-chip ${currentSubfilter === c.id ? 'active' : ''}" onclick="setSubfilter('${c.id}')">${esc(c.label)}</button>`
        ).join('');
    }

    function onSearchInput() {
        currentPage = 1;
        renderTable();
    }

    function getFilteredRecords() {
        const q = (document.getElementById('hikSearch').value || '').trim().toLowerCase();

        return allRecords.filter(r => {
            if (r.categoria !== currentTab) return false;

            const d = r.diffs || {};
            if (currentTab === 'con_diferencias') {
                if (currentSubfilter === 'nombre' && !d.nombre_diferente) return false;
                if (currentSubfilter === 'falta_local' && !d.falta_foto_local) return false;
                if (currentSubfilter === 'falta_hik' && !d.falta_foto_hikcentral) return false;
                if (currentSubfilter === 'ambos_foto' && !d.ambos_tienen_foto) return false;
                if (currentSubfilter === 'baja' && !d.baja_en_hikcentral) return false;
            } else if (currentTab === 'solo_local') {
                const est = r.local?.estatus || '';
                if (currentSubfilter === 'activos' && est !== 'ACTIVO') return false;
                if (currentSubfilter === 'bajas' && est !== 'BAJA') return false;
            } else if (currentTab === 'coinciden') {
                if (currentSubfilter === 'ambos_foto' && !d.ambos_tienen_foto) return false;
                if (currentSubfilter === 'sin_foto' && !d.sin_foto_ambos) return false;
            }

            if (q !== '') {
                const hay = [
                    r.local?.n_empleado,
                    r.local?.nombre,
                    r.local?.sucursal,
                    r.local?.puesto,
                    r.hikcentral?.person_code,
                    r.hikcentral?.person_name,
                    r.hikcentral?.org_name,
                    r.hikcentral?.person_id,
                ].filter(Boolean).join(' ').toLowerCase();

                if (!hay.includes(q)) return false;
            }

            return true;
        });
    }

    function renderTable() {
        const filtered = getFilteredRecords();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        if (currentPage > totalPages) currentPage = totalPages;

        const start = (currentPage - 1) * PAGE_SIZE;
        const slice = filtered.slice(start, start + PAGE_SIZE);

        document.getElementById('hikMetaCount').textContent =
            `${total} registro${total === 1 ? '' : 's'} en esta vista`;

        const tbody = document.getElementById('hikTbody');
        if (slice.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" style="text-align:center; padding:2.5rem; color:var(--text-muted); font-style:italic;">No se encontraron registros con los filtros actuales.</td></tr>`;
        } else {
            tbody.innerHTML = slice.map(renderRow).join('');
        }

        document.getElementById('hikTableWrap').classList.remove('hidden');

        const pag = document.getElementById('hikPagination');
        if (total > PAGE_SIZE) {
            pag.classList.remove('hidden');
            document.getElementById('hikPageInfo').textContent =
                `Mostrando ${start + 1}–${Math.min(start + PAGE_SIZE, total)} de ${total} (página ${currentPage} de ${totalPages})`;
            document.getElementById('btnPrevPage').disabled = currentPage <= 1;
            document.getElementById('btnNextPage').disabled = currentPage >= totalPages;
        } else {
            pag.classList.add('hidden');
        }
    }

    function changePage(delta) {
        currentPage += delta;
        renderTable();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function renderLocalCell(local) {
        if (!local) {
            return `<span class="hik-empty-side">No encontrado en BD Local</span>`;
        }

        const thumb = local.tiene_foto && local.foto_url
            ? `<img class="hik-thumb" loading="lazy" src="${esc(local.foto_url)}" alt="Foto local" onclick="openLightbox('${esc(local.foto_url)}', 'BD Local — #${esc(local.n_empleado)} ${esc(local.nombre)}')" onerror="this.outerHTML='<div class=\\'hik-no-thumb\\'>Error<br>foto</div>'">`
            : `<div class="hik-no-thumb">Sin<br>foto</div>`;

        const statusCls = local.estatus === 'ACTIVO' ? 'b-ok' : (local.estatus === 'BAJA' ? 'b-danger' : 'b-neutral');

        return `
            <div class="hik-person-cell">
                ${thumb}
                <div class="hik-person-info">
                    <div class="hik-person-name">${esc(local.nombre || '—')}</div>
                    <div class="hik-person-meta">
                        <a class="hik-emp-link" href="${esc(URL_EMPLEADO_BASE)}/${encodeURIComponent(local.n_empleado)}" target="_blank">#${esc(local.n_empleado)}</a>
                        <span class="hik-badge ${statusCls}">${esc(local.estatus)}</span>
                        ${local.sucursal ? `<span>${esc(local.sucursal)}</span>` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    function renderHikCell(hik) {
        if (!hik) {
            return `<span class="hik-empty-side">No existe en HikCentral</span>`;
        }

        const thumb = hik.tiene_foto && hik.foto_url
            ? `<img class="hik-thumb" loading="lazy" src="${esc(hik.foto_url)}" alt="Foto HikCentral" onclick="openLightbox('${esc(hik.foto_url)}', 'HikCentral — #${esc(hik.person_code)} ${esc(hik.person_name)}')" onerror="this.outerHTML='<div class=\\'hik-no-thumb\\'>Error<br>foto</div>'">`
            : `<div class="hik-no-thumb">Sin<br>foto</div>`;

        return `
            <div class="hik-person-cell">
                ${thumb}
                <div class="hik-person-info">
                    <div class="hik-person-name">${esc(hik.person_name || '—')}</div>
                    <div class="hik-person-meta">
                        <span class="text-mono" style="font-weight:700;">#${esc(hik.person_code || '—')}</span>
                        <span class="hik-badge b-neutral">${esc(hik.org_name || '—')}</span>
                    </div>
                </div>
            </div>
        `;
    }

    function renderDiffBadges(r) {
        const d = r.diffs || {};
        const badges = [];

        if (r.categoria === 'posible_coincidencia') {
            badges.push(`<span class="hik-badge b-purple">Número distinto (${esc(r.local?.n_empleado)} vs ${esc(r.hikcentral?.person_code)})</span>`);
        }
        if (d.codigo_formato_distinto && r.categoria !== 'posible_coincidencia') {
            badges.push(`<span class="hik-badge b-warn">Formato # (${esc(r.local?.n_empleado)} vs ${esc(r.hikcentral?.person_code)})</span>`);
        }
        if (d.nombre_diferente) {
            badges.push(`<span class="hik-badge b-warn">Nombre distinto</span>`);
        } else if (d.nombre_orden_distinto && r.categoria !== 'coinciden') {
            badges.push(`<span class="hik-badge b-neutral" title="Mismas palabras en distinto orden (Apellidos/Nombres)">Mismo nombre (otro orden)</span>`);
        }
        if (d.falta_foto_local) {
            badges.push(`<span class="hik-badge b-info">Falta foto en Local</span>`);
        }
        if (d.falta_foto_hikcentral) {
            badges.push(`<span class="hik-badge b-warn">Falta foto en HikCentral</span>`);
        }
        if (d.sin_foto_ambos) {
            badges.push(`<span class="hik-badge b-neutral">Sin foto en ambos</span>`);
        }
        if (d.baja_en_hikcentral) {
            badges.push(`<span class="hik-badge b-danger">BAJA en Local (sigue en HikCentral)</span>`);
        }
        if (d.duplicado_en_hikcentral) {
            badges.push(`<span class="hik-badge b-danger">Código duplicado en HikCentral</span>`);
        }
        if (r.categoria === 'solo_local') {
            badges.push(`<span class="hik-badge b-info">Falta alta en HikCentral</span>`);
        }
        if (r.categoria === 'solo_hikcentral' && !d.duplicado_en_hikcentral) {
            badges.push(`<span class="hik-badge b-danger">Sin registro en BD Local</span>`);
        }
        if (r.categoria === 'coinciden') {
            badges.push(`<span class="hik-badge b-ok">Coincide 100%</span>`);
            if (d.ambos_tienen_foto) {
                badges.push(`<span class="hik-badge b-neutral">Ambos con foto</span>`);
            }
        }

        return `<div class="hik-badges-wrap">${badges.join('')}</div>`;
    }

    function renderRow(r) {
        const canSync = Boolean(r.local);
        const btnLabel = r.categoria === 'solo_local' ? 'Dar de alta / Revisar' : 'Comparar / Sincronizar';

        return `
            <tr>
                <td>${renderLocalCell(r.local)}</td>
                <td>${renderHikCell(r.hikcentral)}</td>
                <td>${renderDiffBadges(r)}</td>
                <td style="text-align:right;">
                    ${canSync
                        ? `<button type="button" class="btn-row-sync" onclick="openSyncModal('${esc(r.row_id)}')">${btnLabel}</button>`
                        : `<span style="font-size:0.75rem; color:var(--text-muted);">Revisar alta en Empleados</span>`
                    }
                </td>
            </tr>
        `;
    }

    function openLightbox(url, caption) {
        document.getElementById('lightboxImg').src = url;
        document.getElementById('lightboxCaption').textContent = caption;
        document.getElementById('photoLightbox').classList.remove('hidden');
    }

    function openSyncModal(rowId) {
        const rec = allRecords.find(r => r.row_id === rowId);
        if (!rec) return;
        activeRecord = rec;

        const local = rec.local;
        const hik = rec.hikcentral;
        const d = rec.diffs || {};

        document.getElementById('syncModalFeedback').classList.add('hidden');
        document.getElementById('syncModalTitle').textContent =
            local ? `Conciliar Empleado #${local.n_empleado}` : `Persona HikCentral #${hik?.person_code}`;
        document.getElementById('syncModalSubtitle').textContent =
            hik ? 'Elige qué conservar: puedes sincronizar datos y foto de forma independiente.' : 'Este empleado existe en BD Local pero aún no está registrado en HikCentral.';

        // Lado BD Local
        document.getElementById('modalLocalCode').textContent = local ? `#${local.n_empleado}` : '—';
        document.getElementById('modalLocalName').textContent = local?.nombre || '—';
        document.getElementById('modalLocalMeta').textContent =
            local ? [local.sucursal, local.puesto].filter(Boolean).join(' · ') || '—' : '—';
        document.getElementById('modalLocalStatus').innerHTML = local
            ? `<span class="hik-badge ${local.estatus === 'ACTIVO' ? 'b-ok' : 'b-danger'}">${esc(local.estatus)}</span>`
            : '';

        const localImg = document.getElementById('modalLocalPhoto');
        const localNo = document.getElementById('modalLocalNoPhoto');
        if (local?.tiene_foto && local.foto_url) {
            localImg.src = local.foto_url;
            localImg.onclick = () => openLightbox(local.foto_url, `BD Local — #${local.n_empleado} ${local.nombre}`);
            localImg.classList.remove('hidden');
            localNo.classList.add('hidden');
        } else {
            localImg.classList.add('hidden');
            localNo.classList.remove('hidden');
        }

        // Lado HikCentral
        document.getElementById('modalHikId').textContent = hik ? `personId: ${hik.person_id}` : 'Sin registro';
        document.getElementById('modalHikCode').textContent = hik ? `#${hik.person_code}` : '—';
        document.getElementById('modalHikName').textContent = hik?.person_name || '—';
        document.getElementById('modalHikOrg').textContent = hik?.org_name || '—';

        const hikImg = document.getElementById('modalHikPhoto');
        const hikNo = document.getElementById('modalHikNoPhoto');
        if (hik?.tiene_foto && hik.foto_url) {
            hikImg.src = hik.foto_url;
            hikImg.onclick = () => openLightbox(hik.foto_url, `HikCentral — #${hik.person_code} ${hik.person_name}`);
            hikImg.classList.remove('hidden');
            hikNo.classList.add('hidden');
        } else {
            hikImg.classList.add('hidden');
            hikNo.classList.remove('hidden');
        }

        // Configurar panel HikCentral -> Local
        const panelToLocal = document.getElementById('panelToLocal');
        if (hik && local) {
            panelToLocal.style.opacity = '1';
            const chkNombre = document.getElementById('chkLocalNombre');
            const chkFoto = document.getElementById('chkLocalFoto');
            const lblFoto = document.getElementById('lblLocalFoto');

            chkNombre.disabled = false;
            chkNombre.checked = Boolean(d.nombre_diferente);
            document.getElementById('inpLocalNombre').value = hik.nombre_formato_local || hik.person_name || '';

            chkFoto.disabled = !hik.tiene_foto;
            chkFoto.checked = Boolean(d.falta_foto_local && hik.tiene_foto);
            lblFoto.classList.toggle('disabled', !hik.tiene_foto);

            document.getElementById('btnApplyToLocal').disabled = false;
            toggleLocalInputs();
        } else {
            panelToLocal.style.opacity = '0.45';
            document.getElementById('chkLocalNombre').checked = false;
            document.getElementById('chkLocalNombre').disabled = true;
            document.getElementById('chkLocalFoto').checked = false;
            document.getElementById('chkLocalFoto').disabled = true;
            document.getElementById('btnApplyToLocal').disabled = true;
            toggleLocalInputs();
        }

        // Configurar panel Local -> HikCentral
        const isCreate = !hik;
        document.getElementById('titleToHik').textContent = isCreate
            ? 'Dar de alta en HikCentral →'
            : 'Enviar de BD Local a HikCentral →';
        document.getElementById('descToHik').textContent = isCreate
            ? 'Crea este empleado en HikCentral con su número, nombre, organización y foto local.'
            : 'Actualiza el registro en HikCentral usando el número, nombre y/o foto de DRRHH.';
        document.getElementById('btnApplyToHik').textContent = isCreate
            ? 'Dar de alta en HikCentral'
            : 'Aplicar selección a HikCentral';

        const chkHikDatos = document.getElementById('chkHikDatos');
        const chkHikFoto = document.getElementById('chkHikFoto');
        const lblHikFoto = document.getElementById('lblHikFoto');

        chkHikDatos.checked = isCreate || Boolean(d.nombre_diferente || d.codigo_formato_distinto || d.numero_distinto);
        chkHikDatos.disabled = isCreate; // En alta siempre se envían los datos
        document.getElementById('inpHikCode').value = local?.n_empleado || '';
        document.getElementById('inpHikGiven').value = local?.sugerencia_given || '';
        document.getElementById('inpHikFamily').value = local?.sugerencia_family || '';

        const targetOrg = hik?.org_index_code || local?.sugerencia_org || '1';
        const orgSel = document.getElementById('inpHikOrg');
        if ([...orgSel.options].some(o => o.value === targetOrg)) {
            orgSel.value = targetOrg;
        }

        const localHasPhoto = Boolean(local?.tiene_foto);
        chkHikFoto.disabled = !localHasPhoto;
        chkHikFoto.checked = localHasPhoto && (isCreate || Boolean(d.falta_foto_hikcentral));
        lblHikFoto.classList.toggle('disabled', !localHasPhoto);
        document.getElementById('btnApplyToHik').disabled = !local;

        toggleHikInputs();
        document.getElementById('syncModal').classList.remove('hidden');
    }

    function closeSyncModal() {
        document.getElementById('syncModal').classList.add('hidden');
        activeRecord = null;
    }

    function toggleLocalInputs() {
        const checked = document.getElementById('chkLocalNombre').checked;
        document.getElementById('wrapLocalNombre').classList.toggle('hidden', !checked);
    }

    function toggleHikInputs() {
        const checked = document.getElementById('chkHikDatos').checked;
        document.getElementById('wrapHikDatos').classList.toggle('hidden', !checked);
    }

    function setModalFeedback(ok, msg) {
        const box = document.getElementById('syncModalFeedback');
        box.textContent = msg;
        box.className = 'hik-modal-feedback ' + (ok ? 'ok' : 'err');
        box.classList.remove('hidden');
    }

    async function submitToLocal() {
        if (!activeRecord?.local || !activeRecord?.hikcentral) return;

        const actualizarNombre = document.getElementById('chkLocalNombre').checked;
        const actualizarFoto = document.getElementById('chkLocalFoto').checked;
        if (!actualizarNombre && !actualizarFoto) {
            setModalFeedback(false, 'Marca al menos una opción (nombre o foto) para aplicar a BD Local.');
            return;
        }

        const btn = document.getElementById('btnApplyToLocal');
        btn.disabled = true;
        btn.textContent = 'Aplicando...';

        try {
            const resp = await fetch(URL_APLICAR_LOCAL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    n_empleado: activeRecord.local.n_empleado,
                    actualizar_nombre: actualizarNombre,
                    actualizar_foto: actualizarFoto,
                    nombre_nuevo: document.getElementById('inpLocalNombre').value,
                    person_id: activeRecord.hikcentral.person_id,
                    pic_uri: activeRecord.hikcentral.pic_uri,
                }),
            });

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo aplicar el cambio a BD Local.');
            }

            setModalFeedback(true, data.msg);
            showToast(data.msg);
            await loadComparison();
            setTimeout(() => closeSyncModal(), 700);
        } catch (err) {
            setModalFeedback(false, err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Aplicar selección a BD Local';
        }
    }

    async function submitToHikcentral() {
        if (!activeRecord?.local) return;

        const isCreate = !activeRecord.hikcentral;
        const actualizarDatos = isCreate ? true : document.getElementById('chkHikDatos').checked;
        const actualizarFoto = document.getElementById('chkHikFoto').checked;

        if (!isCreate && !actualizarDatos && !actualizarFoto) {
            setModalFeedback(false, 'Marca al menos una opción (datos o foto) para enviar a HikCentral.');
            return;
        }

        const btn = document.getElementById('btnApplyToHik');
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Enviando a HikCentral...';

        try {
            const resp = await fetch(URL_APLICAR_HIK, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    n_empleado: activeRecord.local.n_empleado,
                    modo: isCreate ? 'create' : 'update',
                    person_id: activeRecord.hikcentral?.person_id || null,
                    actualizar_datos: actualizarDatos,
                    actualizar_foto: actualizarFoto,
                    person_code: document.getElementById('inpHikCode').value,
                    person_given_name: document.getElementById('inpHikGiven').value,
                    person_family_name: document.getElementById('inpHikFamily').value,
                    org_index_code: document.getElementById('inpHikOrg').value,
                }),
            });

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo actualizar HikCentral.');
            }

            setModalFeedback(true, data.msg);
            showToast(data.msg);
            await loadComparison();
            setTimeout(() => closeSyncModal(), 700);
        } catch (err) {
            setModalFeedback(false, err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    function exportCurrentCsv() {
        const rows = getFilteredRecords();
        if (!rows.length) {
            showToast('No hay registros para exportar en esta vista.');
            return;
        }

        const headers = [
            'Categoria',
            'Local_N_Empleado',
            'Local_Nombre',
            'Local_Estatus',
            'Local_Sucursal',
            'Local_Tiene_Foto',
            'Hik_PersonId',
            'Hik_PersonCode',
            'Hik_PersonName',
            'Hik_Organizacion',
            'Hik_Tiene_Foto',
        ];

        const csvEscape = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const lines = [headers.join(',')];

        rows.forEach(r => {
            lines.push([
                r.categoria,
                r.local?.n_empleado ?? '',
                r.local?.nombre ?? '',
                r.local?.estatus ?? '',
                r.local?.sucursal ?? '',
                r.local ? (r.local.tiene_foto ? 'SI' : 'NO') : '',
                r.hikcentral?.person_id ?? '',
                r.hikcentral?.person_code ?? '',
                r.hikcentral?.person_name ?? '',
                r.hikcentral?.org_name ?? '',
                r.hikcentral ? (r.hikcentral.tiene_foto ? 'SI' : 'NO') : '',
            ].map(csvEscape).join(','));
        });

        const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `comparacion_hikcentral_${currentTab}_${new Date().toISOString().slice(0, 10)}.csv`;
        a.click();
        URL.revokeObjectURL(url);
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadComparison();
    });
</script>
@endpush

