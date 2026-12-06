<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SectorResource\Pages;
use App\Models\Sector;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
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

class SectorResource extends Resource
{
    protected static ?string $model = Sector::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Web Content Management';

    protected static ?string $navigationLabel = 'Agenda Sectors';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        /** @var ?User $user */
        $user = Auth::user();

        return $user?->isExecutive() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make('Sector Classification & Display')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('category_group')
                            ->options([
                                'agriculture' => 'Agriculture & Agribusiness',
                                'infrastructure' => 'Infrastructure & Utilities',
                                'social' => 'Social Services & Welfare',
                                'economy' => 'Economy, Youth & Jobs',
                            ])
                            ->required(),
                        TextInput::make('slug')->unique(ignoreRecord: true),
                        TextInput::make('icon')->placeholder('e.g. heroicon-o-sun or coffee'),
                        Toggle::make('is_featured')->label('Pin on Homepage Cards'),
                        TextInput::make('sort_order')->numeric()->default(0),
                        Select::make('sw_status')
                            ->label('Kiswahili Review Status')
                            ->options([
                                'none' => 'No Swahili Yet',
                                'pending_ai' => 'Pending AI Draft',
                                'needs_review' => 'Needs Human Review',
                                'approved' => 'Approved (Live in SW)',
                            ])
                            ->default('none')
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($state === 'approved') {
                                    $set('sw_reviewed_by', Auth::id());
                                    $set('sw_reviewed_at', now());
                                }
                            }),
                    ]),

                Section::make('Side-by-Side Bilingual Content (English | Kiswahili)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_en')->label('Title (English)')->required(),
                        TextInput::make('title_sw')->label('Title (Kiswahili)'),

                        Textarea::make('summary_en')->label('Card Summary (English)')->rows(3)->required(),
                        Textarea::make('summary_sw')->label('Card Summary (Kiswahili)')->rows(3),

                        RichEditor::make('body_en')->label('Full Manifesto Commitment (English)')->required(),
                        RichEditor::make('body_sw')->label('Full Manifesto Commitment (Kiswahili)'),
                    ]),

                Section::make('Media Attachments')
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('cover_image')
                            ->disk('campaign_uploads')
                            ->directory('sectors')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageEditor()
                            ->maxSize(5120),

                        Repeater::make('media_gallery')
                            ->label('Additional Photos & Video Clips')
                            ->schema([
                                Select::make('type')
                                    ->options(['image' => 'Photo', 'video_embed' => 'YouTube/Video URL'])
                                    ->default('image')
                                    ->required()
                                    ->live(),
                                FileUpload::make('path')
                                    ->disk('campaign_uploads')
                                    ->directory('sectors/gallery')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(5120)
                                    ->visible(fn (Get $get): bool => $get('type') === 'image'),
                                TextInput::make('video_url')
                                    ->url()
                                    ->visible(fn (Get $get): bool => $get('type') === 'video_embed'),
                                TextInput::make('caption')->maxLength(255),
                            ])
                            ->columns(2)
                            ->collapsible(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('cover_image')->disk('campaign_uploads')->circular(),
                Tables\Columns\TextColumn::make('title_en')->label('Sector')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category_group')->label('Group')->badge(),
                Tables\Columns\IconColumn::make('is_featured')->boolean()->label('Featured'),
                Tables\Columns\TextColumn::make('sw_status')
                    ->label('SW Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending_ai', 'needs_review' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('views_count')->label('Views')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_group')
                    ->options([
                        'agriculture' => 'Agriculture',
                        'infrastructure' => 'Infrastructure',
                        'social' => 'Social Services',
                        'economy' => 'Economy & Jobs',
                    ]),
                Tables\Filters\SelectFilter::make('sw_status')
                    ->options([
                        'none' => 'None',
                        'needs_review' => 'Needs Review',
                        'approved' => 'Approved',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSectors::route('/'),
            'create' => Pages\CreateSector::route('/create'),
            'edit' => Pages\EditSector::route('/{record}/edit'),
        ];
    }
}