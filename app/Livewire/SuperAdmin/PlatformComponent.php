<?php

namespace App\Livewire\SuperAdmin;

use Illuminate\Support\Facades\Gate;
use Livewire\Component;

abstract class PlatformComponent extends Component
{
    public function boot(): void
    {
        Gate::authorize('platform.manage');
    }
}
