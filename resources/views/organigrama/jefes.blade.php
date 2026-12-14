@extends('layouts.app')

@section('title', 'Organigrama por jefe directo')
@section('page_title', 'Organigrama Corporativo')

@push('styles')
<style>
    .section-card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 1.75rem; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; }
    .empty-state { padding: 3rem; text-align: center; color: var(--text-muted); }

    /* Aviso de empleados sin jefe asignado */
    .aviso-sin-jefe { border: 1px solid #d97706; color: #b45309; background-color: rgba(217, 119, 6, 0.06); border-radius: 12px; padding: 0.85rem 1rem; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.9rem; }

    /* Departamento → Subdepartamento → tarjetas de jefe */
    .depto-titulo { font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem; color: var(--primary); }
    .subdepto { margin-bottom: 1.25rem; }
    .subdepto:last-child { margin-bottom: 0; }
    .subdepto-titulo { font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--text-muted); margin-bottom: 0.6rem; }
    .jefes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 0.85rem; }
    .jefe-card { border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; background-color: var(--bg-page); }
    .jefe-cabecera { padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-color); background-color: var(--bg-card); }
    .jefe-nombre { font-weight: 700; }
    .jefe-rol { font-size: 0.8rem; color: var(--text-muted); }
    .empleados-lista { list-style: none; margin: 0; padding: 0.5rem 1rem 0.75rem; }
    .empleados-lista li { padding: 0.4rem 0; border-bottom: 1px dashed var(--border-color); font-size: 0.875rem; }
    .empleados-lista li:last-child { border-bottom: none; }
    .empleados-lista a { color: var(--text-main); text-decoration: none; font-weight: 600; }
    .empleados-lista a:hover { color: var(--primary); text-decoration: underline; }
    .empleado-puesto { display: block; font-size: 0.78rem; color: var(--text-muted); }
</style>
@endpush

@section('content')
    {{-- Pestañas: Por estructura / Por jefe directo (esta) --}}
    @include('organigrama._vistas')

    <div class="section-card">
        <h2 style="font-size: 1.15rem; font-weight:600; margin-bottom:0.5rem;">Organigrama por jefe directo</h2>
        <p style="color:var(--text-muted); font-size:0.875rem; margin-bottom:1.5rem;">
            Cada empleado aparece bajo el jefe directo asignado en sus datos laborales, dentro del departamento
            y subdepartamento de su puesto. Solo empleados activos.
        </p>

        {{-- Los que no tienen jefe no pueden salir en el árbol (el JOIN los deja fuera): solo se cuentan --}}
        @if ($sinJefe > 0)
            <div class="aviso-sin-jefe">
                ⚠ {{ $sinJefe }} {{ $sinJefe === 1 ? 'empleado activo no tiene' : 'empleados activos no tienen' }} jefe directo asignado.
                Se asigna en Empleados → Editar datos laborales.
            </div>
        @endif

        @if (empty($arbol))
            <div class="empty-state">Todavía no hay empleados activos con jefe directo asignado.</div>
        @endif
    </div>

    {{-- $arbol[depto][subdepto][ID del jefe] = ['nombre', 'rol', 'empleados' => [...]] (lo arma organigramaJefes) --}}
    @foreach ($arbol as $departamento => $subdepartamentos)
        <div class="section-card">
            <div class="depto-titulo">{{ $departamento }}</div>

            @foreach ($subdepartamentos as $subdepartamento => $jefes)
                <div class="subdepto">
                    <div class="subdepto-titulo">{{ $subdepartamento }}</div>

                    <div class="jefes-grid">
                        @foreach ($jefes as $jefe)
                            <div class="jefe-card">
                                <div class="jefe-cabecera">
                                    <div class="jefe-nombre">{{ $jefe['nombre'] }}</div>
                                    <div class="jefe-rol">{{ $jefe['rol'] }} · {{ count($jefe['empleados']) }} a cargo</div>
                                </div>
                                <ul class="empleados-lista">
                                    @foreach ($jefe['empleados'] as $empleado)
                                        <li>
                                            @if ($puedeVerDetalle)
                                                <a href="{{ route('empleados.show', $empleado['n_empleado']) }}">{{ $empleado['nombre'] }}</a>
                                            @else
                                                <strong>{{ $empleado['nombre'] }}</strong>
                                            @endif
                                            <span class="empleado-puesto">{{ $empleado['puesto'] ?: 'Sin puesto' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
@endsection
