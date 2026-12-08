<x-filament-panels::page>
    @php($stationRows = $this->getPollingStationRows())

    <div class="space-y-8">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    Polling Station Tallies ({{ $this->getStationFormLabel() }} / Statutory Station Forms)
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Hover over (or tap) our aspirant's votes to see every competitor's votes at that station. Click a row for the full breakdown with bar graphs.
                </p>
            </div>

            <x-tally-table :rows="$stationRows" first-column="Polling Station" empty-text="No polling station tallies recorded yet." />
        </div>

        @if ($this->isCountyLevelSeat())
            @php($constituencyRows = $this->getConstituencyRows())
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        Constituency Level Tallies (County Seat Breakdown)
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Hover over (or tap) our aspirant's votes to see every competitor's votes in that constituency. Click a row for the full breakdown with bar graphs.
                    </p>
                </div>

                <x-tally-table :rows="$constituencyRows" first-column="Tallying Centre / Station" empty-text="No constituency-level tallies recorded yet." />
            </div>
        @endif
    </div>
</x-filament-panels::page>
