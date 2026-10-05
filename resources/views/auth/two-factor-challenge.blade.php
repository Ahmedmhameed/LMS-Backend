<x-layouts.guest title="Two-Factor Challenge | Nocturnal Scholar">

    <div class="w-full max-w-[420px] z-10 space-y-8">
        <x-ui.card padding="lg" variant="elevated">
            <!-- Brand Identity -->
            <div class="mb-8 flex flex-col items-center">
                <img alt="Nocturnal Scholar Logo" class="w-24 h-24 object-contain mb-4"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuCABQan7QZhQtpQABdpCGKP7xODfYvADS6XrZTabHAs_Unoa9ICLIY8GrjCHoPyDo6vVfP7fyrQo-ED-79NaJ0fNl5vhARz1xmMoGaPcKdmG5GWLcVzzR4U6ikYTC0rrHqGAtrbOPwrDyxTrcgfy-dPtHvO92gJXbRPtPE1jBOTJ_PweuJbMljXmTiy2eY0hAsqr8mHoPrZ4jkP_RxoGosHsVPXtrSsD72DWIJSv1EK7o5Q2CaTrdzoVg" />
                <h1 class="font-headline-md text-headline-md text-on-surface tracking-tight">Nocturnal Scholar</h1>
            </div>

            <!-- Instructions -->
            <div class="text-center mb-8">
                <h2 class="font-headline-sm text-headline-sm text-on-surface mb-2">Two-Factor Authentication</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant max-w-[280px] mx-auto">
                    Please confirm access to your account by entering the authentication code provided by your authenticator application.
                </p>
            </div>

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="mb-6 p-4 rounded-lg bg-error-container/20 border border-error/30 flex items-start gap-3">
                    <span class="material-symbols-outlined text-error text-[20px]">error</span>
                    <ul class="font-body-sm text-body-sm text-error space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Form -->
            <form class="w-full space-y-6" method="POST" action="{{ route('two-factor.login') }}">
                @csrf

                <!-- Code Field -->
                <div class="space-y-2">
                    <label class="font-label-md text-label-md text-on-surface-variant ml-1" for="code">Authentication Code</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[20px]">
                            pin
                        </span>
                        <input
                            class="w-full bg-surface-container rounded-lg border border-outline-variant py-3 pl-10 pr-4 text-on-surface font-body-md input-focus-ring transition-all placeholder:text-outline tracking-widest text-center"
                            id="code" name="code" placeholder="000000" required="" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus />
                    </div>
                </div>

                <x-ui.button variant="primary" size="lg" class="w-full" type="submit">
                    <span>Verify</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </x-ui.button>
            </form>

            <!-- Recovery Code Fallback -->
            <div class="mt-6 text-center">
                <form method="POST" action="{{ route('two-factor.login') }}" class="inline">
                    @csrf
                    <input type="hidden" name="recovery_code" value="1" />
                    <button type="submit" class="font-label-sm text-label-sm text-primary hover:underline">
                        Use a recovery code instead
                    </button>
                </form>
            </div>
        </x-ui.card>
    </div>
</x-layouts.guest>
