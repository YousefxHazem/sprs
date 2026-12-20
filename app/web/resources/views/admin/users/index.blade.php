<x-layouts.app title="Users">
    <div class="page-head">
        <div><h1>Users</h1><p>Accounts for students, instructors, advisors and administrators. Deactivated accounts cannot sign in.</p></div>
        <a class="btn primary" href="{{ route('admin.users.create') }}">Add a user</a>
    </div>
    <section class="section">
        <form class="toolbar" method="get">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search name or email" aria-label="Search users" style="min-width:240px">
            <select name="role" aria-label="Role"><option value="">All roles</option>
                @foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected($role === $r->value)>{{ $r->label() }}</option>@endforeach
            </select>
            <button class="btn plain small">Filter</button>
        </form>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Name</th><th>Role</th><th>Student ID</th><th>Last sign-in</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td class="name"><a href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a><span class="sub">{{ $u->email }}</span></td>
                        <td>{{ $u->role->label() }}</td>
                        <td>{{ $u->student?->student_code }}</td>
                        <td class="small">{{ $u->last_login_at?->format('j M Y H:i') ?? 'Never' }}</td>
                        <td>{{ $u->is_active ? 'Active' : 'Deactivated' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </section>
</x-layouts.app>
