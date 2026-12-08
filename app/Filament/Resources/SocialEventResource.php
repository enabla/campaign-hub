<?php

namespace App\Filament\Resources;

use App\Support\WardPicker;
use App\Filament\Resources\SocialEventResource\Pages;
use App\Models\SocialEvent;
use App\Models\User;
use App\Models\Village;
use App\Support\CampaignRoleScope;
use App\Support\ScopedFieldResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class SocialEventResource extends Resource
{
    use ScopedFieldResource;

    protected static ?string $model = SocialEvent::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Campaign Management';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Social Events';

    protected static ?int $navigationSort = 6;

    protected static function allowCampaignerCreation(): bool
    {
        return true;
    }

    protected static function allowCampaignerEditingOwn(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        $user = self::activeUser();
        $isCampaigner = CampaignRoleScope::isCampaigner($user);
        $defaultWardId = CampaignRoleScope::campaignerDefaultWardId($user);
        $defaultVillageId = CampaignRoleScope::campaignerDefaultVillageId($user);

        return $schema->components([
            Section::make('Event & Location Details')
                ->columns(2)
                ->schema([
                    WardPicker::constituencyField($defaultWardId, $isCampaigner && filled($defaultWardId)),
                    Select::make('ward_id')
                        ->label('Ward')
                        ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
                        ->default($defaultWardId)
                        ->disabled($isCampaigner && filled($defaultWardId))
                        ->dehydrated()
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set): mixed => $set('village_id', null)),

                    Select::make('village_id')
                        ->label('Village')
                        ->options(function (Get $get): Collection {
                            $wardId = $get('ward_id');

                            if (! $wardId) {
                                return collect();
                            }

                            return Village::query()
                                ->where('ward_id', $wardId)
                                ->orderBy('name')
                                ->pluck('name', 'id');
                        })
                        ->default($defaultVillageId)
                        ->disabled($isCampaigner && filled($defaultVillageId))
                        ->dehydrated()
                        ->searchable()
                        ->preload(),

                    Select::make('interest_group_id')
                        ->label('Hosting Group / Institution')
                        ->relationship('interestGroup', 'name')
                        ->searchable()
                        ->preload(),

                    Select::make('event_type')
                        ->label('Event Type')
                        ->options(SocialEvent::EVENT_TYPES)
                        ->required()
                        ->default('burial'),

                    TextInput::make('title')
                        ->label('Event Title')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    TextInput::make('venue')
                        ->label('Venue / Location')
                        ->maxLength(255),

                    DateTimePicker::make('event_date')
                        ->label('Event Date & Time')
                        ->required()
                        ->seconds(false),
                ]),

            Section::make('Urgency, Attendance & Candidate Response')
                ->columns(2)
                ->schema([
                    Select::make('urgency')
                        ->label('Urgency')
                        ->options(SocialEvent::URGENCY_LEVELS)
                        ->required()
                        ->default('moderate'),

                    Select::make('expected_attendance')
                        ->label('Expected Attendance')
                        ->options(SocialEvent::ATTENDANCE_LEVELS)
                        ->required()
                        ->default('moderate'),

                    Select::make('candidate_action')
                        ->label('Recommended Candidate Action')
                        ->options(SocialEvent::CANDIDATE_ACTIONS)
                        ->required()
                        ->default('monitor'),

                    TextInput::make('pledge_or_contribution')
                        ->label('Pledge / Contribution / Envelope')
                        ->maxLength(255),

                    TextInput::make('family_or_host_contact')
                        ->label('Family / Host Contact (Private)')
                        ->maxLength(255),

                    Toggle::make('is_vip_or_high_impact')
                        ->label('VIP / High-Impact Community Event')
                        ->helperText('Flags prominent elders or critical community harambees for PA Envelope alert.')
                        ->default(false),

                    Textarea::make('notes')
                        ->label('Sensitive Family / Local Notes')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Resolution Status')
                ->columns(2)
                ->visible(fn (): bool => CampaignRoleScope::isHqOrAdmin(self::activeUser()))
                ->schema([
                    Toggle::make('is_resolved')
                        ->label('Marked Resolved')
                        ->live()
                        ->afterStateUpdated(function (bool $state, Set $set): void {
                            if ($state) {
                                $set('resolved_by', Auth::id());
                                $set('resolved_at', Carbon::now()->toDateTimeString());
                            } else {
                                $set('resolved_by', null);
                                $set('resolved_at', null);
                            }
                        }),

                    Select::make('resolved_by')
                        ->label('Resolved By')
                        ->relationship('resolvedBy', 'name')
                        ->disabled()
                        ->dehydrated(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event_date')
                    ->label('Date')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),

                TextColumn::make('event_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => SocialEvent::EVENT_TYPES[$state] ?? ucfirst((string) $state)),

                TextColumn::make('title')
                    ->label('Event')
                    ->searchable()
                    ->limit(40),

                ...\App\Support\AreaTable::columns(),

                TextColumn::make('urgency')
                    ->label('Urgency')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'critical' => 'danger',
                        'high' => 'warning',
                        'moderate' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => SocialEvent::URGENCY_LEVELS[$state] ?? ucfirst((string) $state)),

                IconColumn::make('is_vip_or_high_impact')
                    ->label('VIP')
                    ->boolean(),

                TextColumn::make('candidate_action')
                    ->label('Action')
                    ->formatStateUsing(fn (?string $state): string => SocialEvent::CANDIDATE_ACTIONS[$state] ?? ucfirst((string) $state)),

                IconColumn::make('is_resolved')
                    ->label('Resolved')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_type')
                    ->options(SocialEvent::EVENT_TYPES),

                SelectFilter::make('urgency')
                    ->options(SocialEvent::URGENCY_LEVELS),

                ...\App\Support\AreaTable::filters(),

                \Filament\Tables\Filters\Filter::make('urgent')
                    ->label('Urgent / VIP, not resolved')
                    ->query(fn (\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder => $query->urgentForEnvelope()),

                TernaryFilter::make('is_resolved')
                    ->label('Resolution Status')
                    ->trueLabel('Resolved')
                    ->falseLabel('Unresolved'),
            ])
            ->recordActions([
                Action::make('resolve')
                    ->label('Mark Resolved')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (SocialEvent $record): bool => ! $record->is_resolved
                        && CampaignRoleScope::isHqOrAdmin(self::activeUser()))
                    ->action(function (SocialEvent $record, $livewire): void {
                        $user = self::activeUser();
                        if ($user) {
                            $record->markResolved($user);
                            $livewire->dispatch('social-event-updated');
                        }
                    }),

                EditAction::make(),
            ])
            ->defaultSort('event_date', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSocialEvents::route('/'),
            'create' => Pages\CreateSocialEvent::route('/create'),
            'edit' => Pages\EditSocialEvent::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $user = self::activeUser();
        if (! $user || ! static::canAccess() || ! \Illuminate\Support\Facades\Schema::hasTable('social_events')) {
            return null;
        }

        $query = static::getEloquentQuery();
        if (\Illuminate\Support\Facades\Schema::hasColumn('social_events', 'is_resolved')) {
            $query->where('is_resolved', false);
        }

        $count = (int) $query->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }
}
