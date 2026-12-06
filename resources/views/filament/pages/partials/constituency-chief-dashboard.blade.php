@php($cData = $this->getConstituencyChiefData())

<div style="display:flex;flex-direction:column;gap:20px;">
    <div class="ch-dash-card ch-dash-card-row">
        <div>
            <p class="ch-dash-kicker">{{ $cData['constituency_label'] }} Leadership</p>
            <h2 class="ch-dash-heading">Welcome, {{ $cData['chief_name'] }}</h2>
            <p class="ch-dash-meta">Oversee wards, villages, ward & village leaders, ward campaigner suggestions, and
                constituency social groups.</p>
        </div>
        <div class="ch-dash-actions">
            <a href="{{ $cData['citizen_views_url'] }}" class="ch-dash-btn-secondary">
                Citizen Views <span class="ch-badge-pending"
                    style="margin-left:6px;">{{ $cData['unsettled_citizen_views'] }} unsettled</span>
            </a>
            <a href="{{ $cData['social_events_url'] }}" class="ch-dash-btn-secondary">
                Social Events <span class="ch-badge-pending"
                    style="margin-left:6px;">{{ $cData['unsettled_social_events'] }} unsettled</span>
            </a>
        </div>
    </div>

    @if (!empty($cData['detail']))
        <div class="ch-dash-card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                <div>
                    <p class="ch-dash-kicker">Area Detail View</p>
                    <h3 class="ch-camp-title" style="margin-top:4px;">{{ $cData['detail']['title'] }}</h3>
                    <p class="ch-dash-meta">{{ $cData['detail']['subtitle'] }}</p>
                </div>
                <button type="button" wire:click="clearInspection" class="ch-dash-btn-secondary">Close Detail</button>
            </div>

            <div class="ch-form-grid ch-form-grid-2">
                <div>
                    <h4 class="ch-camp-title" style="font-size:14px;">Leaders</h4>
                    @forelse ($cData['detail']['leaders'] as $ld)
                        <div style="font-size:13px;margin-bottom:4px;"><strong>{{ $ld['name'] }}</strong> ({{ $ld['role'] }})
                        </div>
                    @empty
                        <p class="ch-dash-meta">No leaders listed.</p>
                    @endforelse
                </div>
                <div>
                    <h4 class="ch-camp-title" style="font-size:14px;">Recent Citizen Views & Social Events</h4>
                    @foreach ($cData['detail']['citizen_views'] as $cv)
                        <div style="font-size:13px;margin-bottom:4px;">View:
                            {{ \Illuminate\Support\Str::limit($cv['message'], 70) }} <span
                                class="ch-pill-wait">{{ $cv['status'] }}</span></div>
                    @endforeach
                    @foreach ($cData['detail']['social_events'] as $ev)
                        <div style="font-size:13px;margin-bottom:4px;">Event: {{ $ev['title'] }} <span
                                class="{{ $ev['is_resolved'] ? 'ch-pill-ok' : 'ch-pill-wait' }}">{{ $ev['is_resolved'] ? 'Resolved' : 'Unsettled' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Wards & Ward Leaders Table --}}
    <div class="ch-dash-card">
        <div>
            <p class="ch-dash-kicker">Constituency Wards</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Wards & Campaign Leaders in
                {{ $cData['constituency_label'] }}</h3>
        </div>
        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Ward</th>
                        <th>Ward Campaigners & Leaders</th>
                        <th>Villages</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cData['wards'] as $w)
                        <tr>
                            <td>
                                <button type="button" wire:click="inspectWard({{ $w['id'] }})" class="ch-link-btn">
                                    {{ $w['name'] }}
                                </button>
                            </td>
                            <td>
                                @if (!empty($w['leaders']))
                                    @foreach ($w['leaders'] as $l)
                                        <div>{{ $l['name'] }} @if($l['is_chief']) <span class="ch-pill-ok">Chief Ward</span> @endif
                                        </div>
                                    @endforeach
                                @else
                                    <span style="color:#6b7280;">No ward campaigners assigned yet</span>
                                @endif
                            </td>
                            <td>{{ $w['villages_count'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align:center;color:#6b7280;">No wards found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Ward Leaders List Table --}}
    <div class="ch-dash-card">
        <div>
            <p class="ch-dash-kicker">Ward Leadership Directory</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Ward Leaders in {{ $cData['constituency_label'] }}</h3>
        </div>
        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Leader</th>
                        <th>Ward</th>
                        <th>Role</th>
                        <th>Phone</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cData['ward_leaders'] as $wl)
                        <tr>
                            <td><strong>{{ $wl['leader_name'] }}</strong></td>
                            <td>
                                <button type="button" wire:click="inspectWard({{ $wl['ward_id'] }})" class="ch-link-btn">
                                    {{ $wl['ward_name'] }}
                                </button>
                            </td>
                            <td>
                                {{ $wl['role'] }}
                                @if ($wl['is_chief'])
                                    <span class="ch-pill-ok">Chief Ward</span>
                                @endif
                            </td>
                            <td>{{ $wl['phone'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;color:#6b7280;">No ward leaders recorded in this
                                constituency yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Village Leaders List Table --}}
    <div class="ch-dash-card">
        <div>
            <p class="ch-dash-kicker">Village Leadership Directory</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Village Leaders in {{ $cData['constituency_label'] }}</h3>
        </div>
        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Leader</th>
                        <th>Ward</th>
                        <th>Assigned Village(s)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cData['village_leaders'] as $vl)
                        <tr>
                            <td>
                                <strong>{{ $vl['full_name'] }}</strong>
                                @if (!empty($vl['phone']))
                                    <div style="font-size:12px;color:#6b7280;">{{ $vl['phone'] }}</div>
                                @endif
                            </td>
                            <td>
                                <button type="button" wire:click="inspectWard({{ $vl['ward_id'] }})" class="ch-link-btn">
                                    {{ $vl['ward_name'] }}
                                </button>
                            </td>
                            <td>
                                {{ !empty($vl['village_names']) ? implode(', ', $vl['village_names']) : '—' }}
                            </td>
                            <td>
                                @if ($vl['is_hq_confirmed'])
                                    <span class="ch-pill-ok">HQ Confirmed</span>
                                @else
                                    <span class="ch-pill-wait">Pending HQ Confirmation</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;color:#6b7280;">No village leaders recorded in this
                                constituency yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Villages Grouped into Wards with Ward Filter & Pagination --}}
    <div class="ch-dash-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div>
                <p class="ch-dash-kicker">Constituency Villages</p>
                <h3 class="ch-camp-title" style="margin-top:4px;">Villages Grouped by Ward
                    ({{ $cData['village_total_count'] }})</h3>
            </div>
            <div style="min-width:220px;">
                <label class="ch-label">Filter by Ward</label>
                <select wire:change="setVillageWardFilter($event.target.value)" class="ch-input">
                    <option value="">All Wards in Constituency</option>
                    @foreach ($cData['ward_filter_options'] as $wId => $wName)
                        <option value="{{ $wId }}" {{ (int) $this->villageWardFilter === (int) $wId ? 'selected' : '' }}>
                            {{ $wName }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Ward</th>
                        <th>Village</th>
                        <th>Confirmed Village Leader(s)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cData['villages'] as $v)
                        <tr>
                            <td>
                                <button type="button" wire:click="inspectWard({{ $v['ward_id'] }})" class="ch-link-btn">
                                    {{ $v['ward_name'] }}
                                </button>
                            </td>
                            <td>
                                <button type="button" wire:click="inspectVillage({{ $v['id'] }})" class="ch-link-btn">
                                    {{ $v['name'] }}
                                </button>
                            </td>
                            <td>
                                @if (!empty($v['confirmed_leaders']))
                                    @foreach ($v['confirmed_leaders'] as $ld)
                                        <div>{{ $ld['name'] }} @if(!empty($ld['phone'])) ({{ $ld['phone'] }}) @endif</div>
                                    @endforeach
                                @else
                                    <span style="color:#6b7280;">No HQ-confirmed leader yet</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align:center;color:#6b7280;">No villages match this filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cData['village_total_pages'] > 1)
            <div class="ch-dash-actions" style="justify-content:space-between;">
                <span class="ch-dash-meta">Page {{ $cData['village_page'] }} of {{ $cData['village_total_pages'] }}</span>
                <div class="ch-dash-actions">
                    <button type="button" wire:click="setVillagePage({{ $cData['village_page'] - 1 }})"
                        class="ch-dash-btn-secondary" {{ $cData['village_page'] <= 1 ? 'disabled' : '' }}>
                        Previous
                    </button>
                    <button type="button" wire:click="setVillagePage({{ $cData['village_page'] + 1 }})"
                        class="ch-dash-btn-secondary" {{ $cData['village_page'] >= $cData['village_total_pages'] ? 'disabled' : '' }}>
                        Next
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{-- Suggest Ward Campaigners --}}
    <div class="ch-dash-card">
        <div>
            <p class="ch-dash-kicker">Ward Campaigner Suggestions</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Suggest Campaign Leaders for Wards</h3>
        </div>
        <div class="ch-form-grid ch-form-grid-2">
            <div>
                <label class="ch-label">Ward *</label>
                <select wire:model="suggestedCampaignerWardId" class="ch-input">
                    <option value="">Select Ward</option>
                    @foreach ($cData['ward_filter_options'] as $wId => $wName)
                        <option value="{{ $wId }}">{{ $wName }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ch-label">Suggested Campaigner Name *</label>
                <input type="text" wire:model="suggestedCampaignerName" class="ch-input" placeholder="Full name">
            </div>
            <div>
                <label class="ch-label">Phone Number</label>
                <input type="text" wire:model="suggestedCampaignerPhone" class="ch-input"
                    placeholder="e.g., 0712345678">
            </div>
        </div>
        <div class="ch-dash-actions">
            <button type="button" wire:click="suggestWardCampaigner" class="ch-dash-btn-primary">
                Submit Ward Campaigner Suggestion
            </button>
        </div>
    </div>

    {{-- Constituency Social Group Leaders Form (with Number of Members) --}}
    <div class="ch-dash-card">
        <div>
            <p class="ch-dash-kicker">Constituency Social Groups</p>
            <h3 class="ch-camp-title" style="margin-top:4px;">Register Constituency Social Group Leader</h3>
        </div>
        <div class="ch-form-grid ch-form-grid-2">
            <div>
                <label class="ch-label">Group Category</label>
                <select wire:model="constGroupCategory" class="ch-input">
                    @foreach ($cData['social_group_categories'] as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ch-label">Group / Association Name *</label>
                <input type="text" wire:model="constGroupName" class="ch-input"
                    placeholder="e.g., Constituency BodaBoda Union">
            </div>
            <div>
                <label class="ch-label">Chairman / Leader Name *</label>
                <input type="text" wire:model="constGroupLeaderName" class="ch-input" placeholder="Full name">
            </div>
            <div>
                <label class="ch-label">Number of Members in Group</label>
                <input type="number" min="0" wire:model="constGroupMembersCount" class="ch-input"
                    placeholder="e.g., 250">
            </div>
            <div>
                <label class="ch-label">Leader Phone & Title</label>
                <div style="display:flex;gap:8px;">
                    <input type="text" wire:model="constGroupLeaderPhone" class="ch-input" placeholder="Phone">
                    <input type="text" wire:model="constGroupLeaderRole" class="ch-input" placeholder="Chairman">
                </div>
            </div>
        </div>
        <div class="ch-dash-actions">
            <button type="button" wire:click="registerConstituencyGroupLeader" class="ch-dash-btn-primary">
                Save Constituency Group Leader
            </button>
        </div>

        @if (!empty($cData['constituency_group_leaders']))
            <div style="overflow-x:auto;">
                <table class="ch-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Group Name</th>
                            <th>Leader</th>
                            <th>Members</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cData['constituency_group_leaders'] as $cg)
                            <tr>
                                <td>{{ $cg['category_label'] }}</td>
                                <td><strong>{{ $cg['group_name'] }}</strong></td>
                                <td>{{ $cg['leader_name'] }} ({{ $cg['leader_role'] }})</td>
                                <td>{{ $cg['members_count'] !== null ? number_format((int) $cg['members_count']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Constituency Polling Stations List (Read-Only) --}}
    <div id="ch-constituency-polling-stations-panel" class="ch-dash-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
            <div>
                <p class="ch-dash-kicker">Constituency Polling Stations</p>
                <h3 class="ch-camp-title" style="margin-top:4px;">Polling Stations in {{ $cData['constituency_label'] }}
                </h3>
                <p class="ch-dash-meta">Showing polling stations across {{ $cData['constituency_label'] }}.</p>
            </div>
            <span class="ch-badge-readonly">Read Only</span>
        </div>

        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Polling Station Name</th>
                        <th>Ward</th>
                        <th>IEBC Code</th>
                        <th>Total Registered Voters</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cData['polling_stations'] as $station)
                        <tr>
                            <td><strong>{{ $station['name'] }}</strong></td>
                            <td>{{ $station['ward_name'] }}</td>
                            <td>{{ filled($station['iebc_code']) ? $station['iebc_code'] : '—' }}</td>
                            <td>{{ filled($station['registered_voters']) ? number_format((int) $station['registered_voters']) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;color:#6b7280;">No polling stations linked to this
                                constituency.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>