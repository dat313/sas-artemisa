<?php

use App\Models\Espacio;
use App\Models\SpaceBlock;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Bloqueos de horario')] class extends Component {
    use AuthorizesRequests;

    public ?int $espacioId = null;
    public string $date = '';
    public string $startTime = '09:00';
    public string $endTime = '11:00';
    public string $reason = '';

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function blocks()
    {
        return SpaceBlock::query()
            ->with(['espacio', 'user'])
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->orderByDesc('start_at')->get();
    }

    #[Computed]
    public function spaces()
    {
        return Espacio::query()
            ->with('sucursal')
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->whereHas('sucursal', fn ($s) => $s->where('company_id', $cid)))
            ->orderBy('name')->get();
    }

    public function create(): void
    {
        $this->authorize('create', SpaceBlock::class);
        $this->reset(['espacioId', 'reason']);
        $this->date = now()->format('Y-m-d');
        $this->startTime = '09:00';
        $this->endTime = '11:00';
        $this->resetValidation();
        Flux::modal('block-form')->show();
    }

    public function save(): void
    {
        $this->authorize('create', SpaceBlock::class);

        $validated = $this->validate([
            'espacioId' => ['required', 'exists:espacios,id'],
            'date' => ['required', 'date'],
            'startTime' => ['required'],
            'endTime' => ['required'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $space = Espacio::with('sucursal')->findOrFail($this->espacioId);
        $start = Carbon::parse($this->date.' '.$this->startTime);
        $end = Carbon::parse($this->date.' '.$this->endTime);

        if ($end->lessThanOrEqualTo($start)) {
            $this->addError('endTime', __('La hora de fin debe ser posterior a la de inicio.'));

            return;
        }

        SpaceBlock::create([
            'company_id' => $space->sucursal->company_id,
            'espacio_id' => $space->id,
            'start_at' => $start,
            'end_at' => $end,
            'reason' => $this->reason ?: 'Mantenimiento',
            'user_id' => $this->actor()->id,
        ]);

        // Advertir si el bloqueo se cruza con reservas abiertas existentes.
        $overlap = $space->reservations()
            ->whereIn('status', ['pendiente', 'confirmada'])
            ->where('start_at', '<', $end)->where('end_at', '>', $start)->count();

        Flux::modal('block-form')->close();
        unset($this->blocks);

        if ($overlap > 0) {
            Flux::toast(variant: 'warning', text: __('Bloqueo creado. Atención: se cruza con :n reserva(s) existente(s).', ['n' => $overlap]));
        } else {
            Flux::toast(variant: 'success', text: __('Bloqueo creado.'));
        }
    }

    public function delete(int $id): void
    {
        $block = SpaceBlock::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
        $this->authorize('delete', $block);
        $block->delete();
        unset($this->blocks);
        Flux::toast(variant: 'success', text: __('Bloqueo eliminado.'));
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Bloqueos de horario') }}</flux:heading>
                <flux:subheading>{{ __('Rangos no disponibles (mantenimiento u otros).') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                @can('create', App\Models\SpaceBlock::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nuevo bloqueo') }}</flux:button>
                @endcan
                <flux:button as="a" href="{{ route('reservas.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Reservas') }}</flux:button>
            </div>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Espacio') }}</flux:table.column>
                <flux:table.column>{{ __('Inicio') }}</flux:table.column>
                <flux:table.column>{{ __('Fin') }}</flux:table.column>
                <flux:table.column>{{ __('Motivo') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->blocks as $b)
                    <flux:table.row :key="$b->id">
                        <flux:table.cell variant="strong">{{ $b->espacio?->name }}</flux:table.cell>
                        <flux:table.cell class="text-sm">{{ $b->start_at->format('Y-m-d H:i') }}</flux:table.cell>
                        <flux:table.cell class="text-sm">{{ $b->end_at->format('Y-m-d H:i') }}</flux:table.cell>
                        <flux:table.cell>{{ $b->reason }}</flux:table.cell>
                        <flux:table.cell class="text-end">
                            @can('delete', $b)
                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $b->id }})" wire:confirm="{{ __('¿Eliminar bloqueo?') }}" />
                            @endcan
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="5" class="text-center text-zinc-500">{{ __('Sin bloqueos.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="block-form" class="max-w-lg" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ __('Nuevo bloqueo') }}</flux:heading>
            <flux:select wire:model="espacioId" :label="__('Espacio')" required>
                <flux:select.option value="">{{ __('Selecciona...') }}</flux:select.option>
                @foreach ($this->spaces as $s)
                    <flux:select.option value="{{ $s->id }}">{{ $s->name }} ({{ $s->sucursal?->name }})</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid grid-cols-3 gap-4">
                <flux:input type="date" wire:model="date" :label="__('Fecha')" required />
                <flux:input type="time" wire:model="startTime" :label="__('Inicio')" required />
                <flux:input type="time" wire:model="endTime" :label="__('Fin')" required />
            </div>
            <flux:input wire:model="reason" :label="__('Motivo')" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
