<?php

use App\Models\Company;
use App\Models\InstrumentCategory;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Categorías de instrumental')] class extends Component {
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
    public function categories()
    {
        return InstrumentCategory::query()
            ->withCount('instruments')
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
        $this->authorize('create', InstrumentCategory::class);
        $this->reset(['editingId', 'company_id', 'name', 'active']);
        $this->active = true;
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }
        $this->resetValidation();
        Flux::modal('cat-form')->show();
    }

    public function edit(int $id): void
    {
        $c = $this->resolve($id);
        $this->authorize('update', $c);
        $this->editingId = $c->id;
        $this->company_id = $c->company_id;
        $this->name = $c->name;
        $this->active = $c->active;
        Flux::modal('cat-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', InstrumentCategory::class) : $this->authorize('update', $this->resolve($this->editingId));

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('instrument_categories', 'name')->where(fn ($q) => $q->where('company_id', $this->company_id))->ignore($this->editingId),
            ],
            'active' => ['boolean'],
        ]);

        $c = $isCreating ? new InstrumentCategory : $this->resolve($this->editingId);
        $c->fill($validated)->save();

        Flux::modal('cat-form')->close();
        Flux::toast(variant: 'success', text: $isCreating ? __('Categoría creada.') : __('Categoría actualizada.'));
    }

    public function delete(int $id): void
    {
        $c = $this->resolve($id);
        $this->authorize('delete', $c);
        $c->delete();
        Flux::toast(variant: 'success', text: __('Categoría eliminada.'));
    }

    protected function resolve(int $id): InstrumentCategory
    {
        return InstrumentCategory::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Categorías de instrumental') }}</flux:heading>
            </div>
            <div class="flex items-center gap-2">
                @can('create', App\Models\InstrumentCategory::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nueva') }}</flux:button>
                @endcan
                <flux:button as="a" href="{{ route('instrumental.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Instrumental') }}</flux:button>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Instrumentos') }}</flux:table.column>
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->categories as $c)
                    <flux:table.row :key="$c->id">
                        <flux:table.cell variant="strong">{{ $c->name }}</flux:table.cell>
                        <flux:table.cell>{{ $c->instruments_count }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$c->active ? 'green' : 'zinc'">{{ $c->active ? __('Activa') : __('Inactiva') }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('update', $c)<flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $c->id }})" />@endcan
                                @can('delete', $c)<flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $c->id }})" wire:confirm="{{ __('¿Eliminar?') }}" />@endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="4" class="text-center text-zinc-500">{{ __('Sin categorías.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="cat-form" class="max-w-md" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar categoría') : __('Nueva categoría') }}</flux:heading>
            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $co)<flux:select.option value="{{ $co->id }}">{{ $co->name }}</flux:select.option>@endforeach
                </flux:select>
            @endif
            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:switch wire:model="active" :label="__('Activa')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
