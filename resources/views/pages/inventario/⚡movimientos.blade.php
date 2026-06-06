<?php

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\InventoryMovement;
use App\Services\Inventory\StockService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Movimientos de inventario')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $filterType = '';
    public string $filterStatus = '';

    public ?int $revertingId = null;

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function canSeeCosts(): bool
    {
        return $this->actor()->hasPermission('inventario.costos');
    }

    #[Computed]
    public function canRevert(): bool
    {
        return $this->actor()->hasPermission('inventario.ajuste');
    }

    #[Computed]
    public function movements()
    {
        return InventoryMovement::query()
            ->with(['product', 'branch', 'user'])
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->when($this->filterType !== '', fn ($q) => $q->where('movement_type', $this->filterType))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->search !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$this->search}%")->orWhere('sku', 'like', "%{$this->search}%")))
            ->latest('id')
            ->paginate(20);
    }

    /** @return array<int, MovementType> */
    #[Computed]
    public function movementTypes(): array
    {
        return MovementType::cases();
    }

    public function revert(int $id, StockService $stock): void
    {
        abort_unless($this->canRevert, 403);

        $movement = InventoryMovement::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);

        if (! $movement->isReversible()) {
            Flux::toast(variant: 'warning', text: __('Este movimiento no puede revertirse.'));

            return;
        }

        $stock->revertMovement($movement, $this->actor()->id);
        unset($this->movements);
        Flux::toast(variant: 'success', text: __('Movimiento revertido.'));
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Movimientos de inventario') }}</flux:heading>
                <flux:subheading>{{ __('Historial completo. Los movimientos no se eliminan: se revierten.') }}</flux:subheading>
            </div>
            <flux:button as="a" href="{{ route('inventario.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Inventario') }}</flux:button>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="{{ __('Producto o SKU...') }}" class="w-full sm:w-64" />
            <flux:select wire:model.live="filterType" :label="__('Tipo')" class="w-52">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                @foreach ($this->movementTypes as $t)
                    <flux:select.option value="{{ $t->value }}">{{ $t->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="filterStatus" :label="__('Estatus')" class="w-40">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                <flux:select.option value="aplicado">{{ __('Aplicado') }}</flux:select.option>
                <flux:select.option value="revertido">{{ __('Revertido') }}</flux:select.option>
            </flux:select>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Fecha') }}</flux:table.column>
                <flux:table.column>{{ __('Producto') }}</flux:table.column>
                <flux:table.column>{{ __('Sucursal') }}</flux:table.column>
                <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                <flux:table.column>{{ __('Cantidad') }}</flux:table.column>
                @if ($this->canSeeCosts)
                    <flux:table.column>{{ __('Costo total') }}</flux:table.column>
                @endif
                <flux:table.column>{{ __('Usuario') }}</flux:table.column>
                <flux:table.column>{{ __('Estatus') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->movements as $m)
                    <flux:table.row :key="$m->id">
                        <flux:table.cell class="text-sm">{{ $m->created_at->format('Y-m-d H:i') }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $m->product?->name }}</flux:table.cell>
                        <flux:table.cell>{{ $m->branch?->name }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" color="blue">{{ $m->movement_type->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ rtrim(rtrim(number_format((float) $m->quantity, 3, '.', ''), '0'), '.') }}</flux:table.cell>
                        @if ($this->canSeeCosts)
                            <flux:table.cell>{{ $m->total_cost !== null ? '$'.number_format((float) $m->total_cost, 2) : '—' }}</flux:table.cell>
                        @endif
                        <flux:table.cell class="text-sm">{{ $m->user?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$m->status === App\Enums\MovementStatus::Aplicado ? 'green' : 'zinc'">{{ $m->status->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            @if ($this->canRevert && $m->isReversible())
                                <flux:tooltip content="{{ __('Revertir') }}">
                                    <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="revert({{ $m->id }})" wire:confirm="{{ __('¿Revertir este movimiento?') }}" />
                                </flux:tooltip>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="9" class="text-center text-zinc-500">{{ __('No hay movimientos.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        <div>{{ $this->movements->links() }}</div>
    </div>
</div>
