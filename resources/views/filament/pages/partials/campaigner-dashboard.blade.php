@php($dash = $this->getCampaignerDashboardData())

<div style="display:flex;flex-direction:column;gap:20px;">
    <div class="ch-dash-card">
        <div>
            <p class="ch-dash-kicker">{{ $dash['area_kicker'] }}</p>
            <h2 class="ch-dash-heading">{{ $dash['welcome_heading'] }}</h2>
            <p class="ch-dash-meta">{{ $dash['welcome_message'] }}</p>
        </div>
    </div>

    <div class="ch-camp-grid" style="margin-top:0;">
        @foreach ($dash['cards'] as $card)
            <div class="ch-camp-item">
                <div>
                    <div
                        style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                        <h3 class="ch-camp-title" style="margin:0;">{{ $card['title'] }}</h3>
                        <div style="display:flex;gap:6px;align-items:center;">
                            @if (isset($card['pending_count']))
                                <span class="ch-badge-pending">{{ $card['pending_count'] }}
                                    {{ $card['pending_label'] ?? 'unsettled' }}</span>
                            @endif
                            @if (($card['entry_type'] ?? 'read_only') === 'data_entry')
                                <span class="ch-badge-entry">Data Entry</span>
                            @else
                                <span class="ch-badge-readonly">Read Only</span>
                            @endif
                        </div>
                    </div>
                    <p class="ch-camp-desc">{{ $card['description'] }}</p>
                </div>
                <div class="ch-dash-actions">
                    <a href="{{ $card['url'] }}" class="ch-dash-btn-primary">
                        {{ ($card['entry_type'] ?? 'read_only') === 'data_entry' ? 'Open / Enter' : 'View Only' }}
                    </a>
                    @if (!empty($card['create_url']))
                        <a href="{{ $card['create_url'] }}" class="ch-dash-btn-secondary">
                            + New {{ $card['title'] }}
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Villages Widget with Registered Villages & New Village Tab --}}
    <div id="ch-villages-panel" class="ch-dash-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
            <div>
                <p class="ch-dash-kicker">Ward Villages & Leadership</p>
                <h3 class="ch-camp-title" style="margin-top:4px;">Villages in {{ $dash['area_kicker'] }}</h3>
            </div>
            <span class="ch-badge-entry">Data Entry</span>
        </div>

        <div class="ch-tabs">
            <button type="button" wire:click="setVillageTab('registered')"
                class="ch-tab-btn {{ $this->villageTab === 'registered' ? 'ch-tab-active' : '' }}">
                Registered Villages ({{ count($dash['villages']) }})
            </button>

            @if ($dash['is_chief_ward_campaigner'])
                <button type="button" wire:click="setVillageTab('new')"
                    class="ch-tab-btn {{ $this->villageTab === 'new' ? 'ch-tab-active' : '' }}">
                    + New Village
                </button>
            @endif
        </div>

        @if ($this->villageTab === 'new' && $dash['is_chief_ward_campaigner'])
            <div class="ch-form-grid ch-form-grid-2">
                <div>
                    <label class="ch-label">Village Name *</label>
                    <input type="text" wire:model="newVillageName" class="ch-input" placeholder="e.g., Kiuu Village">
                </div>
                <div>
                    <label class="ch-label">Associated Polling Station</label>
                    <select wire:model="newVillagePollingStationId" class="ch-input">
                        <option value="">Select Polling Station (Optional)</option>
                        @foreach ($dash['ward_polling_station_options'] as $psId => $psName)
                            <option value="{{ $psId }}">{{ $psName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ch-label">Suggested Village Leader Name</label>
                    <input type="text" wire:model="suggestedLeaderName" class="ch-input"
                        placeholder="Full name (confirmed by HQ)">
                </div>
                <div>
                    <label class="ch-label">Suggested Leader Phone</label>
                    <input type="text" wire:model="suggestedLeaderPhone" class="ch-input" placeholder="e.g., 0712345678">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label class="ch-label">Also Assign Suggested Leader to Additional Villages (One leader can lead
                        multiple villages)</label>
                    <select wire:model="suggestedLeaderVillageIds" multiple class="ch-input" style="min-height:84px;">
                        @foreach ($dash['ward_village_options'] as $vId => $vName)
                            <option value="{{ $vId }}">{{ $vName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="ch-dash-actions">
                <button type="button" wire:click="registerVillageAndLeader" class="ch-dash-btn-primary">
                    Save Village & Suggest Leader
                </button>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="ch-table">
                    <thead>
                        <tr>
                            <th>Village</th>
                            <th>Confirmed Village Leader(s)</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dash['villages'] as $village)
                            <tr>
                                <td><strong>{{ $village['name'] }}</strong></td>
                                <td>
                                    @if (!empty($village['confirmed_leaders']))
                                        @foreach ($village['confirmed_leaders'] as $leader)
                                            <div>
                                                {{ $leader['name'] }}
                                                @if (!empty($leader['phone']))
                                                    ({{ $leader['phone'] }})
                                                @endif
                                            </div>
                                        @endforeach
                                    @else
                                        <span style="color:#6b7280;">No HQ-confirmed leader yet</span>
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($village['confirmed_leaders']))
                                        <span class="ch-pill-ok">HQ Confirmed</span>
                                    @else
                                        <span class="ch-pill-wait">Pending HQ Confirmation</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;color:#6b7280;">No villages registered in this ward
                                    yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Ward Social Group Leaders Widget --}}
    <div id="ch-social-groups-panel" class="ch-dash-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
            <div>
                <p class="ch-dash-kicker">Ward Social Groups</p>
                <h3 class="ch-camp-title" style="margin-top:4px;">BodaBoda, Women, Clan & Church Leaders</h3>
            </div>
            <span class="ch-badge-entry">Data Entry</span>
        </div>

        @if ($dash['is_chief_ward_campaigner'])
            <div class="ch-form-grid ch-form-grid-2">
                <div>
                    <label class="ch-label">Group Category</label>
                    <select wire:model="groupCategory" class="ch-input">
                        @foreach ($dash['social_group_categories'] as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ch-label">Associated Polling Station</label>
                    <select wire:model="groupPollingStationId" class="ch-input">
                        <option value="">Select Polling Station (Optional)</option>
                        @foreach ($dash['ward_polling_station_options'] as $psId => $psName)
                            <option value="{{ $psId }}">{{ $psName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ch-label">Group / Clan / Church Name *</label>
                    <input type="text" wire:model="groupName" class="ch-input"
                        placeholder="e.g., Kiuu Stage BodaBoda / St. Peter's">
                </div>
                <div>
                    <label class="ch-label">Chairman / Leader Name *</label>
                    <input type="text" wire:model="groupLeaderName" class="ch-input" placeholder="Full name">
                </div>
                <div>
                    <label class="ch-label">Number of Members in Group</label>
                    <input type="number" min="0" wire:model="groupMembersCount" class="ch-input" placeholder="e.g., 120">
                </div>
                <div>
                    <label class="ch-label">Leader Phone & Title</label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" wire:model="groupLeaderPhone" class="ch-input" placeholder="Phone">
                        <input type="text" wire:model="groupLeaderRole" class="ch-input" placeholder="Chairman">
                    </div>
                </div>
            </div>

            <div class="ch-dash-actions">
                <button type="button" wire:click="registerSocialGroupLeader" class="ch-dash-btn-primary">
                    Save Social Group Leader
                </button>
            </div>
        @endif

        @if (!empty($dash['social_group_leaders']))
            <div style="overflow-x:auto;">
                <table class="ch-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Group Name</th>
                            <th>Leader</th>
                            <th>Members</th>
                            <th>Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dash['social_group_leaders'] as $sg)
                            <tr>
                                <td>{{ $sg['category_label'] }}</td>
                                <td><strong>{{ $sg['group_name'] }}</strong></td>
                                <td>{{ $sg['leader_name'] }} ({{ $sg['leader_role'] }})</td>
                                <td>{{ $sg['members_count'] !== null ? number_format((int) $sg['members_count']) : '—' }}</td>
                                <td>{{ $sg['leader_phone'] ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Ward Polling Stations List (Read-Only, Ward-Scoped Only) --}}
    <div id="ch-polling-stations-panel" class="ch-dash-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
            <div>
                <p class="ch-dash-kicker">Ward Polling Stations</p>
                <h3 class="ch-camp-title" style="margin-top:4px;">Polling Stations in {{ $dash['area_kicker'] }}
                </h3>
                <p class="ch-dash-meta">Showing polling stations within your ward only.</p>
            </div>
            <span class="ch-badge-readonly">Read Only</span>
        </div>

        <div style="overflow-x:auto;">
            <table class="ch-table">
                <thead>
                    <tr>
                        <th>Polling Station Name</th>
                        <th>IEBC Code</th>
                        <th>Total Registered Voters</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dash['polling_stations'] as $station)
                        <tr>
                            <td><strong>{{ $station['name'] }}</strong></td>
                            <td>{{ filled($station['iebc_code']) ? $station['iebc_code'] : '—' }}</td>
                            <td>{{ filled($station['registered_voters']) ? number_format((int) $station['registered_voters']) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align:center;color:#6b7280;">No polling stations linked to this
                                ward.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>