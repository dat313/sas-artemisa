<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the user list (Usuarios module).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('usuarios.read');
    }

    /**
     * Determine whether the user can view a specific user.
     */
    public function view(User $user, User $target): bool
    {
        return $user->hasPermission('usuarios.read')
            && $user->sharesCompanyWith($target);
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('usuarios.create');
    }

    /**
     * Determine whether the user can update the given user.
     */
    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('usuarios.edit')
            && $user->sharesCompanyWith($target);
    }

    /**
     * Determine whether the user can (logically) delete the given user.
     * Logical deletion = deactivate (soft delete). Self-deletion is never allowed.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->hasPermission('usuarios.delete')
            && $user->id !== $target->id
            && $user->sharesCompanyWith($target);
    }

    /**
     * Determine whether the user can restore a soft-deleted user.
     */
    public function restore(User $user, User $target): bool
    {
        return $user->hasPermission('usuarios.delete')
            && $user->sharesCompanyWith($target);
    }

    /**
     * Determine whether the user can permanently (physically) delete the
     * given user, wiping the record from the database. Self-deletion is
     * never allowed.
     */
    public function forceDelete(User $user, User $target): bool
    {
        return $user->hasPermission('usuarios.forceDelete')
            && $user->id !== $target->id
            && $user->sharesCompanyWith($target);
    }
}
