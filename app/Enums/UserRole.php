<?php

namespace App\Enums;

enum UserRole: string
{
    case Super = 'super';
    case Admin = 'admin';
    case Client = 'client';
    case Customer = 'customer';

    /**
     * Human readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Super => 'Super usuario',
            self::Admin => 'Administrador',
            self::Client => 'Cliente',
            self::Customer => 'Consumidor',
        };
    }

    /**
     * Roles that are scoped to a single company.
     */
    public function isCompanyScoped(): bool
    {
        return $this === self::Admin;
    }
}
