<?php

namespace App\Filament\Resources;

use App\Support\WardPicker;
use App\Filament\Resources\SpeechBriefResource\Pages;
use App\Models\SpeechBrief;
use App\Models\User;
use App\Models\Village;
use App\Services\AI\SpeechBriefGeneratorService;
use App\Support\CampaignRoleScope;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Component;
use UnitEnum;

class SpeechBriefResource extends Resource
{
    protected static ?string $model = SpeechBrief::class;

    protected static string|UnitEnum|null $navigationGroup = 'Campaign Management';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'AI Speech Briefs';

    protected static ?int $navigationSort = 11;

    public static function shouldRegisterNavigation(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && CampaignRoleScope::isHqOrAdmin($user)
            && static::canAccess();
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! CampaignRoleScope::isHqOrAdmin($user)) {
            return false;
        }

        return $user->isExecutive()
            || ($user->accessibleWardIds() ?? []) !== []
            || $user->village_id !== null;
    }

    public static function canView(Model $record): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && CampaignRoleScope::isHqOrAdmin($user)
            && $record instanceof SpeechBrief
            && $user->canAccessSpeechBrief($record);
    }

    public static function canEdit(Model $record): bool
    {
        return static::canView($record);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        if (! $user instanceof User || CampaignRoleScope::isElectionAgent($user)) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isExecutive()) {
            return $query;
        }

        if ($user->role === 'village_mobilizer') {
            if ($user->village_id !== null) {
                return $query->where('village_id', $user->village_id);
            }

            return $user->ward_id !== null
                ? $query->where('ward_id', $user->ward_id)
                : $query->whereRaw('1 = 0');
        }

        $wardIds = $user->accessibleWardIds() ?? [];

        return $wardIds !== []
            ? $query->whereIn('ward_id', $wardIds)
            : $query->whereRaw('1 = 0');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rally & Audience Context')
                ->columns(5)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('ward.name')
                        ->label('Ward')
                        ->placeholder('Constituency-wide'),

                    TextEntry::make('village.name')
                        ->label('Village')
                        ->placeholder('All Villages'),

                    TextEntry::make('sector.title_en')
                        ->label('Focus Sector')
                        ->placeholder('All Sectors'),

                    TextEntry::make('target_group')
                        ->label('Audience')
                        ->placeholder('General Public'),

                    TextEntry::make('language')
                        ->label('Language')
                        ->badge(),

                    TextEntry::make('top_issues_summary')
                        ->label('Anonymized Citizen Issues Used')
                        ->columnSpanFull()
                        ->bulleted()
                        ->state(function (SpeechBrief $record): array {
                            $issues = is_array($record->top_issues_json) ? $record->top_issues_json : [];

                            return $issues !== []
                                ? $issues
                                : ['General community priorities (no specific citizen views logged for this filter yet).'];
                        }),
                ]),

            Section::make('Ready-to-Deliver Speech')
                ->description('Switch between English and Kiswahili at the top of the page, or close this panel to focus on the rally context.')
                ->columnSpanFull()
                ->headerActions([
                    Action::make('toggleSpeechSection')
                        ->label(fn (Component $livewire): string => (property_exists($livewire, 'speechExpanded') && $livewire->speechExpanded)
                            ? 'Close Speech'
                            : 'Open Speech')
                        ->icon(fn (Component $livewire): Heroicon => (property_exists($livewire, 'speechExpanded') && $livewire->speechExpanded)
                            ? Heroicon::OutlinedXMark
                            : Heroicon::OutlinedChevronDown)
                        ->color('gray')
                        ->action(function (Component $livewire): void {
                            if (method_exists($livewire, 'toggleSpeechSection')) {
                                $livewire->toggleSpeechSection();
                            }
                        }),
                ])
                ->schema([
                    TextEntry::make('active_speech_display')
                        ->hiddenLabel()
                        ->html()
                        ->visible(fn (Component $livewire): bool => ! property_exists($livewire, 'speechExpanded') || (bool) $livewire->speechExpanded)
                        ->state(function (SpeechBrief $record, Component $livewire): string {
                            $locale = property_exists($livewire, 'activeSpeechLocale')
                                ? (string) $livewire->activeSpeechLocale
                                : 'en';

                            $markdown = $record->getSpeechForLocale($locale);

                            return '<div class="prose dark:prose-invert max-w-none">'
                                . Str::markdown($markdown, [
                                    'html_input' => 'strip',
                                    'allow_unsafe_links' => false,
                                ])
                                . '</div>';
                        })
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Speech Brief Details')
                ->columns(2)
                ->schema([
                    WardPicker::constituencyField(static::lockedDefaultWardId(), fn (): bool => static::wardLocked()),
                    static::wardSelectField(),

                    static::villageSelectField(),

                    Select::make('sector_id')
                        ->label('Focus Sector')
                        ->relationship('sector', 'title_en')
                        ->searchable()
                        ->preload(),

                    TextInput::make('target_group')
                        ->label('Target Audience / Group')
                        ->placeholder('e.g., Coffee Farmers, Women Chamas, Youth'),

                    Select::make('language')
                        ->label('Language')
                        ->options(SpeechBrief::LANGUAGES)
                        ->required()
                        ->default('bilingual'),

                    Textarea::make('generated_speech')
                        ->label('English / Primary Speech Source')
                        ->rows(16)
                        ->live(onBlur: true)
                        ->required()
                        ->columnSpanFull(),

                    Textarea::make('generated_speech_sw')
                        ->label('Kiswahili Speech Version')
                        ->rows(14)
                        ->helperText('Automatically saved when you translate to Kiswahili, or edit directly here.')
                        ->columnSpanFull(),
                ]),

            Section::make('Formatted Speaker Preview')
                ->schema([
                    Placeholder::make('formatted_preview')
                        ->hiddenLabel()
                        ->content(fn (Get $get): HtmlString => new HtmlString(
                            '<div class="prose dark:prose-invert max-w-none">'
                            . Str::markdown((string) ($get('generated_speech') ?? ''), [
                                'html_input' => 'strip',
                                'allow_unsafe_links' => false,
                            ])
                            . '</div>'
                        )),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),

                TextColumn::make('ward.name')
                    ->label('Ward')
                    ->placeholder('Constituency-wide'),

                TextColumn::make('village.name')
                    ->label('Village')
                    ->placeholder('—'),

                TextColumn::make('sector.title_en')
                    ->label('Sector')
                    ->placeholder('All Sectors'),

                TextColumn::make('target_group')
                    ->label('Audience')
                    ->placeholder('General'),

                TextColumn::make('language')
                    ->label('Language')
                    ->badge(),
            ])
            ->headerActions([
                Action::make('generateBrief')
                    ->label('Generate AI Speech Brief')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('success')
                    ->form([
                        WardPicker::constituencyField(static::lockedDefaultWardId(), fn (): bool => static::wardLocked()),
                        static::wardSelectField(),

                        static::villageSelectField(),

                        Select::make('sector_id')
                            ->label('Focus Sector')
                            ->relationship('sector', 'title_en')
                            ->searchable()
                            ->preload(),

                        TextInput::make('target_group')
                            ->label('Target Audience')
                            ->placeholder('e.g., Dairy Farmers, Bodaboda SACCO'),

                        Select::make('language')
                            ->label('Language')
                            ->options(SpeechBrief::LANGUAGES)
                            ->default('bilingual')
                            ->required(),
                    ])
                    ->action(function (array $data, SpeechBriefGeneratorService $generator): void {
                        $user = Auth::user();
                        if (! $user instanceof User) {
                            return;
                        }

                        if (! $user->isExecutive()) {
                            $allowedWardIds = $user->accessibleWardIds() ?? [];
                            $selectedWardId = isset($data['ward_id']) ? (int) $data['ward_id'] : null;

                            if ($selectedWardId === null || ! in_array($selectedWardId, $allowedWardIds, true)) {
                                $data['ward_id'] = $allowedWardIds[0] ?? $user->ward_id;
                            }

                            if ($user->role === 'village_mobilizer' && $user->village_id !== null) {
                                $data['village_id'] = $user->village_id;
                            }
                        }

                        try {
                            $brief = $generator->generate($data, $user);
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()
                                ->title('The AI service could not write the brief right now')
                                ->body('Please try again in a moment. If it keeps happening, ask your administrator to check the AI key and connection.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Speech brief generated')
                            ->success()
                            ->send();

                        redirect(static::getUrl('view', ['record' => $brief]));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSpeechBriefs::route('/'),
            'create' => Pages\CreateSpeechBrief::route('/create'),
            'view' => Pages\ViewSpeechBrief::route('/{record}'),
            'edit' => Pages\EditSpeechBrief::route('/{record}/edit'),
        ];
    }

    /** True when a non-HQ user may only use their own single ward. */
    protected static function wardLocked(): bool
    {
        $user = Auth::user();
        if (! $user instanceof User || $user->isExecutive()) {
            return false;
        }

        return count($user->accessibleWardIds() ?? []) <= 1;
    }

    protected static function lockedDefaultWardId(): ?int
    {
        $user = Auth::user();
        if (! $user instanceof User || $user->isExecutive()) {
            return null;
        }
        $ids = $user->accessibleWardIds() ?? [];

        return count($ids) === 1 ? (int) $ids[0] : ($user->ward_id ? (int) $user->ward_id : null);
    }

    protected static function wardSelectField(): Select
    {
        return Select::make('ward_id')
            ->label('Ward')
            ->options(fn (Get $get) => WardPicker::wardOptionsFor($get))
            ->default(function (): ?int {
                /** @var User|null $user */
                $user = Auth::user();
                if (! $user instanceof User || $user->isExecutive()) {
                    return null;
                }

                $wardIds = $user->accessibleWardIds() ?? [];

                return count($wardIds) === 1 ? $wardIds[0] : $user->ward_id;
            })
            ->disabled(function (): bool {
                /** @var User|null $user */
                $user = Auth::user();
                if (! $user instanceof User || $user->isExecutive()) {
                    return false;
                }

                return count($user->accessibleWardIds() ?? []) <= 1;
            })
            ->dehydrated()
            ->required(function (): bool {
                /** @var User|null $user */
                $user = Auth::user();

                return $user instanceof User && ! $user->isExecutive();
            })
            ->searchable()
            ->preload()
            ->live()
            ->afterStateUpdated(fn (Set $set): mixed => $set('village_id', null));
    }

    protected static function villageSelectField(): Select
    {
        return Select::make('village_id')
            ->label('Village')
            ->options(function (Get $get): Collection {
                /** @var User|null $user */
                $user = Auth::user();
                $wardId = $get('ward_id') ?? ($user instanceof User ? $user->ward_id : null);

                if (! $wardId) {
                    return collect();
                }

                return Village::query()
                    ->where('ward_id', $wardId)
                    ->when(
                        $user instanceof User && $user->role === 'village_mobilizer' && $user->village_id !== null,
                        fn (Builder $q) => $q->whereKey($user->village_id)
                    )
                    ->orderBy('name')
                    ->pluck('name', 'id');
            })
            ->default(function (): ?int {
                /** @var User|null $user */
                $user = Auth::user();

                return $user instanceof User && $user->role === 'village_mobilizer' ? $user->village_id : null;
            })
            ->disabled(function (): bool {
                /** @var User|null $user */
                $user = Auth::user();

                return $user instanceof User && $user->role === 'village_mobilizer' && $user->village_id !== null;
            })
            ->dehydrated()
            ->required(function (): bool {
                /** @var User|null $user */
                $user = Auth::user();

                return $user instanceof User && $user->role === 'village_mobilizer' && $user->village_id !== null;
            })
            ->searchable();
    }
}
