<?php

namespace Database\Seeders;

use App\Enums\Dedication;
use App\Enums\InstrumentType;
use App\Enums\MovementType;
use App\Enums\ProductType;
use App\Enums\RentalType;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Espacio;
use App\Models\Instrument;
use App\Models\InstrumentCategory;
use App\Models\InventoryCategory;
use App\Models\InventoryProduct;
use App\Models\InventorySupplier;
use App\Models\Service;
use App\Models\SpaceType;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\Inventory\StockService;
use App\Services\Reservation\ReservationService;
use Illuminate\Database\Seeder;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Carbon;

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

        // Tipo de espacio + horario de operación para reservas.
        $tipoSala = SpaceType::firstOrCreate(['company_id' => $acme->id, 'name' => 'Sala de juntas'], ['active' => true]);

        // 4c. Espacios rentables de la Sucursal Centro.
        $salaA = Espacio::firstOrCreate(
            ['sucursal_id' => $centro->id, 'name' => 'Sala de Juntas A'],
            [
                'description' => 'Sala para reuniones de hasta 10 personas.',
                'rental_type' => RentalType::Ambos->value,
                'price_hour' => 150.00,
                'price_day' => 900.00,
                'capacity' => 10,
                'active' => true,
            ],
        );
        Espacio::firstOrCreate(
            ['sucursal_id' => $centro->id, 'name' => 'Oficina Privada 1'],
            [
                'description' => 'Oficina privada con renta diaria.',
                'rental_type' => RentalType::Dia->value,
                'price_day' => 600.00,
                'capacity' => 4,
                'active' => true,
            ],
        );

        // Configura la Sala de Juntas A para reservas (tipo, duración y horario).
        $salaA->update([
            'space_type_id' => $tipoSala->id,
            'min_booking_minutes' => 30,
            'max_booking_minutes' => 480,
            'calendar_color' => '#4648d4',
        ]);
        foreach (range(1, 5) as $dow) { // lunes a viernes
            $salaA->schedules()->firstOrCreate(
                ['day_of_week' => $dow],
                ['open_time' => '09:00', 'close_time' => '18:00'],
            );
        }

        // Reserva de ejemplo (mañana 10:00–11:00) si aún no existe.
        if ($salaA->reservations()->count() === 0) {
            $start = Carbon::tomorrow()->setTime(10, 0);
            // Asegura que caiga en un día con horario (lun-vie).
            while ($start->dayOfWeek === 0 || $start->dayOfWeek === 6) {
                $start->addDay();
            }
            app(ReservationService::class)->create([
                'company_id' => $acme->id,
                'branch_id' => $centro->id,
                'space_id' => $salaA->id,
                'reserved_by_user_id' => $adminDemo->id,
                'responsible_user_id' => $adminDemo->id,
                'reason' => 'Reunión de planeación',
                'start_at' => $start,
                'end_at' => $start->copy()->addHour(),
            ]);
        }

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
        // Personal asignado a una sucursal y a un espacio (tiempo completo).
        $testUser->sucursales()->syncWithoutDetaching([$centro->id]);
        $salaA->staff()->syncWithoutDetaching([$testUser->id => ['dedication' => Dedication::Total->value]]);

        User::factory()->customer()->create([
            'name' => 'Cliente Demo',
            'email' => 'cliente@example.com',
            'company_id' => $acme->id,
        ]);

        // 7. Usuarios de los roles clínicos (Empresa Demo).
        $inventoryManager = User::factory()->create([
            'name' => 'Encargado Inventario',
            'email' => 'inventario@example.com',
            'company_id' => $acme->id,
            'role' => UserRole::Inventario->value,
        ]);
        foreach ([
            'Recepción Demo' => [UserRole::Recepcion, 'recepcion@example.com'],
            'Dra. Demo' => [UserRole::Doctor, 'doctor@example.com'],
            'Auditor Demo' => [UserRole::Auditor, 'auditor@example.com'],
        ] as $name => [$role, $email]) {
            User::factory()->create([
                'name' => $name,
                'email' => $email,
                'company_id' => $acme->id,
                'role' => $role->value,
            ]);
        }

        // 8. Inventario de "Empresa Demo".
        $category = InventoryCategory::firstOrCreate(
            ['company_id' => $acme->id, 'name' => 'Insumos dentales'],
            ['description' => 'Material e insumos de uso clínico.', 'active' => true],
        );
        $supplier = InventorySupplier::firstOrCreate(
            ['company_id' => $acme->id, 'name' => 'Proveedor Dental Demo'],
            ['contact_name' => 'Juan Pérez', 'email' => 'ventas@proveedordemo.test', 'phone' => '5559998888', 'active' => true],
        );

        $products = [
            ['Guantes de látex (par)', 'GUANTES-01', ProductType::Insumo, 'par', 50, 500, 3.50],
            ['Cubrebocas', 'CUBRE-01', ProductType::Insumo, 'pieza', 100, 1000, 2.00],
            ['Pasta profiláctica', 'PASTA-01', ProductType::MaterialDental, 'tubo', 10, 80, 45.00],
            ['Kit desechable de limpieza', 'KIT-01', ProductType::MaterialDental, 'kit', 20, 200, 30.00],
        ];

        $stockService = app(StockService::class);

        foreach ($products as [$name, $sku, $type, $unit, $min, $max, $cost]) {
            $product = InventoryProduct::firstOrCreate(
                ['company_id' => $acme->id, 'sku' => $sku],
                [
                    'category_id' => $category->id,
                    'supplier_id' => $supplier->id,
                    'name' => $name,
                    'type' => $type->value,
                    'unit' => $unit,
                    'min_stock' => $min,
                    'max_stock' => $max,
                    'unit_cost' => $cost,
                    'requires_batch' => false,
                    'requires_expiration' => false,
                    'active' => true,
                ],
            );

            // Entrada inicial de stock en la Sucursal Centro.
            if ($product->totalStock($centro->id) <= 0) {
                $stockService->applyMovement([
                    'company_id' => $acme->id,
                    'branch_id' => $centro->id,
                    'product_id' => $product->id,
                    'movement_type' => MovementType::Entrada,
                    'quantity' => $max,
                    'unit_cost' => $cost,
                    'reason' => 'Carga inicial de inventario',
                    'user_id' => $inventoryManager->id,
                ]);
            }
        }

        // 9. Instrumental clínico (Sucursal Centro).
        $instCat = InstrumentCategory::firstOrCreate(['company_id' => $acme->id, 'name' => 'Exploración'], ['active' => true]);
        $instruments = [];
        foreach ([
            ['Espejo dental', 'ESP-01'],
            ['Explorador', 'EXP-01'],
            ['Pinza algodonera', 'PIN-01'],
            ['Punta ultrasónica', 'PUN-01'],
        ] as [$iname, $icode]) {
            $instruments[$icode] = Instrument::firstOrCreate(
                ['company_id' => $acme->id, 'internal_code' => $icode],
                [
                    'branch_id' => $centro->id,
                    'category_id' => $instCat->id,
                    'name' => $iname,
                    'type' => InstrumentType::Exploracion->value,
                    'quantity_available' => 5,
                    'status' => 'disponible',
                    'requires_sterilization' => true,
                    'estimated_cleaning_minutes' => 20,
                ],
            );
        }

        // 10. Servicio "Limpieza dental" con insumos e instrumental sugeridos.
        $servicio = Service::firstOrCreate(
            ['company_id' => $acme->id, 'name' => 'Limpieza dental'],
            ['description' => 'Profilaxis dental.', 'duration_minutes' => 45, 'active' => true],
        );
        foreach (['GUANTES-01' => 1, 'CUBRE-01' => 1, 'PASTA-01' => 1, 'KIT-01' => 1] as $sku => $qty) {
            $prod = InventoryProduct::where('company_id', $acme->id)->where('sku', $sku)->first();
            if ($prod) {
                $servicio->supplyItems()->firstOrCreate(
                    ['product_id' => $prod->id],
                    ['company_id' => $acme->id, 'suggested_quantity' => $qty, 'required' => true],
                );
            }
        }
        foreach ($instruments as $inst) {
            $servicio->instrumentItems()->firstOrCreate(
                ['instrument_id' => $inst->id],
                ['company_id' => $acme->id, 'suggested_quantity' => 1, 'required' => true],
            );
        }

        // Asocia el servicio a la reserva de ejemplo de la Sala A.
        $salaA->reservations()->whereNull('service_id')->update(['service_id' => $servicio->id]);
    }
}
