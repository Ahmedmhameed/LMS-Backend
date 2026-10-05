<x-layouts.guest title="Verify Email | Nocturnal Scholar">

    <div class="relative w-full max-w-[480px]">
        <!-- Atmospheric Background Element -->
        <div class="absolute inset-0 z-0 opacity-20 pointer-events-none">
            <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-primary blur-[120px]"></div>
            <div
                class="absolute bottom-[-5%] right-[-5%] w-[30%] h-[30%] rounded-full bg-tertiary-container blur-[100px]">
            </div>
        </div>

        <x-ui.card padding="lg" variant="default" class="relative z-10 flex flex-col items-center text-center shadow-2xl backdrop-blur-sm">
            <!-- Logo Section -->
            <div class="mb-8 flex flex-col items-center gap-3">
                <img alt="Nocturnal Scholar Logo" class="h-16 w-auto object-contain mb-2"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuCABQan7QZhQtpQABdpCGKP7xODfYvADS6XrZTabHAs_Unoa9ICLIY8GrjCHoPyDo6vVfP7fyrQo-ED-79NaJ0fNl5vhARz1xmMoGaPcKdmG5GWLcVzzR4U6ikYTC0rrHqGAtrbOPwrDyxTrcgfy-dPtHvO92gJXbRPtPE1jBOTJ_PweuJbMljXmTiy2eY0hAsqr8mHoPrZ4jkP_RxoGosHsVPXtrSsD72DWIJSv1EK7o5Q2CaTrdzoVg" />
                <div class="text-primary font-headline-md text-headline-md font-bold tracking-tight">Nocturnal Scholar
                </div>
            </div>

            <!-- Content Section -->
            <div class="space-y-4 mb-10">
                <h1 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface">
                    Verify Your Email
                </h1>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-[320px] mx-auto">
                    Thanks for signing up! Please check your email and click the verification link to get started.
                </p>
            </div>

            <!-- Illustration/Icon -->
            <div
                class="mb-10 w-20 h-20 rounded-full bg-surface-container-high flex items-center justify-center text-primary-container">
                <span class="material-symbols-outlined text-[40px]">mark_email_unread</span>
            </div>

            <!-- Actions Section -->
            <div class="w-full space-y-4">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <x-ui.button variant="primary" size="lg" type="submit" class="w-full">
                        Resend Verification Email
                    </x-ui.button>
                </form>

                <div class="pt-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button variant="ghost" size="sm" type="submit">
                            <span class="material-symbols-outlined text-[18px]">logout</span>
                            Log Out
                        </x-ui.button>
                    </form>
                </div>
            </div>

            <!-- Security Note -->
            <div class="mt-8 flex items-center justify-center gap-2 text-on-surface-variant opacity-60">
                <span class="material-symbols-outlined text-[14px]">lock</span>
                <span class="font-label-sm text-label-sm">Secure Authentication</span>
            </div>
        </x-ui.card>
    </div>
</x-layouts.guest>
