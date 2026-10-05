<x-layouts.app role="teacher" title="Notifications | Nocturnal Scholar">

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
        <div>
            <h1 class="font-headline-lg text-headline-lg md:text-headline-lg text-on-surface mb-2">Notifications
            </h1>
            <p class="font-body-md text-body-md text-on-surface-variant">Stay updated with your latest academic
                activities and AI insights.</p>
        </div>
        <div class="flex gap-3">
            <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="contents">
                @csrf
                <button type="submit"
                    class="flex items-center gap-2 px-4 py-2 rounded-lg bg-surface-container-high border border-outline-variant/20 text-label-md font-label-md hover:bg-surface-variant/30 transition-all active:scale-95">
                    <span class="material-symbols-outlined text-[18px]">done_all</span>
                    Mark all as read
                </button>
            </form>
        </div>
    </div>

    <!-- Notification Feed -->
    <div class="space-y-4">
        @forelse ($notifications as $notification)
            @php
                $type = class_basename($notification->type);
                $icon = match ($type) {
                    'GradesReleasedNotification' => 'grade',
                    'AiDraftsReadyNotification' => 'auto_awesome',
                    'SubmissionReceivedNotification' => 'assignment',
                    default => 'notifications',
                };
                $iconColor = match ($type) {
                    'GradesReleasedNotification' => 'text-secondary',
                    'AiDraftsReadyNotification' => 'text-tertiary',
                    'SubmissionReceivedNotification' => 'text-primary',
                    default => 'text-on-surface-variant',
                };
                $badgeBg = match ($type) {
                    'GradesReleasedNotification' => 'bg-secondary/10 text-secondary border-secondary/20',
                    'AiDraftsReadyNotification' => 'bg-tertiary/10 text-tertiary border-tertiary/20',
                    'SubmissionReceivedNotification' => 'bg-primary/10 text-primary border-primary/20',
                    default => 'bg-surface-container-highest text-on-surface-variant border-outline-variant/20',
                };
                $data = $notification->data ?? [];
                $title = $data['title'] ?? 'Notification';
                $body = $data['body'] ?? '';
                $link = $data['link'] ?? '#';
                $timeAgo = $notification->created_at->diffForHumans();
                $unread = is_null($notification->read_at);
            @endphp
            <a href="{{ $link }}"
                class="notification-card block bg-surface-container-low border border-outline-variant/10 rounded-xl p-5 flex gap-4 group {{ $unread ? 'border-l-4 border-l-primary' : 'opacity-80 hover:opacity-100' }} transition-opacity">
                <div class="flex-shrink-0 w-12 h-12 rounded-full {{ str_contains($iconColor, 'secondary') ? 'bg-secondary/10 border-secondary/20' : (str_contains($iconColor, 'tertiary') ? 'bg-tertiary/10 border-tertiary/20' : 'bg-primary/10 border-primary/20') }} flex items-center justify-center border">
                    <span class="material-symbols-outlined {{ $iconColor }}"
                        style="font-variation-settings: 'FILL' 1;">{{ $icon }}</span>
                </div>
                <div class="flex-grow">
                    <div class="flex justify-between items-start">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">{{ $title }}</h3>
                        <span class="font-label-sm text-label-sm text-on-surface-variant">{{ $timeAgo }}</span>
                    </div>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-1">{{ $body }}</p>
                    <div class="flex items-center gap-4 mt-4">
                        <span class="text-primary font-label-md text-label-md hover:underline decoration-2 underline-offset-4">View Details</span>
                        @if ($unread)
                            <form method="POST" action="{{ route('notifications.mark-read', $notification) }}" class="contents">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-on-surface-variant font-label-md text-label-md hover:text-on-surface transition-colors flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                    Mark as Read
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                @if ($unread)
                    <div class="w-2 h-2 rounded-full bg-primary mt-2"></div>
                @endif
            </a>
        @empty
            <div class="flex flex-col items-center justify-center py-24 text-center">
                <span class="material-symbols-outlined text-outline-variant text-8xl mb-6">notifications_off</span>
                <h2 class="font-headline-md text-headline-md text-on-surface">All caught up!</h2>
                <p class="font-body-md text-body-md text-on-surface-variant mt-2 max-w-xs">You have no new notifications.
                    Enjoy the quiet and focus on your studies.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $notifications->links('vendor.pagination.admin') }}
    </div>
</x-layouts.app>
