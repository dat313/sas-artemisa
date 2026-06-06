<?php

namespace App\Policies;

use App\Models\SpaceType;
use App\Models\User;

class SpaceTypePolicy
{
    protected function sameCompany(User $user, SpaceType $type): bool
    {
        return $user->isSuper()
            || ($user->company_id !== null && $user->company_id === $type->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('reservas.tipos');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('reservas.tipos');
    }

    public function update(User $user, SpaceType $type): bool
    {
        return $user->hasPermission('reservas.tipos') && $this->sameCompany($user, $type);
    }

    public function delete(User $user, SpaceType $type): bool
    {
        return $user->hasPermission('reservas.tipos') && $this->sameCompany($user, $type);
    }
}
