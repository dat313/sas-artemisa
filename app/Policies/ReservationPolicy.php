<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    protected function sameCompany(User $user, Reservation $reservation): bool
    {
        return $user->isSuper()
            || ($user->company_id !== null && $user->company_id === $reservation->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('reservas.read');
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservas.read') && $this->sameCompany($user, $reservation);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('reservas.create');
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservas.edit') && $this->sameCompany($user, $reservation);
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservas.cancel') && $this->sameCompany($user, $reservation);
    }

    public function complete(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservas.complete') && $this->sameCompany($user, $reservation);
    }
}
