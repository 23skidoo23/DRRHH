<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;

/**
 * Candado por tipo de pago para las acciones de Vacaciones, Incapacidades, Incidencias, Horas Extras
 * y Checadores (12-15). La regla vive en Usuario::avisoTipoPago(); esto solo la convierte en respuesta.
 *
 * Uso en un controlador (con "use ValidaTipoPago;" dentro de la clase):
 *     if ($bloqueo = $this->bloqueoTipoPago($nEmpleado)) {
 *         return $bloqueo;   // 403 con el aviso, p. ej. "Estás seleccionando una persona Semanal..."
 *     }
 *
 * Un "trait" es un pedazo de código que se pega a varias clases: así los 5 controladores
 * usan exactamente el mismo candado sin copiarlo.
 */
trait ValidaTipoPago
{
    /** null = puede seguir; JsonResponse 403 = detener con el aviso. */
    protected function bloqueoTipoPago(int|string|null $nEmpleado): ?JsonResponse
    {
        $usuario = auth()->user();
        $aviso = $usuario && $nEmpleado !== null && $nEmpleado !== ''
            ? $usuario->avisoTipoPago($nEmpleado)
            : 'No se pudo validar el tipo de pago del empleado.';

        if ($aviso === null) {
            return null;
        }

        return response()->json([
            'success'          => false,
            'error'            => $aviso,
            'message'          => $aviso,      // algunas pantallas leen "message" en lugar de "error"
            'bloqueo_tipo_pago' => true,
        ], 403);
    }
}
