<?php

use App\Models\Company;
use App\Models\SpaceType;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tipos de espacio')] class extends Component {
    use AuthorizesRequests;

    public ?int $editingId = null;
    public ?int $company_id = null;
    public string $name = '';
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
    public function types()
    {
        return SpaceType::query()
            ->withCount('espacios')
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->latest('id')->get();
    }

    #[Computed]
    public function companies()
    {
        return Company::orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('create', SpaceType::class);
        $this->reset(['editingId', 'company_id', 'name', 'active']);
        $this->active = true;
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }
        $this->resetValidation();
        Flux::modal('type-form')->show();
    }

    public function edit(int $id): void
    {
        $t = $this->resolve($id);
        $this->authorize('update', $t);
        $this->editingId = $t->id;
        $this->company_id = $t->company_id;
        $this->name = $t->name;
        $this->active = $t->active;
        Flux::modal('type-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', SpaceType::class) : $this->authorize('update', $this->resolve($this->editingId));

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('space_types', 'name')->where(fn ($q) => $q->where('company_id', $this->company_id))->ignore($this->editingId),
            ],
            'active' => ['boolean'],
        ]);

        $t = $isCreating ? new SpaceType : $this->resolve($this->editingId);
        $t->fill($validated)->save();

        Flux::modal('type-form')->close();
        Flux::toast(variant: 'success', text: $isCreating ? __('Tipo creado.') : __('Tipo actualizado.'));
    }

    public function delete(int $id): void
    {
        $t = $this->resolve($id);
        $this->authorize('delete', $t);
        $t->delete();
        Flux::toast(variant: 'success', text: __('Tipo eliminado.'));
    }

    protected function resolve(int $id): SpaceType
    {
        return SpaceType::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Tipos de espacio') }}</flux:heading>
                <flux:subheading>{{ __('Consultorio, quirófano, cabina, laboratorio, etc.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                @can('create', App\Models\SpaceType::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nuevo') }}</flux:button>
                @endcan
                <flux:button as="a" href="{{ route('reservas.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Reservas') }}</flux:button>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Espacios') }}</flux:table.column>
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->types as $t)
                    <flux:table.row :key="$t->id">
                        <flux:table.cell variant="strong">{{ $t->name }}</flux:table.cell>
                        <flux:table.cell>{{ $t->espacios_count }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$t->active ? 'green' : 'zinc'">{{ $t->active ? __('Activo') : __('Inactivo') }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('update', $t)<flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $t->id }})" />@endcan
                                @can('delete', $t)<flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $t->id }})" wire:confirm="{{ __('¿Eliminar tipo?') }}" />@endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="4" class="text-center text-zinc-500">{{ __('Sin tipos.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="type-form" class="max-w-md" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar tipo') : __('Nuevo tipo') }}</flux:heading>
            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $c)
                        <flux:select.option value="{{ $c->id }}">{{ $c->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:switch wire:model="active" :label="__('Activo')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
