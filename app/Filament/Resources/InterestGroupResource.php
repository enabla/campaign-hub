<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InterestGroupResource\Pages;
use App\Models\InterestGroup;
use App\Models\User;
use App\Support\CampaignTeamAccess;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Str;
use UnitEnum;

class InterestGroupResource extends Resource
{
    protected static ?string $model = InterestGroup::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Interest Groups';

    // protected static ?int $navigationSort = 1;

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    public static function canAccess(): bool
    {
        return CampaignTeamAccess::canRegisterTeam(self::currentUser());
    }

    public static function form(Schema $schema): Schema
    {
        $hasSlug = DbSchema::hasTable('interest_groups') && DbSchema::hasColumn('interest_groups', 'slug');

        return $schema->components([
            Section::make('Interest Group / Sector Details')
                ->columns([
                    'default' => 1,
                    'md' => 2,
                    'lg' => 2,
                ])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name_en')
                        ->label('Group Name (English)')
                        ->placeholder('e.g., Coffee Farmers, Bodaboda Operators, Teachers')
                        ->required()
                        ->maxLength(150)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, ?string $state, ?string $operation) use ($hasSlug): void {
                            if ($hasSlug && $operation === 'create' && filled($state)) {
                                $set('slug', Str::slug($state));
                            }
                        }),

                    TextInput::make('name_sw')
                        ->label('Group Name (Kiswahili)')
                        ->placeholder('e.g., Wakulima wa Kahawa, Waendeshaji Bodaboda')
                        ->maxLength(150),

                    TextInput::make('slug')
                        ->label('URL Segment (automatically filled by the system)')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(150)
                        ->visible($hasSlug),

                    Select::make('category')
                        ->options([
                            'agriculture' => 'Agriculture & Cooperatives (Coffee, Milk, Tea, etc.)',
                            'transport' => 'Transport & Bodaboda Operators',
                            'education' => 'Teachers & Education',
                            'demographic' => 'Youths, Women & Persons with Disabilities',
                            'faith' => 'Churches & Faith-Based Groups',
                            'business' => 'Traders, SMEs & Jua Kali',
                            'other' => 'Other Community Group',
                        ])
                        ->searchable(),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->integer()
                        ->default(0),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),

                    Textarea::make('description')
                        ->label('Notes / Description')
                        ->columnSpanFull(),

                    Textarea::make('core_needs')
                        ->label('Core needs of this group (used in speech briefs)')
                        ->helperText('Do not enter phone numbers or personal details.')
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->visible(DbSchema::hasColumn('interest_groups', 'core_needs')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $hasSlug = DbSchema::hasTable('interest_groups') && DbSchema::hasColumn('interest_groups', 'slug');

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name_en')
                    ->label('Name (EN)')
                    ->state(fn (InterestGroup $record): string => $record->display_name)
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_sw')
                    ->label('Name (SW)')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('slug')
                    ->visible($hasSlug)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable(),
            ])
            ->defaultSort(DbSchema::hasColumn('interest_groups', 'sort_order') ? 'sort_order' : 'id')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInterestGroups::route('/'),
            'create' => Pages\CreateInterestGroup::route('/create'),
            'edit' => Pages\EditInterestGroup::route('/{record}/edit'),
        ];
    }
}
