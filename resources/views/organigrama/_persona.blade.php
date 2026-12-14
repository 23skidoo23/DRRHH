{{--
    Una persona a cargo dentro de un nodo del organigrama: "Rol: Nombre".
    Con permiso de Usuarios el nombre es un botón que abre el modal Editar (partial usuarios._modal-editar).

    Variables: $p (fila de la consulta de PuestoController::organigrama), $etiqueta (texto del rol)
    En la pestaña Por jefe directo ($modoJefes, viene de la vista) el nombre NO abre el modal: abre la columna
    de su gente (clicJefeDirecto) y lleva el número de personas a cargo. $p trae ID, Nombre, Rol y empleados.
--}}
<span class="node-persona">
    <span class="rol">{{ $etiqueta }}:</span>
    @if(!empty($modoJefes))
        @php $gente = $p->empleados; @endphp
        {{-- Misma clase persona-link (se ve igual); persona-jefe para distinguirlo en el JS --}}
        <button type="button" class="persona-link persona-jefe" title="Ver a su gente ({{ count($gente) }})"
                data-jefe="{{ $p->ID }}"
                data-empleados='@json($gente)'
                onclick="clicJefeDirecto(this)">{{ $p->Nombre }}</button>
        <span class="sucursal">({{ count($gente) }})</span>
    @else
    @can('modules.usuarios')
        @php
            // Solo los datos que necesita el modal (nunca la contraseña)
            $datosUsuario = [
                'ID' => $p->ID,
                'Username' => $p->Username,
                'Nombre' => $p->Nombre,
                'Correo' => $p->Correo,
                'Telefono' => $p->Telefono,
                'Rol' => $p->Rol,
                'Departamento' => $p->Departamento,
                'SubDepartamento' => $p->SubDepartamento,
            ];
        @endphp
        {{-- La directiva json escapa comillas y < > &: es seguro dentro del atributo con comillas simples --}}
        <button type="button" class="persona-link" title="Editar a {{ $p->Nombre }}"
                data-usuario='@json($datosUsuario)'
                onclick="abrirModalEditar(JSON.parse(this.dataset.usuario))">{{ $p->Nombre }}</button>
    @else
        {{ $p->Nombre }}
    @endcan
    @endif
</span>
