<?php

use App\Enums\RecurrenceFrequency;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationConflictException;
use App\Models\Espacio;
use App\Models\Instrument;
use App\Models\InventoryProduct;
use App\Models\Reservation;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\Clinical\ProcedureService;
use App\Services\Reservation\ReservationService;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Reservas')] class extends Component {
    use AuthorizesRequests;

    // Filters.
    public string $filterBranch = '';
    public string $filterSpace = '';
    public string $filterStatus = '';
    public string $filterResponsible = '';
    public string $filterDate = '';

    // Form.
    public ?int $editingId = null;
    public ?int $spaceId = null;
    public string $date = '';
    public string $startTime = '09:00';
    public string $endTime = '10:00';
    public ?int $patientId = null;
    public string $patientName = '';
    public ?int $responsibleId = null;
    public string $reason = '';
    public string $notes = '';
    public string $recurrenceFreq = '';
    public int $recurrenceCount = 4;

    // Cancel.
    public ?int $cancelId = null;
    public string $cancelReason = '';

    // History.
    public ?int $historyId = null;

    // Close procedure.
    public ?int $closingId = null;
    public string $procedureNotes = '';
    /** @var array<int, array{instrument_id:?int, qty:int}> */
    public array $closeInstrumentRows = [];
    /** @var array<int, array{product_id:?int, qty:float}> */
    public array $closeSupplyRows = [];

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function reservations()
    {
        return Reservation::query()
            ->with(['space', 'branch', 'responsible', 'patient'])
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->when($this->filterBranch !== '', fn ($q) => $q->where('branch_id', $this->filterBranch))
            ->when($this->filterSpace !== '', fn ($q) => $q->where('space_id', $this->filterSpace))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterResponsible !== '', fn ($q) => $q->where('responsible_user_id', $this->filterResponsible))
            ->when($this->filterDate !== '', fn ($q) => $q->whereDate('start_at', $this->filterDate))
            ->orderBy('start_at')
            ->get();
    }

    #[Computed]
    public function branches()
    {
        return Sucursal::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->where('active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function spaces()
    {
        return Espacio::query()
            ->with('sucursal')
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->whereHas('sucursal', fn ($s) => $s->where('company_id', $cid)))
            ->where('active', true)->where('status', 'activo')
            ->orderBy('name')->get();
    }

    #[Computed]
    public function companyUsers()
    {
        return User::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->orderBy('name')->get();
    }

    /** @return array<int, ReservationStatus> */
    #[Computed]
    public function statuses(): array
    {
        return ReservationStatus::cases();
    }

    /** @return array<int, RecurrenceFrequency> */
    #[Computed]
    public function frequencies(): array
    {
        return RecurrenceFrequency::cases();
    }

    #[Computed]
    public function historyEntries()
    {
        if ($this->historyId === null) {
            return collect();
        }

        return Reservation::find($this->historyId)?->statusHistory()->with('user')->get() ?? collect();
    }

    public function create(): void
    {
        $this->authorize('create', Reservation::class);
        $this->reset(['editingId', 'spaceId', 'patientId', 'patientName', 'responsibleId', 'reason', 'notes', 'recurrenceFreq']);
        $this->date = $this->filterDate ?: now()->format('Y-m-d');
        $this->startTime = '09:00';
        $this->endTime = '10:00';
        $this->recurrenceCount = 4;
        $this->resetValidation();
        Flux::modal('reservation-form')->show();
    }

    public function edit(int $id): void
    {
        $r = $this->resolve($id);
        $this->authorize('update', $r);

        $this->editingId = $r->id;
        $this->spaceId = $r->space_id;
        $this->date = $r->start_at->format('Y-m-d');
        $this->startTime = $r->start_at->format('H:i');
        $this->endTime = $r->end_at->format('H:i');
        $this->patientId = $r->patient_id;
        $this->patientName = (string) $r->patient_name;
        $this->responsibleId = $r->responsible_user_id;
        $this->reason = (string) $r->reason;
        $this->notes = (string) $r->notes;
        $this->recurrenceFreq = '';
        $this->resetValidation();
        Flux::modal('reservation-form')->show();
    }

    public function save(ReservationService $service): void
    {
        $isCreating = $this->editingId === null;
        $isCreating ? $this->authorize('create', Reservation::class) : $this->authorize('update', $this->resolve($this->editingId));

        $validated = $this->validate([
            'spaceId' => ['required', 'exists:espacios,id'],
            'date' => ['required', 'date'],
            'startTime' => ['required'],
            'endTime' => ['required'],
            'patientId' => ['nullable', 'exists:users,id'],
            'patientName' => ['nullable', 'string', 'max:255'],
            'responsibleId' => ['nullable', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $space = Espacio::with('sucursal')->findOrFail($this->spaceId);
        $start = Carbon::parse($this->date.' '.$this->startTime);
        $end = Carbon::parse($this->date.' '.$this->endTime);

        try {
            if ($isCreating) {
                $payload = [
                    'company_id' => $space->sucursal->company_id,
                    'branch_id' => $space->sucursal_id,
                    'space_id' => $space->id,
                    'patient_id' => $this->patientId,
                    'patient_name' => $this->patientName ?: null,
                    'reserved_by_user_id' => $this->actor()->id,
                    'responsible_user_id' => $this->responsibleId,
                    'reason' => $this->reason ?: null,
                    'notes' => $this->notes ?: null,
                    'start_at' => $start,
                    'end_at' => $end,
                ];

                if ($this->recurrenceFreq !== '') {
                    $result = $service->createRecurring($payload, RecurrenceFrequency::from($this->recurrenceFreq), 1, max(1, $this->recurrenceCount));
                    $msg = count($result['created']).' reserva(s) creadas';
                    if ($result['skipped']) {
                        $msg .= ', '.count($result['skipped']).' omitidas por conflicto';
                    }
                } else {
                    $service->create($payload);
                    $msg = __('Reserva creada.');
                }
            } else {
                $r = $this->resolve($this->editingId);
                if (! $r->start_at->equalTo($start) || ! $r->end_at->equalTo($end)) {
                    $service->reschedule($r, $start, $end, $this->actor()->id);
                }
                $r->update([
                    'patient_id' => $this->patientId,
                    'patient_name' => $this->patientName ?: null,
                    'responsible_user_id' => $this->responsibleId,
                    'reason' => $this->reason ?: null,
                    'notes' => $this->notes ?: null,
                ]);
                $msg = __('Reserva actualizada.');
            }
        } catch (ReservationConflictException $e) {
            $this->addError('startTime', $e->getMessage());

            return;
        }

        Flux::modal('reservation-form')->close();
        unset($this->reservations);
        Flux::toast(variant: 'success', text: $msg);
    }

    public function confirm(int $id, ReservationService $service): void
    {
        $r = $this->resolve($id);
        $this->authorize('update', $r);
        $service->confirm($r, $this->actor()->id);
        unset($this->reservations);
        Flux::toast(variant: 'success', text: __('Reserva confirmada.'));
    }

    /**
     * Open the close-procedure modal, prefilled with the service's suggested
     * supplies and instruments (editable before confirming).
     */
    public function openClose(int $id): void
    {
        $r = $this->resolve($id);
        $this->authorize('complete', $r);

        $this->closingId = $r->id;
        $this->procedureNotes = '';
        $this->closeInstrumentRows = [];
        $this->closeSupplyRows = [];

        $r->loadMissing('service.supplyItems', 'service.instrumentItems');
        if ($r->service) {
            $this->closeSupplyRows = $r->service->supplyItems
                ->map(fn ($i) => ['product_id' => $i->product_id, 'qty' => (float) $i->suggested_quantity])->all();
            $this->closeInstrumentRows = $r->service->instrumentItems
                ->map(fn ($i) => ['instrument_id' => $i->instrument_id, 'qty' => (int) $i->suggested_quantity])->all();
        }

        $this->resetValidation();
        Flux::modal('close-procedure')->show();
    }

    #[Computed]
    public function closeInstruments()
    {
        return Instrument::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->orderBy('name')->get();
    }

    #[Computed]
    public function closeProducts()
    {
        return InventoryProduct::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->where('active', true)->orderBy('name')->get();
    }

    public function addCloseInstrument(): void
    {
        $this->closeInstrumentRows[] = ['instrument_id' => null, 'qty' => 1];
    }

    public function removeCloseInstrument(int $i): void
    {
        unset($this->closeInstrumentRows[$i]);
        $this->closeInstrumentRows = array_values($this->closeInstrumentRows);
    }

    public function addCloseSupply(): void
    {
        $this->closeSupplyRows[] = ['product_id' => null, 'qty' => 1];
    }

    public function removeCloseSupply(int $i): void
    {
        unset($this->closeSupplyRows[$i]);
        $this->closeSupplyRows = array_values($this->closeSupplyRows);
    }

    public function confirmComplete(ProcedureService $service): void
    {
        $r = $this->resolve($this->closingId);
        $this->authorize('complete', $r);

        $instruments = [];
        foreach ($this->closeInstrumentRows as $row) {
            if (! empty($row['instrument_id'])) {
                $instruments[] = ['instrument_id' => (int) $row['instrument_id'], 'quantity' => max(1, (int) ($row['qty'] ?? 1))];
            }
        }
        $supplies = [];
        foreach ($this->closeSupplyRows as $row) {
            if (! empty($row['product_id']) && (float) ($row['qty'] ?? 0) > 0) {
                $supplies[] = ['product_id' => (int) $row['product_id'], 'quantity' => (float) $row['qty']];
            }
        }

        try {
            $service->complete($r, $instruments, $supplies, $this->actor()->id, $this->procedureNotes ?: null);
        } catch (RuntimeException $e) {
            Flux::toast(variant: 'danger', text: $e->getMessage());

            return;
        }

        Flux::modal('close-procedure')->close();
        $this->closingId = null;
        unset($this->reservations);
        Flux::toast(variant: 'success', text: __('Procedimiento completado.'));
    }

    public function noShow(int $id, ReservationService $service): void
    {
        $r = $this->resolve($id);
        $this->authorize('complete', $r);
        $service->markNoShow($r, $this->actor()->id);
        unset($this->reservations);
        Flux::toast(variant: 'success', text: __('Marcada como no asistió.'));
    }

    public function askCancel(int $id): void
    {
        $this->authorize('cancel', $this->resolve($id));
        $this->cancelId = $id;
        $this->cancelReason = '';
        $this->resetValidation();
        Flux::modal('cancel-form')->show();
    }

    public function cancel(ReservationService $service): void
    {
        $r = $this->resolve($this->cancelId);
        $this->authorize('cancel', $r);
        $this->validate(['cancelReason' => ['required', 'string', 'max:255']]);

        $service->cancel($r, $this->cancelReason, $this->actor()->id);
        $this->cancelId = null;
        Flux::modal('cancel-form')->close();
        unset($this->reservations);
        Flux::toast(variant: 'success', text: __('Reserva cancelada.'));
    }

    public function showHistory(int $id): void
    {
        $this->authorize('view', $this->resolve($id));
        $this->historyId = $id;
        Flux::modal('history')->show();
    }

    protected function resolve(int $id): Reservation
    {
        return Reservation::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="xl">{{ __('Reservas') }}</flux:heading>
                <flux:subheading>{{ __('Agenda de espacios. Sin cruces de horario.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                <flux:button as="a" href="{{ route('reservas.bloqueos') }}" wire:navigate variant="ghost" icon="no-symbol">{{ __('Bloqueos') }}</flux:button>
                <flux:button as="a" href="{{ route('reservas.tipos') }}" wire:navigate variant="ghost" icon="tag">{{ __('Tipos') }}</flux:button>
                @can('create', App\Models\Reservation::class)
                    <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Nueva reserva') }}</flux:button>
                @endcan
            </div>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-end gap-3">
            <flux:input type="date" wire:model.live="filterDate" :label="__('Fecha')" class="w-44" />
            <flux:select wire:model.live="filterBranch" :label="__('Sucursal')" class="w-44">
                <flux:select.option value="">{{ __('Todas') }}</flux:select.option>
                @foreach ($this->branches as $b)
                    <flux:select.option value="{{ $b->id }}">{{ $b->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="filterSpace" :label="__('Espacio')" class="w-44">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                @foreach ($this->spaces as $s)
                    <flux:select.option value="{{ $s->id }}">{{ $s->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="filterStatus" :label="__('Estado')" class="w-40">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                @foreach ($this->statuses as $st)
                    <flux:select.option value="{{ $st->value }}">{{ $st->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="filterResponsible" :label="__('Responsable')" class="w-44">
                <flux:select.option value="">{{ __('Todos') }}</flux:select.option>
                @foreach ($this->companyUsers as $u)
                    <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Inicio') }}</flux:table.column>
                <flux:table.column>{{ __('Fin') }}</flux:table.column>
                <flux:table.column>{{ __('Espacio') }}</flux:table.column>
                <flux:table.column>{{ __('Responsable') }}</flux:table.column>
                <flux:table.column>{{ __('Paciente / Cliente') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->reservations as $r)
                    <flux:table.row :key="$r->id">
                        <flux:table.cell class="text-sm">{{ $r->start_at->format('Y-m-d H:i') }}</flux:table.cell>
                        <flux:table.cell class="text-sm">{{ $r->end_at->format('H:i') }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $r->space?->name }} <span class="text-zinc-500">· {{ $r->branch?->name }}</span></flux:table.cell>
                        <flux:table.cell>{{ $r->responsible?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $r->patient?->name ?? $r->patient_name ?? '—' }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$r->status->color()">{{ $r->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell class="text-end">
                            <flux:dropdown position="bottom" align="end">
                                <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                                <flux:menu>
                                    <flux:menu.item icon="clock" wire:click="showHistory({{ $r->id }})">{{ __('Historial') }}</flux:menu.item>
                                    @if ($r->isOpen())
                                        @can('update', $r)
                                            <flux:menu.item icon="pencil-square" wire:click="edit({{ $r->id }})">{{ __('Editar / Reagendar') }}</flux:menu.item>
                                            @if ($r->status === App\Enums\ReservationStatus::Pendiente)
                                                <flux:menu.item icon="check" wire:click="confirm({{ $r->id }})">{{ __('Confirmar') }}</flux:menu.item>
                                            @endif
                                        @endcan
                                        @can('complete', $r)
                                            <flux:menu.item icon="check-badge" wire:click="openClose({{ $r->id }})">{{ __('Completar procedimiento') }}</flux:menu.item>
                                            <flux:menu.item icon="x-circle" wire:click="noShow({{ $r->id }})">{{ __('No asistió') }}</flux:menu.item>
                                        @endcan
                                        @can('cancel', $r)
                                            <flux:menu.separator />
                                            <flux:menu.item icon="trash" variant="danger" wire:click="askCancel({{ $r->id }})">{{ __('Cancelar') }}</flux:menu.item>
                                        @endcan
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7" class="text-center text-zinc-500">{{ __('No hay reservas.') }}</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Reservation form -->
    <flux:modal name="reservation-form" class="max-w-xl" focusable>
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? __('Editar reserva') : __('Nueva reserva') }}</flux:heading>

            <flux:select wire:model="spaceId" :label="__('Espacio')" required>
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

            <div class="grid grid-cols-2 gap-4">
                <flux:select wire:model="responsibleId" :label="__('Responsable')">
                    <flux:select.option value="">{{ __('Sin asignar') }}</flux:select.option>
                    @foreach ($this->companyUsers as $u)
                        <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="patientId" :label="__('Paciente (usuario)')">
                    <flux:select.option value="">{{ __('N/A') }}</flux:select.option>
                    @foreach ($this->companyUsers as $u)
                        <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:input wire:model="patientName" :label="__('Paciente / cliente (texto libre, opcional)')" />
            <flux:input wire:model="reason" :label="__('Motivo')" />
            <flux:textarea wire:model="notes" :label="__('Observaciones')" rows="2" />

            @if (! $editingId)
                <div class="grid grid-cols-2 gap-4">
                    <flux:select wire:model.live="recurrenceFreq" :label="__('Recurrencia')">
                        <flux:select.option value="">{{ __('Sin recurrencia') }}</flux:select.option>
                        @foreach ($this->frequencies as $f)
                            <flux:select.option value="{{ $f->value }}">{{ $f->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    @if ($recurrenceFreq !== '')
                        <flux:input type="number" min="1" max="52" wire:model="recurrenceCount" :label="__('N° de ocurrencias')" />
                    @endif
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Cancel modal -->
    <flux:modal name="cancel-form" class="max-w-md" focusable>
        <form wire:submit="cancel" class="space-y-5">
            <flux:heading size="lg">{{ __('Cancelar reserva') }}</flux:heading>
            <flux:input wire:model="cancelReason" :label="__('Motivo de cancelación')" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Volver') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" type="submit">{{ __('Cancelar reserva') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Close procedure modal -->
    <flux:modal name="close-procedure" class="max-w-2xl" focusable>
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Cerrar procedimiento') }}</flux:heading>
                <flux:subheading>{{ __('Confirma el instrumental e insumos realmente utilizados. Los insumos se descuentan del inventario y, si hay instrumental, se genera una tarjeta de limpieza.') }}</flux:subheading>
            </div>

            <!-- Instruments -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <flux:subheading>{{ __('Instrumental utilizado') }}</flux:subheading>
                    <flux:button size="sm" variant="ghost" icon="plus" wire:click="addCloseInstrument">{{ __('Agregar') }}</flux:button>
                </div>
                @forelse ($closeInstrumentRows as $i => $row)
                    <div class="flex items-end gap-2" wire:key="ci-{{ $i }}">
                        <flux:select wire:model="closeInstrumentRows.{{ $i }}.instrument_id" class="flex-1">
                            <flux:select.option value="">{{ __('Instrumental...') }}</flux:select.option>
                            @foreach ($this->closeInstruments as $ins)
                                <flux:select.option value="{{ $ins->id }}">{{ $ins->name }} ({{ $ins->status->label() }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="closeInstrumentRows.{{ $i }}.qty" type="number" min="1" class="w-24" :label="__('Cant.')" />
                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeCloseInstrument({{ $i }})" />
                    </div>
                @empty
                    <flux:text class="text-zinc-500">{{ __('No se usó instrumental (no se generará tarjeta).') }}</flux:text>
                @endforelse
            </div>

            <flux:separator />

            <!-- Supplies -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <flux:subheading>{{ __('Insumos utilizados') }}</flux:subheading>
                    <flux:button size="sm" variant="ghost" icon="plus" wire:click="addCloseSupply">{{ __('Agregar') }}</flux:button>
                </div>
                @forelse ($closeSupplyRows as $i => $row)
                    <div class="flex items-end gap-2" wire:key="cs-{{ $i }}">
                        <flux:select wire:model="closeSupplyRows.{{ $i }}.product_id" class="flex-1">
                            <flux:select.option value="">{{ __('Insumo...') }}</flux:select.option>
                            @foreach ($this->closeProducts as $p)
                                <flux:select.option value="{{ $p->id }}">{{ $p->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="closeSupplyRows.{{ $i }}.qty" type="number" step="0.001" min="0" class="w-24" :label="__('Cant.')" />
                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeCloseSupply({{ $i }})" />
                    </div>
                @empty
                    <flux:text class="text-zinc-500">{{ __('Sin insumos.') }}</flux:text>
                @endforelse
            </div>

            <flux:textarea wire:model="procedureNotes" :label="__('Observaciones del procedimiento')" rows="2" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cancelar') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" wire:click="confirmComplete">{{ __('Confirmar y completar') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    <!-- History modal -->
    <flux:modal name="history" class="max-w-lg" focusable>
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('Historial de cambios') }}</flux:heading>
            <div class="space-y-2">
                @forelse ($this->historyEntries as $h)
                    <div class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                        <div class="flex items-center justify-between">
                            <span class="font-medium">{{ $h->from_status?->label() ?? '—' }} → {{ $h->to_status?->label() }}</span>
                            <span class="text-zinc-500">{{ $h->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        @if ($h->note)<div class="text-zinc-500">{{ $h->note }}</div>@endif
                        <div class="text-zinc-400">{{ $h->user?->name }}</div>
                    </div>
                @empty
                    <flux:text class="text-zinc-500">{{ __('Sin historial.') }}</flux:text>
                @endforelse
            </div>
            <div class="flex justify-end">
                <flux:modal.close><flux:button variant="filled" type="button">{{ __('Cerrar') }}</flux:button></flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>
