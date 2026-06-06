<?php

use App\Enums\CleaningCardStatus;
use App\Models\CleaningCard;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tarjetas de limpieza')] class extends Component {
    public string $filterStatus = '';
    public string $search = '';

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function cards()
    {
        return CleaningCard::query()
            ->with(['service', 'procedureResponsible', 'branch'])
            ->withCount('items')
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->search !== '', fn ($q) => $q->where('card_number', 'like', "%{$this->search}%"))
            ->latest('id')->get();
    }

    /** @return array<int, CleaningCardStatus> */
    #[Computed]
    public function statuses(): array
    {
        return CleaningCardStatus::cases();
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div>
            <flux:heading size="xl">{{ __('Tarjetas de limpieza') }}</flux:heading>
            <flux:subheading>{{ __('Instrumental por limpiar y esterilizar.') }}</flux:subheading>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="{{ __('N° de tarjeta...') }}" class="w-full sm:w-56" />
            <flux:select wire:model.live="filterStatus" :label="__('Estado')" class="w-56">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                @foreach ($this->statuses as $s)
                    <flux:select.option value="{{ $s->value }}">{{ $s->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Tarjeta') }}</flux:table.column>
                <flux:table.column>{{ __('Procedimiento') }}</flux:table.column>
                <flux:table.column>{{ __('Servicio') }}</flux:table.column>
                <flux:table.column>{{ __('Responsable') }}</flux:table.column>
                <flux:table.column>{{ __('Instrumentos') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->cards as $card)
                    <flux:table.row :key="$card->id">
                        <flux:table.cell variant="strong" class="font-mono">{{ $card->card_number }}</flux:table.cell>
                        <flux:table.cell class="text-sm">{{ $card->procedure_finished_at?->format('Y-m-d H:i') }}</flux:table.cell>
                        <flux:table.cell>{{ $card->service?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $card->procedureResponsible?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $card->items_count }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$card->status->color()">{{ $card->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <flux:button as="a" href="{{ route('limpieza.show', $card) }}" wire:navigate size="sm" variant="ghost" icon="eye">{{ __('Abrir') }}</flux:button>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7" class="text-center text-zinc-500">{{ __('Sin tarjetas.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</div>
