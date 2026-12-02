<?php

namespace App\Http\Controllers\Trainee;

use App\Http\Controllers\Controller;
use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentSubmission;
use App\Models\TrainingCourse;
use App\Models\TrainingEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    protected function authorizeAccess($user, TrainingCourse $course, TrainingAssignment $assignment): TrainingEnrollment
    {
        abort_unless($course->isPublished() && $assignment->isPublished(), 403);
        abort_unless((int) $assignment->training_course_id === (int) $course->id, 404);

        $enrollment = TrainingEnrollment::query()
            ->visibleToTrainee()
            ->where('user_id', $user->id)
            ->where('training_course_id', $course->id)
            ->first();

        abort_unless($enrollment !== null, 403);

        return $enrollment;
    }

    public function show(Request $request, TrainingCourse $course, TrainingAssignment $assignment): View
    {
        $user = $request->user();
        $enrollment = $this->authorizeAccess($user, $course, $assignment);

        $assignment->load(['module', 'lesson']);

        $submissions = TrainingAssignmentSubmission::query()
            ->where('training_assignment_id', $assignment->id)
            ->where('user_id', $user->id)
            ->orderByDesc('attempt_number')
            ->get();

        $latestSubmission = $submissions->first();
        $attemptsUsed = $submissions->count();
        $isPastDue = $assignment->due_date !== null && now()->greaterThan($assignment->due_date);

        $canSubmit = ! $enrollment->isCancelled()
            && ($attemptsUsed === 0 || ($assignment->allow_resubmission && $attemptsUsed < $assignment->max_attempts))
            && (! $isPastDue || $assignment->allow_late_submission);

        return view('trainee.assignments.show', compact(
            'course',
            'assignment',
            'enrollment',
            'submissions',
            'latestSubmission',
            'attemptsUsed',
            'isPastDue',
            'canSubmit'
        ));
    }

    public function submit(Request $request, TrainingCourse $course, TrainingAssignment $assignment): RedirectResponse
    {
        $user = $request->user();
        $enrollment = $this->authorizeAccess($user, $course, $assignment);

        abort_if($enrollment->isCancelled(), 403, 'Active or completed enrollment is required to submit assignments.');

        $isPastDue = $assignment->due_date !== null && now()->greaterThan($assignment->due_date);
        if ($isPastDue && ! $assignment->allow_late_submission) {
            throw ValidationException::withMessages([
                'submission' => 'The due date for this assignment has passed and late submissions are not permitted.',
            ]);
        }

        $acceptedTypes = $assignment->accepted_submission_types ?: ['text'];
        $maxKb = (int) ($assignment->max_upload_size_kb ?: 5120);

        $validated = $request->validate([
            'submission_type' => ['required', Rule::in($acceptedTypes)],
            'text_response' => ['nullable', 'string', 'max:50000'],
            'code_submission' => ['nullable', 'string', 'max:100000'],
            'code_language' => ['nullable', 'string', 'max:40'],
            'submission_file' => [
                'nullable',
                'file',
                "max:{$maxKb}",
                'extensions:pdf,zip,txt,php,js,ts,html,css,sql,json,md',
            ],
        ]);

        $type = $validated['submission_type'];
        if (in_array($type, ['text', 'text_file'], true) && trim((string) ($validated['text_response'] ?? '')) === '') {
            throw ValidationException::withMessages(['text_response' => 'A text response is required for this submission type.']);
        }
        if ($type === 'code' && trim((string) ($validated['code_submission'] ?? '')) === '') {
            throw ValidationException::withMessages(['code_submission' => 'Code submission is required.']);
        }
        if (in_array($type, ['file', 'text_file'], true) && ! $request->hasFile('submission_file')) {
            throw ValidationException::withMessages(['submission_file' => 'Please attach a file for this submission type.']);
        }

        $storedFilePath = null;
        $originalFilename = null;
        if ($request->hasFile('submission_file')) {
            $file = $request->file('submission_file');
            $originalFilename = basename($file->getClientOriginalName());
            $storedFilePath = $file->store("training/submissions/{$assignment->id}/{$user->id}", 'local');
        }

        try {
            DB::transaction(function () use ($assignment, $user, $validated, $isPastDue, $storedFilePath, $originalFilename) {
                $existingCount = TrainingAssignmentSubmission::query()
                    ->where('training_assignment_id', $assignment->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->count();

                if ($existingCount >= 1 && ! $assignment->allow_resubmission) {
                    throw ValidationException::withMessages([
                        'submission' => 'Resubmission is not allowed for this assignment.',
                    ]);
                }

                if ($existingCount >= (int) $assignment->max_attempts) {
                    throw ValidationException::withMessages([
                        'submission' => 'You have reached the maximum number of attempts for this assignment.',
                    ]);
                }

                TrainingAssignmentSubmission::create([
                    'training_assignment_id' => $assignment->id,
                    'user_id' => $user->id,
                    'attempt_number' => $existingCount + 1,
                    'submission_type' => $validated['submission_type'],
                    'text_response' => $validated['text_response'] ?? null,
                    'code_submission' => $validated['code_submission'] ?? null,
                    'code_language' => $validated['code_language'] ?? null,
                    'file_path' => $storedFilePath,
                    'original_filename' => $originalFilename,
                    'status' => TrainingAssignmentSubmission::STATUS_SUBMITTED,
                    'is_late' => $isPastDue,
                    'submitted_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            if ($storedFilePath) {
                Storage::disk('local')->delete($storedFilePath);
            }
            throw $e;
        }

        return redirect()
            ->route('training.my-courses.assignments.show', [$course, $assignment])
            ->with('success', 'Assignment submitted successfully.');
    }

    public function downloadSubmission(
        Request $request,
        TrainingCourse $course,
        TrainingAssignment $assignment,
        TrainingAssignmentSubmission $submission
    ): StreamedResponse {
        $user = $request->user();
        $this->authorizeAccess($user, $course, $assignment);

        abort_unless(
            (int) $submission->user_id === (int) $user->id
            && (int) $submission->training_assignment_id === (int) $assignment->id,
            403
        );

        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download(
            $submission->file_path,
            basename($submission->original_filename ?: $submission->file_path)
        );
    }
}
