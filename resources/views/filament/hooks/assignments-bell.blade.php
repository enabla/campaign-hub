@php
    $bellUser = \Filament\Facades\Filament::auth()->user();
    $bellCount = 0;
    $bellUrl = null;
    if ($bellUser instanceof \App\Models\User && \Illuminate\Support\Facades\Schema::hasTable('meeting_action_items')
        && \App\Filament\Resources\MeetingActionItemResource::canAccess()) {
        $bellCount = \App\Models\MeetingActionItem::openAssignedTo($bellUser)->count();
        $bellUrl = \App\Filament\Resources\MeetingActionItemResource::getUrl('index', ['tableFilters' => ['mine' => ['isActive' => true]]]);
    }
@endphp
@if ($bellUrl)
    <a href="{{ $bellUrl }}" title="{{ $bellCount }} unresolved assignment(s)" aria-label="My assignments"
        class="relative me-2 inline-flex h-9 w-9 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5">
        <x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-6 w-6" />
        @if ($bellCount > 0)
            <span class="absolute -end-1 -top-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-danger-600 px-1 text-xs font-semibold leading-5 text-white">{{ $bellCount > 99 ? '99+' : $bellCount }}</span>
        @endif
    </a>
@endif
