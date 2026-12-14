{{--
    Una persona a cargo dentro de un nodo del organigrama: "Rol: Nombre (N)".
    Es un jefe directo (usuarios.ID que aparece en laborales_empleado.Jefe_Directo_ID).
    El nombre es un botón que abre, dentro del mapa, la columna con su gente (clicJefeDirecto).

    Variables: $p (objeto armado en PuestoController::personasPorJefeDirecto: ID, Nombre, Rol, empleados),
               $etiqueta (texto del rol)
--}}
<span class="node-persona">
    <span class="rol">{{ $etiqueta }}:</span>
    @php $gente = $p->empleados; @endphp
    {{-- La directiva json escapa comillas y < > &: es seguro dentro del atributo con comillas simples --}}
    <button type="button" class="persona-link persona-jefe" title="Ver a su gente ({{ count($gente) }})"
            data-jefe="{{ $p->ID }}"
            data-empleados='@json($gente)'
            onclick="clicJefeDirecto(this)">{{ $p->Nombre }}</button>
    <span class="sucursal">({{ count($gente) }})</span>
</span>
