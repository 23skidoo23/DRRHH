{{--
    Modal "Agregar Usuario" (partial). Lo incluye usuarios/index -> @include('usuarios._modal-crear', [...])
    (Antes también lo usaba el Organigrama; desde el 12-14 el organigrama sale de laborales_empleado.Jefe_Directo_ID
    y ya no agrega ni edita usuarios.)

    Variables que recibe:
      $departamentos                Lista de departamentos para el select
      $rolesCrear                   Roles que se pueden escoger
      $subdepartamentosPorDepartamento  Opciones de "Subdepartamento" (Puesto::subdepartamentosPorDepartamento())

    El campo "Responsable" (usuarios.Responsable, lo usa el legacy) ya NO está en el modal desde el 12-09:
    el servidor lo calcula solo (Responsable::idAutomatico).

    También trae las funciones JS llenarSubdepartamentos(), alCambiarDepartamento()
    y normalizar(), que el modal Editar reutiliza (están en la misma página).
--}}
@push('styles')
<style>
    /* Estilos del modal (compartidos por Agregar y, en usuarios/index, por Editar) */
    .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.6rem 1.1rem; border-radius: 10px; font-weight: 600; font-size: 0.875rem; text-decoration: none; border: 1px solid transparent; cursor: pointer; }
    .btn-primary { background-color: var(--primary); color: white; }
    .btn-secundario { background-color: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-main); }
    .modal-overlay { display: none; position: fixed; inset: 0; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 200; padding: 1rem; }
    .modal-box { background-color: var(--bg-card); border-radius: 16px; padding: 1.75rem; max-width: 460px; width: 100%; border: 1px solid var(--border-color); display: flex; flex-direction: column; gap: 1rem; max-height: 90vh; overflow-y: auto; text-align: left; }
    .modal-box h3 { font-size: 1.1rem; font-weight: 600; }
    .campo label { display: block; font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 0.35rem; }
    .campo input, .campo select { width: 100%; padding: 0.5rem 0.65rem; border-radius: 8px; border: 1px solid var(--border-color); background-color: var(--bg-page); color: var(--text-main); font-family: inherit; font-size: 0.85rem; }
    .campo select:disabled { opacity: 0.75; }
    .form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem; }
    .errores { background-color: rgba(220,38,38,0.05); border: 1px solid var(--baja); color: var(--baja); border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.8rem; }
</style>
@endpush

