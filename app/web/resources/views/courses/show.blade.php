@php
    $levels = ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'];
    $q = fn ($extra) => route('courses.show', $course).'?'.http_build_query(array_filter(array_merge(['risk' => $level, 'sort' => $sort], $extra)));
    $total = array_sum($counts->all());
@endphp
<x-layouts.app :title="$course->code">
    <div class="crumbs"><a href="{{ route('courses.index') }}">Courses</a></div>
    <div class="page-head">
        <div>
            <h1>{{ $course->label() }}</h1>
            <p>{{ $course->instructor?->name }}. Week {{ $course->current_week }} of {{ $course->total_weeks }}, {{ $total }} students.
               @if ($lastOk) Risk last checked {{ $lastOk->created_at->format('l j F, H:i') }}.@else Risk has not been checked yet.@endif</p>
        </div>
        <form method="post" action="{{ route('courses.predict', $course) }}" class="no-print">
            @csrf
            <button class="btn primary" @disabled(! $serviceUp) title="{{ $serviceUp ? '' : 'The prediction service is offline' }}">Update predictions</button>
        </form>
    </div>

    @unless ($serviceUp)
        <div class="notice warn">The prediction service is offline, so the results below are from the last successful run. Ask the administrator to start it.</div>
    @endunless

    <dl class="figures">
        <div class="is-high"><dt>High risk</dt><dd>{{ $counts['high'] ?? 0 }}</dd></div>
        <div><dt>Medium risk</dt><dd>{{ $counts['medium'] ?? 0 }}</dd></div>
        <div><dt>Low risk</dt><dd>{{ $counts['low'] ?? 0 }}</dd></div>
        <div><dt>Share at high risk</dt><dd>{{ $total ? round(100 * ($counts['high'] ?? 0) / $total) : 0 }}%</dd></div>
    </dl>

    <section class="section">
        <div class="toolbar">
            <nav class="segmented" aria-label="Filter by risk">
                <a href="{{ $q(['risk' => null]) }}" aria-current="{{ $level ? 'false' : 'true' }}">All</a>
                @foreach ($levels as $k => $v)
                    <a href="{{ $q(['risk' => $k]) }}" aria-current="{{ $level === $k ? 'true' : 'false' }}">{{ $v }} ({{ $counts[$k] ?? 0 }})</a>
                @endforeach
            </nav>
            <span class="small muted" style="margin-left:auto">Sort by</span>
            <nav class="segmented" aria-label="Sort">
                @foreach (['risk' => 'Risk', 'attendance' => 'Attendance', 'score' => 'Marks', 'name' => 'Name'] as $k => $v)
                    <a href="{{ $q(['sort' => $k]) }}" aria-current="{{ $sort === $k ? 'true' : 'false' }}">{{ $v }}</a>
                @endforeach
            </nav>
        </div>
        @if ($rows->isEmpty())
            <div class="empty">No students match this filter.</div>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Student</th><th>Risk</th><th class="hide-sm">Weeks 1 to {{ $course->current_week }}</th><th class="num">Attendance</th><th class="num hide-sm">Average</th><th class="num hide-sm">Missed</th><th>Main reason</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $e)
                        @php $p = $e->currentPrediction; $f = $p?->features; $top = $p?->concerns()[0] ?? null; @endphp
                        <tr>
                            <td class="name"><a href="{{ route('students.show', $e->student) }}">{{ $e->student->user->name }}</a><span class="sub">{{ $e->student->student_code }}</span></td>
                            <td><x-risk :level="$p?->risk_level" :probability="$p?->probability" /></td>
                            <td class="hide-sm"><x-week-cells :enrollment="$e" :median="$median" /></td>
                            <td class="num">{{ $f ? round($f['attendance_rate'] * 100).'%' : '' }}</td>
                            <td class="num hide-sm">{{ $f ? ($f['avg_score'] > 0 ? round($f['avg_score']).'%' : 'None') : '' }}</td>
                            <td class="num hide-sm">{{ $f ? (int) $f['missed_assessments'] : '' }}</td>
                            <td class="reason">@if ($p && $p->risk_level !== 'low')<span class="pen">{{ $top['text'] ?? '' }}</span>@elseif ($p)<span class="pen ok">on track</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="body" style="border-top:1px solid var(--color-line)"><x-obs-key /></div>
        @endif
    </section>
</x-layouts.app>
