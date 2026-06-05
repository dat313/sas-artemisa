<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    /**
     * Determine whether the user can view the company list (Empresas module).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('empresas.read');
    }

    /**
     * Determine whether the user can view a specific company.
     */
    public function view(User $user, Company $company): bool
    {
        return $user->hasPermission('empresas.read');
    }

    /**
     * Determine whether the user can create companies.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('empresas.create');
    }

    /**
     * Determine whether the user can update the given company.
     */
    public function update(User $user, Company $company): bool
    {
        return $user->hasPermission('empresas.edit');
    }

    /**
     * Determine whether the user can (logically) delete the company.
     * Logical deletion = deactivate (soft delete).
     */
    public function delete(User $user, Company $company): bool
    {
        return $user->hasPermission('empresas.delete');
    }

    /**
     * Determine whether the user can restore a soft-deleted company.
     */
    public function restore(User $user, Company $company): bool
    {
        return $user->hasPermission('empresas.delete');
    }

    /**
     * Determine whether the user can permanently (physically) delete the
     * company, wiping it from the database.
     */
    public function forceDelete(User $user, Company $company): bool
    {
        return $user->hasPermission('empresas.forceDelete');
    }
}
