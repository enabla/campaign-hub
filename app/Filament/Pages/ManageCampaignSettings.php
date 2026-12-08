<?php

namespace App\Filament\Pages;

use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Ward;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ManageCampaignSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?string $navigationLabel = 'Website Settings';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.manage-campaign-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var ?User $user */
        $user = Auth::user();

        return $user?->isExecutive() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(CampaignSetting::current()->toArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Candidate & Elective Seat')
                    ->columns(2)
                    ->schema([
                        TextInput::make('candidate_name')
                            ->label('Candidate Full Name')
                            ->required(),

                        Select::make('elective_seat')
                            ->label('Elective Seat')
                            ->options(CampaignSetting::ELECTIVE_SEATS)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('seat_title_en', CampaignSetting::ELECTIVE_SEATS[$state] ?? null);

                                if ($state === 'president') {
                                    $set('county_id', null);
                                    $set('constituency_id', null);
                                    $set('ward_id', null);
                                } elseif (in_array($state, CampaignSetting::COUNTY_LEVEL_SEATS, true)) {
                                    $set('constituency_id', null);
                                    $set('ward_id', null);
                                } elseif ($state === 'mp') {
                                    $set('ward_id', null);
                                }
                            }),

                        Select::make('county_id')
                            ->label('County')
                            ->options(fn (): Collection => County::query()->orderBy('code')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->visible(fn (Get $get): bool => filled($get('elective_seat')) && $get('elective_seat') !== 'president')
                            ->required(fn (Get $get): bool => filled($get('elective_seat')) && $get('elective_seat') !== 'president')
                            ->afterStateUpdated(function (Set $set): void {
                                $set('constituency_id', null);
                                $set('ward_id', null);
                            }),

                        Select::make('constituency_id')
                            ->label('Constituency')
                            ->options(function (Get $get): Collection {
                                $countyId = $get('county_id');

                                return $countyId
                                    ? Constituency::query()
                                        ->where('county_id', $countyId)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                    : collect();
                            })
                            ->searchable()
                            ->live()
                            ->visible(fn (Get $get): bool => in_array($get('elective_seat'), ['mp', 'mca'], true))
                            ->required(fn (Get $get): bool => in_array($get('elective_seat'), ['mp', 'mca'], true))
                            ->afterStateUpdated(fn (Set $set): mixed => $set('ward_id', null)),

                        Select::make('ward_id')
                            ->label('Ward')
                            ->options(function (Get $get): Collection {
                                $constituencyId = $get('constituency_id');

                                return $constituencyId
                                    ? Ward::query()
                                        ->where('constituency_id', $constituencyId)
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                    : collect();
                            })
                            ->searchable()
                            ->live()
                            ->visible(fn (Get $get): bool => $get('elective_seat') === 'mca')
                            ->required(fn (Get $get): bool => $get('elective_seat') === 'mca'),

                        Placeholder::make('area_preview')
                            ->label('Area of Representation (Auto-Formatted)')
                            ->content(function (Get $get): string {
                                return match ($get('elective_seat')) {
                                    'president' => 'Republic of Kenya',
                                    'governor', 'senator', 'women_rep' => ($name = County::query()->find($get('county_id'))?->name)
                                        ? "{$name} County"
                                        : 'Select a County above',
                                    'mp' => ($name = Constituency::query()->find($get('constituency_id'))?->name)
                                        ? "{$name} Constituency"
                                        : 'Select a County and Constituency above',
                                    'mca' => ($name = Ward::query()->find($get('ward_id'))?->name)
                                        ? "{$name} Ward"
                                        : 'Select a County, Constituency, and Ward above',
                                    default => 'Select an Elective Seat first',
                                };
                            }),
                    ]),

                Section::make('Campaign Identity & Mode')
                    ->columns(2)
                    ->schema([
                        Select::make('candidate_mode')
                            ->label('Campaign Mode')
                            ->options([
                                'incumbent' => 'Incumbent (Show Before/After Track Record)',
                                'aspirant' => 'New Aspirant / Challenger (Vision & Agenda Focus)',
                            ])
                            ->required(),

                        TextInput::make('whatsapp_number')
                            ->placeholder('2547XXXXXXXX'),

                        TextInput::make('party_name')
                            ->placeholder('Party Name or Independent')
                            ->columnSpanFull(),

                        TextInput::make('slogan_en')
                            ->label('Slogan (EN)')
                            ->columnSpanFull(),

                        TextInput::make('slogan_sw')
                            ->label('Slogan (SW)')
                            ->columnSpanFull(),
                    ]),

                Section::make('Candidate Portrait (home page hero)')
                    ->description('Shown beside the headline on the home page. Replace it any time. For the best look use a clear, well-lit photo (a cut-out with a plain background looks best), portrait orientation, at least 800 px wide. Large photos are shrunk automatically. Hero background photos are managed under Web Content Management > Hero Slides.')
                    ->schema([
                        FileUpload::make('candidate_portrait')
                            ->label('Portrait photo')
                            ->disk('campaign_uploads')
                            ->directory('portraits')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->imageEditor()
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('1000')
                            ->imageResizeTargetHeight('1300')
                            ->imageResizeUpscale(false)
                            ->maxSize(8192)
                            ->deletable(),
                    ]),

                Section::make('Brand Colors & Secretariat Contact')
                    ->columns(3)
                    ->schema([
                        ColorPicker::make('primary_color')->required(),
                        ColorPicker::make('secondary_color')->required(),
                        TextInput::make('contact_email')->email(),
                    ]),

                Section::make('ODPC Privacy Notice (Citizen Views Form)')
                    ->columns(2)
                    ->schema([
                        Textarea::make('privacy_notice_en')->label('Privacy Notice (EN)')->rows(3),
                        Textarea::make('privacy_notice_sw')->label('Privacy Notice (SW)')->rows(3),
                    ]),
            ]);
    }

    public function save(): void
    {
        $record = CampaignSetting::current();
        $record->update($this->form->getState());
        $this->form->fill($record->fresh()->toArray());

        Notification::make()
            ->title('Campaign settings updated')
            ->success()
            ->send();
    }
}
