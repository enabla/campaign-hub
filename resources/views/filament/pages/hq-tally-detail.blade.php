<x-filament-panels::page>
    @php
        $standings = $this->getStandings();
        $details = $this->getDetails();
    @endphp

    <div class="space-y-6">
        <a href="{{ $this->getBackUrl() }}" class="text-sm font-semibold text-amber-600 hover:underline">&larr; Back to Station &amp; Constituency Breakdown</a>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 lg:col-span-2">
                <x-aspirant-bars :standings="$standings" title="All Aspirants at {{ $this->getTitle() }}" />
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">Tally details</h3>
                <dl class="space-y-2 text-sm">
                    @foreach ($details as $label => $value)
                        <div class="flex justify-between gap-3">
                            <dt class="text-gray-500">{{ $label }}</dt>
                            <dd class="text-right font-medium text-gray-900 dark:text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($this->tally->form_photo_path)
                    <a href="{{ route('tally-forms.show', $this->tally->getKey()) }}" target="_blank"
                        class="mt-4 inline-block text-sm text-amber-600 underline hover:text-amber-500">
                        Open uploaded form ({{ basename($this->tally->form_photo_path) }})
                    </a>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h3 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">Votes table</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                            <th class="px-3 py-2">#</th>
                            <th class="px-3 py-2">Aspirant</th>
                            <th class="px-3 py-2">Party</th>
                            <th class="px-3 py-2 text-right">Votes</th>
                            <th class="px-3 py-2 text-right">Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($standings['rows'] as $i => $row)
                            <tr>
                                <td class="px-3 py-2 text-gray-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 {{ $row['is_ours'] ? 'font-bold' : '' }}">{{ $row['name'] }}@if ($row['is_ours']) <span class="text-xs text-green-600"> (our candidate)</span>@endif</td>
                                <td class="px-3 py-2 text-gray-600 dark:text-gray-300">{{ $row['party'] ?: '—' }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ number_format($row['votes']) }}</td>
                                <td class="px-3 py-2 text-right">{{ $row['percent'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
