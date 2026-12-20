@php use App\Models\Intervention; @endphp
<x-layouts.app title="Case">
    <div class="crumbs"><a href="{{ route('cases.index') }}">Cases</a> / <a href="{{ route('students.show', $case->student) }}">{{ $case->student->user->name }}</a></div>
    <div class="page-head">
        <div>
            <h1>{{ Intervention::TYPES[$case->type] }}</h1>
            <p>{{ $case->student->user->name }}, {{ $case->course?->label() ?? 'general' }}. Opened {{ $case->created_at->format('j F Y') }} by {{ $case->creator->name }}.</p>
        </div>
    </div>
    <div class="grid-2">
        <div class="stack">
            <section class="section">
                <header><h2>Notes</h2></header>
                <div class="body">
                    <ul class="timeline">
                        @foreach ($case->notesLog as $n)
                            <li><div class="when">{{ $n->user->name }}, {{ $n->created_at->format('j M Y H:i') }}</div><div style="white-space:pre-line">{{ $n->body }}</div></li>
                        @endforeach
                        <li><div class="when">{{ $case->creator->name }}, {{ $case->created_at->format('j M Y H:i') }}</div><div style="white-space:pre-line">{{ $case->notes }}</div></li>
                    </ul>
                    <form method="post" action="{{ route('cases.notes', $case) }}" style="margin-top:14px">
                        @csrf
                        <label class="field"><span>Add a note</span><textarea name="body" required placeholder="What happened since the last note">{{ old('body') }}</textarea>
                            @error('body')<div class="error">{{ $message }}</div>@enderror</label>
                        <button class="btn">Add note</button>
                    </form>
                </div>
            </section>
        </div>
        <section class="section">
            <header><h2>Status</h2></header>
            <form class="body" method="post" action="{{ route('cases.update', $case) }}">
                @csrf @method('patch')
                <label class="field"><span>Status</span>
                    <select name="status">@foreach (Intervention::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $case->status) === $k)>{{ $v }}</option>@endforeach</select>
                </label>
                <label class="field"><span>Follow up on</span><input type="date" name="follow_up_on" value="{{ old('follow_up_on', $case->follow_up_on?->format('Y-m-d')) }}"></label>
                <label class="field"><span>Outcome</span>
                    <select name="outcome"><option value="">Not known yet</option>@foreach (Intervention::OUTCOMES as $k => $v)<option value="{{ $k }}" @selected(old('outcome', $case->outcome) === $k)>{{ $v }}</option>@endforeach</select>
                    <small>Needed when you close the case. Outcomes show whether support is working.</small>
                    @error('outcome')<div class="error">{{ $message }}</div>@enderror
                </label>
                <button class="btn primary">Save</button>
            </form>
        </section>
    </div>
</x-layouts.app>
