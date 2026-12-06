<div>
    @if ($this->canView)
        @php $count = $this->urgentCount; @endphp

        <style>
            .uee-trigger {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 2.5rem;
                height: 2.5rem;
                border-radius: 0.625rem;
                background-color: #047857;
                color: #ffffff;
                border: 1px solid #065f46;
                box-shadow: 0 2px 6px rgba(4, 120, 87, 0.28);
                cursor: pointer;
                transition: background-color 0.15s ease, transform 0.15s ease;
            }

            .uee-trigger:hover {
                background-color: #065f46;
                transform: translateY(-1px);
            }

            .uee-badge {
                position: absolute;
                top: -0.35rem;
                right: -0.35rem;
                min-width: 1.25rem;
                height: 1.25rem;
                padding: 0 0.3rem;
                border-radius: 9999px;
                background-color: #dc2626;
                color: #ffffff;
                font-size: 0.6875rem;
                font-weight: 700;
                line-height: 1.25rem;
                text-align: center;
                border: 2px solid #ffffff;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
            }

            .uee-backdrop {
                position: fixed;
                inset: 0;
                z-index: 9990;
                background-color: rgba(15, 23, 42, 0.45);
                backdrop-filter: blur(2px);
            }

            .uee-drawer {
                position: fixed;
                top: 0;
                right: 0;
                bottom: 0;
                z-index: 9999;
                width: 100%;
                max-width: 28rem;
                background-color: #ffffff;
                color: #1c1917;
                border-left: 1px solid #e7e5e4;
                box-shadow: -10px 0 30px rgba(0, 0, 0, 0.18);
                display: flex;
                flex-direction: column;
                text-align: left;
            }

            .uee-header {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 0.75rem;
                padding: 1.125rem 1.25rem;
                border-bottom: 1px solid #e7e5e4;
                background-color: #f0fdf4;
            }

            .uee-title {
                margin: 0;
                font-size: 1rem;
                font-weight: 700;
                color: #064e3b;
            }

            .uee-subtitle {
                margin: 0.2rem 0 0;
                font-size: 0.75rem;
                color: #4b5563;
            }

            .uee-close {
                border: 1px solid #d6d3d1;
                background-color: #ffffff;
                color: #44403c;
                border-radius: 0.5rem;
                padding: 0.25rem 0.6rem;
                font-size: 0.875rem;
                font-weight: 600;
                cursor: pointer;
            }

            .uee-close:hover {
                background-color: #f5f5f4;
            }

            .uee-body {
                flex: 1;
                overflow-y: auto;
                padding: 1rem 1.25rem;
            }

            .uee-card {
                border: 1px solid #e7e5e4;
                border-left: 4px solid #d97706;
                border-radius: 0.625rem;
                padding: 0.9rem 1rem;
                margin-bottom: 0.85rem;
                background-color: #fafaf9;
            }

            .uee-card.is-critical {
                border-left-color: #dc2626;
                background-color: #fef2f2;
            }

            .uee-tags {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.35rem;
                margin-bottom: 0.5rem;
            }

            .uee-tag {
                display: inline-block;
                padding: 0.15rem 0.5rem;
                border-radius: 9999px;
                font-size: 0.6875rem;
                font-weight: 700;
                letter-spacing: 0.02em;
            }

            .uee-tag-critical {
                background-color: #fee2e2;
                color: #991b1b;
            }

            .uee-tag-high {
                background-color: #fef3c7;
                color: #92400e;
            }

            .uee-tag-type {
                background-color: #e7e5e4;
                color: #292524;
            }

            .uee-tag-vip {
                background-color: #d1fae5;
                color: #065f46;
            }

            .uee-event-title {
                margin: 0 0 0.35rem;
                font-size: 0.9375rem;
                font-weight: 700;
                color: #111827;
            }

            .uee-meta {
                margin: 0 0 0.6rem;
                font-size: 0.78125rem;
                color: #4b5563;
                line-height: 1.45;
            }

            .uee-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.65rem;
                padding-top: 0.6rem;
                border-top: 1px solid #e5e7eb;
            }

            .uee-action-text {
                font-size: 0.75rem;
                font-weight: 600;
                color: #1f2937;
            }

            .uee-resolve-btn {
                background-color: #047857;
                color: #ffffff;
                border: none;
                border-radius: 0.45rem;
                padding: 0.38rem 0.75rem;
                font-size: 0.75rem;
                font-weight: 600;
                cursor: pointer;
                white-space: nowrap;
            }

            .uee-resolve-btn:hover {
                background-color: #065f46;
            }

            .uee-empty {
                text-align: center;
                padding: 2.5rem 1rem;
                font-size: 0.875rem;
                color: #6b7280;
            }
        </style>

        <div style="position: relative; display: inline-block;">
            <button type="button" wire:click="toggleOpen" title="Urgent Social Events (Burials & Harambees)"
                class="uee-trigger">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                    stroke="currentColor" style="width: 1.2rem; height: 1.2rem;">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                </svg>

                @if ($count > 0)
                    <span class="uee-badge">
                        {{ $count > 99 ? '99+' : $count }}
                    </span>
                @endif
            </button>

            @if ($open)
                <div wire:click="$set('open', false)" class="uee-backdrop"></div>

                <aside class="uee-drawer" aria-label="Urgent Social Events Radar">
                    <div class="uee-header">
                        <div>
                            <h3 class="uee-title">Urgent Social Events Radar</h3>
                            <p class="uee-subtitle">Unresolved critical/high urgency &amp; VIP community events</p>
                        </div>
                        <button type="button" wire:click="$set('open', false)" class="uee-close" aria-label="Close panel">
                            ✕
                        </button>
                    </div>

                    <div class="uee-body">
                        @forelse ($this->urgentEvents as $event)
                            @php
                                $isCritical = $event->urgency === 'critical';
                                $typeLabel = \App\Models\SocialEvent::EVENT_TYPES[$event->event_type] ?? ucfirst((string) $event->event_type);
                                $urgencyLabel = \App\Models\SocialEvent::URGENCY_LEVELS[$event->urgency] ?? ucfirst((string) $event->urgency);
                                $actionLabel = \App\Models\SocialEvent::CANDIDATE_ACTIONS[$event->candidate_action] ?? ucfirst((string) $event->candidate_action);
                            @endphp

                            <div class="uee-card {{ $isCritical ? 'is-critical' : '' }}">
                                <div class="uee-tags">
                                    <span class="uee-tag {{ $isCritical ? 'uee-tag-critical' : 'uee-tag-high' }}">
                                        {{ strtoupper($urgencyLabel) }}
                                    </span>
                                    <span class="uee-tag uee-tag-type">
                                        {{ $typeLabel }}
                                    </span>
                                    @if ($event->is_vip_or_high_impact)
                                        <span class="uee-tag uee-tag-vip">
                                            VIP / High Impact
                                        </span>
                                    @endif
                                </div>

                                <h4 class="uee-event-title">{{ $event->title }}</h4>

                                <p class="uee-meta">
                                    <strong>When:</strong> {{ $event->event_date?->format('M d, Y • H:i') }}<br>
                                    <strong>Location:</strong>
                                    {{ $event->ward?->name }}
                                    @if ($event->village)
                                        • {{ $event->village->name }}
                                    @endif
                                    @if ($event->venue)
                                        ({{ $event->venue }})
                                    @endif
                                </p>

                                <div class="uee-footer">
                                    <span class="uee-action-text">
                                        Action: {{ $actionLabel }}
                                        @if ($event->pledge_or_contribution)
                                            — {{ $event->pledge_or_contribution }}
                                        @endif
                                    </span>

                                    <button type="button" wire:click="resolveEvent({{ $event->id }})" class="uee-resolve-btn">
                                        Mark Resolved
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="uee-empty">
                                No unresolved urgent social events right now.
                            </div>
                        @endforelse
                    </div>
                </aside>
            @endif
        </div>
    @endif
</div>