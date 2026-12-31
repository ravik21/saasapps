<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ __('Quizzes') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Quizzes</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.quizzes.create') }}" class="btn-primary-pill">
                + Create Quiz
            </a>
        </div>

        @forelse ($courses as $course)
            <a href="{{ route('admin.training.quizzes.course', $course) }}" class="admin-card d-block p-4 p-lg-5 mb-3 text-decoration-none" style="color: inherit;" aria-labelledby="course-{{ $course->id }}-title">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            @if ($course->technology)
                                <span class="badge-count-pill">{{ $course->technology }}</span>
                            @endif
                            @if ($course->isPublished())
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Published</span>
                            @else
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px;">Draft</span>
                            @endif
                        </div>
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
                        <div class="small text-muted">Total quizzes</div>
                        <div class="fw-semibold">
                            {{ $course->total_quizzes }} {{ Str::plural('quiz', $course->total_quizzes) }}
                            @if ($course->other_quizzes_count > 0)
                                <span class="small fw-normal text-muted">({{ $course->chapter_quizzes_count }} chapter, {{ $course->other_quizzes_count }} other)</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-12 col-lg-4">
                        <div class="small text-muted">Quiz status</div>
                        <div class="fw-semibold">{{ $course->published_quizzes }} published &middot; {{ $course->draft_quizzes }} draft</div>
                    </div>
                </div>

                <div class="progress" role="progressbar" aria-label="{{ $course->title }} published quizzes" aria-valuenow="{{ $course->quiz_published_percentage }}" aria-valuemin="0" aria-valuemax="100" style="height: 6px;">
                    <div class="progress-bar" style="width: {{ $course->quiz_published_percentage }}%;"></div>
                </div>
            </a>
        @empty
            <div class="admin-card p-5 text-center">
                <h2 class="editorial-title mb-2" style="font-size: 1.35rem;">No courses found</h2>
                <p class="text-muted mb-3">Course quizzes will appear here dynamically as courses are added.</p>
                <a href="{{ route('admin.training.quizzes.create') }}" class="btn-primary-pill">+ Create Quiz</a>
            </div>
        @endforelse
    </div>
</x-app-layout>
