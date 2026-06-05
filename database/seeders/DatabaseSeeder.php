<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Sucursal;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Módulos, permisos y asignaciones rol -> permiso.
        $this->call(PermissionSeeder::class);

        // 2. Empresas (entidad "empresa").
        $acme = Company::firstOrCreate(
            ['name' => 'Empresa Demo'],
            ['email' => 'contacto@empresademo.test', 'active' => true],
        );

        $globex = Company::firstOrCreate(
            ['name' => 'Empresa Globex'],
            ['email' => 'contacto@globex.test', 'active' => true],
        );

        // 3. Super usuario (sin empresa: gestiona cualquier usuario de cualquier empresa).
        User::factory()->super()->create([
            'name' => 'Super Usuario',
            'email' => 'super@example.com',
        ]);

        // 4. Administrador de "Empresa Demo" (solo gestiona usuarios de su empresa).
        $adminDemo = User::factory()->admin()->create([
            'name' => 'Admin Demo',
            'email' => 'admin@example.com',
            'company_id' => $acme->id,
        ]);

        // 4b. Sucursales de "Empresa Demo".
        $centro = Sucursal::firstOrCreate(
            ['company_id' => $acme->id, 'name' => 'Sucursal Centro'],
            ['address' => 'Av. Principal 100', 'phone' => '5550001111', 'active' => true],
        );
        $norte = Sucursal::firstOrCreate(
            ['company_id' => $acme->id, 'name' => 'Sucursal Norte'],
            ['address' => 'Calle Norte 250', 'phone' => '5550002222', 'active' => true],
        );

        // El admin administra ambas sucursales.
        $adminDemo->sucursales()->syncWithoutDetaching([$centro->id, $norte->id]);

        // 5. Administrador de "Empresa Globex".
        User::factory()->admin()->create([
            'name' => 'Admin Globex',
            'email' => 'admin.globex@example.com',
            'company_id' => $globex->id,
        ]);

        // 6. Usuarios de prueba (rol cliente por defecto) dentro de Empresa Demo.
        $testUser = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'company_id' => $acme->id,
        ]);
        // Personal asignado a una sucursal.
        $testUser->sucursales()->syncWithoutDetaching([$centro->id]);

        User::factory()->customer()->create([
            'name' => 'Cliente Demo',
            'email' => 'cliente@example.com',
            'company_id' => $acme->id,
        ]);
    }
}
