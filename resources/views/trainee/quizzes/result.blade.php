<x-trainee-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.65rem; font-weight: 400; color: #111827;">
            Quiz Result: {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="mb-4 p-3 rounded-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; font-size: 13.5px;">
                {{ session('warning') }}
            </div>
        @endif

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb admin-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses') }}">My Courses</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.show', $course) }}">{{ $course->title }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('training.my-courses.quizzes.show', [$course, $quiz]) }}">{{ $quiz->title }}</a></li>
                <li class="breadcrumb-item active">Attempt #{{ $attempt->attempt_number }} Result</li>
            </ol>
        </nav>

        <!-- Result Summary Card -->
        <div class="admin-card p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-md-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge-count-pill">Attempt #{{ $attempt->attempt_number }}</span>
                        @if ($attempt->status === \App\Models\TrainingQuizAttempt::STATUS_PENDING_REVIEW)
                            <span class="badge rounded-pill px-3 py-1" style="background-color: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; font-size: 11.5px;">
                                Pending Instructor Review
                            </span>
                        @elseif ($attempt->is_passed)
                            <span class="badge rounded-pill px-3 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11.5px;">
                                ✓ Passed
                            </span>
                        @else
                            <span class="badge rounded-pill px-3 py-1" style="background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; font-size: 11.5px;">
                                Not Passed
                            </span>
                        @endif
                    </div>

                    <h2 class="editorial-title mb-2" style="font-size: 1.75rem;">{{ $quiz->title }}</h2>
                    <p class="text-muted mb-3 small">
                        Submitted {{ $attempt->submitted_at?->format('M d, Y H:i') }}
                        &middot; Passing Marks: {{ $quiz->passing_marks }} / {{ $attempt->total_marks }}
                    </p>

                    @if ($attempt->feedback)
                        <div class="p-3 rounded-3 border mb-3 small" style="background-color: #F8FAFC;">
                            <strong>Instructor Feedback:</strong> {{ $attempt->feedback }}
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('training.my-courses.quizzes.show', [$course, $quiz]) }}" class="btn-primary-pill">
                            Back to Quiz
                        </a>
                        <a href="{{ route('training.my-courses.show', $course) }}" class="btn-action-edit">
                            Back to Course
                        </a>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="p-4 rounded-3 border text-center" style="background-color: #FAFBFC; border-color: #E2E8F0 !important;">
                        <div class="small text-uppercase fw-semibold text-muted mb-1">Your Score</div>
                        <div class="editorial-title text-dark mb-1" style="font-size: 2.5rem; line-height: 1.1;">
                            {{ $attempt->score }} <span class="fs-5 text-muted">/ {{ $attempt->total_marks }}</span>
                        </div>
                        <div class="fw-semibold text-muted">{{ number_format($attempt->percentage, 1) }}%</div>
                    </div>
                </div>
            </div>
        </div>

        @if ($quiz->show_results_after_submission)
            @foreach ($questions as $idx => $question)
                @php
                    $answer = $answersByQuestion->get($question->id);
                @endphp
                <div class="admin-card p-4 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small text-uppercase text-muted">Question {{ $idx + 1 }} &middot; {{ $question->typeLabel() }}</span>
                        <span class="badge-count-pill">
                            @if ($answer && $answer->needs_manual_review)
                                Pending Review ({{ $question->marks }} marks)
                            @else
                                {{ $answer?->marks_awarded ?? 0 }} / {{ $question->marks }} marks
                            @endif
                        </span>
                    </div>

                    <p class="fw-medium mb-3" style="white-space: pre-line;">{{ $question->question_text }}</p>

                    @if (in_array($question->question_type, ['single_choice', 'multiple_choice'], true))
                        @php $selectedIds = collect($answer?->selected_option_ids ?? [])->map(fn ($v) => (int) $v); @endphp
                        <div class="d-flex flex-column gap-1.5">
                            @foreach ($question->options as $opt)
                                @php
                                    $isSelected = $selectedIds->contains((int) $opt->id);
                                    $showCorrect = $quiz->show_correct_answers && $opt->is_correct;
                                @endphp
                                <div class="p-2.5 rounded-2 border small d-flex justify-content-between"
                                     style="{{ $showCorrect ? 'background-color: #ECFDF5; border-color: #A7F3D0 !important;' : ($isSelected ? 'background-color: #F8FAFC; border-color: #94A3B8 !important;' : 'background-color: #FFFFFF;') }}">
                                    <span>{{ $isSelected ? '● ' : '○ ' }}{{ $opt->option_text }}</span>
                                    <div>
                                        @if ($isSelected)
                                            <span class="badge bg-dark text-white rounded-pill me-1" style="font-size: 10px;">Your Answer</span>
                                        @endif
                                        @if ($showCorrect)
                                            <span class="text-success fw-semibold">✓ Correct</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($question->question_type === 'true_false')
                        <div class="small">
                            Your Answer:
                            <strong>{{ $answer && $answer->boolean_answer !== null ? ($answer->boolean_answer ? 'True' : 'False') : 'No answer' }}</strong>
                            @if ($quiz->show_correct_answers)
                                &middot; Correct Answer:
                                <strong class="text-success">{{ $question->true_false_answer ? 'True' : 'False' }}</strong>
                            @endif
                        </div>
                    @else
                        <div class="p-3 rounded-3 border bg-light small" style="white-space: pre-wrap;">{{ $answer?->text_answer ?: $answer?->code_answer ?: 'No answer submitted.' }}</div>
                        @if ($answer?->reviewer_feedback)
                            <div class="mt-2 small text-muted"><strong>Reviewer Note:</strong> {{ $answer->reviewer_feedback }}</div>
                        @endif
                    @endif
                </div>
            @endforeach
        @else
            <div class="admin-card p-4 text-center text-muted small">
                Detailed question breakdown is hidden for this quiz.
            </div>
        @endif
    </div>
</x-trainee-layout>
