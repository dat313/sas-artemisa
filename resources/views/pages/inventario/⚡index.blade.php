<?php

use App\Enums\MovementType;
use App\Enums\ProductType;
use App\Exceptions\InsufficientStockException;
use App\Models\Company;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryProduct;
use App\Models\InventorySupplier;
use App\Models\Sucursal;
use App\Services\Inventory\StockService;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Inventario')] class extends Component {
    use AuthorizesRequests;

    // Filters.
    public string $search = '';
    public string $filterCategory = '';
    public string $filterStatus = 'all';
    public bool $filterLowStock = false;

    // Product form.
    public ?int $editingId = null;
    public ?int $company_id = null;
    public string $name = '';
    public string $sku = '';
    public ?int $category_id = null;
    public ?int $supplier_id = null;
    public string $type = 'insumo';
    public string $unit = 'pieza';
    public $min_stock = 0;
    public $max_stock = null;
    public $unit_cost = 0;
    public bool $requires_batch = false;
    public bool $requires_expiration = false;
    public bool $active = true;

    public ?int $deletingId = null;

    // Movement modal.
    public ?int $movProductId = null;
    public string $movType = 'entrada';
    public ?int $movBranchId = null;
    public ?int $movBatchId = null;
    public string $movNewBatchCode = '';
    public ?string $movNewExpiration = null;
    public $movQuantity = 1;
    public $movUnitCost = null;
    public string $movReason = '';

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function canSeeCosts(): bool
    {
        return $this->actor()->hasPermission('inventario.costos');
    }

    #[Computed]
    public function products()
    {
        $query = InventoryProduct::query()
            ->with(['category', 'supplier', 'company'])
            ->withSum('stocks as stock_sum', 'quantity')
            ->latest('id');

        if ($cid = $this->scopedCompanyId()) {
            $query->where('company_id', $cid);
        }

        if ($this->search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('sku', 'like', "%{$this->search}%"));
        }

        if ($this->filterCategory !== '') {
            $query->where('category_id', $this->filterCategory);
        }

        if ($this->filterStatus === 'active') {
            $query->where('active', true);
        } elseif ($this->filterStatus === 'inactive') {
            $query->where('active', false);
        }

        $products = $query->get();

        if ($this->filterLowStock) {
            $products = $products->filter(fn ($p) => (float) ($p->stock_sum ?? 0) <= (float) $p->min_stock)->values();
        }

        return $products;
    }

    #[Computed]
    public function categories()
    {
        return InventoryCategory::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->where('active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function suppliers()
    {
        return InventorySupplier::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->where('active', true)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function companies()
    {
        return Company::orderBy('name')->get();
    }

    /** @return array<int, ProductType> */
    #[Computed]
    public function productTypes(): array
    {
        return ProductType::cases();
    }

    /**
     * Movement types the actor is allowed to register.
     *
     * @return array<int, MovementType>
     */
    #[Computed]
    public function movementTypes(): array
    {
        $types = [];
        if ($this->actor()->hasPermission('inventario.entrada')) {
            $types[] = MovementType::Entrada;
        }
        if ($this->actor()->hasPermission('inventario.salida')) {
            $types[] = MovementType::Salida;
        }
        if ($this->actor()->hasPermission('inventario.ajuste')) {
            $types[] = MovementType::Ajuste;
            $types[] = MovementType::Merma;
            $types[] = MovementType::Caducidad;
            $types[] = MovementType::Perdida;
        }

        return $types;
    }

    /**
     * Branches of the product being moved (for the movement modal).
     */
    #[Computed]
    public function movBranches()
    {
        if ($this->movProductId === null) {
            return collect();
        }

        $companyId = InventoryProduct::whereKey($this->movProductId)->value('company_id');

        return Sucursal::where('company_id', $companyId)->where('active', true)->orderBy('name')->get();
    }

    /**
     * Batches of the product being moved.
     */
    #[Computed]
    public function movBatches()
    {
        if ($this->movProductId === null) {
            return collect();
        }

        return InventoryBatch::where('product_id', $this->movProductId)->orderBy('code')->get();
    }

    public function create(): void
    {
        $this->authorize('create', InventoryProduct::class);
        $this->resetForm();

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        Flux::modal('product-form')->show();
    }

    public function edit(int $id): void
    {
        $product = $this->resolveProduct($id);
        $this->authorize('update', $product);

        $this->editingId = $product->id;
        $this->company_id = $product->company_id;
        $this->name = $product->name;
        $this->sku = $product->sku;
        $this->category_id = $product->category_id;
        $this->supplier_id = $product->supplier_id;
        $this->type = $product->type->value;
        $this->unit = $product->unit;
        $this->min_stock = $product->min_stock;
        $this->max_stock = $product->max_stock;
        $this->unit_cost = $product->unit_cost;
        $this->requires_batch = $product->requires_batch;
        $this->requires_expiration = $product->requires_expiration;
        $this->active = $product->active;

        Flux::modal('product-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;

        if ($isCreating) {
            $this->authorize('create', InventoryProduct::class);
        } else {
            $this->authorize('update', $this->resolveProduct($this->editingId));
        }

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required', 'string', 'max:80',
                Rule::unique('inventory_products', 'sku')
                    ->where(fn ($q) => $q->where('company_id', $this->company_id))
                    ->ignore($this->editingId),
            ],
            'category_id' => ['nullable', 'exists:inventory_categories,id'],
            'supplier_id' => ['nullable', 'exists:inventory_suppliers,id'],
            'type' => ['required', Rule::enum(ProductType::class)],
            'unit' => ['required', 'string', 'max:40'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'requires_batch' => ['boolean'],
            'requires_expiration' => ['boolean'],
            'active' => ['boolean'],
        ]);

        $product = $isCreating ? new InventoryProduct : $this->resolveProduct($this->editingId);
        $product->fill($validated);
        $product->save();

        Flux::modal('product-form')->close();
        $this->resetForm();
        Flux::toast(variant: 'success', text: $isCreating ? __('Producto creado.') : __('Producto actualizado.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('delete', $this->resolveProduct($id));
        $this->deletingId = $id;
        Flux::modal('confirm-delete')->show();
    }

    public function delete(): void
    {
        $product = $this->resolveProduct($this->deletingId);
        $this->authorize('delete', $product);
        $product->delete();

        $this->deletingId = null;
        Flux::modal('confirm-delete')->close();
        Flux::toast(variant: 'success', text: __('Producto desactivado.'));
    }

    /**
     * Open the movement modal for a product.
     */
    public function movement(int $id): void
    {
        $product = $this->resolveProduct($id);

        if (empty($this->movementTypes)) {
            Flux::toast(variant: 'warning', text: __('No tienes permiso para registrar movimientos.'));

            return;
        }

        $this->reset(['movType', 'movBranchId', 'movBatchId', 'movNewBatchCode', 'movNewExpiration', 'movQuantity', 'movUnitCost', 'movReason']);
        $this->resetValidation();
        $this->movProductId = $product->id;
        $this->movType = $this->movementTypes[0]->value;
        $this->movQuantity = 1;
        $this->movUnitCost = $product->unit_cost;

        Flux::modal('movement-form')->show();
    }

    /**
     * Register the movement through the StockService (enforces stock rules).
     */
    public function registerMovement(StockService $stock): void
    {
        $product = $this->resolveProduct($this->movProductId);
        $type = MovementType::from($this->movType);

        // Authorize by movement family.
        $permission = match (true) {
            $type === MovementType::Entrada => 'inventario.entrada',
            $type === MovementType::Salida => 'inventario.salida',
            default => 'inventario.ajuste',
        };
        abort_unless($this->actor()->hasPermission($permission), 403);

        $validated = $this->validate([
            'movBranchId' => ['required', 'exists:sucursales,id'],
            'movQuantity' => ['required', 'numeric', $type === MovementType::Ajuste ? 'not_in:0' : 'gt:0'],
            'movReason' => ['nullable', 'string', 'max:255'],
            'movUnitCost' => ['nullable', 'numeric', 'min:0'],
            'movBatchId' => ['nullable', 'exists:inventory_batches,id'],
            'movNewBatchCode' => ['nullable', 'string', 'max:80'],
            'movNewExpiration' => ['nullable', 'date'],
        ]);

        // Resolve batch: create a new one on entrada if a code was provided.
        $batchId = $validated['movBatchId'] ?? null;
        if ($batchId === null && $product->requires_batch && filled($this->movNewBatchCode)) {
            $batch = InventoryBatch::firstOrCreate(
                ['product_id' => $product->id, 'code' => $this->movNewBatchCode],
                ['company_id' => $product->company_id, 'expiration_date' => $this->movNewExpiration ?: null],
            );
            $batchId = $batch->id;
        }

        if ($product->requires_batch && $batchId === null) {
            $this->addError('movBatchId', __('Este producto requiere lote.'));

            return;
        }

        try {
            $stock->applyMovement([
                'company_id' => $product->company_id,
                'branch_id' => $validated['movBranchId'],
                'product_id' => $product->id,
                'batch_id' => $batchId,
                'movement_type' => $type,
                'quantity' => $validated['movQuantity'],
                'unit_cost' => $type === MovementType::Entrada ? ($validated['movUnitCost'] ?? $product->unit_cost) : null,
                'reason' => $validated['movReason'] ?: null,
                'user_id' => $this->actor()->id,
            ]);
        } catch (InsufficientStockException $e) {
            $this->addError('movQuantity', $e->getMessage());

            return;
        }

        Flux::modal('movement-form')->close();
        unset($this->products);
        Flux::toast(variant: 'success', text: __('Movimiento registrado.'));
    }

    protected function resolveProduct(int $id): InventoryProduct
    {
        $query = InventoryProduct::query();
        if ($cid = $this->scopedCompanyId()) {
            $query->where('company_id', $cid);
        }

        return $query->findOrFail($id);
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId', 'company_id', 'name', 'sku', 'category_id', 'supplier_id',
            'type', 'unit', 'min_stock', 'max_stock', 'unit_cost',
            'requires_batch', 'requires_expiration', 'active',
        ]);
        $this->type = 'insumo';
        $this->unit = 'pieza';
        $this->min_stock = 0;
        $this->unit_cost = 0;
        $this->active = true;
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Inventario') }}</flux:heading>
                <flux:subheading>{{ __('Catálogo de productos y existencias.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                <flux:button as="a" href="{{ route('inventario.movimientos') }}" wire:navigate variant="ghost" icon="clock">{{ __('Movimientos') }}</flux:button>
                <flux:button as="a" href="{{ route('inventario.alertas') }}" wire:navigate variant="ghost" icon="bell-alert">{{ __('Alertas') }}</flux:button>
                @can('create', App\Models\InventoryProduct::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nuevo producto') }}</flux:button>
                @endcan
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-end gap-3">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="{{ __('Buscar nombre o SKU...') }}" class="w-full sm:w-64" />
            <flux:select wire:model.live="filterCategory" :label="__('Categoría')" class="w-48">
                <flux:select.option value="">{{ __('Todas') }}</flux:select.option>
                @foreach ($this->categories as $cat)
                    <flux:select.option value="{{ $cat->id }}">{{ $cat->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="filterStatus" :label="__('Estatus')" class="w-40">
                <flux:select.option value="all">{{ __('Todos') }}</flux:select.option>
                <flux:select.option value="active">{{ __('Activos') }}</flux:select.option>
                <flux:select.option value="inactive">{{ __('Inactivos') }}</flux:select.option>
            </flux:select>
            <flux:checkbox wire:model.live="filterLowStock" :label="__('Solo bajo stock')" />
            <flux:spacer />
            <flux:button as="a" href="{{ route('inventario.categorias') }}" wire:navigate variant="ghost" size="sm" icon="tag">{{ __('Categorías') }}</flux:button>
            <flux:button as="a" href="{{ route('inventario.proveedores') }}" wire:navigate variant="ghost" size="sm" icon="truck">{{ __('Proveedores') }}</flux:button>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('SKU') }}</flux:table.column>
                <flux:table.column>{{ __('Producto') }}</flux:table.column>
                <flux:table.column>{{ __('Categoría') }}</flux:table.column>
                <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                <flux:table.column>{{ __('Stock') }}</flux:table.column>
                @if ($this->canSeeCosts)
                    <flux:table.column>{{ __('Costo') }}</flux:table.column>
                @endif
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->products as $product)
                    <flux:table.row :key="$product->id">
                        <flux:table.cell class="font-mono text-sm">{{ $product->sku }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $product->name }}</flux:table.cell>
                        <flux:table.cell>{{ $product->category?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $product->type->label() }}</flux:table.cell>
                        <flux:table.cell>
                            @php($stock = (float) ($product->stock_sum ?? 0))
                            <span>{{ rtrim(rtrim(number_format($stock, 3, '.', ''), '0'), '.') }} {{ $product->unit }}</span>
                            @if ($stock <= (float) $product->min_stock)
                                <flux:badge size="sm" color="red" class="ms-1">{{ __('Bajo') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        @if ($this->canSeeCosts)
                            <flux:table.cell>${{ number_format((float) $product->unit_cost, 2) }}</flux:table.cell>
                        @endif
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$product->active ? 'green' : 'zinc'">
                                {{ $product->active ? __('Activo') : __('Inactivo') }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @if (! empty($this->movementTypes))
                                    <flux:tooltip content="{{ __('Registrar movimiento') }}">
                                        <flux:button size="sm" variant="ghost" icon="arrows-right-left" wire:click="movement({{ $product->id }})" />
                                    </flux:tooltip>
                                @endif
                                @can('update', $product)
                                    <flux:tooltip content="{{ __('Editar') }}">
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $product->id }})" />
                                    </flux:tooltip>
                                @endcan
                                @can('delete', $product)
                                    <flux:tooltip content="{{ __('Desactivar') }}">
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $product->id }})" />
                                    </flux:tooltip>
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="text-center text-zinc-500">{{ __('No hay productos.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Product form modal -->
    <flux:modal name="product-form" class="max-w-xl" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar producto') : __('Nuevo producto') }}</flux:heading>

            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $c)
                        <flux:select.option value="{{ $c->id }}">{{ $c->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="name" :label="__('Nombre')" required />
                <flux:input wire:model="sku" :label="__('SKU / código interno')" required />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <flux:select wire:model="category_id" :label="__('Categoría')">
                    <flux:select.option value="">{{ __('Sin categoría') }}</flux:select.option>
                    @foreach ($this->categories as $cat)
                        <flux:select.option value="{{ $cat->id }}">{{ $cat->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="supplier_id" :label="__('Proveedor principal')">
                    <flux:select.option value="">{{ __('Sin proveedor') }}</flux:select.option>
                    @foreach ($this->suppliers as $sup)
                        <flux:select.option value="{{ $sup->id }}">{{ $sup->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <flux:select wire:model="type" :label="__('Tipo')" required>
                    @foreach ($this->productTypes as $t)
                        <flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="unit" :label="__('Unidad de medida')" required />
            </div>

            <div class="grid grid-cols-3 gap-4">
                <flux:input wire:model="min_stock" :label="__('Stock mínimo')" type="number" step="0.001" min="0" required />
                <flux:input wire:model="max_stock" :label="__('Stock máximo')" type="number" step="0.001" min="0" />
                @if ($this->canSeeCosts)
                    <flux:input wire:model="unit_cost" :label="__('Costo unitario')" type="number" step="0.01" min="0" required />
                @endif
            </div>

            <div class="flex flex-wrap gap-6">
                <flux:checkbox wire:model="requires_batch" :label="__('Requiere lote')" />
                <flux:checkbox wire:model="requires_expiration" :label="__('Requiere caducidad')" />
                <flux:checkbox wire:model="active" :label="__('Activo')" />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Movement modal -->
    <flux:modal name="movement-form" class="max-w-lg" focusable>
        <form wire:submit="registerMovement" class="space-y-5">
            <flux:heading size="lg">{{ __('Registrar movimiento') }}</flux:heading>

            <flux:select wire:model="movType" :label="__('Tipo de movimiento')" required>
                @foreach ($this->movementTypes as $t)
                    <flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="movBranchId" :label="__('Sucursal')" required>
                <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                @foreach ($this->movBranches as $branch)
                    <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="movQuantity" :label="__('Cantidad (negativa para ajuste a la baja)')" type="number" step="0.001" required />

            @if ($this->movBatches->isNotEmpty())
                <flux:select wire:model="movBatchId" :label="__('Lote (opcional)')">
                    <flux:select.option value="">{{ __('Sin lote / N/A') }}</flux:select.option>
                    @foreach ($this->movBatches as $batch)
                        <flux:select.option value="{{ $batch->id }}">{{ $batch->code }} {{ $batch->expiration_date ? '('.$batch->expiration_date->format('Y-m-d').')' : '' }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            @if ($movType === 'entrada')
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="movNewBatchCode" :label="__('Nuevo lote (opcional)')" />
                    <flux:input wire:model="movNewExpiration" :label="__('Caducidad (opcional)')" type="date" />
                </div>
                @if ($this->canSeeCosts)
                    <flux:input wire:model="movUnitCost" :label="__('Costo unitario')" type="number" step="0.01" min="0" />
                @endif
            @endif

            <flux:input wire:model="movReason" :label="__('Motivo')" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Registrar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Delete confirmation -->
    <flux:modal name="confirm-delete" class="max-w-md" focusable>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('¿Desactivar producto?') }}</flux:heading>
                <flux:subheading>{{ __('El producto se desactiva (borrado lógico) y deja de aparecer como activo.') }}</flux:subheading>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="delete">{{ __('Desactivar') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
