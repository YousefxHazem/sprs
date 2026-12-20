@php use App\Models\Intervention; @endphp
<x-layouts.app title="Cases">
    <div class="page-head">
        <div>
            <h1>Cases</h1>
            <p>Every meeting, referral and support plan, with its follow-up date and outcome. Open a new case from a student's page.</p>
        </div>
    </div>
    <section class="section">
        <div class="toolbar">
            <nav class="segmented" aria-label="Filter cases">
                @foreach (['active' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $k => $v)
                    <a href="{{ route('cases.index', ['status' => $k]) }}" aria-current="{{ $status === $k ? 'true' : 'false' }}">{{ $v }}</a>
                @endforeach
            </nav>
        </div>
        @if ($cases->isEmpty())
            <div class="empty">No cases here.</div>
        @else
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Student</th><th>Type</th><th>Course</th><th>Status</th><th>Follow up</th><th>Opened by</th></tr></thead>
                    <tbody>
                    @foreach ($cases as $c)
                        <tr>
                            <td class="name"><a href="{{ route('cases.show', $c) }}">{{ $c->student->user->name }}</a><span class="sub">{{ $c->student->student_code }}</span></td>
                            <td>{{ Intervention::TYPES[$c->type] }}</td>
                            <td>{{ $c->course?->code ?? 'General' }}</td>
                            <td>{{ Intervention::STATUSES[$c->status] }}@if($c->outcome)<span class="sub">{{ Intervention::OUTCOMES[$c->outcome] }}</span>@endif</td>
                            <td class="{{ $c->follow_up_on && $c->follow_up_on->isPast() && $c->status !== 'closed' ? 'overdue' : '' }}" style="{{ $c->follow_up_on && $c->follow_up_on->isPast() && ! $c->follow_up_on->isToday() && $c->status !== 'closed' ? 'color:var(--color-high);font-weight:600' : '' }}">{{ $c->follow_up_on?->format('D j M') }}</td>
                            <td class="small">{{ $c->creator->name }}<span class="sub">{{ $c->created_at->format('j M') }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $cases->links() }}
        @endif
    </section>
</x-layouts.app>
