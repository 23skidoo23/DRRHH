{{--
    Stepper de FASES del caso (12-17): Inicio → Extensión → Alta, SIEMPRE los 3 pasos (diseño "A" elegido por el usuario).
    Va debajo del stepper de aprobación de la bandeja. Cuadros = fases del caso; círculos (arriba) = aprobación de la fila.
    Recibe: $inc (fila de incapacidades) y $resumen (de IncapacidadController::index → $casosResumen):
      ['inicio' => estatus del INICIO, 'ext_total' => extensiones no rechazadas, 'ext_pend' => pendientes, 'alta' => 'd/m/Y' o null]
--}}
@php
    $resumen = $resumen ?? ['inicio' => $inc->Estatus, 'ext_total' => 0, 'ext_pend' => 0, 'alta' => null];
    $casoId = (int) ($inc->Incapacidad_Origen_ID ?: $inc->ID);
    $esExtension = ($inc->Fase ?: \App\Models\Incapacidad::FASE_INICIO) === \App\Models\Incapacidad::FASE_EXTENSION;
    $inicioRechazado = $resumen['inicio'] === \App\Models\Incapacidad::ESTATUS_RECHAZADO;
    $alta = $resumen['alta'];
    $extTotal = (int) $resumen['ext_total'];
    $extPend = (int) $resumen['ext_pend'];

    // "Sin registrar" (decisión del usuario 12-17): el caso NO tiene alta, no hay nada pendiente y su último
    // periodo aprobado ya terminó (históricas de antes de esta función u olvidos de capturar el alta).
    // Así no se ve como un caso abierto para siempre. $hoyMx viene del controlador (Y-m-d).
    $ultimoFin = $resumen['ultimo_fin'] ?? null;
    $terminoSinAlta = !$alta
        && $resumen['inicio'] === \App\Models\Incapacidad::ESTATUS_APROBADO
        && $extPend === 0
        && $ultimoFin !== null
        && substr((string) $ultimoFin, 0, 10) < ($hoyMx ?? now('America/Mexico_City')->toDateString());

    // Inicio
    if ($inicioRechazado) {
        [$iniCls, $iniIco, $iniSub] = ['fs-rechazo', '✕', 'Rechazado'];
    } elseif ($resumen['inicio'] === \App\Models\Incapacidad::ESTATUS_APROBADO) {
        [$iniCls, $iniIco, $iniSub] = ['fs-hecho', '✓', 'Aprobado'];
    } else {
        [$iniCls, $iniIco, $iniSub] = ['fs-espera', '', 'En espera'];
    }

    // Extensión: cuántas tuvo / pendiente / no tuvo (caso cerrado) / todavía puede tenerla (caso abierto)
    if ($inicioRechazado) {
        [$extCls, $extIco, $extSub] = ['fs-salto', '', '—'];
    } elseif ($extTotal > 0 && $extPend > 0) {
        $extSub = $extTotal === 1 ? '1 · en espera' : "{$extTotal} · {$extPend} en espera";
        [$extCls, $extIco] = ['fs-espera', ''];
    } elseif ($extTotal > 0) {
        $extSub = $extTotal === 1 ? '1 aprobada' : "{$extTotal} aprobadas";
        [$extCls, $extIco] = ['fs-hecho fs-ext', '✓'];
    } elseif ($alta || $terminoSinAlta) {
        [$extCls, $extIco, $extSub] = ['fs-salto', '', 'No tuvo'];
    } else {
        [$extCls, $extIco, $extSub] = ['fs-nada', '', 'Si se requiere'];
    }

    // Alta
    if ($inicioRechazado) {
        [$altaCls, $altaIco, $altaSub] = ['fs-salto', '', '—'];
    } elseif ($alta) {
        [$altaCls, $altaIco, $altaSub] = ['fs-hecho fs-alta', '✓', substr($alta, 0, 5)];
    } elseif ($terminoSinAlta) {
        [$altaCls, $altaIco, $altaSub] = ['fs-salto', '', 'Sin registrar'];
    } else {
        [$altaCls, $altaIco, $altaSub] = ['fs-nada', '', 'Pendiente'];
    }

    // Líneas: llenas si ya se pasó por ahí, punteadas si falta
    $linea1 = ($inicioRechazado || $extTotal > 0 || $alta || $terminoSinAlta) ? 'fl-llena' : 'fl-punteada';
    $linea2 = ($inicioRechazado || $alta || $terminoSinAlta) ? 'fl-llena' : 'fl-punteada';
@endphp
<div class="inc-fases-box">
    <div class="inc-fases-tit">Caso #{{ $casoId }}</div>
    <div class="inc-fases">
        <div class="inc-fs {{ $iniCls }} {{ !$esExtension ? 'fs-esta' : '' }}" title="Inicio: {{ $iniSub }}{{ !$esExtension ? ' (esta fila)' : '' }}">
            <span class="inc-fs-dot">{{ $iniIco }}</span>
            <span class="inc-fs-t">Inicio</span>
            <span class="inc-fs-s">{{ $iniSub }}</span>
        </div>
        <span class="inc-fl {{ $linea1 }}"></span>
        <div class="inc-fs {{ $extCls }} {{ $esExtension ? 'fs-esta' : '' }}" title="Extensión: {{ $extSub }}{{ $esExtension ? ' (esta fila)' : '' }}">
            <span class="inc-fs-dot">{{ $extIco }}</span>
            <span class="inc-fs-t">Extensión</span>
            <span class="inc-fs-s">{{ $extSub }}</span>
        </div>
        <span class="inc-fl {{ $linea2 }}"></span>
        <div class="inc-fs {{ $altaCls }}" title="Alta: {{ $alta ?: ($inicioRechazado ? '—' : ($terminoSinAlta ? 'el periodo aprobado ya terminó y no se registró el alta' : 'pendiente')) }}">
            <span class="inc-fs-dot">{{ $altaIco }}</span>
            <span class="inc-fs-t">Alta</span>
            <span class="inc-fs-s">{{ $altaSub }}</span>
        </div>
    </div>
</div>
