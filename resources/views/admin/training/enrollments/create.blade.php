<x-app-layout>
    <x-slot name="header">
        <h1 class="editorial-title mb-0" style="font-family: var(--font-serif-display); font-size: 1.85rem; font-weight: 400; color: #111827; letter-spacing: -0.025em; line-height: 1.2;">
            {{ __('Enroll Trainee') }}
        </h1>
    </x-slot>

    <div class="py-3 w-100">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 py-2 mb-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb admin-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.training.enrollments') }}">Enrollments</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Enroll Trainee</li>
                </ol>
            </nav>
            <a href="{{ route('admin.training.enrollments') }}" class="btn-action-edit">&larr; Back to Enrollments</a>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="editorial-title mb-1" style="font-size: 1.35rem;">Assign Courses to Trainee</h2>
                <p class="mb-0 text-muted" style="font-size: 13px;">
                    Only published courses with at least one published module and lesson are eligible for enrollment.
                </p>
            </div>

            <form method="POST"
                  action="{{ route('admin.training.enrollments.store') }}"
                  class="p-4"
                  x-data="{
                      selectedTraineeId: @js((string) old('user_id', $selectedTraineeId ?? '')),
                      activeEnrollments: @js((object) ($activeEnrollmentsByTrainee ?? [])),
                      eligibleCourseIds: @js($eligibleCourses->pluck('id')->map(fn ($id) => (int) $id)->values()->all()),
                      selectedCourseIds: @js(array_values(array_map('intval', (array) old('course_ids', [])))),
                      isEnrolled(courseId) {
                          if (!this.selectedTraineeId) return false;
                          const enrolled = this.activeEnrollments[String(this.selectedTraineeId)] || [];
                          return enrolled.includes(Number(courseId));
                      },
                      isSelected(courseId) {
                          return this.isEnrolled(courseId) || this.selectedCourseIds.includes(Number(courseId));
                      },
                      toggleCourse(courseId, checked) {
                          if (this.isEnrolled(courseId)) return;
                          const id = Number(courseId);
                          if (checked) {
                              if (!this.selectedCourseIds.includes(id)) {
                                  this.selectedCourseIds.push(id);
                              }
                          } else {
                              this.selectedCourseIds = this.selectedCourseIds.filter(item => item !== id);
                          }
                      },
                      onTraineeChange() {
                          if (!this.selectedTraineeId) return;
                          const enrolled = this.activeEnrollments[String(this.selectedTraineeId)] || [];
                          this.selectedCourseIds = this.selectedCourseIds.filter(id => !enrolled.includes(id));
                      },
                      hasAvailableCourses() {
                          return this.eligibleCourseIds.some(id => !this.isEnrolled(id));
                      }
                  }"
                  x-init="onTraineeChange()">
                @csrf

                <div class="row g-4">
                    <div class="col-md-6">
                        <label for="user_id" class="form-label fw-semibold small text-uppercase">Trainee *</label>
                        <select id="user_id"
                                name="user_id"
                                x-model="selectedTraineeId"
                                @change="onTraineeChange()"
                                class="form-select rounded-3"
                                required>
                            <option value="">Select a trainee...</option>
                            @foreach ($trainees as $trainee)
                                <option value="{{ $trainee->id }}" @selected((string) old('user_id', $selectedTraineeId) === (string) $trainee->id)>
                                    {{ $trainee->name }} ({{ $trainee->email }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-1" :messages="$errors->get('user_id')" />
                    </div>

                    <div class="col-md-6">
                        <label for="target_completion_date" class="form-label fw-semibold small text-uppercase">Target Completion Date (Optional)</label>
                        <input type="date" id="target_completion_date" name="target_completion_date" value="{{ old('target_completion_date') }}" class="form-control rounded-3">
                        <x-input-error class="mt-1" :messages="$errors->get('target_completion_date')" />
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-uppercase">Eligible Published Courses *</label>
                        @if ($eligibleCourses->isEmpty())
                            <div class="p-3 rounded-3 border" style="background-color: #FFFBEB; border-color: #FDE68A !important; color: #92400E; font-size: 13px;">
                                No eligible courses found. Publish a course along with at least one module and lesson first.
                            </div>
                        @else
                            <div class="row g-2">
                                @foreach ($eligibleCourses as $course)
                                    <div class="col-md-6 col-lg-4">
                                        <label class="d-flex align-items-start gap-2.5 p-3 rounded-3 border w-100"
                                               :class="isEnrolled({{ $course->id }}) ? 'bg-light' : 'bg-white'"
                                               :style="isEnrolled({{ $course->id }}) ? 'cursor: not-allowed; border-color: #E2E8F0 !important; opacity: 0.85;' : 'cursor: pointer; border-color: #E2E8F0 !important;'">
                                            <input type="checkbox"
                                                   name="course_ids[]"
                                                   value="{{ $course->id }}"
                                                   class="form-check-input mt-1"
                                                   :checked="isSelected({{ $course->id }})"
                                                   :disabled="isEnrolled({{ $course->id }})"
                                                   @change="toggleCourse({{ $course->id }}, $event.target.checked)">
                                            <span class="flex-grow-1">
                                                <span class="d-flex align-items-center justify-content-between gap-2">
                                                    <span class="fw-semibold" style="font-size: 13.5px; color: #0F172A;">{{ $course->title }}</span>
                                                    <span x-show="isEnrolled({{ $course->id }})"
                                                          x-cloak
                                                          class="badge rounded-pill"
                                                          style="background-color: #DCFCE7; color: #166534; font-size: 11px; font-weight: 600;">
                                                        Already Enrolled
                                                    </span>
                                                </span>
                                                <span class="text-muted d-block" style="font-size: 12px;">{{ $course->technology }} &middot; {{ $course->difficulty }}</span>
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <div x-show="selectedTraineeId !== '' && !hasAvailableCourses()"
                                 x-cloak
                                 class="mt-2 p-2.5 rounded-3 border"
                                 style="background-color: #F0FDF4; border-color: #BBF7D0 !important; color: #166534; font-size: 12.5px;">
                                This trainee is already actively enrolled in all currently eligible courses.
                            </div>
                        @endif
                        <x-input-error class="mt-1" :messages="$errors->get('course_ids')" />
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-semibold small text-uppercase">Administrative Notes (Optional)</label>
                        <textarea id="notes" name="notes" rows="3" class="form-control rounded-3" placeholder="Optional onboarding or deadline notes...">{{ old('notes') }}</textarea>
                        <x-input-error class="mt-1" :messages="$errors->get('notes')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top" style="border-color: #F1F5F9 !important;">
                    <a href="{{ route('admin.training.enrollments') }}" class="btn-action-edit">Cancel</a>
                    <button type="submit"
                            class="btn-primary-pill border-0"
                            :disabled="@js($eligibleCourses->isEmpty()) || (selectedTraineeId !== '' && !hasAvailableCourses())">
                        Assign Course(s)
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
