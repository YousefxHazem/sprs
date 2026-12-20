@php
    $summary = [
        'high' => 'This course needs your attention now. The steps below are the quickest way back on track.',
        'medium' => 'Some warning signs are showing. Small changes now will make a difference.',
        'low' => 'You are on track in this course. Keep going the way you are.',
    ];
@endphp
<x-layouts.app title="My progress">
    <div class="page-head">
        <div>
            <h1>My progress</h1>
            <p>{{ $student->user->name }}, {{ $student->student_code }}, {{ $student->program }}. Your advisor is
                {{ $student->advisor?->name ?? 'not assigned yet' }}@if($student->advisor) (<a href="mailto:{{ $student->advisor->email }}">{{ $student->advisor->email }}</a>)@endif.</p>
        </div>
    </div>

    @if ($nextMeeting)
        <div class="notice warn">Your advisor has planned a follow-up with you on <strong>{{ $nextMeeting->follow_up_on->format('l j F') }}</strong>.</div>
    @endif

    @forelse ($enrollments as $e)
        @php $p = $e->currentPrediction; $course = $e->course; @endphp
        <section class="section" aria-labelledby="c{{ $e->id }}">
            <header>
                <div>
                    <h2 id="c{{ $e->id }}">{{ $course->label() }}</h2>
                    <div class="hint">{{ $course->instructor?->name }}, week {{ $course->current_week }} of {{ $course->total_weeks }}@if($p?->isEarlyEstimate()). This is an early estimate; it becomes more reliable from week 9.@endif</div>
                </div>
                <x-risk :level="$p?->risk_level" />
            </header>
            <div class="body">
                @php
                    $next = $course->assessments->where('due_week', '>=', $course->current_week)
                        ->reject(fn ($a) => $e->results->firstWhere('assessment_id', $a->id))->sortBy('due_week')->first();
                @endphp

                <div class="grid-2" style="gap:28px">
                    <div class="stack">
                        @if ($p)
                            <div class="this-week is-{{ $p->risk_level }}">
                                <div class="label">This week</div>
                                <p>{{ $summary[$p->risk_level] }}</p>
                                @if ($next)
                                    <div class="next"><span>Coming up: <strong>{{ $next->title }}</strong></span><span>Due week {{ $next->due_week }}{{ $next->due_week == $course->current_week ? ', this week' : '' }}</span></div>
                                @endif
                            </div>
                        @else
                            <p class="muted" style="margin:0">Your first progress check for this course has not run yet.</p>
                        @endif
                        @if ($p && $p->risk_level !== 'low' && count($p->concerns()))
                            <div>
                                <h3 style="font-weight:700;margin-bottom:6px">What the check noticed</h3>
                                <ul style="padding-left:18px;list-style:disc">
                                    @foreach (array_slice($p->concerns(), 0, 3) as $f)
                                        <li>{{ $f['text'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($e->openRecommendations->isNotEmpty())
                            <div>
                                <h3 style="font-weight:700;margin-bottom:6px">What you can do</h3>
                                <ul style="padding-left:18px;list-style:disc">
                                    @foreach ($e->openRecommendations as $r)
                                        <li style="margin-bottom:4px">{{ $r->student_tip }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @elseif ($p && $p->risk_level === 'low' && count($p->strengths()))
                            <div>
                                <h3 style="font-weight:700;margin-bottom:6px">What is going well</h3>
                                <ul style="padding-left:18px;list-style:disc">
                                    @foreach (array_slice($p->strengths(), 0, 3) as $f)
                                        <li>{{ $f['text'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                    <div>
                        <h3 style="font-weight:700;margin-bottom:8px">Your weeks so far</h3>
                        <x-week-cells :enrollment="$e" :median="$course->medianWeeklyClicks()" large future />
                        <p class="small muted" style="margin-top:8px">Each dot is a week, and dashed dots are weeks still to come. Green means no warning signs. Yellow, orange and coral mean one, two or three signs: low attendance, little time on the course page, or missed, late or failed work.</p>
                        <table class="data" style="margin-top:14px">
                            <thead><tr><th>Assessment</th><th>Due</th><th class="num">Mark</th></tr></thead>
                            <tbody>
                            @foreach ($course->assessments as $a)
                                @php $res = $e->results->firstWhere('assessment_id', $a->id); @endphp
                                <tr>
                                    <td>{{ $a->title }}</td>
                                    <td>Week {{ $a->due_week }}</td>
                                    <td class="num">
                                        @if ($res) {{ rtrim(rtrim(number_format($res->score, 1), '0'), '.') }}%@if($res->submitted_week > $a->due_week) <span class="tag">late</span>@endif
                                        @elseif ($a->due_week <= $course->current_week) <span style="color:var(--color-high);font-weight:600">Not submitted</span>
                                        @else <span class="muted">Not due yet</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    @empty
        <div class="section"><div class="empty">You are not enrolled in any courses this semester.</div></div>
    @endforelse

    <p class="small muted">The progress check is updated as new attendance, activity and marks come in. It is there to help you get support early, and it does not affect your grades.</p>
</x-layouts.app>
