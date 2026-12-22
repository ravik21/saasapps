<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827;">
            {{ $quiz->title }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        @if (session('success'))
            <div class="mb-4 d-flex align-items-center justify-content-between p-3 rounded-3" style="background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; font-size: 13.5px;">
                <span>{{ session('success') }}</span>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()" aria-label="Close" style="font-size: 10px;"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-3" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 13.5px;">
                <div class="fw-semibold mb-1">Please fix the following errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.quizzes.index') }}">Quizzes</a></li>
                    <li class="breadcrumb-item active">{{ $quiz->title }}</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.training.quizzes.preview', $quiz) }}" class="btn-action-edit">Preview</a>
                <a href="{{ route('admin.training.quizzes.edit', $quiz) }}" class="btn-action-edit">Edit Settings</a>
                <form method="POST" action="{{ route('admin.training.quizzes.toggle-publish', $quiz) }}" class="m-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-primary-pill border-0">
                        {{ $quiz->isPublished() ? 'Unpublish' : 'Publish Quiz' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Quiz Summary Card -->
        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge-count-pill">{{ $quiz->course?->title }}</span>
                @if ($quiz->module)
                    <span class="badge-count-pill">Module: {{ $quiz->module->title }}</span>
                @endif
                @if ($quiz->lesson)
                    <span class="badge-count-pill">Lesson: {{ $quiz->lesson->title }}</span>
                @endif
                @if ($quiz->isPublished())
                    <span class="badge rounded-pill px-2.5 py-1" style="background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; font-size: 11px;">Published</span>
                @else
                    <span class="badge rounded-pill px-2.5 py-1" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px;">Draft</span>
                @endif
            </div>
            @if ($quiz->description)
                <p class="text-muted mb-3" style="font-size: 14px;">{{ $quiz->description }}</p>
            @endif
            <div class="row g-3 small text-muted">
                <div class="col-6 col-md-3">
                    <strong class="text-dark d-block">Total Marks</strong>
                    {{ $quiz->total_marks }} (Pass: {{ $quiz->passing_marks }})
                </div>
                <div class="col-6 col-md-3">
                    <strong class="text-dark d-block">Time Limit</strong>
                    {{ $quiz->time_limit_minutes > 0 ? $quiz->time_limit_minutes . ' minutes' : 'Untimed' }}
                </div>
                <div class="col-6 col-md-3">
                    <strong class="text-dark d-block">Max Attempts</strong>
                    {{ $quiz->max_attempts }}
                </div>
                <div class="col-6 col-md-3">
                    <strong class="text-dark d-block">Questions</strong>
                    {{ $quiz->questions->count() }}
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left: Question List -->
            <div class="col-lg-7">
                <div class="admin-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="editorial-title mb-0" style="font-size: 1.3rem;">Questions ({{ $quiz->questions->count() }})</h2>
                        <span class="small text-muted">Total: {{ $quiz->total_marks }} marks</span>
                    </div>

                    @forelse ($quiz->questions as $idx => $question)
                        <div class="p-3 rounded-3 border mb-3" style="border-color: #E2E8F0 !important; background-color: #FAFBFC;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-dark text-white rounded-pill">Q{{ $idx + 1 }}</span>
                                    <span class="badge-count-pill" style="font-size: 11px;">{{ $question->typeLabel() }}</span>
                                    <span class="badge-count-pill" style="font-size: 11px;">{{ $question->marks }} {{ Str::plural('mark', $question->marks) }}</span>
                                    @if ($question->topic)
                                        <span class="badge-count-pill" style="font-size: 11px;">{{ $question->topic }}</span>
                                    @endif
                                    @if ($question->question_type === 'multiple_choice' && $question->partial_marks)
                                        <span class="badge-count-pill" style="font-size: 11px;">Partial Marks</span>
                                    @endif
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    @if (! $loop->first)
                                        <form method="POST" action="{{ route('admin.training.quizzes.questions.reorder', $quiz) }}" class="m-0">
                                            @csrf
                                            @php
                                                $upOrder = $quiz->questions->pluck('id')->all();
                                                $tmp = $upOrder[$idx - 1];
                                                $upOrder[$idx - 1] = $upOrder[$idx];
                                                $upOrder[$idx] = $tmp;
                                            @endphp
                                            @foreach ($upOrder as $qid)
                                                <input type="hidden" name="order[]" value="{{ $qid }}">
                                            @endforeach
                                            <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Move Up">&uarr;</button>
                                        </form>
                                    @endif
                                    @if (! $loop->last)
                                        <form method="POST" action="{{ route('admin.training.quizzes.questions.reorder', $quiz) }}" class="m-0">
                                            @csrf
                                            @php
                                                $downOrder = $quiz->questions->pluck('id')->all();
                                                $tmp = $downOrder[$idx + 1];
                                                $downOrder[$idx + 1] = $downOrder[$idx];
                                                $downOrder[$idx] = $tmp;
                                            @endphp
                                            @foreach ($downOrder as $qid)
                                                <input type="hidden" name="order[]" value="{{ $qid }}">
                                            @endforeach
                                            <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Move Down">&darr;</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.training.quizzes.questions.destroy', [$quiz, $question]) }}" class="m-0" onsubmit="return confirm('Remove this question?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Delete">&times;</button>
                                    </form>
                                </div>
                            </div>

                            <p class="fw-medium mb-2" style="color: #0F172A; font-size: 14px; white-space: pre-line;">{{ $question->question_text }}</p>

                            @if (in_array($question->question_type, ['single_choice', 'multiple_choice'], true))
                                <ul class="list-unstyled mb-0 d-flex flex-column gap-1">
                                    @foreach ($question->options as $opt)
                                        <li class="px-2.5 py-1.5 rounded-2 small d-flex align-items-center justify-content-between"
                                            style="{{ $opt->is_correct ? 'background-color: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46;' : 'background-color: #FFFFFF; border: 1px solid #E2E8F0; color: #334155;' }}">
                                            <span>{{ $opt->option_text }}</span>
                                            @if ($opt->is_correct)
                                                <span class="fw-semibold" style="font-size: 11px;">✓ Correct</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif ($question->question_type === 'true_false')
                                <div class="small">
                                    Correct Answer:
                                    <span class="fw-semibold {{ $question->true_false_answer ? 'text-success' : 'text-danger' }}">
                                        {{ $question->true_false_answer ? 'True' : 'False' }}
                                    </span>
                                </div>
                            @elseif ($question->evaluation_guidance)
                                <div class="small text-muted p-2 rounded-2 bg-white border">
                                    <strong>Guidance:</strong> {{ $question->evaluation_guidance }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-4 text-center text-muted small">
                            No questions added yet. Use the Question Builder on the right to add MCQ, Multiple Choice, or True/False questions.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right: Question Builder -->
            <div class="col-lg-5">
                <div class="admin-card p-4"
                     x-data="{
                        type: '{{ old('question_type', 'single_choice') }}',
                        options: [
                            { option_text: '', is_correct: true },
                            { option_text: '', is_correct: false },
                            { option_text: '', is_correct: false },
                            { option_text: '', is_correct: false }
                        ],
                        correctIndex: 0,
                        addOption() {
                            this.options.push({ option_text: '', is_correct: false });
                        },
                        removeOption(i) {
                            if (this.options.length <= 2) return;
                            this.options.splice(i, 1);
                            if (this.correctIndex >= this.options.length) {
                                this.correctIndex = 0;
                            }
                        }
                     }">
                    <h2 class="editorial-title mb-3" style="font-size: 1.3rem;">Add Question</h2>

                    <form method="POST" action="{{ route('admin.training.quizzes.questions.store', $quiz) }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Question Type *</label>
                            <select name="question_type" x-model="type" class="form-select rounded-3" required>
                                @foreach (\App\Models\TrainingQuestion::TYPES as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label fw-semibold small text-uppercase">Topic (Optional)</label>
                                <input type="text" name="topic" value="{{ old('topic') }}" class="form-control rounded-3" placeholder="e.g. Syntax, Security">
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-semibold small text-uppercase">Marks *</label>
                                <input type="number" name="marks" min="1" value="{{ old('marks', 1) }}" required class="form-control rounded-3">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-uppercase">Question Text *</label>
                            <textarea name="question_text" rows="3" required class="form-control rounded-3" placeholder="Enter your question...">{{ old('question_text') }}</textarea>
                        </div>

                        <!-- Single Choice (MCQ) & Multiple Choice Options -->
                        <template x-if="type === 'single_choice' || type === 'multiple_choice'">
                            <div class="mb-3 p-3 rounded-3 border" style="background-color: #F8FAFC; border-color: #E2E8F0 !important;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold small text-uppercase" style="color: #475569;">
                                        Answer Options
                                        <span x-text="type === 'single_choice' ? '(Select 1 correct)' : '(Check all correct)'" class="text-lowercase fw-normal"></span>
                                    </span>
                                    <button type="button" @click="addOption()" class="btn btn-sm btn-outline-dark py-0 px-2">+ Option</button>
                                </div>

                                <div class="d-flex flex-column gap-2">
                                    <template x-for="(opt, idx) in options" :key="idx">
                                        <div class="d-flex align-items-center gap-2">
                                            <template x-if="type === 'single_choice'">
                                                <input type="radio"
                                                       name="correct_option"
                                                       :value="idx"
                                                       x-model="correctIndex"
                                                       class="form-check-input mt-0 flex-shrink-0"
                                                       title="Mark as correct">
                                            </template>
                                            <template x-if="type === 'multiple_choice'">
                                                <input type="checkbox"
                                                       :name="`options[${idx}][is_correct]`"
                                                       value="1"
                                                       x-model="opt.is_correct"
                                                       class="form-check-input mt-0 flex-shrink-0"
                                                       title="Mark as correct">
                                            </template>
                                            <input type="hidden" :name="`options[${idx}][key]`" :value="idx">
                                            <input type="text"
                                                   :name="`options[${idx}][option_text]`"
                                                   x-model="opt.option_text"
                                                   :placeholder="`Option ${idx + 1}`"
                                                   class="form-control form-control-sm rounded-2"
                                                   required>
                                            <button type="button"
                                                    @click="removeOption(idx)"
                                                    x-show="options.length > 2"
                                                    class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0">&times;</button>
                                        </div>
                                    </template>
                                </div>

                                <template x-if="type === 'multiple_choice'">
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="partial_marks" value="1" id="partial_marks">
                                        <label class="form-check-label small" for="partial_marks">Award partial marks for partially correct selections</label>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- True / False -->
                        <template x-if="type === 'true_false'">
                            <div class="mb-3 p-3 rounded-3 border" style="background-color: #F8FAFC; border-color: #E2E8F0 !important;">
                                <label class="form-label fw-semibold small text-uppercase d-block mb-2">Correct Answer *</label>
                                <div class="d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="true_false_answer" value="1" id="tf_true" checked>
                                        <label class="form-check-label" for="tf_true">True</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="true_false_answer" value="0" id="tf_false">
                                        <label class="form-check-label" for="tf_false">False</label>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Short Answer / Coding -->
                        <template x-if="type === 'coding'">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Code Language</label>
                                <input type="text" name="code_language" value="php" class="form-control rounded-3 mb-2">
                                <label class="form-label fw-semibold small text-uppercase">Starter Code (Optional)</label>
                                <textarea name="starter_code" rows="3" class="form-control rounded-3 font-monospace small"></textarea>
                            </div>
                        </template>

                        <template x-if="type === 'short_answer' || type === 'coding'">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-uppercase">Evaluation Guidance</label>
                                <textarea name="evaluation_guidance" rows="2" class="form-control rounded-3" placeholder="Key points for manual grading..."></textarea>
                            </div>
                        </template>

                        <button type="submit" class="btn-primary-pill border-0 w-100 justify-content-center">
                            + Add Question
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Quiz Attempts Table -->
        <div class="admin-card mt-4">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h2 class="editorial-title mb-0" style="font-size: 1.25rem;">Trainee Attempts ({{ $quiz->attempts->count() }})</h2>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Trainee</th>
                            <th>Attempt</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Result</th>
                            <th>Submitted</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($quiz->attempts as $attempt)
                            <tr>
                                <td class="fw-semibold">{{ $attempt->user?->name }}</td>
                                <td>#{{ $attempt->attempt_number }}</td>
                                <td><span class="badge-count-pill" style="font-size: 11px;">{{ ucfirst(str_replace('_', ' ', $attempt->status)) }}</span></td>
                                <td>{{ $attempt->score }} / {{ $attempt->total_marks }} ({{ number_format($attempt->percentage, 1) }}%)</td>
                                <td>
                                    @if ($attempt->is_passed === true)
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: #ECFDF5; color: #047857; font-size: 11px;">Passed</span>
                                    @elseif ($attempt->is_passed === false)
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: #FEF2F2; color: #B91C1C; font-size: 11px;">Failed</span>
                                    @else
                                        <span class="text-muted small">Pending</span>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $attempt->submitted_at?->format('M d, Y H:i') ?: 'In Progress' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.training.quiz-attempts.show', $attempt) }}" class="btn-action-edit" style="font-size: 12px !important;">
                                        {{ $attempt->status === \App\Models\TrainingQuizAttempt::STATUS_PENDING_REVIEW ? 'Evaluate' : 'View' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-4 text-center text-muted">No trainee attempts recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 d-flex justify-content-end">
            <form method="POST" action="{{ route('admin.training.quizzes.destroy', $quiz) }}" onsubmit="return confirm('Delete this quiz and all its questions and attempts?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Delete Quiz</button>
            </form>
        </div>
    </div>
</x-app-layout>
