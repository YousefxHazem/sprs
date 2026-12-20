<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: 'Times New Roman', serif; font-size: 11pt; color: #000; }
    h1 { font-size: 16pt; margin: 0 0 4px; }
    h2 { font-size: 12.5pt; margin: 18px 0 6px; }
    p { margin: 0 0 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
    th { background: #eee; }
    td.n, th.n { text-align: right; }
</style>
</head>
<body>
<h1>Student risk report</h1>
<p>Student Performance Prediction and Recommendation System. Generated {{ $generated->format('j F Y, H:i') }}.</p>
<h2>By course</h2>
<table>
    <tr><th>Course</th><th>Instructor</th><th class="n">Week</th><th class="n">Students</th><th class="n">Low</th><th class="n">Medium</th><th class="n">High</th><th class="n">High share</th><th class="n">Open</th><th class="n">Done</th><th class="n">Overdue</th></tr>
    @foreach ($courses as $r)
        <tr><td>{{ $r['code'] }} {{ $r['title'] }}</td><td>{{ $r['instructor'] }}</td><td class="n">{{ $r['week'] }}</td><td class="n">{{ $r['total'] }}</td><td class="n">{{ $r['low'] }}</td><td class="n">{{ $r['medium'] }}</td><td class="n">{{ $r['high'] }}</td><td class="n">{{ $r['high_pct'] }}</td><td class="n">{{ $r['open'] }}</td><td class="n">{{ $r['done'] }}</td><td class="n">{{ $r['overdue'] }}</td></tr>
    @endforeach
</table>
<h2>By program</h2>
<table>
    <tr><th>Program</th><th class="n">Students</th><th class="n">Enrollments</th><th class="n">High risk</th><th class="n">Share</th></tr>
    @foreach ($programs as $p)<tr><td>{{ $p['program'] }}</td><td class="n">{{ $p['students'] }}</td><td class="n">{{ $p['enrollments'] }}</td><td class="n">{{ $p['high'] }}</td><td class="n">{{ $p['high_pct'] }}</td></tr>@endforeach
</table>
<h2>Recommendations by rule</h2>
<table>
    <tr><th>Rule</th><th class="n">Created</th><th class="n">Done</th></tr>
    @foreach ($rules as $r)<tr><td>{{ $r->rule_code }} {{ $r->title }}</td><td class="n">{{ $r->total }}</td><td class="n">{{ (int) $r->done }}</td></tr>@endforeach
</table>
<h2>Case outcomes</h2>
<table>
    <tr><th>Outcome</th><th class="n">Cases</th></tr>
    @foreach (\App\Models\Intervention::OUTCOMES as $k => $v)<tr><td>{{ $v }}</td><td class="n">{{ $outcomes[$k] ?? 0 }}</td></tr>@endforeach
</table>
</body>
</html>
