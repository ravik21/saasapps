<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.75rem; font-weight: 400; color: #111827;">
            {{ $course->title }} Quizzes
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.quizzes.index') }}">Quizzes</a></li>
                <li class="breadcrumb-item active">{{ $course->title }}</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h2 class="editorial-title mb-1" style="font-size: 1.5rem;">Chapter quizzes</h2>
                <p class="text-muted mb-0">{{ $course->total_chapters }} {{ Str::plural('chapter', $course->total_chapters) }} &middot; {{ $course->available_quizzes }} {{ Str::plural('quiz', $course->available_quizzes) }} available</p>
            </div>
            <a href="{{ route('training.my-courses.show', $course) }}" class="btn-action-edit">Open Course</a>
        </div>

        @php $courseQuizzes = $course->chapterQuizzes->keyBy('training_lesson_id'); @endphp
        @php $chapterNumber = 0; @endphp
        @forelse ($course->publishedModules as $module)
            <section class="admin-card p-4 p-lg-5 mb-3" aria-labelledby="module-{{ $module->id }}-quizzes">
                <h3 id="module-{{ $module->id }}-quizzes" class="editorial-title mb-2" style="font-size: 1.2rem;">{{ $module->title }}</h3>
                @forelse ($module->publishedLessons as $lesson)
                    @php
                        $chapterNumber++;
                        $quiz = $courseQuizzes->get($lesson->id);
                    @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <div class="small text-muted mb-1">Chapter {{ $chapterNumber }}</div>
                            <div class="fw-semibold" style="color: #0F172A;">{{ $lesson->title }}</div>
                            @if ($quiz && $quiz->attempt_history->isNotEmpty())
                                <div class="small text-muted mt-1">
                                    {{ $quiz->questions_count }} questions &middot; Last score: {{ $quiz->attempt_history->first()->score }}/{{ $quiz->attempt_history->first()->total_marks }}
                                </div>
                            @endif
                        </div>

                        @if ($quiz && $quiz->is_available)
                            <a href="{{ route('training.my-courses.quizzes.show', [$course, $quiz]) }}" class="btn-primary-pill">
                                Chapter {{ $chapterNumber }} Quiz &middot; {{ $quiz->is_completed ? 'Review / Retry' : 'Take Quiz' }} &rarr;
                            </a>
                        @elseif ($quiz)
                            <span class="badge-count-pill">Chapter {{ $chapterNumber }} Quiz locked until read</span>
                        @else
                            <span class="badge-count-pill">Chapter {{ $chapterNumber }} Quiz unavailable</span>
                        @endif
                    </div>
                @empty
                    <p class="text-muted mb-0">No published chapters are available in this module.</p>
                @endforelse
            </section>
        @empty
            <div class="admin-card p-5 text-center">
                <h2 class="editorial-title mb-2" style="font-size: 1.35rem;">No published chapters</h2>
                <p class="text-muted mb-0">Chapter quizzes will appear here when this course has published chapters.</p>
            </div>
        @endforelse
    </div>
</x-trainee-layout>