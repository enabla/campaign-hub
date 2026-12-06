<?php

namespace App\Livewire;

use App\Models\SocialEvent;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class UrgentEventsEnvelope extends Component
{
    public bool $open = false;

    public function getCanViewProperty(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isExecutive();
    }

    public function getUrgentCountProperty(): int
    {
        if (! $this->canView) {
            return 0;
        }

        return SocialEvent::query()
            ->urgentForEnvelope()
            ->count();
    }

    /**
     * @return Collection<int, SocialEvent>
     */
    public function getUrgentEventsProperty(): Collection
    {
        if (! $this->canView || ! $this->open) {
            return new Collection();
        }

        return SocialEvent::query()
            ->urgentForEnvelope()
            ->with(['ward', 'village', 'reportedBy'])
            ->orderByRaw("CASE urgency WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'moderate' THEN 3 ELSE 4 END")
            ->orderBy('event_date')
            ->limit(15)
            ->get();
    }

    public function toggleOpen(): void
    {
        if (! $this->canView) {
            return;
        }

        $this->open = ! $this->open;
    }

    #[On('social-event-updated')]
    public function refreshEnvelope(): void
    {
        // Computed properties re-evaluate automatically on Livewire updates.
    }

    public function resolveEvent(int $eventId): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->isExecutive()) {
            return;
        }

        $event = SocialEvent::query()
            ->whereKey($eventId)
            ->where('is_resolved', false)
            ->first();

        if (! $event) {
            return;
        }

        $event->markResolved($user);
        $this->dispatch('social-event-updated');
    }

    public function render(): View
    {
        return view('livewire.urgent-events-envelope');
    }
}