@php
    $chart = [
        'type' => 'bar',
        'data' => [
            'labels' => $byCourse->map(fn ($r) => $r['course']->code)->values(),
            'datasets' => [
                ['label' => 'High', 'data' => $byCourse->pluck('high')->values(), 'backgroundColor' => '#ef6a55'],
                ['label' => 'Medium', 'data' => $byCourse->pluck('medium')->values(), 'backgroundColor' => '#f2b33d'],
                ['label' => 'Low', 'data' => $byCourse->pluck('low')->values(), 'backgroundColor' => '#9cc7a4'],
            ],
        ],
        'options' => ['scales' => ['x' => ['stacked' => true, 'grid' => ['display' => false]], 'y' => ['stacked' => true, 'title' => ['display' => true, 'text' => 'Students']]]],
    ];
    $recTotal = array_sum($recs->all());
@endphp
<x-layouts.app title="Overview">
    <div class="page-head">
        <div>
            <h1>Overview</h1>
            <p>Risk across all courses this semester, and whether the suggested support is being followed up.</p>
        </div>
        <form method="post" action="{{ route('admin.predict') }}">@csrf<button class="btn primary" @disabled(! $health)>Update predictions for all courses</button></form>
    </div>

    @if ($health)
        <div class="notice">Prediction service online, model {{ $health['model'] }}, trained {{ \Carbon\Carbon::parse($health['trained_at'])->format('j M Y') }}.</div>
    @else
        <div class="notice bad">The prediction service is not reachable at {{ config('sprs.service_url') }}. Start it with <code>python ml/service/app.py</code>. Pages keep showing the last results until then.</div>
    @endif

    <dl class="figures">
        <div><dt>Students</dt><dd>{{ $totals['students'] }}<small>{{ $totals['enrollments'] }} enrollments</small></dd></div>
        <div class="is-high"><dt>High risk</dt><dd>{{ $totals['high'] }}</dd></div>
        <div><dt>Medium risk</dt><dd>{{ $totals['medium'] }}</dd></div>
        <div><dt>Actions done</dt><dd>{{ $recs['done'] ?? 0 }}<small>of {{ $recTotal }}</small></dd></div>
        <div><dt>Overdue actions</dt><dd style="{{ $overdue ? 'color:var(--color-high)' : '' }}">{{ $overdue }}</dd></div>
    </dl>

    <div class="grid-2">
        <section class="section">
            <header><h2>Risk by course</h2><span class="hint">Current week</span></header>
            <div class="body"><div class="chart-box"><canvas data-chart='@json($chart)' aria-label="Stacked bar chart of risk levels by course"></canvas></div></div>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Course</th><th>Instructor</th><th class="num">Students</th><th class="num">High</th><th class="num">Medium</th><th class="num">Low</th></tr></thead>
                    <tbody>
                    @foreach ($byCourse as $r)
                        <tr>
                            <td class="name"><a href="{{ route('courses.show', $r['course']) }}">{{ $r['course']->code }}</a><span class="sub">{{ $r['course']->title }}</span></td>
                            <td>{{ $r['course']->instructor?->name ?? 'Not assigned' }}</td>
                            <td class="num">{{ $r['total'] }}</td>
                            <td class="num" style="color:var(--color-high);font-weight:700">{{ $r['high'] }}</td>
                            <td class="num">{{ $r['medium'] }}</td>
                            <td class="num">{{ $r['low'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <div class="stack">
            <section class="section">
                <header><h2>Support follow-through</h2></header>
                <div class="body">
                    <dl class="facts">
                        <dt>Actions open</dt><dd>{{ $recs['open'] ?? 0 }}</dd>
                        <dt>Actions done</dt><dd>{{ $recs['done'] ?? 0 }}</dd>
                        <dt>Actions dismissed</dt><dd>{{ $recs['dismissed'] ?? 0 }}</dd>
                        <dt>Cases open</dt><dd>{{ ($cases['open'] ?? 0) + ($cases['in_progress'] ?? 0) + ($cases['follow_up'] ?? 0) }}</dd>
                        <dt>Cases closed</dt><dd>{{ $cases['closed'] ?? 0 }}</dd>
                        @foreach (\App\Models\Intervention::OUTCOMES as $k => $v)
                            <dt>Outcome: {{ strtolower($v) }}</dt><dd>{{ $outcomes[$k] ?? 0 }}</dd>
                        @endforeach
                    </dl>
                </div>
            </section>
            <section class="section">
                <header><h2>Recent prediction runs</h2></header>
                @if ($runs->isEmpty())
                    <div class="empty">No runs yet.</div>
                @else
                    <table class="data">
                        <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <td>{{ $run->course->code }}, week {{ $run->week }}<span class="sub">{{ $run->created_at->format('j M H:i') }}, {{ $run->user?->name ?? 'automatic run' }}</span></td>
                                <td class="small">@if ($run->status === 'ok'){{ $run->students }} students @else<span style="color:var(--color-high)">{{ $run->message }}</span>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
