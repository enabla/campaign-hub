<x-filament-panels::page>
    @include('filament.pages.partials.dashboard-styles')

    @php
        $mode = $this->getRoleMode();
    @endphp

    @if ($mode === 'agent')
        @include('filament.pages.partials.agent-dashboard')
    @elseif ($mode === 'constituency_chief')
        @include('filament.pages.partials.constituency-chief-dashboard')
    @elseif ($mode === 'campaigner')
        @include('filament.pages.partials.campaigner-dashboard')
    @else
        @include('filament.pages.partials.hq-dashboard')
    @endif
</x-filament-panels::page>