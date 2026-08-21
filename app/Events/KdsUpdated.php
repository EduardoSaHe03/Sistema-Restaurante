<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class KdsUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $estacion,
        public string $motivo = 'actualizado',
    ) {
        $this->estacion = strtoupper($this->estacion);
    }

    public function broadcastOn(): Channel
    {
        return new Channel('kds.'.$this->estacion);
    }

    public function broadcastAs(): string
    {
        return 'kds.updated';
    }

    /**
     * @return array<string, string>
     */
    public function broadcastWith(): array
    {
        return [
            'estacion' => $this->estacion,
            'motivo' => $this->motivo,
            'updated_at' => now()->toISOString(),
        ];
    }
}
