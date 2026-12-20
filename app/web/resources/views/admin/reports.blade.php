<x-layouts.app title="Reports">
    <div class="page-head">
        <div><h1>Reports</h1><p>Risk and follow-up by course and by program, for department meetings. Generated {{ $generated->format('j F Y, H:i') }}.</p></div>
        <div style="display:flex;gap:8px">
            <a class="btn plain" href="{{ route('admin.reports.csv') }}">Download CSV</a>
            <a class="btn primary" href="{{ route('admin.reports.pdf') }}">Download PDF</a>
        </div>
    </div>
    <section class="section">
        <header><h2>By course</h2></header>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Course</th><th>Week</th><th class="num">Students</th><th class="num">Low</th><th class="num">Medium</th><th class="num">High</th><th class="num">High share</th><th class="num">Actions open</th><th class="num">Done</th><th class="num">Overdue</th></tr></thead>
                <tbody>
                @foreach ($courses as $r)
                    <tr><td class="name">{{ $r['code'] }}<span class="sub">{{ $r['title'] }}, {{ $r['instructor'] }}</span></td><td>{{ $r['week'] }}</td>
                        <td class="num">{{ $r['total'] }}</td><td class="num">{{ $r['low'] }}</td><td class="num">{{ $r['medium'] }}</td><td class="num">{{ $r['high'] }}</td><td class="num">{{ $r['high_pct'] }}</td>
                        <td class="num">{{ $r['open'] }}</td><td class="num">{{ $r['done'] }}</td><td class="num" style="{{ $r['overdue'] ? 'color:var(--color-high);font-weight:700' : '' }}">{{ $r['overdue'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <div class="grid-2">
        <section class="section">
            <header><h2>By program</h2></header>
            <table class="data">
                <thead><tr><th>Program</th><th class="num">Students</th><th class="num">Enrollments</th><th class="num">High risk</th><th class="num">Share</th></tr></thead>
                <tbody>@foreach ($programs as $p)<tr><td>{{ $p['program'] }}</td><td class="num">{{ $p['students'] }}</td><td class="num">{{ $p['enrollments'] }}</td><td class="num">{{ $p['high'] }}</td><td class="num">{{ $p['high_pct'] }}</td></tr>@endforeach</tbody>
            </table>
        </section>
        <section class="section">
            <header><h2>Recommendations by rule</h2></header>
            <table class="data">
                <thead><tr><th>Rule</th><th class="num">Created</th><th class="num">Done</th></tr></thead>
                <tbody>@foreach ($rules as $r)<tr><td>{{ $r->rule_code }} {{ $r->title }}</td><td class="num">{{ $r->total }}</td><td class="num">{{ (int) $r->done }}</td></tr>@endforeach</tbody>
            </table>
        </section>
    </div>
</x-layouts.app>
