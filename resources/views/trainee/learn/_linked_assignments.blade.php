@if (isset($linkedAssignments) && $linkedAssignments->isNotEmpty())
    <div class="my-4 d-flex flex-column gap-3">
        @foreach ($linkedAssignments as $linkedAssignment)
            @php
                $assignmentSubs = isset($submissionsByAssignment)
                    ? $submissionsByAssignment->get($linkedAssignment->id, collect())
                    : collect();
                $latestSub = $assignmentSubs->first();
                $attemptsUsed = $assignmentSubs->count();
            @endphp
            <div class="p-4 rounded-3 border bg-white" style="border-color: #CBD5E1 !important;">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-3">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1.5">
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Graded Assignment</span>
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Max {{ $linkedAssignment->max_marks }} Marks (Pass {{ $linkedAssignment->passing_marks }})</span>
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Attempts: {{ $attemptsUsed }} / {{ $linkedAssignment->max_attempts }}</span>
                            @if ($linkedAssignment->due_date)
                                <span class="badge-count-pill text-nowrap" style="font-size: 11px;">Due {{ $linkedAssignment->due_date->format('M d, Y') }}</span>
                            @endif
                        </div>

                        <h4 class="editorial-title mb-1" style="font-size: 1.15rem; color: #0F172A;">
                            {{ $linkedAssignment->title }}
                        </h4>

                        @if ($linkedAssignment->short_description)
                            <p class="mb-0 text-muted" style="font-size: 13.5px; line-height: 1.55;">
                                {{ $linkedAssignment->short_description }}
                            </p>
                        @endif
                    </div>

                    <div class="flex-shrink-0">
                        <a href="{{ route('training.my-courses.assignments.show', [$course, $linkedAssignment]) }}"
                           class="btn-primary-pill text-nowrap">
                            Submit Exercise
                        </a>
                    </div>
                </div>

                @if ($latestSub)
                    <div class="mt-3 pt-3 border-top d-flex flex-column gap-2" style="border-color: #F1F5F9 !important;">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-semibold" style="color: #475569;">Latest Submission (Attempt #{{ $latestSub->attempt_number }}):</span>
                            <span class="badge-count-pill text-nowrap" style="font-size: 11px;">
                                {{ $latestSub->statusLabel() }}
                            </span>
                            @if ($latestSub->marks_awarded !== null)
                                <span class="badge rounded-pill px-2.5 py-1 text-nowrap"
                                      style="{{ $latestSub->isPassed() ? 'background-color: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;' : 'background-color: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA;' }} font-size: 11.5px; font-weight: 600;">
                                    Marks: {{ $latestSub->marks_awarded }} / {{ $linkedAssignment->max_marks }}
                                </span>
                            @endif
                        </div>

                        @if ($latestSub->feedback)
                            <div class="p-2.5 rounded-2 small" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; color: #334155;">
                                <strong>Instructor Feedback:</strong> {{ $latestSub->feedback }}
                            </div>
                        @endif

                        @if ($assignmentSubs->count() > 1)
                            <div class="mt-1">
                                <div class="small fw-semibold mb-1" style="color: #64748B; font-size: 11.5px;">Attempt History</div>
                                <div class="d-flex flex-column gap-1">
                                    @foreach ($assignmentSubs as $sub)
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small py-1 px-2 rounded-2" style="background-color: #F8FAFC;">
                                            <span>Attempt #{{ $sub->attempt_number }} ({{ ucfirst(str_replace('_', ' ', $sub->submission_type)) }}) &middot; {{ $sub->submitted_at?->format('M d, Y H:i') }}</span>
                                            <span class="fw-medium">{{ $sub->statusLabel() }}@if($sub->marks_awarded !== null) &mdash; {{ $sub->marks_awarded }} / {{ $linkedAssignment->max_marks }}@endif</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@else
    <div class="my-3 px-3 py-2.5 rounded-3 border d-flex align-items-center justify-content-between" style="background-color: #F8FAFC; border-color: #E2E8F0 !important;">
        <span class="small text-muted fw-medium">Practice only &ndash; no submission required</span>
    </div>
@endif
