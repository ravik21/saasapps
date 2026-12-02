<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            Edit Enrollment
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.enrollments') }}">Enrollments</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.enrollments.show', $enrollment) }}" class="btn-action-edit">&larr; Back</a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-1" style="font-size: 1.3rem;">
                    {{ $enrollment->user?->name }} &mdash; {{ $enrollment->course?->title }}
                </h2>
            </div>

            <form method="POST" action="{{ route('admin.training.enrollments.update', $enrollment) }}" class="p-4">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold small text-uppercase">Enrollment Status *</label>
                        <select id="status" name="status" class="form-select rounded-3" required>
                            @foreach (\App\Models\TrainingEnrollment::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $enrollment->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('status')" />
                    </div>

                    <div class="col-md-6">
                        <label for="target_completion_date" class="form-label fw-semibold small text-uppercase">Target Completion Date</label>
                        <input type="date" id="target_completion_date" name="target_completion_date" value="{{ old('target_completion_date', $enrollment->target_completion_date?->format('Y-m-d')) }}" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('target_completion_date')" />
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-semibold small text-uppercase">Administrative Notes</label>
                        <textarea id="notes" name="notes" rows="3" class="form-control rounded-3">{{ old('notes', $enrollment->notes) }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('notes')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top" style="border-color: #F1F5F9 !important;">
                    <a href="{{ route('admin.training.enrollments.show', $enrollment) }}" class="btn-action-edit">Cancel</a>
                    <button type="submit" class="btn-primary-pill border-0">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
