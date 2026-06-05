<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detalle de empresa')] class extends Component {
    use AuthorizesRequests;

    public int $companyId;

    public string $search = '';

    public ?int $editingId = null;

    // Form fields (the company is fixed by the page).
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = '';

    /** @var array<int, int> */
    public array $selectedSucursales = [];

    public ?int $deletingId = null;

    // 'soft' = lógico (desactivar) | 'force' = físico (purga definitiva).
    public string $deleteMode = 'soft';

    // Campos del formulario de la propia empresa.
    public string $companyName = '';
    public string $companyEmail = '';
    public bool $companyActive = true;

    /**
     * Bind the company from the route (may be soft-deleted).
     */
    public function mount(Company $company): void
    {
        $this->authorize('view', $company);

        $this->companyId = $company->id;
    }

    /**
     * The company being viewed.
     */
    #[Computed]
    public function company(): Company
    {
        return Company::withTrashed()->findOrFail($this->companyId);
    }

    /**
     * Users belonging to this company (includes soft-deleted).
     */
    #[Computed]
    public function users()
    {
        $query = User::query()
            ->withTrashed()
            ->where('company_id', $this->companyId)
            ->latest('id');

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        return $query->get();
    }

    /**
     * Roles assignable to a company member (super users have no company).
     *
     * @return array<int, UserRole>
     */
    #[Computed]
    public function roleOptions(): array
    {
        return [UserRole::Admin, UserRole::Client, UserRole::Customer];
    }

    /**
     * Active branches of this company, available for assignment.
     */
    #[Computed]
    public function sucursalesDisponibles()
    {
        return $this->company()->sucursales()->orderBy('name')->get();
    }

    /**
     * Open the modal to edit the company itself.
     */
    public function editCompany(): void
    {
        $company = $this->company();
        $this->authorize('update', $company);

        $this->companyName = $company->name;
        $this->companyEmail = (string) $company->email;
        $this->companyActive = (bool) $company->active;

        Flux::modal('company-edit')->show();
    }

    /**
     * Persist changes to the company.
     */
    public function saveCompany(): void
    {
        $company = $this->company();
        $this->authorize('update', $company);

        $validated = $this->validate([
            'companyName' => [
                'required', 'string', 'max:255',
                Rule::unique('companies', 'name')->ignore($company->id),
            ],
            'companyEmail' => ['nullable', 'string', 'email', 'max:255'],
            'companyActive' => ['boolean'],
        ]);

        $company->name = $validated['companyName'];
        $company->email = $validated['companyEmail'] ?: null;
        $company->active = $validated['companyActive'];
        $company->save();

        // Refresca la propiedad calculada para reflejar los cambios.
        unset($this->company);

        Flux::modal('company-edit')->close();
        Flux::toast(variant: 'success', text: __('Empresa actualizada.'));
    }

    /**
     * Open the modal to create a new user in this company.
     */
    public function create(): void
    {
        $this->authorize('create', User::class);

        $this->resetForm();
        $this->role = UserRole::Client->value;

        Flux::modal('user-form')->show();
    }

    /**
     * Open the modal to edit a user of this company.
     */
    public function edit(int $id): void
    {
        $user = $this->resolveUser($id);
        $this->authorize('update', $user);

        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->role = $user->role->value;
        $this->selectedSucursales = $user->sucursales()->pluck('sucursales.id')->all();

        Flux::modal('user-form')->show();
    }

    /**
     * Persist a new or edited user, always within this company.
     */
    public function save(): void
    {
        $isCreating = $this->editingId === null;

        if ($isCreating) {
            $this->authorize('create', User::class);
        } else {
            $this->authorize('update', $this->resolveUser($this->editingId));
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, $this->roleOptions()))],
            'password' => $isCreating
                ? ['required', 'string', Password::default()]
                : ['nullable', 'string', Password::default()],
        ]);

        $user = $isCreating ? new User : $this->resolveUser($this->editingId);
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->company_id = $this->companyId;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        // Sincroniza las sucursales asignadas (solo las de esta empresa).
        $branchIds = $this->company()->sucursales()
            ->whereIn('sucursales.id', $this->selectedSucursales)
            ->pluck('sucursales.id')
            ->all();
        $user->sucursales()->sync($branchIds);

        Flux::modal('user-form')->close();
        $this->resetForm();

        Flux::toast(variant: 'success', text: $isCreating ? __('Usuario creado.') : __('Usuario actualizado.'));
    }

    /**
     * Ask for confirmation before deleting a user.
     *
     * @param  string  $mode  'soft' (lógico/desactivar) | 'force' (físico/purga)
     */
    public function confirmDelete(int $id, string $mode = 'soft'): void
    {
        $user = $this->resolveUser($id);
        $this->authorize($mode === 'force' ? 'forceDelete' : 'delete', $user);

        $this->deletingId = $user->id;
        $this->deleteMode = $mode === 'force' ? 'force' : 'soft';
        Flux::modal('confirm-delete')->show();
    }

    /**
     * Delete a user according to the selected mode (soft / force).
     */
    public function delete(): void
    {
        $user = $this->resolveUser($this->deletingId);

        if ($this->deleteMode === 'force') {
            $this->authorize('forceDelete', $user);
            $user->forceDelete();
            $message = __('Usuario eliminado permanentemente de la base de datos.');
        } else {
            $this->authorize('delete', $user);
            $user->delete();
            $message = __('Usuario desactivado. Su acceso ha sido revocado.');
        }

        $this->deletingId = null;
        $this->deleteMode = 'soft';
        Flux::modal('confirm-delete')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore(int $id): void
    {
        $user = $this->resolveUser($id);
        $this->authorize('restore', $user);

        $user->restore();

        Flux::toast(variant: 'success', text: __('Usuario restaurado.'));
    }

    /**
     * Resolve a user that belongs to this company (includes trashed).
     */
    protected function resolveUser(int $id): User
    {
        return User::withTrashed()
            ->where('company_id', $this->companyId)
            ->findOrFail($id);
    }

    /**
     * Reset the form state.
     */
    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'password', 'role', 'selectedSucursales']);
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div>
            <flux:button as="a" href="{{ route('empresas.index') }}" wire:navigate variant="ghost" size="sm" icon="arrow-left">
                {{ __('Empresas') }}
            </flux:button>
        </div>

        <!-- Company header -->
        <div class="rounded-xl border border-neutral-200 p-5 dark:border-neutral-700">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-4">
                    <flux:icon name="building-office-2" class="size-10 text-zinc-400" />
                    <div>
                        <flux:heading size="xl">{{ $this->company->name }}</flux:heading>
                        <flux:subheading>{{ $this->company->email ?? __('Sin email') }}</flux:subheading>
                        <div class="mt-2">
                            @if ($this->company->trashed())
                                <flux:badge size="sm" color="red">{{ __('Eliminada') }}</flux:badge>
                            @elseif (! $this->company->active)
                                <flux:badge size="sm" color="yellow">{{ __('Inactiva') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">{{ __('Activa') }}</flux:badge>
                            @endif
                        </div>
                    </div>
                </div>

                @can('update', $this->company)
                    <flux:button icon="pencil-square" wire:click="editCompany">
                        {{ __('Editar empresa') }}
                    </flux:button>
                @endcan
            </div>

            @unless ($this->company->active && ! $this->company->trashed())
                <flux:callout class="mt-4" variant="warning" icon="exclamation-triangle">
                    {{ __('Esta empresa está desactivada: sus usuarios no pueden acceder a la plataforma.') }}
                </flux:callout>
            @endunless
        </div>

        <!-- Users of this company -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="lg">{{ __('Usuarios de la empresa') }}</flux:heading>
                <flux:subheading>{{ __('Gestiona los usuarios que pertenecen a esta empresa.') }}</flux:subheading>
            </div>

            <div class="flex items-center gap-3">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="{{ __('Buscar...') }}"
                    class="w-full sm:w-64"
                />

                @can('create', App\Models\User::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">
                        {{ __('Nuevo') }}
                    </flux:button>
                @endcan
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Email') }}</flux:table.column>
                <flux:table.column>{{ __('Rol') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->users as $user)
                    <flux:table.row :key="$user->id">
                        <flux:table.cell variant="strong">{{ $user->name }}</flux:table.cell>
                        <flux:table.cell>{{ $user->email }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$user->role === App\Enums\UserRole::Super ? 'purple' : ($user->role === App\Enums\UserRole::Admin ? 'blue' : 'zinc')">
                                {{ $user->role->label() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($user->trashed())
                                <flux:badge size="sm" color="red">{{ __('Eliminado') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">{{ __('Activo') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @if ($user->trashed())
                                    @can('restore', $user)
                                        <flux:tooltip content="{{ __('Restaurar') }}">
                                            <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="restore({{ $user->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                @else
                                    @can('update', $user)
                                        <flux:tooltip content="{{ __('Editar') }}">
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $user->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                    @can('delete', $user)
                                        <flux:tooltip content="{{ __('Desactivar (borrado lógico)') }}">
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $user->id }}, 'soft')" />
                                        </flux:tooltip>
                                    @endcan
                                @endif

                                @can('forceDelete', $user)
                                    <flux:tooltip content="{{ __('Eliminar permanentemente (borrado físico)') }}">
                                        <flux:button size="sm" variant="ghost" icon="fire" class="text-red-600 dark:text-red-400" wire:click="confirmDelete({{ $user->id }}, 'force')" />
                                    </flux:tooltip>
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-center text-zinc-500">
                            {{ __('Esta empresa no tiene usuarios.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Edit company modal -->
    <flux:modal name="company-edit" class="max-w-lg" focusable>
        <form wire:submit="saveCompany" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Editar empresa') }}</flux:heading>
                <flux:subheading>{{ __('Actualiza los datos de la empresa.') }}</flux:subheading>
            </div>

            <flux:input wire:model="companyName" :label="__('Nombre')" required />
            <flux:input wire:model="companyEmail" :label="__('Email')" type="email" />
            <flux:switch wire:model="companyActive" :label="__('Activa')" />

            @unless ($companyActive)
                <flux:callout variant="warning" icon="exclamation-triangle">
                    {{ __('Si la empresa queda inactiva, sus usuarios no podrán acceder a la plataforma.') }}
                </flux:callout>
            @endunless

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Create / Edit user modal -->
    <flux:modal name="user-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $editingId ? __('Editar usuario') : __('Nuevo usuario') }}
                </flux:heading>
                <flux:subheading>{{ __('El usuario pertenecerá a :company.', ['company' => $this->company->name]) }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="email" :label="__('Email')" type="email" required />

            <flux:input
                wire:model="password"
                :label="$editingId ? __('Contraseña (dejar vacío para no cambiar)') : __('Contraseña')"
                type="password"
                viewable
                :required="! $editingId"
            />

            <flux:select wire:model="role" :label="__('Rol')" required>
                @foreach ($this->roleOptions as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            @if ($this->sucursalesDisponibles->isNotEmpty())
                <flux:field>
                    <flux:label>{{ __('Sucursales asignadas') }}</flux:label>
                    <div class="max-h-40 space-y-2 overflow-y-auto rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        @foreach ($this->sucursalesDisponibles as $sucursal)
                            <flux:checkbox wire:model="selectedSucursales" value="{{ $sucursal->id }}" :label="$sucursal->name" />
                        @endforeach
                    </div>
                    <flux:description>{{ __('Un usuario puede pertenecer a una o varias sucursales.') }}</flux:description>
                </flux:field>
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Delete confirmation modal -->
    <flux:modal name="confirm-delete" class="max-w-md" focusable>
        <div class="space-y-6">
            <div>
                @if ($deleteMode === 'force')
                    <flux:heading size="lg">{{ __('¿Eliminar permanentemente?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('Borrado FÍSICO: el usuario se eliminará por completo de la base de datos. Esta acción NO se puede deshacer.') }}
                    </flux:subheading>
                @else
                    <flux:heading size="lg">{{ __('¿Desactivar usuario?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('Borrado LÓGICO: el usuario no podrá acceder, pero sus datos se conservan y puede restaurarse.') }}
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
