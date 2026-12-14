@extends('layouts.app')

@section('title', 'Usuarios')
@section('page_title', 'Usuarios del Sistema')

@push('styles')
<style>
    .status-msg { border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem; font-weight: 600; }
    .status-success { border: 1px solid var(--activo); color: var(--activo); background-color: rgba(22, 163, 74, 0.05); }
    .status-error { border: 1px solid var(--baja); color: var(--baja); background-color: rgba(220, 38, 38, 0.05); }

    .top-row { display: flex; justify-content: flex-end; margin-bottom: 1.5rem; }
    /* .btn, .modal-*, .campo, .form-actions y .errores vienen del partial usuarios._modal-crear */

    .table-card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; box-shadow: var(--shadow-sm); overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    thead th { text-align: left; font-size: 0.7rem; text-transform: uppercase; color: var(--text-muted); padding: 0.85rem 1rem; border-bottom: 1px solid var(--border-color); white-space: nowrap; }
    tbody td { padding: 0.65rem 1rem; border-bottom: 1px solid var(--border-color); font-size: 0.85rem; white-space: nowrap; }
    tbody tr:last-child td { border-bottom: none; }
    .ver-link { color: var(--primary); font-weight: 600; text-decoration: none; font-size: 0.85rem; cursor: pointer; background: none; border: none; }
    .ver-link:hover { text-decoration: underline; }
    .empty-state { padding: 2rem; text-align: center; color: var(--text-muted); }

    .rol-badge { display: inline-block; padding: 0.25rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background-color: var(--primary-light); color: var(--primary); }

</style>
@endpush

@section('content')
    @if (session('status'))
        <div class="status-msg status-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="status-msg status-error">
            <ul style="margin-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="top-row">
        <button type="button" class="btn btn-primary" onclick="abrirModalCrear()">+ Agregar Usuario</button>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Correo</th><th>Teléfono</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @forelse($usuarios as $u)
                    <tr>
                        <td>{{ $u->Username }}</td>
                        <td>{{ $u->Nombre }}</td>
                        <td><span class="rol-badge">{{ $u->Rol }}</span></td>
                        <td>{{ $u->Correo }}</td>
                        <td>{{ $u->Telefono }}</td>
                        <td>
                            <button type="button" class="ver-link" onclick='abrirModalEditar(@json($u))'>Editar</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No hay usuarios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Crear: partial (trae su CSS y las funciones JS
         llenarSubdepartamentos/normalizar que también usa el modal Editar de abajo) --}}
    @include('usuarios._modal-crear', ['rolesCrear' => $roles])

    {{-- Modal Editar: partial (depende del de Crear de arriba) --}}
    @include('usuarios._modal-editar', ['rolesEditar' => $roles])
@endsection

{{-- abrirModalCrear/abrirModalEditar y sus funciones JS vienen de los partials usuarios._modal-crear y _modal-editar --}}
