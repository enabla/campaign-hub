<x-filament-panels::page>
    @php($stationRows = $this->getPollingStationRows())

    <div class="space-y-8">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                    Polling Station Tallies (Form 34A / Statutory Station Forms)
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Station name, IEBC code, constituency, total valid votes, our aspirant votes in bold, other aspirants' votes, and uploaded form file.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase text-gray-500">
                            <th class="py-3 px-3">Polling Station</th>
                            <th class="py-3 px-3">IEBC Code</th>
                            <th class="py-3 px-3">Constituency</th>
                            <th class="py-3 px-3">Total Valid Votes</th>
                            <th class="py-3 px-3">Our Aspirant Votes</th>
                            <th class="py-3 px-3">Other Aspirants</th>
                            <th class="py-3 px-3">Uploaded Form</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($stationRows as $row)
                            <tr>
                                <td class="py-3 px-3 font-medium text-gray-900 dark:text-white">{{ $row['station_name'] }}</td>
                                <td class="py-3 px-3 text-gray-700 dark:text-gray-300">{{ $row['iebc_code'] }}</td>
                                <td class="py-3 px-3 text-gray-700 dark:text-gray-300">{{ $row['constituency'] }}</td>
                                <td class="py-3 px-3 font-semibold text-gray-900 dark:text-white">{{ number_format($row['total_valid_votes']) }}</td>
                                <td class="py-3 px-3 font-bold text-gray-900 dark:text-white">
                                    {{ $row['our_aspirant_name'] }}: {{ number_format($row['our_aspirant_votes']) }}
                                </td>
                                <td class="py-3 px-3 text-gray-700 dark:text-gray-300">
                                    @if (! empty($row['other_aspirants']))
                                        @foreach ($row['other_aspirants'] as $other)
                                            <div>
                                                {{ $other['aspirant_name'] ?? 'Aspirant' }}
                                                @if (! empty($other['party']))
                                                    ({{ $other['party'] }})
                                                @endif
                                                : {{ number_format((int) ($other['votes'] ?? 0)) }}
                                            </div>
                                        @endforeach
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if (! empty($row['form_file_url']))
                                        <a href="{{ $row['form_file_url'] }}" target="_blank" class="text-amber-600 underline hover:text-amber-500">
                                            {{ $row['form_file_name'] }}
                                        </a>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 px-3 text-center text-gray-500">No polling station tallies recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($this->isCountyLevelSeat())
            @php($constituencyRows = $this->getConstituencyRows())
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        Constituency Level Tallies (County Seat Breakdown)
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Constituency-level tallies with station/centre name, IEBC code, constituency, total valid votes, our aspirant votes in bold, other aspirants, and uploaded form file.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase text-gray-500">
                                <th class="py-3 px-3">Tallying Centre / Station</th>
                                <th class="py-3 px-3">IEBC Code</th>
                                <th class="py-3 px-3">Constituency</th>
                                <th class="py-3 px-3">Total Valid Votes</th>
                                <th class="py-3 px-3">Our Aspirant Votes</th>
                                <th class="py-3 px-3">Other Aspirants</th>
                                <th class="py-3 px-3">Uploaded Form</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($constituencyRows as $row)
                                <tr>
                                    <td class="py-3 px-3 font-medium text-gray-900 dark:text-white">{{ $row['station_name'] }}</td>
                                    <td class="py-3 px-3 text-gray-700 dark:text-gray-300">{{ $row['iebc_code'] }}</td>
                                    <td class="py-3 px-3 text-gray-700 dark:text-gray-300">{{ $row['constituency'] }}</td>
                                    <td class="py-3 px-3 font-semibold text-gray-900 dark:text-white">{{ number_format($row['total_valid_votes']) }}</td>
                                    <td class="py-3 px-3 font-bold text-gray-900 dark:text-white">
                                        {{ $row['our_aspirant_name'] }}: {{ number_format($row['our_aspirant_votes']) }}
                                    </td>
                                    <td class="py-3 px-3 text-gray-700 dark:text-gray-300">
                                        @if (! empty($row['other_aspirants']))
                                            @foreach ($row['other_aspirants'] as $other)
                                                <div>
                                                    {{ $other['aspirant_name'] ?? 'Aspirant' }}
                                                    @if (! empty($other['party']))
                                                        ({{ $other['party'] }})
                                                    @endif
                                                    : {{ number_format((int) ($other['votes'] ?? 0)) }}
                                                </div>
                                            @endforeach
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        @if (! empty($row['form_file_url']))
                                            <a href="{{ $row['form_file_url'] }}" target="_blank" class="text-amber-600 underline hover:text-amber-500">
                                                {{ $row['form_file_name'] }}
                                            </a>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 px-3 text-center text-gray-500">No constituency-level tallies recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
