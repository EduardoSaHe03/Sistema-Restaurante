<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RestaurantUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use SerializesModels;

    /** @param array<string, scalar|null> $metadata */
    public function __construct(
        public string $channel,
        public string $reason = 'actualizado',
        public array $metadata = [],
    ) {
    }

    public function broadcastOn(): Channel
    {
        return new Channel($this->channel);
    }

    public function broadcastAs(): string
    {
        return 'restaurant.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'reason' => $this->reason,
            'metadata' => $this->metadata,
            'updated_at' => now()->toISOString(),
        ];
    }
}
