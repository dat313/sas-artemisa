<?php

namespace App\Policies;

use App\Models\SpaceBlock;
use App\Models\User;

class SpaceBlockPolicy
{
    protected function sameCompany(User $user, SpaceBlock $block): bool
    {
        return $user->isSuper()
            || ($user->company_id !== null && $user->company_id === $block->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('reservas.bloqueos');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('reservas.bloqueos');
    }

    public function delete(User $user, SpaceBlock $block): bool
    {
        return $user->hasPermission('reservas.bloqueos') && $this->sameCompany($user, $block);
    }
}
