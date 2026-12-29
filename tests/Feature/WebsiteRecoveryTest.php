<?php

namespace Tests\Feature;

use App\Livewire\Cms\Website\PostList;
use App\Livewire\Cms\Website\LatestPostListGrid;
use App\Livewire\EcommWebsite\Checkout;
use App\Models\Cms\Webpage\Webpage;
use App\Models\Cms\Webpage\WebpageCategory;
use App\Support\UiLabels;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WebsiteRecoveryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_category_case_and_missing_category_are_safe(): void
    {
        $name = 'QaNotice'.bin2hex(random_bytes(4));
        $category = WebpageCategory::create(['name' => $name]);
        $public = Webpage::create(['name' => 'QA public', 'permalink' => '/'.$name.'-p', 'is_post' => 'yes', 'visibility' => 'public']);
        $private = Webpage::create(['name' => 'QA private', 'permalink' => '/'.$name.'-x', 'is_post' => 'yes', 'visibility' => 'private']);
        $category->webPages()->attach([$public->getKey(), $private->getKey()]);
        foreach ([new PostList, new LatestPostListGrid] as $component) {
            $component->category = strtolower($name);
            $component->render();
            $result = $component instanceof PostList ? $component->posts : $component->webpages;
            $this->assertSame([$public->getKey()], $result->modelKeys());
            $component->category = $name.'-missing';
            $component->render();
            $result = $component instanceof PostList ? $component->posts : $component->webpages;
            $this->assertCount(0, $result);
        }
    }

    public function test_empty_checkout_renders_existing_view(): void
    {
        session()->forget(['cart', 'cartItems']);
        $checkout = new Checkout;
        $checkout->cartItems = [];
        $view = $checkout->render();
        $this->assertSame('livewire.ecomm-website.checkout', $view->name());
        $this->assertSame([], $view->getData()['cartItemsProduct']);
        $this->assertSame(0, $checkout->cartTotalAmount);
    }

    public function test_system_ui_labels_do_not_change_custom_values(): void
    {
        app()->setLocale('zh_CN');
        $this->assertSame('公告栏', UiLabels::display('Noticeboard'));
        $this->assertSame('现金', UiLabels::display('Cash'));
        $this->assertSame('Custom business name', UiLabels::display('Custom business name'));
        $this->assertSame('2026年12月29日', UiLabels::date('2026-12-29', 'Y F d'));
        app()->setLocale('en');
        $this->assertSame('Noticeboard', UiLabels::display('Noticeboard'));
        $this->assertSame('2026 December 29', UiLabels::date('2026-12-29', 'Y F d'));
    }
}
