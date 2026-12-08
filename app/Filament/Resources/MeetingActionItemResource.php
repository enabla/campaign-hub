<?php

namespace App\Filament\Resources;

use App\Support\DelegateOptions;
use App\Support\WardPicker;
use App\Filament\Resources\MeetingActionItemResource\Pages;
use App\Models\CampaignMeeting;
use App\Models\MeetingActionItem;
use App\Models\User;
use App\Models\Village;
use App\Support\ScopedFieldResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema as DbSchema;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class MeetingActionItemResource extends Resource
{
    use ScopedFieldResource;

    protected static ?string $model = MeetingActionItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Meeting Action Items';

    protected static string|\UnitEnum|null $navigationGroup = 'Campaign Management';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Follow-Up Task & Context')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('campaign_meeting_id')
                        ->label('Source Meeting')
                        ->relationship('meeting', 'title')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if (! $state) {
                                return;
                            }

                            $meeting = CampaignMeeting::query()->find($state);
                            if ($meeting) {
                                $set('ward_id', $meeting->ward_id);
                                $set('village_id', $meeting->village_id);
                                $set('interest_group_id', $meeting->interest_group_id);
                            }
                        }),

                    Select::make('assigned_to')
                        ->label('Assigned To')
                        ->helperText('HQ staff, and campaigners of this constituency, ward or village.')
                        ->options(fn (Get $get): array => DelegateOptions::forArea($get('ward_id'), $get('village_id'), $get('assigned_to')))
                        ->searchable(),

                    TextInput::make('task_title')
                        ->label('Action / Pledge Title')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    WardPicker::constituencyField(),
                    Select::make('ward_id')
                        ->label('Ward')
                        ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
                        ->searchable()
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
                        ->searchable()
                        ->live()
                        ->preload(),

                    Select::make('interest_group_id')
                        ->label('Interest Group')
                        ->relationship('interestGroup', 'name')
                        ->searchable()
                        ->preload(),

                    DatePicker::make('due_date')
                        ->label('Target Date'),

                    Select::make('priority')
                        ->label('Priority')
                        ->options(MeetingActionItem::PRIORITIES)
                        ->required()
                        ->default('medium'),

                    Select::make('status')
                        ->label('Status')
                        ->options(MeetingActionItem::STATUSES)
                        ->required()
                        ->default('pending'),

                    Textarea::make('details')
                        ->label('Quantities, Contacts & Instructions')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Completion Report')
                ->description('Filled in by the person the task was assigned to when they report the work done.')
                ->columns(2)
                ->columnSpanFull()
                ->collapsed()
                ->schema([
                    Textarea::make('action_taken')->label('Action taken')->rows(3)->columnSpanFull(),
                    Textarea::make('issues_raised')->label('Issues raised')->rows(3)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('due_date')
                    ->label('Due')
                    ->date('M d, Y')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('task_title')
                    ->label('Action Item')
                    ->searchable()
                    ->limit(42),

                TextColumn::make('meeting.title')
                    ->label('Meeting')
                    ->limit(30)
                    ->toggleable(),

                TextColumn::make('ward.name')
                    ->label('Ward')
                    ->sortable(),

                TextColumn::make('village.name')
                    ->label('Village')
                    ->placeholder('—'),

                TextColumn::make('assignee.name')
                    ->label('Assigned To')
                    ->placeholder('Unassigned'),

                TextColumn::make('reported_at')
                    ->label('Reported')
                    ->since()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('issues_raised')
                    ->label('Issues raised')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('priority')
                    ->label('Priority')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'high' => 'danger',
                        'medium' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => MeetingActionItem::PRIORITIES[$state] ?? ucfirst((string) $state)),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'done' => 'success',
                        'in_progress' => 'info',
                        'overdue' => 'danger',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (?string $state): string => MeetingActionItem::STATUSES[$state] ?? ucfirst((string) $state)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(MeetingActionItem::STATUSES),

                SelectFilter::make('priority')
                    ->options(MeetingActionItem::PRIORITIES),

                SelectFilter::make('ward_id')
                    ->label('Ward')
                    ->relationship('ward', 'name'),

                Filter::make('mine')
                    ->label('Assigned to me')
                    ->query(fn (Builder $query): Builder => $query->where('assigned_to', Filament::auth()->id()))
                    ->default(! \App\Support\CampaignRoleScope::isHqOrAdmin(static::activeUser())),
            ])
            ->recordActions([
                Action::make('markDone')
                    ->label('Complete')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (MeetingActionItem $record): bool => $record->status !== 'done'
                        && \App\Support\CampaignRoleScope::isHqOrAdmin(static::activeUser()))
                    ->action(function (MeetingActionItem $record): void {
                        abort_unless(\App\Support\CampaignRoleScope::isHqOrAdmin(static::activeUser()), 403);
                        $record->markDone();
                    }),

                Action::make('submitReport')
                    ->label('Submit report')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('success')
                    ->modalHeading(fn (MeetingActionItem $record): string => 'Report: ' . $record->task_title)
                    ->modalDescription('Tell HQ what you did and anything that came up. This marks the assignment as done.')
                    ->visible(fn (MeetingActionItem $record): bool => $record->status !== 'done'
                        && static::canMarkDone($record))
                    ->schema([
                        Textarea::make('action_taken')
                            ->label('Action taken')
                            ->required()
                            ->rows(4),
                        Textarea::make('issues_raised')
                            ->label('Issues raised (if any)')
                            ->rows(3),
                    ])
                    ->action(function (MeetingActionItem $record, array $data): void {
                        abort_unless(static::canMarkDone($record), 403);
                        $record->submitReport((string) $data['action_taken'], $data['issues_raised'] ?? null, static::activeUser());

                        Notification::make()->title('Report submitted')->success()->send();
                    }),

                EditAction::make(),
            ])
            ->defaultSort('due_date', 'asc');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = static::activeUser();
        if (! $user) {
            return parent::getEloquentQuery()->whereKey(-1);
        }

        // Territory rules, plus anything assigned to the user directly.
        $territory = \App\Support\CampaignRoleScope::scopeFieldQueryToCampaigner(MeetingActionItem::query(), $user)->select('meeting_action_items.id');

        return MeetingActionItem::query()->where(
            fn (Builder $q) => $q->whereIn('meeting_action_items.id', $territory)->orWhere('assigned_to', $user->getKey())
        );
    }

    public static function getNavigationBadge(): ?string
    {
        $user = static::activeUser();
        if (! $user || ! static::canAccess() || ! DbSchema::hasTable('meeting_action_items')) {
            return null;
        }

        $count = MeetingActionItem::openAssignedTo($user)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Unresolved assignments for you';
    }

    /**
     * Only HQ or the person the task is assigned to may complete it.
     */
    protected static function canMarkDone(MeetingActionItem $record): bool
    {
        $user = \Filament\Facades\Filament::auth()->user();
        if (! $user instanceof \App\Models\User) {
            return false;
        }

        return \App\Support\CampaignRoleScope::isHqOrAdmin($user)
            || (int) $record->assigned_to === (int) $user->getKey();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMeetingActionItems::route('/'),
            'create' => Pages\CreateMeetingActionItem::route('/create'),
            'edit' => Pages\EditMeetingActionItem::route('/{record}/edit'),
        ];
    }
}
