@props(['rows', 'firstColumn' => 'Polling Station', 'emptyText' => 'Nothing recorded yet.'])

<div class="overflow-x-auto">
    <table class="w-full text-left text-sm border-collapse">
        <thead>
            <tr class="border-b border-gray-200 dark:border-gray-700 text-xs uppercase text-gray-500">
                <th class="py-3 px-3">{{ $firstColumn }}</th>
                <th class="py-3 px-3">IEBC Code</th>
                <th class="py-3 px-3">Constituency</th>
                <th class="py-3 px-3">Total Valid Votes</th>
                <th class="py-3 px-3">Our Aspirant Votes</th>
                <th class="py-3 px-3">Uploaded Form</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($rows as $row)
                <tr class="cursor-pointer hover:bg-gray-50 dark:hover:bg-white/5"
                    x-data
                    @click="window.location = @js($row['detail_url'])">
                    <td class="py-3 px-3 font-medium text-gray-900 dark:text-white">
                        <a href="{{ $row['detail_url'] }}" class="hover:underline" @click.stop>{{ $row['station_name'] }}</a>
                    </td>
                    <td class="py-3 px-3 text-gray-700 dark:text-gray-300">{{ $row['iebc_code'] }}</td>
                    <td class="py-3 px-3 text-gray-700 dark:text-gray-300">{{ $row['constituency'] }}</td>
                    <td class="py-3 px-3 font-semibold text-gray-900 dark:text-white">{{ number_format($row['total_valid_votes']) }}</td>

                    <td class="py-3 px-3 font-bold text-gray-900 dark:text-white"
                        x-data="{
                            open: false, top: 0, left: 0,
                            show(el) {
                                const r = el.getBoundingClientRect();
                                this.top = Math.max(8, Math.min(r.bottom, window.innerHeight - 280));
                                this.left = Math.max(8, Math.min(r.left, window.innerWidth - 320));
                                this.open = true;
                            },
                        }"
                        @mouseenter="show($el)"
                        @mouseleave="open = false"
                        @click.stop="open ? (open = false) : show($el)"
                        @keydown.escape="open = false">
                        <button type="button" class="font-bold underline decoration-dotted underline-offset-4"
                            @focus="show($el.parentElement)" @blur="open = false"
                            aria-haspopup="true" :aria-expanded="open.toString()">
                            {{ $row['our_aspirant_name'] }}: {{ number_format($row['our_aspirant_votes']) }}
                        </button>

                        <div x-show="open" x-cloak x-transition.opacity role="tooltip"
                            :style="`position:fixed;top:${top}px;left:${left}px;width:300px;max-height:270px;overflow:auto;z-index:60;`"
                            class="rounded-xl border border-gray-200 bg-white p-3 text-left text-sm font-normal shadow-xl dark:border-gray-700 dark:bg-gray-900">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                Competitors &middot; {{ $row['station_name'] }}
                            </p>
                            @forelse ($row['other_aspirants'] as $other)
                                <div class="flex items-baseline justify-between gap-3 py-1">
                                    <span class="text-gray-800 dark:text-gray-200">
                                        {{ $other['aspirant_name'] ?? 'Aspirant' }}
                                        @if (! empty($other['party']))
                                            <span class="text-xs text-gray-500">({{ $other['party'] }})</span>
                                        @endif
                                    </span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ number_format((int) ($other['votes'] ?? 0)) }}</span>
                                </div>
                            @empty
                                <p class="text-gray-500">No competitor votes recorded.</p>
                            @endforelse
                            <p class="mt-2 border-t border-gray-100 pt-2 text-xs text-gray-500 dark:border-gray-800">Click the row for the full breakdown.</p>
                        </div>
                    </td>

                    <td class="py-3 px-3">
                        @if (! empty($row['form_file_url']))
                            <a href="{{ $row['form_file_url'] }}" target="_blank" @click.stop class="text-amber-600 underline hover:text-amber-500">
                                {{ $row['form_file_name'] }}
                            </a>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-6 px-3 text-center text-gray-500">{{ $emptyText }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
