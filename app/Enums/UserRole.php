<?php

namespace App\Enums;

enum UserRole: string
{
    case Super = 'super';        // Super Admin SaaS
    case Admin = 'admin';        // Admin de Clínica
    case Inventario = 'inventario'; // Encargado de Inventario
    case Recepcion = 'recepcion';   // Recepción
    case Doctor = 'doctor';      // Doctor / Especialista
    case Auditor = 'auditor';    // Auditor
    case Client = 'client';
    case Customer = 'customer';

    /**
     * Human readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Super => 'Super Admin SaaS',
            self::Admin => 'Admin de Clínica',
            self::Inventario => 'Encargado de Inventario',
            self::Recepcion => 'Recepción',
            self::Doctor => 'Doctor / Especialista',
            self::Auditor => 'Auditor',
            self::Client => 'Cliente',
            self::Customer => 'Consumidor',
        };
    }

    /**
     * Roles that operate within a single company/clinic (everyone except the
     * platform super user).
     */
    public function isCompanyScoped(): bool
    {
        return $this !== self::Super;
    }

    /**
     * Roles that can be assigned as clinic staff (members of a company).
     *
     * @return array<int, self>
     */
    public static function staffRoles(): array
    {
        return [self::Admin, self::Inventario, self::Recepcion, self::Doctor, self::Auditor];
    }
}
