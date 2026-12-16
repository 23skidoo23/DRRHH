<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Usuario extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable;

    protected $table = 'usuarios';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['Password'];

    public function getAuthPassword(): string
    {
        return $this->Password;
    }

    public function getAuthPasswordName(): string
    {
        return 'Password';
    }

    /** Rol del usuario: usuarios.Rol guarda el nombre (no un id) porque el legacy lo lee así. */
    public function roleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'Rol', 'name');
    }

    public function hasPermission(string $key): bool
    {
        return (bool) $this->roleModel?->hasPermission($key);
    }

    /**
     * Indica si el usuario tiene visibilidad global de todo el personal (Admin, RH, Nóminas
     * o cualquier rol con permiso de aprobación), o si debe ver únicamente a su equipo directo.
     */
    public function veTodoElPersonal(): bool
    {
        return in_array($this->Rol, ['Admin', 'RH', 'Nominas'], true)
            || $this->hasPermission('actions.incidencias_aprobar')
            || $this->hasPermission('actions.vacaciones_aprobar')
            || $this->hasPermission('actions.incapacidades_aprobar')
            || $this->hasPermission('actions.horas_extras_aprobar');
        // OJO (12-16): personal_quincenal / personal_semanal NO amplían lo que se ve. Solo LIMITAN sobre
        // qué grupo se trabaja. Si ampliaran, un Jefe Directo con ambos permisos vería a todo el personal
        // en vez de solo a su gente (decisión del usuario: RH ve a todos, jefes solo a su equipo).
    }

    // ===================== Alcance por tipo de pago (12-15) =====================
    // En Vacaciones, Incapacidades, Incidencias, Horas Extras y Checadores solo pueden
    // editar/avanzar el proceso de los empleados cuyo tipo de pago (laborales_empleado.Tipo_Pago) tenga
    // prendido su rol en /roles ("Editar personal Quincenal" / "Editar personal Semanal").
    // Empleado SIN tipo de pago: solo un rol con LOS DOS (decisión del usuario 12-15).
    // A quién se VE no depende de esto (ver veTodoElPersonal / empleadosACargoIds).

    /** Tipos de pago que este usuario puede gestionar, p. ej. ['Quincenal'] o ['Quincenal', 'Semanal']. */
    public function tiposPagoPermitidos(): array
    {
        $tipos = [];
        if ($this->hasPermission('actions.personal_quincenal')) {
            $tipos[] = 'Quincenal';
        }
        if ($this->hasPermission('actions.personal_semanal')) {
            $tipos[] = 'Semanal';
        }
        return $tipos;
    }

    /** ¿Puede gestionar a un empleado con este tipo de pago? null/'' = sin capturar → necesita los dos. */
    public function puedeGestionarTipoPago(?string $tipoPago): bool
    {
        $permitidos = $this->tiposPagoPermitidos();
        $tipo = self::normalizarTipoPago($tipoPago);

        if ($tipo === null) {
            return count($permitidos) === 2;
        }
        return in_array($tipo, $permitidos, true);
    }

    /** ¿Puede gestionar a este empleado? (busca su tipo de pago en laborales_empleado) */
    public function puedeGestionarEmpleado(int|string $nEmpleado): bool
    {
        return $this->avisoTipoPago($nEmpleado) === null;
    }

    /**
     * Mensaje de por qué NO puede gestionar a este empleado, o null si sí puede.
     * Es el aviso que se muestra en pantalla y en la respuesta 403 del servidor.
     */
    public function avisoTipoPago(int|string $nEmpleado): ?string
    {
        $tipo = self::normalizarTipoPago(
            LaboralEmpleado::where('N_Empleado', $nEmpleado)->value('Tipo_Pago')
        );
        return $this->avisoParaTipoPago($tipo);
    }

    /** Igual que avisoTipoPago() pero con el tipo ya conocido (para listas, sin consultar uno por uno). */
    public function avisoParaTipoPago(?string $tipoPago): ?string
    {
        $tipo = self::normalizarTipoPago($tipoPago);
        if ($this->puedeGestionarTipoPago($tipo)) {
            return null;
        }

        $permitidos = $this->tiposPagoPermitidos();
        if (count($permitidos) === 0) {
            return 'Tu rol no tiene permiso para editar personal Quincenal ni Semanal (solo consulta).';
        }
        if ($tipo === null) {
            return 'Este empleado no tiene tipo de pago capturado. Solo un rol con permiso Quincenal y Semanal puede gestionarlo.';
        }
        return "Estás seleccionando una persona {$tipo}. Tu rol solo puede gestionar personal " . implode(' y ', $permitidos) . '.';
    }

    /** 'quincenal ' → 'Quincenal'; vacío o desconocido → null (sin capturar). */
    public static function normalizarTipoPago(?string $tipoPago): ?string
    {
        $tipo = ucfirst(strtolower(trim((string) $tipoPago)));
        return in_array($tipo, LaboralEmpleado::TIPOS_PAGO, true) ? $tipo : null;
    }

    /**
     * Devuelve los N_Empleado donde este usuario es Jefe_Directo_ID.
     * Regresa null si tiene visibilidad global (no requiere filtro).
     *
     * @return int[]|null
     */
    public function empleadosACargoIds(): ?array
    {
        if ($this->veTodoElPersonal()) {
            return null;
        }

        return LaboralEmpleado::where('Jefe_Directo_ID', $this->ID)
            ->pluck('N_Empleado')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
