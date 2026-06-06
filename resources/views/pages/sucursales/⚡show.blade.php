<?php

use App\Enums\Dedication;
use App\Enums\RentalType;
use App\Enums\SpaceStatus;
use App\Models\Espacio;
use App\Models\SpaceType;
use App\Models\Sucursal;
use App\Models\User;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detalle de sucursal')] class extends Component {
    use AuthorizesRequests;

    public int $sucursalId;

    public string $search = '';

    // Espacio form.
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public string $rental_type = 'ambos';
    public ?string $price_hour = null;
    public ?string $price_day = null;
    public ?int $capacity = null;
    public bool $active = true;
    public ?int $space_type_id = null;
    public string $status = 'activo';
    public ?string $calendar_color = null;
    public ?int $min_booking_minutes = null;
    public ?int $max_booking_minutes = null;
    public string $equipment = '';

    public ?int $deletingId = null;
    public string $deleteMode = 'soft';

    // Staff assignment.
    public ?int $assigningId = null;

    /** @var array<int, string> map userId => 'total'|'parcial'|'' */
    public array $assignments = [];

    /**
     * Bind the branch from the route (may be soft-deleted).
     */
    public function mount(Sucursal $sucursal): void
    {
        $this->authorize('view', $sucursal);

        $this->sucursalId = $sucursal->id;
    }

    /**
     * The branch being viewed.
     */
    #[Computed]
    public function sucursal(): Sucursal
    {
        return Sucursal::withTrashed()->with('company')->findOrFail($this->sucursalId);
    }

    /**
     * Spaces of this branch (includes soft-deleted).
     */
    #[Computed]
    public function espacios()
    {
        $query = Espacio::query()
            ->withTrashed()
            ->where('sucursal_id', $this->sucursalId)
            ->withCount('staff')
            ->latest('id');

        if ($this->search !== '') {
            $query->where('name', 'like', "%{$this->search}%");
        }

        return $query->get();
    }

    /**
     * Active users of this branch's company (assignable as staff).
     */
    #[Computed]
    public function companyUsers()
    {
        return User::where('company_id', $this->sucursal()->company_id)
            ->orderBy('name')
            ->get();
    }

    /**
     * Rental type options.
     *
     * @return array<int, RentalType>
     */
    #[Computed]
    public function rentalTypes(): array
    {
        return RentalType::cases();
    }

    /**
     * Dedication options.
     *
     * @return array<int, Dedication>
     */
    #[Computed]
    public function dedications(): array
    {
        return Dedication::cases();
    }

    /**
     * Space types available for this company.
     */
    #[Computed]
    public function spaceTypes()
    {
        return SpaceType::where('company_id', $this->sucursal()->company_id)
            ->where('active', true)->orderBy('name')->get();
    }

    /** @return array<int, SpaceStatus> */
    #[Computed]
    public function spaceStatuses(): array
    {
        return SpaceStatus::cases();
    }

    /**
     * Open the modal to create a new space.
     */
    public function create(): void
    {
        $this->authorize('create', Espacio::class);

        $this->resetForm();
        Flux::modal('espacio-form')->show();
    }

    /**
     * Open the modal to edit a space.
     */
    public function edit(int $id): void
    {
        $espacio = $this->resolveEspacio($id);
        $this->authorize('update', $espacio);

        $this->editingId = $espacio->id;
        $this->name = $espacio->name;
        $this->description = (string) $espacio->description;
        $this->rental_type = $espacio->rental_type->value;
        $this->price_hour = $espacio->price_hour;
        $this->price_day = $espacio->price_day;
        $this->capacity = $espacio->capacity;
        $this->active = (bool) $espacio->active;
        $this->space_type_id = $espacio->space_type_id;
        $this->status = $espacio->status->value;
        $this->calendar_color = $espacio->calendar_color;
        $this->min_booking_minutes = $espacio->min_booking_minutes;
        $this->max_booking_minutes = $espacio->max_booking_minutes;
        $this->equipment = (string) $espacio->equipment;

        Flux::modal('espacio-form')->show();
    }

    /**
     * Persist a new or edited space.
     */
    public function save(): void
    {
        $isCreating = $this->editingId === null;

        if ($isCreating) {
            $this->authorize('create', Espacio::class);
        } else {
            $this->authorize('update', $this->resolveEspacio($this->editingId));
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'rental_type' => ['required', Rule::enum(RentalType::class)],
            'price_hour' => ['nullable', 'numeric', 'min:0'],
            'price_day' => ['nullable', 'numeric', 'min:0'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'active' => ['boolean'],
            'space_type_id' => ['nullable', 'exists:space_types,id'],
            'status' => ['required', Rule::enum(SpaceStatus::class)],
            'calendar_color' => ['nullable', 'string', 'max:20'],
            'min_booking_minutes' => ['nullable', 'integer', 'min:1'],
            'max_booking_minutes' => ['nullable', 'integer', 'min:1'],
            'equipment' => ['nullable', 'string', 'max:2000'],
        ]);

        $type = RentalType::from($validated['rental_type']);

        $espacio = $isCreating ? new Espacio : $this->resolveEspacio($this->editingId);
        $espacio->sucursal_id = $this->sucursalId;
        $espacio->name = $validated['name'];
        $espacio->description = $validated['description'] ?: null;
        $espacio->rental_type = $validated['rental_type'];
        // Conserva solo los precios aplicables al tipo de renta.
        $espacio->price_hour = $type->allowsHourly() ? ($validated['price_hour'] ?? null) : null;
        $espacio->price_day = $type->allowsDaily() ? ($validated['price_day'] ?? null) : null;
        $espacio->capacity = $validated['capacity'] ?? null;
        $espacio->active = $validated['active'];
        $espacio->space_type_id = $validated['space_type_id'] ?? null;
        $espacio->status = $validated['status'];
        $espacio->calendar_color = $validated['calendar_color'] ?: null;
        $espacio->min_booking_minutes = $validated['min_booking_minutes'] ?? null;
        $espacio->max_booking_minutes = $validated['max_booking_minutes'] ?? null;
        $espacio->equipment = $validated['equipment'] ?: null;
        $espacio->save();

        Flux::modal('espacio-form')->close();
        $this->resetForm();

        Flux::toast(variant: 'success', text: $isCreating ? __('Espacio creado.') : __('Espacio actualizado.'));
    }

    /**
     * Open the staff-assignment modal for a space.
     */
    public function assign(int $id): void
    {
        $espacio = $this->resolveEspacio($id);
        $this->authorize('update', $espacio);

        $this->assigningId = $espacio->id;

        // Pre-carga: dedicación actual por usuario, '' si no está asignado.
        $current = $espacio->staff()->pluck('espacio_user.dedication', 'users.id')->all();
        $this->assignments = $this->companyUsers
            ->mapWithKeys(fn ($u) => [$u->id => $current[$u->id] ?? ''])
            ->all();

        Flux::modal('assign-staff')->show();
    }

    /**
     * Sync assigned staff with their dedication.
     */
    public function saveAssignment(): void
    {
        $espacio = $this->resolveEspacio($this->assigningId);
        $this->authorize('update', $espacio);

        $validDedications = array_map(fn ($d) => $d->value, Dedication::cases());
        $companyUserIds = $this->companyUsers->pluck('id')->all();

        $sync = [];
        foreach ($this->assignments as $userId => $dedication) {
            if (in_array((int) $userId, $companyUserIds, true) && in_array($dedication, $validDedications, true)) {
                $sync[(int) $userId] = ['dedication' => $dedication];
            }
        }

        $espacio->staff()->sync($sync);

        $this->assigningId = null;
        $this->assignments = [];
        Flux::modal('assign-staff')->close();
        Flux::toast(variant: 'success', text: __('Personal del espacio actualizado.'));
    }

    /**
     * Ask for confirmation before deleting a space.
     */
    public function confirmDelete(int $id, string $mode = 'soft'): void
    {
        $espacio = $this->resolveEspacio($id);
        $this->authorize($mode === 'force' ? 'forceDelete' : 'delete', $espacio);

        $this->deletingId = $espacio->id;
        $this->deleteMode = $mode === 'force' ? 'force' : 'soft';
        Flux::modal('confirm-delete')->show();
    }

    /**
     * Delete a space (soft / force).
     */
    public function delete(): void
    {
        $espacio = $this->resolveEspacio($this->deletingId);

        if ($this->deleteMode === 'force') {
            $this->authorize('forceDelete', $espacio);
            $espacio->forceDelete();
            $message = __('Espacio eliminado permanentemente.');
        } else {
            $this->authorize('delete', $espacio);
            $espacio->delete();
            $message = __('Espacio desactivado.');
        }

        $this->deletingId = null;
        $this->deleteMode = 'soft';
        Flux::modal('confirm-delete')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    /**
     * Restore a soft-deleted space.
     */
    public function restore(int $id): void
    {
        $espacio = $this->resolveEspacio($id);
        $this->authorize('restore', $espacio);

        $espacio->restore();

        Flux::toast(variant: 'success', text: __('Espacio restaurado.'));
    }

    /**
     * Resolve a space belonging to this branch (includes trashed).
     */
    protected function resolveEspacio(int $id): Espacio
    {
        return Espacio::withTrashed()
            ->where('sucursal_id', $this->sucursalId)
            ->findOrFail($id);
    }

    /**
     * Reset the space form.
     */
    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'description', 'rental_type', 'price_hour', 'price_day', 'capacity', 'active', 'space_type_id', 'status', 'calendar_color', 'min_booking_minutes', 'max_booking_minutes', 'equipment']);
        $this->rental_type = 'ambos';
        $this->active = true;
        $this->status = 'activo';
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div>
            <flux:button as="a" href="{{ route('sucursales.index') }}" wire:navigate variant="ghost" size="sm" icon="arrow-left">
                {{ __('Sucursales') }}
            </flux:button>
        </div>

        <!-- Branch header -->
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <div class="flex items-start gap-4">
                <flux:icon name="building-storefront" class="size-10 text-zinc-400" />
                <div>
                    <flux:heading size="xl">{{ $this->sucursal->name }}</flux:heading>
                    <flux:subheading>
                        {{ $this->sucursal->company?->name }}
                        @if ($this->sucursal->address) · {{ $this->sucursal->address }} @endif
                    </flux:subheading>
                    <div class="mt-2">
                        @if ($this->sucursal->trashed())
                            <flux:badge size="sm" color="red">{{ __('Eliminada') }}</flux:badge>
                        @elseif (! $this->sucursal->active)
                            <flux:badge size="sm" color="yellow">{{ __('Inactiva') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="green">{{ __('Activa') }}</flux:badge>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Spaces -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="lg">{{ __('Espacios rentables') }}</flux:heading>
                <flux:subheading>{{ __('Espacios del local; se rentan por hora o día y pueden tener personal asignado.') }}</flux:subheading>
            </div>

            <div class="flex items-center gap-3">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="{{ __('Buscar...') }}"
                    class="w-full sm:w-64"
                />

                @can('create', App\Models\Espacio::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">
                        {{ __('Nuevo espacio') }}
                    </flux:button>
                @endcan
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Espacio') }}</flux:table.column>
                <flux:table.column>{{ __('Renta') }}</flux:table.column>
                <flux:table.column>{{ __('Precios') }}</flux:table.column>
                <flux:table.column>{{ __('Personal') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->espacios as $espacio)
                    <flux:table.row :key="$espacio->id">
                        <flux:table.cell variant="strong">
                            {{ $espacio->name }}
                            @if ($espacio->capacity)
                                <span class="text-zinc-500">· {{ $espacio->capacity }} {{ __('pers.') }}</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="blue">{{ $espacio->rental_type->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="text-sm">
                            @if ($espacio->rental_type->allowsHourly() && $espacio->price_hour !== null)
                                <div>${{ number_format((float) $espacio->price_hour, 2) }} / {{ __('hora') }}</div>
                            @endif
                            @if ($espacio->rental_type->allowsDaily() && $espacio->price_day !== null)
                                <div>${{ number_format((float) $espacio->price_day, 2) }} / {{ __('día') }}</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="zinc">{{ $espacio->staff_count }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($espacio->trashed())
                                <flux:badge size="sm" color="red">{{ __('Eliminado') }}</flux:badge>
                            @elseif (! $espacio->active)
                                <flux:badge size="sm" color="yellow">{{ __('Inactivo') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">{{ __('Activo') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @if ($espacio->trashed())
                                    @can('restore', $espacio)
                                        <flux:tooltip content="{{ __('Restaurar') }}">
                                            <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="restore({{ $espacio->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                @else
                                    @can('update', $espacio)
                                        <flux:tooltip content="{{ __('Asignar personal') }}">
                                            <flux:button size="sm" variant="ghost" icon="user-group" wire:click="assign({{ $espacio->id }})" />
                                        </flux:tooltip>
                                        <flux:tooltip content="{{ __('Editar') }}">
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $espacio->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                    @can('delete', $espacio)
                                        <flux:tooltip content="{{ __('Desactivar (borrado lógico)') }}">
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $espacio->id }}, 'soft')" />
                                        </flux:tooltip>
                                    @endcan
                                @endif

                                @can('forceDelete', $espacio)
                                    <flux:tooltip content="{{ __('Eliminar permanentemente (borrado físico)') }}">
                                        <flux:button size="sm" variant="ghost" icon="fire" class="text-red-600 dark:text-red-400" wire:click="confirmDelete({{ $espacio->id }}, 'force')" />
                                    </flux:tooltip>
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center text-zinc-500">
                            {{ __('Este local no tiene espacios.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Create / Edit space modal -->
    <flux:modal name="espacio-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $editingId ? __('Editar espacio') : __('Nuevo espacio') }}
                </flux:heading>
                <flux:subheading>{{ __('Define el espacio y su modo de renta.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="description" :label="__('Descripción')" />

            <flux:select wire:model.live="rental_type" :label="__('Tipo de renta')" required>
                @foreach ($this->rentalTypes as $type)
                    <flux:select.option value="{{ $type->value }}">{{ $type->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid grid-cols-2 gap-4">
                @if (\App\Enums\RentalType::from($rental_type)->allowsHourly())
                    <flux:input wire:model="price_hour" :label="__('Precio por hora')" type="number" step="0.01" min="0" />
                @endif
                @if (\App\Enums\RentalType::from($rental_type)->allowsDaily())
                    <flux:input wire:model="price_day" :label="__('Precio por día')" type="number" step="0.01" min="0" />
                @endif
            </div>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="capacity" :label="__('Capacidad (personas)')" type="number" min="1" />
                <flux:select wire:model="space_type_id" :label="__('Tipo de espacio')">
                    <flux:select.option value="">{{ __('Sin tipo') }}</flux:select.option>
                    @foreach ($this->spaceTypes as $st)
                        <flux:select.option value="{{ $st->id }}">{{ $st->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="min_booking_minutes" :label="__('Reserva mínima (min)')" type="number" min="1" />
                <flux:input wire:model="max_booking_minutes" :label="__('Reserva máxima (min)')" type="number" min="1" />
            </div>

            <flux:textarea wire:model="equipment" :label="__('Equipamiento disponible')" rows="2" />

            <div class="grid grid-cols-2 gap-4">
                <flux:select wire:model="status" :label="__('Estatus (reservas)')" required>
                    @foreach ($this->spaceStatuses as $st)
                        <flux:select.option value="{{ $st->value }}">{{ $st->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="calendar_color" :label="__('Color de calendario')" type="color" />
            </div>

            <flux:switch wire:model="active" :label="__('Activo')" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Assign staff modal -->
    <flux:modal name="assign-staff" class="max-w-lg" focusable>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Asignar personal') }}</flux:heading>
                <flux:subheading>{{ __('Indica la dedicación de cada miembro en este espacio.') }}</flux:subheading>
            </div>

            <div class="max-h-80 space-y-3 overflow-y-auto">
                @forelse ($this->companyUsers as $user)
                    <div class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        <div class="min-w-0">
                            <div class="truncate font-medium">{{ $user->name }}</div>
                            <div class="truncate text-sm text-zinc-500">{{ $user->email }}</div>
                        </div>
                        <flux:select wire:model="assignments.{{ $user->id }}" class="w-44">
                            <flux:select.option value="">{{ __('No asignado') }}</flux:select.option>
                            @foreach ($this->dedications as $dedication)
                                <flux:select.option value="{{ $dedication->value }}">{{ $dedication->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                @empty
                    <flux:text class="text-zinc-500">{{ __('No hay usuarios en esta empresa.') }}</flux:text>
                @endforelse
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" wire:click="saveAssignment">{{ __('Guardar') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    <!-- Delete confirmation modal -->
    <flux:modal name="confirm-delete" class="max-w-md" focusable>
        <div class="space-y-6">
            <div>
                @if ($deleteMode === 'force')
                    <flux:heading size="lg">{{ __('¿Eliminar permanentemente?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('Borrado FÍSICO: el espacio se eliminará por completo de la base de datos. Esta acción NO se puede deshacer.') }}
                    </flux:subheading>
                @else
                    <flux:heading size="lg">{{ __('¿Desactivar espacio?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('Borrado LÓGICO: el espacio se conserva y puede restaurarse.') }}
                    </flux:subheading>
                @endif
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="delete">
                    {{ $deleteMode === 'force' ? __('Eliminar definitivamente') : __('Desactivar') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
