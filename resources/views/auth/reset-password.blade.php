<x-layouts.guest title="Reset Password | Nocturnal Scholar">

    <div class="w-full max-w-md space-y-8">
        <!-- Logo Section -->
        <div class="flex flex-col items-center mb-8 gap-4">
            <img alt="Nocturnal Scholar Logo" class="w-24 h-24 object-contain"
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCABQan7QZhQtpQABdpCGKP7xODfYvADS6XrZTabHAs_Unoa9ICLIY8GrjCHoPyDo6vVfP7fyrQo-ED-79NaJ0fNl5vhARz1xmMoGaPcKdmG5GWLcVzzR4U6ikYTC0rrHqGAtrbOPwrDyxTrcgfy-dPtHvO92gJXbRPtPE1jBOTJ_PweuJbMljXmTiy2eY0hAsqr8mHoPrZ4jkP_RxoGosHsVPXtrSsD72DWIJSv1EK7o5Q2CaTrdzoVg" />
            <h1 class="font-headline-md text-headline-md text-primary tracking-tight">Nocturnal Scholar</h1>
        </div>

        <x-ui.card padding="lg" variant="elevated">
            <div class="space-y-2 text-center mb-8">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Reset Password</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">
                    Please enter your new password below to regain access to your scholarly workspace.
                </p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}" />

                <x-ui.input
                    type="email"
                    name="email"
                    label="Email"
                    value="{{ $request->email }}"
                    required
                />

                <x-ui.input
                    type="password"
                    name="password"
                    label="New Password"
                    required
                />

                <x-ui.input
                    type="password"
                    name="password_confirmation"
                    label="Confirm New Password"
                    required
                />

                <x-ui.button variant="primary" size="lg" type="submit" class="w-full">
                    Reset Password
                    <span class="material-symbols-outlined text-base">arrow_forward</span>
                </x-ui.button>
            </form>

            <!-- Back to Login -->
            <div class="pt-2 text-center">
                <a class="font-label-md text-label-md text-primary hover:text-primary-fixed-dim transition-colors inline-flex items-center gap-1 group"
                    href="{{ route('login') }}">
                    <span
                        class="material-symbols-outlined text-sm group-hover:-translate-x-1 transition-transform">arrow_back</span>
                    Back to Login
                </a>
            </div>
        </x-ui.card>

        <!-- Footer -->
        <footer class="mt-12 w-full text-center space-y-4">
            <p class="font-label-sm text-label-sm text-on-surface-variant">© 2024 Nocturnal Scholar. All rights
                reserved.</p>
            <div class="flex items-center justify-center gap-6">
                <span class="font-label-sm text-label-sm text-on-surface-variant opacity-50 cursor-not-allowed">Privacy Policy</span>
                <span class="font-label-sm text-label-sm text-on-surface-variant opacity-50 cursor-not-allowed">Terms of Service</span>
                <span class="font-label-sm text-label-sm text-on-surface-variant opacity-50 cursor-not-allowed">Contact Support</span>
            </div>
        </footer>
</x-layouts.guest>
