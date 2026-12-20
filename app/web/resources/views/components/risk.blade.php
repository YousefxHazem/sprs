@props(['level' => null, 'probability' => null])
@php
    $label = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'][$level] ?? 'Not assessed';
@endphp
<span class="risk-wrap" style="white-space:nowrap"><span class="risk {{ $level ?? 'none' }}" title="{{ $level ? 'Risk level: '.$label : 'No prediction yet' }}"><span class="dot" aria-hidden="true"></span>{{ $label }}</span>@if ($probability !== null && $level)<span class="prob" title="Predicted chance of failing or withdrawing">{{ $probability >= 0.995 ? '>99' : ($probability < 0.005 ? '<1' : number_format($probability * 100)) }}%</span>@endif</span>
