@php $editing = $user->exists; $s = $user->student; @endphp
<x-layouts.app :title="$editing ? $user->name : 'Add a user'">
    <div class="crumbs"><a href="{{ route('admin.users.index') }}">Users</a></div>
    <div class="page-head"><div><h1>{{ $editing ? $user->name : 'Add a user' }}</h1></div></div>
    <form method="post" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid-2">
        @csrf @if ($editing) @method('put') @endif
        <section class="section">
            <header><h2>Account</h2></header>
            <div class="body">
                <label class="field"><span>Full name</span><input type="text" name="name" value="{{ old('name', $user->name) }}" required>@error('name')<div class="error">{{ $message }}</div>@enderror</label>
                <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="error">{{ $message }}</div>@enderror</label>
                <label class="field"><span>Role</span>
                    <select name="role">@foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>@endforeach</select>
                    @error('role')<div class="error">{{ $message }}</div>@enderror
                </label>
                <label class="field"><span>{{ $editing ? 'New password' : 'Password' }}</span><input type="password" name="password" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
                    <small>At least 8 characters.{{ $editing ? ' Leave empty to keep the current password.' : '' }}</small>@error('password')<div class="error">{{ $message }}</div>@enderror</label>
                <input type="hidden" name="is_active" value="0">
                <label class="small" style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Account is active</label>
            </div>
        </section>
        <section class="section">
            <header><h2>Student details</h2><span class="hint">Only for the student role</span></header>
            <div class="body">
                <label class="field"><span>Student ID</span><input type="text" name="student_code" value="{{ old('student_code', $s?->student_code) }}">@error('student_code')<div class="error">{{ $message }}</div>@enderror</label>
                <label class="field"><span>Program</span><input type="text" name="program" value="{{ old('program', $s?->program ?? 'BSc Computer Science') }}">@error('program')<div class="error">{{ $message }}</div>@enderror</label>
                <label class="field"><span>Year of study</span><input type="number" name="year_of_study" min="1" max="6" value="{{ old('year_of_study', $s?->year_of_study ?? 1) }}"></label>
                <label class="field"><span>Credit hours this semester</span><input type="number" name="semester_credit_hours" min="1" max="24" value="{{ old('semester_credit_hours', $s?->semester_credit_hours ?? 15) }}"></label>
                <label class="field"><span>Advisor</span>
                    <select name="advisor_id"><option value="">Not assigned</option>@foreach ($advisors as $a)<option value="{{ $a->id }}" @selected((int) old('advisor_id', $s?->advisor_id) === $a->id)>{{ $a->name }}</option>@endforeach</select>
                </label>
            </div>
        </section>
        <div><button class="btn primary">{{ $editing ? 'Save changes' : 'Create account' }}</button></div>
    </form>
</x-layouts.app>
