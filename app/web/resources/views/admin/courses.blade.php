<x-layouts.app title="Courses and weeks">
    <div class="page-head">
        <div>
            <h1>Courses and weeks</h1>
            <p>Set the current teaching week and the instructor for each course. Predictions use data up to the current week, so move it forward after each week's data is imported.</p>
        </div>
    </div>
    @if ($errors->any())<div class="notice bad">{{ $errors->first() }}</div>@endif
    <section class="section">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Course</th><th class="num">Students</th><th>Instructor</th><th>Current week</th><th></th></tr></thead>
                <tbody>
                @foreach ($courses as $c)
                    <tr>
                        <td class="name"><a href="{{ route('courses.show', $c) }}">{{ $c->code }}</a><span class="sub">{{ $c->title }}, {{ $c->semester }}</span></td>
                        <td class="num">{{ $c->enrollments_count }}</td>
                        <td colspan="3">
                            <form method="post" action="{{ route('admin.courses.update', $c) }}" class="inline-form" style="margin:0">
                                @csrf @method('patch')
                                <select name="instructor_id" aria-label="Instructor for {{ $c->code }}">
                                    <option value="">Not assigned</option>
                                    @foreach ($instructors as $i)<option value="{{ $i->id }}" @selected($c->instructor_id === $i->id)>{{ $i->name }}</option>@endforeach
                                </select>
                                <input type="number" name="current_week" min="1" max="{{ $c->total_weeks }}" value="{{ $c->current_week }}" style="max-width:90px;min-width:0" aria-label="Current week for {{ $c->code }}">
                                <span class="small muted" style="align-self:center">of {{ $c->total_weeks }}</span>
                                <button class="btn small">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
