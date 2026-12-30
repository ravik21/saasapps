<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Trainees') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <!-- Breadcrumb & Action -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}">Home</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('admin.training.index') }}">Training Management</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Trainees</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center">
                <a href="{{ route('admin.training.trainees.create') }}" class="btn-primary-pill">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Add Trainee</span>
                </a>
            </div>
        </div>

        <!-- Trainees Card -->
        <div class="admin-card">
            <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                        Trainee Directory
                    </h2>
                    <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                        Users with the Trainee role and their learning account status.
                    </p>
                </div>
                <span class="badge-count-pill">
                    {{ $trainees->total() }} {{ Str::plural('trainee', $trainees->total()) }}
                </span>
            </div>

            <!-- Search & Status Filter -->
            <div class="p-4 border-bottom" style="border-color: #F1F5F9 !important; background-color: #FAFBFC;">
                <form method="GET" action="{{ route('admin.training.trainees') }}" class="row g-3 align-items-end">
                    <div class="col-md-6 col-lg-5">
                        <label for="trainee-search" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                            Search Trainees
                        </label>
                        <input type="text"
                               id="trainee-search"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Search by name, email, or designation..."
                               class="form-control rounded-3"
                               style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                    </div>
                    <div class="col-md-4 col-lg-4">
                        <label for="trainee-status" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">
                            Account Status
                        </label>
                        <select id="trainee-status"
                                name="status"
                                class="form-select rounded-3"
                                style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All Statuses</option>
                            <option value="active" @selected($status === 'active')>Verified / Active</option>
                            <option value="pending" @selected($status === 'pending')>Pending Verification</option>
                        </select>
                    </div>
                    <div class="col-md-2 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">
                            Filter
                        </button>
                        @if ($search !== '' || $status !== '')
                            <a href="{{ route('admin.training.trainees') }}" class="btn-action-edit text-nowrap" style="padding: 8px 14px !important;">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Trainees Table -->
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 64px;">Avatar</th>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Designation</th>
                            <th scope="col">Account Status</th>
                            <th scope="col">Assigned Courses</th>
                            <th scope="col">Joined</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($trainees as $trainee)
                            @php $courseCount = $assignedCounts[$trainee->id] ?? 0; @endphp
                            <tr>
                                <td>
                                    <img src="{{ $trainee->avatar ?: '/images/avatar.png' }}"
                                         alt="{{ $trainee->name }}"
                                         class="rounded-circle object-fit-cover border"
                                         style="width: 38px; height: 38px; border-color: #E2E8F0 !important;"
                                         onerror="this.src='/images/avatar.png';">
                                </td>
                                <td class="fw-semibold" style="color: #0F172A;">{{ $trainee->name }}</td>
                                <td style="color: #475569;">{{ $trainee->email }}</td>
                                <td style="color: #64748B;">{{ $trainee->designation ?: 'Trainee' }}</td>
                                <td>
                                    @if ($trainee->email_verified_at)
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11.5px; font-weight: 500;">
                                            Active
                                        </span>
                                    @else
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; font-size: 11.5px; font-weight: 500;">
                                            Pending Verification
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.training.enrollments', ['trainee' => $trainee->id]) }}" class="badge-count-pill text-decoration-none text-nowrap" style="font-size: 11.5px;">
                                        {{ $courseCount }} assigned
                                    </a>
                                </td>
                                <td style="color: #64748B; font-size: 13px;">
                                    {{ $trainee->created_at?->format('M d, Y') }}
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center flex-nowrap gap-1.5">
                                        <a href="{{ route('admin.training.enrollments.create', ['trainee' => $trainee->id]) }}" class="btn-action-edit" style="font-size: 12px !important;">
                                            Enroll
                                        </a>
                                        <a href="{{ route('admin.training.trainees.edit', $trainee) }}"
                                           class="btn-action-edit d-inline-flex align-items-center justify-content-center"
                                           style="padding: 6px 8px !important; line-height: 1;"
                                           title="Edit Trainee"
                                           aria-label="Edit Trainee">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                            </svg>
                                        </a>
                                        <button type="button"
                                                class="btn-action-delete d-inline-flex align-items-center justify-content-center"
                                                style="padding: 6px 8px !important; line-height: 1;"
                                                title="Delete Trainee"
                                                aria-label="Delete Trainee"
                                                @click="$dispatch('open-delete-modal', {
                                                    action: '{{ route('admin.training.trainees.destroy', $trainee) }}',
                                                    title: 'Delete Trainee?',
                                                    buttonText: 'Delete Trainee',
                                                    message: 'Are you sure you want to delete <strong>{{ e($trainee->name) }}</strong>? Their enrollments and progress records will also be removed.'
                                                })">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-5 text-center">
                                    <h3 class="editorial-title mb-1" style="font-size: 1.2rem; color: #0F172A;">No trainees found</h3>
                                    <p class="text-muted mx-auto mb-3" style="font-size: 13px; max-width: 440px; color: #64748B !important;">
                                        No users with the Trainee role match your current filter.
                                    </p>
                                    <a href="{{ route('admin.training.trainees.create') }}" class="btn-primary-pill">
                                        <span>Add Trainee</span>
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($trainees->hasPages())
                <div class="p-3 border-top" style="border-color: #F1F5F9 !important;">
                    {{ $trainees->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
