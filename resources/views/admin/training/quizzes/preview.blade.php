<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            Preview: {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex justify-content-between align-items-center py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.index') }}">Quizzes</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.show', $quiz) }}">{{ $quiz->title }}</a></li>
                    <li class="breadcrumb-item active">Preview</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.quizzes.show', $quiz) }}" class="btn-action-edit">&larr; Back to Builder</a>
        </div>

        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="editorial-title mb-0" style="font-size: 1.5rem;">{{ $quiz->title }}</h2>
                <div class="d-flex gap-2">
                    <span class="badge-count-pill">{{ $quiz->time_limit_minutes > 0 ? $quiz->time_limit_minutes . ' mins' : 'Untimed' }}</span>
                    <span class="badge-count-pill">Total Marks: {{ $quiz->total_marks }}</span>
                    <span class="badge-count-pill">Pass: {{ $quiz->passing_marks }}</span>
                </div>
            </div>
            @if ($quiz->description)
                <p class="text-muted mb-0">{{ $quiz->description }}</p>
            @endif
        </div>

        @forelse ($quiz->questions as $idx => $question)
            <div class="admin-card p-4 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold small text-uppercase text-muted">Question {{ $idx + 1 }} &middot; {{ $question->typeLabel() }}</span>
                    <span class="badge-count-pill">{{ $question->marks }} {{ Str::plural('mark', $question->marks) }}</span>
                </div>
                <p class="fw-medium mb-3" style="font-size: 15px; color: #0F172A; white-space: pre-line;">{{ $question->question_text }}</p>

                @if ($question->question_type === 'single_choice')
                    <div class="d-flex flex-column gap-2">
                        @foreach ($question->options as $opt)
                            <label class="p-2.5 rounded-3 border d-flex align-items-center gap-2 bg-white">
                                <input type="radio" disabled name="preview_q_{{ $question->id }}" @checked($opt->is_correct)>
                                <span>{{ $opt->option_text }}</span>
                                @if ($opt->is_correct)
                                    <span class="small fw-semibold text-success ms-auto">Correct answer</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                @elseif ($question->question_type === 'multiple_choice')
                    <div class="d-flex flex-column gap-2">
                        @foreach ($question->options as $opt)
                            <label class="p-2.5 rounded-3 border d-flex align-items-center gap-2 bg-white">
                                <input type="checkbox" disabled>
                                <span>{{ $opt->option_text }}</span>
                            </label>
                        @endforeach
                    </div>
                @elseif ($question->question_type === 'true_false')
                    <div class="d-flex gap-3">
                        <label class="p-2.5 px-4 rounded-3 border d-flex align-items-center gap-2 bg-white">
                            <input type="radio" disabled name="preview_tf_{{ $question->id }}">
                            <span>True</span>
                        </label>
                        <label class="p-2.5 px-4 rounded-3 border d-flex align-items-center gap-2 bg-white">
                            <input type="radio" disabled name="preview_tf_{{ $question->id }}">
                            <span>False</span>
                        </label>
                    </div>
                @else
                    <textarea class="form-control rounded-3" rows="3" disabled placeholder="Trainee response area..."></textarea>
                @endif
                @if ($question->explanation)
                    <div class="mt-3 p-3 rounded-3" style="background-color: #F8FAFC;">
                        <div class="small fw-semibold mb-1">Explanation</div>
                        <p class="small text-muted mb-0">{{ $question->explanation }}</p>
                    </div>
                @endif
                @if ($quiz->is_chapter_quiz && $question->admin_source_excerpt)
                    <div class="mt-2 small text-muted"><strong>Chapter evidence:</strong> {{ $question->admin_source_excerpt }}</div>
                @endif
            </div>
        @empty
            <div class="admin-card p-5 text-center text-muted">No questions in this quiz yet.</div>
        @endforelse
    </div>
</x-app-layout>
