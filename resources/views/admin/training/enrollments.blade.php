<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Enrollments') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FEE2E2; color: #DC2626; font-size: 13.5px;">
                <span>{{ session('error') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <!-- Breadcrumb & Enroll Action -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Enrollments</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.enrollments.create') }}" class="btn-primary-pill">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Enroll Trainee</span>
            </a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="editorial-title mb-1" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                        Course Enrollments
                    </h2>
                    <p class="mb-0 text-muted" style="font-size: 13px; color: #64748B !important;">
                        Assign published courses to trainees, manage target dates, and track real-time completion progress.
                    </p>
                </div>
                <span class="badge-count-pill">
                    {{ $enrollments->total() }} {{ Str::plural('enrollment', $enrollments->total()) }}
                </span>
            </div>

            <!-- Search & Filters -->
            <div class="p-4 border-bottom" style="border-color: #F1F5F9 !important; background-color: #FAFBFC;">
                <form method="GET" action="{{ route('admin.training.enrollments') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="filter-search" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">Search</label>
                        <input type="text" id="filter-search" name="search" value="{{ $search }}" placeholder="Trainee or course..." class="form-control rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                    </div>
                    <div class="col-md-3">
                        <label for="filter-trainee" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">Trainee</label>
                        <select id="filter-trainee" name="trainee" class="form-select rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All Trainees</option>
                            @foreach ($trainees as $trainee)
                                <option value="{{ $trainee->id }}" @selected((string) $traineeId === (string) $trainee->id)>{{ $trainee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-course" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">Course</label>
                        <select id="filter-course" name="course" class="form-select rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All Courses</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((string) $courseId === (string) $course->id)>{{ $course->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filter-status" class="form-label fw-semibold text-uppercase mb-1" style="font-size: 11px; letter-spacing: 0.05em; color: #475569;">Status</label>
                        <select id="filter-status" name="status" class="form-select rounded-3" style="border-color: #E2E8F0; font-size: 13.5px; padding: 9px 14px;">
                            <option value="">All Statuses</option>
                            @foreach (\App\Models\TrainingEnrollment::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Filter</button>
                        @if ($search !== '' || $traineeId || $courseId || $status !== '')
                            <a href="{{ route('admin.training.enrollments') }}" class="btn-action-edit text-nowrap" style="padding: 8px 12px !important;">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Enrollments Table -->
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Trainee</th>
                            <th scope="col">Course</th>
                            <th scope="col">Progress</th>
                            <th scope="col">Status</th>
                            <th scope="col">Assigned Date</th>
                            <th scope="col">Target Date</th>
                            <th scope="col" class="text-end" style="width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            @php $progress = $enrollment->progress_summary; @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold" style="color: #0F172A;">{{ $enrollment->user?->name }}</div>
                                    <div style="font-size: 12px; color: #64748B;">{{ $enrollment->user?->email }}</div>
                                </td>
                                <td>
                                    <div class="fw-medium" style="color: #0F172A;">{{ $enrollment->course?->title }}</div>
                                    <span class="badge-count-pill" style="font-size: 10.5px;">{{ $enrollment->course?->technology }}</span>
                                </td>
                                <td style="min-width: 150px;">
                                    <div class="d-flex justify-content-between small mb-1" style="font-size: 11.5px; color: #475569;">
                                        <span>{{ $progress['completed_lessons'] }}/{{ $progress['total_lessons'] }} lessons</span>
                                        <span class="fw-semibold">{{ $progress['percentage'] }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px; background-color: #E2E8F0; border-radius: 999px;">
                                        <div class="progress-bar bg-dark" style="width: {{ $progress['percentage'] }}%; border-radius: 999px;"></div>
                                    </div>
                                </td>
                                <td>
                                    @if ($enrollment->isCompleted())
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11.5px;">Completed</span>
                                    @elseif ($enrollment->isActive())
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; font-size: 11.5px;">Active</span>
                                    @else
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 11.5px;">Cancelled</span>
                                    @endif
                                </td>
                                <td style="color: #64748B; font-size: 12.5px;">{{ $enrollment->assigned_at?->format('M d, Y') }}</td>
                                <td style="color: #64748B; font-size: 12.5px;">{{ $enrollment->target_completion_date?->format('M d, Y') ?? '—' }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1.5 flex-wrap justify-content-end">
                                        <a href="{{ route('admin.training.enrollments.show', $enrollment) }}" class="btn-action-edit" style="padding: 5px 10px !important; font-size: 12px !important;">Progress</a>
                                        <a href="{{ route('admin.training.enrollments.edit', $enrollment) }}" class="btn-action-edit" style="padding: 5px 10px !important; font-size: 12px !important;">Edit</a>
                                        @if ($enrollment->isActive())
                                            <form method="POST" action="{{ route('admin.training.enrollments.cancel', $enrollment) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1" style="font-size: 11.5px;">Cancel</button>
                                            </form>
                                        @elseif ($enrollment->isCancelled())
                                            <form method="POST" action="{{ route('admin.training.enrollments.reactivate', $enrollment) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1" style="font-size: 11.5px;">Reactivate</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-5 text-center">
                                    <h3 class="editorial-title mb-1" style="font-size: 1.2rem; color: #0F172A;">No enrollments found</h3>
                                    <p class="text-muted mx-auto mb-3" style="font-size: 13px; max-width: 460px;">
                                        Enroll a trainee in a published course to start tracking their learning progress.
                                    </p>
                                    <a href="{{ route('admin.training.enrollments.create') }}" class="btn-primary-pill">
                                        <span>Enroll Trainee</span>
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($enrollments->hasPages())
                <div class="p-3 border-top" style="border-color: #F1F5F9 !important;">
                    {{ $enrollments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
