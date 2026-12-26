<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7f4">
    <title>{{ config('app.name', 'Usage Metering') }} — Usage billing, made clear</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #17241f;
            background: #f6f7f4;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            --ink: #17241f;
            --muted: #65736c;
            --green: #176b50;
            --green-dark: #10513c;
            --line: #e3e8e2;
            --paper: #fff;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            min-width: 320px;
            margin: 0;
        }

        a {
            color: inherit;
        }

        .landing-shell {
            width: min(1120px, calc(100% - 48px));
            margin-inline: auto;
        }

        .landing-header {
            display: flex;
            min-height: 84px;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            border-bottom: 1px solid var(--line);
        }

        .landing-brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            color: var(--ink);
            font-size: 15px;
            font-weight: 750;
            letter-spacing: -.03em;
            text-decoration: none;
        }

        .brand-mark {
            display: grid;
            width: 36px;
            height: 36px;
            place-items: center;
            border-radius: 12px;
            background: var(--green);
            color: white;
        }

        .landing-nav,
        .landing-actions {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .landing-nav a,
        .text-link {
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: color .18s ease;
        }

        .landing-nav a:hover,
        .text-link:hover {
            color: var(--green);
        }

        .button {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            border: 1px solid transparent;
            border-radius: 8px;
            padding: 0 17px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: background .18s ease, border-color .18s ease, transform .18s ease;
        }

        .button:hover {
            transform: translateY(-1px);
        }

        .button-primary {
            background: var(--green);
            color: white;
        }

        .button-primary:hover {
            background: var(--green-dark);
        }

        .button-outline {
            border-color: #d7dfd8;
            background: rgba(255, 255, 255, .55);
            color: var(--ink);
        }

        .button-outline:hover {
            border-color: #a9beb0;
            background: white;
        }

        .welcome-alert {
            margin-top: 20px;
            border: 1px solid #b8dfc9;
            border-radius: 9px;
            background: #effaf3;
            padding: 13px 16px;
            color: #175c39;
            font-size: 14px;
        }

        .hero {
            display: grid;
            min-height: 610px;
            grid-template-columns: 1fr 1.02fr;
            align-items: center;
            gap: 72px;
            padding-block: 74px 82px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 22px;
            color: var(--green);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .eyebrow-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #75b992;
            box-shadow: 0 0 0 4px #e1f1e7;
        }

        .hero h1 {
            max-width: 560px;
            margin: 0;
            font-size: clamp(42px, 5.4vw, 66px);
            font-weight: 650;
            letter-spacing: -.065em;
            line-height: 1.04;
        }

        .hero h1 span {
            color: var(--green);
        }

        .hero-copy {
            max-width: 460px;
            margin: 23px 0 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.8;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 11px;
            margin-top: 30px;
        }

        .hero-note {
            margin: 18px 0 0;
            color: #859089;
            font-size: 11px;
        }

        .preview-wrap {
            position: relative;
            padding: 16px 0 16px 16px;
        }

        .preview-wrap::before {
            position: absolute;
            z-index: -1;
            top: 0;
            right: -24px;
            bottom: 0;
            left: 52px;
            border-radius: 24px;
            background: #e8eee8;
            content: "";
            transform: rotate(3deg);
        }

        .preview-card {
            overflow: hidden;
            border: 1px solid #e8ece8;
            border-radius: 15px;
            background: var(--paper);
            box-shadow: 0 28px 75px rgba(32, 54, 42, .12);
        }

        .preview-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #edf0ed;
            padding: 18px 20px;
        }

        .preview-brand {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 12px;
            font-weight: 750;
        }

        .preview-brand-mark {
            display: grid;
            width: 25px;
            height: 25px;
            place-items: center;
            border-radius: 8px;
            background: #e9f4ed;
            color: var(--green);
        }

        .preview-period {
            border: 1px solid #e7ebe7;
            border-radius: 6px;
            padding: 7px 9px;
            color: #5f6e65;
            font-size: 10px;
            font-weight: 600;
        }

        .preview-content {
            padding: 23px 20px 20px;
        }

        .preview-heading {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -.025em;
        }

        .preview-subtitle {
            margin: 5px 0 19px;
            color: #87918a;
            font-size: 10px;
        }

        .metric-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .metric {
            border: 1px solid #edf0ed;
            border-radius: 9px;
            padding: 14px;
        }

        .metric-label {
            color: #78847c;
            font-size: 10px;
        }

        .metric-value {
            display: block;
            margin-top: 7px;
            font-size: 21px;
            font-weight: 700;
            letter-spacing: -.045em;
        }

        .metric-change {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 6px;
            color: var(--green);
            font-size: 9px;
            font-weight: 700;
        }

        .chart-panel {
            margin-top: 13px;
            border: 1px solid #edf0ed;
            border-radius: 9px;
            padding: 14px 14px 10px;
        }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #65736c;
            font-size: 10px;
            font-weight: 650;
        }

        .chart-legend {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #8a958e;
            font-size: 9px;
            font-weight: 500;
        }

        .chart-legend::before {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #419a71;
            content: "";
        }

        .usage-chart {
            display: block;
            width: 100%;
            height: auto;
            margin-top: 12px;
        }

        .feature-strip {
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
            background: rgba(255, 255, 255, .45);
        }

        .feature-strip-inner {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 34px;
            padding-block: 24px;
        }

        .strip-item {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #4c5c53;
            font-size: 12px;
            font-weight: 650;
        }

        .strip-icon {
            display: grid;
            width: 34px;
            height: 34px;
            flex: 0 0 auto;
            place-items: center;
            border: 1px solid #e2e9e2;
            border-radius: 10px;
            background: white;
            color: var(--green);
        }

        .section {
            padding-block: 96px;
        }

        .section-heading {
            max-width: 570px;
            margin: 0 auto 43px;
            text-align: center;
        }

        .section-heading .eyebrow {
            margin-bottom: 14px;
        }

        .section-heading h2 {
            margin: 0;
            font-size: clamp(30px, 4vw, 43px);
            font-weight: 650;
            letter-spacing: -.055em;
            line-height: 1.12;
        }

        .section-heading p {
            margin: 14px auto 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.75;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .feature-card {
            border: 1px solid var(--line);
            border-radius: 12px;
            background: rgba(255, 255, 255, .72);
            padding: 23px;
        }

        .feature-icon {
            display: grid;
            width: 42px;
            height: 42px;
            place-items: center;
            border: 1px solid #dfece2;
            border-radius: 11px;
            background: #f1f8f3;
            color: var(--green);
        }

        .feature-card h3 {
            margin: 20px 0 8px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -.02em;
        }

        .feature-card p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.75;
        }

        .closing {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 28px;
            margin-bottom: 64px;
            border-radius: 16px;
            background: #173c2e;
            padding: 35px 40px;
            color: white;
        }

        .closing h2 {
            margin: 0;
            font-size: clamp(23px, 3vw, 32px);
            font-weight: 650;
            letter-spacing: -.045em;
        }

        .closing p {
            margin: 9px 0 0;
            color: #c1d4c8;
            font-size: 12px;
        }

        .closing .button {
            flex: 0 0 auto;
            background: white;
            color: #173c2e;
        }

        .closing .button:hover {
            background: #eaf3ed;
        }

        .landing-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            border-top: 1px solid var(--line);
            padding-block: 22px;
            color: #7a867e;
            font-size: 11px;
        }

        .landing-footer p {
            margin: 0;
        }

        .footer-links {
            display: flex;
            gap: 18px;
        }

        .footer-links a {
            text-decoration: none;
        }

        .footer-links a:hover {
            color: var(--green);
        }

        a:focus-visible {
            outline: 3px solid #78b796;
            outline-offset: 3px;
        }

        @media (max-width: 850px) {
            .landing-nav {
                display: none;
            }

            .hero {
                min-height: auto;
                grid-template-columns: 1fr 1fr;
                gap: 35px;
                padding-block: 68px;
            }

            .preview-wrap {
                padding-left: 0;
            }

            .preview-wrap::before {
                right: -10px;
                left: 24px;
            }

            .feature-strip-inner {
                gap: 18px;
            }
        }

        @media (max-width: 640px) {
            .landing-shell {
                width: min(100% - 36px, 480px);
            }

            .landing-header {
                min-height: 72px;
            }

            .landing-actions {
                gap: 14px;
            }

            .landing-actions .button {
                min-height: 39px;
                padding-inline: 12px;
            }

            .hero {
                grid-template-columns: 1fr;
                gap: 42px;
                padding-block: 58px 62px;
            }

            .hero h1 {
                max-width: 500px;
                font-size: clamp(43px, 12vw, 58px);
            }

            .hero-copy {
                font-size: 14px;
            }

            .preview-wrap {
                width: calc(100% - 10px);
                margin-inline: auto;
            }

            .feature-strip-inner {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .section {
                padding-block: 72px;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .feature-card {
                padding: 20px;
            }

            .closing {
                align-items: flex-start;
                flex-direction: column;
                margin-bottom: 42px;
                padding: 27px 24px;
            }

            .landing-footer {
                align-items: flex-start;
                flex-direction: column;
                padding-block: 19px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="landing-shell">
        <header class="landing-header">
            <a class="landing-brand" href="{{ route('home') }}" aria-label="{{ config('app.name', 'Usage Metering') }} home">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                        <path d="M3 14.5 7.3 10l3 2.8L17 5.5M12.5 5.5H17v4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                {{ config('app.name', 'Usage Metering') }}
            </a>

            <nav class="landing-nav" aria-label="Main navigation">
                <a href="#platform">Platform</a>
                <a href="#how-it-works">How it works</a>
            </nav>

            <div class="landing-actions">
                @auth
                    @if (auth()->user()->merchant_id)
                        <a class="text-link" href="{{ route('merchants.dashboard', auth()->user()->merchant_id) }}">Dashboard</a>
                    @else
                        <span class="text-link">Merchant setup required</span>
                    @endif
                @else
                    <a class="text-link" href="{{ route('login') }}">Log in</a>
                    <a class="button button-primary" href="{{ route('register') }}">Get started</a>
                @endauth
            </div>
        </header>

        @if (session('status'))
            <div class="welcome-alert" role="status">{{ session('status') }}</div>
        @endif

        <main>
            <section class="hero" aria-labelledby="hero-title">
                <div>
                    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span> Meter smarter. Grow faster.</p>
                    <h1 id="hero-title">Usage billing, <span>without the guesswork.</span></h1>
                    <p class="hero-copy">
                        Track customer activity, build flexible plans, and turn every usage event into clear, reliable billing.
                        One straightforward place to manage it all.
                    </p>
                    <div class="hero-actions">
                        @auth
                            @if (auth()->user()->merchant_id)
                                <a class="button button-primary" href="{{ route('merchants.dashboard', auth()->user()->merchant_id) }}">
                                    Open dashboard
                                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 16 16" fill="none">
                                        <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            @else
                                <a class="button button-primary" href="#how-it-works">See how it works</a>
                            @endif
                        @else
                            <a class="button button-primary" href="{{ route('register') }}">
                                Create your account
                                <svg aria-hidden="true" width="15" height="15" viewBox="0 0 16 16" fill="none">
                                    <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                            <a class="button button-outline" href="#platform">Explore the platform</a>
                        @endauth
                    </div>
                    <p class="hero-note">Usage, plans, and billing data together. Built for clarity from day one.</p>
                </div>

                <div class="preview-wrap" aria-label="Illustration of the usage analytics dashboard">
                    <div class="preview-card">
                        <div class="preview-topbar">
                            <div class="preview-brand">
                                <span class="preview-brand-mark" aria-hidden="true">
                                    <svg width="15" height="15" viewBox="0 0 16 16" fill="none">
                                        <path d="M2.5 11.5 6 8l2.4 2.2L13.5 4.5M10 4.5h3.5V8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                Usage overview
                            </div>
                            <span class="preview-period">Last 30 days&nbsp;⌄</span>
                        </div>
                        <div class="preview-content">
                            <h2 class="preview-heading">Good morning, Alex</h2>
                            <p class="preview-subtitle">Here is what is happening with your usage today.</p>

                            <div class="metric-grid">
                                <div class="metric">
                                    <span class="metric-label">Usage events</span>
                                    <strong class="metric-value">84,291</strong>
                                    <span class="metric-change">+12.8% <span>from last month</span></span>
                                </div>
                                <div class="metric">
                                    <span class="metric-label">Active customers</span>
                                    <strong class="metric-value">1,204</strong>
                                    <span class="metric-change">+8.2% <span>from last month</span></span>
                                </div>
                            </div>

                            <div class="chart-panel">
                                <div class="chart-header">
                                    Daily usage
                                    <span class="chart-legend">API requests</span>
                                </div>
                                <svg class="usage-chart" viewBox="0 0 420 150" role="img" aria-label="Illustrative rising daily usage chart">
                                    <defs>
                                        <linearGradient id="usage-fill" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="#55a77c" stop-opacity=".2"/>
                                            <stop offset="1" stop-color="#55a77c" stop-opacity="0"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M0 30H420M0 68H420M0 106H420" stroke="#edf1ed" stroke-width="1"/>
                                    <path d="M4 118C28 111 33 97 55 102S87 93 105 99 133 74 156 82 185 70 205 79 236 55 257 66 284 52 306 61 335 34 357 45 390 20 416 25V140H4Z" fill="url(#usage-fill)"/>
                                    <path d="M4 118C28 111 33 97 55 102S87 93 105 99 133 74 156 82 185 70 205 79 236 55 257 66 284 52 306 61 335 34 357 45 390 20 416 25" stroke="#419a71" stroke-width="3" stroke-linecap="round"/>
                                    <circle cx="416" cy="25" r="4.5" fill="#419a71" stroke="white" stroke-width="2"/>
                                    <text x="4" y="149" fill="#98a29b" font-size="9">May 01</text>
                                    <text x="190" y="149" fill="#98a29b" font-size="9">May 15</text>
                                    <text x="382" y="149" fill="#98a29b" font-size="9">May 30</text>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="feature-strip" aria-label="Platform highlights">
                <div class="feature-strip-inner">
                    <div class="strip-item">
                        <span class="strip-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 20 20" fill="none">
                                <path d="M3 15V9m7 6V4m7 11v-8M1.5 17h17" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        </span>
                        Real-time usage visibility
                    </div>
                    <div class="strip-item">
                        <span class="strip-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 20 20" fill="none">
                                <path d="M4 3.5h12v13H4zM7 7h6M7 10h6m-6 3h3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        Plans with clear pricing
                    </div>
                    <div class="strip-item">
                        <span class="strip-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 20 20" fill="none">
                                <path d="M3 5.5h14v10H3zM6 9h3m-3 3h5m4-8v3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        Predictable invoice generation
                    </div>
                </div>
            </section>

            <section class="section" id="platform" aria-labelledby="platform-title">
                <div class="section-heading">
                    <p class="eyebrow">Everything in one flow</p>
                    <h2 id="platform-title">From activity to invoice, in control.</h2>
                    <p>Keep customer usage, subscription plans, and billing periods connected as your business scales.</p>
                </div>

                <div class="feature-grid">
                    <article class="feature-card">
                        <span class="feature-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M3 15V9m7 6V4m7 11v-8M1.5 17h17" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <h3>Understand usage</h3>
                        <p>Capture customer events and roll them into daily totals, so activity is easy to review and bill.</p>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M4 3.5h12v13H4zM7 7h6M7 10h6m-6 3h3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <h3>Shape your plans</h3>
                        <p>Set monthly or yearly pricing, included units, and overage rates to fit the way your customers use your service.</p>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M3 5.5h14v10H3zM6 9h3m-3 3h5m4-8v3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <h3>Bill with confidence</h3>
                        <p>Generate cycle-based invoices with usage overages and prorated base charges for partial billing periods.</p>
                    </article>
                </div>
            </section>

            <section class="closing" id="how-it-works" aria-labelledby="closing-title">
                <div>
                    <h2 id="closing-title">Make every usage event count.</h2>
                    <p>Get a clearer view of customers, plans, and billing in one place.</p>
                </div>
                @guest
                    <a class="button" href="{{ route('register') }}">
                        Get started
                        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 16 16" fill="none">
                            <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                @else
                    @if (auth()->user()->merchant_id)
                        <a class="button" href="{{ route('merchants.dashboard', auth()->user()->merchant_id) }}">Go to dashboard</a>
                    @endif
                @endguest
            </section>
        </main>

        <footer class="landing-footer">
            <p>&copy; {{ now()->year }} {{ config('app.name', 'Usage Metering') }}. Built for usage-based businesses.</p>
            <div class="footer-links">
                @guest
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Create account</a>
                @else
                    @if (auth()->user()->merchant_id)
                        <a href="{{ route('merchants.dashboard', auth()->user()->merchant_id) }}">Dashboard</a>
                    @endif
                @endguest
            </div>
        </footer>
    </div>
</body>
</html>
