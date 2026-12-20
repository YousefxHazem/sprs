<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | SPRS</title>
    @vite(['resources/css/app.css'])
</head>
<body>
<div class="login">
    @php
    $week = (int) (\App\Models\Course::max('current_week') ?? 0);
    $total = (int) (\App\Models\Course::max('total_weeks') ?: 15);
@endphp
    <section class="side">
        <div class="top">
            <span class="brand-big">sprs<em>.</em></span>
            <span class="label">Applied Science University</span>
        </div>
        <div>
            <h1>Every student, seen in time.</h1>
            <p>Attendance, LMS activity and marks are checked every week. Advisors and instructors see who needs support, why, and what to do next.</p>
        </div>
        <div>
            <div class="label">@if ($week) Week {{ $week }} of {{ $total }} · predictions updated nightly @else Student Performance Prediction and Recommendation System @endif</div>
            @if ($week)
                <div class="sem-dots" aria-hidden="true">
                    @for ($w = 1; $w <= $total; $w++)<i class="{{ $w == $week ? 'now' : ($w > $week ? 'later' : '') }}" style="animation-delay: {{ $w * 25 }}ms"></i>@endfor
                </div>
            @endif
        </div>
    </section>
    <section class="form">
        <form method="post" action="{{ url('/login') }}" novalidate>
            @csrf
            <h2>Welcome back</h2>
            <p class="muted small" style="margin-bottom:20px">Staff sign in with their email. Students use their student ID.</p>
            <label class="field">
                <span>Email or student ID</span>
                <input type="text" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="current-password" required>
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </label>
            <label class="small" style="display:flex;gap:8px;align-items:center;margin-bottom:18px">
                <input type="checkbox" name="remember" value="1"> Keep me signed in on this computer
            </label>
            <button class="btn primary" type="submit" style="width:100%;justify-content:space-between;padding:12px 20px">Sign in <span aria-hidden="true">→</span></button>
            @if (app()->environment('local'))
                <div class="demo-logins">
                    <p class="small muted">Demo accounts. Choose one to sign in straight away.</p>
                    <div class="demo-grid">
                        @foreach ([
                            ['Administrator', 'Yousef Hazem', 'yousef@sprs.test'],
                            ['Advisor', 'Dr. Huda Al Mansoori', 'huda.almansoori@sprs.test'],
                            ['Instructor', 'Dr. Amal Al Sadah', 'amal.alsadah@sprs.test'],
                            ['Student', 'Yasmeen Al Shehabi', '20233197544'],
                        ] as [$role, $who, $login])
                            <button type="button" class="demo-btn" data-login="{{ $login }}">
                                <strong>{{ $role }}</strong><span>{{ $who }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <script>
                    document.querySelectorAll('.demo-btn').forEach(function (b) {
                        b.addEventListener('click', function () {
                            var f = b.closest('form');
                            f.querySelector('[name=email]').value = b.dataset.login;
                            f.querySelector('[name=password]').value = 'password';
                            f.submit();
                        });
                    });
                </script>
            @endif
        </form>
    </section>
</div>
</body>
</html>
