@if (auth()->check() && auth()->user()?->getActiveTenantId())
    @include('filament.agent.components.floating-exchange-rates')
    @include('filament.agent.components.floating-calculator')
    @livewire(\App\Livewire\AgentSupportWidget::class)
@endif