<div id="modalCrear" class="modal-overlay">
    <div class="modal-box">
        <h3>Agregar Usuario</h3>
        <form method="POST" action="{{ route('usuarios.store') }}">
            @csrf
            {{-- Marca para reabrir este modal si la validación falla --}}
            <input type="hidden" name="form_crear" value="1">

            {{-- old(): Laravel recuerda lo capturado si la validación falla y regresa a la página --}}
            <div class="campo"><label>Nombre de Usuario</label><input type="text" name="username" value="{{ old('username') }}" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Nombre</label><input type="text" name="nombre" value="{{ old('nombre') }}" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Correo</label><input type="email" name="correo" value="{{ old('correo') }}" required></div>
            <div class="campo" style="margin-top:0.75rem;"><label>Teléfono</label><input type="text" name="telefono" value="{{ old('telefono') }}"></div>
            <div class="campo" style="margin-top:0.75rem;">
                <label>Rol</label>
                <select name="rol" id="crearRol" required>
                    @foreach($rolesCrear as $r)
                        <option value="{{ $r }}" @selected(old('rol') === $r)>{{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo" style="margin-top:0.75rem;">
                <label>Departamento</label>
                <select name="departamento" id="crearDepartamento" onchange="alCambiarDepartamento('crear')">
                    <option value="">Seleccione un departamento</option>
                    @foreach($departamentos as $dep)
                        <option value="{{ $dep }}" @selected(old('departamento') === $dep)>{{ $dep }}</option>
                    @endforeach
                </select>
            </div>
            {{-- "Subdepartamento": campo directo. Lista TODOS los subdepartamentos del departamento (salen de
                 los puestos) y guarda el texto en usuarios.SubDepartamento --}}
            <div class="campo" style="margin-top:0.75rem;">
                <label>Subdepartamento</label>
                <select name="subdepartamento" id="crearSubdepartamento" disabled>
                    <option value="">Seleccione un departamento primero</option>
                </select>
            </div>
            <div class="campo" style="margin-top:0.75rem;"><label>Contraseña</label><input type="password" name="password" required></div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <button type="button" class="btn btn-secundario" onclick="cerrarModalCrear()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Opciones del select que depende del departamento (vienen del controlador, ya con la página).
    // La directiva json de Blade escapa el contenido para que sea seguro dentro de <script>.
    // (No escribir la directiva con arroba en comentarios: Blade la ejecuta aunque esté en un comentario JS.)
    //   subdepartamentosPorDepartamento: { DEPTO: ['COMPRAS', 'LOGISTICA', ...] }   -> salen de los puestos
    const subdepartamentosPorDepartamento = @json($subdepartamentosPorDepartamento);

    // Misma normalización que los modelos Puesto y Responsable (sin acentos, mayúsculas, sin espacios extra)
    function normalizar(texto) {
        return (texto || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toUpperCase().trim();
    }

    // Llena el select "Subdepartamento" (directo) según el departamento elegido. Instantáneo (sin fetch).
    // "seleccionado" = subdepartamento que ya tiene el usuario (Editar) o lo capturado si falló la validación. Si no aparece en la lista se agrega como
    // "valor actual" para que guardar NUNCA lo borre.
    function llenarSubdepartamentos(prefijo, seleccionado = null) {
        const departamento = document.getElementById(prefijo + 'Departamento').value;
        const select = document.getElementById(prefijo + 'Subdepartamento');
        const opciones = subdepartamentosPorDepartamento[normalizar(departamento)] || [];
        const actual = seleccionado ? String(seleccionado).trim() : '';

        select.innerHTML = '';

        if (!departamento && !actual) {
            select.add(new Option('Seleccione un departamento primero', ''));
            select.disabled = true;   // deshabilitado -> no se envía -> se guarda vacío
            return;
        }

        if (opciones.length === 0 && !actual) {
            select.add(new Option('Este departamento no tiene subdepartamentos', ''));
            select.disabled = true;
            return;
        }

        // new Option(texto, valor, porDefecto, seleccionada) escribe el texto como texto plano: sin riesgo de XSS.
        // Se compara normalizado para que "Conexion " y "CONEXION" cuenten como el mismo.
        let encontrado = false;
        select.add(new Option('Sin subdepartamento', ''));
        opciones.forEach(sub => {
            const esActual = actual !== '' && normalizar(sub) === normalizar(actual);
            if (esActual) encontrado = true;
            select.add(new Option(sub, sub, false, esActual));
        });

        if (actual && !encontrado) {
            select.add(new Option(actual + ' (valor actual)', actual, false, true));
        }
        select.disabled = false;
    }

    // Al cambiar de departamento a mano: Subdepartamento se vuelve a llenar SIN nada elegido,
    // porque lo que estaba elegido era del departamento anterior.
    function alCambiarDepartamento(prefijo) {
        llenarSubdepartamentos(prefijo);
    }

    // Abre el modal. "subdepartamento" = lo capturado si falló la validación (si no, nada elegido)
    function abrirModalCrear(subdepartamento = null) {
        llenarSubdepartamentos('crear', subdepartamento);
        document.getElementById('modalCrear').style.display = 'flex';
    }

    function cerrarModalCrear() {
        document.getElementById('modalCrear').style.display = 'none';
    }

    @if($errors->any() && old('form_crear'))
        // La validación falló al agregar: se reabre el modal con lo capturado (old)
        abrirModalCrear(@json(old('subdepartamento')));
    @endif
</script>
@endpush
