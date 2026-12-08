<?php

namespace App\Filament\Resources;

use App\Support\WardPicker;
use App\Filament\Resources\CitizenViewResource\Pages;
use App\Models\CitizenView;
use App\Models\Sector;
use App\Models\Village;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use App\Support\ScopedFieldResource;
use Filament\Actions\EditAction;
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
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class CitizenViewResource extends Resource
{
    use ScopedFieldResource;

    protected static ?string $model = CitizenView::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Campaign Management';

    protected static ?string $navigationLabel = 'Citizen Views';

    protected static ?int $navigationSort = 8;

    protected static function allowCampaignerCreation(): bool
    {
        return true;
    }

    protected static function allowCampaignerEditingOwn(): bool
    {
        return true;
    }

    public static function getNavigationBadge(): ?string
    {
        $user = self::activeUser();
        if (! $user || ! static::canAccess() || ! DbSchema::hasTable('citizen_views')) {
            return null;
        }

        $query = static::getEloquentQuery();
        if (DbSchema::hasColumn('citizen_views', 'status')) {
            $query->whereNotIn('status', ['settled', 'archived']);
        }

        $count = (int) $query->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        $user = self::activeUser();
        $isCampaigner = CampaignRoleScope::isCampaigner($user);
        $defaultWardId = CampaignRoleScope::campaignerDefaultWardId($user);
        $defaultVillageId = CampaignRoleScope::campaignerDefaultVillageId($user);
        // Contact details and consent are never pre-filled: they belong to the citizen, not the staff member.
        $defaultCitizenName = null;
        $defaultPhone = null;

        return $schema->components([
            Section::make('Location & Topic')
                ->columns(2)
                ->schema([
                    WardPicker::constituencyField($defaultWardId, $isCampaigner && filled($defaultWardId)),
                    Select::make('ward_id')
                        ->label('Ward')
                        ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
                        ->searchable()
                        ->default($defaultWardId)
                        ->disabled($isCampaigner && filled($defaultWardId))
                        ->dehydrated()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('village_id', null)),
                    Select::make('village_id')
                        ->label('Village')
                        ->options(fn (Get $get) => Village::where('ward_id', $get('ward_id'))
                            ->orderBy('sort_order')
                            ->pluck('name', 'id'))
                        ->default($defaultVillageId)
                        ->disabled($isCampaigner && filled($defaultVillageId))
                        ->dehydrated()
                        ->searchable(),
                    TextInput::make('custom_village_name')->label('Custom Village Fallback'),
                    Select::make('sector_id')
                        ->label('Sector')
                        ->options(Sector::orderBy('sort_order')->pluck('title_en', 'id'))
                        ->searchable(),
                    TextInput::make('raw_custom_topic')->label('Custom Topic'),
                    Select::make('sentiment')
                        ->options([
                            'urgent' => 'Urgent',
                            'concern' => 'Concern',
                            'suggestion' => 'Suggestion',
                            'appreciation' => 'Appreciation',
                        ]),
                ]),

            Section::make('Citizen Message & Contact (Internal Only)')
                ->columns(2)
                ->schema([
                    Textarea::make('message')->columnSpanFull()->rows(4)->required(),
                    TextInput::make('citizen_name')
                        ->live(onBlur: true)
                        ->default(fn (?CitizenView $record): ?string => $record ? $record->citizen_name : $defaultCitizenName),
                    TextInput::make('phone')
                        ->live(onBlur: true)
                        ->default(fn (?CitizenView $record): ?string => $record ? $record->phone : $defaultPhone),
                    Toggle::make('consent_given')
                        ->label('Citizen agreed to us keeping their details')
                        ->default(false)
                        ->accepted(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => filled($get('citizen_name')) || filled($get('phone')))
                        ->validationMessages(['accepted' => 'Record consent before saving a name or phone number.']),
                ]),

            Section::make('Secretariat Triage')
                ->columns(2)
                ->visible(fn (): bool => CampaignRoleScope::isHqOrAdmin(self::activeUser()))
                ->schema([
                    Select::make('status')
                        ->options([
                            'new' => 'New',
                            'reviewed' => 'Reviewed',
                            'actioned' => 'Actioned',
                            'settled' => 'Settled',
                            'archived' => 'Archived',
                        ])
                        ->default('new')
                        ->required(),
                    TextInput::make('ai_suggested_cluster')
                        ->label('Topic tag (optional)')
                        ->helperText('A short label such as "Coffee payments" or "Road repairs", so similar views can be grouped. Also used as the topic in AI speech briefs when the citizen gave no topic.')
                        ->maxLength(120)
                        ->placeholder('e.g. Coffee payments'),
                    Textarea::make('internal_notes')->columnSpanFull()->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('ward.name')->label('Ward')->sortable(),
                Tables\Columns\TextColumn::make('village.name')
                    ->label('Village')
                    ->default(fn (CitizenView $record): ?string => $record->custom_village_name),
                Tables\Columns\TextColumn::make('sector.title_en')
                    ->label('Topic')
                    ->default(fn (CitizenView $record): ?string => $record->raw_custom_topic),
                Tables\Columns\TextColumn::make('ai_suggested_cluster')
                    ->label('Tag')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('sentiment')->badge(),
                Tables\Columns\TextColumn::make('message')->limit(60)->searchable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M d, Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCitizenViews::route('/'),
            'create' => Pages\CreateCitizenView::route('/create'),
            'edit' => Pages\EditCitizenView::route('/{record}/edit'),
        ];
    }
}