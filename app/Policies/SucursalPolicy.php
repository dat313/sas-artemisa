<?php

namespace App\Policies;

use App\Models\Sucursal;
use App\Models\User;

class SucursalPolicy
{
    /**
     * Whether the actor manages branches of the given branch's company.
     * Super manages every branch; admins only branches of their own company.
     */
    protected function inScope(User $user, Sucursal $sucursal): bool
    {
        if ($user->isSuper()) {
            return true;
        }

        return $user->company_id !== null
            && $user->company_id === $sucursal->company_id;
    }

    /**
     * Determine whether the user can view the branch list (Sucursales module).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('sucursales.read');
    }

    /**
     * Determine whether the user can view a specific branch.
     */
    public function view(User $user, Sucursal $sucursal): bool
    {
        return $user->hasPermission('sucursales.read')
            && $this->inScope($user, $sucursal);
    }

    /**
     * Determine whether the user can create branches.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('sucursales.create');
    }

    /**
     * Determine whether the user can update / assign staff to the branch.
     */
    public function update(User $user, Sucursal $sucursal): bool
    {
        return $user->hasPermission('sucursales.edit')
            && $this->inScope($user, $sucursal);
    }

    /**
     * Determine whether the user can (logically) delete the branch.
     */
    public function delete(User $user, Sucursal $sucursal): bool
    {
        return $user->hasPermission('sucursales.delete')
            && $this->inScope($user, $sucursal);
    }

    /**
     * Determine whether the user can restore a soft-deleted branch.
     */
    public function restore(User $user, Sucursal $sucursal): bool
    {
        return $user->hasPermission('sucursales.delete')
            && $this->inScope($user, $sucursal);
    }

    /**
     * Determine whether the user can permanently (physically) delete the branch.
     */
    public function forceDelete(User $user, Sucursal $sucursal): bool
    {
        return $user->hasPermission('sucursales.forceDelete')
            && $this->inScope($user, $sucursal);
    }
}
