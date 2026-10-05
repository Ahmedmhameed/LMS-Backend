<x-layouts.app role="teacher" title="AI Question Generation | Nocturnal Scholar">

        <!-- Content Placeholder (Behind Modal) -->
        <div class="p-margin-desktop overflow-y-auto custom-scrollbar">
            <div class="max-w-container-max mx-auto space-y-gutter opacity-40 select-none pointer-events-none">
                <div class="flex justify-between items-end">
                    <div>
                        <h2 class="font-headline-lg text-headline-lg text-on-surface">Question Bank</h2>
                        <p class="font-body-md text-body-md text-on-surface-variant">Manage and generate assessment
                            items.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="h-48 rounded-xl bg-surface-container border border-outline-variant/10 p-md">
                    <div class="h-48 rounded-xl bg-surface-container border border-outline-variant/10 p-md">
                    <div class="h-48 rounded-xl bg-surface-container border border-outline-variant/10 p-md">
                </div>
                <div class="h-96 rounded-xl bg-surface-container border border-outline-variant/10 p-md">
            </div>
        </div>
        <!-- AI GENERATION MODAL OVERLAY -->
        <div class="absolute inset-0 z-[60] flex items-center justify-center p-4 md:p-10" id="ai-modal">
            <!-- Backdrop -->
            <div class="absolute inset-0 bg-background/80 backdrop-blur-sm"></div>
            <!-- Modal Card -->
            <div
                class="relative w-full max-w-3xl max-h-full glass-effect rounded-xl overflow-hidden flex flex-col shadow-2xl">
                <!-- Modal Header -->
                <div class="p-6 border-b border-outline-variant/10 flex justify-between items-center">
                    <div class="flex items-center gap-3">
                        <div
                            class="bg-secondary/15 border border-secondary/30 rounded-lg p-2 flex items-center justify-center">
                            <span class="material-symbols-outlined text-secondary"
                                style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
                        </div>
                        <div>
                            <h3 class="font-headline-sm text-headline-sm text-on-surface">AI Question Generation</h3>
                            <p class="font-label-sm text-label-sm text-on-surface-variant">Automated curriculum analysis
                                and synthesis</p>
                        </div>
                    </div>
                    <button class="text-on-surface-variant hover:text-on-surface p-2 transition-colors">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <!-- Modal Body -->
                <div class="flex-1 overflow-y-auto p-6 space-y-8 custom-scrollbar">
                    <!-- Progress State (Conditional / Placeholder) -->
                    <div class="hidden flex flex-col items-center justify-center py-12 space-y-4" id="loading-state">
                        <div class="relative">
                            <div
                                class="w-16 h-16 border-4 border-secondary/20 border-t-secondary rounded-full animate-spin">
                            </div>
                            <span
                                class="material-symbols-outlined absolute inset-0 flex items-center justify-center text-secondary text-2xl animate-pulse-soft">psychology</span>
                        </div>
                        <p class="font-label-md text-label-md text-secondary tracking-widest uppercase">Analyzing
                            curriculum...</p>
                        <p class="font-body-sm text-body-sm text-on-surface-variant text-center max-w-xs">Extracting key
                            concepts, learning objectives, and structural hierarchy from the provided source.</p>
                    </div>
                    <!-- Main Form -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8" id="form-state">
                        <!-- Left Column: Source Preview -->
                        <div class="space-y-4">
                            <label class="font-label-md text-label-md text-on-surface-variant flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">description</span>
                                Curriculum Source
                            </label>
                            <div
                                class="bg-surface-container-low border border-outline-variant/10 rounded-lg p-4 h-[320px] overflow-y-auto custom-scrollbar">
                                <div class="space-y-4">
                                    <div class="flex items-center gap-2 pb-2 border-b border-outline-variant/5">
                                        <span
                                            class="bg-primary-container/20 text-primary text-[10px] px-2 py-0.5 rounded font-bold uppercase tracking-wider">Physics
                                            101</span>
                                        <span class="text-on-surface-variant font-label-sm text-label-sm">Module 4:
                                            Quantum Mechanics</span>
                                    </div>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant/80 leading-relaxed">
                                        The fundamental principles of quantum mechanics represent a shift from classical
                                        Newtonian physics. Key concepts include the wave-particle duality of light and
                                        matter, the Heisenberg uncertainty principle, and the Schrödinger wave equation.
                                        These topics are essential for understanding atomic structure and chemical
                                        bonding in later modules...
                                    </p>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant/80 leading-relaxed">
                                        Sub-topic 4.1: Photoelectric Effect. This section explores Einstein's
                                        explanation of the photoelectric effect, introducing the concept of photons as
                                        discrete packets of energy. The equation E=hf relates energy to frequency...
                                    </p>
                                    <div class="bg-surface-container rounded p-3 border border-outline-variant/5">
                                        <p class="font-label-sm text-label-sm font-bold text-primary mb-1">Learning
                                            Outcomes:</p>
                                        <ul
                                            class="font-body-sm text-body-sm text-on-surface-variant space-y-1 list-disc list-inside">
                                            <li>Calculate photon energy</li>
                                            <li>Differentiate between wave and particle behavior</li>
                                            <li>Apply Uncertainty Principle</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-primary">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                <span class="font-label-sm text-label-sm">3,420 words analyzed successfully</span>
                            </div>
                        </div>
                        <!-- Right Column: Settings -->
                        <div class="space-y-6">
                            <!-- Question Count -->
                            <div class="space-y-3">
                                <label
                                    class="font-label-md text-label-md text-on-surface-variant flex items-center justify-between"
                                    for="q-count">
                                    Question Count
                                    <span class="text-primary font-bold" id="q-val">15</span>
                                </label>
                                <input
                                    class="w-full h-2 bg-surface-container-highest rounded-lg appearance-none cursor-pointer accent-primary"
                                    id="q-count" max="50" min="5"
                                    oninput="document.getElementById('q-val').innerText = this.value" step="5"
                                    type="range" value="15" />
                                <div
                                    class="flex justify-between text-[10px] text-on-surface-variant/50 font-bold uppercase tracking-widest">
                                    <span>5 Questions</span>
                                    <span>50 Max</span>
                                </div>
                            </div>
                            <!-- Type Mix -->
                            <div class="space-y-3">
                                <label class="font-label-md text-label-md text-on-surface-variant">Question
                                    Types</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label
                                        class="flex items-center gap-3 p-3 rounded-lg border border-outline-variant/10 bg-surface-container-low hover:bg-surface-variant/20 cursor-pointer transition-colors group">
                                        <input checked=""
                                            class="rounded border-outline-variant/20 bg-surface-container text-primary focus:ring-primary h-4 w-4"
                                            type="checkbox" />
                                        <span
                                            class="font-label-md text-label-md text-on-surface-variant group-hover:text-on-surface">Multiple
                                            Choice</span>
                                    </label>
                                    <label
                                        class="flex items-center gap-3 p-3 rounded-lg border border-outline-variant/10 bg-surface-container-low hover:bg-surface-variant/20 cursor-pointer transition-colors group">
                                        <input checked=""
                                            class="rounded border-outline-variant/20 bg-surface-container text-primary focus:ring-primary h-4 w-4"
                                            type="checkbox" />
                                        <span
                                            class="font-label-md text-label-md text-on-surface-variant group-hover:text-on-surface">True/False</span>
                                    </label>
                                    <label
                                        class="flex items-center gap-3 p-3 rounded-lg border border-outline-variant/10 bg-surface-container-low hover:bg-surface-variant/20 cursor-pointer transition-colors group">
                                        <input
                                            class="rounded border-outline-variant/20 bg-surface-container text-primary focus:ring-primary h-4 w-4"
                                            type="checkbox" />
                                        <span
                                            class="font-label-md text-label-md text-on-surface-variant group-hover:text-on-surface">Short
                                            Answer</span>
                                    </label>
                                    <label
                                        class="flex items-center gap-3 p-3 rounded-lg border border-outline-variant/10 bg-surface-container-low hover:bg-surface-variant/20 cursor-pointer transition-colors group">
                                        <input
                                            class="rounded border-outline-variant/20 bg-surface-container text-primary focus:ring-primary h-4 w-4"
                                            type="checkbox" />
                                        <span
                                            class="font-label-md text-label-md text-on-surface-variant group-hover:text-on-surface">Fill
                                            in Blanks</span>
                                    </label>
                                </div>
                            </div>
                            <!-- Difficulty -->
                            <div class="space-y-3">
                                <label class="font-label-md text-label-md text-on-surface-variant">Difficulty
                                    Level</label>
                                <div
                                    class="flex p-1 bg-surface-container-low border border-outline-variant/10 rounded-lg">
                                    <button
                                        class="difficulty-btn flex-1 py-2 text-label-sm font-bold rounded text-on-surface-variant hover:text-on-surface transition-all"
                                        onclick="selectDifficulty(this)">Intro</button>
                                    <button
                                        class="difficulty-btn flex-1 py-2 text-label-sm font-bold rounded bg-primary-container text-on-primary-container"
                                        onclick="selectDifficulty(this)">Standard</button>
                                    <button
                                        class="difficulty-btn flex-1 py-2 text-label-sm font-bold rounded text-on-surface-variant hover:text-on-surface transition-all"
                                        onclick="selectDifficulty(this)">Advanced</button>
                                    <button
                                        class="difficulty-btn flex-1 py-2 text-label-sm font-bold rounded text-on-surface-variant hover:text-on-surface transition-all"
                                        onclick="selectDifficulty(this)">Expert</button>
                                </div>
                            </div>
                            <!-- AI Tip -->
                            <div class="p-3 bg-secondary/5 border border-secondary/10 rounded-lg flex gap-3">
                                <span class="material-symbols-outlined text-secondary text-lg">info</span>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">AI performs best when
                                    targeting 2-3 question types simultaneously.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Modal Footer -->
                <div class="p-6 bg-surface-container-low border-t border-outline-variant/10 flex justify-end gap-3">
                    <button
                        class="px-6 py-2.5 font-label-md text-label-md text-on-surface-variant hover:bg-surface-variant/20 rounded-lg transition-all">Cancel</button>
                    <button
                        class="px-8 py-2.5 bg-secondary text-on-secondary rounded-lg font-bold font-label-md text-label-md flex items-center gap-2 hover:brightness-110 active:scale-95 transition-all shadow-lg shadow-secondary/10"
                        id="generate-btn">
                        <span class="material-symbols-outlined text-sm"
                            style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
                        Generate Questions
                    </button>
                </div>
            </div>
        </div>
        <!-- Floating Action Button (Shared Component Logic - Contextual) -->
        <button
            class="fixed bottom-8 right-8 h-14 w-14 bg-primary text-on-primary rounded-full flex items-center justify-center shadow-xl hover:scale-105 active:scale-95 transition-all z-30">
            <span class="material-symbols-outlined">add</span>
        </button>
</x-layouts.app>
