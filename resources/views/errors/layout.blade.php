{{--
    Shared shell for branded error pages.

    Deliberately self-contained: no @vite, no Inertia, no database access, no
    fonts from the asset build. A 500 means something in the application is
    already broken, so the error page must be able to render when the built
    assets, the session store or the database are unavailable. The palette below
    mirrors the design tokens in resources/css/app.css by hand for that reason —
    if a token changes there, update it here too.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#F8F5ED">
        <title>@yield('title') · {{ config('app.name', 'Dinner, Dammit') }}</title>

        <style>
            :root {
                --background: #f8f5ed;
                --surface: #ffffff;
                --linen: #e8dfd0;
                --ink: #29372e;
                --muted: #52664b;
                --primary: #a64b35;
                --primary-strong: #8d3f2c;
                --control: #8a8478;
                --font-sans: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
                --font-serif: ui-serif, Georgia, Cambria, 'Times New Roman', serif;
            }

            *, *::before, *::after { box-sizing: border-box; }

            body {
                margin: 0;
                min-height: 100dvh;
                display: flex;
                flex-direction: column;
                background-color: var(--background);
                color: var(--ink);
                font-family: var(--font-sans);
                font-size: 1rem;
                line-height: 1.5;
                -webkit-font-smoothing: antialiased;
            }

            .masthead { padding: 1.5rem 1.25rem; }
            .wordmark {
                display: inline-flex;
                align-items: center;
                gap: 0.625rem;
                text-decoration: none;
                color: var(--ink);
            }
            .wordmark-mark {
                display: grid;
                place-items: center;
                width: 2.25rem;
                height: 2.25rem;
                border-radius: 10px;
                background-color: var(--primary);
                color: var(--background);
            }
            .wordmark-text {
                font-family: var(--font-serif);
                font-size: 1.125rem;
                font-weight: 600;
                letter-spacing: -0.015em;
            }

            main {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 0 1rem 3rem;
            }

            .card {
                width: 100%;
                max-width: 30rem;
                padding: 2rem 1.5rem;
                border: 1px solid var(--linen);
                border-radius: 1.25rem;
                background-color: var(--surface);
                box-shadow:
                    0 1px 2px rgb(41 55 46 / 0.05),
                    0 12px 32px -24px rgb(41 55 46 / 0.35);
                text-align: center;
            }

            .art {
                width: 100%;
                max-width: 15rem;
                margin: 0 auto 1rem;
            }
            .art svg { display: block; width: 100%; height: auto; }

            .eyebrow {
                margin: 0;
                font-size: 0.6875rem;
                font-weight: 600;
                letter-spacing: 0.16em;
                text-transform: uppercase;
                color: var(--muted);
            }

            h1 {
                margin: 0.5rem 0 0;
                font-family: var(--font-serif);
                font-size: clamp(1.375rem, 4vw, 1.75rem);
                font-weight: 600;
                line-height: 1.2;
                letter-spacing: -0.015em;
            }

            .copy {
                margin: 0.5rem auto 0;
                max-width: 26rem;
                font-size: 0.9375rem;
                color: var(--muted);
            }

            .actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.625rem;
                justify-content: center;
                margin-top: 1.75rem;
            }

            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 2.75rem;
                padding: 0 1.125rem;
                border: 1px solid transparent;
                border-radius: 0.625rem;
                font: inherit;
                font-size: 0.9375rem;
                font-weight: 600;
                text-decoration: none;
                cursor: pointer;
            }
            .btn-primary { background-color: var(--primary); color: #ffffff; }
            .btn-primary:hover { background-color: var(--primary-strong); }
            .btn-secondary {
                background-color: transparent;
                border-color: var(--control);
                color: var(--ink);
            }
            .btn-secondary:hover { background-color: var(--linen); }

            :focus-visible {
                outline: 2px solid var(--primary);
                outline-offset: 2px;
                border-radius: 2px;
            }

            .colophon {
                padding: 0 1.25rem 1.75rem;
                text-align: center;
                font-size: 0.75rem;
                color: var(--muted);
            }

            @media (min-width: 640px) {
                .masthead { padding: 2rem; }
                .card { padding: 2.5rem 2.25rem; }
            }
        </style>
    </head>
    <body>
        <header class="masthead">
            <a class="wordmark" href="/today" aria-label="Dinner, Dammit — back to Today">
                <span class="wordmark-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 64 64" fill="none"
                         stroke="currentColor" stroke-width="4"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 13v14a6 6 0 0 0 12 0V13" />
                        <path d="M26 13v38" />
                        <path d="M43 51V35" />
                        <path d="M43 13c-5 7-5 15 0 22" />
                    </svg>
                </span>
                <span class="wordmark-text">Dinner, Dammit</span>
            </a>
        </header>

        <main>
            <div class="card">
                <div class="art" aria-hidden="true">
                    @yield('art')
                </div>

                <p class="eyebrow">@yield('eyebrow')</p>
                <h1>@yield('headline')</h1>
                <p class="copy">@yield('copy')</p>

                <div class="actions">
                    @yield('actions')
                </div>
            </div>
        </main>

        <p class="colophon">Dinner. Figured out.</p>
    </body>
</html>
