<?php

namespace App\Policies;

use App\Models\CleaningCard;
use App\Models\User;

class CleaningCardPolicy
{
    protected function sameCompany(User $user, CleaningCard $card): bool
    {
        return $user->isSuper() || ($user->company_id !== null && $user->company_id === $card->company_id);
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('limpieza.read');
    }

    public function view(User $user, CleaningCard $card): bool
    {
        return $user->hasPermission('limpieza.read') && $this->sameCompany($user, $card);
    }

    public function process(User $user, CleaningCard $card): bool
    {
        return $user->hasPermission('limpieza.procesar') && $this->sameCompany($user, $card);
    }

    public function correct(User $user, CleaningCard $card): bool
    {
        return $user->hasPermission('limpieza.corregir') && $this->sameCompany($user, $card);
    }

    public function report(User $user, CleaningCard $card): bool
    {
        return $user->hasPermission('limpieza.reportar') && $this->sameCompany($user, $card);
    }
}
