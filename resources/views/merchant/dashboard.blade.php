<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Merchant Dashboard — {{ $merchant->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --navy: #202c40;
            --ink: #243247;
            --muted: #718198;
            --border: #c7d2df;
            --panel: #fff;
            --blue: #2f6fe4;
            --page: #f6f8fb;
        }

        body {
            background: var(--page);
            color: var(--ink);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .dashboard-header {
            background: var(--navy);
            color: #fff;
        }

        .dashboard-shell {
            max-width: 1160px;
        }

        .dashboard-header .container {
            min-height: 72px;
        }

        .dashboard-header h1 {
            font-size: 1.2rem;
            font-weight: 700;
            margin: 0;
        }

        .summary-card,
        .dashboard-panel {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 2px 8px rgb(31 48 71 / 4%);
        }

        .summary-card {
            border-left: 4px solid var(--blue);
            height: 100%;
            padding: 1.1rem 1.25rem;
        }

        .summary-card.overage {
            border-left-color: #e28a18;
        }

        .summary-card.plan {
            border-left-color: #16834b;
        }

        .summary-label {
            color: var(--muted);
            font-size: .84rem;
            margin-bottom: .55rem;
        }

        .summary-value {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: .01em;
            overflow-wrap: anywhere;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            margin: 0 0 .75rem;
        }

        .dashboard-panel {
            padding: 1rem 1.1rem;
        }

        .usage-table {
            --bs-table-bg: transparent;
            margin-bottom: 0;
        }

        .usage-table thead th {
            background: #e9eef5;
            color: #35445a;
            font-size: .82rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .usage-table td {
            color: #536279;
            font-size: .84rem;
        }

        .usage-table > :not(caption) > * > * {
            border-color: var(--border);
            padding: .62rem .7rem;
        }

        .usage-table thead th:first-child,
        .usage-table tbody td:first-child {
            border-left: 1px solid var(--border);
        }

        .usage-table thead th:last-child,
        .usage-table tbody td:last-child {
            border-right: 1px solid var(--border);
        }

        .risk-panel {
            background: #fff5f5;
            border: 1px solid #f2b9b9;
        }

        .risk-panel .section-title {
            color: #a72727;
        }

        .risk-item {
            align-items: center;
            border-top: 1px solid #f5dada;
            color: #6f3030;
            display: flex;
            font-size: .88rem;
            justify-content: space-between;
            padding: .65rem 0;
        }

        .risk-item:first-of-type {
            border-top: 0;
        }

        .risk-drop {
            color: #b42323;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-panel {
            background: #eff8ff;
            border: 1px solid #9cccf2;
        }

        .status-panel .section-title {
            color: #0873b9;
        }

        .status-list {
            margin: 0;
        }

        .status-row {
            align-items: flex-start;
            border-top: 1px solid #d6eaf8;
            display: flex;
            font-size: .84rem;
            gap: 1rem;
            justify-content: space-between;
            padding: .55rem 0;
        }

        .status-row:first-child {
            border-top: 0;
        }

        .status-row dt {
            color: #577086;
            font-weight: 500;
        }

        .status-row dd {
            color: #21435d;
            font-weight: 600;
            margin: 0;
            text-align: right;
        }

        .chart-wrap {
            height: 275px;
            position: relative;
        }

        .empty-state {
            color: var(--muted);
            font-size: .88rem;
            padding: 1.25rem .25rem;
            text-align: center;
        }

        @media (max-width: 575.98px) {
            .dashboard-header .container {
                min-height: 64px;
            }

            .dashboard-header h1 {
                font-size: 1.05rem;
            }

            .summary-card {
                padding: 1rem;
            }

            .chart-wrap {
                height: 235px;
            }
        }
    </style>
</head>
<body>
    <header class="dashboard-header">
        <div class="container dashboard-shell d-flex align-items-center justify-content-between gap-3">
            <h1>Merchant Dashboard <span class="mx-2 opacity-75">—</span> {{ $merchant->name }}</h1>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm flex-shrink-0">Log out</button>
            </form>
        </div>
    </header>

    <main class="container dashboard-shell py-4 py-lg-5">
        <section class="row g-3 mb-4" aria-label="Merchant overview">
            <div class="col-12 col-md-4">
                <article class="summary-card">
                    <div class="summary-label">Current Cycle Usage</div>
                    @if ($dashboard['cycle']['has_active_subscriptions'])
                        <div class="summary-value">
                            {{ number_format($dashboard['cycle']['usage']) }}
                            <span class="text-secondary fw-normal">/ {{ number_format($dashboard['cycle']['allowance']) }} units</span>
                        </div>
                        <div class="progress mt-3" role="progressbar" aria-label="Current cycle allowance used" aria-valuenow="{{ $dashboard['cycle']['percentage'] }}" aria-valuemin="0" aria-valuemax="100" style="height: 5px">
                            <div class="progress-bar bg-primary" style="width: {{ $dashboard['cycle']['percentage'] }}%"></div>
                        </div>
                    @else
                        <div class="summary-value text-secondary">No active billing cycle</div>
                    @endif
                </article>
            </div>
            <div class="col-12 col-md-4">
                <article class="summary-card overage">
                    <div class="summary-label">Projected Overage Revenue</div>
                    @if ($dashboard['cycle']['has_active_subscriptions'])
                        <div class="summary-value">₹ {{ number_format($dashboard['projected_overage_revenue'], 2) }}</div>
                    @else
                        <div class="summary-value text-secondary">No active billing cycle</div>
                    @endif
                </article>
            </div>
            <div class="col-12 col-md-4">
                <article class="summary-card plan">
                    <div class="summary-label">Active Plan</div>
                    <div class="summary-value">{{ $dashboard['active_plan'] ?? 'No active plan' }}</div>
                </article>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <section class="mb-4" aria-labelledby="top-customers-title">
                    <h2 class="section-title" id="top-customers-title">Top 5 Customers by Usage <span class="text-secondary fw-normal">(this cycle)</span></h2>
                    <div class="dashboard-panel p-0 overflow-hidden">
                        <div class="table-responsive">
                            <table class="table usage-table align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col">Customer</th>
                                        <th scope="col">Usage</th>
                                        <th scope="col">% of Allowance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($dashboard['top_customers'] as $customer)
                                        <tr>
                                            <td>{{ $customer['name'] }}</td>
                                            <td>{{ number_format($customer['usage']) }}</td>
                                            <td>{{ $customer['percentage'] === null ? '—' : $customer['percentage'].'%' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="empty-state">No customer usage is available for the current billing cycle.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="usage-trend-title">
                    <h2 class="section-title" id="usage-trend-title">Daily Usage Trend <span class="text-secondary fw-normal">(last 30 days)</span></h2>
                    <div class="dashboard-panel">
                        @if ($dashboard['daily_usage']['has_data'])
                            <div class="chart-wrap">
                                <canvas id="daily-usage-chart" aria-label="Daily usage over the last 30 days" role="img"></canvas>
                            </div>
                        @else
                            <div class="empty-state">No daily usage data is available for the last 30 days.</div>
                        @endif
                    </div>
                </section>
            </div>

            <aside class="col-12 col-lg-5">
                <section class="dashboard-panel risk-panel mb-3" aria-labelledby="churn-risk-title">
                    <h2 class="section-title" id="churn-risk-title">⚠ Churn Risk <span class="fw-normal">(usage <svg aria-label="Downgrade" class="inline-block" width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 2V14M8 14L3 9M8 14L13 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> > 50% MoM)</span></h2>
                    @forelse ($dashboard['churn_risks'] as $customer)
                        <div class="risk-item">
                            <span>{{ $customer['name'] }}</span>
                            <span class="risk-drop">{{ $customer['percentage_drop'] }}% drop</span>
                        </div>
                    @empty
                        <p class="empty-state mb-0">
                            @if ($dashboard['has_churn_comparison_data'])
                                No active customers with a usage drop above 50%.
                            @else
                                Not enough historical usage to calculate churn risk.
                            @endif
                        </p>
                    @endforelse
                </section>

                <section class="dashboard-panel status-panel" aria-labelledby="system-status-title">
                    <h2 class="section-title" id="system-status-title">System Status <span class="fw-normal">(informational)</span></h2>
                    <dl class="status-list">
                        <div class="status-row">
                            <dt>Plan pricing cache :</dt>
                            <dd>{{ $dashboard['system_status']['plan_pricing_cache'] }}</dd>
                        </div>
                        <!-- <div class="status-row">
                            <dt>Cache TTL</dt>
                            <dd>{{ $dashboard['system_status']['cache_ttl'] }}</dd>
                        </div> -->
                        <div class="status-row">
                            <dt>Nightly Aggregation job :</dt>
                            <dd>
                                {{ $dashboard['system_status']['aggregation_job'] }}
                                @if ($dashboard['system_status']['pending_events'] > 0)
                                    <span class="d-block fw-normal">
                                        {{ number_format($dashboard['system_status']['pending_events']) }}
                                        unaggregated {{ $dashboard['system_status']['pending_events'] === 1 ? 'event' : 'events' }}
                                    </span>
                                @endif
                            </dd>
                        </div>
                        <div class="status-row">
                            <dt>Chunked</dt>
                            <dd>({{ number_format($dashboard['system_status']['chunk_size']) }} rows / batch )</dd>
                        </div>
                        <div class="status-row">
                            <dt>Usage endpoint: rate limited</dt>
                            <dd>{{ $dashboard['system_status']['usage_endpoint_rate_limit'] }}</dd>
                        </div>
                    </dl>
                </section>
            </aside>
        </div>
    </main>

    @if ($dashboard['daily_usage']['has_data'])
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            const usageLabels = @json($dashboard['daily_usage']['labels']);
            const usageValues = @json($dashboard['daily_usage']['values']);

            new Chart(document.getElementById('daily-usage-chart'), {
                type: 'line',
                data: {
                    labels: usageLabels,
                    datasets: [{
                        data: usageValues,
                        borderColor: '#2f6fe4',
                        borderWidth: 2.5,
                        pointRadius: 0,
                        pointHitRadius: 8,
                        tension: 0.25,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: context => `${Number(context.parsed.y).toLocaleString()} units`
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: '#e6ebf2' },
                            ticks: { color: '#8190a5', maxTicksLimit: 8 }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#e6ebf2' },
                            ticks: {
                                color: '#8190a5',
                                callback: value => Number(value).toLocaleString()
                            }
                        }
                    }
                }
            });
        </script>
    @endif
</body>
</html>
