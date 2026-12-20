<x-layouts.app title="Caseload">
    @php
        $dueSoon = $myActions->filter(fn ($r) => $r->due_on->lte(today()->addDays(7)))->count();
        $overdue = $myActions->filter->isOverdue()->count();
        $groups = [
            'Overdue' => $myActions->filter->isOverdue(),
            'This week' => $myActions->reject->isOverdue()->filter(fn ($r) => $r->due_on->lte(today()->addDays(7))),
            'Later' => $myActions->filter(fn ($r) => $r->due_on->gt(today()->addDays(7))),
        ];
        $q = fn ($extra) => route('advisor.dashboard', array_filter(array_merge(['risk' => $riskFilter], $extra)));
    @endphp
    <div class="page-head">
        <div>
            <h1>{{ auth()->user()->hasRole(\App\Enums\Role::Admin) ? 'All caseloads' : 'Caseload' }}</h1>
            <p>{{ $students }} students in your care this semester. Students at risk are listed first, with the main reason and what is still open.</p>
        </div>
        <a class="btn plain" href="{{ route('cases.index') }}">All cases</a>
    </div>

    <dl class="figures">
        <div class="is-high"><dt>High risk</dt><dd>{{ $counts['high'] ?? 0 }}</dd></div>
        <div><dt>Medium risk</dt><dd>{{ $counts['medium'] ?? 0 }}</dd></div>
        <div><dt>Your actions due in 7 days</dt><dd>{{ $dueSoon }}@if($overdue)<small style="color:var(--color-high)">{{ $overdue }} overdue</small>@endif</dd></div>
        <div><dt>New referrals from instructors</dt><dd>{{ $referrals }}</dd></div>
    </dl>

    <div class="grid-2">
        <section class="section">
            <header><h2>Students who need attention</h2><span class="hint">Highest risk first</span></header>
            @if ($atRisk->isNotEmpty())
                <div class="toolbar">
                    <nav class="segmented" aria-label="Filter by risk">
                        <a href="{{ route('advisor.dashboard') }}" aria-current="{{ $riskFilter ? 'false' : 'true' }}">All ({{ $atRisk->count() }})</a>
                        <a href="{{ route('advisor.dashboard', ['risk' => 'high']) }}" aria-current="{{ $riskFilter === 'high' ? 'true' : 'false' }}">High ({{ $counts['high'] ?? 0 }})</a>
                        <a href="{{ route('advisor.dashboard', ['risk' => 'medium']) }}" aria-current="{{ $riskFilter === 'medium' ? 'true' : 'false' }}">Medium ({{ $counts['medium'] ?? 0 }})</a>
                    </nav>
                </div>
            @endif
            @if ($atRisk->isEmpty())
                <div class="empty">No student is at medium or high risk right now.</div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Student</th><th>Risk</th><th class="hide-sm">Weeks 1 to {{ $shown->first()?->course->current_week }}</th><th>Main reason</th></tr></thead>
                        <tbody>
                        @foreach ($shown as $e)
                            @php $p = $e->currentPrediction; $top = $p->concerns()[0] ?? null; @endphp
                            <tr>
                                <td class="name"><a href="{{ route('students.show', $e->student) }}">{{ $e->student->user->name }}</a>
                                    <span class="sub">{{ $e->course->code }}, {{ $e->student->student_code }}</span></td>
                                <td><x-risk :level="$p->risk_level" :probability="$p->probability" /></td>
                                <td class="hide-sm"><x-week-cells :enrollment="$e" :median="$e->course->medianWeeklyClicks()" /></td>
                                <td class="reason"><span class="pen">{{ $top['text'] ?? 'several small signs together' }}</span>
                                    @if ($e->openRecommendations->isNotEmpty())<span class="sub">{{ $e->openRecommendations->count() }} open {{ Str::plural('action', $e->openRecommendations->count()) }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($listed->count() > $shown->count())
                    <div class="body" style="padding-top:14px;text-align:center"><a class="btn plain small" href="{{ $q(['all' => 1]) }}">Show all {{ $listed->count() }} students</a></div>
                @elseif ($showAll && $listed->count() > 10)
                    <div class="body" style="padding-top:14px;text-align:center"><a class="btn plain small" href="{{ $q([]) }}">Show top 10 only</a></div>
                @endif
                <div class="body" style="border-top:1px solid var(--color-line);padding-top:14px"><x-obs-key /></div>
            @endif
        </section>

        <div class="stack">
            <section class="section">
                <header><h2>Your actions</h2><span class="hint">By due date</span></header>
                @if ($myActions->isEmpty())
                    <div class="empty">Nothing is waiting for you.</div>
                @else
                    @foreach ($groups as $label => $items)
                        @continue($items->isEmpty())
                        <div class="recs-group {{ $label === 'Overdue' ? 'is-overdue' : '' }}"><span>{{ $label }}</span><b>{{ $items->count() }}</b></div>
                        <ul class="recs">
                            @foreach ($items->take(6) as $r)
                                <li>
                                    <div class="top">
                                        <h3>{{ $r->title }}</h3>
                                        <span class="meta {{ $r->isOverdue() ? 'overdue' : '' }}">{{ $r->isOverdue() ? 'Was due' : 'Due' }} {{ $r->due_on->format('D j M') }}</span>
                                    </div>
                                    <div class="meta"><a href="{{ route('students.show', $r->enrollment->student) }}">{{ $r->enrollment->student->user->name }}</a>, {{ $r->enrollment->course->code }}</div>
                                </li>
                            @endforeach
                            @if ($items->count() > 6)
                                <li class="meta">and {{ $items->count() - 6 }} more. Open a student to see all their actions.</li>
                            @endif
                        </ul>
                    @endforeach
                @endif
            </section>

            <section class="section">
                <header><h2>Open cases</h2><a class="hint" href="{{ route('cases.index') }}">See all</a></header>
                @if ($followUps->isEmpty())
                    <div class="empty">No open cases.</div>
                @else
                    <ul class="recs">
                        @foreach ($followUps as $c)
                            <li>
                                <div class="top">
                                    <h3><a href="{{ route('cases.show', $c) }}">{{ $c->student->user->name }}</a></h3>
                                    <span class="meta">{{ $c->follow_up_on ? 'Follow up '.$c->follow_up_on->format('D j M') : \App\Models\Intervention::STATUSES[$c->status] }}</span>
                                </div>
                                <div class="meta">{{ \App\Models\Intervention::TYPES[$c->type] }}@if($c->course), {{ $c->course->code }}@endif</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
