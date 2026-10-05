<x-layouts.guest title="Forgot Password | Nocturnal Scholar">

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
                <h2 class="font-headline-sm text-headline-sm text-on-surface mb-2">Reset Password</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant max-w-[280px] mx-auto">
                    Enter your email address and we will send you a password reset link.
                </p>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('password.request') }}" class="w-full space-y-6">
                @csrf

                <x-ui.input
                    type="email"
                    name="email"
                    label="Email"
                    placeholder="name@university.edu"
                    required
                />

                <x-ui.button variant="primary" size="lg" type="submit" class="w-full">
                    <span>Send Reset Link</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </x-ui.button>
            </form>

            <!-- Navigation Back -->
            <div class="mt-8 pt-6 border-t border-outline-variant/20 w-full text-center">
                    <a class="inline-flex items-center gap-2 font-label-md text-label-md text-primary hover:text-primary-fixed-dim transition-colors group"
                    href="{{ route('login') }}">
                    <span
                        class="material-symbols-outlined text-[18px] group-hover:-translate-x-1 transition-transform">arrow_back</span>
                    Back to Login
                </a>
            </div>
        </x-ui.card>

        <!-- Footer Identity (Mini) -->
        <footer class="mt-8 text-center">
            <p class="font-label-sm text-label-sm text-on-surface-variant/60">
                © 2024 Nocturnal Scholar. All rights reserved.
            </p>
        </footer>
</x-layouts.guest>
