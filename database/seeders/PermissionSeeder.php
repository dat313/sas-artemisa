<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Module;
use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    /**
     * Modular permission map.
     *
     * Add new modules here and they become available across the system.
     * Each module declares its actions and which roles are granted them.
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $modules = [
        [
            'slug' => 'usuarios',
            'name' => 'Usuarios',
            'description' => 'Gestión de usuarios de la plataforma.',
            'icon' => 'users',
            'sort_order' => 1,
            'actions' => [
                'read' => 'Ver usuarios',
                'create' => 'Crear usuarios',
                'edit' => 'Editar usuarios',
                'delete' => 'Eliminar usuarios (lógico)',
                'forceDelete' => 'Purgar usuarios (físico)',
            ],
            // Role -> actions granted within this module.
            'grants' => [
                // Super: cualquier usuario y empresa, con borrado lógico y físico.
                UserRole::Super->value => ['read', 'create', 'edit', 'delete', 'forceDelete'],
                // Admin: gestión scoped a su empresa, solo borrado lógico.
                UserRole::Admin->value => ['read', 'create', 'edit', 'delete'],
            ],
        ],
        [
            'slug' => 'empresas',
            'name' => 'Empresas',
            'description' => 'Gestión de empresas.',
            'icon' => 'building-office-2',
            'sort_order' => 2,
            'actions' => [
                'read' => 'Ver empresas',
                'create' => 'Crear empresas',
                'edit' => 'Editar empresas',
                'delete' => 'Eliminar empresas (lógico)',
                'forceDelete' => 'Purgar empresas (físico)',
            ],
            'grants' => [
                // Solo el super gestiona empresas (incluido borrado lógico y físico).
                UserRole::Super->value => ['read', 'create', 'edit', 'delete', 'forceDelete'],
            ],
        ],
        [
            'slug' => 'sucursales',
            'name' => 'Sucursales',
            'description' => 'Gestión de sucursales y su personal asignado.',
            'icon' => 'building-storefront',
            'sort_order' => 3,
            'actions' => [
                'read' => 'Ver sucursales',
                'create' => 'Crear sucursales',
                'edit' => 'Editar sucursales y asignar personal',
                'delete' => 'Eliminar sucursales (lógico)',
                'forceDelete' => 'Purgar sucursales (físico)',
            ],
            'grants' => [
                // Super: todas las sucursales de todas las empresas.
                UserRole::Super->value => ['read', 'create', 'edit', 'delete', 'forceDelete'],
                // Admin: administra las sucursales de su empresa (sin purga física).
                UserRole::Admin->value => ['read', 'create', 'edit', 'delete'],
            ],
        ],
    ];

    /**
     * Seed modules, permissions and role-permission grants idempotently.
     */
    public function run(): void
    {
        foreach ($this->modules as $moduleData) {
            $module = Module::updateOrCreate(
                ['slug' => $moduleData['slug']],
                [
                    'name' => $moduleData['name'],
                    'description' => $moduleData['description'] ?? null,
                    'icon' => $moduleData['icon'] ?? null,
                    'sort_order' => $moduleData['sort_order'] ?? 0,
                    'active' => true,
                ],
            );

            $permissions = [];

            foreach ($moduleData['actions'] as $action => $label) {
                $permissions[$action] = Permission::updateOrCreate(
                    ['slug' => "{$module->slug}.{$action}"],
                    [
                        'module_id' => $module->id,
                        'action' => $action,
                        'name' => $label,
                    ],
                );
            }

            foreach ($moduleData['grants'] as $role => $actions) {
                foreach ($actions as $action) {
                    DB::table('role_permission')->updateOrInsert(
                        [
                            'role' => $role,
                            'permission_id' => $permissions[$action]->id,
                        ],
                        ['updated_at' => now(), 'created_at' => now()],
                    );
                }
            }
        }
    }
}
