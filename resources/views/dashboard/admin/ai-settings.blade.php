<x-layouts.app role="admin" title="AI Settings | Nocturnal Scholar">

    <form method="POST" action="{{ route('admin.ai-settings.update') }}">
        @csrf
        @method('PUT')

        <!-- Page Header -->
        <div>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-tertiary"
                            data-icon="auto_awesome">auto_awesome</span>
                        <span class="text-label-sm font-bold text-tertiary tracking-widest uppercase">Intelligent
                            Core</span>
                    </div>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface">AI Settings</h2>
                    <p class="text-on-surface-variant text-body-md mt-2 max-w-2xl">Configure the behavior, model
                        orchestration, and technical boundaries for the Nocturnal Scholar AI tutoring and grading
                        engine.</p>
                </div>
                <div class="flex gap-3">
                    <button type="reset"
                        class="px-6 py-3 border border-outline text-on-surface font-label-md rounded-xl hover:bg-surface-container-highest transition-colors">Discard
                        Changes</button>
                    <button type="submit"
                        class="px-6 py-3 bg-primary text-on-primary font-label-md rounded-xl hover:opacity-90 transition-opacity flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]" data-icon="save">save</span>
                        Deploy Configuration
                    </button>
                </div>
            </div>

            @if (session('status'))
                <div
                    class="mt-6 flex items-center gap-3 px-4 py-3 rounded-xl bg-status-success/10 border border-status-success/20 text-status-success">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span class="text-body-sm font-label-md">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Bento Grid Layout -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-gutter mt-12">
                <!-- API Status Card -->
                <div class="md:col-span-4 glass-panel p-8 rounded-xl flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start mb-6">
                            <span class="text-label-md text-on-surface-variant">API Engine Connection</span>
                            <span class="material-symbols-outlined text-secondary" data-icon="sensors">sensors</span>
                        </div>
                        <div class="flex items-center gap-4">
                            <div
                                class="w-12 h-12 rounded-full {{ $health['healthy'] ? 'bg-secondary/10' : 'bg-status-danger/10' }} flex items-center justify-center relative">
                                <span
                                    class="w-4 h-4 {{ $health['healthy'] ? 'bg-secondary status-pulse' : 'bg-status-danger' }} rounded-full"></span>
                            </div>
                            <div>
                                <h4
                                    class="font-headline-sm {{ $health['healthy'] ? 'text-secondary' : 'text-status-danger' }}">
                                    {{ $health['healthy'] ? 'Healthy' : 'Unhealthy' }}</h4>
                                <p class="text-label-sm text-on-surface-variant">Latency:
                                    {{ $health['latency_ms'] }}ms</p>
                            </div>
                        </div>
                        @if (!$health['healthy'] && $health['error'])
                            <p class="mt-3 text-label-sm text-status-danger/90 break-words">{{ $health['error'] }}</p>
                        @endif
                    </div>
                    <div class="mt-8 pt-6 border-t border-outline-variant/10">
                        <div class="flex justify-between text-label-sm text-on-surface-variant mb-2">
                            <span>Last Ping</span>
                            <span>{{ $health['checked_at']->diffForHumans() }}</span>
                        </div>
                        <div class="flex justify-between text-label-sm text-on-surface-variant">
                            <span>Uptime</span>
                            <span class="text-on-surface-variant/60" title="Not tracked without monitoring history">—</span>
                        </div>
                    </div>
                </div>

                <!-- Model Selection Card -->
                <div class="md:col-span-8 glass-panel p-8 rounded-xl">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="p-3 bg-primary/10 rounded-lg">
                            <span class="material-symbols-outlined text-primary" data-icon="neurology">neurology</span>
                        </div>
                        <h3 class="font-headline-sm text-on-surface">Model Selection &amp; Priority</h3>
                    </div>
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-label-sm text-on-surface-variant mb-2 px-1">Primary Grading
                                    Model</label>
                                <x-ui.select name="primary_model" label=""
                                    :value="$values['primary_model']"
                                    :options="collect($models)->mapWithKeys(fn ($m, $k) => [$k => $m['label']])" />
                            </div>
                            <div>
                                <label class="block text-label-sm text-on-surface-variant mb-2 px-1">Fallback Reasoning
                                    Model</label>
                                <x-ui.select name="fallback_model" label=""
                                    :value="$values['fallback_model']"
                                    :options="collect($models)->mapWithKeys(fn ($m, $k) => [$k => $m['label']])" />
                            </div>
                        </div>
                        <div class="p-4 bg-primary/5 rounded-xl border border-primary/20">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-primary text-[20px]"
                                    data-icon="info">info</span>
                                <p class="text-body-sm text-on-surface-variant">Model switching occurs automatically if
                                    the primary model fails or exhausts retries.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grading Pipeline -->
                <div class="md:col-span-6 glass-panel p-8 rounded-xl">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="p-3 bg-tertiary/10 rounded-lg">
                            <span class="material-symbols-outlined text-tertiary" data-icon="rule">rule</span>
                        </div>
                        <h3 class="font-headline-sm text-on-surface">Grading Pipeline</h3>
                    </div>
                    <div class="space-y-6">
                        <div class="flex items-center justify-between p-4 bg-surface-container-highest/30 rounded-xl">
                            <div>
                                <h5 class="text-body-md font-semibold text-on-surface">Auto-release Results</h5>
                                <p class="text-label-sm text-on-surface-variant">Publish grades immediately after AI
                                    analysis</p>
                            </div>
                            <label
                                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer items-center">
                                <input type="checkbox" name="auto_release" value="1"
                                    {{ $values['grading_mode'] === 'auto_release' ? 'checked' : '' }}
                                    class="peer sr-only" />
                                <span
                                    class="absolute inset-0 rounded-full bg-surface-variant transition-colors duration-200 peer-checked:bg-primary"></span>
                                <span
                                    class="pointer-events-none absolute left-0.5 h-5 w-5 translate-x-0 transform rounded-full bg-white shadow transition duration-200 peer-checked:translate-x-5"></span>
                            </label>
                        </div>
                        <div class="flex items-center justify-between p-4 bg-surface-container-highest/30 rounded-xl">
                            <div>
                                <h5 class="text-body-md font-semibold text-on-surface">Human-in-the-loop Review</h5>
                                <p class="text-label-sm text-on-surface-variant">Flag low-confidence scores for teacher
                                    audit</p>
                            </div>
                            <label
                                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer items-center">
                                <input type="checkbox" name="review_required" value="1"
                                    {{ $values['grading_mode'] === 'review_required' ? 'checked' : '' }}
                                    class="peer sr-only" />
                                <span
                                    class="absolute inset-0 rounded-full bg-surface-variant transition-colors duration-200 peer-checked:bg-primary"></span>
                                <span
                                    class="pointer-events-none absolute left-0.5 h-5 w-5 translate-x-0 transform rounded-full bg-white shadow transition duration-200 peer-checked:translate-x-5"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Technical Guardrails -->
                <div class="md:col-span-6 glass-panel p-8 rounded-xl">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="p-3 bg-on-surface-variant/10 rounded-lg">
                            <span class="material-symbols-outlined text-on-surface-variant"
                                data-icon="settings_ethernet">settings_ethernet</span>
                        </div>
                        <h3 class="font-headline-sm text-on-surface">Technical Guardrails</h3>
                    </div>
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-label-sm text-on-surface-variant mb-2 px-1">Request Timeout
                                (ms)</label>
                            <input type="number" name="timeout_ms"
                                value="{{ old('timeout_ms', $values['timeout_ms']) }}"
                                class="w-full bg-surface-container-high border {{ $errors->has('timeout_ms') ? 'border-status-danger' : 'border-outline-variant/30' }} rounded-xl px-4 py-3 text-body-md text-on-surface outline-none focus:ring-2 focus:ring-primary" />
                            @error('timeout_ms')
                                <p class="text-status-danger text-label-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-label-sm text-on-surface-variant mb-2 px-1">Max Retry
                                Attempts</label>
                            <input type="number" name="max_retries"
                                value="{{ old('max_retries', $values['max_retries']) }}"
                                class="w-full bg-surface-container-high border {{ $errors->has('max_retries') ? 'border-status-danger' : 'border-outline-variant/30' }} rounded-xl px-4 py-3 text-body-md text-on-surface outline-none focus:ring-2 focus:ring-primary" />
                            @error('max_retries')
                                <p class="text-status-danger text-label-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-label-sm text-on-surface-variant mb-2 px-1">Token Limit (Per
                                Req)</label>
                            <input type="number" name="token_limit"
                                value="{{ old('token_limit', $values['token_limit']) }}"
                                class="w-full bg-surface-container-high border {{ $errors->has('token_limit') ? 'border-status-danger' : 'border-outline-variant/30' }} rounded-xl px-4 py-3 text-body-md text-on-surface outline-none focus:ring-2 focus:ring-primary" />
                            @error('token_limit')
                                <p class="text-status-danger text-label-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-label-sm text-on-surface-variant mb-2 px-1">Temperature</label>
                            <input type="number" name="temperature" step="0.1" min="0" max="2"
                                value="{{ old('temperature', $values['temperature']) }}"
                                class="w-full bg-surface-container-high border {{ $errors->has('temperature') ? 'border-status-danger' : 'border-outline-variant/30' }} rounded-xl px-4 py-3 text-body-md text-on-surface outline-none focus:ring-2 focus:ring-primary" />
                            @error('temperature')
                                <p class="text-status-danger text-label-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Usage Visualization Card -->
                <div class="md:col-span-12 glass-panel p-8 rounded-xl relative overflow-hidden">
                    <div class="relative z-10 flex flex-col h-full">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="font-headline-sm text-on-surface">Token Consumption Trends</h3>
                                <p class="text-label-sm text-on-surface-variant">Real input/output token throughput
                                    (last 24 hours)</p>
                            </div>
                            <div class="flex gap-4">
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full bg-primary"></span>
                                    <span class="text-label-sm">Input</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full bg-secondary"></span>
                                    <span class="text-label-sm">Output</span>
                                </div>
                            </div>
                        </div>
                        @php
                            $maxTokens = max(1, ...array_map(fn ($p) => $p['input'] + $p['output'], $tokenTrend));
                        @endphp
                        <div class="flex-1 mt-4 flex items-end gap-1.5">
                            @foreach ($tokenTrend as $point)
                                @php
                                    $inputH = $point['input'] > 0 ? max(3, round($point['input'] / $maxTokens * 100)) : 0;
                                    $outputH = $point['output'] > 0 ? max(3, round($point['output'] / $maxTokens * 100)) : 0;
                                @endphp
                                <div class="flex-1 flex items-end justify-center gap-0.5" title="Input: {{ number_format($point['input']) }} / Output: {{ number_format($point['output']) }}">
                                    <div class="w-1/2 bg-primary/20 rounded-t-sm" style="height: {{ $inputH }}%"></div>
                                    <div class="w-1/2 bg-secondary/20 rounded-t-sm" style="height: {{ $outputH }}%"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-between mt-3 text-[10px] text-on-surface-variant/50 font-label-md uppercase tracking-widest">
                            @foreach ($tokenTrend as $point)
                                <span>{{ $point['label'] }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-primary/5 rounded-full blur-[100px]"></div>
                </div>
            </div>
        </div>
    </form>
</x-layouts.app>
