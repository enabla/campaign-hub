<?php

namespace App\Filament\Resources;

use App\Support\WardPicker;
use App\Filament\Resources\ProjectResource\Pages;
use App\Models\Project;
use App\Models\Sector;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|UnitEnum|null $navigationGroup = 'Web Content Management';

    protected static ?string $navigationLabel = 'Before & After Projects';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        /** @var ?User $user */
        $user = Auth::user();

        return $user?->isExecutive() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Project Classification & Status')
                ->columns(3)
                ->schema([
                    Select::make('sector_id')
                        ->label('Sector')
                        ->options(Sector::orderBy('sort_order')->pluck('title_en', 'id'))
                        ->required()
                        ->searchable(),
                    WardPicker::constituencyField(),
                    Select::make('ward_id')
                        ->label('Ward')
                        ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('village_id', null)),
                    Select::make('village_id')
                        ->label('Village')
                        ->options(fn (Get $get) => Village::where('ward_id', $get('ward_id'))
                            ->orderBy('sort_order')
                            ->pluck('name', 'id'))
                        ->searchable(),
                    Select::make('status')
                        ->options([
                            'completed' => 'Completed',
                            'ongoing' => 'Ongoing',
                        ])
                        ->default('completed')
                        ->required(),
                    DatePicker::make('completed_at'),
                    Select::make('sw_status')
                        ->label('Kiswahili Status')
                        ->options([
                            'none' => 'No Swahili Yet',
                            'pending_ai' => 'Pending AI Draft',
                            'needs_review' => 'Needs Human Review',
                            'approved' => 'Approved (Live in SW)',
                        ])
                        ->default('none'),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_published')->label('Published')->default(true),
                ]),

            Section::make('Before & After Visual Proof')
                ->columns(2)
                ->schema([
                    FileUpload::make('before_image')
                        ->label('Before Photo')
                        ->disk('campaign_uploads')
                        ->directory('projects/before')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->required(),
                    FileUpload::make('after_image')
                        ->label('After Photo')
                        ->disk('campaign_uploads')
                        ->directory('projects/after')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->required(),
                    TextInput::make('before_caption_en')->label('Before Caption (EN)'),
                    TextInput::make('after_caption_en')->label('After Caption (EN)'),
                    TextInput::make('before_caption_sw')->label('Before Caption (SW)'),
                    TextInput::make('after_caption_sw')->label('After Caption (SW)'),
                ]),

            Section::make('Titles, Narrative & Impact Metrics (EN | SW)')
                ->columns(2)
                ->schema([
                    TextInput::make('title_en')->label('Project Title (EN)')->required(),
                    TextInput::make('title_sw')->label('Project Title (SW)'),
                    Textarea::make('summary_en')->label('Summary (EN)')->rows(3)->required(),
                    Textarea::make('summary_sw')->label('Summary (SW)')->rows(3),
                    TextInput::make('impact_metric_en')->label('Impact Metric (EN)'),
                    TextInput::make('impact_metric_sw')->label('Impact Metric (SW)'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('after_image')->disk('campaign_uploads')->label('After'),
                Tables\Columns\TextColumn::make('title_en')->label('Project')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('ward.name')->label('Ward'),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\IconColumn::make('is_published')->boolean()->label('Live'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}