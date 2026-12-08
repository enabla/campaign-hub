@props(['standings', 'title' => 'Aspirants & Votes So Far', 'live' => false])

@php
    $rows = $standings['rows'] ?? [];
    $leader = max(1, (int) ($standings['leader_votes'] ?? 0));
@endphp

<div {{ $attributes->class(['aspirant-bars']) }}>
    <div style="display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:6px;margin-bottom:10px;">
        <h4 style="margin:0;font-size:14px;font-weight:700;">{{ $title }}</h4>
        <span style="font-size:12px;opacity:.7;">
            {{ number_format($standings['total'] ?? 0) }} valid votes counted
            @if ($live) &bull; updates automatically @endif
        </span>
    </div>

    @forelse ($rows as $row)
        @php $width = $row['votes'] > 0 ? max(1.5, round($row['votes'] / $leader * 100, 1)) : 0; @endphp
        <div wire:key="bar-{{ md5($row['name'] . '|' . ($row['party'] ?? '') . ($row['is_ours'] ? 'ours' : '')) }}" style="margin-bottom:10px;">
            <div style="display:flex;justify-content:space-between;gap:8px;font-size:13px;">
                <span style="min-width:0;{{ $row['is_ours'] ? 'font-weight:700;' : '' }}">
                    <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $row['color'] }};margin-right:6px;"></span>{{ $row['name'] }}
                    @if (! empty($row['party']))
                        <span style="opacity:.65;">({{ $row['party'] }})</span>
                    @endif
                    @if ($row['is_ours'])
                        <span style="font-size:11px;font-weight:600;color:#fff;background:{{ $row['color'] }};border-radius:999px;padding:1px 8px;margin-left:4px;">Our candidate</span>
                    @endif
                </span>
                <span style="white-space:nowrap;font-weight:700;">{{ number_format($row['votes']) }}
                    <span style="font-weight:500;opacity:.65;">&middot; {{ $row['percent'] }}%</span>
                </span>
            </div>
            <div role="img" aria-label="{{ $row['name'] }}: {{ number_format($row['votes']) }} votes, {{ $row['percent'] }} percent"
                style="height:12px;border-radius:999px;background:rgba(127,127,127,.18);overflow:hidden;margin-top:4px;">
                <div style="height:100%;width:{{ $width }}%;background:{{ $row['color'] }};border-radius:999px;transition:width .8s ease;"></div>
            </div>
        </div>
    @empty
        <p style="font-size:13px;opacity:.7;">No votes recorded yet.</p>
    @endforelse
    @if (count($rows) > 0)
        <p style="font-size:11px;opacity:.6;margin:4px 0 0;">Bars are drawn relative to the leading aspirant; percentages are shares of all valid votes counted.</p>
    @endif
</div>
