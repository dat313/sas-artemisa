<?php

use App\Enums\InstrumentStatus;
use App\Enums\InstrumentType;
use App\Models\Company;
use App\Models\Instrument;
use App\Models\InstrumentCategory;
use App\Models\Sucursal;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Instrumental')] class extends Component {
    use AuthorizesRequests;

    public string $search = '';
    public string $filterStatus = '';
    public string $filterCategory = '';

    public ?int $editingId = null;
    public ?int $company_id = null;
    public ?int $branch_id = null;
    public ?int $category_id = null;
    public string $name = '';
    public string $internal_code = '';
    public string $type = 'general';
    public int $quantity_available = 1;
    public string $status = 'disponible';
    public bool $requires_sterilization = true;
    public ?int $estimated_cleaning_minutes = null;
    public string $notes = '';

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
    public function instruments()
    {
        return Instrument::query()
            ->with(['category', 'branch'])
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")->orWhere('internal_code', 'like', "%{$this->search}%")))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterCategory !== '', fn ($q) => $q->where('category_id', $this->filterCategory))
            ->latest('id')->get();
    }

    #[Computed]
    public function categories()
    {
        return InstrumentCategory::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->where('active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function branches()
    {
        return Sucursal::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->when($this->company_id, fn ($q) => $q->where('company_id', $this->company_id))
            ->orderBy('name')->get();
    }

    #[Computed]
    public function companies()
    {
        return Company::orderBy('name')->get();
    }

    /** @return array<int, InstrumentType> */
    #[Computed]
    public function types(): array
    {
        return InstrumentType::cases();
    }

    /** @return array<int, InstrumentStatus> */
    #[Computed]
    public function statuses(): array
    {
        return InstrumentStatus::cases();
    }

    public function create(): void
    {
        $this->authorize('create', Instrument::class);
        $this->resetForm();
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }
        Flux::modal('instrument-form')->show();
    }

    public function edit(int $id): void
    {
        $i = $this->resolve($id);
        $this->authorize('update', $i);
        $this->editingId = $i->id;
        $this->company_id = $i->company_id;
        $this->branch_id = $i->branch_id;
        $this->category_id = $i->category_id;
        $this->name = $i->name;
        $this->internal_code = $i->internal_code;
        $this->type = $i->type->value;
        $this->quantity_available = $i->quantity_available;
        $this->status = $i->status->value;
        $this->requires_sterilization = $i->requires_sterilization;
        $this->estimated_cleaning_minutes = $i->estimated_cleaning_minutes;
        $this->notes = (string) $i->notes;
        Flux::modal('instrument-form')->show();
    }

    public function save(): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', Instrument::class) : $this->authorize('update', $this->resolve($this->editingId));

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'branch_id' => ['required', 'exists:sucursales,id'],
            'category_id' => ['nullable', 'exists:instrument_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'internal_code' => [
                'required', 'string', 'max:80',
                Rule::unique('instruments', 'internal_code')->where(fn ($q) => $q->where('company_id', $this->company_id))->ignore($this->editingId),
            ],
            'type' => ['required', Rule::enum(InstrumentType::class)],
            'quantity_available' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(InstrumentStatus::class)],
            'requires_sterilization' => ['boolean'],
            'estimated_cleaning_minutes' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $i = $isCreating ? new Instrument : $this->resolve($this->editingId);
        $i->fill($validated);
        $i->notes = $validated['notes'] ?: null;
        $i->save();

        Flux::modal('instrument-form')->close();
        $this->resetForm();
        Flux::toast(variant: 'success', text: $isCreating ? __('Instrumental creado.') : __('Instrumental actualizado.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('delete', $this->resolve($id));
        $this->deletingId = $id;
        Flux::modal('confirm-delete')->show();
    }

    public function delete(): void
    {
        $i = $this->resolve($this->deletingId);
        $this->authorize('delete', $i);
        $i->delete();
        $this->deletingId = null;
        Flux::modal('confirm-delete')->close();
        Flux::toast(variant: 'success', text: __('Instrumental eliminado.'));
    }

    protected function resolve(int $id): Instrument
    {
        return Instrument::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'company_id', 'branch_id', 'category_id', 'name', 'internal_code', 'type', 'quantity_available', 'status', 'requires_sterilization', 'estimated_cleaning_minutes', 'notes']);
        $this->type = 'general';
        $this->status = 'disponible';
        $this->quantity_available = 1;
        $this->requires_sterilization = true;
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Instrumental') }}</flux:heading>
                <flux:subheading>{{ __('Catálogo de instrumental clínico.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                <flux:button as="a" href="{{ route('instrumental.categorias') }}" wire:navigate variant="ghost" icon="tag">{{ __('Categorías') }}</flux:button>
                @can('create', App\Models\Instrument::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nuevo') }}</flux:button>
                @endcan
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="{{ __('Nombre o código...') }}" class="w-full sm:w-64" />
            <flux:select wire:model.live="filterStatus" :label="__('Estado')" class="w-48">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                @foreach ($this->statuses as $s)
                    <flux:select.option value="{{ $s->value }}">{{ $s->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="filterCategory" :label="__('Categoría')" class="w-44">
                <flux:select.option value="">{{ __('Todas') }}</flux:select.option>
                @foreach ($this->categories as $cat)
                    <flux:select.option value="{{ $cat->id }}">{{ $cat->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Código') }}</flux:table.column>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                <flux:table.column>{{ __('Sucursal') }}</flux:table.column>
                <flux:table.column>{{ __('Cant.') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->instruments as $i)
                    <flux:table.row :key="$i->id">
                        <flux:table.cell class="font-mono text-sm">{{ $i->internal_code }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $i->name }}</flux:table.cell>
                        <flux:table.cell>{{ $i->type->label() }}</flux:table.cell>
                        <flux:table.cell>{{ $i->branch?->name }}</flux:table.cell>
                        <flux:table.cell>{{ $i->quantity_available }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$i->status->color()">{{ $i->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('update', $i)<flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $i->id }})" />@endcan
                                @can('delete', $i)<flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $i->id }})" />@endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7" class="text-center text-zinc-500">{{ __('Sin instrumental.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="instrument-form" class="max-w-xl" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar instrumental') : __('Nuevo instrumental') }}</flux:heading>
            @if ($this->actor()->isSuper())
                <flux:select wire:model.live="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->companies as $c)<flux:select.option value="{{ $c->id }}">{{ $c->name }}</flux:select.option>@endforeach
                </flux:select>
            @endif
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="name" :label="__('Nombre')" required />
                <flux:input wire:model="internal_code" :label="__('Código interno')" required />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <flux:select wire:model="branch_id" :label="__('Sucursal')" required>
                    <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                    @foreach ($this->branches as $b)<flux:select.option value="{{ $b->id }}">{{ $b->name }}</flux:select.option>@endforeach
                </flux:select>
                <flux:select wire:model="category_id" :label="__('Categoría')">
                    <flux:select.option value="">{{ __('Sin categoría') }}</flux:select.option>
                    @foreach ($this->categories as $cat)<flux:select.option value="{{ $cat->id }}">{{ $cat->name }}</flux:select.option>@endforeach
                </flux:select>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <flux:select wire:model="type" :label="__('Tipo')" required>
                    @foreach ($this->types as $t)<flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>@endforeach
                </flux:select>
                <flux:input wire:model="quantity_available" :label="__('Cantidad')" type="number" min="0" required />
                <flux:select wire:model="status" :label="__('Estado')" required>
                    @foreach ($this->statuses as $s)<flux:select.option value="{{ $s->value }}">{{ $s->label() }}</flux:select.option>@endforeach
                </flux:select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="estimated_cleaning_minutes" :label="__('Tiempo de limpieza (min)')" type="number" min="0" />
                <div class="flex items-end"><flux:checkbox wire:model="requires_sterilization" :label="__('Requiere esterilización')" /></div>
            </div>
            <flux:input wire:model="notes" :label="__('Observaciones')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="confirm-delete" class="max-w-md" focusable>
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('¿Eliminar instrumental?') }}</flux:heading>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="delete">{{ __('Eliminar') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
