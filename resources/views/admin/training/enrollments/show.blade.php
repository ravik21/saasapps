<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            Enrollment Progress
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                {{ session('success') }}
            </div>
        @endif

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.enrollments') }}">Enrollments</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $enrollment->user?->name }} &mdash; {{ $enrollment->course?->title }}</li>
                </ol>
            </nav>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.training.enrollments.edit', $enrollment) }}" class="btn-action-edit">Edit Enrollment</a>
                <a href="{{ route('admin.training.enrollments') }}" class="btn-action-edit">&larr; Back</a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="admin-card p-4 h-100">
                    <h2 class="editorial-title mb-1" style="font-size: 1.4rem;">{{ $enrollment->course?->title }}</h2>
                    <p class="text-muted mb-3" style="font-size: 13.5px;">
                        Trainee: <strong class="text-dark">{{ $enrollment->user?->name }}</strong> ({{ $enrollment->user?->email }})
                    </p>
                    <div class="d-flex justify-content-between small mb-1" style="color: #475569;">
                        <span>{{ $courseProgress['completed_lessons'] }} of {{ $courseProgress['total_lessons'] }} published lessons completed</span>
                        <span class="fw-semibold text-dark">{{ $courseProgress['percentage'] }}%</span>
                    </div>
                    <div class="progress mb-3" style="height: 8px; background-color: #E2E8F0; border-radius: 999px;">
                        <div class="progress-bar bg-dark" style="width: {{ $courseProgress['percentage'] }}%; border-radius: 999px;"></div>
                    </div>
                    @if ($enrollment->notes)
                        <div class="p-3 rounded-3 mt-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px; color: #334155;">
                            <strong>Notes:</strong> {{ $enrollment->notes }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="admin-card p-4 h-100">
                    <h3 class="editorial-title mb-3" style="font-size: 1.15rem;">Enrollment Summary</h3>
                    <dl class="row mb-0 g-2" style="font-size: 13px;">
                        <dt class="col-6 text-muted">Status</dt>
                        <dd class="col-6 text-dark mb-0">{{ ucfirst($enrollment->status) }}</dd>
                        <dt class="col-6 text-muted">Assigned Date</dt>
                        <dd class="col-6 text-dark mb-0">{{ $enrollment->assigned_at?->format('M d, Y') }}</dd>
                        <dt class="col-6 text-muted">Target Date</dt>
                        <dd class="col-6 text-dark mb-0">{{ $enrollment->target_completion_date?->format('M d, Y') ?? 'Not set' }}</dd>
                        <dt class="col-6 text-muted">Completed Date</dt>
                        <dd class="col-6 text-dark mb-0">{{ $enrollment->completed_at?->format('M d, Y') ?? '—' }}</dd>
                        <dt class="col-6 text-muted">Assigned By</dt>
                        <dd class="col-6 text-dark mb-0">{{ $enrollment->assignedBy?->name ?? 'System' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="admin-card p-4">
            <h3 class="editorial-title mb-3" style="font-size: 1.25rem;">Module &amp; Lesson Breakdown</h3>
            @forelse ($modules as $module)
                @php $modStats = $module->progress_stats; @endphp
                <div class="mb-4 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: #F1F5F9 !important;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h4 class="editorial-title mb-0" style="font-size: 1.1rem;">{{ $module->title }}</h4>
                        <span class="badge-count-pill" style="font-size: 11px;">
                            {{ $modStats['completed_lessons'] }}/{{ $modStats['total_lessons'] }} ({{ $modStats['percentage'] }}%)
                        </span>
                    </div>
                    <ul class="list-unstyled ps-3 mb-0">
                        @foreach ($module->publishedLessons as $lesson)
                            @php $done = $completedLessonIds->contains($lesson->id); @endphp
                            <li class="py-1.5 d-flex justify-content-between align-items-center" style="font-size: 13.5px;">
                                <span style="color: {{ $done ? '#047857' : '#334155' }};">
                                    {{ $done ? '✓' : '○' }} {{ $lesson->title }}
                                </span>
                                <span class="badge-count-pill" style="font-size: 10.5px;">{{ $done ? 'Completed' : 'Pending' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-muted mb-0" style="font-size: 13px;">No published modules in this course.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
