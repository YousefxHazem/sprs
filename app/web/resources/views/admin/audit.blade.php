<x-layouts.app title="Audit log">
    <div class="page-head">
        <div><h1>Audit log</h1><p>Every sign-in, prediction run, import, export and change to a case or account. Entries cannot be edited or deleted.</p></div>
    </div>
    <section class="section">
        <form class="toolbar" method="get">
            <select name="action" aria-label="Type of event"><option value="">All events</option>
                @foreach ($actions as $a)<option value="{{ $a }}" @selected($action === $a)>{{ ucfirst($a) }}</option>@endforeach
            </select>
            <button class="btn plain small">Filter</button>
        </form>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>When</th><th>Who</th><th>Event</th><th>Details</th><th>IP address</th></tr></thead>
                <tbody>
                @foreach ($logs as $l)
                    <tr>
                        <td class="small" style="white-space:nowrap">{{ $l->created_at->format('j M Y H:i:s') }}</td>
                        <td>{{ $l->user?->name ?? 'System' }}</td>
                        <td><code class="small">{{ $l->action }}</code>@if($l->subject_type)<span class="sub">{{ $l->subject_type }} #{{ $l->subject_id }}</span>@endif</td>
                        <td class="small" style="max-width:40ch;word-break:break-word">{{ $l->details ? json_encode($l->details, JSON_UNESCAPED_SLASHES) : '' }}</td>
                        <td class="small">{{ $l->ip_address }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </section>
</x-layouts.app>
