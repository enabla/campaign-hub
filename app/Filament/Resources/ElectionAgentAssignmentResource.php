<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ElectionAgentAssignmentResource\Pages;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Support\CampaignTeamAccess;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class ElectionAgentAssignmentResource extends Resource
{
    protected static ?string $model = ElectionAgentAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?string $navigationLabel = 'Election Agents';

    protected static ?int $navigationSort = 5;

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function canAccess(): bool
    {
        return CampaignTeamAccess::canRegisterTeam(self::currentUser());
    }

    public static function canCreate(): bool
    {
        return CampaignTeamAccess::canRegisterTeam(self::currentUser());
    }

    public static function canEdit(Model $record): bool
    {
        return CampaignTeamAccess::canRegisterTeam(self::currentUser());
    }

    public static function canDelete(Model $record): bool
    {
        return CampaignTeamAccess::isAspirant(self::currentUser())
            || CampaignTeamAccess::isChiefCampaigner(self::currentUser());
    }

    /**
     * V10: when an existing user is picked, pre-fill the deployment fields with
     * what they had as an agent before (latest assignment), or with the area
     * saved on their account. Everything stays editable until the form is saved.
     */
    public static function prefillFromUser(Set $set, mixed $userId, ?string $seat): void
    {
        if (blank($userId)) {
            return;
        }

        $user = User::query()->find($userId);
        if (! $user) {
            return;
        }

        $last = ElectionAgentAssignment::query()
            ->where('user_id', $user->getKey())
            ->latest('id')
            ->first();

        $fields = ['county_id', 'constituency_id', 'ward_id', 'village_id', 'polling_station_name', 'polling_station_code', 'tallying_centre_name'];
        foreach ($fields as $field) {
            $value = $last?->getAttribute($field);
            if (blank($value)) {
                $value = $user->getAttribute($field);
            }
            if (filled($value)) {
                $set($field, $value);
            }
        }

        if ($last && filled($last->agent_level)) {
            $set('agent_level', $last->agent_level);
            $set('statutory_form_code', VoteTallyResource::formCodeForSeatAndLevel($seat, (string) $last->agent_level));
        }
    }

    public static function form(Schema $schema): Schema
    {
        $setting = class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings')
            ? CampaignSetting::current()
            : null;
        $seat = $setting?->elective_seat;
        $formPrefix = VoteTallyResource::formPrefixForSeat($seat);

        return $schema->components([
            Section::make('Agent Identity (Select Existing Campaigner/User or Register New)')
                ->description('A registered campaigner can be selected directly here to serve as an election agent.')
                ->columns(2)
                ->schema([
                    Toggle::make('create_new_agent_user')
                        ->label('Create New User Account for Agent')
                        ->default(fn (?ElectionAgentAssignment $record): bool => $record === null && ! request()->filled('user_id'))
                        ->visible(fn (?ElectionAgentAssignment $record): bool => $record === null)
                        ->live()
                        ->dehydrated(false)
                        ->columnSpanFull(),

                    Select::make('user_id')
                        ->label('Existing Campaigner / User')
                        ->options(fn () => User::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(function (mixed $u): array {
                                if (! is_object($u)) {
                                    return [];
                                }

                                $key = method_exists($u, 'getKey') ? $u->getKey() : ($u->id ?? null);
                                if ($key === null) {
                                    return [];
                                }

                                $name = (string) ($u->name ?? '');
                                $email = (string) ($u->email ?? '');

                                return [$key => $name . ($email !== '' ? " ({$email})" : '')];
                            })
                            ->all())
                        ->default(fn () => request()->integer('user_id') ?: null)
                        ->live()
                        ->afterStateUpdated(function (Set $set, mixed $state, ?ElectionAgentAssignment $record) use ($seat): void {
                            if ($record === null) {
                                static::prefillFromUser($set, $state, $seat);
                            }
                        })
                        ->searchable()
                        ->preload()
                        ->visible(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record !== null || !                    (bool) $get('create_new_agent_user'))
                        ->required(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record !== null || !                   (bool) $get('create_new_agent_user'))
                        ->disabled(fn (?ElectionAgentAssignment $record): bool => $record !== null),
                    TextInput::make('new_agent_name')
                        ->label('Agent Full Name')
                        ->visible(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user'))
                        ->required(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user'))
                        ->maxLength(255)
                        ->dehydrated(false),

                    TextInput::make('new_agent_email')
                        ->label('Agent Sign-In Email')
                        ->email()
                        ->visible(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user'))
                        ->required(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user'))
                        ->unique('users', 'email')
                        ->maxLength(255)
                        ->dehydrated(false),

                    TextInput::make('new_agent_phone')
                        ->label('Agent Phone Number')
                        ->tel()
                        ->visible(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user') && DbSchema::hasColumn('users', 'phone'))
                        ->maxLength(30)
                        ->dehydrated(false),

                    TextInput::make('new_agent_password')
                        ->label('Initial Sign-In Password')
                        ->password()
                        ->revealable()
                        ->visible(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user'))
                        ->required(fn (Get $get, ?ElectionAgentAssignment $record): bool => $record === null && (bool) $get('create_new_agent_user'))
                        ->minLength(8)
                        ->dehydrated(false),
                ]),

            Section::make('Agent Deployment Level & Jurisdiction')
                ->columns(2)
                ->schema([
                    Select::make('agent_level')
                        ->label('Agent Level')
                        ->options(ElectionAgentAssignment::AGENT_LEVELS)
                        ->default('polling_station')
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?string $state) use ($seat): void {
                            $set('statutory_form_code', VoteTallyResource::formCodeForSeatAndLevel($seat, (string) $state));
                        })
                        ->required(),

                    Select::make('status')
                        ->options([
                            'assigned' => 'Assigned',
                            'deployed' => 'Deployed at Centre / Station',
                            'submitted' => 'Forms Uploaded',
                            'verified' => 'Verified by Command Centre',
                        ])
                        ->default('assigned')
                        ->required(),

                    Select::make('county_id')
                        ->label('County')
                        ->options(fn () => class_exists(County::class) && DbSchema::hasTable('counties')
                            ? County::query()->orderBy('name')->pluck('name', 'id')
                            : [])
                        ->default(fn () => request()->integer('county_id') ?: $setting?->county_id)
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('constituency_id', null);
                            $set('ward_id', null);
                            $set('village_id', null);
                        })
                        ->required(),

                    Select::make('constituency_id')
                        ->label('Constituency')
                        ->options(fn (Get $get) => class_exists(Constituency::class) && DbSchema::hasTable('constituencies')
                            ? Constituency::query()
                                ->when(filled($get('county_id')), fn (Builder $q) => $q->where('county_id', (int) $get('county_id')))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                            : [])
                        ->default(fn () => request()->integer('constituency_id') ?: $setting?->constituency_id)
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('ward_id', null);
                            $set('village_id', null);
                        })
                        ->visible(fn (Get $get): bool => in_array($get('agent_level'), ['constituency', 'polling_station'], true))
                        ->required(fn (Get $get): bool => in_array($get('agent_level'), ['constituency', 'polling_station'], true)),

                    Select::make('ward_id')
                        ->label('Ward')
                        ->options(fn (Get $get) => class_exists(Ward::class) && DbSchema::hasTable('wards')
                            ? Ward::query()
                                ->when(
                                    filled($get('constituency_id')) && DbSchema::hasColumn('wards', 'constituency_id'),
                                    fn (Builder $q) => $q->where('constituency_id', (int) $get('constituency_id'))
                                )
                                ->orderBy('name')
                                ->pluck('name', 'id')
                            : [])
                        ->default(fn () => request()->integer('ward_id') ?: $setting?->ward_id)
                        ->searchable()
                        ->live()
                        ->visible(fn (Get $get): bool => $get('agent_level') === 'polling_station')
                        ->required(fn (Get $get): bool => $get('agent_level') === 'polling_station'),

                    Select::make('village_id')
                        ->label('Village (Optional)')
                        ->options(fn (Get $get) => class_exists(Village::class) && DbSchema::hasTable('villages')
                            ? Village::query()
                                ->when(
                                    filled($get('ward_id')) && DbSchema::hasColumn('villages', 'ward_id'),
                                    fn (Builder $q) => $q->where('ward_id', (int) $get('ward_id'))
                                )
                                ->orderBy('name')
                                ->pluck('name', 'id')
                            : [])
                        ->default(fn () => request()->integer('village_id') ?: null)
                        ->searchable()
                        ->visible(fn (Get $get): bool => $get('agent_level') === 'polling_station'),

                    // Dropdown of the ward's polling stations / streams (each has its own IEBC code and Form).
                    Select::make('polling_station_name')
                        ->label('Polling Station / Stream')
                        ->helperText(fn (Get $get): string => blank($get('ward_id'))
                            ? 'Choose the ward first, then pick the station or stream.'
                            : 'Pick the stream this agent will cover. The IEBC code fills in.')
                        ->options(fn (Get $get) => \App\Support\StationCodes::namesForWard($get('ward_id')))
                        ->getOptionLabelUsing(fn ($value): ?string => filled($value) ? (string) $value : null)
                        ->searchable()
                        ->live()
                        ->disabled(fn (Get $get): bool => blank($get('ward_id')))
                        ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                            $set('polling_station_code', filled($state) ? \App\Support\StationCodes::official($get('ward_id'), $state) : null);
                        })
                        ->visible(fn (Get $get): bool => $get('agent_level') === 'polling_station'
                            && (blank($get('ward_id')) || \App\Support\StationCodes::namesForWard($get('ward_id')) !== []))
                        ->required(fn (Get $get): bool => $get('agent_level') === 'polling_station'),

                    // Fallback only when the chosen ward has no stations on file yet.
                    TextInput::make('polling_station_name')
                        ->label('Polling Station / Stream Name')
                        ->helperText('No stations are on file for this ward yet, so type the name.')
                        ->default(fn () => request()->string('polling_station_name')->toString() ?: null)
                        ->visible(fn (Get $get): bool => $get('agent_level') === 'polling_station'
                            && filled($get('ward_id')) && \App\Support\StationCodes::namesForWard($get('ward_id')) === [])
                        ->required(fn (Get $get): bool => $get('agent_level') === 'polling_station')
                        ->maxLength(255),

                    TextInput::make('polling_station_code')
                        ->label('IEBC Polling Station Code')
                        ->default(fn () => request()->string('polling_station_code')->toString() ?: null)
                        ->visible(fn (Get $get): bool => $get('agent_level') === 'polling_station')
                        ->maxLength(60),

                    TextInput::make('tallying_centre_name')
                        ->label('Constituency / County Tallying Centre Name')
                        ->visible(fn (Get $get): bool => in_array($get('agent_level'), ['constituency', 'county'], true))
                        ->required(fn (Get $get): bool => in_array($get('agent_level'), ['constituency', 'county'], true))
                        ->maxLength(255),

                    TextInput::make('iebc_stream_or_code')
                        ->label('IEBC Stream / Tallying Centre Code')
                        ->maxLength(80),

                    TextInput::make('oath_or_badge_number')
                        ->label('IEBC Oath of Secrecy / Accreditation Badge No.')
                        ->maxLength(100),
                ]),

            Section::make('Statutory Forms & Credential Uploads')
                ->columns(2)
                ->schema([
                    TextInput::make('statutory_form_code')
                        ->label('Statutory Form Type')
                        ->default("Form {$formPrefix}A")
                        ->placeholder("e.g., Form {$formPrefix}A / Form {$formPrefix}B")
                        ->maxLength(30),

                    TextInput::make('statutory_form_serial')
                        ->label('Statutory Form Serial Number')
                        ->maxLength(100),

                    FileUpload::make('credential_doc_path')
                        ->label('Appointment Letter / IEBC Oath Form')
                        ->acceptedFileTypes(['application/pdf', 'image/*'])
                        ->directory('agent-credentials')
                        ->visibility('private'),

                    FileUpload::make('statutory_form_upload_path')
                        ->label('Signed Statutory Tally Form Scan / Photo')
                        ->acceptedFileTypes(['application/pdf', 'image/*'])
                        ->directory('agent-statutory-forms')
                        ->visibility('private'),

                    Textarea::make('notes')
                        ->label('Agent Deployment & Handover Notes')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Agent Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('agent_level')
                    ->label('Level')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => ElectionAgentAssignment::AGENT_LEVELS[$state] ?? ucfirst((string) $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('constituency.name')
                    ->label('Constituency')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('polling_station_name')
                    ->label('Station / Tallying Centre')
                    ->state(fn (ElectionAgentAssignment $record): ?string => $record->polling_station_name ?: $record->tallying_centre_name)
                    ->searchable(),
                Tables\Columns\TextColumn::make('oath_or_badge_number')
                    ->label('Badge / Oath No.')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('statutory_form_code')
                    ->label('Form')
                    ->badge()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'verified' => 'success',
                        'submitted' => 'info',
                        'deployed' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('agent_level')
                    ->options(ElectionAgentAssignment::AGENT_LEVELS),
                SelectFilter::make('status')
                    ->options([
                        'assigned' => 'Assigned',
                        'deployed' => 'Deployed',
                        'submitted' => 'Forms Uploaded',
                        'verified' => 'Verified',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListElectionAgentAssignments::route('/'),
            'create' => Pages\CreateElectionAgentAssignment::route('/create'),
            'edit' => Pages\EditElectionAgentAssignment::route('/{record}/edit'),
        ];
    }
}
