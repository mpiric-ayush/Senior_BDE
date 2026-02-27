<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Q&A Bot</title>
    <style>
        :root { color-scheme: light dark; }
        body { font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; max-width: 980px; margin: 0 auto; padding: 2rem; }
        .card { background: #0b1220; color: #e5e7eb; border: 1px solid #1f2937; border-radius: 14px; padding: 1.5rem; }
        @media (prefers-color-scheme: light) {
            .card { background: #ffffff; color: #111827; border-color: #e5e7eb; }
        }
        textarea { width: 100%; min-height: 130px; padding: 0.9rem; border: 1px solid #d1d5db; border-radius: 10px; background: transparent; color: inherit; }
        .row { display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; }
        button { background: #2563eb; color: white; padding: 0.7rem 1.1rem; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; }
        button:hover { background: #1d4ed8; }
        .muted { color: #9ca3af; font-size: 0.92rem; }
        @media (prefers-color-scheme: light) { .muted { color: #6b7280; } }
        .box { margin-top: 1.25rem; padding: 1rem; border-radius: 12px; border: 1px solid #1f2937; background: rgba(31,41,55,0.25); }
        @media (prefers-color-scheme: light) { .box { border-color: #e5e7eb; background: #f9fafb; } }
        .error { border-color: #ef4444; background: rgba(239,68,68,0.12); }
        pre { white-space: pre-wrap; word-break: break-word; margin: 0; }
        .pill { font-size: 0.8rem; padding: 0.2rem 0.55rem; border-radius: 999px; border: 1px solid #374151; }
        @media (prefers-color-scheme: light) { .pill { border-color: #d1d5db; } }
    </style>
</head>
<body>
    <div class="card">
        <h1 style="margin:0 0 0.25rem 0;">AI Q&A Bot</h1>
        <p class="muted" style="margin:0 0 1rem 0;">
            Laravel UI → Python agent service → LLM. Paste a question and get a direct answer.
        </p>

        <form method="POST" action="{{ route('agent.execute') }}">
            @csrf

            <label for="query" style="font-weight:600;">Your question</label>
            <div style="height:0.5rem"></div>
            <textarea
                name="query"
                id="query"
                placeholder="e.g. Explain recursion with a simple example"
                required
            >{{ old('query') }}</textarea>

            @error('query')
                <div class="box error" style="margin-top:0.75rem;">
                    <strong>Validation error:</strong> {{ $message }}
                </div>
            @enderror

            <div style="height:0.9rem"></div>
            <div class="row">
                <button type="submit">Ask</button>
                <span class="muted">Agent endpoint: <span class="pill">{{ config('agent.base_url') }}</span></span>
                @if (session('request_id'))
                    <span class="muted">Request: <span class="pill">{{ session('request_id') }}</span></span>
                @endif
            </div>
        </form>

        @if (session('error'))
            <div class="box error">
                <strong>Error:</strong>
                <div style="height:0.35rem"></div>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if (session('result'))
            <div class="box">
                <div class="muted" style="margin-bottom:0.5rem;">
                    <strong>You asked:</strong> {{ session('query') }}
                </div>
                <div style="margin-bottom:0.5rem;"><strong>Answer</strong></div>
                <pre>{{ data_get(session('result'), 'answer', json_encode(session('result'), JSON_PRETTY_PRINT)) }}</pre>
            </div>
        @endif
    </div>
</body>
</html>

