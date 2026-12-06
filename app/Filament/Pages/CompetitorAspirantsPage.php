<?php

namespace App\Filament\Pages;

use App\Models\CampaignSetting;
use App\Models\CompetitorAspirant;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class CompetitorAspirantsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?string $navigationLabel = 'Competing Aspirants';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.competitor-aspirants';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && CampaignRoleScope::isHqOrAdmin($user);
    }

    public function mount(): void
    {
        $rows = [];

        if (class_exists(CompetitorAspirant::class) && DbSchema::hasTable('competitor_aspirants')) {
            $rows = CompetitorAspirant::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(function (mixed $c): array {
                    if (! is_object($c)) {
                        return [];
                    }

                    return [
                        'id' => $c->id ?? null,
                        'name' => (string) ($c->name ?? ''),
                        'party_or_independent' => (string) ($c->party_or_independent ?? ''),
                        'is_active' => (bool) ($c->is_active ?? true),
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        $this->form->fill([
            'competitors' => $rows,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Competitor Aspirants Registry (HQ Setup)')
                    ->description('Add or update competitor aspirants and their political party or Independent status. Their names and parties automatically become pre-labeled vote fields for election agents when entering tallies.')
                    ->schema([
                        Repeater::make('competitors')
                            ->label('Competitor Aspirants')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Competitor Aspirant Name')
                                    ->placeholder('e.g. Jane Wanjiku')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('party_or_independent')
                                    ->label('Political Party or Independent')
                                    ->placeholder('e.g. UDA, ODM, Jubilee, or Independent')
                                    ->default('Independent')
                                    ->required()
                                    ->maxLength(160),
                                Toggle::make('is_active')
                                    ->label('Show to Agents')
                                    ->default(true),
                            ])
                            ->columns(3)
                            ->addActionLabel('Add Competitor Aspirant')
                            ->reorderable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveCompetitors')
                ->label('Save Competitor Aspirants')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        if (! static::canAccess()) {
            return;
        }

        if (! class_exists(CompetitorAspirant::class) || ! DbSchema::hasTable('competitor_aspirants')) {
            Notification::make()
                ->title('Run migrations first')
                ->body('The competitor_aspirants table has not been migrated yet.')
                ->danger()
                ->send();

            return;
        }

        $state = $this->form->getState();
        $rows = is_array($state['competitors'] ?? null) ? $state['competitors'] : [];

        $setting = class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings')
            ? CampaignSetting::current()
            : null;

        $keptIds = [];
        $order = 1;

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $party = trim((string) ($row['party_or_independent'] ?? 'Independent'));
            $isActive = (bool) ($row['is_active'] ?? true);

            $payload = [
                'name' => $name,
                'party_or_independent' => $party !== '' ? $party : 'Independent',
                'elective_seat' => $setting?->elective_seat,
                'county_id' => $setting?->county_id,
                'constituency_id' => $setting?->constituency_id,
                'ward_id' => $setting?->ward_id,
                'sort_order' => $order++,
                'is_active' => $isActive,
            ];

            if (! empty($row['id'])) {
                $record = CompetitorAspirant::query()->find((int) $row['id']);
                if ($record) {
                    $record->update($payload);
                    $keptIds[] = $record->id;

                    continue;
                }
            }

            $created = CompetitorAspirant::query()->create($payload);
            $keptIds[] = $created->id;
        }

        if ($keptIds === []) {
            CompetitorAspirant::query()->delete();
        } else {
            CompetitorAspirant::query()->whereNotIn('id', $keptIds)->delete();
        }

        $this->mount();

        Notification::make()
            ->title('Competitor aspirants saved')
            ->body('Agents will now see these competitor names and party/independent labels automatically when entering vote tallies.')
            ->success()
            ->send();
    }
}
