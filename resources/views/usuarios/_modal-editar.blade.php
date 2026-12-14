{{--
    Modal "Editar Usuario" (partial). Lo incluye usuarios/index (antes también el Organigrama, hasta el 12-14).

    DEPENDE de usuarios._modal-crear (incluirlo ANTES): de ahí vienen el CSS del modal y las
    funciones JS llenarSubdepartamentos(), alCambiarDepartamento() y normalizar().
    "Responsable" ya no está en el modal (12-09): el servidor lo calcula y, si no puede, conserva el que tenía.

    Variables que recibe:
      $departamentos  Lista de departamentos para el select
      $rolesEditar    Roles que se pueden escoger
--}}

<div id="modalEditar" class="modal-overlay">
    <div class="modal-box">
        <h3>Editar Usuario</h3>
        <form method="POST" id="formEditar" action="">
            @csrf
            @method('PUT')
            {{-- ID del usuario: sirve para reabrir este modal si la validación falla --}}
            <input type="hidden" name="form_editar" id="editarId">

            <div class="campo"><label>Nombre de Usuario</label><input type="text" name="username" id="editarUsername" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Nombre</label><input type="text" name="nombre" id="editarNombre" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Correo</label><input type="email" name="correo" id="editarCorreo" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Teléfono</label><input type="text" name="telefono" id="editarTelefono"></div>
            <div class="campo" style="margin-top:0.75rem;">
                <label>Rol</label>
                <select name="rol" id="editarRol" required>
                    @foreach($rolesEditar as $r)
                        <option value="{{ $r }}">{{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo" style="margin-top:0.75rem;">
                <label>Departamento</label>
                <select name="departamento" id="editarDepartamento" onchange="alCambiarDepartamento('editar')">
                    <option value="">Seleccione un departamento</option>
                    @foreach($departamentos as $dep)
                        <option value="{{ $dep }}">{{ $dep }}</option>
                    @endforeach
                </select>
            </div>
            {{-- "Subdepartamento": campo directo (usuarios.SubDepartamento) --}}
            <div class="campo" style="margin-top:0.75rem;">
                <label>Subdepartamento</label>
                <select name="subdepartamento" id="editarSubdepartamento">
                    <option value="">Seleccione un departamento primero</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <button type="button" class="btn btn-secundario" onclick="cerrarModalEditar()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Abre el modal con los datos del usuario
    // (objeto con ID, Username, Nombre, Correo, Telefono, Rol, Departamento, SubDepartamento).
    function abrirModalEditar(usuario) {
        document.getElementById('formEditar').action = '{{ url('usuarios') }}/' + usuario.ID;
        document.getElementById('editarId').value = usuario.ID;
        document.getElementById('editarUsername').value = usuario.Username || '';
        document.getElementById('editarNombre').value = usuario.Nombre || '';
        document.getElementById('editarCorreo').value = usuario.Correo || '';
        document.getElementById('editarTelefono').value = usuario.Telefono || '';
        document.getElementById('editarRol').value = usuario.Rol || '';

        // Si su departamento actual no está en la lista, se agrega como opción: así guardar
        // sin tocar nada NUNCA borra el Departamento (antes el select quedaba vacío y se perdía)
        const departamento = document.getElementById('editarDepartamento');
        const valor = usuario.Departamento || '';
        if (valor && ![...departamento.options].some(o => o.value === valor)) {
            departamento.add(new Option(valor + ' (valor actual)', valor));
        }
        departamento.value = valor;

        // Se pasan los valores actuales para que queden seleccionados (o protegidos si no están en la lista)
        llenarSubdepartamentos('editar', usuario.SubDepartamento);
        document.getElementById('modalEditar').style.display = 'flex';
    }

    function cerrarModalEditar() {
        document.getElementById('modalEditar').style.display = 'none';
    }

    @if($errors->any() && old('form_editar'))
        @php
            // Se arma aparte: la directiva json de Blade separa su argumento por comas,
            // así que un arreglo escrito directo adentro se rompería
            $usuarioOld = [
                'ID' => old('form_editar'),
                'Username' => old('username'),
                'Nombre' => old('nombre'),
                'Correo' => old('correo'),
                'Telefono' => old('telefono'),
                'Rol' => old('rol'),
                'Departamento' => old('departamento'),
                'SubDepartamento' => old('subdepartamento'),
            ];
        @endphp
        // La validación falló al editar: se reabre el modal con lo capturado (old)
        abrirModalEditar(@json($usuarioOld));
    @endif
</script>
@endpush
