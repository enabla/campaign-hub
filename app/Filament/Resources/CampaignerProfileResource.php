<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CampaignerProfileResource\Pages;
use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\InterestGroup;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Support\CampaignTeamAccess;
use App\Support\EnforcesCanDelete;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Str;
use UnitEnum;

class CampaignerProfileResource extends Resource
{
    use EnforcesCanDelete;

    protected static ?string $model = CampaignerProfile::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?string $navigationLabel = 'Ground Campaign Team';

    protected static ?int $navigationSort = 3;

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

    private static function interestGroupOptions(): array
    {
        if (! class_exists(InterestGroup::class) || ! DbSchema::hasTable('interest_groups')) {
            return [];
        }

        $query = InterestGroup::query();
        if (DbSchema::hasColumn('interest_groups', 'is_active')) {
            $query->where('is_active', true);
        }
        if (DbSchema::hasColumn('interest_groups', 'sort_order')) {
            $query->orderBy('sort_order');
        }

        $labelCol = collect(['name_en', 'name', 'title', 'label', 'name_sw'])
            ->first(fn (string $col): bool => DbSchema::hasColumn('interest_groups', $col));

        if ($labelCol) {
            $query->orderBy($labelCol);

            return $query->pluck($labelCol, 'id')->all();
        }

        // 1. In interestGroupOptions():
    return $query->get()->mapWithKeys(function (mixed $g): array {
        if (! $g instanceof InterestGroup) {
            return [];
        }

        return [$g->getKey() => $g->display_name];
    })->all();
        }

