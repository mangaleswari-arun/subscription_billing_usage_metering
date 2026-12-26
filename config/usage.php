<?php

return [
    'aggregation_chunk_size' => (int) env('USAGE_AGGREGATION_CHUNK_SIZE', 5000),
    'rate_limit' => (int) env('USAGE_RATE_LIMIT', 120),
    'rate_limit_window_minutes' => (int) env('USAGE_RATE_LIMIT_WINDOW_MINUTES', 1),
    'plan_pricing_cache_store' => env('PLAN_PRICING_CACHE_STORE', 'failover'),
    'plan_pricing_cache_ttl_seconds' => 600,
];
