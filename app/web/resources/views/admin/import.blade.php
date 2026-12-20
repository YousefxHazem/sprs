<x-layouts.app title="Import data">
    <div class="page-head">
        <div>
            <h1>Import data</h1>
            <p>Upload a CSV file exported from the attendance register, the LMS or the gradebook. The whole file is checked before anything is saved. Rows for a week or assessment that already exists replace the old values.</p>
        </div>
    </div>
    @if (session('importErrors'))
        <div class="notice bad">
            <strong>{{ $errors->first('file') }}</strong>
            <ul style="margin-top:8px;padding-left:18px;list-style:disc">@foreach (session('importErrors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @elseif ($errors->has('file'))
        <div class="notice bad">{{ $errors->first('file') }}</div>
    @endif
    <div class="grid-2">
        <section class="section">
            <header><h2>Upload a file</h2></header>
            <form class="body" method="post" action="{{ route('admin.import.store') }}" enctype="multipart/form-data">
                @csrf
                <fieldset class="field">
                    <span>What does the file contain?</span>
                    @foreach ($types as $k => $t)
                        <label style="display:flex;gap:8px;align-items:center;margin:4px 0"><input type="radio" name="type" value="{{ $k }}" @checked(old('type', 'activity') === $k)> {{ $t['label'] }}</label>
                    @endforeach
                </fieldset>
                <label class="field"><span>CSV file</span><input type="file" name="file" accept=".csv,text/csv" required><small>Up to 5 MB. The first row must be the column names.</small></label>
                <label class="small" style="display:flex;gap:8px;align-items:center;margin-bottom:16px"><input type="checkbox" name="predict" value="1" checked> Update predictions for all courses after importing</label>
                <button class="btn primary">Check and import</button>
            </form>
        </section>
        <section class="section">
            <header><h2>File formats</h2></header>
            <div class="body stack">
                @foreach ($types as $k => $t)
                    <div>
                        <h3 style="font-weight:700">{{ $t['label'] }}</h3>
                        <p class="small" style="margin:4px 0 6px"><code>{{ implode(', ', $t['columns']) }}</code></p>
                        <a class="small" href="{{ route('admin.import.template', $k) }}">Download a template</a>
                    </div>
                @endforeach
                <p class="small muted">The demo package includes real files for weeks 10 to 13 in <code>data/import-samples</code>. Import them, set the current week to 13 and update predictions to see how risk changes.</p>
            </div>
        </section>
    </div>
</x-layouts.app>
