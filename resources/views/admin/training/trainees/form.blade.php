<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ $trainee->exists ? 'Edit Trainee' : 'Add Trainee' }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.trainees') }}">Trainees</a></li>
                    <li class="breadcrumb-item active">{{ $trainee->exists ? $trainee->name : 'New Trainee' }}</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.trainees') }}" class="btn-action-edit">&larr; Back to Trainees</a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-1" style="font-size: 1.35rem;">
                    {{ $trainee->exists ? 'Trainee Account Details' : 'Create Trainee Account' }}
                </h2>
                <p class="mb-0 text-muted" style="font-size: 13px;">
                    Accounts created here are automatically assigned the <strong>Trainee</strong> role and routed to the Trainee Learning Portal on login.
                </p>
            </div>

            <form method="POST"
                  action="{{ $trainee->exists ? route('admin.training.trainees.update', $trainee) : route('admin.training.trainees.store') }}"
                  class="p-4">
                @csrf
                @if ($trainee->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold small text-uppercase">Full Name *</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $trainee->name) }}" required class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('name')" />
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold small text-uppercase">Email Address *</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $trainee->email) }}" required class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('email')" />
                    </div>

                    <div class="col-md-6">
                        <label for="designation" class="form-label fw-semibold small text-uppercase">Designation</label>
                        <input type="text" id="designation" name="designation" value="{{ old('designation', $trainee->designation ?: 'Trainee') }}" class="form-control rounded-3" placeholder="e.g. Junior Developer Trainee">
                        <x-input-error class="mt-1" :messages="$errors->get('designation')" />
                    </div>

                    <div class="col-md-6 d-flex align-items-end pb-2">
                        <label class="form-check-label d-flex align-items-center gap-2">
                            <input type="hidden" name="mark_verified" value="0">
                            <input type="checkbox" name="mark_verified" value="1" class="form-check-input"
                                   @checked(old('mark_verified', $trainee->exists ? (bool) $trainee->email_verified_at : true))>
                            <span>Mark account as Active / Verified</span>
                        </label>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold small text-uppercase">
                            {{ $trainee->exists ? 'New Password (leave blank to keep current)' : 'Password *' }}
                        </label>
                        <input type="password" id="password" name="password" {{ $trainee->exists ? '' : 'required' }} class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('password')" />
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold small text-uppercase">
                            Confirm Password {{ $trainee->exists ? '' : '*' }}
                        </label>
                        <input type="password" id="password_confirmation" name="password_confirmation" {{ $trainee->exists ? '' : 'required' }} class="form-control rounded-3">
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                    <a href="{{ route('admin.training.trainees') }}" class="btn-action-edit">Cancel</a>
                    <button type="submit" class="btn-primary-pill border-0">
                        {{ $trainee->exists ? 'Save Trainee' : 'Create Trainee' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
