<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public function currentTeam(): ?array
    {
        $team = Auth::user()->currentTeam;

        return $team ? [
            'id' => $team->id,
            'name' => $team->name,
            'slug' => $team->slug,
        ] : null;
    }

    public function switchTeam(string $slug): void
    {
        abort(403, 'El sistema opera con un solo restaurante.');
    }
}; ?>

<div>
    <div class="flex h-10 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-zinc-700 dark:text-zinc-200" data-test="team-switcher-current">
        <flux:icon name="users" class="size-4" />
        <span class="truncate">{{ $this->currentTeam()['name'] ?? __('Restaurante') }}</span>
    </div>
</div>
