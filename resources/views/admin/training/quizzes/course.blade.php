<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ $course->title }} Quizzes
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
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" role="alert" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 13.5px;">
                <span>{{ session('error') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.index') }}">Training Management</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.index') }}">Quizzes</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $course->title }}</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.training.quizzes.index') }}" class="btn-action-edit">&larr; All Courses</a>
                <a href="{{ route('admin.training.quizzes.create', ['course' => $course->id]) }}" class="btn-primary-pill">+ Create Quiz</a>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    @if ($course->technology)
                        <span class="badge-count-pill">{{ $course->technology }}</span>
                    @endif
                    @if ($course->isPublished())
                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Course Published</span>
                    @else
                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px;">Course Draft</span>
                    @endif
                </div>
                <h2 class="editorial-title mb-1" style="font-size: 1.5rem;">Chapter quizzes</h2>
                <p class="text-muted mb-0">
                    {{ $totalChapters }} {{ Str::plural('chapter', $totalChapters) }}
                    &middot; {{ $totalQuizzes }} {{ Str::plural('quiz', $totalQuizzes) }}
                    &middot; {{ $publishedQuizzes }} published
                    &middot; {{ $draftQuizzes }} draft
                </p>
            </div>
        </div>

        <!-- Filters -->
        <div class="admin-card p-3 mb-4">
            <form method="GET" action="{{ route('admin.training.quizzes.course', $course) }}" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-uppercase">Search</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Module, chapter, or quiz title..." class="form-control rounded-3">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-uppercase">Status</label>
                    <select name="status" class="form-select rounded-3">
                        <option value="">All</option>
                        <option value="available" @selected($activeStatus === 'available')>Available</option>
                        <option value="published" @selected($activeStatus === 'published')>Published</option>
                        <option value="draft" @selected($activeStatus === 'draft')>Draft</option>
                        <option value="unavailable" @selected($activeStatus === 'unavailable')>Unavailable</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Filter</button>
                    <a href="{{ route('admin.training.quizzes.course', $course) }}" class="btn-action-edit">Reset</a>
                </div>
            </form>
        </div>

        <!-- Non-Chapter (Course / Module Level) Quizzes -->
        @if ($otherQuizzes->isNotEmpty())
            <section class="admin-card p-4 p-lg-5 mb-3" aria-labelledby="course-level-quizzes">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h3 id="course-level-quizzes" class="editorial-title mb-0" style="font-size: 1.2rem;">Course &amp; Module Quizzes</h3>
                    <span class="badge-count-pill">{{ $otherQuizzes->count() }} {{ Str::plural('quiz', $otherQuizzes->count()) }}</span>
                </div>

                @foreach ($otherQuizzes as $quiz)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <div class="small text-muted mb-1">
                                {{ $quiz->module ? 'Module: '.$quiz->module->title : 'Course-level quiz' }}
                            </div>
                            <a href="{{ route('admin.training.quizzes.show', $quiz) }}" class="fw-semibold text-decoration-none" style="color: #0F172A;">
                                {{ $quiz->title }}
                            </a>
                            <div class="small text-muted mt-1">
                                {{ $quiz->questions_count }} {{ Str::plural('question', $quiz->questions_count) }}
                                &middot; {{ $quiz->total_marks }} marks (Pass: {{ $quiz->passing_marks }})
                                &middot; {{ $quiz->attempts_count }} {{ Str::plural('attempt', $quiz->attempts_count) }}
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($quiz->isPublished())
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Published</span>
                            @else
                                <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px;">Draft</span>
                            @endif

                            <a href="{{ route('admin.training.quizzes.show', $quiz) }}" class="btn-action-edit" style="font-size: 12px !important;">View</a>
                            @if ($quiz->attempts_count === 0)
                                <a href="{{ route('admin.training.quizzes.edit', $quiz) }}" class="btn-action-edit" style="font-size: 12px !important;">Edit</a>
                                <form method="POST" action="{{ route('admin.training.quizzes.toggle-publish', $quiz) }}" class="m-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-action-edit" style="font-size: 12px !important;">
                                        {{ $quiz->isPublished() ? 'Unpublish' : 'Publish' }}
                                    </button>
                                </form>
                            @else
                                <span class="small text-muted">Locked: attempts exist</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <!-- Chapter-Wise Quizzes Grouped by Module -->
        @forelse ($moduleGroups as $group)
            <section class="admin-card p-4 p-lg-5 mb-3" aria-labelledby="module-{{ $group->module->id }}-quizzes">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h3 id="module-{{ $group->module->id }}-quizzes" class="editorial-title mb-0" style="font-size: 1.2rem;">
                        {{ $group->module->title }}
                    </h3>
                    @if ($group->module->isPublished())
                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Module Published</span>
                    @else
                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; font-size: 11px;">Module Draft</span>
                    @endif
                </div>

                @forelse ($group->chapters as $chapter)
                    @php
                        $quiz = $chapter->quiz;
                        $statusStyle = match ($chapter->status) {
                            'Available' => 'background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;',
                            'Published' => 'background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;',
                            'Draft' => 'background-color: #FFFBEB; color: #92400E; border: 1px solid #FDE68A;',
                            default => 'background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0;',
                        };
                    @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 py-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <div class="small text-muted mb-1">
                                Chapter {{ $chapter->chapter_number }}
                                @if (! $chapter->lesson->isPublished())
                                    &middot; Lesson Draft
                                @endif
                            </div>
                            <div class="fw-semibold" style="color: #0F172A;">{{ $chapter->lesson->title }}</div>
                            @if ($quiz)
                                <div class="small text-muted mt-1">
                                    {{ $quiz->questions_count }} {{ Str::plural('question', $quiz->questions_count) }}
                                    &middot; {{ $quiz->total_marks }} marks (Pass: {{ $quiz->passing_marks }})
                                    &middot; {{ $quiz->attempts_count }} {{ Str::plural('attempt', $quiz->attempts_count) }}
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge rounded-pill px-2.5 py-1" style="{{ $statusStyle }} font-size: 11px;">{{ $chapter->status }}</span>

                            @if ($quiz)
                                <a href="{{ route('admin.training.quizzes.show', $quiz) }}" class="btn-action-edit" style="font-size: 12px !important;">View</a>
                                @if ($quiz->attempts_count === 0)
                                    <a href="{{ route('admin.training.quizzes.edit', $quiz) }}" class="btn-action-edit" style="font-size: 12px !important;">Edit</a>
                                    <form method="POST" action="{{ route('admin.training.quizzes.toggle-publish', $quiz) }}" class="m-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-action-edit" style="font-size: 12px !important;">
                                            {{ $quiz->isPublished() ? 'Unpublish' : 'Publish' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="small text-muted">Locked: attempts exist</span>
                                @endif
                            @else
                                <form method="POST" action="{{ route('admin.training.quizzes.chapters.store', [$chapter->course, $chapter->module, $chapter->lesson]) }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn-action-edit" style="font-size: 12px !important;">Create Draft</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">No chapters are available in this module.</p>
                @endforelse
            </section>
        @empty
            <div class="admin-card p-5 text-center">
                <h2 class="editorial-title mb-2" style="font-size: 1.35rem;">No matching chapters</h2>
                <p class="text-muted mb-0">
                    @if ($search !== '' || $activeStatus !== '')
                        No chapters match your current search or status filter.
                    @else
                        Chapter quizzes will appear here dynamically as modules and chapters are added to this course.
                    @endif
                </p>
            </div>
        @endforelse
    </div>
</x-app-layout>
