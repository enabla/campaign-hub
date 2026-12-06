<?php

use App\Models\CampaignMeeting;
use App\Models\CitizenView;
use App\Models\MeetingActionItem;
use App\Models\SocialEvent;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Services\AI\LlmClient;
use App\Services\AI\SpeechBriefGeneratorService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

function step7dWard(): Ward
{
    return Ward::create(['name' => 'D Ward '.uniqid(), 'sort_order' => 1]);
}

function step7dEvent(Ward $ward, array $over = []): SocialEvent
{
    return SocialEvent::forceCreate(array_merge([
        'ward_id' => $ward->id, 'event_type' => 'burial', 'title' => 'Event', 'event_date' => now()->addDay(),
        'urgency' => 'low', 'expected_attendance' => 'moderate', 'candidate_action' => 'monitor',
    ], $over));
}

it('F13: resolved_at and resolved_by follow the resolved switch', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $event = step7dEvent(step7dWard());

    $event->update(['is_resolved' => true]);
    expect($event->fresh()->resolved_at)->not->toBeNull()
        ->and($event->fresh()->resolved_by)->toBe($user->id);

    $event->update(['is_resolved' => false]);
    expect($event->fresh()->resolved_at)->toBeNull()->and($event->fresh()->resolved_by)->toBeNull();
});

it('F14: raising urgency or switching on VIP alerts HQ once each', function () {
    Notification::fake();
    User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $event = step7dEvent(step7dWard());
    Notification::assertNothingSent();

    $event->update(['urgency' => 'high']);
    Notification::assertSentTimes(\App\Notifications\UrgentSocialEventNotification::class, 1);

    $event->update(['notes' => 'unrelated change']);
    Notification::assertSentTimes(\App\Notifications\UrgentSocialEventNotification::class, 1);

    $event->update(['is_vip_or_high_impact' => true]);
    Notification::assertSentTimes(\App\Notifications\UrgentSocialEventNotification::class, 2);
});

it('F15: the nightly job marks late unfinished items overdue', function () {
    $ward = step7dWard();
    $meeting = CampaignMeeting::forceCreate([
        'ward_id' => $ward->id, 'meeting_type' => 'baraza', 'title' => 'M', 'meeting_date' => now(),
    ]);
    $late = MeetingActionItem::forceCreate(['campaign_meeting_id' => $meeting->id, 'ward_id' => $ward->id, 'task_title' => 'Late', 'due_date' => now()->subDays(2)->toDateString(), 'status' => 'pending']);
    $done = MeetingActionItem::forceCreate(['campaign_meeting_id' => $meeting->id, 'ward_id' => $ward->id, 'task_title' => 'Done', 'due_date' => now()->subDays(2)->toDateString(), 'status' => 'done']);
    $future = MeetingActionItem::forceCreate(['campaign_meeting_id' => $meeting->id, 'ward_id' => $ward->id, 'task_title' => 'Future', 'due_date' => now()->addDays(2)->toDateString(), 'status' => 'pending']);

    $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
        ->first(fn ($e) => $e->description === 'mark-overdue-action-items');
    expect($event)->not->toBeNull();
    $event->run(app());

    expect($late->fresh()->status)->toBe('overdue')
        ->and($done->fresh()->status)->toBe('done')
        ->and($future->fresh()->status)->toBe('pending');
});

it('F16: an empty sort order saves as 0', function () {
    $ward = Ward::create(['name' => 'Sort Ward', 'sort_order' => null]);
    expect((int) $ward->fresh()->sort_order)->toBe(0);

    $village = Village::create(['ward_id' => $ward->id, 'name' => 'V', 'slug' => 'v-sort', 'sort_order' => '']);
    expect((int) $village->fresh()->sort_order)->toBe(0);
});

it('K5: a network time-out surfaces as a handled exception after trying fallbacks', function () {
    config(['services.openai.key' => 'test', 'services.openai.base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai']);
    Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timed out'));

    expect(fn () => (new LlmClient())->chat([['role' => 'user', 'content' => 'hi']]))
        ->toThrow(RuntimeException::class);
});

it('K8/K9: Kiswahili briefs keep English empty and archived issues are left out', function () {
    $ward = step7dWard();
    CitizenView::forceCreate(['ward_id' => $ward->id, 'message' => 'Active water problem here', 'status' => 'new', 'raw_custom_topic' => 'Water', 'sentiment' => 'concern', 'consent_given' => true]);
    CitizenView::forceCreate(['ward_id' => $ward->id, 'message' => 'Archived road problem here', 'status' => 'archived', 'raw_custom_topic' => 'Roads', 'sentiment' => 'concern', 'consent_given' => true]);

    $fake = new class extends LlmClient {
        public string $prompt = '';
        public function chat(array $messages, float $temperature = 0.3): string
        {
            $this->prompt = $messages[1]['content'];

            return 'Hotuba ya mfano';
        }
    };

    $author = User::factory()->create();
    $brief = (new SpeechBriefGeneratorService($fake))->generate(['ward_id' => $ward->id, 'language' => 'sw'], $author);

    expect($fake->prompt)->toContain('Active water problem')->not->toContain('Archived road problem')
        ->and($brief->generated_speech)->toBe('')
        ->and($brief->generated_speech_sw)->toBe('Hotuba ya mfano');
});
