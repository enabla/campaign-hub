@php
    /** @var \App\Models\VoteTally $tally */
    $rivals = $tally->othersRows();
    $ours = (int) ($tally->votes_count ?? 0);
    $rivalsTotal = $tally->othersTotal();
    $valid = $ours + $rivalsTotal;
    $spoilt = (int) ($tally->spoilt_votes ?? 0);
    $cast = $valid + $spoilt;
    $flags = $tally->checkFlags();
    $file = $tally->form_photo_path ?? null;
    $ext = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : null;
    $url = $file ? route('tally-forms.show', $tally->getKey()) : null;
    $share = fn (int $v): string => $valid > 0 ? number_format($v / $valid * 100, 1).'%' : '—';
@endphp

<div style="display:grid;gap:1.5rem;grid-template-columns:repeat(auto-fit,minmax(20rem,1fr));">
    <div>
        <p style="margin-bottom:.5rem;font-size:.875rem;font-weight:600;">Uploaded statutory form</p>
        @if ($url && in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true))
            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Statutory form" style="width:100%;border:1px solid #d1d5db;border-radius:.375rem;"></a>
        @elseif ($url)
            <iframe src="{{ $url }}" style="width:100%;height:70vh;border:1px solid #d1d5db;border-radius:.375rem;"></iframe>
            <a href="{{ $url }}" target="_blank" rel="noopener" style="margin-top:.5rem;display:inline-block;font-size:.875rem;text-decoration:underline;">Open the form in a new tab</a>
        @else
            <div style="border:1px dashed #9ca3af;border-radius:.375rem;padding:1.5rem;font-size:.875rem;">No form has been uploaded for this tally.</div>
        @endif
    </div>

    <div style="display:flex;flex-direction:column;gap:1rem;">
        <div style="font-size:.875rem;">
            <div><strong>{{ $tally->polling_station_name ?: '—' }}</strong></div>
            <div>IEBC code: {{ $tally->polling_station_code ?: '—' }}</div>
            <div>Ward: {{ $tally->ward?->name ?: '—' }} @if ($tally->ward?->constituency) · {{ $tally->ward->constituency->name }} @endif</div>
            @if ($tally->form_serial_number ?? null)<div>Form serial: {{ $tally->form_serial_number }}</div>@endif
        </div>

        @if ($flags !== [])
            <div style="border:1px solid #fbbf24;background:#fffbeb;color:#78350f;border-radius:.375rem;padding:.75rem;font-size:.875rem;">
                <strong>Check before verifying</strong>
                <ul style="margin-left:1rem;list-style:disc;">@foreach ($flags as $f)<li>{{ $f }}</li>@endforeach</ul>
            </div>
        @endif

        <table style="width:100%;font-size:.875rem;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:1px solid #d1d5db;text-align:left;">
                    <th style="padding:.25rem .5rem .25rem 0;">#</th><th style="padding:.25rem .5rem .25rem 0;">Aspirant</th><th style="padding:.25rem .5rem .25rem 0;">Party</th>
                    <th style="padding:.25rem .5rem .25rem 0;text-align:right;">Votes</th><th style="padding:.25rem 0;text-align:right;">Share</th>
                </tr>
            </thead>
            <tbody>
                <tr style="border-bottom:1px solid #d1d5db;background:rgba(127,127,127,.12);font-weight:600;">
                    <td style="padding:.25rem .5rem .25rem 0;">★</td>
                    <td style="padding:.25rem .5rem .25rem 0;">{{ $tally->candidate_name ?: 'Our aspirant' }}</td>
                    <td style="padding:.25rem .5rem .25rem 0;">—</td>
                    <td style="padding:.25rem .5rem .25rem 0;text-align:right;">{{ number_format($ours) }}</td>
                    <td style="padding:.25rem 0;text-align:right;">{{ $share($ours) }}</td>
                </tr>
                @forelse ($rivals as $i => $r)
                    <tr style="border-bottom:1px solid #e5e7eb;">
                        <td style="padding:.25rem .5rem .25rem 0;">{{ $i + 1 }}</td>
                        <td style="padding:.25rem .5rem .25rem 0;">{{ $r['aspirant_name'] }}</td>
                        <td style="padding:.25rem .5rem .25rem 0;">{{ $r['party'] ?: '—' }}</td>
                        <td style="padding:.25rem .5rem .25rem 0;text-align:right;">{{ number_format($r['votes']) }}</td>
                        <td style="padding:.25rem 0;text-align:right;">{{ $share($r['votes']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding:.5rem 0;">No rival aspirants entered.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="font-weight:600;"><td colspan="3" style="padding-top:.5rem;">Total valid votes</td><td style="padding-top:.5rem;text-align:right;">{{ number_format($valid) }}</td><td></td></tr>
                <tr><td colspan="3">Spoilt / rejected</td><td style="text-align:right;">{{ number_format($spoilt) }}</td><td></td></tr>
                <tr style="font-weight:600;"><td colspan="3">Total votes cast</td><td style="text-align:right;">{{ number_format($cast) }}</td><td></td></tr>
                @if ((int) ($tally->registered_voters ?? 0) > 0)
                    <tr><td colspan="3">Registered voters</td><td style="text-align:right;">{{ number_format((int) $tally->registered_voters) }}</td><td style="text-align:right;">{{ number_format($cast / (int) $tally->registered_voters * 100, 1) }}% turnout</td></tr>
                @endif
            </tfoot>
        </table>
        <p style="font-size:.75rem;opacity:.7;">Compare each line with the uploaded form. Use Edit on the list to correct a figure.</p>
    </div>
</div>
