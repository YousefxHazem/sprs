<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | SPRS</title>
    @vite(['resources/css/app.css'])
</head>
<body>
<main class="error-page">
    <div class="error-tile">
        <a class="brand-big" href="{{ url('/') }}">sprs<em>.</em></a>
        <div class="error-code" aria-hidden="true">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center">
            <a class="btn" href="{{ url('/') }}">Go to my home page</a>
            @if ($back ?? true)<a class="btn plain" href="javascript:history.back()">Go back</a>@endif
        </div>
    </div>
</main>
</body>
</html>
