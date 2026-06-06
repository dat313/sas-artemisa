<?php

use App\Models\Company;
use App\Models\InventorySupplier;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Proveedores')] class extends Component {
    use AuthorizesRequests;

    public ?int $editingId = null;
    public ?int $company_id = null;
    public string $name = '';
    public string $contact_name = '';
    public string $email = '';
    public string $phone = '';
    public bool $active = true;

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function suppliers()
    {
        return InventorySupplier::query()
            ->withCount('products')
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->latest('id')
            ->get();
    }

    #[Computed]
    public function companies()
    {
        return Company::orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('create', InventorySupplier::class);
        $this->reset(['editingId', 'company_id', 'name', 'contact_name', 'email', 'phone', 'active']);
        $this->active = true;
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }
        $this->resetValidation();
        Flux::modal('supplier-form')->show();
    }

    public function edit(int $id): void
    {
        $sup = $this->resolve($id);
        $this->authorize('update', $sup);
        $this->editingId = $sup->id;
        $this->company_id = $sup->company_id;
        $this->name = $sup->name;
        $this->contact_name = (string) $sup->contact_name;
        $this->email = (string) $sup->email;
        $this->phone = (string) $sup->phone;
        $this->active = $sup->active;
        Flux::modal('supplier-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', InventorySupplier::class) : $this->authorize('update', $this->resolve($this->editingId));

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('inventory_suppliers', 'name')->where(fn ($q) => $q->where('company_id', $this->company_id))->ignore($this->editingId),
            ],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'active' => ['boolean'],
        ]);

        $sup = $isCreating ? new InventorySupplier : $this->resolve($this->editingId);
        $sup->fill($validated)->save();

        Flux::modal('supplier-form')->close();
        Flux::toast(variant: 'success', text: $isCreating ? __('Proveedor creado.') : __('Proveedor actualizado.'));
    }

    public function delete(int $id): void
    {
        $sup = $this->resolve($id);
        $this->authorize('delete', $sup);
        $sup->delete();
        Flux::toast(variant: 'success', text: __('Proveedor eliminado.'));
    }

    protected function resolve(int $id): InventorySupplier
    {
        return InventorySupplier::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Proveedores') }}</flux:heading>
                <flux:subheading>{{ __('Proveedores de inventario.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                @can('create', App\Models\InventorySupplier::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nuevo') }}</flux:button>
                @endcan
                <flux:button as="a" href="{{ route('inventario.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Inventario') }}</flux:button>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Contacto') }}</flux:table.column>
                <flux:table.column>{{ __('Email') }}</flux:table.column>
                <flux:table.column>{{ __('Productos') }}</flux:table.column>
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->suppliers as $sup)
                    <flux:table.row :key="$sup->id">
                        <flux:table.cell variant="strong">{{ $sup->name }}</flux:table.cell>
                        <flux:table.cell>{{ $sup->contact_name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $sup->email ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $sup->products_count }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$sup->active ? 'green' : 'zinc'">{{ $sup->active ? __('Activo') : __('Inactivo') }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('update', $sup)
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $sup->id }})" />
                                @endcan
                                @can('delete', $sup)
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $sup->id }})" wire:confirm="{{ __('¿Eliminar proveedor?') }}" />
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6" class="text-center text-zinc-500">{{ __('Sin proveedores.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="supplier-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar proveedor') : __('Nuevo proveedor') }}</flux:heading>
            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $c)
                        <flux:select.option value="{{ $c->id }}">{{ $c->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="contact_name" :label="__('Contacto')" />
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="email" :label="__('Email')" type="email" />
                <flux:input wire:model="phone" :label="__('Teléfono')" />
            </div>
            <flux:switch wire:model="active" :label="__('Activo')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
