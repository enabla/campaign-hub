<?php

namespace App\Filament\Resources;

use App\Support\WardPicker;
use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use App\Models\Sector;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
use Illuminate\Support\Str;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Web Content Management';

    protected static ?string $navigationLabel = 'Blog & Updates';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        /** @var ?User $user */
        $user = Auth::user();

        return $user?->isExecutive() ?? false;
    }

    protected static function blockSchema(): array
    {
        return [
            Block::make('text')
                ->label('Text Section')
                ->schema([
                    RichEditor::make('body')->required(),
                ]),
            Block::make('image')
                ->label('Single Photo')
                ->schema([
                    FileUpload::make('path')
                        ->disk('campaign_uploads')
                        ->directory('posts/blocks')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->required(),
                    TextInput::make('caption')->maxLength(255),
                ]),
            Block::make('gallery')
                ->label('Photo Gallery')
                ->schema([
                    FileUpload::make('images')
                        ->disk('campaign_uploads')
                        ->directory('posts/galleries')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->multiple()
                        ->maxSize(5120)
                        ->required(),
                    TextInput::make('caption')->maxLength(255),
                ]),
            Block::make('video_file')
                ->label('Uploaded MP4 Clip')
                ->schema([
                    FileUpload::make('path')
                        ->disk('campaign_uploads')
                        ->directory('posts/videos')
                        ->acceptedFileTypes(['video/mp4'])
                        ->maxSize(25600)
                        ->required(),
                    TextInput::make('caption')->maxLength(255),
                ]),
            Block::make('video_embed')
                ->label('YouTube / Video Embed')
                ->schema([
                    TextInput::make('url')->url()->required(),
                    TextInput::make('caption')->maxLength(255),
                ]),
            Block::make('quote')
                ->label('Pull Quote')
                ->schema([
                    Textarea::make('quote')->rows(2)->required(),
                    TextInput::make('attribution')->maxLength(255),
                ]),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make('Card & Banner Media')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('card_media_type')
                            ->label('Card Media Type')
                            ->options([
                                'image' => 'Photo Card',
                                'video_file' => 'Uploaded MP4 Video',
                                'video_embed' => 'YouTube / Embed URL',
                            ])
                            ->default('image')
                            ->required()
                            ->live()
                            ->columnSpan(1),
                        FileUpload::make('featured_image')
                            ->label('Featured Photo / Video Poster')
                            ->disk('campaign_uploads')
                            ->directory('posts/featured')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->columnSpan(2),
                        FileUpload::make('featured_video')
                            ->label('MP4 Video File')
                            ->disk('campaign_uploads')
                            ->directory('posts/videos')
                            ->acceptedFileTypes(['video/mp4'])
                            ->maxSize(25600)
                            ->visible(fn (Get $get): bool => $get('card_media_type') === 'video_file')
                            ->columnSpanFull(),
                        TextInput::make('featured_video')
                            ->label('Video Embed URL')
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->url()
                            ->visible(fn (Get $get): bool => $get('card_media_type') === 'video_embed')
                            ->columnSpanFull(),
                    ]),

                Section::make('Publishing, Territory & Bilingual Status')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->label('Web Link (URL Slug)')
                            ->placeholder('e.g. borehole-water-project-launched')
                            ->helperText('Auto-filled from the English title. Use lowercase words separated by hyphens (-).')
                            ->unique(ignoreRecord: true)
                            ->required(),
                        Select::make('sector_id')
                            ->label('Sector')
                            ->options(Sector::orderBy('sort_order')->pluck('title_en', 'id'))
                            ->searchable(),
                        DateTimePicker::make('published_at')
                            ->label('Publish At (Leave blank for draft)'),
                        WardPicker::constituencyField(),
                        Select::make('ward_id')
                            ->label('Ward')
                            ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('village_id', null)),
                        Select::make('village_id')
                            ->label('Village')
                            ->options(fn (Get $get) => Village::where('ward_id', $get('ward_id'))
                                ->orderBy('sort_order')
                                ->pluck('name', 'id'))
                            ->searchable(),
                        Select::make('sw_status')
                            ->label('Kiswahili Status')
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
                        Toggle::make('is_featured')->label('Pin to Featured Row'),
                    ]),

                Section::make('Headlines & Excerpts (English | Kiswahili)')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_en')
                            ->label('Title (English)')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('title_sw')->label('Title (Kiswahili)'),
                        Textarea::make('excerpt_en')->label('Excerpt (English)')->rows(2),
                        Textarea::make('excerpt_sw')->label('Excerpt (Kiswahili)')->rows(2),
                    ]),

                Section::make('Modular Content Blocks — English')
                    ->columnSpan(1)
                    ->schema([
                        Builder::make('content_blocks_en')
                            ->label('English Sections')
                            ->blocks(static::blockSchema())
                            ->collapsible(),
                    ]),

                Section::make('Modular Content Blocks — Kiswahili')
                    ->columnSpan(1)
                    ->schema([
                        Builder::make('content_blocks_sw')
                            ->label('Kiswahili Sections')
                            ->blocks(static::blockSchema())
                            ->collapsible(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image')->disk('campaign_uploads')->label('Media'),
                Tables\Columns\TextColumn::make('title_en')->label('Title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('sector.title_en')->label('Sector')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_featured')->boolean()->label('Featured'),
                Tables\Columns\TextColumn::make('sw_status')
                    ->label('SW Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending_ai', 'needs_review' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('published_at')->dateTime('M d, Y')->placeholder('Draft')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}