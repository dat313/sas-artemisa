<?php

use App\Enums\AlertType;
use App\Models\InventoryAlert;
use App\Services\Inventory\InventoryAlertService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Alertas de inventario')] class extends Component {
    public bool $showResolved = false;

    protected function actor()
    {
        return Auth::user();
    }

    protected function scopedCompanyId(): ?int
    {
        return $this->actor()->isSuper() ? null : $this->actor()->company_id;
    }

    #[Computed]
    public function alerts()
    {
        return InventoryAlert::query()
            ->with(['product', 'branch', 'batch'])
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->when(! $this->showResolved, fn ($q) => $q->whereNull('resolved_at'))
            ->latest('id')
            ->get();
    }

    public function scanExpirations(InventoryAlertService $service): void
    {
        $companyId = $this->scopedCompanyId() ?? $this->actor()->company_id;

        if ($companyId === null) {
            // Super: scan all companies.
            $total = 0;
            foreach (\App\Models\Company::pluck('id') as $cid) {
                $total += $service->generateExpirationAlerts($cid);
            }
            $created = $total;
        } else {
            $created = $service->generateExpirationAlerts($companyId);
        }

        unset($this->alerts);
        Flux::toast(variant: 'success', text: __(':n alerta(s) de caducidad generadas.', ['n' => $created]));
    }

    public function resolve(int $id): void
    {
        $alert = InventoryAlert::query()
            ->when($this->scopedCompanyId(), fn ($q, $cid) => $q->where('company_id', $cid))
            ->findOrFail($id);

        $alert->update(['resolved_at' => now()]);
        unset($this->alerts);
        Flux::toast(variant: 'success', text: __('Alerta resuelta.'));
    }

    public function colorFor(AlertType $type): string
    {
        return match ($type) {
            AlertType::LowStock => 'amber',
            AlertType::Expiring => 'orange',
            AlertType::Expired => 'red',
        };
    }
}; ?>

<div>
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('Alertas de inventario') }}</flux:heading>
                <flux:subheading>{{ __('Stock bajo y caducidades próximas.') }}</flux:subheading>
            </div>
            <div class="flex items-center gap-2">
                <flux:button wire:click="scanExpirations" variant="ghost" icon="arrow-path">{{ __('Escanear caducidades') }}</flux:button>
                <flux:button as="a" href="{{ route('inventario.index') }}" wire:navigate variant="ghost" icon="arrow-left">{{ __('Inventario') }}</flux:button>
            </div>
        </div>

        <flux:checkbox wire:model.live="showResolved" :label="__('Mostrar resueltas')" />

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                <flux:table.column>{{ __('Mensaje') }}</flux:table.column>
                <flux:table.column>{{ __('Sucursal') }}</flux:table.column>
                <flux:table.column>{{ __('Estado') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($this->alerts as $alert)
                    <flux:table.row :key="$alert->id">
                        <flux:table.cell><flux:badge size="sm" :color="$this->colorFor($alert->type)">{{ $alert->type->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $alert->message }}</flux:table.cell>
                        <flux:table.cell>{{ $alert->branch?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($alert->resolved_at)
                                <flux:badge size="sm" color="zinc">{{ __('Resuelta') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="red">{{ __('Activa') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-end">
                            @unless ($alert->resolved_at)
                                <flux:button size="sm" variant="ghost" icon="check" wire:click="resolve({{ $alert->id }})">{{ __('Resolver') }}</flux:button>
                            @endunless
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-center text-zinc-500">{{ __('Sin alertas.') }}</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</div>
