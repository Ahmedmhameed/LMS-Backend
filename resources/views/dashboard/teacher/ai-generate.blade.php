<x-layouts.dashboard role="teacher" title="Generate AI Questions | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8">
        <a href="{{ route('topics.show', $topic) }}" class="text-primary font-label-sm text-label-sm uppercase tracking-wider hover:underline">
            {{ $topic->course->name }}
        </a>
        <h1 class="font-headline-lg text-headline-lg text-on-surface mt-2">Generate Questions with AI</h1>
        <p class="font-body-md text-body-md text-on-surface-variant">Create assessment items from the curriculum in <strong>{{ $topic->title }}</strong>.</p>
    </div>

    <div class="max-w-[800px]">
        <x-ui.card variant="default" padding="lg">
            <form method="POST" action="{{ route('topics.ai.generate', $topic) }}" class="flex flex-col gap-8">
                @csrf

                {{-- Count --}}
                <div class="flex flex-col gap-4">
                    <label class="font-label-md text-label-md text-on-surface-variant uppercase">Number of Questions</label>
                    <div class="relative">
                        <input type="number" name="count" min="1" max="20" value="{{ old('count', 5) }}"
                            class="w-full bg-surface-container border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-primary font-headline-sm text-headline-sm font-bold" />
                        <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-on-surface-variant">format_list_numbered</span>
                    </div>
                    <p class="text-label-sm text-on-surface-variant">Between 1 and 20 questions per generation.</p>
                </div>

                {{-- Question Types --}}
                <div class="flex flex-col gap-4">
                    <label class="font-label-md text-label-md text-on-surface-variant uppercase">Question Types</label>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (\App\Enums\QuestionType::cases() as $type)
                            <label class="flex items-center gap-3 p-4 rounded-xl border border-outline-variant/20 cursor-pointer hover:border-primary/40 transition-colors">
                                <input type="checkbox" name="types[]" value="{{ $type->value }}" {{ in_array($type->value, old('types', ['mcq', 'true_false'])) ? 'checked' : '' }} class="w-5 h-5 rounded accent-primary" />
                                <span class="font-body-md text-on-surface">{{ $type->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('types')
                        <p class="text-status-danger text-body-sm">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Difficulty --}}
                <div class="flex flex-col gap-4">
                    <label class="font-label-md text-label-md text-on-surface-variant uppercase">Difficulty</label>
                    <x-ui.select
                        name="difficulty"
                        :options="\App\Enums\Difficulty::cases()->mapWithKeys(fn ($d) => [$d->value => ucfirst($d->value)])->all()"
                        :value="old('difficulty', 'medium')"
                    />
                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-between pt-4 border-t border-outline-variant/10">
                    <a href="{{ route('topics.show', $topic) }}" class="text-on-surface-variant hover:text-primary font-label-md transition-colors">
                        Cancel
                    </a>
                    <x-ui.button variant="primary" size="md" type="submit">
                        <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
                        Generate Questions
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

</x-layouts.dashboard>
