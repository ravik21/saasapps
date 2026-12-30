<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesTrainingCurriculum;
use App\Http\Controllers\Controller;
use App\Models\TrainingEnrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class TraineeController extends Controller
{
    use ManagesTrainingCurriculum;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $query = $this->traineesQuery()->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->whereNotNull('email_verified_at');
        } elseif ($status === 'pending') {
            $query->whereNull('email_verified_at');
        }

        $trainees = $query->paginate(config('app.pagination_per_page', 15))->withQueryString();

        $assignedCounts = [];
        if (Schema::hasTable('training_enrollments') && $trainees->isNotEmpty()) {
            $assignedCounts = TrainingEnrollment::query()
                ->visibleToTrainee()
                ->whereIn('user_id', $trainees->pluck('id')->all())
                ->groupBy('user_id')
                ->select('user_id', DB::raw('COUNT(*) as total'))
                ->pluck('total', 'user_id')
                ->all();
        }

        return view('admin.training.trainees', compact('trainees', 'search', 'status', 'assignedCounts'));
    }

    public function create(): View
    {
        $trainee = new User();

        return view('admin.training.trainees.form', compact('trainee'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'designation' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        DB::transaction(function () use ($validated, $request) {
            Role::firstOrCreate(['name' => 'Trainee', 'guard_name' => 'web']);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'designation' => $validated['designation'] ?: 'Trainee',
                'password' => Hash::make($validated['password']),
            ]);

            if ($request->boolean('mark_verified', true)) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $user->assignRole('Trainee');
        });

        return redirect()
            ->route('admin.training.trainees')
            ->with('success', 'Trainee account created successfully.');
    }

    public function edit(User $trainee): View
    {
        abort_unless($trainee->hasRole('Trainee'), 404);

        return view('admin.training.trainees.form', compact('trainee'));
    }

    public function update(Request $request, User $trainee): RedirectResponse
    {
        abort_unless($trainee->hasRole('Trainee'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($trainee->id),
            ],
            'designation' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $trainee->name = $validated['name'];
        $trainee->email = $validated['email'];
        $trainee->designation = $validated['designation'] ?: 'Trainee';

        if (! empty($validated['password'])) {
            $trainee->password = Hash::make($validated['password']);
        }

        if ($request->has('mark_verified')) {
            $trainee->email_verified_at = $request->boolean('mark_verified')
                ? ($trainee->email_verified_at ?? now())
                : null;
        }

        $trainee->save();

        return redirect()
            ->route('admin.training.trainees')
            ->with('success', 'Trainee updated successfully.');
    }

    public function destroy(Request $request, User $trainee): RedirectResponse
    {
        abort_unless($trainee->hasRole('Trainee'), 404);

        if ($request->user()?->id === $trainee->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $trainee->delete();

        return redirect()
            ->route('admin.training.trainees')
            ->with('success', 'Trainee deleted successfully.');
    }
}
