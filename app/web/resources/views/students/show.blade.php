@php
    use App\Enums\Role;
    use App\Models\Intervention;
    $me = auth()->user();
    $isAdvisor = $me->hasRole(Role::Advisor, Role::Admin);
    $isInstructor = $me->hasRole(Role::Instructor);
    $maxImpact = max(0.01, collect($enrollments)->flatMap(fn ($e) => $e->currentPrediction?->factors ?? [])->map(fn ($f) => abs($f['impact']))->max() ?? 0.01);
@endphp
<x-layouts.app :title="$student->user->name">
    <div class="crumbs">
        @if ($isAdvisor)<a href="{{ route('advisor.dashboard') }}">Caseload</a>@else<a href="{{ route('courses.index') }}">My courses</a>@endif
    </div>
    <div class="page-head">
        <div>
            <h1>{{ $student->user->name }}</h1>
            <p>{{ $student->student_code }}, {{ $student->program }}, year {{ $student->year_of_study }}.
               GPA {{ $student->cumulative_gpa ?? 'not recorded' }}, {{ $student->semester_credit_hours }} credit hours this semester.
               Advisor: {{ $student->advisor?->name ?? 'not assigned' }}.</p>
        </div>
        <a class="btn plain" href="mailto:{{ $student->user->email }}">Email student</a>
    </div>

    @foreach ($enrollments as $e)
        @php $p = $e->currentPrediction; $course = $e->course; @endphp
        <section class="section">
            <header>
                <div>
                    <h2>{{ $course->label() }}</h2>
                    <div class="hint">{{ $course->instructor?->name }}. Checked at week {{ $p?->week ?? $course->current_week }} of {{ $course->total_weeks }}@if($e->prev_attempts), {{ $e->prev_attempts }} previous {{ Str::plural('attempt', $e->prev_attempts) }}@endif.@if($p?->isEarlyEstimate()) <span class="pen">Early estimate: predictions are more reliable from week 9.</span>@endif</div>
                </div>
                <x-risk :level="$p?->risk_level" :probability="$p?->probability" />
            </header>
            <div class="body">
                <div class="grid-2">
                    <div class="stack">
                        @if ($p)
                            <div>
                                <h3 style="font-weight:700;margin-bottom:4px">Why this risk level</h3>
                                <p class="small muted" style="margin-bottom:6px">The factors that moved this prediction most. Red raises risk, green lowers it.</p>
                                <ul class="factors">
                                    @foreach ($p->factors as $f)
                                        <li>
                                            <div class="meter {{ $f['impact'] < 0 ? 'down' : '' }}" title="{{ $f['direction'] }}"><span style="width:{{ 11 * max(1, round(10 * abs($f['impact']) / $maxImpact)) }}px"></span></div>
                                            <div>{{ $f['text'] }}</div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <p class="muted">No prediction has been run for this course yet.</p>
                        @endif

                        @php $recs = $e->recommendations; @endphp
                        @if ($recs->isNotEmpty())
                            <div>
                                <h3 style="font-weight:700;margin-bottom:6px">Suggested actions</h3>
                                <ul class="recs" style="border:1px solid var(--color-line);border-radius:8px">
                                    @foreach ($recs as $r)
                                        <li class="{{ $r->status !== 'open' ? 'done' : '' }}">
                                            <div class="top">
                                                <h3>{{ $r->title }}</h3>
                                                <span class="meta">
                                                    {{ ucfirst($r->owner_role) }},
                                                    @if ($r->status === 'open')
                                                        <span class="{{ $r->isOverdue() ? 'overdue' : '' }}">due {{ $r->due_on->format('D j M') }}</span>
                                                    @else
                                                        {{ $r->status }} {{ $r->completed_at?->format('j M') }} by {{ $r->completer?->name }}
                                                    @endif
                                                </span>
                                            </div>
                                            @if ($r->status === 'open')
                                                <p>{{ $r->staff_action }}</p>
                                                @can('act-on-recommendation', $r)
                                                    <form class="inline-form" method="post" action="{{ route('recommendations.update', $r) }}">
                                                        @csrf @method('patch')
                                                        <input type="text" name="completion_note" placeholder="Note (needed to dismiss)" aria-label="Note for {{ $r->title }}">
                                                        <button class="btn small" name="status" value="done">Mark done</button>
                                                        <button class="btn small plain" name="status" value="dismissed">Dismiss</button>
                                                    </form>
                                                @endcan
                                            @elseif ($r->completion_note)
                                                <p class="small">{{ $r->completion_note }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @error('completion_note')<div class="error">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>

                    <div class="stack">
                        <div>
                            <h3 style="font-weight:600;margin-bottom:8px">Weekly observation chart</h3>
                            <x-week-cells :enrollment="$e" :median="$medians[$course->id]" large future />
                            <x-obs-key style="margin-top:8px" />
                        </div>
                        <table class="data">
                            <thead><tr><th>Assessment</th><th>Due</th><th class="num">Mark</th></tr></thead>
                            <tbody>
                            @foreach ($course->assessments as $a)
                                @php $res = $e->results->firstWhere('assessment_id', $a->id); @endphp
                                <tr>
                                    <td>{{ $a->title }} <span class="sub">{{ rtrim(rtrim(number_format($a->weight, 1), '0'), '.') }}% of grade</span></td>
                                    <td>Week {{ $a->due_week }}</td>
                                    <td class="num">
                                        @if ($res) {{ rtrim(rtrim(number_format($res->score, 1), '0'), '.') }}%@if($res->submitted_week > $a->due_week) <span class="tag">late</span>@endif
                                        @elseif ($a->due_week <= $course->current_week) <span style="color:var(--color-high);font-weight:600">Missed</span>
                                        @else <span class="muted">Not due</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @php $history = $e->predictions->unique('week'); @endphp
                        @if ($history->count() > 1)
                            <div>
                                <h3 style="font-weight:700;margin-bottom:6px">Risk history</h3>
                                <table class="data">
                                    <tbody>
                                    @foreach ($history->take(6) as $old)
                                        <tr><td>Week {{ $old->week }}, {{ $old->created_at->format('j M H:i') }}</td><td class="num"><x-risk :level="$old->risk_level" :probability="$old->probability" /></td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        @if ($isInstructor)
                            <form method="post" action="{{ route('students.refer', $student) }}">
                                @csrf
                                <input type="hidden" name="course_id" value="{{ $course->id }}">
                                <label class="field"><span>Refer to advisor</span>
                                    <textarea name="notes" placeholder="What have you noticed in class?" required>{{ old('notes') }}</textarea>
                                    @error('notes')<div class="error">{{ $message }}</div>@enderror
                                </label>
                                <button class="btn">Send referral to {{ $student->advisor?->name ?? 'advisor' }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endforeach

    @if ($isAdvisor)
        <div class="grid-2">
            <section class="section">
                <header><h2>Cases</h2><span class="hint">Meetings, referrals and their outcomes</span></header>
                @if ($cases->isEmpty())
                    <div class="empty">No cases yet for this student.</div>
                @else
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Opened</th><th>Type</th><th>Course</th><th>Status</th><th>Outcome</th></tr></thead>
                            <tbody>
                            @foreach ($cases as $c)
                                <tr>
                                    <td class="name"><a href="{{ route('cases.show', $c) }}">{{ $c->created_at->format('j M Y') }}</a><span class="sub">by {{ $c->creator->name }}</span></td>
                                    <td>{{ Intervention::TYPES[$c->type] }}</td>
                                    <td>{{ $c->course?->code ?? 'General' }}</td>
                                    <td>{{ Intervention::STATUSES[$c->status] }}</td>
                                    <td>{{ $c->outcome ? Intervention::OUTCOMES[$c->outcome] : '' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
            <section class="section">
                <header><h2>Open a case</h2></header>
                <form class="body" method="post" action="{{ route('cases.store', $student) }}">
                    @csrf
                    <label class="field"><span>Type</span>
                        <select name="type">@foreach ($types as $k => $v)@if($k !== 'referral')<option value="{{ $k }}" @selected(old('type') === $k)>{{ $v }}</option>@endif @endforeach</select>
                    </label>
                    <label class="field"><span>Course</span>
                        <select name="course_id"><option value="">General, not one course</option>
                            @foreach ($enrollments as $e)<option value="{{ $e->course_id }}">{{ $e->course->label() }}</option>@endforeach
                        </select>
                    </label>
                    <label class="field"><span>Notes</span>
                        <textarea name="notes" required placeholder="What was agreed, and with whom">{{ old('notes') }}</textarea>
                        @error('notes')<div class="error">{{ $message }}</div>@enderror
                    </label>
                    <label class="field"><span>Follow up on</span><input type="date" name="follow_up_on" value="{{ old('follow_up_on') }}"></label>
                    <button class="btn primary">Open case</button>
                </form>
            </section>
        </div>
    @endif
</x-layouts.app>
