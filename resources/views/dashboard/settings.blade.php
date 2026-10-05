<x-layouts.app role="teacher" title="Settings | Nocturnal Scholar">

    @if (session('status'))
        <div
            class="mb-6 rounded-lg border border-primary/30 bg-primary-container/10 px-4 py-3 font-body-md text-body-md text-on-surface">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-10">
        <h1 class="font-headline-lg text-headline-lg mb-2">Account Settings</h1>
        <p class="font-body-md text-body-md text-on-surface-variant">Manage your scholar profile, security
            preferences, and notifications.</p>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Left Column: Settings Sections -->
        <div class="lg:col-span-8 space-y-8">
            <!-- Section: Profile Information -->
            <section class="bg-surface-container rounded-xl border border-outline-variant/10 p-6 md:p-8">
                <div class="flex items-center gap-3 mb-6">
                    <span class="material-symbols-outlined text-primary" data-icon="person">person</span>
                    <h3 class="font-headline-sm text-headline-sm">Profile Information</h3>
                </div>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant"
                                for="name">Full Name</label>
                            <input id="name" name="name" type="text"
                                class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                value="{{ old('name', $user->name) }}" />
                            @error('name')
                                <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant"
                                for="email">Email Address</label>
                            <input id="email" name="email" type="email"
                                class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                value="{{ old('email', $user->email) }}" />
                            @error('email')
                                <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant"
                                for="institution">Institutional Affiliation</label>
                            <input id="institution" name="institution" type="text"
                                class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                value="{{ old('institution', $user->profile?->institution) }}" />
                            @error('institution')
                                <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant"
                                for="department">Department</label>
                            <input id="department" name="department" type="text"
                                class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                value="{{ old('department', $user->profile?->department) }}" />
                            @error('department')
                                <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-6 space-y-2">
                        <label class="font-label-md text-label-md text-on-surface-variant"
                            for="bio">Bio</label>
                        <textarea id="bio" name="bio" rows="3"
                            class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">{{ old('bio', $user->profile?->bio) }}</textarea>
                        @error('bio')
                            <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mt-6">
                        <button
                            class="bg-primary text-on-primary px-6 py-2.5 rounded-lg font-label-md text-label-md hover:brightness-110 active:scale-95 transition-all"
                            type="submit">
                            Save Changes
                        </button>
                    </div>
                </form>
            </section>
            <!-- Section: Security -->
            <section class="bg-surface-container rounded-xl border border-outline-variant/10 p-6 md:p-8">
                <div class="flex items-center gap-3 mb-6">
                    <span class="material-symbols-outlined text-primary" data-icon="security">security</span>
                    <h3 class="font-headline-sm text-headline-sm">Security</h3>
                </div>
                <form method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="space-y-2">
                        <label class="font-label-md text-label-md text-on-surface-variant"
                            for="current_password">Current Password</label>
                        <input id="current_password" name="current_password"
                            class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                            placeholder="••••••••••••" type="password" />
                        @error('current_password')
                            <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant"
                                for="password">New Password</label>
                            <input id="password" name="password"
                                class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                placeholder="At least 12 characters" type="password" />
                            @error('password')
                                <p class="font-body-sm text-body-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="font-label-md text-label-md text-on-surface-variant"
                                for="password_confirmation">Confirm New Password</label>
                            <input id="password_confirmation" name="password_confirmation"
                                class="w-full bg-surface-variant/40 border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all"
                                placeholder="Confirm password" type="password" />
                        </div>
                    </div>
                    <div class="mt-6">
                        <button
                            class="bg-primary text-on-primary px-6 py-2.5 rounded-lg font-label-md text-label-md hover:brightness-110 active:scale-95 transition-all"
                            type="submit">
                            Update Password
                        </button>
                    </div>
                </form>
            </section>
        </div>
        <!-- Right Column: Account Summary -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Profile Summary Card -->
            <div class="bg-surface-container rounded-xl border border-outline-variant/10 overflow-hidden">
                <div class="p-6">
                    <h4 class="font-headline-sm text-headline-sm mb-1">{{ $user->name }}</h4>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mb-4">{{ $user->email }}</p>
                    @if ($user->profile?->institution)
                        <p class="font-body-sm text-body-sm text-on-surface-variant">
                            {{ $user->profile->institution }}
                            @if ($user->profile?->department)
                                · {{ $user->profile->department }}
                            @endif
                        </p>
                    @endif
                </div>
            </div>
            <!-- Danger Zone -->
            <div class="p-6 border border-error/20 bg-error-container/5 rounded-xl">
                <h4 class="font-label-md text-label-md text-error mb-2">Danger Zone</h4>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-4">Deleting your account is
                    permanent. All course data will be lost.</p>
                <form method="POST" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <button
                        class="w-full py-2.5 border border-error/30 text-error hover:bg-error/10 rounded-lg font-label-md text-label-md transition-all">
                        Delete Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
