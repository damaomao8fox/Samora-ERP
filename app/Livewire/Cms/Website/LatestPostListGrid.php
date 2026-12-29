<?php

namespace App\Livewire\Cms\Website;

use Livewire\Component;
use Illuminate\View\View;
use App\Models\Cms\Webpage\Webpage;

class LatestPostListGrid extends Component
{
    public $webpages;

    public $category = null;

    public $ctaButton = 'no';

    public function render(): View
    {
        if ($this->category) {
            $this->webpages = Webpage::whereHas('webpageCategories', function ($query) {
                $query->whereRaw('LOWER(webpage_category.name) = LOWER(?)', [$this->category]);
            })->where('visibility', 'public')->orderBy('webpage_id', 'DESC')->get();
        } else {
            $this->webpages = Webpage::where('is_post', 'yes')
                                  ->where('visibility', 'public')
                                  ->whereDoesntHave('webpageCategories', function ($query) {
                                      $query->whereRaw('LOWER(webpage_category.name) = LOWER(?)', ['activities']);
                                  })
                                  ->whereDoesntHave('webpageCategories', function ($query) {
                                      $query->whereRaw('LOWER(webpage_category.name) = LOWER(?)', ['notice']);
                                  })
                                  ->orderBy('webpage_id', 'desc')
                                  ->limit(4)
                                  ->get();

        }

        return view('livewire.cms.website.latest-post-list-grid');
    }
}
