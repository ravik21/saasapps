<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827;">
            Quizzes
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @forelse ($courses as $course)
            <a href="{{ route('training.quizzes.course', $course) }}" class="admin-card d-block p-4 p-lg-5 mb-3 text-decoration-none" style="color: inherit;" aria-labelledby="course-{{ $course->id }}-title">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        @if ($course->technology)
                            <div class="badge-count-pill mb-2">{{ $course->technology }}</div>
                        @endif
                        <h2 id="course-{{ $course->id }}-title" class="editorial-title mb-1" style="font-size: 1.5rem; color: #0F172A;">
                            {{ $course->title }}
                        </h2>
                    </div>
                    <span class="btn-action-edit">View chapter quizzes &rarr;</span>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6 col-lg-4">
                        <div class="small text-muted">Total chapters</div>
                        <div class="fw-semibold">{{ $course->total_chapters }} {{ Str::plural('chapter', $course->total_chapters) }}</div>
                    </div>
                    <div class="col-6 col-lg-4">
                        <div class="small text-muted">Available quizzes</div>
                        <div class="fw-semibold">{{ $course->available_quizzes }} {{ Str::plural('quiz', $course->available_quizzes) }}</div>
                    </div>
                    <div class="col-12 col-lg-4">
                        <div class="small text-muted">Quiz completion</div>
                        <div class="fw-semibold">{{ $course->completed_quizzes }} of {{ $course->available_quizzes }} completed</div>
                    </div>
                </div>

                <div class="progress" role="progressbar" aria-label="{{ $course->title }} quiz completion" aria-valuenow="{{ $course->quiz_progress_percentage }}" aria-valuemin="0" aria-valuemax="100" style="height: 6px;">
                    <div class="progress-bar" style="width: {{ $course->quiz_progress_percentage }}%;"></div>
                </div>
            </a>
        @empty
            <div class="admin-card p-5 text-center">
                <h2 class="editorial-title mb-2" style="font-size: 1.35rem;">No enrolled courses</h2>
                <p class="text-muted mb-3">Chapter quizzes will appear here when courses are assigned to you.</p>
                <a href="{{ route('training.my-courses') }}" class="btn-primary-pill">View My Courses</a>
            </div>
        @endforelse
    </div>
</x-trainee-layout>
