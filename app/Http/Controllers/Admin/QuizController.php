<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingQuestion;
use App\Models\TrainingQuiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuizController extends Controller
{
    use ManagesTrainingCurriculum;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $courseId = $request->query('course');
        $status = trim((string) $request->query('status', ''));

        $query = TrainingQuiz::query()
            ->with(['course', 'module', 'lesson'])
            ->withCount(['questions', 'attempts'])
            ->orderBy('sort_order')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($courseId) {
            $query->where('training_course_id', (int) $courseId);
        }
        if (in_array($status, [TrainingQuiz::STATUS_DRAFT, TrainingQuiz::STATUS_PUBLISHED], true)) {
            $query->where('status', $status);
        }

        $quizzes = $query->paginate(config('app.pagination_per_page', 15))->withQueryString();
        $courses = TrainingCourse::orderBy('sort_order')->orderBy('title')->get(['id', 'title']);

        return view('admin.training.quizzes.index', compact(
            'quizzes',
            'courses',
            'search',
            'courseId',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        $quiz = new TrainingQuiz([
            'training_course_id' => $request->query('course'),
            'training_module_id' => $request->query('module'),
            'training_lesson_id' => $request->query('lesson'),
            'time_limit_minutes' => 30,
            'passing_marks' => 0,
            'max_attempts' => 1,
            'randomize_questions' => false,
            'randomize_options' => false,
            'show_results_after_submission' => true,
            'show_correct_answers' => false,
            'status' => TrainingQuiz::STATUS_DRAFT,
            'sort_order' => 0,
        ]);

        $courses = TrainingCourse::with(['modules.lessons'])->orderBy('sort_order')->orderBy('title')->get();

        return view('admin.training.quizzes.form', compact('quiz', 'courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateQuiz($request);
        $moduleId = ! empty($validated['training_module_id']) ? (int) $validated['training_module_id'] : null;
        $lessonId = ! empty($validated['training_lesson_id']) ? (int) $validated['training_lesson_id'] : null;
        $this->validateScopeHierarchy((int) $validated['training_course_id'], $moduleId, $lessonId, 'a quiz');

        $quiz = TrainingQuiz::create([
            'training_course_id' => $validated['training_course_id'],
            'training_module_id' => $moduleId,
            'training_lesson_id' => $lessonId,
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'time_limit_minutes' => (int) $validated['time_limit_minutes'],
            'total_marks' => 0,
            'passing_marks' => (int) $validated['passing_marks'],
            'max_attempts' => (int) $validated['max_attempts'],
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
            'show_results_after_submission' => $request->boolean('show_results_after_submission'),
            'show_correct_answers' => $request->boolean('show_correct_answers'),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === TrainingQuiz::STATUS_PUBLISHED ? now() : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Quiz created successfully. Now add questions below.');
    }

    public function show(TrainingQuiz $quiz): View
    {
        $quiz->load([
            'course',
            'module',
            'lesson',
            'questions.options',
            'attempts' => fn ($q) => $q->with('user')->latest('started_at'),
        ]);

        return view('admin.training.quizzes.show', compact('quiz'));
    }

    public function edit(TrainingQuiz $quiz): View
    {
        $courses = TrainingCourse::with(['modules.lessons'])->orderBy('sort_order')->orderBy('title')->get();

        return view('admin.training.quizzes.form', compact('quiz', 'courses'));
    }

    public function update(Request $request, TrainingQuiz $quiz): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateQuiz($request, $quiz);
        $moduleId = ! empty($validated['training_module_id']) ? (int) $validated['training_module_id'] : null;
        $lessonId = ! empty($validated['training_lesson_id']) ? (int) $validated['training_lesson_id'] : null;
        $this->validateScopeHierarchy((int) $validated['training_course_id'], $moduleId, $lessonId, 'a quiz');

        $quiz->update([
            'training_course_id' => $validated['training_course_id'],
            'training_module_id' => $moduleId,
            'training_lesson_id' => $lessonId,
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'time_limit_minutes' => (int) $validated['time_limit_minutes'],
            'passing_marks' => (int) $validated['passing_marks'],
            'max_attempts' => (int) $validated['max_attempts'],
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
            'show_results_after_submission' => $request->boolean('show_results_after_submission'),
            'show_correct_answers' => $request->boolean('show_correct_answers'),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === TrainingQuiz::STATUS_PUBLISHED
                ? ($quiz->published_at ?? now())
                : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Quiz settings updated successfully.');
    }

    public function togglePublish(TrainingQuiz $quiz): RedirectResponse
    {
        $isPublishing = ! $quiz->isPublished();

        $quiz->update([
            'status' => $isPublishing ? TrainingQuiz::STATUS_PUBLISHED : TrainingQuiz::STATUS_DRAFT,
            'published_at' => $isPublishing ? ($quiz->published_at ?? now()) : null,
        ]);

        return back()->with('success', $isPublishing ? 'Quiz published.' : 'Quiz moved to draft.');
    }

    public function preview(TrainingQuiz $quiz): View
    {
        $quiz->load(['course', 'module', 'lesson', 'questions.options']);

        return view('admin.training.quizzes.preview', compact('quiz'));
    }

    public function destroy(TrainingQuiz $quiz): RedirectResponse
    {
        $quiz->delete();

        return redirect()
            ->route('admin.training.quizzes.index')
            ->with('success', 'Quiz deleted successfully.');
    }

    public function storeQuestion(Request $request, TrainingQuiz $quiz): RedirectResponse
    {
        $validated = $this->validateQuestion($request);
        $optionsPayload = $this->extractValidatedOptions($request, $validated['question_type']);

        DB::transaction(function () use ($quiz, $validated, $optionsPayload) {
            $nextSort = ((int) $quiz->questions()->max('sort_order')) + 1;

            $question = $quiz->questions()->create([
                'question_type' => $validated['question_type'],
                'topic' => $validated['topic'] ?? null,
                'question_text' => $validated['question_text'],
                'code_language' => $validated['question_type'] === 'coding' ? ($validated['code_language'] ?? 'php') : null,
                'starter_code' => $validated['question_type'] === 'coding' ? ($validated['starter_code'] ?? null) : null,
                'evaluation_guidance' => in_array($validated['question_type'], ['short_answer', 'coding'], true)
                    ? ($validated['evaluation_guidance'] ?? null)
                    : null,
                'true_false_answer' => $validated['question_type'] === 'true_false'
                    ? (bool) $validated['true_false_answer']
                    : null,
                'marks' => (int) $validated['marks'],
                'partial_marks' => $validated['question_type'] === 'multiple_choice'
                    ? (bool) ($validated['partial_marks'] ?? false)
                    : false,
                'sort_order' => $nextSort,
            ]);

            if (! empty($optionsPayload)) {
                $question->options()->createMany($optionsPayload);
            }

            $quiz->recalculateTotalMarks();
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Question added to quiz.');
    }

    public function updateQuestion(Request $request, TrainingQuiz $quiz, TrainingQuestion $question): RedirectResponse
    {
        abort_unless((int) $question->training_quiz_id === (int) $quiz->id, 404);

        $validated = $this->validateQuestion($request);
        $optionsPayload = $this->extractValidatedOptions($request, $validated['question_type']);

        DB::transaction(function () use ($quiz, $question, $validated, $optionsPayload) {
            $question->update([
                'question_type' => $validated['question_type'],
                'topic' => $validated['topic'] ?? null,
                'question_text' => $validated['question_text'],
                'code_language' => $validated['question_type'] === 'coding' ? ($validated['code_language'] ?? 'php') : null,
                'starter_code' => $validated['question_type'] === 'coding' ? ($validated['starter_code'] ?? null) : null,
                'evaluation_guidance' => in_array($validated['question_type'], ['short_answer', 'coding'], true)
                    ? ($validated['evaluation_guidance'] ?? null)
                    : null,
                'true_false_answer' => $validated['question_type'] === 'true_false'
                    ? (bool) $validated['true_false_answer']
                    : null,
                'marks' => (int) $validated['marks'],
                'partial_marks' => $validated['question_type'] === 'multiple_choice'
                    ? (bool) ($validated['partial_marks'] ?? false)
                    : false,
            ]);

            $question->options()->delete();
            if (! empty($optionsPayload)) {
                $question->options()->createMany($optionsPayload);
            }

            $quiz->recalculateTotalMarks();
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Question updated.');
    }

    public function reorderQuestions(Request $request, TrainingQuiz $quiz): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        DB::transaction(function () use ($quiz, $validated) {
            foreach (array_values($validated['order']) as $index => $questionId) {
                TrainingQuestion::query()
                    ->where('training_quiz_id', $quiz->id)
                    ->whereKey((int) $questionId)
                    ->update(['sort_order' => $index + 1]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', 'Question order updated.');
    }

    public function destroyQuestion(TrainingQuiz $quiz, TrainingQuestion $question): RedirectResponse
    {
        abort_unless((int) $question->training_quiz_id === (int) $quiz->id, 404);

        DB::transaction(function () use ($quiz, $question) {
            $question->delete();
            $quiz->recalculateTotalMarks();
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Question removed from quiz.');
    }

    protected function validateQuiz(Request $request, ?TrainingQuiz $quiz = null): array
    {
        $courseId = (int) $request->input('training_course_id');

        return $request->validate([
            'training_course_id' => ['required', 'integer', 'exists:training_courses,id'],
            'training_module_id' => ['nullable', 'integer', 'exists:training_modules,id'],
            'training_lesson_id' => ['nullable', 'integer', 'exists:training_lessons,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('training_quizzes', 'slug')
                    ->where(fn ($query) => $query->where('training_course_id', $courseId))
                    ->ignore($quiz?->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'time_limit_minutes' => ['required', 'integer', 'min:0', 'max:600'],
            'passing_marks' => ['required', 'integer', 'min:0', 'max:10000'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['required', Rule::in([TrainingQuiz::STATUS_DRAFT, TrainingQuiz::STATUS_PUBLISHED])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);
    }

    protected function validateQuestion(Request $request): array
    {
        return $request->validate([
            'question_type' => ['required', Rule::in(array_keys(TrainingQuestion::TYPES))],
            'topic' => ['nullable', 'string', 'max:120'],
            'question_text' => ['required', 'string', 'max:10000'],
            'marks' => ['required', 'integer', 'min:1', 'max:1000'],
            'partial_marks' => ['nullable', 'boolean'],
            'true_false_answer' => ['required_if:question_type,true_false', 'nullable', 'boolean'],
            'code_language' => ['nullable', 'string', 'max:50'],
            'starter_code' => ['nullable', 'string', 'max:20000'],
            'evaluation_guidance' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    /**
     * Validate and normalize options for single_choice and multiple_choice questions.
     *
     * @return array<int, array{option_text: string, is_correct: bool, sort_order: int}>
     */
    protected function extractValidatedOptions(Request $request, string $questionType): array
    {
        if (! in_array($questionType, ['single_choice', 'multiple_choice'], true)) {
            return [];
        }

        $rawOptions = $request->input('options', []);
        if (! is_array($rawOptions)) {
            throw ValidationException::withMessages([
                'options' => 'Please provide answer options for this question.',
            ]);
        }

        $correctIndex = $request->input('correct_option');
        $normalized = [];
        $correctCount = 0;

        foreach (array_values($rawOptions) as $idx => $opt) {
            $text = trim((string) ($opt['option_text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $isCorrect = $questionType === 'single_choice'
                ? ((string) $correctIndex === (string) ($opt['key'] ?? $idx) || ! empty($opt['is_correct']))
                : ! empty($opt['is_correct']);

            if ($isCorrect) {
                $correctCount++;
            }

            $normalized[] = [
                'option_text' => $text,
                'is_correct' => $isCorrect,
                'sort_order' => count($normalized) + 1,
            ];
        }

        if (count($normalized) < 2) {
            throw ValidationException::withMessages([
                'options' => 'Please provide at least 2 non-empty options.',
            ]);
        }

        if ($questionType === 'single_choice' && $correctCount !== 1) {
            throw ValidationException::withMessages([
                'options' => 'Single Choice (MCQ) questions must have exactly 1 correct option.',
            ]);
        }

        if ($questionType === 'multiple_choice' && $correctCount < 1) {
            throw ValidationException::withMessages([
                'options' => 'Multiple Choice questions must have at least 1 correct option.',
            ]);
        }

        return $normalized;
    }
}
