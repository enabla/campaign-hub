@php($summary = $this->getAgentSummary())

<div class="ch-dash-card ch-dash-card-row">
    <div>
        <p class="ch-dash-kicker">Designated Election Agent Area Only</p>
        <h2 class="ch-dash-heading">
            {{ $summary['polling_station_name'] }}
            @if (!empty($summary['polling_station_code']) && $summary['polling_station_code'] !== '—')
                <span class="ch-dash-code">{{ $summary['polling_station_code'] }}</span>
            @endif
        </h2>
        <p class="ch-dash-meta">
            {{ $summary['agent_name'] }} &middot;
            {{ ucwords(str_replace('_', ' ', (string) $summary['agent_level'])) }}
        </p>
    </div>

    <div class="ch-dash-actions">
        <a href="{{ $summary['create_tally_url'] }}" class="ch-dash-btn-primary">
            + Enter Vote Tally
        </a>
        <a href="{{ $summary['view_tallies_url'] }}" class="ch-dash-btn-secondary">
            View Area Tallies
        </a>
    </div>
</div>