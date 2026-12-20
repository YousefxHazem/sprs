@props(['enrollment', 'median' => 1, 'large' => false, 'future' => false])
@php
    // Observation chart: one cell per week, coloured by how many warning signs appeared that week.
    //   1. attended fewer than half of the sessions
    //   2. LMS activity below half of the class median
    //   3. an assessment due that week was missed, late, or marked below 50%
    $course = $enrollment->course;
    $week = $course->current_week;
    $acts = $enrollment->activities->keyBy('week');
    $results = $enrollment->results->keyBy('assessment_id');
    $byWeek = $course->assessments->groupBy('due_week');
    $last = $future ? max($week, (int) $course->total_weeks) : $week;
@endphp
<div>
    <div class="obs {{ $large ? 'large' : '' }}" role="img" aria-label="Warning signs per week, weeks 1 to {{ $week }}">
        @for ($w = 1; $w <= $week; $w++)
            @php
                $a = $acts->get($w);
                $signs = [];
                $held = $a?->sessions_held ?? 0;
                if (! $a || ($held > 0 && $a->sessions_attended / $held < 0.5)) {
                    $signs[] = 'attended '.($a?->sessions_attended ?? 0).' of '.($held ?: '?').' sessions';
                }
                if (($a?->lms_clicks ?? 0) < 0.5 * $median) {
                    $signs[] = 'low LMS activity ('.($a?->lms_clicks ?? 0).' clicks)';
                }
                foreach ($byWeek->get($w, collect()) as $as) {
                    $r = $results->get($as->id);
                    if (! $r || $r->submitted_week > $week) {
                        $signs[] = $as->title.' missed';
                    } elseif ($r->submitted_week > $as->due_week) {
                        $signs[] = $as->title.' late';
                    } elseif ($r->score < 50) {
                        $signs[] = $as->title.' marked below 50%';
                    }
                }
                $z = min(3, count($signs));
            @endphp
            <i class="{{ $z ? 'z'.$z : '' }}" title="Week {{ $w }}: {{ $signs ? implode(', ', $signs) : 'no warning signs' }}"></i>
        @endfor
        @for ($w = $week + 1; $w <= $last; $w++)
            <i class="later" title="Week {{ $w }}: still to come"></i>
        @endfor
    </div>
    @if ($large)
        <div class="obs-weeks" aria-hidden="true">@for ($w = 1; $w <= $last; $w++)<span>{{ $w }}</span>@endfor</div>
    @endif
</div>
