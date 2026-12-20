@php $pct = fn ($v) => number_format($v * 100, 1).'%'; @endphp
<x-layouts.app title="Prediction model">
    <div class="page-head">
        <div><h1>Prediction model</h1><p>How the risk model was trained and how well it did on a semester it never saw. Use these figures in Chapter 6.</p></div>
    </div>
    @if (! $card)
        <div class="notice bad">No model card found. Train the model with <code>python ml/train.py</code>.</div>
    @else
        @unless ($online)<div class="notice warn">The prediction service is offline. These figures come from the saved model card.</div>@endunless
        <dl class="figures">
            <div><dt>Model</dt><dd style="font-size:1.15rem">{{ $card['model'] }}</dd></div>
            <div><dt>ROC-AUC, test</dt><dd>{{ number_format($card['test']['roc_auc'], 3) }}</dd></div>
            <div><dt>Recall, test</dt><dd>{{ $pct($card['test']['recall']) }}</dd></div>
            <div><dt>Accuracy, test</dt><dd>{{ $pct($card['test']['accuracy']) }}</dd></div>
        </dl>
        <div class="grid-2">
            <section class="section">
                <header><h2>Candidate models</h2><span class="hint">5-fold cross-validation, grouped by student</span></header>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Model</th><th class="num">ROC-AUC</th><th class="num">Recall</th><th class="num">Precision</th><th class="num">F1</th><th class="num">Accuracy</th></tr></thead>
                        <tbody>
                        @foreach ($card['cross_validation'] as $name => $m)
                            <tr style="{{ $name === $card['model'] ? 'font-weight:700' : '' }}">
                                <td>{{ $name }}</td><td class="num">{{ number_format($m['roc_auc'], 3) }}</td><td class="num">{{ $pct($m['recall']) }}</td>
                                <td class="num">{{ $pct($m['precision']) }}</td><td class="num">{{ number_format($m['f1'], 3) }}</td><td class="num">{{ $pct($m['accuracy']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="body small">
                    <p>Selection rule: the highest cross-validated accuracy, the measure the project set a target for (85%). A tie within 0.001 is decided by recall.</p>
                </div>
            </section>
            <section class="section">
                <header><h2>Data and test</h2></header>
                <div class="body">
                    <dl class="facts">
                        <dt>Dataset</dt><dd>{{ $card['dataset'] ?? '' }}</dd>
                        <dt>Target</dt><dd>{{ $card['target'] }}</dd>
                        <dt>Training</dt><dd>{{ implode(', ', $card['train_presentations']) }}, {{ number_format($card['train_size']) }} records</dd>
                        <dt>Test</dt><dd>{{ $card['test_presentation'] }}, {{ number_format($card['test_size']) }} records</dd>
                        <dt>Trained</dt><dd>{{ \Carbon\Carbon::parse($card['trained_at'])->format('j M Y H:i') }}</dd>
                        <dt>Risk bands</dt><dd>Low below {{ $card['risk_bands']['low_below'] * 100 }}%, high from {{ $card['risk_bands']['high_from'] * 100 }}%</dd>
                    </dl>
                    @if (isset($card['test']['by_week']))
                        <table class="data" style="margin-top:14px">
                            <thead><tr><th>Checked at</th><th class="num">ROC-AUC</th><th class="num">Recall</th><th class="num">Accuracy</th></tr></thead>
                            <tbody>@foreach (collect($card['test']['by_week'])->sortKeys() as $w => $m)<tr><td>Week {{ $w }}</td><td class="num">{{ number_format($m['roc_auc'], 3) }}</td><td class="num">{{ $pct($m['recall']) }}</td><td class="num">{{ $pct($m['accuracy']) }}</td></tr>@endforeach</tbody>
                        </table>
                    @endif
                    @if (isset($card['band_check_on_test']))
                        <table class="data" style="margin-top:14px">
                            <thead><tr><th>Band on test data</th><th class="num">Students</th><th class="num">Actually failed or withdrew</th></tr></thead>
                            <tbody>@foreach (['low', 'medium', 'high'] as $b) @php $m = $card['band_check_on_test'][$b]; @endphp<tr><td>{{ ucfirst($b) }}</td><td class="num">{{ number_format($m['students']) }}</td><td class="num">{{ $pct($m['actual_at_risk_rate']) }}</td></tr>@endforeach</tbody>
                        </table>
                    @endif
                </div>
            </section>
        </div>
        <section class="section" style="margin-top:22px">
            <header><h2>Charts</h2><span class="hint">Saved by ml/train.py</span></header>
            <div class="body" style="display:flex;flex-wrap:wrap;gap:22px">
                @foreach (['confusion_matrix' => 'Confusion matrix', 'roc_curve' => 'ROC curve', 'feature_importance' => 'Feature importance'] as $k => $v)
                    <figure style="max-width:360px"><img src="{{ route('admin.model.chart', $k) }}" alt="{{ $v }}" style="width:100%;border:1px solid var(--color-line);border-radius:6px"><figcaption class="small muted">{{ $v }}</figcaption></figure>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
