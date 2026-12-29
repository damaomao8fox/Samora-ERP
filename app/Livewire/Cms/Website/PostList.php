<?php

namespace App\Livewire\Cms\Website;

use Livewire\Component;
use Illuminate\View\View;
use App\Models\Cms\Webpage\Webpage;

class PostList extends Component
{
    public $posts;

    public $category = null;

    public function render(): View
    {
        if ($this->category) {
            $this->posts = Webpage::whereHas('webpageCategories', function ($query) {
                $query->whereRaw('LOWER(webpage_category.name) = LOWER(?)', [$this->category]);
            })->where('visibility', 'public')->orderBy('webpage_id', 'DESC')->get();
        } else {
            $this->posts = Webpage::where('is_post', 'yes')->where('visibility', 'public')->orderBy('webpage_id', 'DESC')->get();
        }


        return view('livewire.cms.website.post-list');
    }
}
