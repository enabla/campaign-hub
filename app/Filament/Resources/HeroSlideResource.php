<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HeroSlideResource\Pages;
use App\Models\HeroSlide;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class HeroSlideResource extends Resource
{
    protected static ?string $model = HeroSlide::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Web Content Management';

    protected static ?string $navigationLabel = 'Hero Slides';

    protected static ?string $modelLabel = 'hero slide';

    protected static ?int $navigationSort = 0;

    public static function canViewAny(): bool
    {
        /** @var ?User $user */
        $user = Auth::user();

        return $user?->isExecutive() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Photo')
                    ->description('The big picture behind the headline on the home page. Add several slides and they rotate. The picture can be any size: large photos are shrunk automatically. Wide (landscape) photos work best.')
                    ->columns(2)
                    ->schema([
                        Select::make('media_type')
                            ->label('Type')
                            ->options(['image' => 'Photo', 'video_embed' => 'Video (YouTube or Vimeo link) with a cover photo'])
                            ->default('image')
                            ->required()
                            ->live()
                            ->columnSpanFull(),

                        FileUpload::make('media_path')
                            ->label('Hero photo')
                            ->disk('campaign_uploads')
                            ->directory('hero')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageEditor()
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('1920')
                            ->imageResizeTargetHeight('1200')
                            ->imageResizeUpscale(false)
                            ->maxSize(10240)
                            ->visible(fn (Get $get): bool => $get('media_type') !== 'video_embed')
                            ->columnSpanFull(),

                        TextInput::make('video_url')
                            ->label('Video link')
                            ->url()
                            ->visible(fn (Get $get): bool => $get('media_type') === 'video_embed')
                            ->columnSpanFull(),

                        FileUpload::make('poster_image')
                            ->label('Cover photo for the video')
                            ->disk('campaign_uploads')
                            ->directory('hero')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('1920')
                            ->imageResizeTargetHeight('1200')
                            ->imageResizeUpscale(false)
                            ->maxSize(10240)
                            ->visible(fn (Get $get): bool => $get('media_type') === 'video_embed')
                            ->columnSpanFull(),
                    ]),

                Section::make('Words on the slide')
                    ->description('Leave a Kiswahili box empty to show the English text to Kiswahili readers.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('badge_en')->label('Small label above the headline (EN)'),
                        TextInput::make('badge_sw')->label('Small label (SW)'),
                        TextInput::make('headline_en')->label('Headline (EN)')->required()->maxLength(160),
                        TextInput::make('headline_sw')->label('Headline (SW)')->maxLength(160),
                        Textarea::make('subheadline_en')->label('Sub-headline (EN)')->rows(2),
                        Textarea::make('subheadline_sw')->label('Sub-headline (SW)')->rows(2),
                    ]),

                Section::make('Buttons')
                    ->description('Optional. If you add none, the home page shows "Read Our Agenda" and "Share Your Views".')
                    ->columns(3)
                    ->collapsed()
                    ->schema([
                        TextInput::make('cta_primary_text_en')->label('Main button (EN)'),
                        TextInput::make('cta_primary_text_sw')->label('Main button (SW)'),
                        TextInput::make('cta_primary_url')->label('Main button link')->placeholder('/agenda'),
                        TextInput::make('cta_secondary_text_en')->label('Second button (EN)'),
                        TextInput::make('cta_secondary_text_sw')->label('Second button (SW)'),
                        TextInput::make('cta_secondary_url')->label('Second button link')->placeholder('/share-views'),
                    ]),

                Section::make('Show on the site')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')->label('Show this slide')->default(true),
                        TextInput::make('sort_order')->label('Order (smallest first)')->numeric()->default(0),
                        Select::make('placement')->options(['home' => 'Home page'])->default('home')->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('media_path')
                    ->label('Photo')
                    ->disk('campaign_uploads')
                    ->height(56)
                    ->defaultImageUrl(fn (HeroSlide $record): ?string => $record->posterUrl()),
                TextColumn::make('headline_en')->label('Headline')->searchable()->limit(60),
                TextColumn::make('media_type')->label('Type')->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'video_embed' ? 'Video' : 'Photo'),
                ToggleColumn::make('is_active')->label('Shown'),
                TextColumn::make('sort_order')->label('Order')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHeroSlides::route('/'),
            'create' => Pages\CreateHeroSlide::route('/create'),
            'edit' => Pages\EditHeroSlide::route('/{record}/edit'),
        ];
    }
}
