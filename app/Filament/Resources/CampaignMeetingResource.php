<?php

namespace App\Filament\Resources;

use App\Support\DelegateOptions;
use App\Support\WardPicker;
use App\Filament\Resources\CampaignMeetingResource\Pages;
use App\Models\CampaignMeeting;
use App\Models\InterestGroup;
use App\Models\Sector;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Support\ScopedFieldResource;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class CampaignMeetingResource extends Resource
{
    use ScopedFieldResource;

    protected static ?string $model = CampaignMeeting::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string | \UnitEnum | null $navigationGroup = 'Campaign Management';

    protected static ?string $navigationLabel = 'Campaign Meetings';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Meeting Details & Territory')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')->required()->maxLength(255),
                    Select::make('meeting_type')
                        ->options([
                            'rally' => 'Rally',
                            'baraza' => 'Baraza',
                            'group_delegation' => 'Group Delegation',
                            'church_visit' => 'Church Visit',
                            'school_visit' => 'School Visit',
                            'door_to_door' => 'Door to Door',
                            'strategist_meeting' => 'Strategist Meeting',
                        ])
                        ->required(),
                    Select::make('status')
                        ->options([
                            'planned' => 'Planned',
                            'completed' => 'Completed',
                            'postponed' => 'Postponed',
                        ])
                        ->default('planned')
                        ->required(),
                    DateTimePicker::make('meeting_date')->required(),
                    TextInput::make('venue'),
                    TextInput::make('estimated_attendance')->numeric(),
                    WardPicker::constituencyField(),
                    Select::make('ward_id')
                        ->label('Ward')
                        ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set) {
                            $set('village_id', null);
                            $set('interest_group_id', null);
                        }),
                    Select::make('village_id')
                        ->label('Village')
                        ->options(fn (Get $get) => Village::where('ward_id', $get('ward_id'))
                            ->orderBy('sort_order')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->live(),
                    Select::make('interest_group_id')
                        ->label('Interest Group')
                        ->options(fn (Get $get) => InterestGroup::query()
                            // Groups of the selected ward plus campaign-wide groups (no ward).
                            ->where(fn ($q) => $q->where('ward_id', $get('ward_id'))->orWhereNull('ward_id'))
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->searchable(),
                    Select::make('sector_id')
                        ->label('Primary Sector')
                        ->options(Sector::orderBy('sort_order')->pluck('title_en', 'id'))
                        ->searchable(),
                ]),

            Section::make('Discussions, Commitments & Field Photos')
                ->columnSpanFull()
                ->schema([
                    RichEditor::make('key_discussions')->label('Key Discussions'),
                    RichEditor::make('commitments_made')->label('Commitments Made'),
                    Textarea::make('next_visit_notes')->label('Next Visit Notes')->rows(2),
                    FileUpload::make('photos')
                        ->disk('campaign_uploads')
                        ->directory('meetings')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->multiple()
                        ->maxSize(5120),
                ]),

            Section::make('Follow-Up')
                ->columnSpanFull()
                ->schema([
                    Toggle::make('has_follow_up')
                        ->label('Was there any follow-up or commitment from this meeting?')
                        ->helperText('Switch on to add follow-up action items. They also appear under Meeting Action Items, where they are tracked.')
                        ->live()
                        ->dehydrated(false)
                        ->afterStateHydrated(function (Toggle $component, mixed $record): void {
                            $component->state($record instanceof CampaignMeeting && $record->actionItems()->exists());
                        }),
                ]),

            Section::make('Follow-Up Action Items')
                ->description('Add follow-up action items or pledges that were agreed upon during this meeting. These will be assigned to campaigners for follow-up.')
                ->columnSpanFull()
                ->visible(fn (Get $get): bool => (bool) $get('has_follow_up'))
                ->schema([
                    Repeater::make('actionItems')
                        ->relationship()
                        ->schema([
                            TextInput::make('task_title')->required()->maxLength(255)->columnSpan(2),
                            Select::make('priority')
                                ->options([
                                    'high' => 'High',
                                    'medium' => 'Medium',
                                    'low' => 'Low',
                                ])
                                ->default('medium'),
                            Select::make('status')
                                ->options([
                                    'pending' => 'Pending',
                                    'in_progress' => 'In Progress',
                                    'done' => 'Done',
                                    'overdue' => 'Overdue',
                                ])
                                ->default('pending'),
                            DatePicker::make('due_date'),
                            Select::make('assigned_to')
                                ->label('Assigned To')
                                ->helperText('HQ staff, and campaigners of this constituency, ward or village.')
                                ->options(fn (Get $get): array => DelegateOptions::forArea($get('../../ward_id'), $get('../../village_id'), $get('assigned_to')))
                                ->searchable(),
                            Textarea::make('details')->columnSpanFull()->rows(2),
                        ])
                        ->columns(3)
                        ->mutateRelationshipDataBeforeCreateUsing(function (array $data, Get $get): array {
                            $data['ward_id'] = $get('ward_id');
                            $data['village_id'] = $get('village_id');
                            $data['interest_group_id'] = $get('interest_group_id');

                            return $data;
                        })
                        ->mutateRelationshipDataBeforeSaveUsing(function (array $data, Get $get): array {
                            $data['ward_id'] = $get('ward_id');
                            $data['village_id'] = $get('village_id');
                            $data['interest_group_id'] = $get('interest_group_id');

                            return $data;
                        }),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('meeting_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('meeting_type')->label('Type')->badge(),
                Tables\Columns\TextColumn::make('ward.name')->label('Ward'),
                Tables\Columns\TextColumn::make('village.name')->label('Village'),
                Tables\Columns\TextColumn::make('meeting_date')->dateTime('M d, Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('action_items_count')->counts('actionItems')->label('Todos'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaignMeetings::route('/'),
            'create' => Pages\CreateCampaignMeeting::route('/create'),
            'edit' => Pages\EditCampaignMeeting::route('/{record}/edit'),
        ];
    }
}
