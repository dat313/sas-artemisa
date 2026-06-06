<?php

namespace App\Policies;

use App\Models\InventorySupplier;
use App\Models\User;

class InventorySupplierPolicy
{
    protected function sameCompany(User $user, InventorySupplier $supplier): bool
    {
        return $user->isSuper()
            || ($user->company_id !== null && $user->company_id === $supplier->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventario.read');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventario.create');
    }

    public function update(User $user, InventorySupplier $supplier): bool
    {
        return $user->hasPermission('inventario.edit') && $this->sameCompany($user, $supplier);
    }

    public function delete(User $user, InventorySupplier $supplier): bool
    {
        return $user->hasPermission('inventario.delete') && $this->sameCompany($user, $supplier);
    }
}
