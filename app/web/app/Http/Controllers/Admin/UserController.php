<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->query('role');
        $q = $request->query('q');
        $users = User::query()
            ->when($role, fn ($x) => $x->where('role', $role))
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->with('student')->orderBy('role')->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'q'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'student', 'is_active' => true]),
            'advisors' => User::where('role', 'advisor')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'],
                'password' => $data['password'], 'is_active' => $data['is_active'] ?? false]);
            if ($data['role'] === 'student') {
                Student::create(['user_id' => $user->id, 'student_code' => $data['student_code'], 'program' => $data['program'],
                    'year_of_study' => $data['year_of_study'] ?? 1, 'semester_credit_hours' => $data['semester_credit_hours'] ?? 15,
                    'advisor_id' => $data['advisor_id'] ?? null]);
            }

            return $user;
        });
        AuditLog::record('user.created', $user, ['role' => $data['role']]);

        return redirect()->route('admin.users.index')->with('status', "Account created for {$user->name}.");
    }

    public function edit(User $user)
    {
        $user->load('student');

        return view('admin.users.form', ['user' => $user, 'advisors' => User::where('role', 'advisor')->orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id && (($data['role'] ?? '') !== 'admin' || empty($data['is_active']))) {
            return back()->withErrors(['role' => 'You cannot remove your own administrator access.']);
        }
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'is_active' => $data['is_active'] ?? false]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $changes = array_keys($user->getDirty());
        $user->save();
        if ($user->hasRole(Role::Student)) {
            Student::updateOrCreate(['user_id' => $user->id], [
                'student_code' => $data['student_code'], 'program' => $data['program'],
                'year_of_study' => $data['year_of_study'] ?? 1, 'semester_credit_hours' => $data['semester_credit_hours'] ?? 15,
                'advisor_id' => $data['advisor_id'] ?? null,
            ]);
        }
        AuditLog::record('user.updated', $user, ['fields' => array_values(array_diff($changes, ['password', 'updated_at']))
            + (in_array('password', $changes, true) ? ['password_reset' => true] : [])]);

        return redirect()->route('admin.users.index')->with('status', "Saved changes to {$user->name}.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $studentId = $user?->student?->id;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_column(Role::cases(), 'value'))],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
            'student_code' => ['required_if:role,student', 'nullable', 'string', 'max:20', Rule::unique('students')->ignore($studentId)],
            'program' => ['required_if:role,student', 'nullable', 'string', 'max:255'],
            'year_of_study' => ['nullable', 'integer', 'between:1,6'],
            'semester_credit_hours' => ['nullable', 'integer', 'between:1,24'],
            'advisor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'advisor')],
        ]);
    }
}
