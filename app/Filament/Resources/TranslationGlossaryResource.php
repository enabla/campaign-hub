<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TranslationGlossaryResource\Pages;
use App\Models\TranslationGlossary;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class TranslationGlossaryResource extends Resource
{
    protected static ?string $model = TranslationGlossary::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;
    protected static string|UnitEnum|null $navigationGroup = 'Web Content Management';

    protected static ?string $navigationLabel = 'Kiswahili Glossary';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isExecutive();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Bilingual Term Mapping')
                ->columns(2)
                ->schema([
                    TextInput::make('term_en')
                        ->label('English Term / Phrase')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('preferred_sw')
                        ->label('Preferred Kenyan Kiswahili')
                        ->required()
                        ->maxLength(255),

                    Textarea::make('context_note')
                        ->label('Usage Context Note')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('term_en')
                    ->label('English')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('preferred_sw')
                    ->label('Preferred Kiswahili')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('context_note')
                    ->label('Context')
                    ->limit(50)
                    ->placeholder('—'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('term_en');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTranslationGlossaries::route('/'),
            'create' => Pages\CreateTranslationGlossary::route('/create'),
            'edit' => Pages\EditTranslationGlossary::route('/{record}/edit'),
        ];
    }
}