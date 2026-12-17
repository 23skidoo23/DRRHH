<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Recursos Humanos') - Grupo Ascencio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Variables globales - Paleta Azul/Blanco y Oscuro */
        :root {
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --bg-card-hover: #f1f5f9;
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --primary-light: #eff6ff;
            --primary-glow: rgba(29, 78, 216, 0.05);
            --border-color: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.05), 0 2px 4px -2px rgb(0 0 0 / 0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.02), 0 4px 6px -4px rgba(0,0,0,0.02);
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 78px;
            --topbar-height: 70px;
            --transition-speed: 0.25s;
            --activo: #16a34a;
            --baja: #dc2626;
            --pendiente: #d97706;
            color-scheme: light;

        }

        [data-theme="dark"] {
            --bg-page: #0b0f19;
            --bg-card: #151f32;
            --bg-card-hover: #1b2940;
            --primary: #3b82f6;
            --primary-hover: #60a5fa;
            --primary-light: #1e293b;
            --primary-glow: rgba(59, 130, 246, 0.1);
            --border-color: #223049;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.3);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.3), 0 2px 4px -2px rgb(0 0 0 / 0.3);
            --shadow-lg: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
            --activo: #4ade80;
            --baja: #f87171;
            --pendiente: #fbbf24;
            color-scheme: dark;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        /* ----- SIDEBAR ----- */
        aside {
            width: var(--sidebar-width);
            background-color: var(--bg-card);
            border-right: 1px solid var(--border-color);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            transition: width var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-sm);
        }

        .sidebar-header {
            height: var(--topbar-height);
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            border-bottom: 1px solid var(--border-color);
            overflow: hidden;
            white-space: nowrap;
            gap: 0.75rem;
        }

        .logo-box {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .logo-title {
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .logo-subtitle {
            font-size: 0.65rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .sidebar-menu {
            flex-grow: 1;
            padding: 1.25rem 0.75rem;
            overflow-y: auto;
            /* Reserva siempre el espacio de la barra de scroll: así los botones del menú, de Sistema
               y de Cerrar Sesión tienen el mismo ancho, haya barra o no */
            scrollbar-gutter: stable;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-main);
            font-size: 0.9rem;
            font-weight: 500;
            gap: 0.85rem;
            cursor: pointer;
            transition: all var(--transition-speed) ease;
            white-space: nowrap;
        }

        .menu-item svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            color: var(--text-muted);
            transition: color var(--transition-speed) ease;
        }

        .menu-item:hover {
            background-color: var(--bg-card-hover);
            color: var(--primary);
        }

        .menu-item:hover svg {
            color: var(--primary);
        }

        .menu-item.active {
            background-color: var(--primary-light);
            color: var(--primary);
            font-weight: 600;
        }

        .menu-item.active svg {
            color: var(--primary);
        }

        .menu-item.hidden-role {
            display: none !important;
        }

        .hidden {
            display: none !important;
        }

        .menu-item-soon {
            opacity: 0.65;
            position: relative;
        }
        .menu-item-soon-tag {
            font-size: 0.6rem;
            background-color: var(--primary-light);
            color: var(--primary);
            padding: 0.1rem 0.35rem;
            border-radius: 4px;
            font-weight: 700;
            margin-left: auto;
        }

        .sidebar-footer {
            padding: 1rem 0.75rem;
            border-top: 1px solid var(--border-color);
            /* Mismo hueco de barra que .sidebar-menu (scrollbar-gutter solo funciona con overflow distinto de visible) */
            overflow-y: hidden;
            scrollbar-gutter: stable;
        }

        /* Bloque "Sistema" (Configuración): independiente, entre el menú y Cerrar Sesión */
        .sidebar-sistema {
            padding: 1rem 0.75rem;
            border-top: 1px solid var(--border-color);
            /* Mismo hueco de barra que .sidebar-menu (scrollbar-gutter solo funciona con overflow distinto de visible) */
            overflow-y: hidden;
            scrollbar-gutter: stable;
        }

        /* Etiquetas de sección "Módulos" / "Sistema" (estilo tomado de Unidata) */
        .sidebar-section-label {
            display: block;
            font-size: 0.65rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.12em;
            padding: 0 0.5rem 0.5rem;
            white-space: nowrap;
        }

        /* Con el menú colapsado solo quedan los íconos */
        aside.collapsed .sidebar-section-label {
            display: none;
        }

        /* ----- SUBMENU ITEMS ----- */
        .menu-subitems {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            padding-left: 2.35rem;
            margin-top: 0.2rem;
            margin-bottom: 0.4rem;
            transition: all var(--transition-speed) ease;
        }

        aside.collapsed .menu-subitems {
            display: none !important;
        }

        .menu-subitem {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.45rem 0.75rem !important;
            font-size: 0.825rem !important;
            font-weight: 500;
            color: var(--text-muted) !important;
            border-radius: 8px !important;
        }

        .menu-subitem:hover {
            background-color: var(--bg-card-hover) !important;
            color: var(--primary) !important;
        }

        .menu-subitem.active {
            background-color: var(--primary-light) !important;
            color: var(--primary) !important;
            font-weight: 700 !important;
        }

        .subitem-bullet {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: var(--text-muted);
            transition: background-color var(--transition-speed) ease, box-shadow var(--transition-speed) ease;
        }

        .menu-subitem:hover .subitem-bullet {
            background-color: var(--primary);
        }

        .menu-subitem.active .subitem-bullet {
            background-color: var(--primary);
            box-shadow: 0 0 6px var(--primary);
        }

        /* ----- COLLAPSIBLE SIDEBAR MENU ----- */
        .menu-chevron {
            margin-left: auto;
            transition: transform var(--transition-speed) ease;
            color: var(--text-muted);
        }

        .menu-parent-toggle.active .menu-chevron {
            transform: rotate(180deg);
        }

        aside.collapsed .menu-chevron {
            display: none !important;
        }

        .menu-parent-toggle.parent-active {
            color: var(--primary) !important;
            font-weight: 600;
        }

        .menu-parent-toggle.parent-active svg.menu-icon {
            color: var(--primary) !important;
        }

        /* ----- COLLAPSED SIDEBAR ----- */
        aside.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        aside.collapsed .logo-text,
        aside.collapsed .menu-item span,
        aside.collapsed .menu-item-soon-tag {
            display: none;
        }

        aside.collapsed .sidebar-header {
            justify-content: center;
            padding: 0;
        }

        aside.collapsed .menu-item {
            justify-content: center;
            padding: 0.75rem 0;
        }

        /* ----- MAIN CONTENT SECTION ----- */
        .wrapper {
            margin-left: var(--sidebar-width);
            flex-grow: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
            min-width: 0;
        }

        .wrapper.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        /* ----- TOPBAR ----- */
        .topbar {
            height: var(--topbar-height);
            background-color: rgba(var(--bg-card), 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 90;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            box-shadow: var(--shadow-sm);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .collapse-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            transition: all var(--transition-speed) ease;
        }

        .collapse-btn:hover {
            background-color: var(--bg-card-hover);
            color: var(--primary);
        }

        .page-title {
            font-size: 1.15rem;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        /* Control Buttons */
        .top-btn {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-muted);
            box-shadow: var(--shadow-sm);
            position: relative;
        }

        .top-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .top-btn-dot {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 8px;
            height: 8px;
            background-color: var(--baja);
            border-radius: 50%;
            border: 2px solid var(--bg-card);
        }

        /* Profile Widget */
        .profile-widget {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-left: 1.25rem;
            border-left: 1px solid var(--border-color);
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--primary-light);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 700;
            font-size: 0.9rem;
        }

        .user-details {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .user-name {
            font-size: 0.875rem;
            font-weight: 600;
        }

        .user-role {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* ----- CONTENT ----- */
        main {
            flex-grow: 1;
            padding: 2rem;
            width: 100%;
            min-width: 0;
        }

        /* ----- MODAL NOTIFICACIONES ----- */
        .notif-modal {
            display: none;
            position: absolute;
            top: calc(var(--topbar-height) - 10px);
            right: 5rem;
            width: 320px;
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-lg);
            padding: 1rem;
            z-index: 150;
            animation: modalFadeIn 0.2s ease;
        }

        .notif-header {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .notif-body {
            max-height: 350px;
            overflow-y: auto;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* ----- MOBILE RESPONSIVENESS ----- */
        /* Fondo oscuro detrás del menú abierto en celular/tablet: al tocarlo se cierra el menú */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            z-index: 99; /* debajo del aside (100), encima del contenido */
        }

        /* Celular y tablet (hasta 1024px): el menú se oculta y se abre con la hamburguesa.
           Antes era 768px, y en tablet el menú fijo ocupaba un tercio de la pantalla */
        @media (max-width: 1024px) {
            aside {
                transform: translateX(-100%);
                transition: transform var(--transition-speed) ease;
            }
            aside.mobile-open ~ .sidebar-backdrop {
                display: block;
            }
            aside.mobile-open {
                transform: translateX(0);
                width: var(--sidebar-width);
            }
            .wrapper {
                margin-left: 0 !important;
            }
        }

        @media (max-width: 768px) {
            .wrapper {
                max-width: 100vw;
                overflow-x: hidden;
            }
            .topbar {
                padding: 0 0.85rem;
                gap: 0.5rem;
            }
            .topbar-title, .page-title {
                font-size: 1rem !important;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 55vw;
            }
            main {
                padding: 0.85rem;
            }
            .notif-modal {
                right: 0.75rem;
                left: 0.75rem;
                width: auto;
                max-height: 75vh;
                overflow-y: auto;
            }
            .profile-info {
                display: none;
            }
            .modal-overlay {
                padding: 0.65rem !important;
                align-items: flex-end !important;
            }
            .modal-content {
                max-width: 100% !important;
                width: 100% !important;
                max-height: 90vh;
                overflow-y: auto;
                border-radius: 16px !important;
            }
        }

        @media (max-width: 480px) {
            .topbar {
                padding: 0 0.75rem;
            }
            main {
                padding: 0.65rem;
            }
            .profile-widget {
                display: none;
            }
        }

        /* ----- PAGINACION LARAVEL ----- */
        .pagination-wrap nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1rem 0;
        }

        .pagination-wrap svg {
            width: 1.25rem !important;
            height: 1.25rem !important;
            display: inline-block;
            vertical-align: middle;
        }

        .pagination-wrap nav > div:first-child {
            display: flex;
            gap: 0.5rem;
        }

        .pagination-wrap nav > div:first-child a,
        .pagination-wrap nav > div:first-child span {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-main);
            font-size: 0.875rem;
            font-weight: 500;
            background-color: var(--bg-card);
        }

        .pagination-wrap nav > div:last-child {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .pagination-wrap nav > div:first-child {
                display: none !important;
            }
            .pagination-wrap nav > div:last-child {
                justify-content: space-between;
            }
        }

        .pagination-wrap .shadow-sm {
            box-shadow: none !important;
            display: inline-flex;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        .pagination-wrap a, 
        .pagination-wrap span[aria-disabled="true"] span, 
        .pagination-wrap span[aria-current="page"] span {
            padding: 0.5rem 1.1rem;
            background-color: var(--bg-card);
            border-right: 1px solid var(--border-color);
            color: var(--text-main);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
        }

        .pagination-wrap a:hover {
            background-color: var(--bg-card-hover);
            color: var(--primary);
        }

        .pagination-wrap span[aria-current="page"] span {
            background-color: var(--primary-light);
            color: var(--primary);
            font-weight: 600;
        }

        .pagination-wrap span[aria-disabled="true"] span {
            color: var(--text-muted);
            cursor: not-allowed;
            background-color: var(--bg-card);
        }

        .pagination-wrap .shadow-sm > *:last-child,
        .pagination-wrap .shadow-sm > *:last-child span {
            border-right: none !important;
        }

        /* ----- MODAL DE CONFIRMACION GLOBAL ----- */
        .confirm-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 300;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background-color: rgba(15, 23, 42, 0.5);
        }
        .confirm-overlay.abierto { display: flex; }

        .confirm-box {
            width: 100%;
            max-width: 420px;
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        .confirm-titulo { font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .confirm-msg { font-size: 0.95rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.5rem; }
        .confirm-acciones { display: flex; justify-content: flex-end; gap: 0.75rem; }

        .confirm-btn {
            padding: 0.6rem 1.1rem;
            border: 1px solid transparent;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
        }
        .confirm-btn-cancelar { background-color: var(--bg-page); border-color: var(--border-color); color: var(--text-main); }
        .confirm-btn-ok { background-color: var(--primary); color: white; }
        .confirm-btn-ok.confirm-btn-peligro { background-color: var(--baja); }

    </style>
    @stack('styles')
</head>
<body data-theme="light">

    <!-- BARRA LATERAL (SIDEBAR) -->
    <aside id="appSidebar">
        <div class="sidebar-header">
            <div class="logo-box">AS</div>
            <div class="logo-text">
                <span class="logo-title">Gpo Ascencio</span>
                <span class="logo-subtitle">Recursos Humanos</span>
            </div>
        </div>

        <nav class="sidebar-menu">
            {{-- Etiqueta de sección (mismo estilo que "Sistema"; se oculta con el menú colapsado) --}}
            <span class="sidebar-section-label">Módulos</span>

            <!-- 1. Dashboard / Menú Principal -->
            <a href="{{ url('/') }}" class="menu-item {{ Request::is('/') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="9"></rect>
                    <rect x="14" y="3" width="7" height="5"></rect>
                    <rect x="14" y="12" width="7" height="9"></rect>
                    <rect x="3" y="16" width="7" height="5"></rect>
                </svg>
                <span>Menú Principal</span>
            </a>

            <!-- 2. Empleados -->
            <a href="{{ route('empleados.index') }}" class="menu-item {{ Request::is('empleados*') ? 'active' : '' }}" data-perm="modules.empleados">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Empleados</span>
            </a>

            <!-- 3. Altas/Bajas IMSS -->
            <a href="{{ route('altas-imss.index') }}" class="menu-item {{ Request::is('altas-imss*') ? 'active' : '' }}" data-perm="modules.altas_imss">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <line x1="20" y1="8" x2="20" y2="14"></line>
                    <line x1="17" y1="11" x2="23" y2="11"></line>
                </svg>
                <span>Altas/Bajas IMSS</span>
            </a>

            <!-- 4. Razones Sociales -->
            <a href="{{ route('razones-sociales.index') }}" class="menu-item {{ Request::is('razones-sociales*') ? 'active' : '' }}" data-perm="modules.razones_sociales">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                    <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                </svg>
                <span>Razones Sociales</span>
            </a>

            <!-- 5. Puestos (Desplegable en Acordeón) -->
            <div class="menu-item-group" style="display: flex; flex-direction: column;">
                <a href="javascript:void(0)" class="menu-item menu-parent-toggle {{ Request::is('puestos*') || Request::is('organigrama*') || Request::is('ubicaciones*') ? 'active parent-active' : '' }}" onclick="toggleSidebarMenu(this)" data-perm="modules.puestos">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Puestos</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="menu-chevron">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </a>
                <div class="menu-subitems {{ Request::is('puestos*') || Request::is('organigrama*') || Request::is('ubicaciones*') ? '' : 'hidden' }}">
                    <a href="{{ route('puestos.index') }}" class="menu-item menu-subitem {{ Request::is('puestos') || (Request::is('puestos*') && !Request::is('puestos/*/edit') && !Request::is('puestos/crear')) ? 'active' : '' }}" data-perm="modules.puestos">
                        <span class="subitem-bullet"></span>
                        <span>Lista de Puestos</span>
                    </a>
                    <a href="{{ route('organigrama.index') }}" class="menu-item menu-subitem {{ Request::is('organigrama*') ? 'active' : '' }}" data-perm="modules.puestos">
                        <span class="subitem-bullet"></span>
                        <span>Organigrama</span>
                    </a>
                    {{-- "Responsables" oculto para todos (12-09, pedido del usuario). Su ruta también está
                         desactivada en routes/web.php: este enlace NO se puede regresar solo, porque
                         route('responsables.index') ya no existe y la página daría error --}}
                    <a href="{{ route('ubicaciones.index') }}" class="menu-item menu-subitem {{ Request::is('ubicaciones*') ? 'active' : '' }}" data-perm="modules.puestos">
                        <span class="subitem-bullet"></span>
                        <span>Ubicaciones</span>
                    </a>
                </div>
            </div>

            <!-- 6. Reportes -->
            <a href="{{ route('reportes.index') }}" class="menu-item {{ Request::is('reportes*') || Request::is('estimados*') ? 'active' : '' }}" data-perm="modules.reportes">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"></line>
                    <line x1="12" y1="20" x2="12" y2="4"></line>
                    <line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
                <span>Reportes</span>
            </a>

            <!-- 8. Historial -->
            <a href="{{ route('historial.index') }}" class="menu-item {{ Request::is('historial*') ? 'active' : '' }}" data-perm="modules.historial">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Historial</span>
            </a>

            <!-- 9. Inventario -->
            <a href="#inventario" class="menu-item menu-item-soon" data-perm="modules.inventario">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
                <span>Inventario</span>
                <span class="menu-item-soon-tag">Próx</span>
            </a>

            <!-- 10. Vacaciones -->
            <a href="{{ route('vacaciones.index') }}" class="menu-item {{ Request::is('vacaciones*') ? 'active' : '' }}" data-perm="modules.vacaciones">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                    <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"></path>
                </svg>
                <span>Vacaciones</span>
            </a>

            <!-- 11. Incapacidades -->
            <a href="{{ route('incapacidades.index') }}" class="menu-item {{ Request::is('incapacidades*') ? 'active' : '' }}" data-perm="modules.incapacidades">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                </svg>
                <span>Incapacidades</span>
            </a>

            <!-- 12. Diario -->
            <a href="{{ route('diario.index') }}" class="menu-item {{ Request::is('diario*') ? 'active' : '' }}" data-perm="modules.diario">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>Diario</span>
            </a>

            <!-- 12.5 Prenómina -->
            <a href="{{ route('prenomina.index') }}" class="menu-item {{ Request::is('prenomina*') ? 'active' : '' }}" data-perm="modules.prenomina">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                    <path d="M9 16l2 2 4-4"></path>
                </svg>
                <span>Prenómina</span>
            </a>

            <!-- 12.6 Incidencias y Asistencias -->
            <a href="{{ route('incidencias.index') }}" class="menu-item {{ Request::is('incidencias*') && !Request::is('incidencias/reportes*') ? 'active' : '' }}" data-perm="modules.incidencias">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 11l3 3L22 4"></path>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
                <span>Incidencias</span>
            </a>

            <!-- 12.7 Horas Extras -->
            <a href="{{ route('horas-extras.index') }}" class="menu-item {{ Request::is('horas-extras*') ? 'active' : '' }}" data-perm="modules.horas_extras">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <span>Horas Extras</span>
            </a>

            <!-- 13. Asistencias y Relojes (Desplegable en Acordeón) -->
            <div class="menu-item-group" style="display: flex; flex-direction: column;">
                <a href="javascript:void(0)" class="menu-item menu-parent-toggle {{ Request::is('incidencias/reportes*') || Request::is('checadores*') ? 'active parent-active' : '' }}" onclick="toggleSidebarMenu(this)" data-perm="modules.incidencias,modules.checadores">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                    <span>Asistencias y Relojes</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="menu-chevron">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </a>
                <div class="menu-subitems {{ Request::is('incidencias/reportes*') || Request::is('checadores*') ? '' : 'hidden' }}">
                    <a href="{{ route('incidencias.reportes') }}" class="menu-item menu-subitem {{ Request::is('incidencias/reportes*') ? 'active' : '' }}" data-perm="modules.incidencias">
                        <span class="subitem-bullet"></span>
                        <span>Reportes de Asistencia</span>
                    </a>
                    <a href="{{ route('checadores.hikcentral.index') }}" class="menu-item menu-subitem {{ Request::is('checadores-hikcentral*') ? 'active' : '' }}" data-perm="modules.checadores">
                        <span class="subitem-bullet"></span>
                        <span>Comparar con HikCentral</span>
                    </a>
                    <a href="{{ route('checadores.lector') }}" class="menu-item menu-subitem {{ Request::is('checadores-lector*') ? 'active' : '' }}" data-perm="modules.checadores">
                        <span class="subitem-bullet"></span>
                        <span>Consultas HikCentral</span>
                    </a>
                </div>
            </div>

            <!-- 15. Reclutamiento -->
            <a href="{{ route('reclutamiento.index') }}" class="menu-item {{ Request::is('reclutamiento*') ? 'active' : '' }}" data-perm="modules.reclutamiento">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    <path d="M11 8v6"></path>
                    <path d="M8 11h6"></path>
                </svg>
                <span>Reclutamiento</span>
            </a>
        </nav>

        <!-- BLOQUE SISTEMA: separado del menú y de Cerrar Sesión (mismo diseño que Unidata).
             Queda abajo porque .sidebar-menu tiene flex-grow: 1 y ocupa el espacio libre. -->
        {{-- @canany lo decide en el servidor: sin permiso de Usuarios ni de Roles el bloque (y su etiqueta) no se manda --}}
        @canany(['modules.usuarios', 'modules.roles'])
        <div class="sidebar-sistema">
            <span class="sidebar-section-label">Sistema</span>

            <!-- 16. Configuración (Desplegable en Acordeón): agrupa Usuarios y Roles y Permisos -->
            {{-- El JS también lo filtra por data-perm, igual que los demás módulos --}}
            <div class="menu-item-group" style="display: flex; flex-direction: column;">
                <a href="javascript:void(0)" class="menu-item menu-parent-toggle {{ Request::is('usuarios*') || Request::is('roles*') ? 'active parent-active' : '' }}" onclick="toggleSidebarMenu(this)" data-perm="modules.usuarios,modules.roles">
                    {{-- Ícono de engrane --}}
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                    <span>Configuración</span>
                    {{-- Flecha del acordeón (gira al abrir, igual que Puestos) --}}
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="menu-chevron">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </a>
                {{-- Abierto si estás en /usuarios o /roles; cerrado en cualquier otra página --}}
                <div class="menu-subitems {{ Request::is('usuarios*') || Request::is('roles*') ? '' : 'hidden' }}">
                    {{-- Cada hijo conserva su propio permiso --}}
                    <a href="{{ route('usuarios.index') }}" class="menu-item menu-subitem {{ Request::is('usuarios*') ? 'active' : '' }}" data-perm="modules.usuarios">
                        <span class="subitem-bullet"></span>
                        <span>Usuarios</span>
                    </a>
                    <a href="{{ route('roles.index') }}" class="menu-item menu-subitem {{ Request::is('roles*') ? 'active' : '' }}" data-perm="modules.roles">
                        <span class="subitem-bullet"></span>
                        <span>Roles y Permisos</span>
                    </a>
                </div>
            </div>
        </div>
        @endcanany

        <div class="sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="menu-item" style="color: var(--baja); border: none; width: 100%; background: none; cursor: pointer; font-family: inherit;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--baja)">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Cerrar Sesión</span>
                </button>
            </form>
        </div>
    </aside>
    {{-- Fondo oscuro del menú en celular/tablet (se muestra con CSS cuando el aside tiene .mobile-open) --}}
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- WRAPPER DE CONTENIDO -->
    <div class="wrapper" id="appWrapper">
        
        <!-- BARRA SUPERIOR (TOPBAR) -->
        <div class="topbar">
            <div class="topbar-left">
                <!-- Botón colapsar -->
                <button class="collapse-btn" id="sidebarCollapseBtn" title="Contraer/Expandir Menú">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div class="page-title">@yield('page_title', 'Administración')</div>
            </div>

            <div class="topbar-right">
                <!-- Notificaciones flotantes -->
                <button class="top-btn" id="notifBtn" title="Notificaciones / Cumpleaños">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span class="top-btn-dot"></span>
                </button>

                <!-- Modal Flotante de Notificaciones (Simuladas) -->
                <div class="notif-modal" id="notifModal">
                    <div class="notif-header">Eventos de Hoy</div>
                    <div class="notif-body" id="notifBody">
                        Cargando eventos...
                    </div>
                </div>

                <!-- Botón de Tema (Modo Oscuro) -->
                <button class="top-btn" id="appThemeToggle" title="Cambiar Tema">
                    <svg id="appSunIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: block;">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg id="appMoonIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>

                <!-- Perfil Widget -->
                @php
                    $usuarioActual = auth()->user();
                @endphp
                <div class="profile-widget">
                    <div class="avatar" id="avatarLetter">{{ $usuarioActual ? mb_substr($usuarioActual->Nombre, 0, 1) : '?' }}</div>
                    <div class="user-details">
                        <span class="user-name" id="userNameLabel">{{ $usuarioActual->Nombre ?? '' }}</span>
                        <span class="user-role" id="userRoleLabel">{{ $usuarioActual?->roleModel?->description ?? ($usuarioActual->Rol ?? '') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONTENIDO PRINCIPAL -->
        <main>
            @yield('content')
        </main>
    </div>

    <!-- Scripts globales de interactividad de la plantilla -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('appSidebar');
            const wrapper = document.getElementById('appWrapper');
            const collapseBtn = document.getElementById('sidebarCollapseBtn');
            const themeToggle = document.getElementById('appThemeToggle');
            const sunIcon = document.getElementById('appSunIcon');
            const moonIcon = document.getElementById('appMoonIcon');
            const menuItems = document.querySelectorAll('.menu-item');
            
            const notifBtn = document.getElementById('notifBtn');
            const notifModal = document.getElementById('notifModal');
            const notifBody = document.getElementById('notifBody');

            // 1. Control de Colapso del Sidebar
            function toggleSidebar() {
                const isCollapsed = sidebar.classList.toggle('collapsed');
                wrapper.classList.toggle('expanded', isCollapsed);
                localStorage.setItem('sidebar-collapsed', isCollapsed ? 'true' : 'false');
            }

            // Debe coincidir con el @media (max-width: 1024px) del CSS
            const ANCHO_MOVIL = 1024;

            collapseBtn.addEventListener('click', () => {
                // En celular/tablet actúa como menú hamburguesa
                if (window.innerWidth <= ANCHO_MOVIL) {
                    sidebar.classList.toggle('mobile-open');
                } else {
                    toggleSidebar();
                }
            });

            // Tocar el fondo oscuro cierra el menú
            document.getElementById('sidebarBackdrop').addEventListener('click', () => {
                sidebar.classList.remove('mobile-open');
            });

            // Recuperar estado colapsado (solo en pantallas grandes)
            if (localStorage.getItem('sidebar-collapsed') === 'true' && window.innerWidth > ANCHO_MOVIL) {
                sidebar.classList.add('collapsed');
                wrapper.classList.add('expanded');
            }

            // 2. Filtrado del menú por los permisos del rol (tabla roles, se editan en /roles)
            // data-perm puede llevar varios permisos separados por coma: basta con tener uno. Sin data-perm lo ve cualquier usuario logueado
            const permisosUsuario = @json($usuarioActual?->roleModel?->permisosActivos() ?? []);

            function filterMenuByPerm() {
                menuItems.forEach(item => {
                    const requeridos = item.getAttribute('data-perm')?.split(',') || [];
                    const visible = requeridos.length === 0 || requeridos.some(p => permisosUsuario.includes(p));
                    item.classList.toggle('hidden-role', !visible);
                });
            }

            filterMenuByPerm();

            // 3. Control de Modo Oscuro
            function setTheme(theme) {
                document.documentElement.setAttribute('data-theme', theme);
                localStorage.setItem('theme', theme);
                sunIcon.style.display = theme === 'dark' ? 'none' : 'block';
                moonIcon.style.display = theme === 'dark' ? 'block' : 'none';
                
                // Disparar evento personalizado
                const event = new CustomEvent('themeChanged', { detail: { theme: theme } });
                document.dispatchEvent(event);
            }

            themeToggle.addEventListener('click', () => {
                const currentTheme = document.documentElement.getAttribute('data-theme');
                setTheme(currentTheme === 'dark' ? 'light' : 'dark');
            });

            // Cargar tema guardado o por defecto de sistema
            const savedTheme = localStorage.getItem('theme');
            const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            setTheme(savedTheme || (systemPrefersDark ? 'dark' : 'light'));

            // 4. Modal de Notificaciones (Dinámicas de DB)
            notifBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isVisible = notifModal.style.display === 'block';
                notifModal.style.display = isVisible ? 'none' : 'block';
                
                if (!isVisible) {
                    fetchNotifReal();
                }
            });

            document.addEventListener('click', (e) => {
                if (!notifModal.contains(e.target) && e.target !== notifBtn) {
                    notifModal.style.display = 'none';
                }
            });

            function fetchNotifReal() {
                notifBody.innerHTML = '<div style="padding: 1.5rem 0; text-align: center; color: var(--text-muted);">Buscando alertas de hoy...</div>';
                
                fetch('/notificaciones')
                    .then(res => res.json())
                    .then(data => {
                        const dot = document.querySelector('.top-btn-dot');
                        if (dot) {
                            dot.style.display = data.total > 0 ? 'block' : 'none';
                        }

                        if (data.total === 0) {
                            notifBody.innerHTML = `
                                <div style="text-align: center; padding: 2rem 0; color: var(--text-muted);">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.5rem; opacity: 0.5; color: var(--text-muted);">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                    </svg>
                                    <div>¡Todo al día!</div>
                                    <div style="font-size: 0.75rem; margin-top: 0.25rem;">Sin cumpleaños ni contratos venciendo.</div>
                                </div>
                            `;
                            return;
                        }

                        let html = '<div style="display: flex; flex-direction: column; gap: 0.85rem; padding: 0.25rem 0;">';

                        // Alertas de Prenómina (Correcciones y Listas para Nóminas)
                        if (data.prenominaAlertas && data.prenominaAlertas.length > 0) {
                            html += `
                                <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                                    <div style="font-weight: 600; color: #1d4ed8; font-size: 0.8rem; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.15rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                        Alertas de Prenómina
                                    </div>
                                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                            `;
                            data.prenominaAlertas.forEach(a => {
                                const isCorr = a.tipo === 'CORRECCION';
                                const tagBg = isCorr ? 'rgba(239,68,68,0.12)' : 'rgba(29,78,216,0.12)';
                                const tagColor = isCorr ? '#dc2626' : '#1d4ed8';
                                const tagTxt = isCorr ? 'Corrección' : 'Lista Nóminas';
                                html += `
                                    <a href="${a.url}" style="color: var(--text-main); text-decoration: none; display: flex; flex-direction: column; gap: 0.2rem; padding: 0.5rem 0.6rem; border-radius: 8px; background-color: var(--bg-page); border: 1px solid var(--border-color); transition: all 0.2s ease;">
                                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; font-weight: 600; align-items: center; gap: 0.4rem;">
                                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${a.titulo}</span>
                                            <span style="font-size: 0.64rem; color: ${tagColor}; font-weight: 700; background-color: ${tagBg}; padding: 1px 6px; border-radius: 4px; flex-shrink: 0;">${tagTxt}</span>
                                        </div>
                                        <div style="font-size: 0.67rem; color: var(--text-muted);">${a.sub}</div>
                                    </a>
                                `;
                            });
                            html += `
                                    </div>
                                </div>
                            `;
                        }

                        // Cumpleaños
                        if (data.cumpleanos && data.cumpleanos.length > 0) {
                            const hasPn = data.prenominaAlertas && data.prenominaAlertas.length > 0;
                            const borderTopPn = hasPn ? 'border-top: 1px solid var(--border-color); padding-top: 0.75rem; margin-top: 0.25rem;' : '';
                            html += `
                                <div style="display: flex; flex-direction: column; gap: 0.4rem; ${borderTopPn}">
                                    <div style="font-weight: 600; color: #db2777; font-size: 0.8rem; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.15rem;">
                                        🎂 ¡Cumpleaños de Hoy!
                                    </div>
                                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                            `;
                            data.cumpleanos.forEach(emp => {
                                html += `
                                    <a href="/empleados/${emp.N_Empleado}" style="color: var(--text-main); text-decoration: none; display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem; padding: 0.5rem 0.6rem; border-radius: 8px; background-color: var(--bg-page); border: 1px solid var(--border-color); transition: all 0.2s ease;">
                                        <span style="font-weight: 500;">${emp.Nombre_Completo}</span>
                                        <span style="font-size: 0.7rem; color: #db2777; font-weight: 600; background-color: rgba(236,72,153,0.1); padding: 1px 6px; border-radius: 4px;">#${emp.N_Empleado}</span>
                                    </a>
                                `;
                            });
                            html += `
                                    </div>
                                </div>
                            `;
                        }

                        // Contratos por Vencer
                        if (data.contratosVencer && data.contratosVencer.length > 0) {
                            const hasBday = data.cumpleanos && data.cumpleanos.length > 0;
                            const borderTop = hasBday ? 'border-top: 1px solid var(--border-color); padding-top: 0.75rem; margin-top: 0.25rem;' : '';
                            html += `
                                <div style="display: flex; flex-direction: column; gap: 0.4rem; ${borderTop}">
                                    <div style="font-weight: 600; color: #d97706; font-size: 0.8rem; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.15rem;">
                                        📅 Vencimiento de Contratos
                                    </div>
                                    <div style="font-size: 0.7rem; color: var(--text-muted); margin-bottom: 0.15rem;">Próximos 15 días:</div>
                                    <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                            `;
                            data.contratosVencer.forEach(c => {
                                const parts = c.F_Vence.split('-');
                                const fVenceFormateada = parts.length === 3 ? `${parts[2]}/${parts[1]}` : c.F_Vence;
                                html += `
                                    <a href="/empleados/${c.N_Empleado}" style="color: var(--text-main); text-decoration: none; display: flex; flex-direction: column; gap: 0.2rem; padding: 0.5rem 0.6rem; border-radius: 8px; background-color: var(--bg-page); border: 1px solid var(--border-color); transition: all 0.2s ease;">
                                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; font-weight: 500; align-items: center;">
                                            <span>${c.personal?.Nombre_Completo || 'Empleado'}</span>
                                            <span style="font-size: 0.65rem; color: #d97706; font-weight: 600; background-color: rgba(245,158,11,0.1); padding: 1px 6px; border-radius: 4px;">${fVenceFormateada}</span>
                                        </div>
                                        <div style="font-size: 0.65rem; color: var(--text-muted);">${c.Tipo_de_Contrato}</div>
                                    </a>
                                `;
                            });
                            html += `
                                    </div>
                                </div>
                            `;
                        }

                        html += '</div>';
                        notifBody.innerHTML = html;
                    })
                    .catch(err => {
                        console.error('Error fetching notifications:', err);
                        notifBody.innerHTML = '<div style="padding: 1.5rem 0; color: var(--text-muted); text-align: center; font-size: 0.75rem;">Error al cargar alertas.</div>';
                    });
            }

            // Consultar inicialmente para pintar el indicador dot
            fetch('/notificaciones')
                .then(res => res.json())
                .then(data => {
                    const dot = document.querySelector('.top-btn-dot');
                    if (dot) {
                        dot.style.display = data.total > 0 ? 'block' : 'none';
                    }
                }).catch(e => console.error(e));
        });

        // Control de Sub-Menús del Sidebar
        window.toggleSidebarMenu = function(element) {
            const sidebar = document.getElementById('appSidebar');
            const wrapper = document.getElementById('appWrapper');
            
            if (sidebar.classList.contains('collapsed')) {
                sidebar.classList.remove('collapsed');
                wrapper.classList.remove('expanded');
                localStorage.setItem('sidebar-collapsed', 'false');
            }
            
            element.classList.toggle('active');
            const subitems = element.nextElementSibling;
            if (subitems) {
                subitems.classList.toggle('hidden');
            }
        }

        // Modal de confirmación global: cualquier <form data-confirm="mensaje"> lo usa en lugar del confirm() nativo
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form.dataset.confirm || form.dataset.confirmado === '1') return;

            e.preventDefault();
            const btnOk = document.getElementById('confirmModalOk');
            document.getElementById('confirmModalMsg').textContent = form.dataset.confirm;
            btnOk.textContent = form.dataset.confirmOk || 'Aceptar';
            btnOk.classList.toggle('confirm-btn-peligro', form.hasAttribute('data-confirm-peligro'));
            document.getElementById('confirmModal').classList.add('abierto');
            btnOk.focus();

            btnOk.onclick = function () {
                cerrarConfirmModal();
                form.dataset.confirmado = '1';
                form.requestSubmit(e.submitter);
            };
        });

        window.cerrarConfirmModal = function () {
            document.getElementById('confirmModal').classList.remove('abierto');
        };

        document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarConfirmModal(); });

    </script>
    <!-- Modal de confirmación global (lo abre cualquier <form data-confirm="...">) -->
    <div class="confirm-overlay" id="confirmModal" onclick="if (event.target === this) cerrarConfirmModal()">
        <div class="confirm-box" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitulo">
            <h3 class="confirm-titulo" id="confirmModalTitulo">Confirmar acción</h3>
            <p class="confirm-msg" id="confirmModalMsg"></p>
            <div class="confirm-acciones">
                <button type="button" class="confirm-btn confirm-btn-cancelar" onclick="cerrarConfirmModal()">Cancelar</button>
                <button type="button" class="confirm-btn confirm-btn-ok" id="confirmModalOk">Aceptar</button>
            </div>
        </div>
    </div>
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

    {{-- ===== Alcance por tipo de pago (12-15) =====
         Misma regla que Usuario::avisoParaTipoPago(), aquí para AVISAR y DETENER en pantalla antes de enviar.
         El servidor revisa lo mismo (403), así que esto es solo para avisar a tiempo; no es la seguridad. --}}
    <style>
        .badge-tipo-pago { display: inline-block; min-width: 1.2rem; padding: 0 0.3rem; border-radius: 4px; font-size: 0.65rem; font-weight: 700; text-align: center; line-height: 1.1rem; }
        .badge-tipo-pago.tp-quincenal { background-color: rgba(59, 130, 246, 0.15); color: #3b82f6; }
        .badge-tipo-pago.tp-semanal { background-color: rgba(168, 85, 247, 0.15); color: #a855f7; }
        .badge-tipo-pago.tp-sin { background-color: rgba(148, 163, 184, 0.15); color: var(--text-muted); }
    </style>
    <script>
        // Tipos que puede gestionar el usuario de la sesión, p. ej. ["Quincenal"] (permisos del rol en /roles)
        window.TIPOS_PAGO_PERMITIDOS = @json(auth()->user()?->tiposPagoPermitidos() ?? []);

        // null = puede; texto = aviso. tipo: 'Quincenal' | 'Semanal' | '' / '—' (sin capturar)
        function avisoTipoPago(tipo) {
            const permitidos = window.TIPOS_PAGO_PERMITIDOS || [];
            const t = (tipo || '').trim().toLowerCase();
            const normal = t === 'quincenal' ? 'Quincenal' : (t === 'semanal' ? 'Semanal' : null);

            if (normal ? permitidos.includes(normal) : permitidos.length === 2) return null;
            if (permitidos.length === 0) return 'Tu rol no tiene permiso para editar personal Quincenal ni Semanal (solo consulta).';
            if (!normal) return 'Este empleado no tiene tipo de pago capturado. Solo un rol con permiso Quincenal y Semanal puede gestionarlo.';
            return `Estás seleccionando una persona ${normal}. Tu rol solo puede gestionar personal ${permitidos.join(' y ')}.`;
        }

        // Muestra el aviso si no puede. Devuelve true = DETENER (no seguir con la acción)
        function detenerPorTipoPago(tipo) {
            const aviso = avisoTipoPago(tipo);
            if (!aviso) return false;
            if (window.Swal) {
                Swal.fire({ icon: 'warning', title: 'Persona de otro grupo', text: aviso, confirmButtonText: 'Entendido' });
            } else {
                alert(aviso);
            }
            return true;
        }

        // Cualquier <select data-tipo-pago-check> cuyas <option> traigan data-tipo-pago: al elegir a alguien
        // de otro grupo se avisa y se limpia la selección (así no se puede seguir con esa persona)
        document.addEventListener('change', (e) => {
            const select = e.target.closest ? e.target.closest('select[data-tipo-pago-check]') : null;
            if (!select || !select.value) return;
            const opcion = select.options[select.selectedIndex];
            if (detenerPorTipoPago(opcion?.dataset.tipoPago)) {
                select.value = '';
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }, true);
    </script>
    @stack('scripts')
</body>
</html>
