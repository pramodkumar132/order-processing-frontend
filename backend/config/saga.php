<?php

return [
    'step_max_attempts' => (int) env('SAGA_STEP_MAX_ATTEMPTS', 3),
    'step_retry_delay_ms' => (int) env('SAGA_STEP_RETRY_DELAY_MS', 300),
    'step_timeout_seconds' => (int) env('SAGA_STEP_TIMEOUT_SECONDS', 5),
];
