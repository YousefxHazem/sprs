<x-layouts.app title="Courses">
    <div class="page-head">
        <div>
            <h1>{{ auth()->user()->hasRole(\App\Enums\Role::Admin) ? 'Course risk' : 'My courses' }}</h1>
            <p>Risk levels from the most recent prediction run. Open a course to see every student and the reasons.</p>
        </div>
    </div>
    <section class="section">
        @if ($courses->isEmpty())
            <div class="empty">You are not assigned to any course this semester. Ask the administrator to assign you.</div>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Course</th><th>Week</th><th class="num">Students</th><th class="num">High</th><th class="num">Medium</th><th class="num">Low</th><th>Last prediction</th></tr></thead>
                    <tbody>
                    @foreach ($courses as $c)
                        @php $g = $c->enrollments->groupBy(fn ($e) => $e->currentPrediction?->risk_level ?? 'none')->map->count(); $run = $c->runs->first(); @endphp
                        <tr>
                            <td class="name"><a href="{{ route('courses.show', $c) }}">{{ $c->code }} {{ $c->title }}</a><span class="sub">{{ $c->instructor?->name }}</span></td>
                            <td>{{ $c->current_week }} of {{ $c->total_weeks }}</td>
                            <td class="num">{{ $c->enrollments->count() }}</td>
                            <td class="num" style="color:var(--color-high);font-weight:700">{{ $g['high'] ?? 0 }}</td>
                            <td class="num">{{ $g['medium'] ?? 0 }}</td>
                            <td class="num">{{ $g['low'] ?? 0 }}</td>
                            <td class="small">@if ($run){{ $run->created_at->format('j M H:i') }}@if($run->status !== 'ok') <span style="color:var(--color-high)">failed</span>@endif @else <span class="muted">Never</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
