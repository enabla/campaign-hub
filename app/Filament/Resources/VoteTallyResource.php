<?php

namespace App\Filament\Resources;

use App\Support\EnforcesCanDelete;
use App\Filament\Resources\VoteTallyResource\Pages;
use App\Models\CampaignSetting;
use App\Models\CompetitorAspirant;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use App\Support\StationCodes;
use App\Support\VoteAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;
use UnitEnum;

class VoteTallyResource extends Resource
{
    use EnforcesCanDelete;

    protected static ?string $model = VoteTally::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Elections & Parallel-Tallying';

    protected static ?string $navigationLabel = 'Vote Tallies';

    protected static ?int $navigationSort = 5;

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = self::currentUser();
        if (! $user || CampaignRoleScope::isCampaigner($user)) {
            return false;
        }

        return VoteAccess::canEnterVotes($user) || CampaignRoleScope::isElectionAgent($user);
    }

    /**
     * IEBC statutory form series per elective seat:
     * 34 President, 35 MP, 36 MCA, 37 Governor, 38 Senator, 39 Woman Representative.
     */
    public static function formPrefixForSeat(?string $seat): string
    {
        return match ($seat) {
            'president' => '34',
            'mp' => '35',
            'mca' => '36',
            'governor' => '37',
            'senator' => '38',
            'women_rep', 'woman_rep' => '39',
            default => '34',
        };
    }

    /**
     * A = polling station, B = constituency (ward for MCA) collation,
     * C = county / national declaration (only president, governor, senator, woman rep).
     */
    public static function formCodeForSeatAndLevel(?string $seat, string $level = 'polling_station'): string
    {
        $prefix = static::formPrefixForSeat($seat);
        $hasCountyForm = in_array($seat, ['president', 'governor', 'senator', 'women_rep', 'woman_rep'], true);

        return match ($level) {
            'constituency' => "Form {$prefix}B",
            'county' => $hasCountyForm ? "Form {$prefix}C" : "Form {$prefix}B",
            default => "Form {$prefix}A",
        };
    }

    public static function statutoryFormForSeat(?string $seat): string
    {
        return static::formCodeForSeatAndLevel($seat, 'polling_station');
    }

    public static function levelOptionsForSeat(?string $seat): array
    {
        $a = static::formCodeForSeatAndLevel($seat, 'polling_station');
        $b = static::formCodeForSeatAndLevel($seat, 'constituency');
        $c = static::formCodeForSeatAndLevel($seat, 'county');

        return match ($seat) {
            'president' => [
                'polling_station' => "Polling Station ({$a})",
                'constituency' => "Constituency Tally ({$b})",
                'county' => "National Declaration ({$c})",
            ],
            'governor', 'senator', 'women_rep', 'woman_rep' => [
                'polling_station' => "Polling Station ({$a})",
                'constituency' => "Constituency Tally ({$b})",
                'county' => "County Declaration ({$c})",
            ],
            'mca' => [
                'polling_station' => "Polling Station ({$a})",
                'constituency' => "Ward Collation ({$b})",
            ],
            default => [
                'polling_station' => "Polling Station ({$a})",
                'constituency' => "Constituency Tally ({$b})",
            ],
        };
    }

    public static function canAccess(): bool
    {
        $user = self::currentUser();
        if (! $user || CampaignRoleScope::isCampaigner($user)) {
            return false;
        }

        return VoteAccess::canEnterVotes($user) || CampaignRoleScope::isElectionAgent($user);
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return static::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        $user = self::currentUser();

        if (! $user) {
            return false;
        }

        if (CampaignRoleScope::isHqOrAdmin($user) || VoteAccess::canManage($user)) {
            return true;
        }

        if (CampaignRoleScope::isElectionAgent($user) || VoteAccess::isPollingAgent($user)) {
            $isVerified = DbSchema::hasColumn('vote_tallies', 'is_verified')
                ? (bool) $record->getAttribute('is_verified')
                : false;

            if ($isVerified) {
                return false;
            }

            if (DbSchema::hasColumn('vote_tallies', 'recorded_by')) {
                $recordedBy = $record->getAttribute('recorded_by');

                return $recordedBy !== null && (int) $recordedBy === (int) $user->getKey();
            }

            return true;
        }

        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return CampaignRoleScope::isHqOrAdmin(self::currentUser()) || VoteAccess::canManage(self::currentUser());
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = self::currentUser();

        if (! $user || ! static::canAccess()) {
            return $query->whereKey(-1);
        }

        $relations = [];
        if (DbSchema::hasColumn('vote_tallies', 'ward_id')) {
            $relations[] = 'ward';
        }
        if (DbSchema::hasColumn('vote_tallies', 'verified_by')) {
            $relations[] = 'verifiedBy';
        }
        if ($relations !== []) {
            $query->with($relations);
        }

        if (CampaignRoleScope::isHqOrAdmin($user) || VoteAccess::canManage($user)) {
            return $query;
        }

        if (CampaignRoleScope::isElectionAgent($user)) {
            return CampaignRoleScope::scopeTallyQueryToAgent($query, $user);
        }

        return $query;
    }

    public static function activeCompetitors(?CampaignSetting $setting = null): array
    {
        if (! class_exists(CompetitorAspirant::class) || ! DbSchema::hasTable('competitor_aspirants')) {
            return [];
        }

        return CompetitorAspirant::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (mixed $c): array {
                if (! is_object($c)) {
                    return [];
                }

                return [
                    'aspirant_name' => (string) ($c->name ?? ''),
                    'party' => (string) ($c->party_or_independent ?? 'Independent'),
                    'votes' => 0,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public static function recalculateTotalVotes(Get $get, Set $set): void
    {
        $ourVotes = max(0, (int) ($get('votes_count') ?? 0));
        $spoilt = max(0, (int) ($get('spoilt_votes') ?? 0));

        $othersTotal = VoteTally::sumOtherAspirantsVotes($get('other_aspirants'));
        $mapTotal = 0;
        $competitorMap = $get('competitor_votes_map');
        if (is_array($competitorMap)) {
            foreach ($competitorMap as $val) {
                $mapTotal += max(0, (int) $val);
            }
        }

        $totalValid = $ourVotes + max($othersTotal, $mapTotal);

        if (DbSchema::hasColumn('vote_tallies', 'total_valid_votes')) {
            $set('total_valid_votes', $totalValid);
        }
        if (DbSchema::hasColumn('vote_tallies', 'total_votes_cast')) {
            $set('total_votes_cast', $totalValid + $spoilt);
        }
    }

    protected static function wardConstituencyId(mixed $wardId): ?int
    {
        if (! filled($wardId) || ! class_exists(Ward::class) || ! DbSchema::hasTable('wards') || ! DbSchema::hasColumn('wards', 'constituency_id')) {
            return null;
        }

        $value = Ward::query()->whereKey((int) $wardId)->value('constituency_id');

        return filled($value) ? (int) $value : null;
    }

    protected static function resolveWardOptions(Get $get, ?CampaignSetting $setting, ?User $user, bool $canVerify, array $agentDefaults): array
    {
        if (! class_exists(Ward::class) || ! DbSchema::hasTable('wards')) {
            return [];
        }

        $seat = $setting?->elective_seat;
        $selectedConstituencyId = $get('constituency_id') ?? $agentDefaults['constituency_id'] ?? null;
        $selectedCountyId = $get('county_id') ?? $agentDefaults['county_id'] ?? $setting?->county_id;
        $hasConstituencyCol = DbSchema::hasColumn('wards', 'constituency_id');
        $hasCountyCol = DbSchema::hasColumn('wards', 'county_id');
        $lockedWardId = $agentDefaults['ward_id'] ?? $user?->ward_id;

        if (! $canVerify && filled($lockedWardId)) {
            return Ward::query()->whereKey((int) $lockedWardId)->orderBy('name')->pluck('name', 'id')->all();
        }

        if ($seat === 'mca' && filled($setting?->ward_id)) {
            return Ward::query()->whereKey((int) $setting->ward_id)->orderBy('name')->pluck('name', 'id')->all();
        }

        $query = Ward::query();

        if (filled($selectedConstituencyId) && $hasConstituencyCol) {
            $query->where('constituency_id', (int) $selectedConstituencyId);
        } elseif ($seat === 'mp' && filled($setting?->constituency_id) && $hasConstituencyCol) {
            $query->where('constituency_id', (int) $setting->constituency_id);
        } elseif ($setting && in_array($seat, CampaignSetting::COUNTY_LEVEL_SEATS, true) && filled($selectedCountyId)) {
            if ($hasCountyCol) {
                $query->where('county_id', (int) $selectedCountyId);
            } elseif ($hasConstituencyCol && DbSchema::hasTable('constituencies')) {
                $query->whereHas('constituency', fn (Builder $q) => $q->where('county_id', (int) $selectedCountyId));
            }
        }

        return $query->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Shows the HQ-recorded IEBC code as soon as the ward and station name are known. */
    protected static function fillOfficialStationCode(Set $set, Get $get, bool $canVerify): void
    {
        $official = StationCodes::official($get('ward_id'), $get('polling_station_name'));

        if ($official !== null) {
            $set('polling_station_code', $official);
        }
    }

    public static function form(Schema $schema): Schema
    {
        $user = self::currentUser();
        $isAgent = CampaignRoleScope::isElectionAgent($user);
        $canVerify = ! $isAgent && (CampaignRoleScope::isHqOrAdmin($user) || VoteAccess::canManage($user));
        $agentDefaults = $isAgent ? CampaignRoleScope::agentDefaults($user) : [];
        $assignedStation = $agentDefaults['polling_station_name'] ?? $user?->polling_station ?? $user?->assigned_polling_station ?? null;
        $assignedStationCode = $agentDefaults['polling_station_code'] ?? $user?->polling_station_code ?? null;
        $setting = class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings')
            ? CampaignSetting::current()
            : null;
        $seat = $setting?->elective_seat;
        $formCodeDefault = static::formCodeForSeatAndLevel($seat, (string) ($agentDefaults['tally_level'] ?? 'polling_station'));
        $ourCandidateName = $setting?->candidate_name ?: 'Our Aspirant';
        $levelOptions = static::levelOptionsForSeat($seat);
        $defaultLevel = $agentDefaults['tally_level'] ?? (array_key_first($levelOptions) ?? 'polling_station');
        $registeredCompetitors = static::activeCompetitors($setting);

        $constituencyOptions = Constituency::query()
            ->when(
                $setting && in_array($setting->elective_seat, CampaignSetting::COUNTY_LEVEL_SEATS, true) && $setting->county_id,
                fn (Builder $q) => $q->where('county_id', (int) $setting->county_id)
            )
            ->when(
                $setting && $setting->elective_seat === 'mp' && $setting->constituency_id,
                fn (Builder $q) => $q->whereKey((int) $setting->constituency_id)
            )
            ->orderBy('name')
            ->pluck('name', 'id');

        $countyOptions = County::query()
            ->when(
                $setting && in_array($setting->elective_seat, CampaignSetting::COUNTY_LEVEL_SEATS, true) && $setting->county_id,
                fn (Builder $q) => $q->whereKey((int) $setting->county_id)
            )
            ->orderBy('name')
            ->pluck('name', 'id');

        $stationFields = [];

        if (DbSchema::hasColumn('vote_tallies', 'tally_level')) {
            $stationFields[] = Select::make('tally_level')
                ->label('Tallying Level & Statutory Form')
                ->options($levelOptions)
                ->default($defaultLevel)
                ->disabled($isAgent)
                ->dehydrated()
                ->live()
                ->required();
        }

        if (DbSchema::hasColumn('vote_tallies', 'county_id')) {
            $stationFields[] = Select::make('county_id')
                ->label('County')
                ->options($countyOptions)
                ->default(fn () => $agentDefaults['county_id'] ?? $setting?->county_id)
                ->disabled($isAgent && filled($agentDefaults['county_id'] ?? null))
                ->dehydrated()
                ->visible(fn (Get $get): bool => ($get('tally_level') ?? $defaultLevel) === 'county')
                ->required(fn (Get $get): bool => ($get('tally_level') ?? $defaultLevel) === 'county');
        }

        if (DbSchema::hasColumn('vote_tallies', 'constituency_id')) {
            $stationFields[] = Select::make('constituency_id')
                ->label('Constituency')
                ->options($constituencyOptions)
                ->default(fn () => $agentDefaults['constituency_id'] ?? $setting?->constituency_id)
                ->disabled($isAgent && filled($agentDefaults['constituency_id'] ?? null))
                ->dehydrated()
                ->searchable()
                ->live()
                ->afterStateUpdated(function (Set $set, Get $get, mixed $state) use ($isAgent): void {
                    if ($isAgent) {
                        return;
                    }
                    $currentWardId = $get('ward_id');
                    if (blank($state)) {
                        $set('ward_id', null);

                        return;
                    }
                    if (filled($currentWardId)) {
                        $wardConstituencyId = static::wardConstituencyId($currentWardId);
                        if ($wardConstituencyId !== null && $wardConstituencyId !== (int) $state) {
                            $set('ward_id', null);
                        }
                    }
                })
                ->visible(fn (Get $get): bool => in_array($get('tally_level') ?? $defaultLevel, ['constituency', 'polling_station'], true))
                ->required(fn (Get $get): bool => ($get('tally_level') ?? $defaultLevel) === 'constituency');
        }

        if (DbSchema::hasColumn('vote_tallies', 'ward_id')) {
            $lockedWard = $agentDefaults['ward_id'] ?? $user?->ward_id;
            $stationFields[] = Select::make('ward_id')
                ->label('Ward')
                ->options(fn (Get $get) => static::resolveWardOptions($get, $setting, $user, $canVerify, $agentDefaults))
                ->default(fn () => $lockedWard ?? $setting?->ward_id)
                ->disabled(fn () => ! $canVerify && filled($lockedWard))
                ->dehydrated()
                ->live()
                ->afterStateUpdated(function (Set $set, Get $get) use ($canVerify): void {
                    static::fillOfficialStationCode($set, $get, $canVerify);
                })
                ->searchable()
                ->visible(fn (Get $get): bool => ($get('tally_level') ?? $defaultLevel) === 'polling_station')
                ->required(fn (Get $get): bool => ($get('tally_level') ?? $defaultLevel) === 'polling_station');
        }

        if (DbSchema::hasColumn('vote_tallies', 'polling_station_name')) {
            $stationFields[] = TextInput::make('polling_station_name')
                ->label('Polling Station / Centre Name')
                ->default(fn () => $assignedStation)
                ->disabled(fn () => ! $canVerify && filled($assignedStation))
                ->dehydrated()
                ->live(onBlur: true)
                ->afterStateUpdated(function (Set $set, Get $get) use ($canVerify): void {
                    static::fillOfficialStationCode($set, $get, $canVerify);
                })
                ->required(fn (Get $get): bool => ($get('tally_level') ?? $defaultLevel) === 'polling_station')
                ->maxLength(255);
        }

        $lockedWardForCode = $agentDefaults['ward_id'] ?? $user?->ward_id ?? $setting?->ward_id;

        if (DbSchema::hasColumn('vote_tallies', 'polling_station_code')) {
            $stationFields[] = TextInput::make('polling_station_code')
                ->label('IEBC Station Code')
                ->default(fn () => $assignedStationCode)
                // Locked when HQ has recorded the code for this station; otherwise the agent fills it in.
                ->disabled(fn (Get $get) => ! $canVerify
                    && (filled($assignedStationCode) || StationCodes::official($get('ward_id') ?? $lockedWardForCode, $get('polling_station_name') ?? $assignedStation) !== null))
                ->helperText(fn (Get $get): string => StationCodes::official($get('ward_id') ?? $lockedWardForCode, $get('polling_station_name') ?? $assignedStation) !== null
                    ? 'Filled in by HQ for this station.'
                    : 'HQ has not recorded a code for this station yet. Enter it from the form; it will be saved for this station.')
                ->dehydrated()
                ->maxLength(60);
        }

        if (DbSchema::hasColumn('vote_tallies', 'form_serial_number')) {
            $stationFields[] = TextInput::make('form_serial_number')
                ->label(fn (Get $get) => static::formCodeForSeatAndLevel($seat, (string) ($get('tally_level') ?? $defaultLevel)) . ' Serial No.')
                ->maxLength(100);
        }

        $uploadField = null;
        if (DbSchema::hasColumn('vote_tallies', 'form_photo_path')) {
            $uploadLabel = fn (Get $get) => 'Upload Signed ' . static::formCodeForSeatAndLevel($seat, (string) ($get('tally_level') ?? $defaultLevel)) . ' (Photo / Scan)';

            $uploadField = FileUpload::make('form_photo_path')
                ->label($uploadLabel)
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->directory('tally-forms')
                ->visibility('private');
        }

        $resultsFields = [];

        if (DbSchema::hasColumn('vote_tallies', 'candidate_name')) {
            $resultsFields[] = TextInput::make('candidate_name')
                ->label(new HtmlString('<strong>Our Aspirant Name</strong>'))
                ->default($ourCandidateName)
                ->required()
                ->maxLength(255);
        }

        if (DbSchema::hasColumn('vote_tallies', 'party_or_label')) {
            $resultsFields[] = TextInput::make('party_or_label')
                ->label('Party / Independent Label')
                ->default(fn () => $setting?->party_name)
                ->maxLength(120);
        }

        if (DbSchema::hasColumn('vote_tallies', 'votes_count')) {
            $resultsFields[] = TextInput::make('votes_count')
                ->label(new HtmlString('<strong>Our Aspirant Votes (' . e($ourCandidateName) . ')</strong>'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotalVotes($get, $set))
                ->extraInputAttributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])
                ->required();
        }

        if (DbSchema::hasColumn('vote_tallies', 'spoilt_votes')) {
            $resultsFields[] = TextInput::make('spoilt_votes')
                ->label('Spoilt Votes')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotalVotes($get, $set))
                ->extraInputAttributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*']);
        }

        if (DbSchema::hasColumn('vote_tallies', 'registered_voters')) {
            $resultsFields[] = TextInput::make('registered_voters')
                ->label('Registered Voters')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->extraInputAttributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*']);
        }

        if (DbSchema::hasColumn('vote_tallies', 'other_aspirants')) {
            if ($registeredCompetitors !== []) {
                $presetInputs = [];
                foreach ($registeredCompetitors as $idx => $comp) {
                    $labelText = $comp['aspirant_name'] . ' (' . $comp['party'] . ')';
                    $presetInputs[] = TextInput::make("competitor_votes_map.c_{$idx}")
                        ->label(new HtmlString('<strong>' . e($labelText) . '</strong>'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotalVotes($get, $set))
                        ->extraInputAttributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*']);
                }

                $resultsFields[] = Section::make('Competitor Aspirants Votes (Auto-Listed from HQ)')
                    ->description('Competitor names and political parties/independent labels are pre-set by HQ—enter each competitor\'s vote count below.')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema($presetInputs)
                    ->columnSpanFull();
            } else {
                $resultsFields[] = Repeater::make('other_aspirants')
                    ->label('Other Aspirants & Votes')
                    ->schema([
                        TextInput::make('aspirant_name')
                            ->label('Aspirant Name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('party')
                            ->label('Party / Ticket')
                            ->maxLength(120),
                        TextInput::make('votes')
                            ->label('Votes')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotalVotes($get, $set))
                            ->extraInputAttributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*'])
                            ->required(),
                    ])
                    ->columns(['default' => 1, 'sm' => 3])
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => static::recalculateTotalVotes($get, $set))
                    ->columnSpanFull();
            }
        }

        if (DbSchema::hasColumn('vote_tallies', 'total_valid_votes')) {
            $resultsFields[] = TextInput::make('total_valid_votes')
                ->label('Total Valid Votes (Auto)')
                ->numeric()
                ->integer()
                ->readOnly()
                ->dehydrated()
                ->default(0);
        }

        if (DbSchema::hasColumn('vote_tallies', 'total_votes_cast')) {
            $resultsFields[] = TextInput::make('total_votes_cast')
                ->label('Total Votes Cast Incl. Spoilt (Auto)')
                ->numeric()
                ->integer()
                ->readOnly()
                ->dehydrated()
                ->default(0);
        }

        if (DbSchema::hasColumn('vote_tallies', 'notes')) {
            $resultsFields[] = Textarea::make('notes')
                ->label('Agent / Tallying Centre Notes')
                ->columnSpanFull();
        }

        if (DbSchema::hasColumn('vote_tallies', 'is_our_candidate')) {
            $resultsFields[] = Toggle::make('is_our_candidate')
                ->label('Our Aspirant Entry')
                ->default(true);
        }

        if (DbSchema::hasColumn('vote_tallies', 'is_verified')) {
            $resultsFields[] = Toggle::make('is_verified')
                ->label('Verified Tally')
                ->default(false)
                ->visible($canVerify);
        }

        $components = [
            Section::make('Polling Station & Statutory Form Details')
                ->columns(['default' => 1, 'sm' => 2])
                ->schema($stationFields),
            Section::make(new HtmlString('Our Aspirant: <strong>' . e($ourCandidateName) . '</strong> — Aspirant Results & Spoilt Votes'))
                ->columns(['default' => 1, 'sm' => 2])
                ->schema($resultsFields),
        ];

        if ($uploadField) {
            $components[] = Section::make('Statutory Form Upload (' . $formCodeDefault . ')')
                ->schema([$uploadField]);
        }

        return $schema->components($components);
    }

    public static function table(Table $table): Table
    {
        $columns = [];
        $filters = [];
        $recordActions = [];
        $toolbarActions = [];
        $hasVerifiedCol = DbSchema::hasColumn('vote_tallies', 'is_verified');
        $canManage = CampaignRoleScope::isHqOrAdmin(self::currentUser()) || VoteAccess::canManage(self::currentUser());
        $seat = class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings')
            ? CampaignSetting::current()->elective_seat
            : null;

        if (DbSchema::hasColumn('vote_tallies', 'tally_level')) {
            $columns[] = Tables\Columns\TextColumn::make('tally_level')
                ->label('Form / Level')
                ->formatStateUsing(fn (?string $state) => static::formCodeForSeatAndLevel($seat, (string) ($state ?? 'polling_station')) . ' (' . ucfirst(str_replace('_', ' ', (string) ($state ?? 'polling_station'))) . ')')
                ->badge()
                ->sortable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'polling_station_name')) {
            $columns[] = Tables\Columns\TextColumn::make('polling_station_name')
                ->label('Polling Station')
                ->searchable()
                ->sortable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'polling_station_code')) {
            $columns[] = Tables\Columns\TextColumn::make('polling_station_code')
                ->label('IEBC Code')
                ->searchable()
                ->sortable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'constituency_id')) {
            $columns[] = Tables\Columns\TextColumn::make('constituency_id')
                ->label('Constituency')
                ->formatStateUsing(function ($state, Model $record): string {
                    if ($record instanceof VoteTally) {
                        if ($record->relationLoaded('constituency') && $record->constituency) {
                            return (string) $record->constituency->name;
                        }
                        if ($record->ward?->constituency?->name) {
                            return (string) $record->ward->constituency->name;
                        }
                    }
                    if (filled($state) && class_exists(Constituency::class)) {
                        return (string) (Constituency::query()->whereKey((int) $state)->value('name') ?? $state);
                    }

                    return '—';
                });
        }

        if (DbSchema::hasColumn('vote_tallies', 'total_valid_votes')) {
            $columns[] = Tables\Columns\TextColumn::make('total_valid_votes')
                ->label('Total Valid Votes')
                ->numeric()
                ->sortable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'candidate_name')) {
            $columns[] = Tables\Columns\TextColumn::make('candidate_name')
                ->label('Our Aspirant')
                ->formatStateUsing(fn (?string $state) => filled($state) ? '<strong>' . e($state) . '</strong>' : '—')
                ->html()
                ->searchable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'votes_count')) {
            $columns[] = Tables\Columns\TextColumn::make('votes_count')
                ->label('Our Aspirant Votes')
                ->formatStateUsing(fn ($state) => '<strong>' . number_format((int) $state) . '</strong>')
                ->html()
                ->numeric()
                ->sortable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'other_aspirants')) {
            $columns[] = Tables\Columns\TextColumn::make('other_aspirants')
                ->label('Other Aspirants Votes')
                ->formatStateUsing(function ($state): string {
                    $rows = VoteTally::normalizeOtherAspirantsInput($state);
                    if ($rows === []) {
                        return '—';
                    }

                    return collect($rows)
                        ->map(function (array $row): string {
                            $partyPart = filled($row['party'] ?? null) ? ' (' . e((string) $row['party']) . ')' : '';

                            return e((string) ($row['aspirant_name'] ?? 'Aspirant')) . $partyPart . ': ' . number_format((int) ($row['votes'] ?? 0));
                        })
                        ->implode(', ');
                })
                ->html()
                ->wrap();
        }

        if (DbSchema::hasColumn('vote_tallies', 'spoilt_votes')) {
            $columns[] = Tables\Columns\TextColumn::make('spoilt_votes')
                ->label('Spoilt')
                ->numeric()
                ->sortable()
                ->toggleable();
        }

        if (DbSchema::hasColumn('vote_tallies', 'form_photo_path')) {
            $columns[] = Tables\Columns\TextColumn::make('form_photo_path')
                ->label('Statutory Form File')
                ->formatStateUsing(fn (?string $state) => filled($state) ? basename($state) : '—')
                ->url(fn (?string $state, Model $record) => filled($state) ? route('tally-forms.show', $record->getKey()) : null, shouldOpenInNewTab: true);
        }

        if ($hasVerifiedCol) {
            $columns[] = Tables\Columns\IconColumn::make('is_verified')
                ->label('Verified')
                ->boolean();

            if ($canManage) {
                $filters[] = TernaryFilter::make('is_verified')
                    ->label('Verification Status')
                    ->placeholder('All Tallies')
                    ->trueLabel('Verified Only')
                    ->falseLabel('Pending Verification');
            }
        }

        if ($hasVerifiedCol && $canManage) {
            $recordActions[] = Action::make('verify')
                ->label('Verify')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Verify Vote Tally')
                ->modalDescription('Confirm that this vote tally matches the official statutory form.')
                ->visible(fn (Model $record): bool => ! (bool) $record->getAttribute('is_verified'))
                ->action(function (Model $record): void {
                    $record->update(static::verificationPayload(true, self::currentUser()));

                    Notification::make()->title('Vote tally verified')->success()->send();
                });

            $recordActions[] = Action::make('unverify')
                ->label('Unverify')
                ->icon('heroicon-o-x-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Unverify Vote Tally')
                ->modalDescription('Revert this tally to pending verification and clear verifier audit details.')
                ->visible(fn (Model $record): bool => (bool) $record->getAttribute('is_verified'))
                ->action(function (Model $record): void {
                    $record->update(static::verificationPayload(false, self::currentUser()));

                    Notification::make()->title('Vote tally marked as unverified')->warning()->send();
                });

            $toolbarActions[] = BulkAction::make('unverifySelected')
                ->label('Unverify Selected')
                ->icon('heroicon-o-x-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Unverify Selected Vote Tallies')
                ->modalDescription('Revert selected vote tallies to pending verification.')
                ->deselectRecordsAfterCompletion()
                ->action(function (Collection $records): void {
                    $actor = self::currentUser();
                    $updatedCount = 0;

                    foreach ($records as $record) {
                        $record->update(static::verificationPayload(false, $actor));
                        $updatedCount++;
                    }

                    Notification::make()->title("Marked {$updatedCount} vote tally entry(ies) as unverified")->warning()->send();
                });
        }

        $recordActions[] = EditAction::make();

        return $table
            ->columns($columns)
            ->filters($filters)
            ->recordActions($recordActions)
            ->toolbarActions($toolbarActions);
    }

    public static function verificationPayload(bool $verified, ?User $actor = null): array
    {
        $actor ??= self::currentUser();
        $payload = [];

        if (DbSchema::hasColumn('vote_tallies', 'is_verified')) {
            $payload['is_verified'] = $verified;
        }

        if ($verified) {
            if (DbSchema::hasColumn('vote_tallies', 'verified_by') && $actor) {
                $payload['verified_by'] = $actor->getKey();
            }
            if (DbSchema::hasColumn('vote_tallies', 'verified_at')) {
                $payload['verified_at'] = now();
            }
        } else {
            if (DbSchema::hasColumn('vote_tallies', 'verified_by')) {
                $payload['verified_by'] = null;
            }
            if (DbSchema::hasColumn('vote_tallies', 'verified_at')) {
                $payload['verified_at'] = null;
            }
        }

        return $payload;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVoteTallies::route('/'),
            'create' => Pages\CreateVoteTally::route('/create'),
            'edit' => Pages\EditVoteTally::route('/{record}/edit'),
        ];
    }
}
