<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingAssignment;
use App\Models\TrainingCourse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    use ManagesTrainingCurriculum;
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $courseId = $request->query('course');
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));

        $query = TrainingAssignment::query()
            ->with(['course', 'module', 'lesson'])
            ->withCount('submissions')
            ->orderBy('sort_order')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($courseId) {
            $query->where('training_course_id', (int) $courseId);
        }
        if (in_array($type, array_keys(TrainingAssignment::TYPES), true)) {
            $query->where('assignment_type', $type);
        }
        if (in_array($status, [TrainingAssignment::STATUS_DRAFT, TrainingAssignment::STATUS_PUBLISHED], true)) {
            $query->where('status', $status);
        }

        $assignments = $query->paginate(config('app.pagination_per_page', 15))->withQueryString();
        $courses = TrainingCourse::orderBy('sort_order')->orderBy('title')->get(['id', 'title']);

        return view('admin.training.assignments.index', compact(
            'assignments',
            'courses',
            'search',
            'courseId',
            'type',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        $assignment = new TrainingAssignment([
            'training_course_id' => $request->query('course'),
            'training_module_id' => $request->query('module'),
            'training_lesson_id' => $request->query('lesson'),
            'assignment_type' => 'practical_task',
            'difficulty' => 'Beginner',
            'max_marks' => 100,
            'passing_marks' => 50,
            'max_upload_size_kb' => 5120,
            'max_attempts' => 1,
            'accepted_submission_types' => ['text'],
            'status' => TrainingAssignment::STATUS_DRAFT,
        ]);

        $courses = TrainingCourse::with(['modules.lessons'])->orderBy('sort_order')->orderBy('title')->get();

        return view('admin.training.assignments.form', compact('assignment', 'courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateAssignment($request);
        $moduleId = ! empty($validated['training_module_id']) ? (int) $validated['training_module_id'] : null;
        $lessonId = ! empty($validated['training_lesson_id']) ? (int) $validated['training_lesson_id'] : null;
        $this->validateScopeHierarchy((int) $validated['training_course_id'], $moduleId, $lessonId, 'an assignment');

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('training/assignments/attachments', 'public');
        }

        try {
            $assignment = DB::transaction(function () use ($validated, $request, $attachmentPath, $moduleId, $lessonId) {
                return TrainingAssignment::create([
                    'training_course_id' => $validated['training_course_id'],
                    'training_module_id' => $moduleId,
                    'training_lesson_id' => $lessonId,
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'short_description' => $validated['short_description'] ?? null,
                    'instructions' => $validated['instructions'] ?? null,
                    'assignment_type' => $validated['assignment_type'],
                    'max_marks' => (int) $validated['max_marks'],
                    'passing_marks' => (int) $validated['passing_marks'],
                    'due_date' => $validated['due_date'] ?? null,
                    'estimated_minutes' => (int) ($validated['estimated_minutes'] ?? 0),
                    'difficulty' => $validated['difficulty'],
                    'attachment_path' => $attachmentPath,
                    'accepted_submission_types' => $validated['accepted_submission_types'],
                    'max_upload_size_kb' => (int) ($validated['max_upload_size_kb'] ?? 5120),
                    'max_attempts' => (int) ($validated['max_attempts'] ?? 1),
                    'allow_resubmission' => $request->boolean('allow_resubmission'),
                    'allow_late_submission' => $request->boolean('allow_late_submission'),
                    'status' => $validated['status'],
                    'published_at' => $validated['status'] === TrainingAssignment::STATUS_PUBLISHED ? now() : null,
                    'sort_order' => (int) ($validated['sort_order'] ?? 0),
                ]);
            });
        } catch (\Throwable $e) {
            if ($attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
            }
            throw $e;
        }

        return redirect()
            ->route('admin.training.assignments.show', $assignment)
            ->with('success', 'Assignment created successfully.');
    }

    public function show(TrainingAssignment $assignment): View
    {
        $assignment->load(['course', 'module', 'lesson', 'submissions.user', 'submissions.reviewer']);

        return view('admin.training.assignments.show', compact('assignment'));
    }

    public function edit(TrainingAssignment $assignment): View
    {
        $courses = TrainingCourse::with(['modules.lessons'])->orderBy('sort_order')->orderBy('title')->get();

        return view('admin.training.assignments.form', compact('assignment', 'courses'));
    }

    public function update(Request $request, TrainingAssignment $assignment): RedirectResponse
    {
        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateAssignment($request, $assignment);
        $moduleId = ! empty($validated['training_module_id']) ? (int) $validated['training_module_id'] : null;
        $lessonId = ! empty($validated['training_lesson_id']) ? (int) $validated['training_lesson_id'] : null;
        $this->validateScopeHierarchy((int) $validated['training_course_id'], $moduleId, $lessonId, 'an assignment');

        $oldAttachment = $assignment->attachment_path;
        $newAttachment = null;
        if ($request->hasFile('attachment')) {
            $newAttachment = $request->file('attachment')->store('training/assignments/attachments', 'public');
        }

        try {
            DB::transaction(function () use ($assignment, $validated, $request, $newAttachment, $moduleId, $lessonId) {
                $attachmentPath = $assignment->attachment_path;
                if ($newAttachment !== null) {
                    $attachmentPath = $newAttachment;
                } elseif ($request->boolean('remove_attachment')) {
                    $attachmentPath = null;
                }

                $publishedAt = $assignment->published_at;
                if ($validated['status'] === TrainingAssignment::STATUS_PUBLISHED && ! $publishedAt) {
                    $publishedAt = now();
                } elseif ($validated['status'] === TrainingAssignment::STATUS_DRAFT) {
                    $publishedAt = null;
                }

                $assignment->update([
                    'training_course_id' => $validated['training_course_id'],
                    'training_module_id' => $moduleId,
                    'training_lesson_id' => $lessonId,
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'short_description' => $validated['short_description'] ?? null,
                    'instructions' => $validated['instructions'] ?? null,
                    'assignment_type' => $validated['assignment_type'],
                    'max_marks' => (int) $validated['max_marks'],
                    'passing_marks' => (int) $validated['passing_marks'],
                    'due_date' => $validated['due_date'] ?? null,
                    'estimated_minutes' => (int) ($validated['estimated_minutes'] ?? 0),
                    'difficulty' => $validated['difficulty'],
                    'attachment_path' => $attachmentPath,
                    'accepted_submission_types' => $validated['accepted_submission_types'],
                    'max_upload_size_kb' => (int) ($validated['max_upload_size_kb'] ?? 5120),
                    'max_attempts' => (int) ($validated['max_attempts'] ?? 1),
                    'allow_resubmission' => $request->boolean('allow_resubmission'),
                    'allow_late_submission' => $request->boolean('allow_late_submission'),
                    'status' => $validated['status'],
                    'published_at' => $publishedAt,
                    'sort_order' => (int) ($validated['sort_order'] ?? 0),
                ]);
            });
        } catch (\Throwable $e) {
            if ($newAttachment) {
                Storage::disk('public')->delete($newAttachment);
            }
            throw $e;
        }

        if (($newAttachment !== null || $request->boolean('remove_attachment')) && $oldAttachment) {
            Storage::disk('public')->delete($oldAttachment);
        }

        return redirect()
            ->route('admin.training.assignments.show', $assignment)
            ->with('success', 'Assignment updated successfully.');
    }

    public function togglePublish(TrainingAssignment $assignment): RedirectResponse
    {
        $newStatus = $assignment->isPublished()
            ? TrainingAssignment::STATUS_DRAFT
            : TrainingAssignment::STATUS_PUBLISHED;

        $assignment->update([
            'status' => $newStatus,
            'published_at' => $newStatus === TrainingAssignment::STATUS_PUBLISHED ? now() : null,
        ]);

        return back()->with('success', $newStatus === TrainingAssignment::STATUS_PUBLISHED ? 'Assignment published.' : 'Assignment moved to draft.');
    }

    public function destroy(TrainingAssignment $assignment): RedirectResponse
    {
        $assignment->load('submissions');
        $publicFiles = $assignment->attachment_path ? [$assignment->attachment_path] : [];
        $privateFiles = $assignment->submissions->pluck('file_path')->filter()->values()->all();

        DB::transaction(function () use ($assignment) {
            $assignment->delete();
        });

        foreach ($publicFiles as $path) {
            Storage::disk('public')->delete($path);
        }
        foreach ($privateFiles as $path) {
            Storage::disk('local')->delete($path);
        }

        return redirect()
            ->route('admin.training.assignments.index')
            ->with('success', "Assignment \"{$assignment->title}\" deleted.");
    }

    protected function validateAssignment(Request $request, ?TrainingAssignment $assignment = null): array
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
                Rule::unique('training_assignments', 'slug')
                    ->where(fn ($q) => $q->where('training_course_id', $courseId))
                    ->ignore($assignment?->id),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'instructions' => ['nullable', 'string'],
            'assignment_type' => ['required', Rule::in(array_keys(TrainingAssignment::TYPES))],
            'max_marks' => ['required', 'integer', 'min:1', 'max:10000'],
            'passing_marks' => ['required', 'integer', 'min:0', 'lte:max_marks'],
            'due_date' => ['nullable', 'date'],
            'estimated_minutes' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'difficulty' => ['required', Rule::in(TrainingCourse::DIFFICULTIES)],
            'attachment' => ['nullable', 'file', 'max:10240', 'extensions:pdf,zip,txt,md,php,js,html,css,sql'],
            'accepted_submission_types' => ['required', 'array', 'min:1'],
            'accepted_submission_types.*' => [Rule::in(array_keys(TrainingAssignment::SUBMISSION_TYPES))],
            'max_upload_size_kb' => ['nullable', 'integer', 'min:128', 'max:51200'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['required', Rule::in([TrainingAssignment::STATUS_DRAFT, TrainingAssignment::STATUS_PUBLISHED])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
