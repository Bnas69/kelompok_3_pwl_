<?php

return [
    'fallback_csv_path' => env('HR_FALLBACK_CSV_PATH', 'public/data/hr_employee_attrition_data.csv'),
    'sync_limit' => (int) env('HR_SYNC_LIMIT', 15000),
    'http_timeout' => (int) env('HR_SYNC_HTTP_TIMEOUT', 20),
    'http_retry_times' => (int) env('HR_SYNC_HTTP_RETRY_TIMES', 2),
    'http_retry_sleep' => (int) env('HR_SYNC_HTTP_RETRY_SLEEP', 500),
    'scheduler_interval_minutes' => (int) env('HR_SYNC_INTERVAL_MINUTES', 60),
    'dashboard_cache_seconds' => (int) env('HR_DASHBOARD_CACHE_SECONDS', 300),
];
