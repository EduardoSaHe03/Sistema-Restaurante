<?php

use Livewire\Component;

new class extends Component {
    public string $teamName = '';

    public function createTeam(): void
    {
        abort(403, 'El sistema opera con un solo restaurante.');
    }
}; ?>

<div></div>
