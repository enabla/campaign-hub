<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Support\CampaignTeamAccess;
use App\Support\EnforcesCanDelete;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class UserResource extends Resource
{
    use EnforcesCanDelete;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    // protected static string|UnitEnum|null $navigationGroup = 'Campaign Team';

    protected static ?string $navigationLabel = 'HQ Leadership & Staff';

    protected static ?string $modelLabel = 'HQ Staff Member';

    protected static ?string $pluralModelLabel = 'HQ Leadership & Staff';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?int $navigationSort = 1;

    public const array HQ_ROLES = [
        'aspirant' => 'Aspirant / Candidate',
        'chief_campaigner' => 'Chief Campaigner',
        'personal_assistant' => 'Personal Assistant (PA)',
        'admin' => 'System Administrator',
    ];

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function canAccess(): bool
    {
        $actor = self::currentUser();

        return CampaignTeamAccess::isAspirant($actor)
            || CampaignTeamAccess::isChiefCampaigner($actor);
    }

    public static function canCreate(): bool
    {
        return self::canAccess();
    }

    public static function canEdit(Model $record): bool
    {
        if (! self::canAccess()) {
            return false;
        }

        $actor = self::currentUser();

        // Only an Aspirant may edit Aspirant / admin accounts or their own higher-level data.
        if (! CampaignTeamAccess::isAspirant($actor)
            && in_array(CampaignTeamAccess::normalizedRole($record), ['aspirant', 'leader', 'governor', 'candidate', 'admin', 'super_admin'], true)) {
            return false;
        }

        return true;
    }

    public static function canDelete(Model $record): bool
    {
        $actor = self::currentUser();
        if (! $actor || $actor->getKey() === $record->getKey()) {
            return false;
        }

        return CampaignTeamAccess::isAspirant($actor);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $hqKeys = array_keys(self::HQ_ROLES);

        $roleColumns = array_values(array_filter(
            ['team_role', 'role', 'user_role', 'campaign_role'],
            fn (string $col): bool => DbSchema::hasColumn('users', $col)
        ));

        if ($roleColumns === []) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($roleColumns, $hqKeys): void {
            foreach ($roleColumns as $col) {
                $q->orWhereIn($col, $hqKeys);
            }
        });
    }

    public static function form(Schema $schema): Schema
    {
        $actor = self::currentUser();
        $isAspirant = CampaignTeamAccess::isAspirant($actor);

        return $schema->components([
            Section::make('HQ Leadership & Personal Assistant Account')
                ->description('Manage core command staff (Aspirant, Chief Campaigner, and Personal Assistants). Field campaigners and election agents are managed in their own dedicated menus.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Full Name')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('email')
                        ->label('Sign-In Email')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),

                    TextInput::make('phone')
                        ->label('Phone Number')
                        ->tel()
                        ->visible(fn (): bool => DbSchema::hasColumn('users', 'phone'))
                        ->maxLength(30),

                    Select::make('team_role')
                        ->label('Command Role')
                        ->options(function () use ($isAspirant): array {
                            if ($isAspirant) {
                                return self::HQ_ROLES;
                            }

                            return [
                                'personal_assistant' => 'Personal Assistant (PA)',
                            ];
                        })
                        ->default('personal_assistant')
                        ->live()
                        ->required(),

                    TextInput::make('password')
                        ->label(fn (?User $record): string => $record === null ? 'Initial Sign-In Password' : 'New Password (leave blank to keep current)')
                        ->password()
                        ->revealable()
                        ->required(fn (?User $record): bool => $record === null)
                        ->minLength(8)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),

                    Toggle::make('can_register_team')
                        ->label('Authorize PA to Register Campaigners & Agents')
                        ->helperText('Only the Aspirant / Governor can grant or revoke team registration authority for a Personal Assistant.')
                        ->default(false)
                        ->visible(fn (Get $get): bool => $get('team_role') === 'personal_assistant' && DbSchema::hasColumn('users', 'can_register_team'))
                        ->disabled(! $isAspirant)
                        ->dehydrated($isAspirant),

                    Toggle::make('is_active')
                        ->label('Active Account')
                        ->default(true)
                        ->visible(fn (): bool => DbSchema::hasColumn('users', 'is_active')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Phone')
                    ->placeholder('—')
                    ->visible(fn (): bool => DbSchema::hasColumn('users', 'phone')),
                Tables\Columns\TextColumn::make('team_role')
                    ->label('Role')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'aspirant', 'admin' => 'success',
                        'chief_campaigner' => 'warning',
                        'personal_assistant' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state, User $record): string => self::HQ_ROLES[$state ?? '']
                        ?? self::HQ_ROLES[CampaignTeamAccess::normalizedRole($record)]
                        ?? ucwords(str_replace('_', ' ', (string) ($state ?: CampaignTeamAccess::normalizedRole($record))))),
                Tables\Columns\IconColumn::make('can_register_team')
                    ->label('Can Register Team')
                    ->boolean()
                    ->visible(fn (): bool => DbSchema::hasColumn('users', 'can_register_team')),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->visible(fn (): bool => DbSchema::hasColumn('users', 'is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
