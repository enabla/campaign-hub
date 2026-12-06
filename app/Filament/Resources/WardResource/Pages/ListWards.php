<?php

namespace App\Filament\Resources\WardResource\Pages;

use App\Filament\Resources\WardResource;
use App\Livewire\ElectoralAreas\ConstituenciesTable;
use App\Livewire\ElectoralAreas\PollingStationsTable;
use App\Livewire\ElectoralAreas\VillagesTable;
use App\Livewire\ElectoralAreas\WardsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ListWards extends Page
{
    protected static string $resource = WardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $setting = WardResource::currentSetting();
        $isCounty = WardResource::isCountySeat($setting);
        $isMp = WardResource::isMpSeat($setting);

        $tabs = array_values(array_filter([
            $isCounty
                ? Tab::make('Constituencies')
                    ->icon('heroicon-o-building-office-2')
                    ->schema([
                        Livewire::make(ConstituenciesTable::class)
                            ->key('electoral-constituencies-table'),
                    ])
                : null,
            ($isCounty || $isMp)
                ? Tab::make('Wards')
                    ->icon('heroicon-o-map')
                    ->schema([
                        Livewire::make(WardsTable::class)
                            ->key('electoral-wards-table'),
                    ])
                : null,
            Tab::make('Polling Stations')
                ->icon('heroicon-o-check-circle')
                ->schema([
                    Livewire::make(PollingStationsTable::class)
                        ->key('electoral-polling-stations-table'),
                ]),
            Tab::make('Villages')
                ->icon('heroicon-o-home-modern')
                ->schema([
                    Livewire::make(VillagesTable::class)
                        ->key('electoral-villages-table'),
                ]),
        ]));

        return $schema->components([
            Tabs::make('ElectoralAreasTabs')
                ->tabs($tabs)
                ->persistTabInQueryString()
                ->columnSpanFull(),
        ]);
    }
}