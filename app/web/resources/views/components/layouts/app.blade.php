@php
    use App\Enums\Role;
    $u = auth()->user();
    $is = fn (...$names) => request()->routeIs(...$names) ? 'page' : 'false';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dashboard' }} | SPRS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="shell">
    <aside class="sidebar">
      <div class="sidebar-inner">
        <div class="brand">
            <div>
                <strong>sprs<em>.</em></strong>
                <span>Student support</span>
            </div>
            <button class="menu-toggle" aria-expanded="false" aria-controls="main-nav">Menu</button>
        </div>
        <nav class="nav" id="main-nav" aria-label="Main">
            @if ($u->hasRole(Role::Student))
                <a href="{{ route('student.dashboard') }}" aria-current="{{ $is('student.dashboard') }}">My progress</a>
            @endif
            @if ($u->hasRole(Role::Advisor))
                <a href="{{ route('advisor.dashboard') }}" aria-current="{{ $is('advisor.dashboard') }}">Caseload</a>
                <a href="{{ route('cases.index') }}" aria-current="{{ $is('cases.*') }}">Cases</a>
            @endif
            @if ($u->hasRole(Role::Instructor))
                <a href="{{ route('courses.index') }}" aria-current="{{ $is('courses.*') }}">My courses</a>
            @endif
            @if ($u->hasRole(Role::Admin))
                <a href="{{ route('admin.overview') }}" aria-current="{{ $is('admin.overview') }}">Overview</a>
                <a href="{{ route('courses.index') }}" aria-current="{{ $is('courses.*') }}">Course risk</a>
                <a href="{{ route('advisor.dashboard') }}" aria-current="{{ $is('advisor.dashboard') }}">All caseloads</a>
                <a href="{{ route('cases.index') }}" aria-current="{{ $is('cases.*') }}">Cases</a>
                <div class="nav-group">Administration</div>
                <a href="{{ route('admin.import') }}" aria-current="{{ $is('admin.import') }}">Import data</a>
                <a href="{{ route('admin.courses.index') }}" aria-current="{{ $is('admin.courses.*') }}">Courses and weeks</a>
                <a href="{{ route('admin.users.index') }}" aria-current="{{ $is('admin.users.*') }}">Users</a>
                <a href="{{ route('admin.reports') }}" aria-current="{{ $is('admin.reports') }}">Reports</a>
                <a href="{{ route('admin.model') }}" aria-current="{{ $is('admin.model') }}">Prediction model</a>
                <a href="{{ route('admin.audit') }}" aria-current="{{ $is('admin.audit') }}">Audit log</a>
            @endif
            <a href="{{ route('alerts.index') }}" aria-current="{{ $is('alerts.*') }}">Alerts @if ($unreadAlerts)<span class="count">{{ $unreadAlerts }}</span>@endif</a>
        </nav>
        <div class="me">
            <div class="who">{{ $u->name }}</div>
            <div class="role">{{ $u->role->label() }}</div>
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
      </div>
    </aside>
    <main class="main" id="content">
        @include('partials.flash')
        {{ $slot }}
    </main>
</div>
</body>
</html>