    public static function form(Schema $schema): Schema
    {
        $actor = self::currentUser();
        $canGrantContactPrivilege = CampaignTeamAccess::isAspirant($actor);
        $setting = class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings')
            ? CampaignSetting::current()
            : null;

        return $schema->components([
            Section::make('Campaigner Account & Sign-In Credentials')
                ->description('Select an existing user or create a new login account for this campaigner.')
                ->columns([
                    'default' => 1,
                    'md' => 2,
                    'lg' => 2,
                ])
                ->columnSpanFull()
                ->schema([
                    Toggle::make('create_new_user')
                        ->label('Register New User Account')
                        ->default(fn (?CampaignerProfile $record): bool => $record === null)
                        ->visible(fn (?CampaignerProfile $record): bool => $record === null)
                        ->live()
                        ->dehydrated(false)
                        ->columnSpanFull(),

                    Select::make('user_id')
                        ->label('Existing User Account')
                        ->options(fn (?CampaignerProfile $record) => User::query()
                            ->when($record === null, fn ($q) => $q->whereNotIn('id', CampaignerProfile::query()->pluck('user_id')->all()))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->visible(fn (Get $get, ?CampaignerProfile $record): bool => $record !== null || ! (bool) $get('create_new_user'))
                        ->required(fn (Get $get, ?CampaignerProfile $record): bool => $record !== null || ! (bool) $get('create_new_user'))
                        ->disabled(fn (?CampaignerProfile $record): bool => $record !== null),

                    TextInput::make('new_user_name')
                        ->label('Full Name')
                        ->visible(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user'))
                        ->required(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user'))
                        ->maxLength(255)
                        ->dehydrated(false),

                    TextInput::make('new_user_email')
                        ->label('Email Address (for Sign-In)')
                        ->email()
                        ->visible(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user'))
                        ->required(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user'))
                        ->unique('users', 'email')
                        ->maxLength(255)
                        ->dehydrated(false),

                    TextInput::make('new_user_phone')
                        ->label('Phone Number')
                        ->tel()
                        ->visible(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user') && DbSchema::hasColumn('users', 'phone'))
                        ->maxLength(30)
                        ->dehydrated(false),

                    TextInput::make('new_user_password')
                        ->label('Initial Sign-In Password')
                        ->password()
                        ->revealable()
                        ->visible(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user'))
                        ->required(fn (Get $get, ?CampaignerProfile $record): bool => $record === null && (bool) $get('create_new_user'))
                        ->minLength(8)
                        ->dehydrated(false),
                ]),

            Section::make('Territory Assignment')
                ->description('Assign the administrative or polling-station level covered by this campaigner.')
                ->columns([
                    'default' => 2,
                    'md' => 4,
                    'lg' => 4,
                ])
                ->columnSpanFull()
                ->schema([
                    Select::make('territory_level')
                        ->label('Territory Level')
                        ->options(CampaignerProfile::TERRITORY_LEVELS)
                        ->default('ward')
                        ->live()
                        ->required(),

                    Select::make('county_id')
                        ->label('County')
                        ->options(fn () => class_exists(County::class) && DbSchema::hasTable('counties')
                            ? County::query()->orderBy('name')->pluck('name', 'id')->all()
                            : [])
                        ->default(fn () => $setting?->county_id)
                        ->searchable()
                        ->preload()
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
                                ->all()
                            : [])
                        ->default(fn () => $setting?->constituency_id)
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('ward_id', null);
                            $set('village_id', null);
                        })
                        ->visible(fn (Get $get): bool => in_array($get('territory_level'), ['constituency', 'ward', 'village', 'polling_station'], true))
                        ->required(fn (Get $get): bool => in_array($get('territory_level'), ['constituency', 'ward', 'village', 'polling_station'], true)),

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
                                ->all()
                            : [])
                        ->default(fn () => $setting?->ward_id)
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('village_id', null))
                        ->visible(fn (Get $get): bool => in_array($get('territory_level'), ['ward', 'village', 'polling_station'], true))
                        ->required(fn (Get $get): bool => in_array($get('territory_level'), ['ward', 'village', 'polling_station'], true)),

                    Select::make('village_id')
                        ->label('Village (Optional / If Registered)')
                        ->options(fn (Get $get) => class_exists(Village::class) && DbSchema::hasTable('villages')
                            ? Village::query()
                                ->when(
                                    filled($get('ward_id')) && DbSchema::hasColumn('villages', 'ward_id'),
                                    fn (Builder $q) => $q->where('ward_id', (int) $get('ward_id'))
                                )
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all()
                            : [])
                        ->searchable()
                        ->preload()
                        ->visible(fn (Get $get): bool => in_array($get('territory_level'), ['village', 'polling_station'], true)),

                    TextInput::make('polling_station_name')
                        ->label('Polling Station Name')
                        ->placeholder('e.g., ACK Kiuu Primary School Polling Station')
                        ->visible(fn (Get $get): bool => in_array($get('territory_level'), ['polling_station', 'village'], true))
                        ->required(fn (Get $get): bool => $get('territory_level') === 'polling_station')
                        ->maxLength(255),

                    TextInput::make('polling_station_code')
                        ->label('IEBC Polling Station Code')
                        ->visible(fn (Get $get): bool => $get('territory_level') === 'polling_station')
                        ->maxLength(60),
                ]),

            Section::make('Represented Groups & Privileges')
                ->columns([
                    'default' => 1,
                    'md' => 2,
                    'lg' => 2,
                ])
                ->columnSpanFull()
                ->schema([
                    Select::make('interestGroups')
                        ->label('Represented Interest Groups')
                        ->options(fn (): array => self::interestGroupOptions())
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->dehydrated(false)
                        ->createOptionForm([
                            TextInput::make('name_en')
                                ->label('Group Name (English)')
                                ->required()
                                ->maxLength(150),
                            TextInput::make('name_sw')
                                ->label('Group Name (Kiswahili)')
                                ->maxLength(150),
                            Select::make('category')
                                ->options([
                                    'agriculture' => 'Agriculture & Cooperatives',
                                    'transport' => 'Transport & Bodaboda Operators',
                                    'education' => 'Teachers & Education',
                                    'demographic' => 'Youths, Women & PWD',
                                    'faith' => 'Churches & Faith-Based Groups',
                                    'business' => 'Traders & SMEs',
                                    'other' => 'Other Community Group',
                                ]),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            $payload = [];
                            $groupLabel = trim((string) $data['name_en']);
                            if (DbSchema::hasColumn('interest_groups', 'name')) {
                                $payload['name'] = $groupLabel;
                            }
                            if (DbSchema::hasColumn('interest_groups', 'name_en')) {
                                $payload['name_en'] = $groupLabel;
                            }
                            if (DbSchema::hasColumn('interest_groups', 'name_sw') && filled($data['name_sw'] ?? null)) {
                                $payload['name_sw'] = trim((string) $data['name_sw']);
                            }
                            if (DbSchema::hasColumn('interest_groups', 'category')) {
                                $payload['category'] = $data['category'] ?? 'other';
                            }
                            if (DbSchema::hasColumn('interest_groups', 'group_type')) {
                                $payload['group_type'] = $data['group_type'] ?? ($data['category'] ?? 'other');
                            }
                            if (DbSchema::hasColumn('interest_groups', 'is_active')) {
                                $payload['is_active'] = true;
                            }
                            if (DbSchema::hasColumn('interest_groups', 'sort_order')) {
                                $payload['sort_order'] = 0;
                            }
                            if (DbSchema::hasColumn('interest_groups', 'slug')) {
                                $baseSlug = Str::slug((string) $data['name_en']) ?: 'interest-group';
                                $slug = $baseSlug;
                                $counter = 2;
                                while (InterestGroup::query()->where('slug', $slug)->exists()) {
                                    $slug = "{$baseSlug}-{$counter}";
                                    $counter++;
                                }
                                $payload['slug'] = $slug;
                            }

                            $group = InterestGroup::query()->create($payload);

                            return (int) $group->getKey();
                        })
                        ->helperText('Select sectors/groups like Teachers, Bodaboda Operators, Coffee Farmers, Milk Farmers, Youths, Women, Churches — or add a new one inline.'),

                    TextInput::make('group_scope_label')
                        ->label('Specific Sub-Group / Custom Label')
                        ->placeholder('e.g., Mukurweini Coffee Farmers Cooperative')
                        ->maxLength(255),

                    Toggle::make('can_manage_ward_villages')
                        ->label('Can Record Village Names in Assigned Ward')
                        ->default(false),

                    Toggle::make('can_view_submitter_contacts')
                        ->label('Allow Viewing Issue Submitter Contacts')
                        ->helperText('Denied by default. Only the Aspirant / Governor can grant or revoke this privilege.')
                        ->default(false)
                        ->disabled(! $canGrantContactPrivilege)
                        ->dehydrated($canGrantContactPrivilege),

                    Toggle::make('is_active')
                        ->label('Active Campaigner')
                        ->default(true),

                    Toggle::make('is_chief_ward_campaigner')
                        ->label('Chief Ward Campaigner')
                        ->helperText('Allows registering ward villages, suggesting village leaders for HQ confirmation, and registering ward social group leaders. On a constituency-level profile this also grants HQ access for an MP seat, so only the Aspirant can set it there.')
                        ->default(false)
                        ->disabled(fn (Get $get): bool => ! $canGrantContactPrivilege && $get('territory_level') === 'constituency')
                        ->dehydrated(fn (Get $get): bool => $canGrantContactPrivilege || $get('territory_level') !== 'constituency'),

                    Textarea::make('notes')
                        ->label('Assignment Notes')
                        ->columnSpanFull(),
                        
                    
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $canGrantContactPrivilege = CampaignTeamAccess::isAspirant(self::currentUser());

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Campaigner')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label('Sign-In Email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('territory_level')
                    ->label('Level')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => CampaignerProfile::TERRITORY_LEVELS[$state] ?? ucfirst((string) $state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('ward.name')
                    ->label('Ward')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('polling_station_name')
                    ->label('Station / Village Scope')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('interestGroups.name_en')
                    ->label('Represented Groups')
                    ->state(fn (CampaignerProfile $record): string => $record->interestGroups
                        ->map(fn (InterestGroup $g) => $g->display_name)
                        ->implode(', '))
                    ->badge(),
                Tables\Columns\IconColumn::make('can_view_submitter_contacts')
                    ->label('View Contacts')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('territory_level')
                    ->options(CampaignerProfile::TERRITORY_LEVELS),
                TernaryFilter::make('can_view_submitter_contacts')
                    ->label('Contact Viewing Privilege'),
                TernaryFilter::make('is_active')
                    ->label('Active Status'),
            ])
            ->recordActions([
                Action::make('toggleContactAccess')
                    ->label(fn (CampaignerProfile $record): string => $record->can_view_submitter_contacts ? 'Revoke Contacts' : 'Grant Contacts')
                    ->icon(fn (CampaignerProfile $record): string => $record->can_view_submitter_contacts ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                    ->color(fn (CampaignerProfile $record): string => $record->can_view_submitter_contacts ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->visible($canGrantContactPrivilege)
                    ->action(function (CampaignerProfile $record): void {
                        $next = ! (bool) $record->can_view_submitter_contacts;
                        $record->update(['can_view_submitter_contacts' => $next]);

                        if ($record->user && DbSchema::hasColumn('users', 'can_view_issue_contacts')) {
                            $record->user->update(['can_view_issue_contacts' => $next]);
                        }

                        Notification::make()
                            ->title($next ? 'Submitter contact access enabled' : 'Submitter contact access revoked')
                            ->success()
                            ->send();
                    }),

                Action::make('promoteToAgent')
                    ->label('Assign as Agent')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->url(fn (CampaignerProfile $record): string => ElectionAgentAssignmentResource::getUrl('create', [
                        'user_id' => $record->user_id,
                        'county_id' => $record->county_id,
                        'constituency_id' => $record->constituency_id,
                        'ward_id' => $record->ward_id,
                        'village_id' => $record->village_id,
                        'polling_station_name' => $record->polling_station_name,
                        'polling_station_code' => $record->polling_station_code,
                    ])),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('revokeContactsBulk')
                    ->label('Revoke Contact Access')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible($canGrantContactPrivilege)
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        foreach ($records as $record) {
                            $record->update(['can_view_submitter_contacts' => false]);
                            if ($record->user && DbSchema::hasColumn('users', 'can_view_issue_contacts')) {
                                $record->user->update(['can_view_issue_contacts' => false]);
                            }
                        }

                        Notification::make()
                            ->title('Revoked submitter contact access for selected campaigners')
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaignerProfiles::route('/'),
            'create' => Pages\CreateCampaignerProfile::route('/create'),
            'edit' => Pages\EditCampaignerProfile::route('/{record}/edit'),
        ];
    }
}
