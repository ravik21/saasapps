<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('My Profile') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('status') === 'profile-updated')
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>Your profile information has been updated.</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <div class="row g-4">
            <!-- Editable Profile Details -->
            <div class="col-lg-7">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h2 class="editorial-title mb-1" style="font-size: 1.3rem; letter-spacing: -0.02em;">
                            Personal Information
                        </h2>
                        <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                            Update your permitted account details.
                        </p>
                    </div>
                    <div class="p-4">
                        <form method="POST" action="{{ route('training.profile.update') }}" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                                    Full Name
                                </label>
                                <input type="text"
                                       id="name"
                                       name="name"
                                       value="{{ old('name', $user->name) }}"
                                       required
                                       autocomplete="name"
                                       class="form-control rounded-3"
                                       style="border-color: #E2E8F0; font-size: 14px; padding: 10px 14px;">
                                <x-input-error class="mt-1" :messages="$errors->get('name')" />
                            </div>

                            <div class="mb-4">
                                <label for="email" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                                    Email Address
                                </label>
                                <input type="email"
                                       id="email"
                                       name="email"
                                       value="{{ old('email', $user->email) }}"
                                       required
                                       autocomplete="username"
                                       class="form-control rounded-3"
                                       style="border-color: #E2E8F0; font-size: 14px; padding: 10px 14px;">
                                <x-input-error class="mt-1" :messages="$errors->get('email')" />
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn-primary-pill border-0">
                                    <span>Save Changes</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Read-Only Account Information -->
            <div class="col-lg-5">
                <div class="admin-card h-100">
                    <div class="admin-card-header">
                        <h2 class="editorial-title mb-1" style="font-size: 1.3rem; letter-spacing: -0.02em;">
                            Account Information
                        </h2>
                        <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                            Your trainee profile summary and joining details.
                        </p>
                    </div>
                    <div class="p-4">
                        <div class="d-flex align-items-center gap-3 pb-4 mb-4 border-bottom" style="border-color: #F1F5F9 !important;">
                            <img src="{{ $user->avatar ?: '/images/avatar.png' }}"
                                 alt="{{ $user->name }}"
                                 class="rounded-circle object-fit-cover border"
                                 style="width: 56px; height: 56px; border-color: #E2E8F0 !important;"
                                 onerror="this.src='/images/avatar.png';">
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate" style="font-size: 15px; color: #0F172A;">{{ $user->name }}</div>
                                <div class="text-truncate" style="font-size: 13px; color: #64748B;">{{ $user->email }}</div>
                            </div>
                        </div>

                        <dl class="row mb-0 g-3" style="font-size: 13.5px;">
                            @if (!empty($user->phone))
                                <dt class="col-5 text-muted fw-medium">Phone</dt>
                                <dd class="col-7 text-dark mb-0">{{ $user->phone }}</dd>
                            @endif

                            <dt class="col-5 text-muted fw-medium">Designation</dt>
                            <dd class="col-7 text-dark mb-0">{{ $user->designation ?: 'Trainee' }}</dd>

                            <dt class="col-5 text-muted fw-medium">Joining Date</dt>
                            <dd class="col-7 text-dark mb-0">{{ $user->created_at?->format('M d, Y') ?? 'N/A' }}</dd>

                            <dt class="col-5 text-muted fw-medium">Portal Role</dt>
                            <dd class="col-7 mb-0">
                                <span class="badge-count-pill" style="font-size: 11.5px;">Trainee</span>
                            </dd>

                            <dt class="col-5 text-muted fw-medium">Account Status</dt>
                            <dd class="col-7 mb-0">
                                @if ($user->email_verified_at)
                                    <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11.5px; font-weight: 500;">
                                        Verified
                                    </span>
                                @else
                                    <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11.5px; font-weight: 500;">
                                        Active
                                    </span>
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-trainee-layout>
