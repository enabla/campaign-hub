@php $m = $this->getMetrics(); @endphp

<x-filament-widgets::widget>
    <div wire:poll.5s.visible>
    <style>
        .ch-votes-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .dark .ch-votes-card {
            background: #111827;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .ch-votes-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 1px solid #f3f4f6;
        }

        .dark .ch-votes-header {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }

        .ch-votes-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #111827;
        }

        .dark .ch-votes-title {
            color: #f9fafb;
        }

        .ch-votes-subtitle {
            margin: 2px 0 0;
            font-size: 12px;
            color: #6b7280;
        }

        .ch-votes-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .ch-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            background: #2563eb;
            color: #ffffff !important;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .ch-btn-primary:hover {
            background: #1d4ed8;
        }

        .ch-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151 !important;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .dark .ch-btn-secondary {
            background: #1f2937;
            border-color: rgba(255, 255, 255, 0.15);
            color: #e5e7eb !important;
        }

        .ch-votes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
            margin-top: 16px;
        }

        .ch-metric-box {
            border-radius: 12px;
            padding: 14px 16px;
        }

        .ch-metric-emerald {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }

        .ch-metric-blue {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
        }

        .ch-metric-amber {
            background: #fffbeb;
            border: 1px solid #fde68a;
        }

        .ch-metric-label {
            font-size: 12px;
            font-weight: 600;
            margin: 0;
        }

        .ch-metric-emerald .ch-metric-label {
            color: #065f46;
        }

        .ch-metric-blue .ch-metric-label {
            color: #1e40af;
        }

        .ch-metric-amber .ch-metric-label {
            color: #92400e;
        }

        .ch-metric-value {
            font-size: 22px;
            font-weight: 800;
            margin: 6px 0 0;
        }

        .ch-metric-emerald .ch-metric-value {
            color: #047857;
        }

        .ch-metric-blue .ch-metric-value {
            color: #1d4ed8;
        }

        .ch-metric-amber .ch-metric-value {
            color: #b45309;
        }
    </style>

    <div class="ch-votes-card">
        <div class="ch-votes-header">
            <div>
                <h3 class="ch-votes-title">Votes Info &amp; Live Tally</h3>
                <p class="ch-votes-subtitle">Visible only to Admin and Chief Campaigner</p>
            </div>
            <div class="ch-votes-actions">
                <a href="{{ $m['create_url'] }}" class="ch-btn-primary">
                    + Enter Votes
                </a>
                <a href="{{ $m['report_url'] }}" class="ch-btn-secondary">
                    Full Votes Report &rarr;
                </a>
            </div>
        </div>

        <div class="ch-votes-grid">
            <div class="ch-metric-box ch-metric-emerald">
                <p class="ch-metric-label">Our Candidate Votes</p>
                <p class="ch-metric-value">{{ number_format($m['our_votes']) }}</p>
            </div>

            <div class="ch-metric-box ch-metric-blue">
                <p class="ch-metric-label">Total Votes Counted</p>
                <p class="ch-metric-value">{{ number_format($m['total_votes']) }} ({{ $m['share_percent'] }}%)</p>
            </div>

            <div class="ch-metric-box ch-metric-amber">
                <p class="ch-metric-label">Polling Stations Tallied</p>
                <p class="ch-metric-value">{{ number_format($m['stations']) }}</p>
            </div>
        </div>

        <x-aspirant-bars :standings="$this->getStandings()" :live="true" style="margin-top:20px;padding-top:16px;border-top:1px solid rgba(127,127,127,.2);" />
    </div>
    </div>
</x-filament-widgets::widget>