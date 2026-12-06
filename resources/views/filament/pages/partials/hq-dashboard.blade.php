<x-filament-widgets::widgets :columns="$this->getColumns()" :data="$this->getWidgetData()"
    :widgets="$this->getVisibleWidgets()" />

@php($hqLeaders = $this->getHqVillageLeaderData())

@if (!empty($hqLeaders['pending_leaders']) || !empty($hqLeaders['confirmed_leaders']))
    <div class="ch-dash-card" style="margin-top:20px;">
        <div>
            <p class="ch-dash-kicker">HQ Leadership Approval</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Suggested Village Leaders (HQ Confirmation)</h3>
            <p class="ch-dash-meta">Confirming a village leader publishes them as HQ-confirmed on their ward
                campaigner's villages list.</p>
        </div>

        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Leader</th>
                        <th>Ward</th>
                        <th>Assigned Village(s)</th>
                        <th>Status</th>
                        <th>HQ Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hqLeaders['pending_leaders'] as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['full_name'] }}</strong>
                                @if (!empty($row['phone']))
                                    <div style="font-size:12px;color:#6b7280;">{{ $row['phone'] }}</div>
                                @endif
                            </td>
                            <td>{{ $row['ward_name'] }}</td>
                            <td>
                                {{ !empty($row['village_names']) ? implode(', ', $row['village_names']) : '—' }}
                            </td>
                            <td><span class="ch-pill-wait">Pending HQ Confirmation</span></td>
                            <td>
                                <button type="button" wire:click="confirmVillageLeader({{ $row['id'] }})"
                                    class="ch-dash-btn-primary">
                                    ✓ Confirm Leader
                                </button>
                            </td>
                        </tr>
                    @endforeach

                    @foreach ($hqLeaders['confirmed_leaders'] as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['full_name'] }}</strong>
                                @if (!empty($row['phone']))
                                    <div style="font-size:12px;color:#6b7280;">{{ $row['phone'] }}</div>
                                @endif
                            </td>
                            <td>{{ $row['ward_name'] }}</td>
                            <td>
                                {{ !empty($row['village_names']) ? implode(', ', $row['village_names']) : '—' }}
                            </td>
                            <td><span class="ch-pill-ok">HQ Confirmed</span></td>
                            <td><span style="font-size:12px;color:#6b7280;">Confirmed</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@php($hqSuggestions = $this->getHqPendingSuggestions())

@if (!empty($hqSuggestions['campaigners']) || !empty($hqSuggestions['groups']))
    <div class="ch-dash-card" style="margin-top:20px;">
        <div>
            <p class="ch-dash-kicker">HQ Leadership Approval</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Suggested Ward Campaigners &amp; Social Group Leaders</h3>
            <p class="ch-dash-meta">Suggestions from constituency chiefs wait here until HQ confirms or rejects them.</p>
        </div>

        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Ward / Group</th>
                        <th>HQ Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hqSuggestions['campaigners'] as $row)
                        <tr wire:key="sug-c-{{ $row['id'] }}">
                            <td>Ward Campaigner</td>
                            <td>
                                <strong>{{ $row['candidate_name'] }}</strong>
                                @if (!empty($row['phone']))
                                    <div style="font-size:12px;color:#6b7280;">{{ $row['phone'] }}</div>
                                @endif
                            </td>
                            <td>{{ $row['ward_name'] ?? '—' }}</td>
                            <td>
                                <button type="button" wire:click="reviewSuggestion('campaigner', {{ $row['id'] }}, 'confirm')" class="ch-dash-btn-primary">✓ Confirm</button>
                                <button type="button" wire:click="reviewSuggestion('campaigner', {{ $row['id'] }}, 'reject')" wire:confirm="Reject and remove this suggestion?" class="ch-dash-btn-primary" style="background:#b91c1c;">✕ Reject</button>
                            </td>
                        </tr>
                    @endforeach

                    @foreach ($hqSuggestions['groups'] as $row)
                        <tr wire:key="sug-g-{{ $row['id'] }}">
                            <td>Social Group Leader</td>
                            <td>
                                <strong>{{ $row['leader_name'] }}</strong>
                                @if (!empty($row['phone']))
                                    <div style="font-size:12px;color:#6b7280;">{{ $row['phone'] }}</div>
                                @endif
                            </td>
                            <td>{{ $row['group_name'] }}</td>
                            <td>
                                <button type="button" wire:click="reviewSuggestion('group', {{ $row['id'] }}, 'confirm')" class="ch-dash-btn-primary">✓ Confirm</button>
                                <button type="button" wire:click="reviewSuggestion('group', {{ $row['id'] }}, 'reject')" wire:confirm="Reject and remove this group leader?" class="ch-dash-btn-primary" style="background:#b91c1c;">✕ Reject</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
