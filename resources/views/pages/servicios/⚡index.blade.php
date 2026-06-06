<?php

use App\Models\Company;
use App\Models\Instrument;
use App\Models\InventoryProduct;
use App\Models\Service;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Servicios')] class extends Component {
    use AuthorizesRequests;

    public ?int $editingId = null;
    public ?int $company_id = null;
    public string $name = '';
    public string $description = '';
    public ?int $duration_minutes = null;
    public bool $active = true;

    // Config (per service).
    public ?int $configServiceId = null;
    /** @var array<int, array{product_id:?int, qty:float, required:bool}> */
    public array $supplyRows = [];
    /** @var array<int, array{instrument_id:?int, qty:int, required:bool}> */
    public array $instrumentRows = [];

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function services()
    {
        return Service::query()
            ->withCount(['supplyItems', 'instrumentItems'])
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->latest('id')->get();
    }

    #[Computed]
    public function companies()
    {
        return Company::orderBy('name')->get();
    }

    #[Computed]
    public function products()
    {
        $companyId = $this->configServiceId
            ? Service::find($this->configServiceId)?->company_id
            : $this->scopedCompanyId();

        return InventoryProduct::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->where('active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function instruments()
    {
        $companyId = $this->configServiceId
            ? Service::find($this->configServiceId)?->company_id
            : $this->scopedCompanyId();

        return Instrument::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('create', Service::class);
        $this->reset(['editingId', 'company_id', 'name', 'description', 'duration_minutes', 'active']);
        $this->active = true;
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }
        $this->resetValidation();
        Flux::modal('service-form')->show();
    }

    public function edit(int $id): void
    {
        $s = $this->resolve($id);
        $this->authorize('update', $s);
        $this->editingId = $s->id;
        $this->company_id = $s->company_id;
        $this->name = $s->name;
        $this->description = (string) $s->description;
        $this->duration_minutes = $s->duration_minutes;
        $this->active = $s->active;
        Flux::modal('service-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', Service::class) : $this->authorize('update', $this->resolve($this->editingId));

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('services', 'name')->where(fn ($q) => $q->where('company_id', $this->company_id))->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'active' => ['boolean'],
        ]);

        $s = $isCreating ? new Service : $this->resolve($this->editingId);
        $s->fill($validated);
        $s->description = $validated['description'] ?: null;
        $s->save();

        Flux::modal('service-form')->close();
        Flux::toast(variant: 'success', text: $isCreating ? __('Servicio creado.') : __('Servicio actualizado.'));
    }

    public function delete(int $id): void
    {
        $s = $this->resolve($id);
        $this->authorize('delete', $s);
        $s->delete();
        Flux::toast(variant: 'success', text: __('Servicio eliminado.'));
    }

    // --- Configuration ---

    public function configure(int $id): void
    {
        $s = $this->resolve($id);
        $this->authorize('update', $s);
        $this->configServiceId = $s->id;

        $this->supplyRows = $s->supplyItems()->get()
            ->map(fn ($i) => ['product_id' => $i->product_id, 'qty' => (float) $i->suggested_quantity, 'required' => (bool) $i->required])->all();
        $this->instrumentRows = $s->instrumentItems()->get()
            ->map(fn ($i) => ['instrument_id' => $i->instrument_id, 'qty' => (int) $i->suggested_quantity, 'required' => (bool) $i->required])->all();

        Flux::modal('service-config')->show();
    }

    public function addSupplyRow(): void
    {
        $this->supplyRows[] = ['product_id' => null, 'qty' => 1, 'required' => false];
    }

    public function removeSupplyRow(int $i): void
    {
        unset($this->supplyRows[$i]);
        $this->supplyRows = array_values($this->supplyRows);
    }

    public function addInstrumentRow(): void
    {
        $this->instrumentRows[] = ['instrument_id' => null, 'qty' => 1, 'required' => false];
    }

    public function removeInstrumentRow(int $i): void
    {
        unset($this->instrumentRows[$i]);
        $this->instrumentRows = array_values($this->instrumentRows);
    }

    public function saveConfig(): void
    {
        $service = $this->resolve($this->configServiceId);
        $this->authorize('update', $service);

        DB::transaction(function () use ($service) {
            $service->supplyItems()->delete();
            foreach ($this->supplyRows as $row) {
                if (empty($row['product_id'])) {
                    continue;
                }
                $service->supplyItems()->create([
                    'company_id' => $service->company_id,
                    'product_id' => $row['product_id'],
                    'suggested_quantity' => max(0, (float) ($row['qty'] ?? 1)),
                    'required' => (bool) ($row['required'] ?? false),
                ]);
            }

            $service->instrumentItems()->delete();
            foreach ($this->instrumentRows as $row) {
                if (empty($row['instrument_id'])) {
                    continue;
                }
                $service->instrumentItems()->create([
                    'company_id' => $service->company_id,
                    'instrument_id' => $row['instrument_id'],
                    'suggested_quantity' => max(1, (int) ($row['qty'] ?? 1)),
                    'required' => (bool) ($row['required'] ?? false),
                ]);
            }
        });

        Flux::modal('service-config')->close();
        unset($this->services);
        Flux::toast(variant: 'success', text: __('Configuración guardada.'));
    }

    protected function resolve(int $id): Service
    {
        return Service::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Servicios') }}</flux:heading>
                <flux:subheading>{{ __('Servicios con insumos e instrumental sugeridos.') }}</flux:subheading>
            </div>
            @can('create', App\Models\Service::class)
                <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nuevo servicio') }}</flux:button>
            @endcan
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Servicio') }}</flux:table.column>
                <flux:table.column>{{ __('Duración') }}</flux:table.column>
                <flux:table.column>{{ __('Insumos') }}</flux:table.column>
                <flux:table.column>{{ __('Instrumental') }}</flux:table.column>
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->services as $s)
                    <flux:table.row :key="$s->id">
                        <flux:table.cell variant="strong">{{ $s->name }}</flux:table.cell>
                        <flux:table.cell>{{ $s->duration_minutes ? $s->duration_minutes.' min' : '—' }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="zinc">{{ $s->supply_items_count }}</flux:badge></flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="zinc">{{ $s->instrument_items_count }}</flux:badge></flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$s->active ? 'green' : 'zinc'">{{ $s->active ? __('Activo') : __('Inactivo') }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('update', $s)
                                    <flux:tooltip content="{{ __('Configurar insumos/instrumental') }}">
                                        <flux:button size="sm" variant="ghost" icon="adjustments-horizontal" wire:click="configure({{ $s->id }})" />
                                    </flux:tooltip>
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $s->id }})" />
                                @endcan
                                @can('delete', $s)<flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $s->id }})" wire:confirm="{{ __('¿Eliminar servicio?') }}" />@endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6" class="text-center text-zinc-500">{{ __('Sin servicios.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="service-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar servicio') : __('Nuevo servicio') }}</flux:heading>
            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $c)<flux:select.option value="{{ $c->id }}">{{ $c->name }}</flux:select.option>@endforeach
                </flux:select>
            @endif
            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="description" :label="__('Descripción')" />
            <flux:input wire:model="duration_minutes" :label="__('Duración (min)')" type="number" min="1" />
            <flux:switch wire:model="active" :label="__('Activo')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="service-config" class="max-w-2xl" focusable>
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('Configuración del servicio') }}</flux:heading>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <flux:subheading>{{ __('Insumos sugeridos') }}</flux:subheading>
                    <flux:button size="sm" variant="ghost" icon="plus" wire:click="addSupplyRow">{{ __('Agregar insumo') }}</flux:button>
                </div>
                @forelse ($supplyRows as $i => $row)
                    <div class="flex items-end gap-2" wire:key="sup-{{ $i }}">
                        <flux:select wire:model="supplyRows.{{ $i }}.product_id" class="flex-1">
                            <flux:select.option value="">{{ __('Producto...') }}</flux:select.option>
                            @foreach ($this->products as $p)<flux:select.option value="{{ $p->id }}">{{ $p->name }}</flux:select.option>@endforeach
                        </flux:select>
                        <flux:input wire:model="supplyRows.{{ $i }}.qty" type="number" step="0.001" min="0" class="w-24" :label="__('Cant.')" />
                        <flux:checkbox wire:model="supplyRows.{{ $i }}.required" :label="__('Oblig.')" />
                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeSupplyRow({{ $i }})" />
                    </div>
                @empty
                    <flux:text class="text-zinc-500">{{ __('Sin insumos configurados.') }}</flux:text>
                @endforelse
            </div>

            <flux:separator />

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <flux:subheading>{{ __('Instrumental sugerido') }}</flux:subheading>
                    <flux:button size="sm" variant="ghost" icon="plus" wire:click="addInstrumentRow">{{ __('Agregar instrumental') }}</flux:button>
                </div>
                @forelse ($instrumentRows as $i => $row)
                    <div class="flex items-end gap-2" wire:key="inst-{{ $i }}">
                        <flux:select wire:model="instrumentRows.{{ $i }}.instrument_id" class="flex-1">
                            <flux:select.option value="">{{ __('Instrumental...') }}</flux:select.option>
                            @foreach ($this->instruments as $ins)<flux:select.option value="{{ $ins->id }}">{{ $ins->name }}</flux:select.option>@endforeach
                        </flux:select>
                        <flux:input wire:model="instrumentRows.{{ $i }}.qty" type="number" min="1" class="w-24" :label="__('Cant.')" />
                        <flux:checkbox wire:model="instrumentRows.{{ $i }}.required" :label="__('Oblig.')" />
                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeInstrumentRow({{ $i }})" />
                    </div>
                @empty
                    <flux:text class="text-zinc-500">{{ __('Sin instrumental configurado.') }}</flux:text>
                @endforelse
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cerrar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" wire:click="saveConfig">{{ __('Guardar configuración') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
