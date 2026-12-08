<x-filament-panels::page>
    <style>
        .ch-report-wrap {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .ch-report-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 16px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .dark .ch-report-toolbar {
            background: #111827;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .ch-report-title {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #111827;
        }

        .dark .ch-report-title {
            color: #f9fafb;
        }

        .ch-report-subtitle {
            margin: 2px 0 0;
            font-size: 12px;
            color: #6b7280;
        }

        .ch-report-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .ch-select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .dark .ch-select {
            background: #1f2937;
            border-color: rgba(255, 255, 255, 0.15);
            color: #f9fafb;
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
            border: none;
            cursor: pointer;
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
            cursor: pointer;
        }

        .ch-btn-secondary:hover {
            background: #f9fafb;
        }

        .dark .ch-btn-secondary {
            background: #1f2937;
            border-color: rgba(255, 255, 255, 0.15);
            color: #e5e7eb !important;
        }

        .dark .ch-btn-secondary:hover {
            background: #374151;
        }

        .ch-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
        }

        .ch-kpi-card {
            border-radius: 14px;
            padding: 16px;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .dark .ch-kpi-card {
            background: #111827;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .ch-kpi-emerald {
            background: #ecfdf5;
            border-color: #a7f3d0;
        }

        .ch-kpi-blue {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .ch-kpi-amber {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .ch-kpi-violet {
            background: #f5f3ff;
            border-color: #ddd6fe;
        }

        .ch-kpi-label {
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
        }

        .dark .ch-kpi-label {
            color: #d1d5db;
        }

        .ch-kpi-value {
            margin: 6px 0 4px;
            font-size: 24px;
            font-weight: 800;
            color: #111827;
        }

        .dark .ch-kpi-value {
            color: #ffffff;
        }

        .ch-kpi-meta {
            margin: 0;
            font-size: 12px;
            color: #6b7280;
        }

        .ch-panel {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .dark .ch-panel {
            background: #111827;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .ch-section-title {
            margin: 0 0 14px;
            font-size: 15px;
            font-weight: 700;
            color: #111827;
        }

        .dark .ch-section-title {
            color: #f9fafb;
        }

        .ch-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .ch-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }

        .ch-table th {
            padding: 10px 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }

        .dark .ch-table th {
            background: #1f2937;
            color: #9ca3af;
            border-bottom-color: rgba(255, 255, 255, 0.1);
        }

        .ch-table td {
            padding: 10px 12px;
            color: #1f2937;
            border-bottom: 1px solid #f3f4f6;
        }

        .dark .ch-table td {
            color: #e5e7eb;
            border-bottom-color: rgba(255, 255, 255, 0.06);
        }

        .ch-empty {
            text-align: center;
            padding: 20px 12px !important;
            color: #6b7280 !important;
        }

        .ch-badge-verified {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            background: #dcfce7;
            color: #166534;
        }

        .ch-badge-pending {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            background: #fef3c7;
            color: #92400e;
        }
    </style>

    @php
        $report = $this->getReportData();
        $wardOptions = $this->getWardOptions();
    @endphp

    <div class="ch-report-wrap" wire:poll.5s.visible>
        <div class="ch-report-toolbar">
            <div>
                <h2 class="ch-report-title">Votes Report</h2>
                <p class="ch-report-subtitle">
                    Station-level vote aggregation &bull; Auto-refreshes every 5s while visible
                </p>
            </div>
            <div class="ch-report-actions">
                <select aria-label="Filter by Ward" wire:model.live="wardFilter" class="ch-select">
                    <option value="all">All Wards</option>
                    @foreach ($wardOptions as $wardId => $wardName)
                        <option value="{{ $wardId }}">{{ $wardName }}</option>
                    @endforeach
                </select>

                <select aria-label="Filter by Verification Status" wire:model.live="verificationFilter"
                    class="ch-select">
                    <option value="all">All Statuses</option>
                    <option value="verified">Verified Only</option>
                    <option value="pending">Pending Verification</option>
                </select>

                <button type="button" wire:click="$refresh" wire:loading.attr="disabled" class="ch-btn-secondary">
                    <span wire:loading.remove wire:target="$refresh">Refresh Now</span>
                    <span wire:loading wire:target="$refresh">Refreshing...</span>
                </button>

                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" class="ch-btn-secondary">
                    Export Excel
                </button>

                <button type="button" wire:click="exportPdf" wire:loading.attr="disabled" class="ch-btn-secondary">
                    Export PDF
                </button>

                <a href="{{ $report['create_url'] ?? '#' }}" class="ch-btn-primary">
                    + Enter Vote Tally
                </a>

                <a href="{{ $report['index_url'] ?? '#' }}" class="ch-btn-secondary">
                    All Tally Records
                </a>
            </div>
        </div>

        <div class="ch-kpi-grid">
            <div class="ch-kpi-card ch-kpi-emerald">
                <p class="ch-kpi-label">Our Candidate Votes</p>
                <p class="ch-kpi-value">{{ number_format($report['our_votes'] ?? 0) }}</p>
                <p class="ch-kpi-meta">{{ $report['share_percent'] ?? 0 }}% of counted votes</p>
            </div>

            <div class="ch-kpi-card ch-kpi-blue">
                <p class="ch-kpi-label">Total Votes Counted</p>
                <p class="ch-kpi-value">{{ number_format($report['total_votes'] ?? 0) }}</p>
                <p class="ch-kpi-meta">Across {{ number_format($report['stations'] ?? 0) }} polling stations</p>
            </div>

            <div class="ch-kpi-card ch-kpi-amber">
                <p class="ch-kpi-label">Vote Margin (Us vs Others)</p>
                @php $margin = (int) ($report['margin'] ?? 0); @endphp
                <p class="ch-kpi-value">{{ $margin >= 0 ? '+' : '' }}{{ number_format($margin) }}</p>
                <p class="ch-kpi-meta">Other tallies: {{ number_format($report['other_votes'] ?? 0) }}</p>
            </div>

            <div class="ch-kpi-card ch-kpi-violet">
                <p class="ch-kpi-label">Verified Tally Entries</p>
                <p class="ch-kpi-value">{{ number_format($report['verified_count'] ?? 0) }} /
                    {{ number_format($report['entries_count'] ?? 0) }}
                </p>
                <p class="ch-kpi-meta">Marked as verified</p>
            </div>
        </div>

        <div class="ch-panel">
            <x-aspirant-bars :standings="$this->getAspirantBars()" title="Live Votes by Aspirant" :live="true" />
        </div>

        <div class="ch-panel">
            <h3 class="ch-section-title">Candidate Standings</h3>
            <div class="ch-table-wrap">
                <table class="ch-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Party / Ticket</th>
                            <th>Stations</th>
                            <th>Votes</th>
                            <th>Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($report['standings'] ?? []) as $row)
                            <tr>
                                <td>{{ $row['candidate'] ?? '—' }}</td>
                                <td>{{ $row['party'] ?? '—' }}</td>
                                <td>{{ number_format($row['stations'] ?? 0) }}</td>
                                <td>{{ number_format($row['votes'] ?? 0) }}</td>
                                <td>{{ $row['share'] ?? '0%' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="ch-empty">No vote tallies recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ch-panel">
            <h3 class="ch-section-title">Recent Polling Station Entries</h3>
            <div class="ch-table-wrap">
                <table class="ch-table">
                    <thead>
                        <tr>
                            <th>Polling Station</th>
                            <th>Ward</th>
                            <th>Candidate</th>
                            <th>Votes</th>
                            <th>Status</th>
                            <th>Verified By</th>
                            <th>Verified At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($report['recent_entries'] ?? []) as $entry)
                            <tr>
                                <td>{{ $entry['station'] ?? '—' }}</td>
                                <td>{{ $entry['ward'] ?? '—' }}</td>
                                <td>{{ $entry['candidate'] ?? '—' }}</td>
                                <td>{{ number_format($entry['votes'] ?? 0) }}</td>
                                <td>
                                    @if (!empty($entry['verified']))
                                        <span class="ch-badge-verified">Verified</span>
                                    @else
                                        <span class="ch-badge-pending">Pending</span>
                                    @endif
                                </td>
                                <td>{{ $entry['verified_by'] ?? '—' }}</td>
                                <td>{{ $entry['verified_at'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="ch-empty">No station entries available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ch-panel">
            <h3 class="ch-section-title">Polling Station Breakdown (Form 34A / 38A Details)</h3>
            <div class="ch-table-wrap">
                <table class="ch-table">
                    <thead>
                        <tr>
                            <th>Polling Station</th>
                            <th>IEBC Code</th>
                            <th>Constituency</th>
                            <th>Total Valid Votes</th>
                            <th>Our Aspirant Votes</th>
                            <th>Other Aspirants</th>
                            <th>Uploaded Form</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (\App\Filament\Pages\HqVoteTallyBreakdownPage::stationRowsStatic() as $sRow)
                            <tr>
                                <td><strong>{{ $sRow['station_name'] }}</strong></td>
                                <td>{{ $sRow['iebc_code'] }}</td>
                                <td>{{ $sRow['constituency'] }}</td>
                                <td><strong>{{ number_format($sRow['total_valid_votes']) }}</strong></td>
                                <td><strong>{{ $sRow['our_aspirant_name'] }}: {{ number_format($sRow['our_aspirant_votes']) }}</strong></td>
                                <td>
                                    @if (! empty($sRow['other_aspirants']))
                                        @foreach ($sRow['other_aspirants'] as $other)
                                            <div>
                                                {{ $other['aspirant_name'] ?? 'Aspirant' }}
                                                @if (! empty($other['party']))
                                                    ({{ $other['party'] }})
                                                @endif
                                                : {{ number_format((int) ($other['votes'] ?? 0)) }}
                                            </div>
                                        @endforeach
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if (! empty($sRow['form_file_url']))
                                        <a href="{{ $sRow['form_file_url'] }}" target="_blank" style="color:#d97706;text-decoration:underline;font-weight:600;">
                                            {{ $sRow['form_file_name'] }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="ch-empty">No polling station tallies recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if (\App\Filament\Pages\HqVoteTallyBreakdownPage::isCountyLevelSeatStatic())
            <div class="ch-panel">
                <h3 class="ch-section-title">Constituency Level Tallies (County Seat Breakdown)</h3>
                <div class="ch-table-wrap">
                    <table class="ch-table">
                        <thead>
                            <tr>
                                <th>Tallying Centre / Station</th>
                                <th>IEBC Code</th>
                                <th>Constituency</th>
                                <th>Total Valid Votes</th>
                                <th>Our Aspirant Votes</th>
                                <th>Other Aspirants</th>
                                <th>Uploaded Form</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (\App\Filament\Pages\HqVoteTallyBreakdownPage::constituencyRowsStatic() as $cRow)
                                <tr>
                                    <td><strong>{{ $cRow['station_name'] }}</strong></td>
                                    <td>{{ $cRow['iebc_code'] }}</td>
                                    <td>{{ $cRow['constituency'] }}</td>
                                    <td><strong>{{ number_format($cRow['total_valid_votes']) }}</strong></td>
                                    <td><strong>{{ $cRow['our_aspirant_name'] }}: {{ number_format($cRow['our_aspirant_votes']) }}</strong></td>
                                    <td>
                                        @if (! empty($cRow['other_aspirants']))
                                            @foreach ($cRow['other_aspirants'] as $other)
                                                <div>
                                                    {{ $other['aspirant_name'] ?? 'Aspirant' }}
                                                    @if (! empty($other['party']))
                                                        ({{ $other['party'] }})
                                                    @endif
                                                    : {{ number_format((int) ($other['votes'] ?? 0)) }}
                                                </div>
                                            @endforeach
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        @if (! empty($cRow['form_file_url']))
                                            <a href="{{ $cRow['form_file_url'] }}" target="_blank" style="color:#d97706;text-decoration:underline;font-weight:600;">
                                                {{ $cRow['form_file_name'] }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="ch-empty">No constituency-level tallies recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="ch-panel">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div>
                    <h3 class="ch-section-title" style="margin-bottom:4px;">Competitor Aspirants Setup</h3>
                    <p class="ch-report-subtitle">
                        Register competitor aspirants and their political parties or Independent status so their names auto-populate for agents when entering votes.
                    </p>
                </div>
                <a href="{{ \App\Filament\Pages\CompetitorAspirantsPage::getUrl() }}" class="ch-btn-primary">
                    Manage Competitor Aspirants
                </a>
            </div>
        </div>
    </div>
</x-filament-panels::page>
