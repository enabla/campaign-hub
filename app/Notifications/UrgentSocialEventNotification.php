<?php

namespace App\Notifications;

use App\Models\SocialEvent;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class UrgentSocialEventNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly SocialEvent $event) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $typeLabel = SocialEvent::EVENT_TYPES[$this->event->event_type] ?? ucfirst((string) $this->event->event_type);
        $location = collect([
            $this->event->village?->name,
            $this->event->ward?->name,
        ])->filter()->implode(', ');

        $body = trim(implode(' • ', array_filter([
            $typeLabel,
            $location ?: null,
            $this->event->event_date?->format('M d, Y H:i'),
        ])));

        return FilamentNotification::make()
            ->title(strtoupper($this->event->urgency) . " Event: {$this->event->title}")
            ->body($body)
            ->warning()
            ->getDatabaseMessage();
    }
}