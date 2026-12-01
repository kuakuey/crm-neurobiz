<?php

namespace App\Livewire\Settings;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Notificaciones')]
class DesktopNotifications extends Component
{
    public function render()
    {
        return view('livewire.settings.desktop-notifications', [
            'appName' => config('app.name', 'NeuroBiz Suite'),
        ]);
    }
}
