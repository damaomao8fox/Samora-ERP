<?php

namespace App\Livewire\Cms\Website;

use Livewire\Component;
use App\Models\Cms\Webpage\Webpage;
use App\Models\Cms\Webpage\WebpageCategory;

class LatestNoticeTicker extends Component
{
    public $notices;

    public function render()
    {
        if (WebpageCategory::whereRaw('LOWER(name) = LOWER(?)', ['notice'])->first()) {
            $this->notices = WebpageCategory::whereRaw('LOWER(name) = LOWER(?)', ['notice'])->first()->webPages()
                ->where('visibility', 'public')
                ->orderBy('webpage_id', 'desc')->limit(3)->get();
        } else {
            $this->notices = null;
        }

        return view('livewire.cms.website.latest-notice-ticker');
    }
}
