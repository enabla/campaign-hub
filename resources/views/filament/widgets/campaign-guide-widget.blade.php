@php
    $user = auth()->user();
    $userName = $user?->name ?? 'Campaign Leader';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('') ?: 'CH';

    $accentPalette = [
        'sky' => ['bg' => '#e0f2fe', 'fg' => '#0284c7', 'border' => '#bae6fd'],
        'emerald' => ['bg' => '#d1fae5', 'fg' => '#059669', 'border' => '#a7f3d0'],
        'amber' => ['bg' => '#fef3c7', 'fg' => '#d97706', 'border' => '#fde68a'],
        'rose' => ['bg' => '#ffe4e6', 'fg' => '#e11d48', 'border' => '#fecdd3'],
    ];
@endphp

<x-filament-widgets::widget>
    <style>
        .ch-dash-wrap {
            display: flex;
            flex-direction: column;
            gap: 24px;
            width: 100%;
        }

        .ch-welcome-card {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            width: 100%;
            padding: 20px 24px;
            border-radius: 16px;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #1d4ed8 100%);
            color: #ffffff;
            box-shadow: 0 8px 24px -6px rgba(15, 23, 42, 0.25);
        }

        .ch-welcome-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .ch-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-weight: 700;
            font-size: 16px;
            letter-spacing: 0.04em;
            color: #ffffff;
            flex-shrink: 0;
        }

        .ch-welcome-title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.3;
            color: #ffffff;
        }

        .ch-welcome-sub {
            margin: 2px 0 0;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.82);
        }

        .ch-logout-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .ch-logout-btn:hover {
            background: rgba(255, 255, 255, 0.24);
        }

        .ch-section-box {
            width: 100%;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 20px 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .ch-section-heading {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #111827;
        }

        .ch-section-desc {
            margin: 4px 0 16px;
            font-size: 13px;
            color: #6b7280;
        }

        .ch-cards-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            width: 100%;
        }

        .ch-report-card {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px;
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            background: #fafafa;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease, background 0.15s ease;
        }

        .ch-report-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px -6px rgba(0, 0, 0, 0.12);
            border-color: #93c5fd;
            background: #ffffff;
        }

        .ch-icon-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            flex-shrink: 0;
        }

        .ch-icon-svg {
            width: 22px !important;
            height: 22px !important;
        }

        .ch-card-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: #111827;
        }

        .ch-card-desc {
            margin: 4px 0 0;
            font-size: 12px;
            line-height: 1.45;
            color: #4b5563;
        }

        .ch-step-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            padding: 16px;
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease, background 0.15s ease;
        }

        .ch-step-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px -6px rgba(0, 0, 0, 0.12);
            border-color: #93c5fd;
            background: #ffffff;
        }

        .ch-step-body {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .ch-step-head {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ch-step-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .ch-step-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: #111827;
        }

        .ch-step-copy {
            margin: 0;
            font-size: 12.5px;
            line-height: 1.5;
            color: #374151;
        }

        .ch-step-label {
            font-weight: 700;
            color: #111827;
        }

        .ch-card-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #1d4ed8;
        }

        .ch-report-card:hover .ch-card-link,
        .ch-step-card:hover .ch-card-link {
            text-decoration: underline;
        }
    </style>

    <div class="ch-dash-wrap">
        {{-- Full-Width Styled Welcome Banner --}}
        <div class="ch-welcome-card">
            <div class="ch-welcome-left">
                <div class="ch-avatar">{{ $initials }}</div>
                <div>
                    <h2 class="ch-welcome-title">Welcome back, {{ $userName }}</h2>
                    <p class="ch-welcome-sub">Campaign Hub Command Center &mdash; Public feedback, field reports, and
                        vote tallying</p>
                </div>
            </div>

            <form action="{{ filament()->getLogoutUrl() }}" method="post">
                @csrf
                <button type="submit" class="ch-logout-btn">
                    <x-filament::icon icon="heroicon-o-arrow-right-on-rectangle" class="ch-icon-svg" />
                    <span>Sign out</span>
                </button>
            </form>
        </div>

        {{-- Public & Campaign Team Reports (Horizontal Wrapping Row, All Clickable) --}}
        <div class="ch-section-box">
            <h3 class="ch-section-heading">Public &amp; Campaign Team Reports</h3>
            <p class="ch-section-desc">Click any report card to view incoming citizen data, field logs, or live vote
                tallies</p>

            <div class="ch-cards-row">
                @foreach ($this->getReportShortcuts() as $shortcut)
                    @php $colors = $accentPalette[$shortcut['accent']] ?? $accentPalette['sky']; @endphp
                    <a href="{{ $shortcut['url'] }}" class="ch-report-card">
                        <span class="ch-icon-badge"
                            style="background-color: {{ $colors['bg'] }}; color: {{ $colors['fg'] }}; border: 1px solid {{ $colors['border'] }};">
                            <x-filament::icon :icon="$shortcut['icon']" class="ch-icon-svg" />
                        </span>
                        <div>
                            <p class="ch-card-title">{{ $shortcut['label'] }}</p>
                            <p class="ch-card-desc">{{ $shortcut['description'] }}</p>
                            <span class="ch-card-link">Open report &rarr;</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Logical Step-by-Step Data Entry Guidelines (Horizontal Wrapping Cards, All Clickable) --}}
        <div class="ch-section-box">
            <h3 class="ch-section-heading">Data Entry Guide (Logical Order)</h3>
            <p class="ch-section-desc">Click any stage card to jump directly to that section and enter data in sequence
            </p>

            <div class="ch-cards-row">
                @foreach ($this->getWorkflowSteps() as $item)
                    <a href="{{ $item['url'] }}" class="ch-step-card">
                        <div class="ch-step-body">
                            <div class="ch-step-head">
                                <span class="ch-step-num">{{ $item['step'] }}</span>
                                <h4 class="ch-step-title">{{ $item['title'] }}</h4>
                            </div>
                            <p class="ch-step-copy">
                                <span class="ch-step-label">What to enter:</span> {{ $item['what'] }}
                            </p>
                            <p class="ch-step-copy">
                                <span class="ch-step-label">Why:</span> {{ $item['why'] }}
                            </p>
                        </div>
                        <span class="ch-card-link">{{ $item['cta'] }} &rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-widgets::widget>