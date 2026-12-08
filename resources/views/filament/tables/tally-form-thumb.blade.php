@php
    /** @var \App\Models\VoteTally $record */
    $record = $getRecord();
    $file = $record->form_photo_path ?? null;
    $ext = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : null;
    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    $src = $file ? route('tally-forms.show', $record->getKey()) : null;
    $download = $file ? route('tally-forms.show', ['tally' => $record->getKey(), 'download' => 1]) : null;
    $rivals = $record->othersRows();
    $ours = (int) ($record->votes_count ?? 0);
    $valid = $ours + $record->othersTotal();
@endphp

@if (! $src)
    <span style="opacity:.6;">—</span>
@else
    <div x-data="{
            open: false, top: 0, left: 0,
            show(el) {
                const r = el.getBoundingClientRect();
                const w = Math.min(760, window.innerWidth - 24);
                this.left = Math.max(12, Math.min(r.left - w - 12, window.innerWidth - w - 12));
                this.top = Math.max(12, Math.min(r.top - 40, window.innerHeight - 440));
                this.w = w;
                this.open = true;
            },
            w: 760,
        }"
        @mouseenter="show($refs.thumb)" @mouseleave="open = false"
        style="display:inline-block;">
        <a x-ref="thumb" href="{{ $download }}" title="Click to download" style="display:inline-block;">
            @if ($isImage)
                <img src="{{ $src }}" alt="Form" loading="lazy" style="width:56px;height:72px;object-fit:cover;border:1px solid #d1d5db;border-radius:.25rem;">
            @else
                <span style="display:inline-flex;width:56px;height:72px;align-items:center;justify-content:center;border:1px solid #d1d5db;border-radius:.25rem;font-size:.75rem;font-weight:700;">{{ strtoupper($ext ?: 'FILE') }}</span>
            @endif
        </a>

        <div x-show="open" x-cloak
             :style="`position:fixed;z-index:60;top:${top}px;left:${left}px;width:${w}px;`"
             style="background:#fff;color:#111827;border:1px solid #9ca3af;border-radius:.5rem;box-shadow:0 10px 30px rgba(0,0,0,.3);padding:.75rem;display:grid;grid-template-columns:1fr 1fr;gap:.75rem;pointer-events:none;">
            <div>
                @if ($isImage)
                    <img src="{{ $src }}" alt="Form" style="width:100%;max-height:60vh;object-fit:contain;">
                @else
                    <div style="padding:1rem;font-size:.8rem;">PDF form. Click the thumbnail to download and read it.</div>
                @endif
            </div>
            <div style="font-size:.8rem;">
                <div style="font-weight:700;">{{ $record->polling_station_name ?: 'Station' }}</div>
                <div style="opacity:.7;margin-bottom:.4rem;">{{ $record->polling_station_code ?: '' }}</div>
                <table style="width:100%;border-collapse:collapse;">
                    <tr style="font-weight:700;background:rgba(0,0,0,.06);"><td style="padding:.15rem .25rem;">{{ $record->candidate_name ?: 'Our aspirant' }}</td><td style="padding:.15rem .25rem;text-align:right;">{{ number_format($ours) }}</td></tr>
                    @foreach ($rivals as $r)
                        <tr style="border-top:1px solid #e5e7eb;"><td style="padding:.15rem .25rem;">{{ $r['aspirant_name'] }}@if ($r['party']) <span style="opacity:.6;">({{ $r['party'] }})</span>@endif</td><td style="padding:.15rem .25rem;text-align:right;">{{ number_format($r['votes']) }}</td></tr>
                    @endforeach
                    <tr style="border-top:2px solid #9ca3af;font-weight:700;"><td style="padding:.2rem .25rem;">Total valid</td><td style="padding:.2rem .25rem;text-align:right;">{{ number_format($valid) }}</td></tr>
                    <tr><td style="padding:.15rem .25rem;">Spoilt</td><td style="padding:.15rem .25rem;text-align:right;">{{ number_format((int) ($record->spoilt_votes ?? 0)) }}</td></tr>
                </table>
            </div>
        </div>
    </div>
@endif
