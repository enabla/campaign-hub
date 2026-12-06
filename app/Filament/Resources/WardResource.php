<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WardResource\Pages;
use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\User;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class WardResource extends Resource
{
    protected static ?string $model = Ward::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?string $navigationLabel = 'Electoral Areas & Coordinators';

    protected static ?int $navigationSort = 8;

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = self::currentUser();
        if (! $user || CampaignRoleScope::isElectionAgent($user) || CampaignRoleScope::isCampaigner($user)) {
            return false;
        }

        return CampaignRoleScope::isHqOrAdmin($user);
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public static function currentSetting(): ?CampaignSetting
    {
        if (! class_exists(CampaignSetting::class) || ! DbSchema::hasTable('campaign_settings')) {
            return null;
        }

        return CampaignSetting::current();
    }

    public static function isCountySeat(?CampaignSetting $setting): bool
    {
        return $setting !== null
            && in_array($setting->elective_seat, CampaignSetting::COUNTY_LEVEL_SEATS, true);
    }

    public static function isMpSeat(?CampaignSetting $setting): bool
    {
        return $setting?->elective_seat === 'mp';
    }

    /**
     * Campaigners registered under a specific area, formatted as "Name (Phone)".
     *
     * @return array<int|string, string>
     */
    public static function campaignerOptionsForArea(
        ?int $constituencyId = null,
        ?int $wardId = null,
        ?int $villageId = null,
        ?string $pollingStationName = null,
    ): array {
        $query = CampaignerProfile::query()
            ->with('user')
            ->where('is_active', true)
            ->when($constituencyId, fn (Builder $q) => $q->where('constituency_id', $constituencyId))
            ->when($wardId, fn (Builder $q) => $q->where('ward_id', $wardId))
            ->when($villageId, fn (Builder $q) => $q->where('village_id', $villageId))
            ->when(
                filled($pollingStationName) && DbSchema::hasColumn('campaigner_profiles', 'polling_station_name'),
                fn (Builder $q) => $q->where('polling_station_name', $pollingStationName)
            );

        return $query->get()
            ->mapWithKeys(function (mixed $profile): array {
                if (! $profile instanceof CampaignerProfile) {
                    return [];
                }

                $name = $profile->user?->name ?? "Campaigner #{$profile->id}";
                $phone = $profile->user?->phone ?? null;
                $label = filled($phone) ? "{$name} ({$phone})" : $name;

                return [$profile->id => $label];
            })
            ->all();
        }

    public static function applySeatTerritoryScope(Builder $query): Builder
    {
        $setting = static::currentSetting();
        if (! $setting) {
            return $query;
        }

        $seat = $setting->elective_seat;

        if ($seat === 'mca') {
            return $setting->ward_id
                ? $query->whereKey((int) $setting->ward_id)
                : $query->whereKey(-1);
        }

        if ($seat === 'mp') {
            if (! DbSchema::hasColumn('wards', 'constituency_id')) {
                return $query;
            }

            return $setting->constituency_id
                ? $query->where('constituency_id', (int) $setting->constituency_id)
                : $query->whereKey(-1);
        }

        if (in_array($seat, CampaignSetting::COUNTY_LEVEL_SEATS, true)) {
            if (! $setting->county_id) {
                return $query->whereKey(-1);
            }

            if (DbSchema::hasColumn('wards', 'county_id')) {
                return $query->where('county_id', (int) $setting->county_id);
            }

            if (DbSchema::hasColumn('wards', 'constituency_id') && DbSchema::hasTable('constituencies')) {
                return $query->whereHas('constituency', function (Builder $q) use ($setting): void {
                    $q->where('county_id', (int) $setting->county_id);
                });
            }
        }

        return $query;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! static::canAccess()) {
            return $query->whereKey(-1);
        }

        if (DbSchema::hasColumn('wards', 'constituency_id')) {
            $query->with('constituency.county');
        }

        return static::applySeatTerritoryScope($query);
    }

    public static function form(Schema $schema): Schema
    {
        $setting = static::currentSetting();

        $constituencyOptions = Constituency::query()
            ->when(
                static::isCountySeat($setting) && $setting?->county_id,
                fn (Builder $q) => $q->where('county_id', (int) $setting->county_id)
            )
            ->when(
                static::isMpSeat($setting) && $setting?->constituency_id,
                fn (Builder $q) => $q->whereKey((int) $setting->constituency_id)
            )
            ->orderBy('name')
            ->pluck('name', 'id');

        return $schema->components([
            Section::make('Ward Details')
                ->columns(2)
                ->schema([
                    Select::make('constituency_id')
                        ->label('Constituency')
                        ->options($constituencyOptions)
                        ->default(fn () => $setting?->constituency_id)
                        ->searchable()
                        ->required(),
                    TextInput::make('name')
                        ->label('Ward Name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('sort_order')
                        ->label('Sort Order')
                        ->numeric()
                        ->default(0),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Ward')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('constituency.name')
                    ->label('Constituency')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('constituency.county.name')
                    ->label('County')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWards::route('/'),
            'create' => Pages\CreateWard::route('/create'),
            'edit' => Pages\EditWard::route('/{record}/edit'),
        ];
    }
}