<?php

namespace App\Support;

use App\Events\KdsUpdated;
use App\Events\RestaurantUpdated;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SafeRealtime
{
    private const FAILURE_CACHE_KEY = 'restaurant.realtime.temporarily_unavailable';

    /**
     * Broadcast a KDS update without ever blocking the restaurant operation.
     * Polling remains the fallback when realtime is unavailable.
     */
    public static function kds(string $station, string $reason = 'actualizado'): void
    {
        self::broadcastSafely(
            new KdsUpdated($station, $reason),
            'kds.'.strtoupper($station),
            $reason,
        );
    }

    /** Broadcast a coarse operational panel update, e.g. mesas or takeout. */
    public static function topic(string $topic, string $reason = 'actualizado'): void
    {
        $topic = strtolower(preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim($topic)) ?: 'general');

        self::broadcastSafely(
            new RestaurantUpdated('restaurant.'.$topic, $reason, ['topic' => $topic]),
            'restaurant.'.$topic,
            $reason,
        );
    }

    /** Broadcast an update for a single order without exposing order contents. */
    public static function order(int $orderId, string $reason = 'actualizado'): void
    {
        if ($orderId <= 0) {
            return;
        }

        self::broadcastSafely(
            new RestaurantUpdated('restaurant.order.'.$orderId, $reason, ['order_id' => $orderId]),
            'restaurant.order.'.$orderId,
            $reason,
        );
    }

    private static function broadcastSafely(ShouldBroadcastNow $event, string $channel, string $reason): void
    {
        try {
            if (! (bool) config('restaurant_realtime.enabled', true)) {
                return;
            }

            $driver = (string) config('broadcasting.default');

            if ($driver === '' || $driver === 'null' || $driver === 'log') {
                return;
            }

            if ($driver === 'reverb') {
                try {
                    if (Cache::get(self::FAILURE_CACHE_KEY)) {
                        return;
                    }
                } catch (Throwable) {
                    // Cache is optional for realtime protection. Never block operations.
                }

                // Avoid making an operational request wait for an HTTP/WebSocket timeout
                // when the local Reverb process is not even listening. The first failed
                // probe is cached briefly; the browser-side polling remains the fallback.
                $host = (string) config('broadcasting.connections.reverb.options.host', '127.0.0.1');
                $port = (int) config('broadcasting.connections.reverb.options.port', 8080);
                $probeHost = in_array($host, ['', '0.0.0.0', 'localhost'], true) ? '127.0.0.1' : $host;
                $socket = @fsockopen($probeHost, $port, $errorCode, $errorMessage, 0.20);

                if (! is_resource($socket)) {
                    try {
                        Cache::put(self::FAILURE_CACHE_KEY, true, now()->addSeconds(10));
                    } catch (Throwable) {
                        // Cache failure is irrelevant to the restaurant operation.
                    }

                    return;
                }

                fclose($socket);
            }

            broadcast($event);
        } catch (Throwable $exception) {
            try {
                if ((string) config('broadcasting.default') === 'reverb') {
                    Cache::put(self::FAILURE_CACHE_KEY, true, now()->addSeconds(10));
                }
            } catch (Throwable) {
                // Ignore cache failures as well.
            }

            try {
                Log::warning('Realtime unavailable; restaurant continues with polling fallback.', [
                    'channel' => $channel,
                    'reason' => $reason,
                    'error' => $exception->getMessage(),
                ]);
            } catch (Throwable) {
                // Logging must never break an operational request.
            }
        }
    }
}
