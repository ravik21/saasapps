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

        <!-- Filters -->
        <div class="admin-card p-3 mb-4">
            <form method="GET" action="{{ route('admin.training.quizzes.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-uppercase">Search</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Quiz title..." class="form-control rounded-3">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-uppercase">Course</label>
                    <select name="course" class="form-select rounded-3">
                        <option value="">All Courses</option>
                        @foreach ($courses as $c)
                            <option value="{{ $c->id }}" @selected((string) $courseId === (string) $c->id)>{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-uppercase">Status</label>
                    <select name="status" class="form-select rounded-3">
                        <option value="">All</option>
                        <option value="published" @selected($status === 'published')>Published</option>
                        <option value="draft" @selected($status === 'draft')>Draft</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">Filter</button>
                    <a href="{{ route('admin.training.quizzes.index') }}" class="btn-action-edit">Reset</a>
                </div>
            </form>
        </div>

        <!-- Quizzes Table -->
        <div class="admin-card">
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Course / Scope</th>
                            <th>Questions</th>
                            <th>Marks (Pass)</th>
                            <th>Time / Attempts</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($quizzes as $quiz)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.training.quizzes.show', $quiz) }}" class="fw-semibold text-decoration-none" style="color: #0F172A;">
                                        {{ $quiz->title }}
                                    </a>
                                    <div class="small text-muted">{{ $quiz->attempts_count }} {{ Str::plural('attempt', $quiz->attempts_count) }}</div>
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $quiz->course?->title }}</div>
                                    <div class="small text-muted">
                                        @if ($quiz->lesson)
                                            {{ $quiz->module?->title }} &rsaquo; {{ $quiz->lesson->title }}
                                        @elseif ($quiz->module)
                                            Module: {{ $quiz->module->title }}
                                        @else
                                            Course-level
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-count-pill">{{ $quiz->questions_count }}</span>
                                </td>
                                <td>
                                    {{ $quiz->total_marks }} <span class="text-muted small">(Pass: {{ $quiz->passing_marks }})</span>
                                </td>
                                <td class="small text-muted">
                                    <div>{{ $quiz->time_limit_minutes > 0 ? $quiz->time_limit_minutes . ' mins' : 'Untimed' }}</div>
                                    <div>Max {{ $quiz->max_attempts }} {{ Str::plural('attempt', $quiz->max_attempts) }}</div>
                                </td>
                                <td>
                                    @if ($quiz->isPublished())
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Published</span>
                                    @else
                                        <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px;">Draft</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1.5">
                                        <a href="{{ route('admin.training.quizzes.show', $quiz) }}" class="btn-action-edit" style="font-size: 12px !important;">Questions</a>
                                        <a href="{{ route('admin.training.quizzes.edit', $quiz) }}" class="btn-action-edit" style="font-size: 12px !important;">Edit</a>
                                        <form method="POST" action="{{ route('admin.training.quizzes.toggle-publish', $quiz) }}" class="m-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-action-edit" style="font-size: 12px !important;">
                                                {{ $quiz->isPublished() ? 'Unpublish' : 'Publish' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-5 text-center text-muted">
                                    No quizzes found. <a href="{{ route('admin.training.quizzes.create') }}" class="text-dark fw-semibold">Create your first quiz</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($quizzes->hasPages())
                <div class="p-3 border-top">{{ $quizzes->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
