<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingCourse;
use App\Models\TrainingLesson;
use App\Models\TrainingModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LessonController extends Controller
{
    use ManagesTrainingCurriculum;
    protected function ensureHierarchy(
        TrainingCourse $course,
        TrainingModule $module,
        ?TrainingLesson $lesson = null
    ): void {
        abort_unless((int) $module->training_course_id === (int) $course->id, 404);

        if ($lesson !== null) {
            abort_unless((int) $lesson->training_module_id === (int) $module->id, 404);
        }
    }

    /**
     * Show the form for creating a new lesson inside a module.
     */
    public function create(TrainingCourse $course, TrainingModule $module): View
    {
        $this->ensureHierarchy($course, $module);

        $lesson = new TrainingLesson([
            'lesson_type' => 'article',
            'status' => TrainingLesson::STATUS_DRAFT,
            'duration_minutes' => 0,
            'sort_order' => (int) $module->lessons()->max('sort_order') + 1,
            'content' => [],
        ]);

        return view('admin.training.lessons.form', compact('course', 'module', 'lesson'));
    }

    /**
     * Store a newly created lesson inside a module.
     */
    public function store(Request $request, TrainingCourse $course, TrainingModule $module): RedirectResponse
    {
        $this->ensureHierarchy($course, $module);

        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateLesson($request, $module);
        $blocks = $this->parseContentBlocks($request->input('content_blocks'));

        $newResourcePath = null;
        if ($request->hasFile('resource_file')) {
            $newResourcePath = $request->file('resource_file')->store('training/resources', 'public');
        }

        try {
            $lesson = DB::transaction(function () use ($module, $validated, $blocks, $newResourcePath) {
                return $module->lessons()->create([
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'short_description' => $validated['short_description'] ?? null,
                    'lesson_type' => $validated['lesson_type'],
                    'content' => $blocks,
                    'video_url' => $validated['video_url'] ?? null,
                    'resource_path' => $newResourcePath,
                    'duration_minutes' => (int) ($validated['duration_minutes'] ?? 0),
                    'sort_order' => (int) ($validated['sort_order'] ?? ((int) $module->lessons()->max('sort_order') + 1)),
                    'status' => $validated['status'],
                    'published_at' => $validated['status'] === TrainingLesson::STATUS_PUBLISHED ? now() : null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($newResourcePath) {
                Storage::disk('public')->delete($newResourcePath);
            }
            throw $e;
        }

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', "Lesson \"{$lesson->title}\" created successfully.");
    }

    /**
     * Show the form for editing an existing lesson.
     */
    public function edit(TrainingCourse $course, TrainingModule $module, TrainingLesson $lesson): View
    {
        $this->ensureHierarchy($course, $module, $lesson);

        return view('admin.training.lessons.form', compact('course', 'module', 'lesson'));
    }

    /**
     * Update an existing lesson.
     */
    public function update(
        Request $request,
        TrainingCourse $course,
        TrainingModule $module,
        TrainingLesson $lesson
    ): RedirectResponse {
        $this->ensureHierarchy($course, $module, $lesson);

        $slug = $this->resolveSlug($request);
        $request->merge(['slug' => $slug]);

        $validated = $this->validateLesson($request, $module, $lesson);
        $blocks = $this->parseContentBlocks($request->input('content_blocks'));

        $oldResourcePath = $lesson->resource_path;
        $newResourcePath = null;

        if ($request->hasFile('resource_file')) {
            $newResourcePath = $request->file('resource_file')->store('training/resources', 'public');
        }

        try {
            DB::transaction(function () use ($lesson, $validated, $blocks, $request, $newResourcePath) {
                $resourcePath = $lesson->resource_path;

                if ($newResourcePath !== null) {
                    $resourcePath = $newResourcePath;
                } elseif ($request->boolean('remove_resource')) {
                    $resourcePath = null;
                }

                $publishedAt = $lesson->published_at;
                if ($validated['status'] === TrainingLesson::STATUS_PUBLISHED && ! $publishedAt) {
                    $publishedAt = now();
                } elseif ($validated['status'] === TrainingLesson::STATUS_DRAFT) {
                    $publishedAt = null;
                }

                $lesson->update([
                    'title' => $validated['title'],
                    'slug' => $validated['slug'],
                    'short_description' => $validated['short_description'] ?? null,
                    'lesson_type' => $validated['lesson_type'],
                    'content' => $blocks,
                    'video_url' => $validated['video_url'] ?? null,
                    'resource_path' => $resourcePath,
                    'duration_minutes' => (int) ($validated['duration_minutes'] ?? 0),
                    'sort_order' => (int) ($validated['sort_order'] ?? $lesson->sort_order),
                    'status' => $validated['status'],
                    'published_at' => $publishedAt,
                ]);
            });
        } catch (\Throwable $e) {
            if ($newResourcePath) {
                Storage::disk('public')->delete($newResourcePath);
            }
            throw $e;
        }

        if (($newResourcePath !== null || $request->boolean('remove_resource')) && $oldResourcePath) {
            Storage::disk('public')->delete($oldResourcePath);
        }

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', "Lesson \"{$lesson->title}\" updated successfully.");
    }

    /**
     * Admin-only lesson preview (supports draft lessons).
     */
    public function preview(TrainingCourse $course, TrainingModule $module, TrainingLesson $lesson): View
    {
        $this->ensureHierarchy($course, $module, $lesson);

        return view('admin.training.lessons.preview', compact('course', 'module', 'lesson'));
    }

    /**
     * Toggle draft/published status of a lesson.
     */
    public function togglePublish(
        TrainingCourse $course,
        TrainingModule $module,
        TrainingLesson $lesson
    ): RedirectResponse {
        $this->ensureHierarchy($course, $module, $lesson);

        $newStatus = $lesson->isPublished()
            ? TrainingLesson::STATUS_DRAFT
            : TrainingLesson::STATUS_PUBLISHED;

        $lesson->update([
            'status' => $newStatus,
            'published_at' => $newStatus === TrainingLesson::STATUS_PUBLISHED ? now() : null,
        ]);

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', $newStatus === TrainingLesson::STATUS_PUBLISHED ? 'Lesson published.' : 'Lesson moved to draft.');
    }

    /**
     * Reorder lessons within a module.
     */
    public function reorder(Request $request, TrainingCourse $course, TrainingModule $module): RedirectResponse
    {
        $this->ensureHierarchy($course, $module);

        if ($request->filled('order') && is_array($request->input('order'))) {
            $order = array_values(array_map('intval', $request->input('order')));
            $validIds = $module->lessons()->pluck('id')->all();

            foreach ($order as $id) {
                abort_unless(in_array($id, $validIds, true), 403);
            }

            DB::transaction(function () use ($module, $order) {
                foreach ($order as $index => $lessonId) {
                    $module->lessons()->whereKey($lessonId)->update(['sort_order' => $index + 1]);
                }
            });

            return redirect()
                ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
                ->with('success', 'Lessons reordered successfully.');
        }

        $validated = $request->validate([
            'lesson_id' => ['required', 'integer'],
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $lesson = $module->lessons()->whereKey($validated['lesson_id'])->firstOrFail();

        DB::transaction(function () use ($module, $lesson, $validated) {
            $lessons = $module->lessons()->orderBy('sort_order')->orderBy('id')->get()->values();
            $currentIndex = $lessons->search(fn ($item) => $item->id === $lesson->id);
            $swapIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;

            if ($currentIndex === false || ! $lessons->has($swapIndex)) {
                return;
            }

            $items = $lessons->all();
            [$items[$currentIndex], $items[$swapIndex]] = [$items[$swapIndex], $items[$currentIndex]];

            foreach ($items as $index => $item) {
                $item->update(['sort_order' => $index + 1]);
            }
        });

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', 'Lessons reordered successfully.');
    }

    /**
     * Delete a lesson and its uploaded resource if any.
     */
    public function destroy(
        TrainingCourse $course,
        TrainingModule $module,
        TrainingLesson $lesson
    ): RedirectResponse {
        $this->ensureHierarchy($course, $module, $lesson);

        $resourcePath = $lesson->resource_path;

        DB::transaction(function () use ($lesson) {
            $lesson->delete();
        });

        if ($resourcePath) {
            Storage::disk('public')->delete($resourcePath);
        }

        return redirect()
            ->route('admin.training.courses.show', ['course' => $course, 'tab' => 'curriculum'])
            ->with('success', "Lesson \"{$lesson->title}\" deleted.");
    }

    protected function validateLesson(
        Request $request,
        TrainingModule $module,
        ?TrainingLesson $lesson = null
    ): array {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('training_lessons', 'slug')
                    ->where(fn ($query) => $query->where('training_module_id', $module->id))
                    ->ignore($lesson?->id),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'lesson_type' => ['required', Rule::in(array_keys(TrainingLesson::TYPES))],
            'video_url' => [
                'nullable',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value && ! str_starts_with(strtolower((string) $value), 'https://')) {
                        $fail('The video URL must use HTTPS.');
                    }
                },
            ],
            'resource_file' => [
                'nullable',
                'file',
                'max:10240',
                'extensions:pdf,zip,txt,php,js,ts,html,css,sql,json,md',
            ],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in([TrainingLesson::STATUS_DRAFT, TrainingLesson::STATUS_PUBLISHED])],
        ]);
    }

    /**
     * Normalize and validate structured JSON content blocks.
     */
    protected function parseContentBlocks(mixed $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'content_blocks' => 'Invalid lesson content blocks format.',
            ]);
        }

        $normalized = [];
        foreach ($decoded as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            if (! in_array($type, TrainingLesson::BLOCK_TYPES, true)) {
                throw ValidationException::withMessages([
                    'content_blocks' => "Unsupported content block type: {$type}.",
                ]);
            }

            $entry = ['type' => $type];

            if ($type === 'code') {
                $entry['language'] = Str::limit(trim((string) ($block['language'] ?? 'php')), 40, '');
                $entry['code'] = (string) ($block['code'] ?? '');
            } elseif (in_array($type, ['bullet_list', 'numbered_list'], true)) {
                $items = $block['items'] ?? [];
                if (is_string($items)) {
                    $items = preg_split('/\r\n|\r|\n/', $items) ?: [];
                }
                $entry['items'] = array_values(array_filter(array_map('trim', (array) $items), fn ($v) => $v !== ''));
            } elseif ($type === 'image') {
                $url = trim((string) ($block['url'] ?? ''));
                if ($url !== '' && ! filter_var($url, FILTER_VALIDATE_URL)) {
                    throw ValidationException::withMessages([
                        'content_blocks' => 'Image block URL must be a valid URL.',
                    ]);
                }
                $entry['url'] = $url;
                $entry['caption'] = trim((string) ($block['caption'] ?? ''));
            } elseif ($type === 'external_link') {
                $url = trim((string) ($block['url'] ?? ''));
                if ($url !== '' && (! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with(strtolower($url), 'https://'))) {
                    throw ValidationException::withMessages([
                        'content_blocks' => 'External link URL must be a valid HTTPS URL.',
                    ]);
                }
                $entry['url'] = $url;
                $entry['label'] = trim((string) ($block['label'] ?? $url));
            } else {
                $entry['text'] = trim((string) ($block['text'] ?? ''));
            }

            $normalized[] = $entry;
        }

        return $normalized;
    }
}
