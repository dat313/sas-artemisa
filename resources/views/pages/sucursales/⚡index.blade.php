<?php

use App\Models\Company;
use App\Models\Sucursal;
use App\Models\User;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Sucursales')] class extends Component {
    use AuthorizesRequests;

    public string $search = '';

    public ?int $editingId = null;

    // Form fields.
    public string $name = '';
    public string $address = '';
    public string $phone = '';
    public bool $active = true;
    public ?int $company_id = null;

    public ?int $deletingId = null;

    // 'soft' = lógico (desactivar) | 'force' = físico (purga definitiva).
    public string $deleteMode = 'soft';

    // Asignación de personal.
    public ?int $assigningId = null;

    /** @var array<int, int> */
    public array $selectedUserIds = [];

    protected function actor(): User
    {
        return Auth::user();
    }

    /**
     * Branches visible to the actor (company-scoped for admins).
     */
    #[Computed]
    public function sucursales()
    {
        $query = Sucursal::query()
            ->withTrashed()
            ->with('company')
            ->withCount('users')
            ->latest('id');

        if (! $this->actor()->isSuper()) {
            $query->where('company_id', $this->actor()->company_id);
        }

        if ($this->search !== '') {
            $query->where('name', 'like', "%{$this->search}%");
        }

        return $query->get();
    }

    /**
     * Companies the actor may assign branches to.
     */
    #[Computed]
    public function companies()
    {
        if ($this->actor()->isSuper()) {
            return Company::orderBy('name')->get();
        }

        return Company::whereKey($this->actor()->company_id)->get();
    }

    /**
     * Users assignable to the branch being managed (active members of the
     * branch's company).
     */
    #[Computed]
    public function assignableUsers()
    {
        if ($this->assigningId === null) {
            return collect();
        }

        $branch = Sucursal::withTrashed()->find($this->assigningId);

        if ($branch === null) {
            return collect();
        }

        return User::where('company_id', $branch->company_id)
            ->orderBy('name')
            ->get();
    }

    /**
     * Open the modal to create a new branch.
     */
    public function create(): void
    {
        $this->authorize('create', Sucursal::class);

        $this->resetForm();

        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        Flux::modal('sucursal-form')->show();
    }

    /**
     * Open the modal to edit an existing branch.
     */
    public function edit(int $id): void
    {
        $sucursal = $this->resolveSucursal($id);
        $this->authorize('update', $sucursal);

        $this->editingId = $sucursal->id;
        $this->name = $sucursal->name;
        $this->address = (string) $sucursal->address;
        $this->phone = (string) $sucursal->phone;
        $this->active = (bool) $sucursal->active;
        $this->company_id = $sucursal->company_id;

        Flux::modal('sucursal-form')->show();
    }

    /**
     * Persist a new or edited branch.
     */
    public function save(): void
    {
        $isCreating = $this->editingId === null;

        if ($isCreating) {
            $this->authorize('create', Sucursal::class);
        } else {
            $this->authorize('update', $this->resolveSucursal($this->editingId));
        }

        // Admins are locked to their own company.
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'active' => ['boolean'],
            'company_id' => ['required', 'exists:companies,id'],
        ]);

        $sucursal = $isCreating ? new Sucursal : $this->resolveSucursal($this->editingId);
        $sucursal->name = $validated['name'];
        $sucursal->address = $validated['address'] ?: null;
        $sucursal->phone = $validated['phone'] ?: null;
        $sucursal->active = $validated['active'];
        $sucursal->company_id = $validated['company_id'];
        $sucursal->save();

        Flux::modal('sucursal-form')->close();
        $this->resetForm();

        Flux::toast(variant: 'success', text: $isCreating ? __('Sucursal creada.') : __('Sucursal actualizada.'));
    }

    /**
     * Open the staff-assignment modal for a branch.
     */
    public function assign(int $id): void
    {
        $sucursal = $this->resolveSucursal($id);
        $this->authorize('update', $sucursal);

        $this->assigningId = $sucursal->id;
        $this->selectedUserIds = $sucursal->users()->pluck('users.id')->all();

        Flux::modal('assign-staff')->show();
    }

    /**
     * Sync the assigned staff for the branch.
     */
    public function saveAssignment(): void
    {
        $sucursal = $this->resolveSucursal($this->assigningId);
        $this->authorize('update', $sucursal);

        // Keep only users that belong to the branch's company.
        $validIds = User::where('company_id', $sucursal->company_id)
            ->whereIn('id', $this->selectedUserIds)
            ->pluck('id')
            ->all();

        $sucursal->users()->sync($validIds);

        $this->assigningId = null;
        $this->selectedUserIds = [];
        Flux::modal('assign-staff')->close();
        Flux::toast(variant: 'success', text: __('Personal de la sucursal actualizado.'));
    }

    /**
     * Ask for confirmation before deleting a branch.
     */
    public function confirmDelete(int $id, string $mode = 'soft'): void
    {
        $sucursal = $this->resolveSucursal($id);
        $this->authorize($mode === 'force' ? 'forceDelete' : 'delete', $sucursal);

        $this->deletingId = $sucursal->id;
        $this->deleteMode = $mode === 'force' ? 'force' : 'soft';
        Flux::modal('confirm-delete')->show();
    }

    /**
     * Delete a branch (soft / force).
     */
    public function delete(): void
    {
        $sucursal = $this->resolveSucursal($this->deletingId);

        if ($this->deleteMode === 'force') {
            $this->authorize('forceDelete', $sucursal);
            $sucursal->forceDelete();
            $message = __('Sucursal eliminada permanentemente.');
        } else {
            $this->authorize('delete', $sucursal);
            $sucursal->delete();
            $message = __('Sucursal desactivada.');
        }

        $this->deletingId = null;
        $this->deleteMode = 'soft';
        Flux::modal('confirm-delete')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    /**
     * Restore a soft-deleted branch.
     */
    public function restore(int $id): void
    {
        $sucursal = $this->resolveSucursal($id);
        $this->authorize('restore', $sucursal);

        $sucursal->restore();

        Flux::toast(variant: 'success', text: __('Sucursal restaurada.'));
    }

    /**
     * Resolve a branch by id (includes trashed). Access is enforced by the
     * SucursalPolicy at every call site (authorize), which yields a 403 for
     * out-of-scope branches.
     */
    protected function resolveSucursal(int $id): Sucursal
    {
        return Sucursal::withTrashed()->findOrFail($id);
    }

    /**
     * Reset the form state.
     */
    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'address', 'phone', 'active', 'company_id']);
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Sucursales') }}</flux:heading>
                <flux:subheading>
                    @if ($this->actor()->isSuper())
                        {{ __('Gestiona las sucursales de todas las empresas.') }}
                    @else
                        {{ __('Gestiona las sucursales de tu empresa y su personal.') }}
                    @endif
                </flux:subheading>
            </div>

            <div class="flex items-center gap-3">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="{{ __('Buscar...') }}"
                    class="w-full sm:w-64"
                />

                @can('create', App\Models\Sucursal::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">
                        {{ __('Nueva') }}
                    </flux:button>
                @endcan
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Empresa') }}</flux:table.column>
                <flux:table.column>{{ __('Teléfono') }}</flux:table.column>
                <flux:table.column>{{ __('Personal') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->sucursales as $sucursal)
                    <flux:table.row :key="$sucursal->id">
                        <flux:table.cell variant="strong">{{ $sucursal->name }}</flux:table.cell>
                        <flux:table.cell>{{ $sucursal->company?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $sucursal->phone ?? '—' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" color="zinc">{{ $sucursal->users_count }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($sucursal->trashed())
                                <flux:badge size="sm" color="red">{{ __('Eliminada') }}</flux:badge>
                            @elseif (! $sucursal->active)
                                <flux:badge size="sm" color="yellow">{{ __('Inactiva') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">{{ __('Activa') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('view', $sucursal)
                                    <flux:tooltip content="{{ __('Ver espacios y personal') }}">
                                        <flux:button as="a" href="{{ route('sucursales.show', $sucursal) }}" wire:navigate size="sm" variant="ghost" icon="eye" />
                                    </flux:tooltip>
                                @endcan

                                @if ($sucursal->trashed())
                                    @can('restore', $sucursal)
                                        <flux:tooltip content="{{ __('Restaurar') }}">
                                            <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="restore({{ $sucursal->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                @else
                                    @can('update', $sucursal)
                                        <flux:tooltip content="{{ __('Asignar personal') }}">
                                            <flux:button size="sm" variant="ghost" icon="user-group" wire:click="assign({{ $sucursal->id }})" />
                                        </flux:tooltip>
                                        <flux:tooltip content="{{ __('Editar') }}">
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $sucursal->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                    @can('delete', $sucursal)
                                        <flux:tooltip content="{{ __('Desactivar (borrado lógico)') }}">
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $sucursal->id }}, 'soft')" />
                                        </flux:tooltip>
                                    @endcan
                                @endif

                                @can('forceDelete', $sucursal)
                                    <flux:tooltip content="{{ __('Eliminar permanentemente (borrado físico)') }}">
                                        <flux:button size="sm" variant="ghost" icon="fire" class="text-red-600 dark:text-red-400" wire:click="confirmDelete({{ $sucursal->id }}, 'force')" />
                                    </flux:tooltip>
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center text-zinc-500">
                            {{ __('No hay sucursales para mostrar.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Create / Edit modal -->
    <flux:modal name="sucursal-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $editingId ? __('Editar sucursal') : __('Nueva sucursal') }}
                </flux:heading>
                <flux:subheading>{{ __('Completa los datos de la sucursal.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="address" :label="__('Dirección')" />
            <flux:input wire:model="phone" :label="__('Teléfono')" />

            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')" required>
                    <flux:select.option value="">{{ __('Selecciona una empresa') }}</flux:select.option>
                    @foreach ($this->companies as $company)
                        <flux:select.option value="{{ $company->id }}">{{ $company->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            <flux:switch wire:model="active" :label="__('Activa')" />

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
                <flux:subheading>{{ __('Selecciona los usuarios que pertenecen a esta sucursal.') }}</flux:subheading>
            </div>

            <div class="max-h-72 space-y-3 overflow-y-auto">
                @forelse ($this->assignableUsers as $user)
                    <flux:checkbox
                        wire:model="selectedUserIds"
                        value="{{ $user->id }}"
                        :label="$user->name.' — '.$user->email"
                    />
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
                        {{ __('Borrado FÍSICO: la sucursal se eliminará por completo de la base de datos. Esta acción NO se puede deshacer.') }}
                    </flux:subheading>
                @else
                    <flux:heading size="lg">{{ __('¿Desactivar sucursal?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('Borrado LÓGICO: la sucursal se conserva y puede restaurarse.') }}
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
