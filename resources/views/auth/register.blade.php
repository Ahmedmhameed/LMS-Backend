<x-layouts.guest title="Register | Nocturnal Scholar">

    <div class="w-full max-w-[480px] space-y-8">
        <!-- Brand & Logo -->
        <div class="flex flex-col items-center text-center space-y-4">
            <div class="w-24 h-24 relative">
                <img alt="Nocturnal Scholar Logo" class="w-full h-full object-contain"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuCABQan7QZhQtpQABdpCGKP7xODfYvADS6XrZTabHAs_Unoa9ICLIY8GrjCHoPyDo6vVfP7fyrQo-ED-79NaJ0fNl5vhARz1xmMoGaPcKdmG5GWLcVzzR4U6ikYTC0rrHqGAtrbOPwrDyxTrcgfy-dPtHvO92gJXbRPtPE1jBOTJ_PweuJbMljXmTiy2eY0hAsqr8mHoPrZ4jkP_RxoGosHsVPXtrSsD72DWIJSv1EK7o5Q2CaTrdzoVg" />
            </div>
            <div class="space-y-1">
                <h1 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface tracking-tight">
                    Join the Nocturnal Scholar</h1>
                <p class="font-body-md text-body-md text-on-surface-variant">Your journey into deep focus begins here.
                </p>
            </div>
        </div>

        <x-ui.card padding="lg" variant="elevated">
            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf

                <!-- Name Field -->
                <x-ui.input
                    type="text"
                    name="name"
                    label="Full Name"
                    placeholder="Enter your full name"
                    required
                />

                <!-- Email Field -->
                <x-ui.input
                    type="email"
                    name="email"
                    label="Email Address"
                    placeholder="you@university.edu"
                    required
                />

                <!-- Role Selection -->
                <div class="space-y-2">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-1">Account Role</label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="relative cursor-pointer">
                            <input checked="" class="peer sr-only" name="role" type="radio" value="student" />
                            <div
                                class="flex flex-col items-center justify-center p-3 rounded-lg border border-outline-variant bg-surface-container peer-checked:border-primary peer-checked:bg-primary/10 transition-all">
                                <span
                                    class="material-symbols-outlined text-outline-variant peer-checked:text-primary mb-1">school</span>
                                <span
                                    class="font-label-md text-label-md text-on-surface-variant peer-checked:text-primary">Student</span>
                            </div>
                        </label>
                        <label class="relative cursor-pointer">
                            <input class="peer sr-only" name="role" type="radio" value="teacher" />
                            <div
                                class="flex flex-col items-center justify-center p-3 rounded-lg border border-outline-variant bg-surface-container peer-checked:border-primary peer-checked:bg-primary/10 transition-all">
                                <span
                                    class="material-symbols-outlined text-outline-variant peer-checked:text-primary mb-1">co_present</span>
                                <span
                                    class="font-label-md text-label-md text-on-surface-variant peer-checked:text-primary">Teacher</span>
                            </div>
                        </label>
                    </div>
                    @error('role')
                        <p class="font-label-sm text-label-sm text-status-danger flex items-center gap-1 ml-1">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Password Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input
                        type="password"
                        name="password"
                        label="Password"
                        placeholder="••••••••"
                        required
                    />

                    <x-ui.input
                        type="password"
                        name="password_confirmation"
                        label="Confirm"
                        placeholder="••••••••"
                        required
                    />
                </div>

                <!-- Terms Agreement -->
                <div class="flex items-start space-x-3 py-2">
                    <div class="flex items-center h-5">
                        <input
                            class="w-4 h-4 rounded border-outline-variant bg-surface-container text-primary focus:ring-primary focus:ring-offset-surface-dim"
                            id="terms" type="checkbox" />
                    </div>
                    <label class="font-body-sm text-body-sm text-on-surface-variant" for="terms">
                        I agree to the <span class="text-on-surface-variant cursor-not-allowed opacity-50">Terms of
                            Service</span> and <span class="text-on-surface-variant cursor-not-allowed opacity-50">Privacy
                            Policy</span>.
                    </label>
                </div>

                <!-- Register Button -->
                <x-ui.button variant="primary" size="lg" type="submit" class="w-full">
                    <span>Register Account</span>
                    <span class="material-symbols-outlined">arrow_forward</span>
                </x-ui.button>
            </form>

            <!-- Divider -->
            <div class="flex items-center my-8">
                <div class="flex-grow h-px bg-outline-variant opacity-30"></div>
                <span class="px-4 font-label-sm text-label-sm text-on-surface-variant">OR SIGN UP WITH</span>
                <div class="flex-grow h-px bg-outline-variant opacity-30"></div>
            </div>

            <!-- Social Auth (FLAG: custom icon-button pattern, could componentize later) -->
            <div class="grid grid-cols-2 gap-4">
                <button
                    class="flex items-center justify-center space-x-2 p-3 rounded-lg border border-outline-variant bg-surface-container hover:bg-surface-container-high transition-colors">
                    <svg class="w-5 h-5" viewbox="0 0 24 24">
                        <path
                            d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                            fill="currentColor"></path>
                        <path
                            d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                            fill="currentColor"></path>
                        <path
                            d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"
                            fill="currentColor"></path>
                        <path
                            d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                            fill="currentColor"></path>
                    </svg>
                    <span class="font-label-md text-label-md text-on-surface">Google</span>
                </button>
                <button
                    class="flex items-center justify-center space-x-2 p-3 rounded-lg border border-outline-variant bg-surface-container hover:bg-surface-container-high transition-colors">
                    <svg class="w-5 h-5" viewbox="0 0 24 24">
                        <path
                            d="M12 2C6.477 2 2 6.477 2 12c0 4.418 2.865 8.166 6.839 9.489.5.092.682-.217.682-.482 0-.237-.008-.866-.013-1.7-2.782.603-3.369-1.341-3.369-1.341-.454-1.152-1.11-1.459-1.11-1.459-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.11-4.555-4.943 0-1.091.39-1.984 1.029-2.683-.103-.253-.446-1.27.098-2.647 0 0 .84-.269 2.75 1.025A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.294 2.747-1.025 2.747-1.025.546 1.377.203 2.394.1 2.647.64.699 1.028 1.592 1.028 2.683 0 3.842-2.339 4.687-4.566 4.935.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482C19.138 20.161 22 16.416 22 12c0-5.523-4.477-10-10-10z"
                            fill="currentColor"></path>
                    </svg>
                    <span class="font-label-md text-label-md text-on-surface">GitHub</span>
                </button>
            </div>
        </x-ui.card>

        <!-- Login Link -->
        <div class="text-center">
            <p class="font-body-md text-body-md text-on-surface-variant">
                Already have an account?
                <a class="text-primary font-bold hover:underline ml-1" href="{{ route('login') }}">Log in
                    here</a>
            </p>
        </div>
    </div>
</x-layouts.guest>
