<x-layouts.app title="Alerts">
    <div class="page-head">
        <div><h1>Alerts</h1><p>Changes that need your attention, newest first.</p></div>
        @if ($alerts->whereNull('read_at')->isNotEmpty())
            <form method="post" action="{{ route('alerts.read') }}">@csrf<button class="btn plain">Mark all as read</button></form>
        @endif
    </div>
    <section class="section">
        @if ($alerts->isEmpty())
            <div class="empty">No alerts yet.</div>
        @else
            <ul class="recs">
                @foreach ($alerts as $a)
                    <li>
                        <div class="top">
                            <h3 style="{{ $a->read_at ? 'font-weight:500' : '' }}">{{ $a->message }}</h3>
                            <span class="meta">{{ $a->created_at->format('j M H:i') }}@unless($a->read_at) <span class="tag">new</span>@endunless</span>
                        </div>
                        @if ($a->enrollment && ! auth()->user()->hasRole(\App\Enums\Role::Student))
                            <div class="meta"><a href="{{ route('students.show', $a->enrollment->student) }}">Open student</a></div>
                        @endif
                    </li>
                @endforeach
            </ul>
            {{ $alerts->links() }}
        @endif
    </section>
</x-layouts.app>
