<?php

namespace App\Livewire\ElectoralAreas;

use App\Filament\Resources\WardResource;
use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema as DbSchema;
use Livewire\Component;

abstract class BaseAreaTable extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    protected function setting(): ?CampaignSetting
    {
        return WardResource::currentSetting();
    }

    /**
     * @return Collection<int, string>
     */
    protected function allowedConstituencyOptions(): Collection
    {
        $setting = $this->setting();

        return Constituency::query()
            ->when(
                WardResource::isCountySeat($setting) && $setting?->county_id && DbSchema::hasColumn('constituencies', 'county_id'),
                fn (Builder $q) => $q->where('county_id', (int) $setting->county_id)
            )
            ->when(
                WardResource::isMpSeat($setting) && $setting?->constituency_id,
                fn (Builder $q) => $q->whereKey((int) $setting->constituency_id)
            )
            ->when(
                $setting?->elective_seat === 'mca' && $setting?->ward_id && DbSchema::hasColumn('wards', 'constituency_id'),
                fn (Builder $q) => $q->whereHas('wards', fn (Builder $w) => $w->whereKey((int) $setting->ward_id))
            )
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    protected function campaignerName(?int $profileId): string
    {
        if (! $profileId) {
            return '—';
        }

        return CampaignerProfile::query()->with('user')->find($profileId)?->user?->name ?? '—';
    }

    protected function campaignerPhone(?int $profileId): string
    {
        if (! $profileId) {
            return '—';
        }

        return CampaignerProfile::query()->with('user')->find($profileId)?->user?->phone ?? '—';
    }

    public function render(): View
    {
        return view('livewire.electoral-areas.area-table');
    }
}