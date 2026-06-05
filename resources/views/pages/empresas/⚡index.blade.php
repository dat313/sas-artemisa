<?php

use App\Models\Company;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Empresas')] class extends Component {
    use AuthorizesRequests;

    public string $search = '';

    public ?int $editingId = null;

    // Form fields.
    public string $name = '';
    public string $email = '';
    public bool $active = true;

    public ?int $deletingId = null;

    // 'soft' = lógico (desactivar) | 'force' = físico (purga definitiva).
    public string $deleteMode = 'soft';

    /**
     * Companies, including soft-deleted, with user counts.
     */
    #[Computed]
    public function companies()
    {
        $query = Company::query()
            ->withTrashed()
            ->withCount('users')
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
     * Open the modal to create a new company.
     */
    public function create(): void
    {
        $this->authorize('create', Company::class);

        $this->resetForm();
        Flux::modal('company-form')->show();
    }

    /**
     * Open the modal to edit an existing company.
     */
    public function edit(int $id): void
    {
        $company = $this->resolveCompany($id);
        $this->authorize('update', $company);

        $this->editingId = $company->id;
        $this->name = $company->name;
        $this->email = (string) $company->email;
        $this->active = (bool) $company->active;

        Flux::modal('company-form')->show();
    }

    /**
     * Persist a new or edited company.
     */
    public function save(): void
    {
        $isCreating = $this->editingId === null;

        if ($isCreating) {
            $this->authorize('create', Company::class);
        } else {
            $this->authorize('update', $this->resolveCompany($this->editingId));
        }

        $validated = $this->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('companies', 'name')->ignore($this->editingId),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'active' => ['boolean'],
        ]);

        $company = $isCreating ? new Company : $this->resolveCompany($this->editingId);
        $company->name = $validated['name'];
        $company->email = $validated['email'] ?: null;
        $company->active = $validated['active'];
        $company->save();

        Flux::modal('company-form')->close();
        $this->resetForm();

        Flux::toast(variant: 'success', text: $isCreating ? __('Empresa creada.') : __('Empresa actualizada.'));
    }

    /**
     * Ask for confirmation before deleting a company.
     *
     * @param  string  $mode  'soft' (lógico/desactivar) | 'force' (físico/purga)
     */
    public function confirmDelete(int $id, string $mode = 'soft'): void
    {
        $company = $this->resolveCompany($id);
        $this->authorize($mode === 'force' ? 'forceDelete' : 'delete', $company);

        $this->deletingId = $company->id;
        $this->deleteMode = $mode === 'force' ? 'force' : 'soft';
        Flux::modal('confirm-delete')->show();
    }

    /**
     * Delete a company according to the selected mode (soft / force).
     */
    public function delete(): void
    {
        $company = $this->resolveCompany($this->deletingId);

        if ($this->deleteMode === 'force') {
            $this->authorize('forceDelete', $company);
            $company->forceDelete();
            $message = __('Empresa eliminada permanentemente de la base de datos.');
        } else {
            $this->authorize('delete', $company);
            $company->delete();
            $message = __('Empresa desactivada.');
        }

        $this->deletingId = null;
        $this->deleteMode = 'soft';
        Flux::modal('confirm-delete')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    /**
     * Restore a soft-deleted company.
     */
    public function restore(int $id): void
    {
        $company = $this->resolveCompany($id);
        $this->authorize('restore', $company);

        $company->restore();

        Flux::toast(variant: 'success', text: __('Empresa restaurada.'));
    }

    /**
     * Resolve a company by id (includes trashed). Authorization enforced at call site.
     */
    protected function resolveCompany(int $id): Company
    {
        return Company::withTrashed()->findOrFail($id);
    }

    /**
     * Reset the form state.
     */
    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'email', 'active']);
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Empresas') }}</flux:heading>
                <flux:subheading>{{ __('Gestiona las empresas de la plataforma.') }}</flux:subheading>
            </div>

            <div class="flex items-center gap-3">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="{{ __('Buscar...') }}"
                    class="w-full sm:w-64"
                />

                @can('create', App\Models\Company::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">
                        {{ __('Nueva') }}
                    </flux:button>
                @endcan
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nombre') }}</flux:table.column>
                <flux:table.column>{{ __('Email') }}</flux:table.column>
                <flux:table.column>{{ __('Usuarios') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->companies as $company)
                    <flux:table.row :key="$company->id">
                        <flux:table.cell variant="strong">{{ $company->name }}</flux:table.cell>
                        <flux:table.cell>{{ $company->email ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $company->users_count }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($company->trashed())
                                <flux:badge size="sm" color="red">{{ __('Eliminada') }}</flux:badge>
                            @elseif (! $company->active)
                                <flux:badge size="sm" color="yellow">{{ __('Inactiva') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="green">{{ __('Activa') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            <div class="flex justify-end gap-1">
                                @can('view', $company)
                                    <flux:tooltip content="{{ __('Ver detalle y usuarios') }}">
                                        <flux:button as="a" href="{{ route('empresas.show', $company) }}" wire:navigate size="sm" variant="ghost" icon="eye" />
                                    </flux:tooltip>
                                @endcan

                                @if ($company->trashed())
                                    @can('restore', $company)
                                        <flux:tooltip content="{{ __('Restaurar') }}">
                                            <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="restore({{ $company->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                @else
                                    @can('update', $company)
                                        <flux:tooltip content="{{ __('Editar') }}">
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $company->id }})" />
                                        </flux:tooltip>
                                    @endcan
                                    @can('delete', $company)
                                        <flux:tooltip content="{{ __('Desactivar (borrado lógico)') }}">
                                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="confirmDelete({{ $company->id }}, 'soft')" />
                                        </flux:tooltip>
                                    @endcan
                                @endif

                                @can('forceDelete', $company)
                                    <flux:tooltip content="{{ __('Eliminar permanentemente (borrado físico)') }}">
                                        <flux:button size="sm" variant="ghost" icon="fire" class="text-red-600 dark:text-red-400" wire:click="confirmDelete({{ $company->id }}, 'force')" />
                                    </flux:tooltip>
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-center text-zinc-500">
                            {{ __('No hay empresas para mostrar.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Create / Edit modal -->
    <flux:modal name="company-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">
                    {{ $editingId ? __('Editar empresa') : __('Nueva empresa') }}
                </flux:heading>
                <flux:subheading>{{ __('Completa los datos de la empresa.') }}</flux:subheading>
            </div>

            <flux:input wire:model="name" :label="__('Nombre')" required />
            <flux:input wire:model="email" :label="__('Email')" type="email" />
            <flux:switch wire:model="active" :label="__('Activa')" />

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
                        {{ __('Borrado FÍSICO: la empresa se eliminará por completo de la base de datos. Esta acción NO se puede deshacer.') }}
                    </flux:subheading>
                @else
                    <flux:heading size="lg">{{ __('¿Desactivar empresa?') }}</flux:heading>
                    <flux:subheading>
                        {{ __('Borrado LÓGICO: la empresa se conserva y puede restaurarse.') }}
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
