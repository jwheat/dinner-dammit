{{--
    Local-only preview of the branded error pages.

    Registered in routes/web.php only when the application environment is
    "local", so this route does not exist in production. The error pages
    themselves are self-contained Blade views, so each one is rendered here at
    its real status code inside an iframe.
--}}
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>Error page preview · Dinner, Dammit</title>

        <style>
            *, *::before, *::after { box-sizing: border-box; }

            body {
                margin: 0;
                padding: 1.5rem;
                background-color: #e6e1d6;
                color: #29372e;
                font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
                font-size: 0.875rem;
                line-height: 1.5;
            }

            header { max-width: 46rem; margin-bottom: 1.5rem; }
            h1 {
                margin: 0 0 0.25rem;
                font-family: ui-serif, Georgia, Cambria, 'Times New Roman', serif;
                font-size: 1.25rem;
                font-weight: 600;
            }
            p { margin: 0; color: #52664b; }
            code {
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                font-size: 0.8125rem;
                background-color: rgb(41 55 46 / 0.08);
                padding: 0.1rem 0.3rem;
                border-radius: 0.25rem;
            }

            .grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
                gap: 1rem;
                align-items: start;
            }

            .frame {
                overflow: hidden;
                border: 1px solid #c9c2b4;
                border-radius: 0.75rem;
                background-color: #ffffff;
            }

            .frame header {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 0.75rem;
                margin: 0;
                padding: 0.625rem 0.875rem;
                border-bottom: 1px solid #e8dfd0;
                background-color: #f8f5ed;
            }

            .frame h2 {
                margin: 0;
                font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                font-size: 0.8125rem;
                font-weight: 600;
            }

            .frame a { color: #a64b35; font-weight: 600; text-decoration: none; }
            .frame a:hover { text-decoration: underline; }

            iframe {
                display: block;
                width: 100%;
                height: 50rem;
                border: 0;
                background-color: #f8f5ed;
            }
        </style>
    </head>
    <body>
        <header>
            <h1>Error page preview</h1>
            <p>
                Local only — these routes are not registered in production.
                Each frame is the real view served at its real status code.
                Change the layout in <code>resources/views/errors/</code> and
                reload.
            </p>
        </header>

        <div class="grid">
            @php
                $labels = [
                    404 => 'Not found',
                    500 => 'Server error',
                    503 => 'Unavailable',
                    419 => 'Session expired',
                    403 => 'Forbidden',
                    429 => 'Too many requests',
                ];
            @endphp

            @foreach ($statuses as $status)
                <section class="frame">
                    <header>
                        <h2>{{ $status }} · {{ $labels[$status] }}</h2>
                        <a href="{{ url("/dev/errors/{$status}") }}" target="_blank" rel="noopener">Open</a>
                    </header>
                    <iframe
                        src="{{ url("/dev/errors/{$status}") }}"
                        title="{{ $status }} {{ $labels[$status] }} preview"
                    ></iframe>
                </section>
            @endforeach
        </div>
    </body>
</html>
