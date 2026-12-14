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
