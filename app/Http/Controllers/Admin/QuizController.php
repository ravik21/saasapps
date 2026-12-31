<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use App\Models\TrainingQuestion;
use App\Models\TrainingQuiz;
use App\Models\TrainingQuizAttempt;
use App\Services\TrainingChapterQuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuizController extends Controller
{
    use ManagesTrainingCurriculum;

    private const LOCKED_QUIZ_MESSAGE = 'This quiz has trainee attempts and is locked to preserve its questions, settings, and historical results.';

    public function __construct(private TrainingChapterQuizService $chapterQuizService) {}

    public function index(Request $request): View
    {
        $courses = TrainingCourse::query()
            ->with([
                'modules.lessons',
                'quizzes' => fn ($query) => $query->withCount(['questions', 'attempts']),
            ])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        $courses->each(function (TrainingCourse $course) {
            $totalChapters = $course->modules->sum(fn (TrainingModule $module) => $module->lessons->count());
            $totalQuizzes = $course->quizzes->count();
            $chapterQuizzes = $course->quizzes->where('is_chapter_quiz', true);
            $otherQuizzesCount = $totalQuizzes - $chapterQuizzes->count();
            $publishedQuizzes = $course->quizzes->where('status', TrainingQuiz::STATUS_PUBLISHED)->count();
            $draftQuizzes = $totalQuizzes - $publishedQuizzes;
            $coveragePercentage = $totalQuizzes > 0
                ? (int) round(($publishedQuizzes / $totalQuizzes) * 100)
                : 0;

            $course->setAttribute('total_chapters', $totalChapters);
            $course->setAttribute('total_quizzes', $totalQuizzes);
            $course->setAttribute('chapter_quizzes_count', $chapterQuizzes->count());
            $course->setAttribute('other_quizzes_count', $otherQuizzesCount);
            $course->setAttribute('published_quizzes', $publishedQuizzes);
            $course->setAttribute('draft_quizzes', $draftQuizzes);
            $course->setAttribute('quiz_published_percentage', $coveragePercentage);
        });

        return view('admin.training.quizzes.index', compact('courses'));
    }

    public function course(Request $request, TrainingCourse $course): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $course->load([
            'modules' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'modules.lessons' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'modules.lessons.quizzes' => fn ($query) => $query
                ->with(['course', 'module', 'lesson.module', 'questions.options'])
                ->withCount(['questions', 'attempts']),
            'quizzes' => fn ($query) => $query
                ->with(['module', 'lesson'])
                ->withCount(['questions', 'attempts'])
                ->orderBy('sort_order')
                ->orderBy('id'),
        ]);

        $normalizedSearch = mb_strtolower($search);
        $allowedStatuses = ['available', 'published', 'draft', 'unavailable'];
        $activeStatus = in_array($status, $allowedStatuses, true) ? $status : '';

        $totalChapters = 0;
        $moduleGroups = $course->modules->map(function (TrainingModule $module) use ($course, $normalizedSearch, $activeStatus, &$totalChapters) {
            $chapters = $module->lessons->map(function (TrainingLesson $lesson) use ($course, $module, &$totalChapters) {
                $totalChapters++;
                $quiz = $lesson->quizzes->first(fn (TrainingQuiz $candidate) => $candidate->is_chapter_quiz
                    && (int) $candidate->training_course_id === (int) $course->id
                    && (int) $candidate->training_module_id === (int) $module->id
                    && (int) $candidate->training_lesson_id === (int) $lesson->id
                );

                if ($quiz === null) {
                    $chapterStatus = 'Unavailable';
                } elseif ($this->chapterQuizService->isAvailable($quiz)) {
                    $chapterStatus = 'Available';
                } elseif ($quiz->isPublished()) {
                    $chapterStatus = 'Published';
                } else {
                    $chapterStatus = 'Draft';
                }

                return (object) [
                    'chapter_number' => $totalChapters,
                    'course' => $course,
                    'module' => $module,
                    'lesson' => $lesson,
                    'quiz' => $quiz,
                    'status' => $chapterStatus,
                ];
            })->filter(function (object $row) use ($normalizedSearch, $activeStatus) {
                $matchesSearch = $normalizedSearch === ''
                    || str_contains(
                        mb_strtolower($row->module->title.' '.$row->lesson->title.' '.($row->quiz?->title ?? '')),
                        $normalizedSearch
                    );
                $matchesStatus = $activeStatus === ''
                    || mb_strtolower($row->status) === $activeStatus
                    || ($activeStatus === 'published' && $row->quiz?->isPublished())
                    || ($activeStatus === 'draft' && $row->quiz !== null && ! $row->quiz->isPublished());

                return $matchesSearch && $matchesStatus;
            })->values();

            return (object) [
                'module' => $module,
                'chapters' => $chapters,
            ];
        })->filter(fn (object $group) => $group->chapters->isNotEmpty() || ($normalizedSearch === '' && $activeStatus === ''))->values();

        $otherQuizzes = $course->quizzes
            ->reject(fn (TrainingQuiz $quiz) => $quiz->is_chapter_quiz && $quiz->training_lesson_id !== null)
            ->filter(function (TrainingQuiz $quiz) use ($normalizedSearch, $activeStatus) {
                $matchesSearch = $normalizedSearch === ''
                    || str_contains(mb_strtolower($quiz->title.' '.($quiz->module?->title ?? '')), $normalizedSearch);
                $matchesStatus = $activeStatus === ''
                    || ($activeStatus === 'published' && $quiz->isPublished())
                    || ($activeStatus === 'draft' && ! $quiz->isPublished())
                    || ($activeStatus === 'available' && $quiz->isPublished() && $quiz->course?->isPublished());

                return $matchesSearch && $matchesStatus;
            })
            ->values();

        $totalQuizzes = $course->quizzes->count();
        $publishedQuizzes = $course->quizzes->where('status', TrainingQuiz::STATUS_PUBLISHED)->count();
        $draftQuizzes = $totalQuizzes - $publishedQuizzes;

        return view('admin.training.quizzes.course', compact(
            'course',
            'moduleGroups',
            'otherQuizzes',
            'totalChapters',
            'totalQuizzes',
            'publishedQuizzes',
            'draftQuizzes',
            'search',
            'activeStatus'
        ));
    }

    public function createChapterQuiz(
        Request $request,
        TrainingCourse $course,
        TrainingModule $module,
        TrainingLesson $lesson
    ): RedirectResponse {
        abort_unless((int) $module->training_course_id === (int) $course->id, 404);
        abort_unless((int) $lesson->training_module_id === (int) $module->id, 404);

        $quiz = DB::transaction(function () use ($course, $module, $lesson) {
            TrainingLesson::query()->whereKey($lesson->id)->lockForUpdate()->firstOrFail();

            $existingQuiz = TrainingQuiz::query()
                ->chapterBased()
                ->where('training_course_id', $course->id)
                ->where('training_module_id', $module->id)
                ->where('training_lesson_id', $lesson->id)
                ->first();

            if ($existingQuiz !== null) {
                return $existingQuiz;
            }

            $slug = Str::slug($module->slug.'-'.$lesson->slug.'-chapter-quiz');
            $slugExists = TrainingQuiz::query()
                ->where('training_course_id', $course->id)
                ->where('slug', $slug)
                ->exists();
            abort_if($slugExists, 409, 'A quiz already uses this chapter quiz identity. Resolve the existing quiz before creating another.');

            return TrainingQuiz::create([
                'training_course_id' => $course->id,
                'training_module_id' => $module->id,
                'training_lesson_id' => $lesson->id,
                'is_chapter_quiz' => true,
                'title' => $lesson->title.' Quiz',
                'slug' => $slug,
                'description' => $lesson->short_description ?: 'Chapter knowledge check.',
                'time_limit_minutes' => 0,
                'total_marks' => 0,
                'passing_marks' => 0,
                'max_attempts' => 0,
                'randomize_questions' => false,
                'randomize_options' => false,
                'show_results_after_submission' => true,
                'show_correct_answers' => true,
                'status' => TrainingQuiz::STATUS_DRAFT,
                'published_at' => null,
                'sort_order' => $lesson->sort_order,
            ]);
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', $quiz->wasRecentlyCreated ? 'Draft chapter quiz created.' : 'Existing chapter quiz opened.');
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
            'is_chapter_quiz' => false,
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
        $quiz->questions->each(function (TrainingQuestion $question) use ($quiz) {
            $question->setAttribute(
                'admin_source_excerpt',
                $this->chapterQuizService->evidenceForQuestion($quiz, $question)
            );
        });
        $chapterQuizReady = ! $quiz->is_chapter_quiz || $this->chapterQuizService->hasValidQuestionSet($quiz);

        return view('admin.training.quizzes.show', compact('quiz', 'chapterQuizReady'));
    }

    public function edit(TrainingQuiz $quiz): View|RedirectResponse
    {
        if ($this->quizHasAttempts($quiz)) {
            return redirect()
                ->route('admin.training.quizzes.show', $quiz)
                ->with('error', self::LOCKED_QUIZ_MESSAGE);
        }

        $courses = TrainingCourse::with(['modules.lessons'])->orderBy('sort_order')->orderBy('title')->get();

        return view('admin.training.quizzes.form', compact('quiz', 'courses'));
    }

    public function update(Request $request, TrainingQuiz $quiz): RedirectResponse|JsonResponse
    {
        if ($locked = $this->lockedQuizResponse($request, $quiz)) {
            return $locked;
        }

        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateQuiz($request, $quiz);
        $moduleId = ! empty($validated['training_module_id']) ? (int) $validated['training_module_id'] : null;
        $lessonId = ! empty($validated['training_lesson_id']) ? (int) $validated['training_lesson_id'] : null;
        $this->validateScopeHierarchy((int) $validated['training_course_id'], $moduleId, $lessonId, 'a quiz');
        if ($quiz->is_chapter_quiz && (
            (int) $validated['training_course_id'] !== (int) $quiz->training_course_id
            || $moduleId !== (int) $quiz->training_module_id
            || $lessonId !== (int) $quiz->training_lesson_id
        )) {
            throw ValidationException::withMessages([
                'training_lesson_id' => 'A chapter quiz must remain linked to its original course, module, and lesson.',
            ]);
        }
        if ($quiz->is_chapter_quiz && $validated['status'] === TrainingQuiz::STATUS_PUBLISHED) {
            $this->ensureChapterQuizCanPublish($quiz);
        }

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

    public function togglePublish(Request $request, TrainingQuiz $quiz): RedirectResponse|JsonResponse
    {
        if (! $quiz->is_chapter_quiz && ($locked = $this->lockedQuizResponse($request, $quiz))) {
            return $locked;
        }

        $isPublishing = ! $quiz->isPublished();
        if ($isPublishing && $quiz->is_chapter_quiz) {
            $this->ensureChapterQuizCanPublish($quiz);
        }

        $quiz->update([
            'status' => $isPublishing ? TrainingQuiz::STATUS_PUBLISHED : TrainingQuiz::STATUS_DRAFT,
            'published_at' => $isPublishing ? ($quiz->published_at ?? now()) : null,
        ]);

        return back()->with('success', $isPublishing ? 'Quiz published.' : 'Quiz moved to draft.');
    }

    public function preview(TrainingQuiz $quiz): View
    {
        $quiz->load(['course', 'module', 'lesson', 'questions.options']);
        $quiz->questions->each(function (TrainingQuestion $question) use ($quiz) {
            $question->setAttribute(
                'admin_source_excerpt',
                $this->chapterQuizService->evidenceForQuestion($quiz, $question)
            );
        });

        return view('admin.training.quizzes.preview', compact('quiz'));
    }

    public function destroy(Request $request, TrainingQuiz $quiz): RedirectResponse|JsonResponse
    {
        if ($locked = $this->lockedQuizResponse($request, $quiz)) {
            return $locked;
        }

        $quiz->delete();

        return redirect()
            ->route('admin.training.quizzes.index')
            ->with('success', 'Quiz deleted successfully.');
    }

    public function storeQuestion(Request $request, TrainingQuiz $quiz): RedirectResponse|JsonResponse
    {
        if ($locked = $this->lockedQuizResponse($request, $quiz)) {
            return $locked;
        }
        $maxQuestions = $this->chapterQuizService->maxQuestions();
        if ($quiz->is_chapter_quiz && $quiz->questions()->count() >= $maxQuestions) {
            throw ValidationException::withMessages([
                'question_text' => "A chapter quiz can contain at most {$maxQuestions} questions. Edit an existing question instead of adding another.",
            ]);
        }

        $validated = $this->validateQuestion($request, $quiz);
        $optionsPayload = $this->extractValidatedOptions(
            $request,
            $validated['question_type'],
            $quiz->is_chapter_quiz ? 3 : null
        );

        DB::transaction(function () use ($quiz, $validated, $optionsPayload) {
            $nextSort = ((int) $quiz->questions()->max('sort_order')) + 1;

            $question = $quiz->questions()->create([
                'training_course_id' => $quiz->is_chapter_quiz ? $quiz->training_course_id : null,
                'training_lesson_id' => $quiz->is_chapter_quiz ? $quiz->training_lesson_id : null,
                'question_type' => $validated['question_type'],
                'topic' => $validated['topic'] ?? null,
                'question_text' => $validated['question_text'],
                'explanation' => $validated['explanation'] ?? null,
                'source_excerpt' => $validated['source_excerpt'] ?? null,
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
            $this->recalculateChapterPassingMarks($quiz);
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Question added to quiz.');
    }

    public function updateQuestion(Request $request, TrainingQuiz $quiz, TrainingQuestion $question): RedirectResponse|JsonResponse
    {
        abort_unless((int) $question->training_quiz_id === (int) $quiz->id, 404);
        if ($locked = $this->lockedQuizResponse($request, $quiz)) {
            return $locked;
        }

        $validated = $this->validateQuestion($request, $quiz, $question);
        $optionsPayload = $this->extractValidatedOptions(
            $request,
            $validated['question_type'],
            $quiz->is_chapter_quiz ? 3 : null
        );

        DB::transaction(function () use ($quiz, $question, $validated, $optionsPayload) {
            $question->update([
                'training_course_id' => $quiz->is_chapter_quiz ? $quiz->training_course_id : $question->training_course_id,
                'training_lesson_id' => $quiz->is_chapter_quiz ? $quiz->training_lesson_id : $question->training_lesson_id,
                'question_type' => $validated['question_type'],
                'topic' => $validated['topic'] ?? null,
                'question_text' => $validated['question_text'],
                'explanation' => $validated['explanation'] ?? $question->explanation,
                'source_excerpt' => $validated['source_excerpt'] ?? $question->source_excerpt,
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
            $this->recalculateChapterPassingMarks($quiz);
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Question updated.');
    }

    public function reorderQuestions(Request $request, TrainingQuiz $quiz): JsonResponse|RedirectResponse
    {
        if ($locked = $this->lockedQuizResponse($request, $quiz)) {
            return $locked;
        }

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

    public function destroyQuestion(Request $request, TrainingQuiz $quiz, TrainingQuestion $question): RedirectResponse|JsonResponse
    {
        abort_unless((int) $question->training_quiz_id === (int) $quiz->id, 404);
        if ($locked = $this->lockedQuizResponse($request, $quiz)) {
            return $locked;
        }

        DB::transaction(function () use ($quiz, $question) {
            $question->delete();
            $quiz->recalculateTotalMarks();
            $this->recalculateChapterPassingMarks($quiz);
            if ($quiz->is_chapter_quiz) {
                $quiz->update([
                    'status' => TrainingQuiz::STATUS_DRAFT,
                    'published_at' => null,
                ]);
            }
        });

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('success', 'Question removed from quiz.');
    }

    protected function validateQuiz(Request $request, ?TrainingQuiz $quiz = null): array
    {
        $courseId = (int) $request->input('training_course_id');

        $validated = $request->validate([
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
            'max_attempts' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in([TrainingQuiz::STATUS_DRAFT, TrainingQuiz::STATUS_PUBLISHED])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        if ($quiz !== null) {
            $totalMarks = (int) $quiz->questions()->sum('marks');
            if ($totalMarks > 0 && (int) $validated['passing_marks'] > $totalMarks) {
                throw ValidationException::withMessages([
                    'passing_marks' => "Passing marks cannot exceed the quiz's total marks ({$totalMarks}).",
                ]);
            }
        }

        return $validated;
    }

    protected function validateQuestion(
        Request $request,
        ?TrainingQuiz $quiz = null,
        ?TrainingQuestion $question = null
    ): array {
        $isChapterQuiz = (bool) $quiz?->is_chapter_quiz;
        $validated = $request->validate([
            'question_type' => ['required', Rule::in($isChapterQuiz ? ['single_choice'] : array_keys(TrainingQuestion::TYPES))],
            'topic' => ['nullable', 'string', 'max:120'],
            'question_text' => ['required', 'string', 'max:10000'],
            'explanation' => $isChapterQuiz
                ? ['required', 'string', 'min:30', 'max:5000']
                : ['nullable', 'string', 'max:5000'],
            'source_excerpt' => $isChapterQuiz
                ? ['required', 'string', 'min:12', 'max:5000']
                : ['nullable', 'string', 'max:5000'],
            'marks' => ['required', 'integer', 'min:1', 'max:1000'],
            'partial_marks' => ['nullable', 'boolean'],
            'true_false_answer' => ['required_if:question_type,true_false', 'nullable', 'boolean'],
            'code_language' => ['nullable', 'string', 'max:50'],
            'starter_code' => ['nullable', 'string', 'max:20000'],
            'evaluation_guidance' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($isChapterQuiz) {
            $lesson = $quiz->lesson;
            abort_unless($lesson !== null, 404);

            if (! $this->chapterQuizService->evidenceMatchesLesson($lesson, $validated['source_excerpt'])) {
                throw ValidationException::withMessages([
                    'source_excerpt' => 'The evidence excerpt must match this chapter’s content.',
                ]);
            }

            $normalizedQuestion = mb_strtolower(trim($validated['question_text']));
            $duplicateQuestion = $quiz->questions()
                ->when($question !== null, fn ($query) => $query->where('id', '!=', $question->id))
                ->get(['question_text'])
                ->contains(fn (TrainingQuestion $existing) => mb_strtolower(trim($existing->question_text)) === $normalizedQuestion);

            if ($duplicateQuestion) {
                throw ValidationException::withMessages([
                    'question_text' => 'Each question in a chapter quiz must be unique.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * Validate and normalize options for single_choice and multiple_choice questions.
     *
     * @return array<int, array{option_text: string, is_correct: bool, sort_order: int}>
     */
    protected function extractValidatedOptions(
        Request $request,
        string $questionType,
        ?int $requiredOptionCount = null
    ): array {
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

        if ($requiredOptionCount !== null && count($normalized) !== $requiredOptionCount) {
            throw ValidationException::withMessages([
                'options' => "Chapter MCQs must have exactly {$requiredOptionCount} non-empty options.",
            ]);
        }

        if ($requiredOptionCount !== null && count(array_unique(array_map(
            fn (array $option) => mb_strtolower($option['option_text']),
            $normalized
        ))) !== $requiredOptionCount) {
            throw ValidationException::withMessages([
                'options' => 'Chapter MCQ options must be distinct.',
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

    private function ensureChapterQuizCanPublish(TrainingQuiz $quiz): void
    {
        if (! $this->chapterQuizService->hasValidQuestionSet($quiz)) {
            $min = $this->chapterQuizService->minQuestions();
            $max = $this->chapterQuizService->maxQuestions();
            $options = $this->chapterQuizService->requiredOptions();

            throw ValidationException::withMessages([
                'status' => "A chapter quiz can be published only when it has between {$min} and {$max} valid MCQs with {$options} options, one correct answer, an explanation, and matching chapter evidence each.",
            ]);
        }
    }

    private function recalculateChapterPassingMarks(TrainingQuiz $quiz): void
    {
        if (! $quiz->is_chapter_quiz) {
            return;
        }

        $questionCount = $quiz->questions()->count();
        $quiz->update([
            'passing_marks' => (int) ceil($questionCount / 2),
        ]);
    }

    private function quizHasAttempts(TrainingQuiz $quiz): bool
    {
        return TrainingQuizAttempt::query()->where('training_quiz_id', $quiz->id)->exists();
    }

    private function lockedQuizResponse(Request $request, TrainingQuiz $quiz): RedirectResponse|JsonResponse|null
    {
        if (! $this->quizHasAttempts($quiz)) {
            return null;
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::LOCKED_QUIZ_MESSAGE], 409);
        }

        return redirect()
            ->route('admin.training.quizzes.show', $quiz)
            ->with('error', self::LOCKED_QUIZ_MESSAGE);
    }
}
