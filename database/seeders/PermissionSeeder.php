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
        [
            'slug' => 'espacios',
            'name' => 'Espacios',
            'description' => 'Gestión de espacios rentables y su personal asignado.',
            'icon' => 'squares-2x2',
            'sort_order' => 4,
            'actions' => [
                'read' => 'Ver espacios',
                'create' => 'Crear espacios',
                'edit' => 'Editar espacios y asignar personal',
                'delete' => 'Eliminar espacios (lógico)',
                'forceDelete' => 'Purgar espacios (físico)',
            ],
            'grants' => [
                // Super: todos los espacios de todas las empresas.
                UserRole::Super->value => ['read', 'create', 'edit', 'delete', 'forceDelete'],
                // Admin: gestiona los espacios de las sucursales de su empresa.
                UserRole::Admin->value => ['read', 'create', 'edit', 'delete'],
            ],
        ],
        [
            'slug' => 'inventario',
            'name' => 'Inventario',
            'description' => 'Catálogo de productos, stock, movimientos y alertas.',
            'icon' => 'archive-box',
            'sort_order' => 5,
            'actions' => [
                'read' => 'Ver productos y existencias',
                'create' => 'Crear productos, categorías y proveedores',
                'edit' => 'Editar productos, categorías y proveedores',
                'delete' => 'Eliminar productos (lógico)',
                'entrada' => 'Registrar entradas',
                'salida' => 'Registrar salidas',
                'ajuste' => 'Registrar ajustes, mermas y transferencias',
                'costos' => 'Ver costos y valuación',
                'reportes' => 'Ver reportes de inventario',
            ],
            'grants' => [
                // Super Admin SaaS y Admin de Clínica: control total.
                UserRole::Super->value => ['read', 'create', 'edit', 'delete', 'entrada', 'salida', 'ajuste', 'costos', 'reportes'],
                UserRole::Admin->value => ['read', 'create', 'edit', 'delete', 'entrada', 'salida', 'ajuste', 'costos', 'reportes'],
                // Encargado de Inventario: opera el inventario (sin borrar productos).
                UserRole::Inventario->value => ['read', 'create', 'edit', 'entrada', 'salida', 'ajuste', 'costos', 'reportes'],
                // Recepción y Doctor: consultan existencias SIN costos.
                UserRole::Recepcion->value => ['read'],
                UserRole::Doctor->value => ['read'],
                // Auditor: solo lectura, con acceso a reportes y costos.
                UserRole::Auditor->value => ['read', 'reportes', 'costos'],
            ],
        ],
        [
            'slug' => 'reservas',
            'name' => 'Reservas',
            'description' => 'Reserva de espacios, calendario, bloqueos e historial.',
            'icon' => 'calendar-days',
            'sort_order' => 6,
            'actions' => [
                'read' => 'Ver reservas y disponibilidad',
                'create' => 'Crear reservas',
                'edit' => 'Editar / reagendar reservas',
                'cancel' => 'Cancelar reservas',
                'complete' => 'Completar / marcar asistencia',
                'bloqueos' => 'Gestionar bloqueos de horario',
                'tipos' => 'Gestionar tipos de espacio',
                'reportes' => 'Ver reportes de reservas',
            ],
            'grants' => [
                UserRole::Super->value => ['read', 'create', 'edit', 'cancel', 'complete', 'bloqueos', 'tipos', 'reportes'],
                UserRole::Admin->value => ['read', 'create', 'edit', 'cancel', 'complete', 'bloqueos', 'tipos', 'reportes'],
                // Recepción: opera la agenda.
                UserRole::Recepcion->value => ['read', 'create', 'edit', 'cancel', 'complete'],
                // Doctor: consulta y crea/solicita reservas, y las completa.
                UserRole::Doctor->value => ['read', 'create', 'complete'],
                // Auditor: solo lectura y reportes.
                UserRole::Auditor->value => ['read', 'reportes'],
            ],
        ],
        [
            'slug' => 'servicios',
            'name' => 'Servicios',
            'description' => 'Catálogo de servicios y su configuración de insumos e instrumental.',
            'icon' => 'clipboard-document-list',
            'sort_order' => 7,
            'actions' => [
                'read' => 'Ver servicios',
                'create' => 'Crear servicios',
                'edit' => 'Editar servicios y su configuración',
                'delete' => 'Eliminar servicios',
            ],
            'grants' => [
                UserRole::Super->value => ['read', 'create', 'edit', 'delete'],
                UserRole::Admin->value => ['read', 'create', 'edit', 'delete'],
                UserRole::Recepcion->value => ['read'],
                UserRole::Doctor->value => ['read'],
                UserRole::Auditor->value => ['read'],
            ],
        ],
        [
            'slug' => 'instrumental',
            'name' => 'Instrumental',
            'description' => 'Catálogo de instrumental clínico.',
            'icon' => 'wrench-screwdriver',
            'sort_order' => 8,
            'actions' => [
                'read' => 'Ver instrumental',
                'create' => 'Crear instrumental',
                'edit' => 'Editar instrumental',
                'delete' => 'Eliminar instrumental',
                'config' => 'Configurar instrumental por servicio',
            ],
            'grants' => [
                UserRole::Super->value => ['read', 'create', 'edit', 'delete', 'config'],
                UserRole::Admin->value => ['read', 'create', 'edit', 'delete', 'config'],
                UserRole::Recepcion->value => ['read'],
                UserRole::Doctor->value => ['read'],
                UserRole::Auditor->value => ['read'],
            ],
        ],
        [
            'slug' => 'limpieza',
            'name' => 'Limpieza y esterilización',
            'description' => 'Tarjetas de limpieza y esterilización de instrumental.',
            'icon' => 'sparkles',
            'sort_order' => 9,
            'actions' => [
                'read' => 'Ver tarjetas de limpieza',
                'procesar' => 'Tomar y procesar limpieza/esterilización',
                'corregir' => 'Corregir o reabrir tarjetas',
                'reportar' => 'Reportar instrumental dañado',
            ],
            'grants' => [
                UserRole::Super->value => ['read', 'procesar', 'corregir', 'reportar'],
                UserRole::Admin->value => ['read', 'procesar', 'corregir', 'reportar'],
                // Recepción actúa como personal de limpieza.
                UserRole::Recepcion->value => ['read', 'procesar', 'reportar'],
                UserRole::Doctor->value => ['read'],
                UserRole::Auditor->value => ['read'],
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
