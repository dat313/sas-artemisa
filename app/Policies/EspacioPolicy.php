<?php

namespace App\Policies;

use App\Models\Espacio;
use App\Models\User;

class EspacioPolicy
{
    /**
     * Whether the actor manages spaces belonging to the given space's company
     * (resolved through the branch). Super manages every space; admins only
     * spaces of branches within their own company.
     */
    protected function inScope(User $user, Espacio $espacio): bool
    {
        if ($user->isSuper()) {
            return true;
        }

        $companyId = $espacio->sucursal()->withTrashed()->value('company_id');

        return $user->company_id !== null
            && $user->company_id === $companyId;
    }

    /**
     * Determine whether the user can view the space list (Espacios module).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('espacios.read');
    }

    /**
     * Determine whether the user can view a specific space.
     */
    public function view(User $user, Espacio $espacio): bool
    {
        return $user->hasPermission('espacios.read')
            && $this->inScope($user, $espacio);
    }

    /**
     * Determine whether the user can create spaces.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('espacios.create');
    }

    /**
     * Determine whether the user can update / assign staff to the space.
     */
    public function update(User $user, Espacio $espacio): bool
    {
        return $user->hasPermission('espacios.edit')
            && $this->inScope($user, $espacio);
    }

    /**
     * Determine whether the user can (logically) delete the space.
     */
    public function delete(User $user, Espacio $espacio): bool
    {
        return $user->hasPermission('espacios.delete')
            && $this->inScope($user, $espacio);
    }

    /**
     * Determine whether the user can restore a soft-deleted space.
     */
    public function restore(User $user, Espacio $espacio): bool
    {
        return $user->hasPermission('espacios.delete')
            && $this->inScope($user, $espacio);
    }

    /**
     * Determine whether the user can permanently (physically) delete the space.
     */
    public function forceDelete(User $user, Espacio $espacio): bool
    {
        return $user->hasPermission('espacios.forceDelete')
            && $this->inScope($user, $espacio);
    }
}
