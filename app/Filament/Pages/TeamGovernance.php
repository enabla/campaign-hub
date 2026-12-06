<?php

namespace App\Filament\Pages;

use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\User;
use App\Support\CampaignTeamAccess;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class TeamGovernance extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|UnitEnum|null $navigationGroup = 'Settings & Configuration';

    protected static ?string $navigationLabel = 'Authorization & Privileges';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.team-governance';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && CampaignTeamAccess::isAspirant($user);
    }

    public function mount(): void
    {
        $setting = class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings')
            ? CampaignSetting::current()
            : null;

        $authorizedPaIds = DbSchema::hasColumn('users', 'can_register_team')
            ? User::query()->where('can_register_team', true)->pluck('id')->all()
            : [];

        $contactAllowedUserIds = CampaignerProfile::query()
            ->where('can_view_submitter_contacts', true)
            ->pluck('user_id')
            ->all();

        $this->form->fill([
            'allow_pa_register_team' => (bool) ($setting?->allow_pa_register_team ?? false),
            'authorized_pa_user_ids' => $authorizedPaIds,
            'contact_privileged_user_ids' => $contactAllowedUserIds,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Personal Assistant (PA) Registration Authorization')
                    ->description('Control whether Personal Assistants are authorized to register campaigners and election agents.')
                    ->schema([
                        Toggle::make('allow_pa_register_team')
                            ->label('Authorize All Personal Assistants to Register Campaigners & Agents')
                            ->helperText('Alternatively, leave this off and select specific authorized PAs below.'),

                        Select::make('authorized_pa_user_ids')
                            ->label('Specifically Authorized Personal Assistants / Staff')
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Issue Submitter Contact Viewing Privilege')
                    ->description('Denied by default for all campaigners. Select only the campaigners permitted to view phone/contact details of citizens who raised issues.')
                    ->schema([
                        Select::make('contact_privileged_user_ids')
                            ->label('Campaigners Permitted to View Submitter Contacts')
                            ->options(fn () => CampaignerProfile::query()
                                ->with('user')
                                ->get()
                                ->mapWithKeys(function (mixed $p): array {
                                    if (! is_object($p) || empty($p->user_id)) {
                                        return [];
                                    }

                                    $userId = (int) $p->user_id;
                                    $userName = is_object($p->user ?? null) ? ($p->user->name ?? null) : null;
                                    $labelName = $userName ?: "User #{$userId}";
                                    $level = strtoupper((string) ($p->territory_level ?? ''));

                                    return [$userId => "{$labelName} ({$level})"];
                                })
                                ->all())
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        if (class_exists(CampaignSetting::class) && DbSchema::hasTable('campaign_settings') && DbSchema::hasColumn('campaign_settings', 'allow_pa_register_team')) {
            CampaignSetting::current()->update([
                'allow_pa_register_team' => (bool) ($state['allow_pa_register_team'] ?? false),
            ]);
        }

        $authorizedPaIds = array_map('intval', $state['authorized_pa_user_ids'] ?? []);
        if (DbSchema::hasColumn('users', 'can_register_team')) {
            User::query()->whereNotIn('id', $authorizedPaIds ?: [0])->update(['can_register_team' => false]);
            if ($authorizedPaIds !== []) {
                User::query()->whereIn('id', $authorizedPaIds)->update(['can_register_team' => true]);
            }
        }

        $contactUserIds = array_map('intval', $state['contact_privileged_user_ids'] ?? []);
        CampaignerProfile::query()->whereNotIn('user_id', $contactUserIds ?: [0])->update(['can_view_submitter_contacts' => false]);
        if ($contactUserIds !== []) {
            CampaignerProfile::query()->whereIn('user_id', $contactUserIds)->update(['can_view_submitter_contacts' => true]);
        }

        if (DbSchema::hasColumn('users', 'can_view_issue_contacts')) {
            User::query()->whereNotIn('id', $contactUserIds ?: [0])->update(['can_view_issue_contacts' => false]);
            if ($contactUserIds !== []) {
                User::query()->whereIn('id', $contactUserIds)->update(['can_view_issue_contacts' => true]);
            }
        }

        Notification::make()
            ->title('Campaign team permissions saved')
            ->success()
            ->send();
    }
}
