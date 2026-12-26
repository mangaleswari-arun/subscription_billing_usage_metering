<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name', 'Usage Metering') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            * {
                box-sizing: border-box;
            }

            .auth-page {
                margin: 0;
                background: #f1f5f9;
                color: #0f172a;
                font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            }

            .auth-main {
                display: flex;
                min-height: 100vh;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 3rem 1rem;
            }

            .auth-brand {
                margin-bottom: 2rem;
                color: inherit;
                font-size: 1.125rem;
                font-weight: 650;
                text-decoration: none;
            }

            .auth-card {
                width: 100%;
                max-width: 28rem;
                border: 1px solid #e2e8f0;
                border-radius: 1rem;
                background: #fff;
                padding: 2rem;
                box-shadow: 0 20px 25px -5px rgb(15 23 42 / 0.08);
            }

            .auth-card-header {
                margin-bottom: 1.75rem;
            }

            .auth-heading {
                margin: 0 0 .5rem;
                font-size: 1.5rem;
                font-weight: 650;
                letter-spacing: -.025em;
            }

            .auth-description {
                margin: 0;
                color: #475569;
                font-size: .875rem;
                line-height: 1.5rem;
            }

            .auth-status {
                margin: 0 0 1.25rem;
                border: 1px solid #a7f3d0;
                border-radius: .5rem;
                background: #ecfdf5;
                padding: .75rem 1rem;
                color: #065f46;
                font-size: .875rem;
            }

            .auth-form {
                display: flex;
                flex-direction: column;
                gap: 1.25rem;
            }

            .auth-field {
                display: flex;
                flex-direction: column;
                gap: .5rem;
            }

            .auth-label {
                font-size: .875rem;
                font-weight: 600;
            }

            .auth-input {
                width: 100%;
                border: 1px solid #cbd5e1;
                border-radius: .5rem;
                background: #fff;
                padding: .625rem .75rem;
                color: #0f172a;
                font: inherit;
                font-size: .875rem;
            }

            .auth-input:focus {
                border-color: #6366f1;
                outline: 3px solid rgb(99 102 241 / 0.18);
            }

            .auth-error {
                margin: 0;
                color: #dc2626;
                font-size: .875rem;
            }

            .auth-remember {
                display: flex;
                align-items: center;
                gap: .5rem;
                color: #475569;
                font-size: .875rem;
            }

            .auth-remember input {
                accent-color: #4f46e5;
            }

            .auth-submit {
                width: 100%;
                border: 0;
                border-radius: .5rem;
                background: #4f46e5;
                padding: .7rem 1rem;
                color: #fff;
                font: inherit;
                font-size: .875rem;
                font-weight: 600;
                cursor: pointer;
            }

            .auth-submit:hover {
                background: #4338ca;
            }

            .auth-footer {
                margin: 1.5rem 0 0;
                color: #475569;
                font-size: .875rem;
                text-align: center;
            }

            .auth-footer a {
                color: #4f46e5;
                font-weight: 600;
            }

            @media (prefers-color-scheme: dark) {
                .auth-page {
                    background: #020617;
                    color: #f1f5f9;
                }

                .auth-card {
                    border-color: #1e293b;
                    background: #0f172a;
                }

                .auth-description,
                .auth-remember,
                .auth-footer {
                    color: #94a3b8;
                }

                .auth-input {
                    border-color: #334155;
                    background: #020617;
                    color: #f1f5f9;
                }

                .auth-footer a {
                    color: #a5b4fc;
                }
            }
        </style>
    @endif
</head>
<body class="auth-page min-h-screen bg-slate-100 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <main class="auth-main flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <a href="{{ route('home') }}" class="auth-brand mb-8 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">
            {{ config('app.name', 'Usage Metering') }}
        </a>

        <section class="auth-card w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-xl shadow-slate-200/50 dark:border-slate-800 dark:bg-slate-900 dark:shadow-black/20">
            <header class="auth-card-header mb-7 space-y-2">
                <h1 class="auth-heading text-2xl font-semibold tracking-tight">@yield('heading')</h1>
                <p class="auth-description text-sm leading-6 text-slate-600 dark:text-slate-400">@yield('description')</p>
            </header>

            @if (session('status'))
                <p role="status" class="auth-status mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                    {{ session('status') }}
                </p>
            @endif

            @yield('content')
        </section>
    </main>
</body>
</html>
