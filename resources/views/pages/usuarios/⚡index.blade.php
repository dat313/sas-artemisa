<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Usuarios')] class extends Component {
    use AuthorizesRequests;

    public string $search = '';

    public ?int $editingId = null;

    // Form fields.
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = '';
    public ?int $company_id = null;

    public ?int $deletingId = null;

    // 'soft' = lógico (desactivar) | 'force' = físico (purga definitiva).
    public string $deleteMode = 'soft';

    /**
     * The acting (authenticated) user.
     */
    protected function actor(): User
    {
        return Auth::user();
    }

    /**
     * Users visible to the actor (company-scoped for non-super roles).
     */
    #[Computed]
    public function users()
    {
        $query = User::query()
            ->withTrashed()
            ->with('company')
            ->latest('id');

        if (! $this->actor()->isSuper()) {
            $query->where('company_id', $this->actor()->company_id);
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        return $query->get();
    }

    /**
     * Companies the actor may assign users to.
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
     * Roles the actor may assign.
     *
     * @return array<int, UserRole>
     */
    #[Computed]
    public function roleOptions(): array
    {
        if ($this->actor()->isSuper()) {
            return UserRole::cases();
        }

        // Admins cannot create super users.
        return [UserRole::Admin, UserRole::Client, UserRole::Customer];
    }

    /**
     * Open the modal to create a new user.
     */
    public function create(): void
    {
        $this->authorize('create', User::class);

        $this->resetForm();
        $this->role = UserRole::Client->value;

        // Admins always create within their own company.
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;
        }

        Flux::modal('user-form')->show();
    }

    /**
     * Open the modal to edit an existing user.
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
        $this->company_id = $user->company_id;

        Flux::modal('user-form')->show();
    }

    /**
     * Persist a new or edited user.
     */
    public function save(): void
    {
        $isCreating = $this->editingId === null;

        if ($isCreating) {
            $this->authorize('create', User::class);
        } else {
            $this->authorize('update', $this->resolveUser($this->editingId));
        }

        // Server-side scoping: admins are locked to their own company and
        // cannot assign the super role.
        if (! $this->actor()->isSuper()) {
            $this->company_id = $this->actor()->company_id;

            if ($this->role === UserRole::Super->value) {
                $this->role = UserRole::Admin->value;
            }
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'company_id' => ['nullable', 'exists:companies,id'],
            'password' => $isCreating
                ? ['required', 'string', Password::default()]
                : ['nullable', 'string', Password::default()],
        ]);

        if ($isCreating) {
            $user = new User;
        } else {
            $user = $this->resolveUser($this->editingId);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->company_id = $validated['company_id'] ?? null;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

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
     * Delete a user according to the selected mode:
     *  - soft: logical delete (deactivate), blocks access, restorable.
     *  - force: physical delete, permanently wipes the record.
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
     * Restore a soft-deleted user (re-enables access).
     */
    public function restore(int $id): void
    {
        $user = $this->resolveUser($id);
        $this->authorize('restore', $user);

        $user->restore();

        Flux::toast(variant: 'success', text: __('Usuario restaurado.'));
    }

    /**
     * Resolve a user by id (includes trashed). Authorization (including
     * company scoping) is always enforced by the UserPolicy at the call site.
     */
    protected function resolveUser(int $id): User
    {
        return User::withTrashed()->findOrFail($id);
    }

    /**
     * Reset the form state.
     */
    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'password', 'role', 'company_id']);
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Usuarios') }}</flux:heading>
                <flux:subheading>
                    @if ($this->actor()->isSuper())
                        {{ __('Gestiona los usuarios de todas las empresas.') }}
                    @else
                        {{ __('Gestiona los usuarios de tu empresa.') }}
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
                <flux:table.column>{{ __('Empresa') }}</flux:table.column>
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
                        <flux:table.cell>{{ $user->company?->name ?? '—' }}</flux:table.cell>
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
                        <flux:table.cell colspan="6" class="text-center text-zinc-500">
                            {{ __('No hay usuarios para mostrar.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Create / Edit modal -->
    <flux:modal name="user-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $editingId ? __('Editar usuario') : __('Nuevo usuario') }}
                </flux:heading>
                <flux:subheading>{{ __('Completa los datos del usuario.') }}</flux:subheading>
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

            @if ($this->actor()->isSuper())
                <flux:select wire:model="company_id" :label="__('Empresa')">
                    <flux:select.option value="">{{ __('Sin empresa') }}</flux:select.option>
                    @foreach ($this->companies as $company)
                        <flux:select.option value="{{ $company->id }}">{{ $company->name }}</flux:select.option>
                    @endforeach
                </flux:select>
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
