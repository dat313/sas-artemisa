<?php

namespace App\Policies;

use App\Models\InventoryCategory;
use App\Models\User;

class InventoryCategoryPolicy
{
    protected function sameCompany(User $user, InventoryCategory $category): bool
    {
        return $user->isSuper()
            || ($user->company_id !== null && $user->company_id === $category->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventario.read');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventario.create');
    }

    public function update(User $user, InventoryCategory $category): bool
    {
        return $user->hasPermission('inventario.edit') && $this->sameCompany($user, $category);
    }

    public function delete(User $user, InventoryCategory $category): bool
    {
        return $user->hasPermission('inventario.delete') && $this->sameCompany($user, $category);
    }
}
