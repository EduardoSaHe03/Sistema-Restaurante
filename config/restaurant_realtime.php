<?php

return [
    'enabled' => env('REALTIME_ENABLED', true),
    'fallback_poll_ms' => max(5000, (int) env('REALTIME_FALLBACK_POLL_MS', 12000)),
    'safety_poll_ms' => max(60000, (int) env('REALTIME_SAFETY_POLL_MS', 300000)),
    'connection_grace_ms' => max(1000, (int) env('REALTIME_CONNECTION_GRACE_MS', 5000)),
];
