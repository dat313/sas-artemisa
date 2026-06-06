<?php

namespace App\Policies;

use App\Models\InstrumentCategory;
use App\Models\User;

class InstrumentCategoryPolicy
{
    protected function sameCompany(User $user, InstrumentCategory $category): bool
    {
        return $user->isSuper() || ($user->company_id !== null && $user->company_id === $category->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('instrumental.read');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('instrumental.create');
    }

    public function update(User $user, InstrumentCategory $category): bool
    {
        return $user->hasPermission('instrumental.edit') && $this->sameCompany($user, $category);
    }

    public function delete(User $user, InstrumentCategory $category): bool
    {
        return $user->hasPermission('instrumental.delete') && $this->sameCompany($user, $category);
    }
}
