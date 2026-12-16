{{--
    Etiqueta chica del tipo de pago de un empleado (12-15): Q = Quincenal, S = Semanal, "—" = sin capturar.
    Uso: @include('partials.badge-tipo-pago', ['tipo' => $emp['tipo_pago']])
    Estilos en layouts/app (.badge-tipo-pago).
--}}
@php
    $tipoBadge = \App\Models\Usuario::normalizarTipoPago($tipo ?? null);
@endphp
@if($tipoBadge === 'Quincenal')
    <span class="badge-tipo-pago tp-quincenal" title="Pago Quincenal">Q</span>
@elseif($tipoBadge === 'Semanal')
    <span class="badge-tipo-pago tp-semanal" title="Pago Semanal">S</span>
@else
    <span class="badge-tipo-pago tp-sin" title="Tipo de pago sin capturar">—</span>
@endif
