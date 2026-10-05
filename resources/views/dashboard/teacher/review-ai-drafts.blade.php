<x-layouts.dashboard role="teacher" title="Review AI Drafts | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface">Review Queue</h1>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">Validate and refine AI-generated assessment items for {{ $topic->course->name ?? 'this module' }}.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-on-surface-variant font-label-sm text-label-sm">{{ $pendingCount }} Items Pending</span>
            <x-ui.button variant="ghost" size="md" :href="route('topics.show', $topic)">
                <span class="material-symbols-outlined">arrow_back</span>
                Back to Topic
            </x-ui.button>
        </div>
    </div>

    @if (session('status'))
        <x-ui.card variant="default" padding="md" class="mb-6 border-primary/30 bg-primary-container/10">
            <p class="font-body-md text-body-md text-on-surface">{{ session('status') }}</p>
        </x-ui.card>
    @endif

    {{-- Draft Cards --}}
    <div class="space-y-6">
        @forelse ($drafts as $draft)
            @php
                $payload = $draft->generated_payload ?? [];
                $type = $payload['type'] ?? 'short_answer';
                $statusColor = match ($draft->review_status) {
                    'approved' => ['bg' => 'bg-secondary/10', 'text' => 'text-secondary', 'border' => 'border-secondary/20'],
                    'rejected' => ['bg' => 'bg-error/10', 'text' => 'text-error', 'border' => 'border-error/20'],
                    default => ['bg' => 'bg-tertiary/10', 'text' => 'text-tertiary', 'border' => 'border-tertiary/20'],
                };
                $statusLabel = match ($draft->review_status) {
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    default => 'Pending',
                };
            @endphp
            <x-ui.card variant="default" padding="lg">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <span class="px-3 py-1 rounded-full text-label-sm font-bold border {{ $statusColor['bg'] }} {{ $statusColor['text'] }} {{ $statusColor['border'] }}">
                            {{ $statusLabel }}
                        </span>
                        <span class="text-on-surface-variant font-label-sm text-label-sm">
                            {{ $topic->course->name ?? 'Topic' }}
                        </span>
                    </div>
                    <div class="text-right">
                        <p class="font-label-sm text-label-sm text-on-surface-variant">{{ $draft->created_at->diffForHumans() }}</p>
                        @if ($draft->reviewer)
                            <p class="font-label-sm text-label-sm text-on-surface-variant opacity-60">by {{ $draft->reviewer->name }}</p>
                        @endif
                    </div>
                </div>

                <h3 class="font-headline-sm text-headline-sm mb-4">{{ $payload['prompt'] ?? 'Untitled Question' }}</h3>

                @if (!empty($payload['options']))
                    <div class="space-y-2 mb-6">
                        @foreach ($payload['options'] as $key => $text)
                            <div class="flex items-center gap-3 p-3 rounded-lg border {{ ($payload['correct_option'] ?? '') === (string) $key ? 'bg-secondary/10 border-secondary/20' : 'border-outline-variant/10' }}">
                                <div class="w-5 h-5 rounded-full border-2 {{ ($payload['correct_option'] ?? '') === (string) $key ? 'border-secondary bg-secondary' : 'border-outline' }} flex items-center justify-center">
                                    @if (($payload['correct_option'] ?? '') === (string) $key)
                                        <div class="w-2.5 h-2.5 bg-white rounded-full"></div>
                                    @endif
                                </div>
                                <span class="font-body-sm text-body-sm">{{ $text }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (!empty($payload['model_answer']))
                    <div class="bg-surface-container-low rounded-lg p-4 mb-6 border border-outline-variant/5">
                        <p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider mb-2">Model Answer</p>
                        <p class="font-body-sm text-body-sm text-on-surface">{{ $payload['model_answer'] }}</p>
                    </div>
                @endif

                @if ($draft->review_status === 'pending')
                    <div class="mt-auto flex gap-3">
                        <form method="POST" action="{{ route('topics.ai-questions.reject', [$topic, $draft]) }}" class="contents">
                            @csrf
                            <input type="hidden" name="draft_id" value="{{ $draft->id }}">
                            <div class="flex-1">
                                <x-ui.textarea
                                    name="reason"
                                    label=""
                                    value=""
                                    placeholder="Rejection reason (required)"
                                    rows="2"
                                    required
                                />
                            </div>
                            <x-ui.button variant="danger" size="md" type="submit" class="self-end">
                                Reject
                            </x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('topics.ai-questions.approve', [$topic, $draft]) }}" class="contents">
                            @csrf
                            <input type="hidden" name="draft_id" value="{{ $draft->id }}">
                            <x-ui.button variant="primary" size="md" type="submit" class="self-end">
                                Approve
                            </x-ui.button>
                        </form>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card variant="default" padding="lg">
                <div class="flex flex-col items-center justify-center py-20 text-center">
                    <span class="material-symbols-outlined text-outline text-[64px] mb-6">checklist</span>
                    <h3 class="font-headline-md text-headline-md mb-2">All caught up!</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant max-w-sm">No pending AI-generated questions for this topic.</p>
                </div>
            </x-ui.card>
        @endforelse
    </div>

</x-layouts.dashboard>
