@extends('layouts.app')

@section('title', 'Organigrama')
@section('page_title', 'Organigrama Corporativo')

@push('styles')
<style>
    .section-card {
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 1.75rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
    }

    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }
    .status-error { border: 1px solid var(--baja); color: var(--baja); background-color: rgba(220, 38, 38, 0.05); }
    .empty-state { padding: 3rem; text-align: center; color: var(--text-muted); }

    .hidden { display: none !important; }

    /* ----- Lienzo del mapa -----
       .tree-container es el MARCO: no se mueve, tiene alto fijo y esconde lo que se sale (sin barras de scroll).
       .tree-root es el ÁRBOL: se mueve y se escala con CSS transform (lo calcula el JS de "Mapa").
       transform no cambia el acomodo de nada, solo "dibuja" el árbol corrido/más grande: por eso es fluido */
    .tree-container {
        position: relative;          /* el árbol y los controles se acomodan respecto a este marco */
        width: 100%;
        height: calc(100vh - 260px); /* alto de la ventana menos encabezado y títulos */
        min-height: 450px;
        overflow: clip;              /* esconde lo que se sale y NO deja hacer scroll (ni por Tab ni por código) */
        background-color: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        cursor: grab;                /* manita abierta: "puedes arrastrar" */
        user-select: none;           /* que arrastrar no seleccione texto */
        touch-action: none;          /* en pantallas táctiles el dedo mueve el mapa, no la página */
    }
    .tree-container.arrastrando { cursor: grabbing; } /* manita cerrada mientras arrastras */
    .tree-container:fullscreen { height: 100vh; border-radius: 0; }

    .tree-root {
        position: absolute;          /* pegado a la esquina del marco: el JS lo mueve desde ahí */
        top: 0;
        left: 0;
        width: max-content;          /* que mida lo que mide el árbol (si no, se apretaría al ancho del marco) */
        padding: 2.5rem 3rem;
        text-align: center;
        transform-origin: 0 0;       /* el zoom crece desde la esquina; el JS compensa la posición */
    }

    /* Controles del mapa: dentro del marco pero FUERA del árbol, así no se mueven ni se escalan */
    .mapa-controles { position: absolute; top: 0.75rem; right: 0.75rem; z-index: 50; display: flex; align-items: center; gap: 0.35rem; padding: 0.35rem; border-radius: 10px; background-color: var(--bg-page); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); cursor: default; }
    .mapa-controles button { min-width: 2rem; height: 2rem; padding: 0 0.6rem; border-radius: 8px; border: 1px solid var(--border-color); background-color: var(--bg-card); color: var(--text-main); font-family: inherit; font-size: 0.8rem; font-weight: 600; cursor: pointer; }
    .mapa-controles button:hover { border-color: var(--primary); color: var(--primary); }
    #mapaZoomTexto { min-width: 3rem; text-align: center; font-size: 0.8rem; font-weight: 600; color: var(--text-muted); }

    /* Selector "Ir a departamento": esquina superior izquierda del marco, fuera del árbol (no se mueve) */
    .mapa-selector { position: absolute; top: 0.75rem; left: 0.75rem; z-index: 50; padding: 0.35rem; border-radius: 10px; background-color: var(--bg-page); border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); cursor: default; }
    .mapa-selector select { height: 2rem; min-width: 220px; padding: 0 0.6rem; border-radius: 8px; border: 1px solid var(--border-color); background-color: var(--bg-card); color: var(--text-main); font-family: inherit; font-size: 0.8rem; font-weight: 600; cursor: pointer; }
    .mapa-selector select:hover, .mapa-selector select:focus { border-color: var(--primary); outline: none; }

    /* Minimapa: miniatura REAL del árbol (misma forma, sin deformar) en una franja abajo del marco.
       Va fuera del árbol, así no se mueve. El dibujo es un <canvas>; el alto de la franja lo pone el JS
       (alto del árbol × escala). Encima va el rectángulo de "lo que ves" */
    .minimapa { position: absolute; left: 0.75rem; right: 0.75rem; bottom: 0.75rem; z-index: 50; height: 60px; border-radius: 10px; border: 1px solid var(--border-color); background-color: var(--bg-page); box-shadow: var(--shadow-sm); overflow: hidden; cursor: pointer; touch-action: none; }
    .minimapa canvas { position: absolute; inset: 0; width: 100%; height: 100%; }
    /* Rectángulo de "lo que ves": se arrastra para mover el mapa */
    .minimapa-vista { position: absolute; border: 2px solid var(--primary); border-radius: 4px; background-color: rgba(59, 130, 246, 0.15); cursor: grab; }
    .minimapa.arrastrando, .minimapa.arrastrando .minimapa-vista { cursor: grabbing; }

    /* CSS tree connector lines */
    .tree-branch {
        display: flex;
        justify-content: center;
        position: relative;
        padding-top: 24px;
        margin: 0;
        list-style: none;
    }

    /* Vertical line from parent */
    .tree-branch::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        width: 2px;
        height: 24px;
        background-color: var(--primary);
    }

    .tree-item {
        position: relative;
        padding: 24px 12px 0 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    /* GRUPO ASCENCIO va suelto arriba: sin la línea vertical que lo une a la barra de los departamentos.
       Solo la primera rama (hija directa del árbol); el hueco de 24px (padding-top) se queda como separación */
    #mapaOrganigrama > .tree-branch::before { display: none; }

    /* Horizontal connector lines */
    .tree-item::before, .tree-item::after {
        content: '';
        position: absolute;
        top: 0;
        right: 50%;
        width: 50%;
        height: 24px;
        border-top: 2px solid var(--primary);
    }
    .tree-item::after {
        right: auto;
        left: 50%;
        border-left: 2px solid var(--primary);
    }

    /* Remove connectors for single child */
    .tree-item:only-child::after, .tree-item:only-child::before { display: none; }
    .tree-item:only-child { padding-top: 0; }

    /* Remove connectors from edges */
    .tree-item:first-child::before, .tree-item:last-child::after { border: 0 none; }
    .tree-item:first-child::after { border-radius: 12px 0 0 0; }
    .tree-item:last-child::before {
        border-right: 2px solid var(--primary);
        border-radius: 0 12px 0 0;
    }

    /* Node Cards Styling */
    .tree-node {
        background-color: var(--bg-card);
        border: 2px solid var(--border-color);
        border-radius: 14px;
        padding: 0.85rem 1.25rem;
        box-shadow: var(--shadow-sm);
        text-align: center;
        min-width: 190px;
        max-width: 250px;
        transition: all 0.3s ease;
        z-index: 10;
        position: relative;
    }
    .tree-node:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--primary);
    }

    .node-root {
        background: linear-gradient(135deg, var(--primary), #1e40af);
        color: white;
        border: none;
        font-weight: 800;
        font-size: 1.05rem;
        padding: 1rem 2rem;
        border-radius: 16px;
        /* Centrado sobre TODO el árbol: es un bloque angosto (max-width) y sin esto se queda a la
           izquierda, lejos de la línea vertical que baja del centro (.tree-branch::before, left: 50%) */
        margin: 0 auto;
    }
    .node-root:hover { border-color: transparent; }

    .node-dept {
        border-color: var(--primary);
        background-color: var(--primary-light);
        color: var(--primary);
        font-weight: 700;
    }

    .node-subdept {
        border-color: var(--border-color);
        background-color: var(--bg-card);
        color: var(--text-main);
        text-align: left;
    }

    .node-title {
        font-weight: 700;
        font-size: 0.85rem;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        border-bottom: 1px solid var(--border-color);
        padding-bottom: 0.35rem;
        display: block;
        text-align: center;
    }

    .node-puesto-item {
        background-color: var(--bg-page);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        color: var(--text-muted);
        font-weight: 500;
        transition: all 0.2s ease;
    }
    .node-puesto-item:hover {
        background-color: var(--primary-light);
        color: var(--primary);
        border-color: var(--primary);
    }

    /* ----- Empleados por puesto (rama que se cuelga al dar clic en un puesto) ----- */
    /* El puesto ahora es <button>: nombre a la izquierda y contador a la derecha */
    .node-puesto-item { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; width: 100%; text-align: left; font-family: inherit; cursor: pointer; }
    .puesto-total { flex-shrink: 0; min-width: 1.5rem; padding: 0 0.3rem; border-radius: 999px; background-color: var(--bg-card); border: 1px solid var(--border-color); font-size: 0.7rem; font-weight: 700; text-align: center; }
    /* Puesto sin empleados activos: atenuado y sin "manita" (el clic no hace nada) */
    .node-puesto-item.sin-gente { opacity: 0.55; cursor: default; }
    .node-puesto-item.sin-gente:hover { background-color: var(--bg-page); color: var(--text-muted); border-color: var(--border-color); }
    /* Puesto cuya rama está abierta */
    .node-puesto-item.puesto-abierto { background-color: var(--primary); color: white; border-color: var(--primary); }
    .node-puesto-item.puesto-abierto .puesto-total { background-color: white; color: var(--primary); border-color: white; }

    /* Texto "Cargando…", error o "sin empleados" debajo del nodo del puesto */
    .rama-estado { margin-top: 0.5rem; font-size: 0.75rem; color: var(--text-muted); }

    /* Sucursales: son nodos NORMALES del árbol (ul.tree-branch > li.tree-item), así las líneas conectoras
       salen solas con el CSS de arriba. Más chicos que un subdepartamento para que 10+ sucursales quepan */
    .rama-sucursales > .tree-item { padding-left: 6px; padding-right: 6px; }
    .tree-node.nodo-sucursal { min-width: 0; padding: 0.45rem 0.75rem; display: flex; flex-direction: column; gap: 0.1rem; font-family: inherit; font-size: 0.75rem; font-weight: 700; color: var(--text-main); cursor: pointer; white-space: nowrap; }
    .nodo-sucursal small { font-size: 0.65rem; font-weight: 500; color: var(--text-muted); }
    /* Sucursal desplegada */
    .tree-node.nodo-sucursal.activa { background-color: var(--primary); border-color: var(--primary); color: white; }
    .nodo-sucursal.activa small { color: white; }

    /* Personas: columna VERTICAL que cuelga del nodo de arriba (puesto o sucursal). Crece hacia abajo,
       no a lo ancho. La línea es una sola raya vertical (::before) que pasa por detrás de las tarjetas:
       las tarjetas tienen fondo y z-index, así la raya solo se ve en los huecos entre una y otra */
    .lista-personas { position: relative; list-style: none; margin: 0; padding: 24px 0 0; display: flex; flex-direction: column; align-items: center; gap: 0.5rem; }
    .lista-personas::before { content: ''; position: absolute; top: 0; bottom: 0; left: 50%; width: 2px; margin-left: -1px; background-color: var(--primary); }

    /* Puestos: nodos del árbol EN FILA colgando del cuadro del subdepartamento (ul.tree-branch.rama-puestos).
       El botón conserva su diseño (nombre + contador); solo se le da ancho fijo para que la fila no crezca de más */
    .rama-puestos > .tree-item { padding-left: 5px; padding-right: 5px; }
    .rama-puestos .node-puesto-item { width: 150px; position: relative; z-index: 1; box-shadow: var(--shadow-sm); }
    /* Puesto con 0: aquí NO se usa transparencia (se verían las líneas a través); se atenúa con texto gris y borde punteado */
    .rama-puestos .node-puesto-item.sin-gente { opacity: 1; border-style: dashed; color: var(--text-muted); }

    .nodo-persona { position: relative; z-index: 1; width: 165px; display: flex; flex-direction: column; gap: 0.1rem; padding: 0.4rem 0.5rem; border-radius: 10px; border: 1px solid var(--border-color); background-color: var(--bg-card); color: var(--text-main); font-size: 0.72rem; font-weight: 600; line-height: 1.25; text-align: center; text-decoration: none; box-shadow: var(--shadow-sm); }
    .nodo-persona small { font-size: 0.65rem; font-weight: 500; color: var(--text-muted); }
    a.nodo-persona:hover { border-color: var(--primary); color: var(--primary); }

    /* Nodo del departamento: contenedor con dos botones (un <button> no puede ir dentro de otro):
       .dept-toggle muestra/oculta sus personas y .btn-agregar-persona abre el modal de alta.
       El relleno va en el BOTÓN y no en el div: así todo el recuadro responde al clic
       (si el relleno queda en el div, un clic en el borde cae fuera del botón y "no reacciona"). */
    .tree-node.node-dept { padding: 0; }
    .dept-toggle { display: block; width: 100%; background: none; border: none; padding: 0.85rem 1.25rem; color: inherit; font: inherit; cursor: pointer; }
    .mostrar-personas > .node-dept { background-color: var(--primary); color: white; }
    /* Fila del nodo depto: personas a la izquierda y el botón "+" pegado a su derecha.
       Oculta por defecto; se ve solo con el departamento abierto. Lleva el margen del recuadro
       (el div .node-dept ya no tiene relleno) */
    .dept-fila-personas { display: none; align-items: flex-start; gap: 0.5rem; padding: 0 1.25rem 0.6rem; }
    .mostrar-personas > .node-dept > .dept-fila-personas { display: flex; }
    .dept-fila-personas > .node-personas { margin-top: 0; }
    /* Botón "+": cuadrito del alto de una línea de texto, para alinearse con "Jefe: Nombre" */
    .btn-agregar-persona { flex-shrink: 0; width: 1.4rem; height: 1.4rem; padding: 0; border-radius: 6px; border: 1px dashed currentColor; background: transparent; color: inherit; font-family: inherit; font-size: 1rem; line-height: 1; font-weight: 600; cursor: pointer; }
    .btn-agregar-persona:hover { background-color: rgba(255, 255, 255, 0.15); }

    /* Nombre de la persona como enlace que abre el modal Editar (solo con permiso de Usuarios) */
    .persona-link { background: none; border: none; padding: 0; color: inherit; font: inherit; text-decoration: underline dotted; cursor: pointer; text-align: left; }
    .persona-link:hover { text-decoration: underline; }

    /* Personas a cargo: ocultas por defecto. Se ven solo dentro del departamento
       que tenga la clase .mostrar-personas (la pone el clic). Una clase en el contenedor
       y el CSS muestra todo lo que está adentro: jefes, encargados, gerentes y avisos. */
    .node-personas { display: none; margin-top: 0.5rem; flex-direction: column; gap: 0.2rem; font-size: 0.75rem; text-align: left; }
    .mostrar-personas .node-personas { display: flex; }
    .node-persona { line-height: 1.3; }
    .node-persona .rol { font-weight: 700; }
    .node-persona .sucursal { color: var(--text-muted); }
    /* Fila del nodo subdepto: personas a la izquierda (ocupan el ancho libre) y el "+" a la derecha.
       Oculta hasta abrir el departamento, igual que las personas */
    .sub-fila-personas { display: none; align-items: flex-start; gap: 0.5rem; margin-top: 0.5rem; }
    .mostrar-personas .sub-fila-personas { display: flex; }
    .sub-fila-personas > .node-personas { flex: 1; margin-top: 0; }
    /* Nodo fijo de Encargados/Gerentes sin Responsable (borde rojo punteado) */
    /* Título del subdepartamento como botón: se le quita el aspecto de botón del navegador y se
       conserva la línea inferior de .node-title. Todo el ancho del título responde al clic */
    .sub-toggle { width: 100%; background: none; border: none; border-bottom: 1px solid var(--border-color); color: inherit; font-family: inherit; cursor: pointer; }
    /* La "manita" en todo el cuadro: coincide con el borde azul que sale al pasar el puntero */
    .node-subdept { cursor: pointer; }
    /* Subdepartamento abierto por su propio clic: borde azul para saber cuál es */
    .tree-item.mostrar-personas > .node-subdept { border-color: var(--primary); }
    .node-sin-asignar { border-style: dashed; border-color: var(--baja); }
    .node-sin-asignar .node-title { color: var(--baja); }
    .sin-personas { font-style: italic; opacity: 0.85; }
    .ayuda-organigrama { color: var(--text-muted); font-size: 0.8rem; margin-top: 1rem; }

    /* ----- Solo pestaña Por jefe directo ----- */
    /* Aviso de empleados activos sin jefe asignado */
    .aviso-sin-jefe { border: 1px solid #d97706; color: #b45309; background-color: rgba(217, 119, 6, 0.06); border-radius: 12px; padding: 0.85rem 1rem; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.9rem; }
    /* Nombre del jefe con su columna de gente abierta */
    .persona-link.jefe-abierto { font-weight: 700; text-decoration: underline; }
</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="status-msg status-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="status-msg status-error">{{ session('error') }}</div>
    @endif
    {{-- Errores de validación al agregar una persona desde el modal --}}
    @if ($errors->any())
        <div class="status-msg status-error">
            <ul style="margin-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Pestañas: Por estructura (esta) / Por jefe directo --}}
    @include('organigrama._vistas')

    <div class="section-card" style="padding-bottom: 0.5rem;">
        <h2 style="font-size: 1.15rem; font-weight:600; margin-bottom:0.5rem;">{{ $modoJefes ? 'Organigrama por Jefe Directo' : 'Organigrama Corporativo de Puestos' }}</h2>
        <p style="color:var(--text-muted); font-size:0.875rem; margin-bottom:2rem;">
            @if($modoJefes)
                Personas a cargo según el jefe directo de cada empleado (datos laborales): el Jefe en su departamento;
                Encargado, Gerente y demás en el subdepartamento del puesto de su gente. Solo empleados activos.
            @else
                Estructura jerárquica organizacional del Grupo Ascencio.
            @endif
        </p>
        {{-- Por jefe directo: los empleados sin jefe no pueden salir en el árbol (el JOIN los deja fuera): solo se cuentan --}}
        @if($modoJefes && $sinJefe > 0)
            <div class="aviso-sin-jefe">
                ⚠ {{ $sinJefe }} {{ $sinJefe === 1 ? 'empleado activo no tiene' : 'empleados activos no tienen' }} jefe directo asignado.
                Se asigna en Empleados → Editar datos laborales.
            </div>
        @endif

        <div class="tree-container" id="lienzoOrganigrama">
            {{-- Controles del mapa: dentro del marco pero fuera del árbol (no se mueven con él) --}}
            <div class="mapa-controles">
                <button type="button" onclick="zoomBoton(1 / 1.2)" title="Alejar" aria-label="Alejar">−</button>
                <span id="mapaZoomTexto">100%</span>
                <button type="button" onclick="zoomBoton(1.2)" title="Acercar" aria-label="Acercar">+</button>
                <button type="button" onclick="centrarDepartamentoVisto()" title="Centrar el departamento que estás viendo">Departamento</button>
                <button type="button" onclick="centrarEn(document.querySelector('.node-root'))" title="Regresar a la vista inicial">Inicio</button>
                <button type="button" onclick="pantallaCompleta()" title="Pantalla completa" aria-label="Pantalla completa">⛶</button>
            </div>
            {{-- Selector "Ir a departamento": mismos departamentos y mismo orden que el árbol ($hierarchy).
                 Al elegir uno, irADepartamento() lleva el mapa a ese departamento --}}
            <div class="mapa-selector">
                <select id="selectorDepartamento" aria-label="Ir a departamento" onchange="irADepartamento(this)">
                    <option value="">Ir a departamento…</option>
                    @foreach(array_keys($hierarchy) as $dep)
                        <option value="{{ $dep }}">{{ $dep }}</option>
                    @endforeach
                </select>
            </div>
            {{-- Minimapa: el árbol completo en miniatura (dibujado con canvas por el JS "Minimapa")
                 y un rectángulo con la parte que se ve ahora --}}
            <div class="minimapa" id="minimapa">
                <canvas id="minimapaCanvas"></canvas>
                <div class="minimapa-vista" id="minimapaVista"></div>
            </div>
            <div class="tree-root" id="mapaOrganigrama">
                <!-- Root Node -->
                <div class="tree-node node-root">
                    <span>GRUPO ASCENCIO</span>
                </div>

                <!-- Department Branch -->
                <ul class="tree-branch">
                    @forelse($hierarchy as $dep => $subdeps)
                        @php
                            // Personas a cargo de este departamento (vienen del controlador; puede no haber)
                            $personasDep = $aCargo[$dep] ?? ['jefes' => [], 'subs' => [], 'sinAsignar' => []];
                        @endphp
                        @php
                            // En el cuadro del departamento solo van Jefes: el aviso "Sin personas a cargo" sale si NO tiene
                            // Jefe, aunque sus subdepartamentos sí tengan Encargados/Gerentes (antes se revisaba todo el
                            // departamento y el cuadro quedaba en blanco en ese caso)
                            $hayJefe = count($personasDep['jefes']) > 0;
                            // Alta de persona a cargo: solo con permiso de Usuarios y en departamentos reales
                            // En Por jefe directo no hay "+": ahí las personas salen de los empleados, no del modal de Usuarios
                            $puedeAgregar = !$modoJefes && $dep !== 'Sin departamento' && auth()->user()?->can('modules.usuarios');
                        @endphp
                        {{-- data-departamento: para reabrir este departamento al regresar de agregar a alguien --}}
                        <li class="tree-item" data-departamento="{{ $dep }}">
                            <div class="tree-node node-dept">
                                {{-- Muestra/oculta SUS personas a cargo (el árbol siempre está desplegado) --}}
                                <button type="button" class="dept-toggle" onclick="togglePersonas(this)">
                                    <span>{{ $dep }}</span>
                                </button>
                                {{-- Fila "personas + botón de agregar": van FUERA del botón de arriba porque cada nombre
                                     puede ser un botón (abre Editar) y un <button> no puede ir dentro de otro.
                                     Es una fila flex para que el "+" quede AL LADO del Jefe y no debajo --}}
                                <div class="dept-fila-personas">
                                    <div class="node-personas">
                                        {{-- Jefe: manda sobre todo el departamento, por eso va en este nodo --}}
                                        @foreach($personasDep['jefes'] as $p)
                                            @include('organigrama._persona', ['etiqueta' => 'Jefe'])
                                        @endforeach
                                        @unless($hayJefe)
                                            <span class="node-persona sin-personas">Sin personas a cargo</span>
                                        @endunless
                                    </div>
                                    @if($puedeAgregar)
                                        {{-- Solo el símbolo "+": el texto completo va en title (globito al pasar el mouse)
                                             y en aria-label (lo que leen los lectores de pantalla) --}}
                                        {{-- "+" del departamento: solo Jefe (el Jefe manda en TODO el departamento;
                                             Encargado y Gerente se agregan desde el "+" de su subdepartamento) --}}
                                        <button type="button" class="btn-agregar-persona" data-departamento="{{ $dep }}"
                                                title="Agregar Jefe"
                                                aria-label="Agregar Jefe en {{ $dep }}"
                                                onclick="abrirModalCrear(this.dataset.departamento, null, 'departamento')">+</button>
                                    @endif
                                </div>
                            </div>
                            <ul class="tree-branch">
                                @foreach($subdeps as $sub => $puestosList)
                                    @php
                                        $personasSub = $personasDep['subs'][$sub] ?? [];
                                        // "Sin subdepartamento" no es un subdepartamento real: ahí no se agrega a nadie
                                        // (un Encargado/Gerente sin subdepartamento no tendría dónde aparecer)
                                        $puedeAgregarSub = $puedeAgregar && $sub !== 'Sin subdepartamento';
                                    @endphp
                                    <li class="tree-item">
                                        {{-- Todo el cuadro responde al clic (clicSubdepartamento), no solo el título --}}
                                        <div class="tree-node node-subdept" onclick="clicSubdepartamento(event, this)">
                                            {{-- El título sigue siendo <button> (sin onclick propio: su clic sube al cuadro) para que
                                                 el subdepartamento se pueda abrir también con el teclado (Tab + Enter) --}}
                                            <button type="button" class="node-title sub-toggle">{{ $sub }}</button>
                                            {{-- Fila "personas + botón de agregar" (igual que en el nodo del departamento).
                                                 Se dibuja SIEMPRE: si no hay Encargado ni Gerente muestra el aviso
                                                 (antes, sin personas el cuadro quedaba en blanco) --}}
                                                <div class="sub-fila-personas">
                                                    {{-- Encargado y Gerente: mandan sobre su subdepartamento --}}
                                                    <div class="node-personas">
                                                        @php
                                                            // Por jefe directo: además de Encargado y Gerente puede haber otros roles
                                                            // (Admin, RH...) que son jefe directo de alguien; van después, en su orden
                                                            $rolesSub = $modoJefes
                                                                ? array_unique(array_merge(['Encargado', 'Gerente'], array_keys($personasSub)))
                                                                : ['Encargado', 'Gerente'];
                                                        @endphp
                                                        @foreach($rolesSub as $rol)
                                                            @foreach($personasSub[$rol] ?? [] as $p)
                                                                @include('organigrama._persona', ['etiqueta' => $rol])
                                                            @endforeach
                                                        @endforeach
                                                        @if(empty(array_filter($personasSub)))
                                                            <span class="node-persona sin-personas">Sin personas a cargo</span>
                                                        @endif
                                                    </div>
                                                    {{-- "+" del subdepartamento: solo Encargado o Gerente, con este subdepartamento FIJO
                                                         en el modal (no se puede cambiar ahí) --}}
                                                    @if($puedeAgregarSub)
                                                        <button type="button" class="btn-agregar-persona" data-departamento="{{ $dep }}"
                                                                data-subdepartamento="{{ $sub }}"
                                                                title="Agregar Encargado / Gerente"
                                                                aria-label="Agregar Encargado / Gerente en {{ $sub }}"
                                                                onclick="abrirModalCrear(this.dataset.departamento, this.dataset.subdepartamento, 'subdepartamento')">+</button>
                                                    @endif
                                                </div>
                                        </div>
                                        {{-- Puestos: ya NO van dentro del cuadro. Cuelgan debajo de él EN FILA, como nodos
                                             normales del árbol (ul.tree-branch > li.tree-item): las líneas salen solas --}}
                                        @if(count($puestosList))
                                            <ul class="tree-branch rama-puestos">
                                                @foreach($puestosList as $puesto)
                                                    {{-- Puesto = botón con su contador de empleados ACTIVOS. Clic: de este puesto cuelgan
                                                         sus sucursales y personas (clicPuesto pide la lista al servidor en ese momento).
                                                         Sin gente: no hace nada --}}
                                                    @php $totalPuesto = (int) ($conteoPuestos[$puesto->ID] ?? 0); @endphp
                                                    <li class="tree-item">
                                                        <button type="button" class="node-puesto-item {{ $totalPuesto === 0 ? 'sin-gente' : '' }}"
                                                                title="{{ $puesto->Descripcion ?: 'Sin descripción' }}"
                                                                data-puesto-id="{{ $puesto->ID }}"
                                                                data-puesto-nombre="{{ $puesto->Nombre_Puesto }}"
                                                                data-total="{{ $totalPuesto }}"
                                                                onclick="clicPuesto(this)">
                                                            <span class="puesto-nombre">{{ $puesto->Nombre_Puesto }}</span>
                                                            <span class="puesto-total">{{ $totalPuesto }}</span>
                                                        </button>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                                {{-- Nodo FIJO para Encargados/Gerentes sin Responsable: el título siempre se ve
                                     (aviso para RH) y los nombres solo con el clic, como en los demás nodos.
                                     No se oculta el <li> completo porque un <li> oculto sigue contando como
                                     :last-child y deja colgando la línea del nodo vecino. --}}
                                @if(count($personasDep['sinAsignar']))
                                    <li class="tree-item">
                                        <div class="tree-node node-subdept node-sin-asignar" onclick="clicSubdepartamento(event, this)">
                                            <button type="button" class="node-title sub-toggle">Sin subdepartamento asignado</button>
                                            <div class="node-personas">
                                                @foreach($personasDep['sinAsignar'] as $p)
                                                    @include('organigrama._persona', ['etiqueta' => $p->Rol])
                                                @endforeach
                                            </div>
                                        </div>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @empty
                        <li style="list-style: none;">
                            <p class="empty-state">No hay datos de estructura organizativa disponibles.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
        <p class="ayuda-organigrama">Arrastra para moverte · Ctrl + rueda para acercar o alejar · Clic en un departamento para ver a sus personas a cargo{{ $modoJefes ? ' · Clic en un nombre para ver a su gente' : '' }}.</p>
    </div>

    {{-- Modal "Agregar Usuario" compartido con Usuarios. Va FUERA del árbol: los nodos usan
         transform al pasar el mouse y eso rompería el position: fixed del modal. --}}
    @can('modules.usuarios')
        @include('usuarios._modal-crear', ['origen' => 'organigrama'])
        {{-- Editar depende del de Crear (CSS y funciones JS): siempre después --}}
        @include('usuarios._modal-editar', ['origen' => 'organigrama'])
    @endcan
@endsection

@php
    // URL del endpoint de empleados por puesto con el marcador __ID__ (el JS lo cambia por el ID real).
    // Se arma aquí y no dentro de la directiva json porque esa directiva separa su argumento por comas.
    $urlEmpleadosPuesto = route('organigrama.puestos.empleados', ['puesto' => '__ID__']);
@endphp
@push('scripts')
<script>
    // ================= Mapa: arrastrar, zoom y "lo que abres no se mueve" =================
    // Idea: el árbol (#mapaOrganigrama) NO usa scroll. Se dibuja corrido y escalado con
    //   transform: translate(posX, posY) scale(zoom)
    // y el JS solo cambia esos 3 números. El marco (#lienzoOrganigrama) se queda quieto.
    const lienzo = document.getElementById('lienzoOrganigrama');
    const mapa = document.getElementById('mapaOrganigrama');
    const textoZoom = document.getElementById('mapaZoomTexto');
    const ZOOM_MIN = 0.05;
    const ZOOM_MAX = 2;
    const MARGEN_ARRIBA = 90; // px del borde de arriba del marco al nodo que se centra (debajo del selector y los controles)
    const UMBRAL_ARRASTRE = 5; // px que hay que mover el mouse para que cuente como arrastre y no como clic
    let posX = 0;
    let posY = 0;
    let zoom = 1;

    // Pinta la posición y el zoom actuales
    function aplicarTransform() {
        mapa.style.transform = `translate(${posX}px, ${posY}px) scale(${zoom})`;
        textoZoom.textContent = Math.round(zoom * 100) + '%';
        actualizarVistaMinimapa(); // el rectángulo del minimapa sigue al mapa
    }

    // Zoom alrededor de un punto del marco (el del mouse o el centro): ese punto se queda quieto
    function zoomEn(nuevoZoom, puntoX, puntoY) {
        nuevoZoom = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, nuevoZoom));
        // Qué punto del árbol está debajo de (puntoX, puntoY) antes del zoom...
        const arbolX = (puntoX - posX) / zoom;
        const arbolY = (puntoY - posY) / zoom;
        zoom = nuevoZoom;
        // ...y se mueve el árbol para que ese mismo punto siga debajo después del zoom
        posX = puntoX - arbolX * zoom;
        posY = puntoY - arbolY * zoom;
        aplicarTransform();
    }

    // Botones + y −: zoom alrededor del centro del marco
    function zoomBoton(factor) {
        zoomEn(zoom * factor, lienzo.clientWidth / 2, lienzo.clientHeight / 2);
    }

    // Botón "Departamento": centra el departamento que estás viendo = el que está en medio del marco.
    // 1) Qué punto del árbol está en el centro del marco: (centro del marco − posX) / zoom
    // 2) Busca el departamento cuya columna (su <li>, con todas sus ramas) contiene ese punto;
    //    si el centro cae en un hueco entre columnas, el que tenga su centro más cerca
    // 3) Lo lleva arriba al centro al 100% con centrarEn(), igual que el selector
    function centrarDepartamentoVisto() {
        const centroX = (lienzo.clientWidth / 2 - posX) / zoom;
        const cajaMapa = mapa.getBoundingClientRect();
        let elegido = null;
        let menorDistancia = Infinity;
        mapa.querySelectorAll('li.tree-item[data-departamento]').forEach(li => {
            const c = cajaEnArbol(li, cajaMapa); // coordenadas del árbol (función del minimapa)
            const distancia = (centroX >= c.x && centroX <= c.x + c.ancho)
                ? 0                                          // el centro cae dentro de su columna
                : Math.abs(centroX - (c.x + c.ancho / 2));   // si no, qué tan lejos está su centro
            if (distancia < menorDistancia) {
                menorDistancia = distancia;
                elegido = li;
            }
        });
        if (elegido) centrarEn(elegido.querySelector('.node-dept'));
    }

    // Lleva un nodo al centro (a lo ancho) y a MARGEN_ARRIBA px de arriba del marco, con zoom 100%
    function centrarEn(elemento) {
        zoom = 1;
        posX = 0;
        posY = 0;
        aplicarTransform();
        const marco = lienzo.getBoundingClientRect();
        const caja = elemento.getBoundingClientRect();
        posX = lienzo.clientWidth / 2 - (caja.left - marco.left + caja.width / 2);
        posY = MARGEN_ARRIBA - (caja.top - marco.top);
        aplicarTransform();
    }

    // "Lo que abres no se mueve": mide dónde está el nodo, hace el cambio (abrir/cerrar algo),
    // vuelve a medir y corre el árbol lo mismo que se movió el nodo, pero al revés.
    // getBoundingClientRect() = posición en PANTALLA (ya con el transform aplicado)
    function mantenerFijo(elemento, cambio) {
        const antes = elemento.getBoundingClientRect();
        const resultado = cambio();
        if (elemento.isConnected) {
            const despues = elemento.getBoundingClientRect();
            posX += antes.left - despues.left;
            posY += antes.top - despues.top;
            aplicarTransform();
        }
        return resultado;
    }

    // ----- Arrastrar con el mouse (o el dedo): eventos pointer, sirven para los dos -----
    let arrastre = null;     // datos del arrastre en curso (null = no hay)
    let seArrastro = false;  // true si lo último fue un arrastre: el "clic" que manda el navegador al soltar se ignora

    lienzo.addEventListener('pointerdown', (e) => {
        // Solo botón izquierdo, y no en los controles ni en el minimapa (el minimapa tiene su propio arrastre)
        if (e.button !== 0 || e.target.closest('.mapa-controles, .minimapa, .mapa-selector')) return;
        arrastre = { inicioX: e.clientX, inicioY: e.clientY, posX, posY, moviendo: false, id: e.pointerId };
        seArrastro = false;
    });

    lienzo.addEventListener('pointermove', (e) => {
        if (!arrastre || e.pointerId !== arrastre.id) return;
        const dx = e.clientX - arrastre.inicioX;
        const dy = e.clientY - arrastre.inicioY;
        if (!arrastre.moviendo) {
            if (Math.hypot(dx, dy) < UMBRAL_ARRASTRE) return; // movimiento chiquito: todavía puede ser un clic
            arrastre.moviendo = true;
            lienzo.setPointerCapture(e.pointerId); // sigue recibiendo el movimiento aunque el mouse salga del marco
            lienzo.classList.add('arrastrando');
        }
        posX = arrastre.posX + dx;
        posY = arrastre.posY + dy;
        aplicarTransform();
    });

    function terminarArrastre() {
        if (!arrastre) return;
        if (arrastre.moviendo) {
            seArrastro = true;
            lienzo.classList.remove('arrastrando');
        }
        arrastre = null;
    }
    lienzo.addEventListener('pointerup', terminarArrastre);
    lienzo.addEventListener('pointercancel', terminarArrastre);

    // Al soltar después de arrastrar, el navegador manda un "click": se frena aquí (fase de CAPTURA,
    // antes de que llegue al botón) para no abrir un puesto o un enlace sin querer
    lienzo.addEventListener('click', (e) => {
        if (!seArrastro) return;
        e.stopPropagation();
        e.preventDefault();
        seArrastro = false;
    }, true);

    // Los enlaces (personas) se pueden "jalar" como archivo: se desactiva para que arrastren el mapa
    lienzo.addEventListener('dragstart', (e) => e.preventDefault());

    // ----- Rueda del mouse: sola = mover; con Ctrl = zoom donde está el mouse -----
    // passive: false es necesario para poder usar preventDefault (que la página no haga scroll ni zoom)
    lienzo.addEventListener('wheel', (e) => {
        e.preventDefault();
        if (e.ctrlKey) {
            const marco = lienzo.getBoundingClientRect();
            zoomEn(zoom * (e.deltaY < 0 ? 1.1 : 1 / 1.1), e.clientX - marco.left, e.clientY - marco.top);
        } else {
            posX -= e.deltaX; // Shift + rueda = horizontal
            posY -= e.deltaY;
            aplicarTransform();
        }
    }, { passive: false });

    // ----- Pantalla completa (solo el marco del mapa) -----
    function pantallaCompleta() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            lienzo.requestFullscreen();
        }
    }

    // Los modales (Agregar/Editar) están FUERA del marco: en pantalla completa no se verían.
    // Por eso, antes de abrirlos, se sale de pantalla completa
    document.addEventListener('click', (e) => {
        // (.persona-jefe = nombre en Por jefe directo: abre su gente DENTRO del mapa, no un modal → no sale)
        if (document.fullscreenElement && e.target.closest('.btn-agregar-persona, .persona-link:not(.persona-jefe)')) {
            document.exitFullscreen();
        }
    }, true);

    // ----- Selector "Ir a departamento" -----
    // Busca el <li> del departamento elegido (data-departamento) y lo lleva al centro con centrarEn().
    // Después el selector regresa a "Ir a departamento…": así se puede volver a elegir el mismo
    // (el evento change solo se dispara si el valor CAMBIA)
    function irADepartamento(selector) {
        const li = [...document.querySelectorAll('#mapaOrganigrama li.tree-item[data-departamento]')]
            .find(el => el.dataset.departamento === selector.value);
        if (li) centrarEn(li.querySelector('.node-dept'));
        selector.value = '';
        selector.blur(); // quita el foco para que las teclas/rueda no sigan cambiando el selector
    }

    // ================= Minimapa (miniatura real del árbol) =================
    // El árbol completo dibujado en chiquito, SIN deformar (misma escala a lo ancho y a lo alto), en una
    // franja abajo del marco. Cada nodo visible es un rectángulo pintado en un <canvas>: una "hoja de
    // dibujo" del navegador. Es ligero aunque sean cientos de nodos porque no crea elementos HTML.
    // "Coordenadas del árbol" = px del árbol SIN zoom ni movimiento (lo que mide de verdad).
    const minimapa = document.getElementById('minimapa');
    const minimapaCanvas = document.getElementById('minimapaCanvas');
    const minimapaVista = document.getElementById('minimapaVista');
    const MINIMAPA_ALTO_MIN = 40;   // px
    const MINIMAPA_ALTO_MAX = 160;  // px: si el árbol crece mucho hacia abajo, se reduce la escala
    // Escala y márgenes del dibujo (los calcula dibujarMinimapa y los usan la vista y el arrastre)
    let escalaMini = 1;
    let margenMiniX = 0;
    let margenMiniY = 0;
    let departamentosMini = []; // [{ nombre, inicio, fin }] para el globito con el nombre al pasar el mouse

    // Qué se dibuja y de qué color (en orden: lo de atrás primero)
    const TIPOS_MINIMAPA = [
        { selector: '.node-subdept',       color: '--text-muted', alfa: 0.55 },
        { selector: '.node-puesto-item',   color: '--text-muted', alfa: 0.35 },
        { selector: '.nodo-sucursal',      color: '--text-muted', alfa: 0.55 },
        { selector: '.nodo-persona',       color: '--text-main',  alfa: 0.35 },
        { selector: '.node-dept',          color: '--primary',    alfa: 1 },
        { selector: '.node-root',          color: '--primary',    alfa: 1 },
        // Lo abierto (puesto, sucursal) resaltado en azul
        { selector: '.puesto-abierto, .nodo-sucursal.activa', color: '--primary', alfa: 1 },
    ];

    // Posición de un elemento en coordenadas del árbol: (pantalla - dónde empieza el árbol) / zoom
    function cajaEnArbol(elemento, cajaMapa) {
        const c = elemento.getBoundingClientRect();
        return {
            x: (c.left - cajaMapa.left) / zoom,
            y: (c.top - cajaMapa.top) / zoom,
            ancho: c.width / zoom,
            alto: c.height / zoom,
        };
    }

    function dibujarMinimapa() {
        const anchoArbol = mapa.offsetWidth;
        const altoArbol = mapa.offsetHeight;
        const anchoMini = minimapa.clientWidth;

        // Escala para que el árbol quepa a lo ancho; si así quedaría muy alto, se reduce para no pasar del máximo
        escalaMini = Math.min(anchoMini / anchoArbol, MINIMAPA_ALTO_MAX / altoArbol);
        const altoMini = Math.max(MINIMAPA_ALTO_MIN, Math.round(altoArbol * escalaMini));
        minimapa.style.height = altoMini + 'px';
        // Si sobra espacio, el dibujo queda centrado
        margenMiniX = (anchoMini - anchoArbol * escalaMini) / 2;
        margenMiniY = (altoMini - altoArbol * escalaMini) / 2;

        // El canvas se dibuja a la resolución real de la pantalla (devicePixelRatio) para que no se vea borroso
        const ppp = window.devicePixelRatio || 1;
        minimapaCanvas.width = Math.round(anchoMini * ppp);
        minimapaCanvas.height = Math.round(altoMini * ppp);
        const lapiz = minimapaCanvas.getContext('2d');
        lapiz.setTransform(ppp, 0, 0, ppp, 0, 0);
        lapiz.clearRect(0, 0, anchoMini, altoMini);

        const cajaMapa = mapa.getBoundingClientRect();
        const estilos = getComputedStyle(document.documentElement);

        TIPOS_MINIMAPA.forEach(tipo => {
            lapiz.fillStyle = estilos.getPropertyValue(tipo.color).trim() || '#888';
            lapiz.globalAlpha = tipo.alfa;
            mapa.querySelectorAll(tipo.selector).forEach(nodo => {
                if (nodo.offsetParent === null) return; // oculto (display:none): no se dibuja
                const c = cajaEnArbol(nodo, cajaMapa);
                // Mínimo 1 px para que los nodos chiquitos no desaparezcan
                lapiz.fillRect(margenMiniX + c.x * escalaMini, margenMiniY + c.y * escalaMini,
                               Math.max(1, c.ancho * escalaMini), Math.max(1, c.alto * escalaMini));
            });
        });
        lapiz.globalAlpha = 1;

        // Rango horizontal de cada departamento (para mostrar su nombre al pasar el mouse)
        departamentosMini = [...mapa.querySelectorAll('li.tree-item[data-departamento]')].map(li => {
            const c = cajaEnArbol(li, cajaMapa);
            return { nombre: li.dataset.departamento, inicio: c.x, fin: c.x + c.ancho };
        });

        actualizarVistaMinimapa();
    }

    // Rectángulo de "lo que ves": la parte visible del árbol pasada a la escala del minimapa.
    // Visible = desde (-posX/zoom, -posY/zoom), del tamaño del marco / zoom
    function actualizarVistaMinimapa() {
        minimapaVista.style.left = (margenMiniX + (-posX / zoom) * escalaMini) + 'px';
        minimapaVista.style.top = (margenMiniY + (-posY / zoom) * escalaMini) + 'px';
        minimapaVista.style.width = (lienzo.clientWidth / zoom * escalaMini) + 'px';
        minimapaVista.style.height = (lienzo.clientHeight / zoom * escalaMini) + 'px';
    }

    // De un punto del minimapa (px de pantalla) a coordenadas del árbol
    function puntoMiniAArbol(clientX, clientY) {
        const caja = minimapa.getBoundingClientRect();
        return {
            x: (clientX - caja.left - margenMiniX) / escalaMini,
            y: (clientY - caja.top - margenMiniY) / escalaMini,
        };
    }

    // ResizeObserver: el navegador avisa cada vez que el árbol cambia de tamaño (abrir/cerrar
    // departamentos, puestos, sucursales). requestAnimationFrame junta varios avisos en un solo redibujo
    let redibujoPendiente = false;
    function pedirRedibujoMinimapa() {
        if (redibujoPendiente) return;
        redibujoPendiente = true;
        requestAnimationFrame(() => {
            redibujoPendiente = false;
            dibujarMinimapa();
        });
    }
    new ResizeObserver(pedirRedibujoMinimapa).observe(mapa);
    // Si cambia el tamaño del marco (ventana, pantalla completa), cambia la escala del minimapa
    new ResizeObserver(pedirRedibujoMinimapa).observe(lienzo);

    // ----- Clic y arrastre en el minimapa -----
    //   - Arrastrar (desde el rectángulo o desde cualquier punto): mueve el mapa en vivo, en las dos direcciones
    //   - Clic: centra la vista en ese punto
    let arrastreMini = null;

    minimapa.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        arrastreMini = { inicioX: e.clientX, inicioY: e.clientY, posX, posY, moviendo: false, id: e.pointerId };
    });

    minimapa.addEventListener('pointermove', (e) => {
        // Sin arrastre: solo se actualiza el globito con el nombre del departamento bajo el mouse
        if (!arrastreMini) {
            const x = puntoMiniAArbol(e.clientX, e.clientY).x;
            const dep = departamentosMini.find(d => x >= d.inicio && x < d.fin);
            minimapa.title = dep ? dep.nombre : '';
            return;
        }
        if (e.pointerId !== arrastreMini.id) return;
        const dx = e.clientX - arrastreMini.inicioX;
        const dy = e.clientY - arrastreMini.inicioY;
        if (!arrastreMini.moviendo) {
            if (Math.hypot(dx, dy) < UMBRAL_ARRASTRE) return;
            arrastreMini.moviendo = true;
            minimapa.setPointerCapture(e.pointerId);
            minimapa.classList.add('arrastrando');
        }
        // 1 px del minimapa = 1/escala px del árbol, y en pantalla × zoom. Signo menos: mover el
        // rectángulo a la derecha = ver más a la derecha = el árbol se corre a la izquierda
        posX = arrastreMini.posX - dx / escalaMini * zoom;
        posY = arrastreMini.posY - dy / escalaMini * zoom;
        aplicarTransform();
    });

    function terminarArrastreMini(e) {
        if (!arrastreMini) return;
        const fueClic = !arrastreMini.moviendo && e.type === 'pointerup';
        minimapa.classList.remove('arrastrando');
        arrastreMini = null;
        if (!fueClic) return;

        // Clic: el punto tocado queda al centro del marco
        const p = puntoMiniAArbol(e.clientX, e.clientY);
        posX = lienzo.clientWidth / 2 - p.x * zoom;
        posY = lienzo.clientHeight / 2 - p.y * zoom;
        aplicarTransform();
    }
    minimapa.addEventListener('pointerup', terminarArrastreMini);
    minimapa.addEventListener('pointercancel', terminarArrastreMini);

    // Al cargar: GRUPO ASCENCIO arriba al centro
    centrarEn(document.querySelector('.node-root'));

    // Muestra las personas a cargo del nodo clickeado y oculta las de los demás (solo uno a la vez).
    // Sirve para los dos niveles porque la clase .mostrar-personas se pone en el <li> MÁS CERCANO al botón:
    //   - clic en un departamento    -> su <li> contiene todo: Jefe + personas de todos sus subdepartamentos
    //   - clic en un subdepartamento -> su <li> solo contiene lo suyo: sus personas y su "+"
    // No consulta al servidor: todo ya viene en la página; el CSS muestra lo que esté dentro del <li> marcado.
    // Sin flecha: el nodo abierto se distingue por el color (depto azul, subdepto con borde azul).
    function togglePersonas(elemento) {
        const nodo = elemento.closest('li.tree-item'); // <li> del departamento o del subdepartamento
        const estabaVisible = nodo.classList.contains('mostrar-personas');

        // mantenerFijo: el cuadro que tocaste se queda en el mismo lugar de la pantalla aunque el árbol cambie de tamaño
        mantenerFijo(elemento, () => {
            document.querySelectorAll('.mostrar-personas').forEach(li => {
                li.classList.remove('mostrar-personas');
            });
            // Por jefe directo: al cambiar de cuadro se cierran las columnas de gente abiertas
            // (sus nombres se ocultan, la columna quedaría "huérfana"). En Por estructura no hay ninguna.
            document.querySelectorAll('.rama-jefe').forEach(lista => lista.remove());
            document.querySelectorAll('.jefe-abierto').forEach(b => b.classList.remove('jefe-abierto'));

            // Si ya estaba visible, el clic solo lo oculta
            if (!estabaVisible) {
                nodo.classList.add('mostrar-personas');
            }
        });
    }

    // Clic en cualquier parte del cuadro de un subdepartamento: muestra/oculta SOLO sus personas y su "+".
    // El clic en algo de adentro "sube" (burbujea) hasta el cuadro; por eso se revisa dónde cayó:
    // si fue en un nombre (abre Editar) o en el "+" (abre Agregar), ese botón hace lo suyo y aquí no se hace nada.
    function clicSubdepartamento(evento, cuadro) {
        // (también se ignoran los puestos: su clic abre la rama de empleados, ver clicPuesto)
        if (evento.target.closest('.persona-link, .btn-agregar-persona, .node-puesto-item')) return;
        togglePersonas(cuadro);
    }

    // ================= Por jefe directo: gente de un jefe =================
    // Clic en el nombre de un jefe (solo en la pestaña Por jefe directo): debajo de SU cuadro (depto o subdepto)
    // cuelga la columna de su gente, con la MISMA tarjeta y línea que la gente de un puesto (listaPersonas).
    // La lista ya viene en la página (data-empleados), no se pide al servidor.
    // Una columna a la vez por cuadro: otro nombre del mismo cuadro la cambia; el mismo nombre la cierra.
    function clicJefeDirecto(boton) {
        const cuadro = boton.closest('.tree-node');  // cuadro del departamento o del subdepartamento
        const li = cuadro.parentElement;               // su <li> del árbol
        mantenerFijo(boton, () => {
            const abierta = li.querySelector(':scope > .rama-jefe');
            const eraLaMisma = abierta && abierta.dataset.jefe === boton.dataset.jefe;
            if (abierta) {
                abierta.remove();
                cuadro.querySelectorAll('.jefe-abierto').forEach(b => b.classList.remove('jefe-abierto'));
            }
            if (eraLaMisma) return; // segundo clic en el mismo nombre: solo se cierra

            const lista = listaPersonas(JSON.parse(boton.dataset.empleados), true); // true: muestra el texto chico (puesto)
            lista.classList.add('rama-jefe');
            lista.dataset.jefe = boton.dataset.jefe;
            cuadro.after(lista); // justo debajo del cuadro, antes de sus subdepartamentos o puestos
            boton.classList.add('jefe-abierto');
        });
    }

    // ================= Empleados por puesto =================
    // Clic en un puesto: de ESE puesto cuelga una rama con sus empleados ACTIVOS, como niveles más del
    // mismo árbol: puesto -> sucursales -> personas (o puesto -> personas si son pocas).
    // La lista NO viene en la página (son cientos): se pide al servidor con fetch en ese momento.
    // Solo una rama abierta a la vez; otro clic en el mismo puesto la cierra.
    const urlEmpleadosPuesto = @json($urlEmpleadosPuesto); // trae el texto __ID__ donde va el ID del puesto
    const LIMITE_SIN_AGRUPAR = 15; // con más personas que esto, primero se muestran las sucursales

    // Quita la rama abierta (si hay) y desmarca su puesto
    function cerrarRamaPuesto() {
        document.querySelectorAll('.rama-puesto').forEach(rama => rama.remove());
        document.querySelectorAll('.puesto-abierto').forEach(b => b.classList.remove('puesto-abierto'));
    }

    // Crea un elemento con clase y texto. textContent escribe texto plano: sin riesgo de XSS
    function crearElemento(etiqueta, clase, texto) {
        const el = document.createElement(etiqueta);
        if (clase) el.className = clase;
        if (texto !== undefined) el.textContent = texto;
        return el;
    }

    async function clicPuesto(boton) {
        if (boton.dataset.total === '0') return; // puesto sin gente: no hace nada (ni cierra la rama abierta)

        const yaAbierto = boton.classList.contains('puesto-abierto');
        // Cada cambio del árbol va dentro de mantenerFijo(boton, ...): el puesto no se mueve de la pantalla
        mantenerFijo(boton, () => cerrarRamaPuesto());
        if (yaAbierto) return; // segundo clic en el mismo puesto = solo cerrar

        boton.classList.add('puesto-abierto');

        // La rama cuelga del <li> del PROPIO puesto (cada puesto es un nodo del árbol): puesto -> sucursales -> personas.
        // Todo lo que se agrega lleva la clase .rama-puesto para poder quitarlo con cerrarRamaPuesto()
        const itemPuesto = boton.closest('li.tree-item');
        const estado = crearElemento('div', 'rama-estado rama-puesto', 'Cargando…');
        mantenerFijo(boton, () => itemPuesto.appendChild(estado));

        try {
            const respuesta = await fetch(urlEmpleadosPuesto.replace('__ID__', boton.dataset.puestoId), {
                headers: { 'Accept': 'application/json' },
            });
            if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
            const datos = await respuesta.json();

            // Si mientras cargaba el usuario cerró esta rama o abrió otra, ya no se pinta nada
            if (!estado.isConnected) return;

            mantenerFijo(boton, () => {
                estado.remove();
                const rama = pintarEmpleados(datos.empleados);
                rama.classList.add('rama-puesto');
                itemPuesto.appendChild(rama);
            });
        } catch (error) {
            estado.textContent = 'No se pudo cargar la lista. Intenta de nuevo.';
        }
    }

    // Tarjeta de una persona: nombre (+ sucursal si se pide). Es enlace al detalle solo si el servidor
    // mandó url (el usuario tiene permiso del módulo Empleados); si no, es un recuadro sin enlace.
    function nodoPersona(empleado, conSucursal) {
        const nodo = crearElemento(empleado.url ? 'a' : 'div', 'nodo-persona');
        if (empleado.url) nodo.href = empleado.url;
        nodo.appendChild(crearElemento('span', '', empleado.nombre));
        if (conSucursal) nodo.appendChild(crearElemento('small', '', empleado.sucursal));
        return nodo;
    }

    // Columna vertical de personas que cuelga del nodo de arriba (ver CSS .lista-personas)
    function listaPersonas(empleados, conSucursal) {
        const lista = crearElemento('ul', 'lista-personas');
        empleados.forEach(e => {
            const li = crearElemento('li');
            li.appendChild(nodoPersona(e, conSucursal));
            lista.appendChild(li);
        });
        return lista;
    }

    // Arma lo que cuelga debajo del nodo del puesto y lo DEVUELVE (clicPuesto lo pega en su lugar)
    function pintarEmpleados(empleados) {
        if (empleados.length === 0) {
            return crearElemento('div', 'rama-estado', 'Sin empleados activos en este puesto.');
        }

        // Puesto chico: las personas cuelgan directo del puesto (con su sucursal, porque no hay nodo de sucursal)
        if (empleados.length <= LIMITE_SIN_AGRUPAR) {
            return listaPersonas(empleados, true);
        }

        // Puesto grande: un nodo por sucursal, como un nivel más del árbol
        const porSucursal = new Map();
        empleados.forEach(e => {
            if (!porSucursal.has(e.sucursal)) porSucursal.set(e.sucursal, []);
            porSucursal.get(e.sucursal).push(e);
        });

        const ramaSucursales = crearElemento('ul', 'tree-branch rama-sucursales');
        porSucursal.forEach((gente, sucursal) => {
            const li = crearElemento('li', 'tree-item');
            const nodo = crearElemento('button', 'tree-node nodo-sucursal');
            nodo.type = 'button';
            nodo.append(crearElemento('span', '', sucursal), crearElemento('small', '', gente.length + (gente.length === 1 ? ' persona' : ' personas')));

            // Clic: despliega/pliega SU gente. Cada sucursal es independiente (varias abiertas a la vez, como mapa).
            // Dentro de mantenerFijo: la sucursal que tocaste no se mueve de la pantalla
            nodo.addEventListener('click', () => {
                mantenerFijo(nodo, () => {
                    const abierta = li.querySelector(':scope > .lista-personas');
                    if (abierta) {
                        abierta.remove();
                        nodo.classList.remove('activa');
                        return;
                    }
                    nodo.classList.add('activa');
                    li.appendChild(listaPersonas(gente, false)); // la sucursal ya está en el nodo de arriba
                });
            });

            li.appendChild(nodo);
            ramaSucursales.appendChild(li);
        });

        return ramaSucursales;
    }

    // Al regresar de agregar a alguien (?abrir=DEPTO) se deja ese departamento abierto
    // para ver a la persona nueva en su lugar.
    (function () {
        const abrir = @json($abrir ?? '');
        if (!abrir) return;
        const li = [...document.querySelectorAll('li.tree-item[data-departamento]')]
            .find(el => el.dataset.departamento === abrir);
        if (li) {
            togglePersonas(li.querySelector('.dept-toggle'));
            centrarEn(li.querySelector('.node-dept')); // lleva ese departamento a la vista
        }
    })();
</script>
@endpush
