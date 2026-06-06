<?php

namespace App\Policies;

use App\Models\Instrument;
use App\Models\User;

class InstrumentPolicy
{
    protected function sameCompany(User $user, Instrument $instrument): bool
    {
        return $user->isSuper() || ($user->company_id !== null && $user->company_id === $instrument->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('instrumental.read');
    }

    public function view(User $user, Instrument $instrument): bool
    {
        return $user->hasPermission('instrumental.read') && $this->sameCompany($user, $instrument);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('instrumental.create');
    }

    public function update(User $user, Instrument $instrument): bool
    {
        return $user->hasPermission('instrumental.edit') && $this->sameCompany($user, $instrument);
    }

    public function delete(User $user, Instrument $instrument): bool
    {
        return $user->hasPermission('instrumental.delete') && $this->sameCompany($user, $instrument);
    }

    public function config(User $user): bool
    {
        return $user->hasPermission('instrumental.config');
    }
}
