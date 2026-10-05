<x-layouts.guest title="Login | Nocturnal Scholar">

    <div class="relative w-full max-w-[480px]">
        <!-- Atmospheric Background Element -->
        <div class="absolute inset-0 pointer-events-none opacity-20">
            <div class="absolute -top-[20%] -left-[10%] w-[500px] h-[500px] bg-primary/10 blur-[120px] rounded-full"></div>
            <div class="absolute -bottom-[20%] -right-[10%] w-[600px] h-[600px] bg-tertiary/10 blur-[140px] rounded-full"></div>
        </div>

        <x-ui.card padding="lg" class="relative z-10 animate-in fade-in slide-in-from-bottom-4 duration-700">
            <!-- Logo and Branding -->
            <div class="flex flex-col items-center mb-10 text-center">
                <img alt="Nocturnal Scholar Logo" class="w-20 h-20 mb-4" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCABQan7QZhQtpQABdpCGKP7xODfYvADS6XrZTabHAs_Unoa9ICLIY8GrjCHoPyDo6vVfP7fyrQo-ED-79NaJ0fNl5vhARz1xmMoGaPcKdmG5GWLcVzzR4U6ikYTC0rrHqGAtrbOPwrDyxTrcgfy-dPtHvO92gJXbRPtPE1jBOTJ_PweuJbMljXmTiy2eY0hAsqr8mHoPrZ4jkP_RxoGosHsVPXtrSsD72DWIJSv1EK7o5Q2CaTrdzoVg"/>
                <h1 class="font-headline-lg text-headline-lg text-primary mb-2">Nocturnal Scholar</h1>
                <p class="font-body-md text-body-md text-on-surface-variant">Focus deep. Learn through the night.</p>
            </div>

            @if ($errors->any())
                <div class="mb-6 p-4 rounded-lg bg-error-container/20 border border-error/30 flex items-start gap-3">
                    <span class="material-symbols-outlined text-error text-[20px]">error</span>
                    <p class="font-body-sm text-body-sm text-error">{{ $errors->first() }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-6">
                @csrf

                <!-- Email Field -->
                <x-ui.input
                    type="email"
                    name="email"
                    label="Email Address"
                    placeholder="scholar@university.edu"
                    required
                    autofocus
                />

                <!-- Password Field -->
                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <label class="font-label-md text-label-md text-on-surface-variant block" for="password">Password</label>
                        <a class="font-label-sm text-label-sm text-primary hover:underline" href="{{ route('password.request') }}">Forgot Password?</a>
                    </div>
                    <x-ui.input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="••••••••"
                        required
                    />
                </div>

                <!-- Remember Me -->
                <div class="flex items-center gap-3">
                    <input class="w-5 h-5 rounded border-outline-variant bg-surface-container text-primary focus:ring-primary focus:ring-offset-surface-dim" id="remember" name="remember" type="checkbox"/>
                    <label class="font-body-sm text-body-sm text-on-surface-variant cursor-pointer select-none" for="remember">Keep me signed in for 30 days</label>
                </div>

                <!-- Submit Button -->
                <x-ui.button variant="primary" size="lg" type="submit" class="w-full">
                    Sign In
                </x-ui.button>
            </form>

            <!-- Registration Link -->
            <div class="mt-8 pt-8 border-t border-outline-variant/30 text-center">
                <p class="font-body-sm text-body-sm text-on-surface-variant">
                    New to the community? 
                    <a class="text-primary font-bold hover:underline ml-1" href="{{ route('register') }}">Register for an account</a>
                </p>
            </div>
        </x-ui.card>
    </div>
</x-layouts.guest>
