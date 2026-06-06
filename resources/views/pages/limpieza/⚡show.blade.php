<?php

use App\Enums\CleaningCardStatus;
use App\Models\CleaningCard;
use App\Services\Clinical\CleaningService;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tarjeta de limpieza')] class extends Component {
    use AuthorizesRequests;

    public int $cardId;
    public string $cleaningNotes = '';
    public string $actionReason = '';

    public function mount(CleaningCard $cleaning_card): void
    {
        $this->authorize('view', $cleaning_card);
        $this->cardId = $cleaning_card->id;
    }

    protected function actor()
    {
        return Auth::user();
    }

    #[Computed]
    public function card(): CleaningCard
    {
        return CleaningCard::with([
            'service', 'branch', 'procedureResponsible', 'cleaningResponsible',
            'items.instrument', 'supplies.product', 'statusHistory.changedBy', 'processLogs.user',
        ])->findOrFail($this->cardId);
    }

    public function start(CleaningService $svc): void
    {
        $card = $this->card();
        $this->authorize('process', $card);
        $this->run(fn () => $svc->startCleaning($card, $this->actor()->id));
    }

    public function completeCleaning(CleaningService $svc): void
    {
        $card = $this->card();
        $this->authorize('process', $card);
        $this->run(fn () => $svc->completeCleaning($card, $this->actor()->id, $this->cleaningNotes ?: null));
    }

    public function completeSterilization(CleaningService $svc): void
    {
        $card = $this->card();
        $this->authorize('process', $card);
        $this->run(fn () => $svc->completeSterilization($card, $this->actor()->id));
    }

    public function reject(CleaningService $svc): void
    {
        $card = $this->card();
        $this->authorize('process', $card);
        $this->validate(['actionReason' => ['required', 'string', 'max:255']]);
        $this->run(fn () => $svc->reject($card, $this->actor()->id, $this->actionReason));
        Flux::modal('reject-card')->close();
    }

    public function cancel(CleaningService $svc): void
    {
        $card = $this->card();
        $this->authorize('process', $card);
        $this->validate(['actionReason' => ['required', 'string', 'max:255']]);
        $this->run(fn () => $svc->cancel($card, $this->actor()->id, $this->actionReason));
        Flux::modal('cancel-card')->close();
    }

    public function reportDamaged(int $instrumentId, CleaningService $svc): void
    {
        $card = $this->card();
        $this->authorize('report', $card);
        $svc->reportDamaged($card, $instrumentId, $this->actor()->id);
        unset($this->card);
        Flux::toast(variant: 'success', text: __('Instrumental reportado como dañado.'));
    }

    protected function run(callable $fn): void
    {
        try {
            $fn();
            unset($this->card);
            Flux::toast(variant: 'success', text: __('Tarjeta actualizada.'));
        } catch (RuntimeException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());
        }
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Tarjeta') }} {{ $this->card->card_number }}</flux:heading>
                <flux:subheading>
                    {{ $this->card->service?->name ?? __('Sin servicio') }} ·
                    {{ $this->card->branch?->name }} ·
                    {{ $this->card->procedure_finished_at?->format('Y-m-d H:i') }}
                </flux:subheading>
            </div>
            <flux:button as="a" href="{{ route('limpieza.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Tarjetas') }}</flux:button>
        </div>

        <!-- Status + actions -->
        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
            <flux:badge :color="$this->card->status->color()">{{ $this->card->status->label() }}</flux:badge>
            <flux:text class="text-sm text-zinc-500">
                {{ __('Responsable limpieza') }}: {{ $this->card->cleaningResponsible?->name ?? '—' }}
            </flux:text>
            <flux:spacer />
            @can('process', $this->card)
                @if ($this->card->status === App\Enums\CleaningCardStatus::PendienteLimpieza)
                    <flux:button size="sm" variant="primary" icon="play" wire:click="start">{{ __('Iniciar limpieza') }}</flux:button>
                @elseif ($this->card->status === App\Enums\CleaningCardStatus::EnLimpieza)
                    <flux:button size="sm" variant="primary" icon="check" wire:click="completeCleaning">{{ __('Completar limpieza') }}</flux:button>
                @elseif ($this->card->status === App\Enums\CleaningCardStatus::LimpiezaCompletada)
                    <flux:button size="sm" variant="primary" icon="sparkles" wire:click="completeSterilization">{{ __('Completar esterilización') }}</flux:button>
                @endif
                @unless ($this->card->status->isClosed())
                    <flux:button size="sm" variant="ghost" icon="x-circle" x-on:click="$flux.modal('reject-card').show()">{{ __('Rechazar') }}</flux:button>
                    <flux:button size="sm" variant="ghost" icon="trash" x-on:click="$flux.modal('cancel-card').show()">{{ __('Cancelar') }}</flux:button>
                @endunless
            @endcan
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Instruments -->
            <div>
                <flux:heading size="lg" class="mb-2">{{ __('Instrumental') }}</flux:heading>
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Instrumento') }}</flux:table.column>
                        <flux:table.column>{{ __('Cant.') }}</flux:table.column>
                        <flux:table.column>{{ __('Estado') }}</flux:table.column>
                        <flux:table.column />
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->card->items as $item)
                            <flux:table.row :key="$item->id">
                                <flux:table.cell variant="strong">{{ $item->instrument?->name }}</flux:table.cell>
                                <flux:table.cell>{{ $item->quantity }}</flux:table.cell>
                                <flux:table.cell><flux:badge size="sm" :color="$item->status->color()">{{ $item->status->label() }}</flux:badge></flux:table.cell>
                                <flux:table.cell class="text-end">
                                    @can('report', $this->card)
                                        @unless ($this->card->status->isClosed())
                                            <flux:tooltip content="{{ __('Reportar dañado') }}">
                                                <flux:button size="sm" variant="ghost" icon="exclamation-triangle" wire:click="reportDamaged({{ $item->instrument_id }})" wire:confirm="{{ __('¿Marcar como dañado?') }}" />
                                            </flux:tooltip>
                                        @endunless
                                    @endcan
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="4" class="text-center text-zinc-500">{{ __('Sin instrumental.') }}</flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>

                <flux:heading size="lg" class="mb-2 mt-6">{{ __('Insumos consumidos') }}</flux:heading>
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Insumo') }}</flux:table.column>
                        <flux:table.column>{{ __('Cant.') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->card->supplies as $sup)
                            <flux:table.row :key="$sup->id">
                                <flux:table.cell>{{ $sup->product?->name }}</flux:table.cell>
                                <flux:table.cell>{{ rtrim(rtrim(number_format((float) $sup->quantity_used, 3, '.', ''), '0'), '.') }}</flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row><flux:table.cell colspan="2" class="text-center text-zinc-500">{{ __('Sin insumos.') }}</flux:table.cell></flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            <!-- History -->
            <div>
                <flux:heading size="lg" class="mb-2">{{ __('Historial y auditoría') }}</flux:heading>
                <div class="space-y-2">
                    @foreach ($this->card->processLogs as $log)
                        <div class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">{{ $log->description }}</span>
                                <span class="text-zinc-500">{{ $log->created_at->format('Y-m-d H:i') }}</span>
                            </div>
                            <div class="text-zinc-400">{{ $log->user?->name }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <flux:modal name="reject-card" class="max-w-md" focusable>
        <form wire:submit="reject" class="space-y-5">
            <flux:heading size="lg">{{ __('Rechazar tarjeta') }}</flux:heading>
            <flux:input wire:model="actionReason" :label="__('Motivo')" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Volver') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" type="submit">{{ __('Rechazar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="cancel-card" class="max-w-md" focusable>
        <form wire:submit="cancel" class="space-y-5">
            <flux:heading size="lg">{{ __('Cancelar tarjeta') }}</flux:heading>
            <flux:input wire:model="actionReason" :label="__('Motivo')" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Volver') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" type="submit">{{ __('Cancelar tarjeta') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
