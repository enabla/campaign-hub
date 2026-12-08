<?php

namespace App\Filament\Pages;

use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignSetting;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\VoteAccess;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class VotesReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Elections & Parallel-Tallying';

    protected static ?string $navigationLabel = 'Votes Report';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.votes-report';

    public string $wardFilter = 'all';

    public string $verificationFilter = 'all';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Filament::auth()->user();

        return VoteAccess::canManage($user);
    }

    /** Every aspirant with their votes for the live bars (same filters as the rest of the report). */
    public function getAspirantBars(): array
    {
        return \App\Support\AspirantStandings::fromTallies($this->buildFilteredTalliesQuery()->get());
    }

    public function getSeatContext(): array
    {
        if (! class_exists(CampaignSetting::class) || ! Schema::hasTable('campaign_settings')) {
            return [
                'seat' => null,
                'seat_label' => 'Candidate',
                'area' => 'Electoral Area',
                'form_code' => 'Statutory Form',
                'candidate_name' => null,
            ];
        }

        $setting = CampaignSetting::current();
        $seat = $setting->elective_seat;

        return [
            'seat' => $seat,
            'seat_label' => $setting->seat_label,
            'area' => $setting->area_of_representation,
            'form_code' => VoteTallyResource::statutoryFormForSeat($seat),
            'candidate_name' => $setting->candidate_name,
        ];
    }

    public function getWardOptions(): array
    {
        if (! class_exists(Ward::class) || ! Schema::hasTable('wards')) {
            return [];
        }

        $query = Ward::query();

        if (class_exists(CampaignSetting::class) && Schema::hasTable('campaign_settings')) {
            $setting = CampaignSetting::current();

            if ($setting->elective_seat === 'mca' && $setting->ward_id) {
                $query->whereKey($setting->ward_id);
            } elseif ($setting->elective_seat === 'mp' && $setting->constituency_id && Schema::hasColumn('wards', 'constituency_id')) {
                $query->where('constituency_id', $setting->constituency_id);
            } elseif (
                in_array($setting->elective_seat, CampaignSetting::COUNTY_LEVEL_SEATS, true)
                && $setting->county_id
                && Schema::hasColumn('wards', 'constituency_id')
                && Schema::hasTable('constituencies')
            ) {
                $query->whereHas('constituency', fn ($q) => $q->where('county_id', $setting->county_id));
            }
        }

        if (Schema::hasColumn('wards', 'sort_order')) {
            $query->orderBy('sort_order');
        } else {
            $query->orderBy('name');
        }

        return $query->pluck('name', 'id')->all();
    }

    private function buildFilteredTalliesQuery()
    {
        $hasWardIdCol = Schema::hasColumn('vote_tallies', 'ward_id');
        $hasVerifiedCol = Schema::hasColumn('vote_tallies', 'is_verified');
        $hasVerifiedByCol = Schema::hasColumn('vote_tallies', 'verified_by');
        $hasRecordedByCol = Schema::hasColumn('vote_tallies', 'recorded_by');

        $relations = [];

        if ($hasWardIdCol) {
            $relations[] = 'ward';
        }

        if ($hasVerifiedByCol) {
            $relations[] = 'verifiedBy';
        }

        if ($hasRecordedByCol) {
            $relations[] = 'recorder';
        }

        $query = VoteTally::query()
            ->when($relations !== [], fn ($q) => $q->with($relations))
            // One level at a time: totals here use polling-station rows, like the dashboard widget.
            // Constituency and county tallies are reconciled on the HQ breakdown screens.
            ->when(
                Schema::hasColumn('vote_tallies', 'tally_level'),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('tally_level')->orWhere('tally_level', 'polling_station'))
            )
            ->latest('id');

        if ($hasWardIdCol) {
            $scopedWardIds = array_map('intval', array_keys($this->getWardOptions()));

            if ($this->wardFilter !== 'all' && $this->wardFilter !== '') {
                $query->where('ward_id', (int) $this->wardFilter);
            } elseif ($scopedWardIds !== []) {
                $query->whereIn('ward_id', $scopedWardIds);
            }
        }

        if ($hasVerifiedCol) {
            if ($this->verificationFilter === 'verified') {
                $query->where('is_verified', true);
            } elseif ($this->verificationFilter === 'pending') {
                $query->where(function ($q) {
                    $q->where('is_verified', false)->orWhereNull('is_verified');
                });
            }
        }

        return $query;
    }

    /**
     * Same-named stations in different wards are different stations.
     */
    private function resolveStationKey(object $row): string
    {
        $code = trim((string) ($row->polling_station_code ?? ''));
        $ward = (string) ($row->ward_id ?? '');

        return $ward.'|'.($code !== '' ? 'code:'.mb_strtolower($code) : 'name:'.mb_strtolower($this->resolveStationName($row)));
    }

    private function resolveStationName(object $row): string
    {
        $name = $row->polling_station_name ?? $row->polling_station ?? null;

        return filled($name) ? (string) $name : 'Station #' . $row->getKey();
    }

    private function resolvePartyName(object $row): string
    {
        $party = $row->party_or_label ?? $row->party ?? null;

        return filled($party) ? (string) $party : '—';
    }

    private function resolveVotesCount(object $row): int
    {
        return (int) ($row->votes_count ?? $row->votes ?? 0);
    }

    private function mapEntryRow(object $row, array $flags): array
    {
        $verifiedAtFormatted = null;

        if ($flags['verified_at'] && filled($row->verified_at)) {
            $verifiedAtFormatted = Carbon::parse($row->verified_at)->format('M j, H:i');
        }

        $verifiedByName = $flags['verified_by']
            ? (string) ($row->verifiedBy?->name ?? '—')
            : '—';

        $recordedByName = $flags['recorded_by']
            ? (string) ($row->recorder?->name ?? '—')
            : '—';

        $votes = $this->resolveVotesCount($row);
        $registered = $flags['registered_voters'] && $row->registered_voters !== null
            ? (int) $row->registered_voters
            : null;
        $spoilt = $flags['spoilt_votes'] && $row->spoilt_votes !== null
            ? (int) $row->spoilt_votes
            : null;

        $competitorVotes = VoteTally::sumOtherAspirantsVotes($row->other_aspirants ?? null);
        $hasAnomaly = $registered !== null && ($votes + $competitorVotes + ($spoilt ?? 0)) > $registered;

        return [
            'id' => $row->getKey(),
            'station' => $this->resolveStationName($row),
            'station_code' => $flags['station_code'] ? (string) ($row->polling_station_code ?? '—') : '—',
            'ward' => $flags['ward_id'] ? (string) ($row->ward?->name ?? '—') : '—',
            'candidate' => $flags['candidate_name'] ? (string) ($row->candidate_name ?? '—') : '—',
            'party' => $this->resolvePartyName($row),
            'is_our_candidate' => $flags['is_our_candidate'] ? (bool) $row->is_our_candidate : false,
            'votes' => $votes,
            'registered_voters' => $registered,
            'spoilt_votes' => $spoilt,
            'form_serial' => $flags['form_serial'] ? (string) ($row->form_serial_number ?? '—') : '—',
            'has_form_photo' => $flags['form_photo'] && filled($row->form_photo_path),
            'has_anomaly' => $hasAnomaly,
            'verified' => $flags['is_verified'] ? (bool) $row->is_verified : false,
            'verified_by' => $verifiedByName !== '' ? $verifiedByName : '—',
            'verified_at' => $verifiedAtFormatted ?? '—',
            'recorded_by' => $recordedByName !== '' ? $recordedByName : '—',
        ];
    }

    private function columnFlags(): array
    {
        return [
            'candidate_name' => Schema::hasColumn('vote_tallies', 'candidate_name'),
            'is_our_candidate' => Schema::hasColumn('vote_tallies', 'is_our_candidate'),
            'ward_id' => Schema::hasColumn('vote_tallies', 'ward_id'),
            'station_code' => Schema::hasColumn('vote_tallies', 'polling_station_code'),
            'registered_voters' => Schema::hasColumn('vote_tallies', 'registered_voters'),
            'spoilt_votes' => Schema::hasColumn('vote_tallies', 'spoilt_votes'),
            'form_serial' => Schema::hasColumn('vote_tallies', 'form_serial_number'),
            'form_photo' => Schema::hasColumn('vote_tallies', 'form_photo_path'),
            'is_verified' => Schema::hasColumn('vote_tallies', 'is_verified'),
            'verified_by' => Schema::hasColumn('vote_tallies', 'verified_by'),
            'verified_at' => Schema::hasColumn('vote_tallies', 'verified_at'),
            'recorded_by' => Schema::hasColumn('vote_tallies', 'recorded_by'),
        ];
    }

    public function getReportData(): array
    {
        $createUrl = VoteTallyResource::hasPage('create')
            ? VoteTallyResource::getUrl('create')
            : '#';

        $indexUrl = VoteTallyResource::hasPage('index')
            ? VoteTallyResource::getUrl('index')
            : '#';

        $seatContext = $this->getSeatContext();

        if (! class_exists(VoteTally::class) || ! Schema::hasTable('vote_tallies')) {
            return $this->emptyReport($createUrl, $indexUrl, $seatContext);
        }

        $flags = $this->columnFlags();
        $tallies = $this->buildFilteredTalliesQuery()->get();

        if ($tallies->isEmpty()) {
            return $this->emptyReport($createUrl, $indexUrl, $seatContext);
        }

        // Competitors' votes are stored in other_aspirants and must be part of every total.
        $competitorVotesTotal = (int) $tallies->sum(fn ($row) => VoteTally::sumOtherAspirantsVotes($row->other_aspirants ?? null));
        $rowVotesTotal = (int) $tallies->sum(fn ($row) => $this->resolveVotesCount($row));
        $totalVotes = $rowVotesTotal + $competitorVotesTotal;

        $ourVotes = (int) $tallies->filter(function ($row) use ($flags) {
            if ($flags['is_our_candidate']) {
                return (bool) $row->is_our_candidate;
            }

            $name = strtolower((string) ($flags['candidate_name'] ? ($row->candidate_name ?? '') : ''));

            return str_contains($name, '(us)') || str_contains($name, 'our candidate');
        })->sum(fn ($row) => $this->resolveVotesCount($row));

        $otherVotes = max(0, $totalVotes - $ourVotes);
        $margin = $ourVotes - $otherVotes;
        $sharePercent = $totalVotes > 0 ? round(($ourVotes / $totalVotes) * 100, 1) : 0;

        $stationsCount = $tallies
            ->map(fn ($row) => $this->resolveStationKey($row))
            ->unique()
            ->count();

        $entriesCount = $tallies->count();
        $verifiedCount = $flags['is_verified']
            ? $tallies->filter(fn ($row) => (bool) $row->is_verified)->count()
            : 0;

        $mappedEntries = $tallies->map(fn ($row) => $this->mapEntryRow($row, $flags))->values();
        $anomalyCount = $mappedEntries->filter(fn (array $item) => $item['has_anomaly'])->count();
        $formProofCount = $mappedEntries->filter(fn (array $item) => $item['has_form_photo'])->count();

        $totalSpoiltVotes = $flags['spoilt_votes']
            ? (int) $tallies
                ->groupBy(fn ($row) => $this->resolveStationKey($row))
                ->sum(fn (Collection $rows) => (int) ($rows->max('spoilt_votes') ?? 0))
            : 0;

        /** @var Collection $grouped */
        $grouped = $tallies->groupBy(function ($row) use ($flags) {
            return $flags['candidate_name'] && filled($row->candidate_name)
                ? (string) $row->candidate_name
                : 'Unspecified Candidate';
        });

        $standings = $grouped->map(function (Collection $rows, int|string $candidate) use ($totalVotes) {
            $candidateName = (string) $candidate;
            $votes = (int) $rows->sum(fn ($r) => $this->resolveVotesCount($r));
            $stations = $rows->map(fn ($r) => $this->resolveStationKey($r))->unique()->count();
            $party = $this->resolvePartyName($rows->first());
            $share = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) . '%' : '0%';

            return [
                'candidate' => $candidateName,
                'party' => $party,
                'stations' => $stations,
                'votes' => $votes,
                'share' => $share,
            ];
        })->values()->all();

        // Add each competitor listed inside other_aspirants to the standings.
        $competitorRows = [];
        foreach ($tallies as $row) {
            $station = $this->resolveStationKey($row);
            foreach (VoteTally::normalizeOtherAspirantsInput($row->other_aspirants ?? null) as $other) {
                $key = mb_strtolower(trim($other['aspirant_name'])) . '|' . mb_strtolower(trim($other['party']));
                $competitorRows[$key] ??= [
                    'candidate' => $other['aspirant_name'],
                    'party' => $other['party'] !== '' ? $other['party'] : '—',
                    'station_names' => [],
                    'votes' => 0,
                ];
                $competitorRows[$key]['votes'] += (int) $other['votes'];
                $competitorRows[$key]['station_names'][$station] = true;
            }
        }
        foreach ($competitorRows as $comp) {
            $standings[] = [
                'candidate' => $comp['candidate'],
                'party' => $comp['party'],
                'stations' => count($comp['station_names']),
                'votes' => $comp['votes'],
                'share' => $totalVotes > 0 ? round(($comp['votes'] / $totalVotes) * 100, 1) . '%' : '0%',
            ];
        }
        usort($standings, fn (array $a, array $b): int => $b['votes'] <=> $a['votes']);

        return [
            'create_url' => $createUrl,
            'index_url' => $indexUrl,
            'seat_context' => $seatContext,
            'our_votes' => $ourVotes,
            'other_votes' => $otherVotes,
            'margin' => $margin,
            'total_votes' => $totalVotes,
            'total_spoilt_votes' => $totalSpoiltVotes,
            'share_percent' => $sharePercent,
            'stations' => $stationsCount,
            'verified_count' => $verifiedCount,
            'entries_count' => $entriesCount,
            'anomaly_count' => $anomalyCount,
            'form_proof_count' => $formProofCount,
            'standings' => $standings,
            'recent_entries' => $mappedEntries->take(25)->all(),
            'all_entries' => $mappedEntries->all(),
        ];
    }

    public function exportExcel(): StreamedResponse
    {
        $seatContext = $this->getSeatContext();
        $filename = 'votes-report-' . now()->format('Y-m-d-His') . '.csv';
        $report = $this->getReportData();

        return response()->streamDownload(function () use ($report, $seatContext) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Microsoft Excel opens symbols cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'Seat',
                'Statutory Form',
                'Polling Station',
                'Station Code',
                'Ward',
                'Candidate',
                'Party / Ticket',
                'Valid Votes',
                'Rejected / Spoilt',
                'Registered Voters',
                'Form Serial No.',
                'Form Photo Attached',
                'Reconciliation Flag',
                'Verification Status',
                'Verified By',
                'Verified At',
            ]);

            foreach ($report['all_entries'] as $entry) {
                fputcsv($handle, [
                    $entry['id'],
                    $seatContext['seat_label'],
                    $seatContext['form_code'],
                    $entry['station'],
                    $entry['station_code'] === '—' ? '' : $entry['station_code'],
                    $entry['ward'] === '—' ? '' : $entry['ward'],
                    $entry['candidate'] === '—' ? '' : $entry['candidate'],
                    $entry['party'] === '—' ? '' : $entry['party'],
                    $entry['votes'],
                    $entry['spoilt_votes'] ?? '',
                    $entry['registered_voters'] ?? '',
                    $entry['form_serial'] === '—' ? '' : $entry['form_serial'],
                    $entry['has_form_photo'] ? 'Yes' : 'No',
                    $entry['has_anomaly'] ? 'Over-turnout Warning' : 'OK',
                    $entry['verified'] ? 'Verified' : 'Pending',
                    $entry['verified_by'] === '—' ? '' : $entry['verified_by'],
                    $entry['verified_at'] === '—' ? '' : $entry['verified_at'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(): Response
    {
        $report = $this->getReportData();
        $seatContext = $report['seat_context'];
        $wardLabel = $this->wardFilter === 'all'
            ? 'All Scoped Wards'
            : ($this->getWardOptions()[(int) $this->wardFilter] ?? 'Selected Ward');
        $verificationLabel = match ($this->verificationFilter) {
            'verified' => 'Verified Only',
            'pending' => 'Pending Verification',
            default => 'All Entries',
        };

        $standingsHtml = '';
        foreach ($report['standings'] as $standing) {
            $standingsHtml .= '<tr>'
                . '<td>' . e($standing['candidate']) . '</td>'
                . '<td>' . e($standing['party']) . '</td>'
                . '<td>' . e(number_format($standing['stations'])) . '</td>'
                . '<td>' . e(number_format($standing['votes'])) . '</td>'
                . '<td>' . e($standing['share']) . '</td>'
                . '</tr>';
        }

        if ($standingsHtml === '') {
            $standingsHtml = '<tr><td colspan="5" style="text-align:center;">No candidate standings available.</td></tr>';
        }

        $rowsHtml = '';
        foreach ($report['all_entries'] as $entry) {
            $statusText = ! empty($entry['verified']) ? 'Verified' : 'Pending';
            if (! empty($entry['has_anomaly'])) {
                $statusText .= ' (Check Turnout)';
            }

            $rowsHtml .= '<tr>'
                . '<td>' . e($entry['station']) . '</td>'
                . '<td>' . e($entry['ward']) . '</td>'
                . '<td>' . e($entry['candidate']) . '</td>'
                . '<td>' . e($entry['party']) . '</td>'
                . '<td>' . e(number_format($entry['votes'])) . '</td>'
                . '<td>' . e($entry['spoilt_votes'] !== null ? number_format($entry['spoilt_votes']) : '—') . '</td>'
                . '<td>' . e($entry['form_serial']) . '</td>'
                . '<td>' . e($statusText) . '</td>'
                . '<td>' . e($entry['verified_by']) . '</td>'
                . '<td>' . e($entry['verified_at']) . '</td>'
                . '</tr>';
        }

        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="10" style="text-align:center;">No station entries available.</td></tr>';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Parallel Tally Votes Report</title>'
            . '<style>body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#111827;}'
            . 'h1{margin:0 0 4px;font-size:17px;}h2{margin:14px 0 6px;font-size:13px;}'
            . 'p.meta{margin:0 0 12px;color:#4b5563;font-size:10px;}'
            . 'table{width:100%;border-collapse:collapse;margin-top:6px;}'
            . 'th,td{border:1px solid #d1d5db;padding:5px 7px;text-align:left;}'
            . 'th{background:#f3f4f6;font-size:10px;}</style></head><body>'
            . '<h1>Parallel Tally Report — ' . e($seatContext['seat_label']) . ' (' . e($seatContext['area']) . ')</h1>'
            . '<p class="meta">Form Reference: ' . e($seatContext['form_code'])
            . ' • Ward: ' . e($wardLabel)
            . ' • Status: ' . e($verificationLabel)
            . ' • Total Valid Votes: ' . e(number_format($report['total_votes']))
            . ' • Rejected/Spoilt: ' . e(number_format($report['total_spoilt_votes']))
            . ' • Stations: ' . e(number_format($report['stations']))
            . ' • Verified: ' . e(number_format($report['verified_count'])) . '/' . e(number_format($report['entries_count'])) . '</p>'
            . '<h2>Candidate Standings</h2>'
            . '<table><thead><tr><th>Candidate</th><th>Party</th><th>Stations</th><th>Votes</th><th>Share</th></tr></thead>'
            . '<tbody>' . $standingsHtml . '</tbody></table>'
            . '<h2>All Polling Station Entries (' . e(number_format($report['entries_count'])) . ')</h2>'
            . '<table><thead><tr><th>Station</th><th>Ward</th><th>Candidate</th><th>Party</th><th>Votes</th><th>Spoilt</th><th>Form Serial</th><th>Status</th><th>Verified By</th><th>Verified At</th></tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody></table></body></html>';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
                ->setPaper('a4', 'landscape')
                ->download('votes-report-' . now()->format('Y-m-d-His') . '.pdf');
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="votes-report-' . now()->format('Y-m-d-His') . '.html"',
        ]);
    }

    private function emptyReport(string $createUrl, string $indexUrl, array $seatContext = []): array
    {
        return [
            'create_url' => $createUrl,
            'index_url' => $indexUrl,
            'seat_context' => $seatContext,
            'our_votes' => 0,
            'other_votes' => 0,
            'margin' => 0,
            'total_votes' => 0,
            'total_spoilt_votes' => 0,
            'share_percent' => 0,
            'stations' => 0,
            'verified_count' => 0,
            'entries_count' => 0,
            'anomaly_count' => 0,
            'form_proof_count' => 0,
            'standings' => [],
            'recent_entries' => [],
            'all_entries' => [],
        ];
    }
}
