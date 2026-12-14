{{-- Pestañas del organigrama. Las 2 rutas (organigrama.index y organigrama.jefes) usan la MISMA vista
     organigrama/index; la pestaña activa se marca con routeIs() (nombre de la ruta actual). --}}
@once
    @push('styles')
    <style>
        .organigrama-vistas { display: flex; gap: 0.5rem; margin-bottom: 1rem; flex-wrap: wrap; }
        .organigrama-vistas a { padding: 0.5rem 1rem; border-radius: 10px; border: 1px solid var(--border-color); background-color: var(--bg-card); color: var(--text-main); font-weight: 600; font-size: 0.875rem; text-decoration: none; }
        .organigrama-vistas a:hover { border-color: var(--primary); }
        .organigrama-vistas a.activa { background-color: var(--primary); border-color: var(--primary); color: white; }
    </style>
    @endpush
@endonce

<nav class="organigrama-vistas" aria-label="Vistas del organigrama">
    <a href="{{ route('organigrama.index') }}" class="{{ request()->routeIs('organigrama.index') ? 'activa' : '' }}">Por estructura</a>
    <a href="{{ route('organigrama.jefes') }}" class="{{ request()->routeIs('organigrama.jefes') ? 'activa' : '' }}">Por jefe directo</a>
</nav>
