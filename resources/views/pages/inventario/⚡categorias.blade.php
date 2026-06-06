<?php

use App\Models\Company;
use App\Models\InventoryCategory;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Categorías de inventario')] class extends Component {
    use AuthorizesRequests;

    public ?int $editingId = null;
    public ?int $company_id = null;
    public string $name = '';
    public string $description = '';
    public bool $active = true;
    public ?int $deletingId = null;

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function categories()
    {
        return InventoryCategory::query()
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
        $this->authorize('create', InventoryCategory::class);
        $this->reset(['editingId', 'company_id', 'name', 'description', 'active']);
        $this->active = true;
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }
        $this->resetValidation();
        Flux::modal('category-form')->show();
    }

    public function edit(int $id): void
    {
        $cat = $this->resolve($id);
        $this->authorize('update', $cat);
        $this->editingId = $cat->id;
        $this->company_id = $cat->company_id;
        $this->name = $cat->name;
        $this->description = (string) $cat->description;
        $this->active = $cat->active;
        Flux::modal('category-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', InventoryCategory::class) : $this->authorize('update', $this->resolve($this->editingId));

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('inventory_categories', 'name')->where(fn ($q) => $q->where('company_id', $this->company_id))->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'active' => ['boolean'],
        ]);

        $cat = $isCreating ? new InventoryCategory : $this->resolve($this->editingId);
        $cat->fill($validated)->save();

        Flux::modal('category-form')->close();
        Flux::toast(variant: 'success', text: $isCreating ? __('Categoría creada.') : __('Categoría actualizada.'));
    }

    public function delete(int $id): void
    {
        $cat = $this->resolve($id);
        $this->authorize('delete', $cat);
        $cat->delete();
        Flux::toast(variant: 'success', text: __('Categoría eliminada.'));
    }

    protected function resolve(int $id): InventoryCategory
    {
        return InventoryCategory::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Categorías') }}</flux:heading>
                <flux:subheading>{{ __('Categorías de inventario.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                @can('create', App\Models\InventoryCategory::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nueva') }}</flux:button>
                @endcan
                <flux:button as="a" href="{{ route('inventario.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Inventario') }}</flux:button>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Descripción') }}</flux:table.column>
                <flux:table.column>{{ __('Productos') }}</flux:table.column>
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->categories as $cat)
                    <flux:table.row :key="$cat->id">
                        <flux:table.cell variant="strong">{{ $cat->name }}</flux:table.cell>
                        <flux:table.cell>{{ $cat->description ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $cat->products_count }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$cat->active ? 'green' : 'zinc'">{{ $cat->active ? __('Activa') : __('Inactiva') }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('update', $cat)
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $cat->id }})" />
                                @endcan
                                @can('delete', $cat)
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $cat->id }})" wire:confirm="{{ __('¿Eliminar categoría?') }}" />
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="5" class="text-center text-zinc-500">{{ __('Sin categorías.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="category-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar categoría') : __('Nueva categoría') }}</flux:heading>
            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $c)
                        <flux:select.option value="{{ $c->id }}">{{ $c->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="description" :label="__('Descripción')" />
            <flux:switch wire:model="active" :label="__('Activa')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
