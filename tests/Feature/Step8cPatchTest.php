<?php

use App\Filament\Resources\MeetingActionItemResource;
use App\Filament\Resources\MeetingActionItemResource\Pages\ListMeetingActionItems;
use App\Models\CampaignMeeting;
use App\Models\MeetingActionItem;
use App\Models\User;
use App\Models\Ward;
use Filament\Facades\Filament;
use Livewire\Livewire;

function step8cSetup(): array
{
    $ward = Ward::create(['name' => 'C Ward', 'sort_order' => 1]);
    $meeting = CampaignMeeting::forceCreate(['ward_id' => $ward->id, 'meeting_type' => 'baraza', 'title' => 'M', 'meeting_date' => now()]);
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $worker = User::factory()->create(['role' => 'village_mobilizer', 'ward_id' => $ward->id, 'is_active' => true]);

    return compact('ward', 'meeting', 'hq', 'worker');
}

function step8cItem(array $d, array $over = []): MeetingActionItem
{
    return MeetingActionItem::forceCreate(array_merge([
        'campaign_meeting_id' => $d['meeting']->id, 'ward_id' => $d['ward']->id,
        'task_title' => 'Visit the chief', 'assigned_to' => $d['worker']->id, 'status' => 'pending',
    ], $over));
}

it('item 3: assigning someone notifies them, and the open count only counts unresolved items for that person', function () {
    $d = step8cSetup();
    $this->actingAs($d['hq']);

    $a = step8cItem($d);
    step8cItem($d, ['task_title' => 'Done already', 'status' => 'done']);
    step8cItem($d, ['task_title' => 'Someone else', 'assigned_to' => $d['hq']->id]);

    expect($d['worker']->notifications()->count())->toBe(1)
        ->and(MeetingActionItem::openAssignedTo($d['worker'])->count())->toBe(1)
        ->and(MeetingActionItem::openAssignedTo($d['worker'])->first()->id)->toBe($a->id);

    $this->actingAs($d['worker']);
    Filament::setCurrentPanel(Filament::getDefaultPanel());
    expect(MeetingActionItemResource::getNavigationBadge())->toBe('1');
});

it('item 3: the assignee submits a report, the item is done and HQ is told', function () {
    $d = step8cSetup();
    $item = step8cItem($d);

    $this->actingAs($d['worker']);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(ListMeetingActionItems::class)
        ->callTableAction('submitReport', $item, ['action_taken' => 'Met the chief and agreed a date', 'issues_raised' => 'Road is impassable'])
        ->assertHasNoTableActionErrors();

    $item->refresh();
    expect($item->status)->toBe('done')
        ->and($item->action_taken)->toBe('Met the chief and agreed a date')
        ->and($item->issues_raised)->toBe('Road is impassable')
        ->and((int) $item->reported_by)->toBe($d['worker']->id)
        ->and($item->reported_at)->not->toBeNull()
        ->and($d['hq']->notifications()->count())->toBe(1);
});

it('item 3: someone else cannot submit a report for an assignment that is not theirs', function () {
    $d = step8cSetup();
    $item = step8cItem($d);
    $stranger = User::factory()->create(['role' => 'village_mobilizer', 'ward_id' => $d['ward']->id, 'is_active' => true]);

    $this->actingAs($stranger);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    // The stranger does not see the item at all, and the permission check refuses them.
    Livewire::test(ListMeetingActionItems::class)->assertCanNotSeeTableRecords([$item]);

    $check = new ReflectionMethod(MeetingActionItemResource::class, 'canMarkDone');
    $check->setAccessible(true);
    expect($check->invoke(null, $item))->toBeFalse()
        ->and($item->fresh()->status)->toBe('pending');
});
