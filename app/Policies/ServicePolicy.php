<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    protected function sameCompany(User $user, Service $service): bool
    {
        return $user->isSuper() || ($user->company_id !== null && $user->company_id === $service->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('servicios.read');
    }

    public function view(User $user, Service $service): bool
    {
        return $user->hasPermission('servicios.read') && $this->sameCompany($user, $service);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('servicios.create');
    }

    public function update(User $user, Service $service): bool
    {
        return $user->hasPermission('servicios.edit') && $this->sameCompany($user, $service);
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->hasPermission('servicios.delete') && $this->sameCompany($user, $service);
    }
}
