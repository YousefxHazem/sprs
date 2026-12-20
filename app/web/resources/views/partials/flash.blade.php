@if (session('status'))
    <div class="notice good" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="notice bad" role="alert">{{ session('error') }}</div>
@endif
