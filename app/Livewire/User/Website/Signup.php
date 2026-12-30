<?php

namespace App\Livewire\User\Website;

use Illuminate\View\View;
use Livewire\Component;

// Kept for older CMS templates. All registration writes go through POST /register.
class Signup extends Component
{
    public function render(): View
    {
        return view('livewire.user.website.signup');
    }
}
