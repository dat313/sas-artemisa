<?php

namespace App\Policies;

use App\Models\InventoryProduct;
use App\Models\User;

class InventoryProductPolicy
{
    protected function sameCompany(User $user, InventoryProduct $product): bool
    {
        return $user->isSuper()
            || ($user->company_id !== null && $user->company_id === $product->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('inventario.read');
    }

    public function view(User $user, InventoryProduct $product): bool
    {
        return $user->hasPermission('inventario.read') && $this->sameCompany($user, $product);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('inventario.create');
    }

    public function update(User $user, InventoryProduct $product): bool
    {
        return $user->hasPermission('inventario.edit') && $this->sameCompany($user, $product);
    }

    public function delete(User $user, InventoryProduct $product): bool
    {
        return $user->hasPermission('inventario.delete') && $this->sameCompany($user, $product);
    }

    public function restore(User $user, InventoryProduct $product): bool
    {
        return $user->hasPermission('inventario.delete') && $this->sameCompany($user, $product);
    }

    public function forceDelete(User $user, InventoryProduct $product): bool
    {
        return $user->isSuper();
    }

    /**
     * Whether the user may see cost / valuation figures.
     */
    public function viewCosts(User $user): bool
    {
        return $user->hasPermission('inventario.costos');
    }
}
