<?php

namespace App\Http\Controllers;

use App\Helpers\RouteHelper;
use App\Support\ModuleFlags;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\Company\Company;
use App\Models\Cms\Webpage\Webpage;
use App\Models\SeatTable\SeatTable;
use App\Models\Team\TeamMember;
use App\Models\Vacancy\Vacancy;
use App\Models\DocumentFile\DocumentFile;

class WebsiteController extends Controller
{
    public function landing(): View
    {
        return config('app.site_type') !== 'erp' && ModuleFlags::enabled('cms')
            ? $this->cmsHome() : $this->homePage();
    }

    public function productsLanding(): View
    {
        // The catalog is core. Enabling CMS restores its optional page presentation.
        if (ModuleFlags::enabled('cms')) {
            $page = Webpage::where('permalink', '/products')->where('visibility', 'public')->first();
            if (RouteHelper::webpageEnabled($page)) {
                return $this->renderWebpage($page);
            }
        }
        return $this->homePage();
    }

    public function homePage(): View
    {
        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();

        return view('website.ecommerce.home')
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products);
    }

    public function productSearch(Request $request): View
    {
        $productCategoryId = $request->input('product_category_id');
        $cityProductSpecificationValue = $request->input('city_product_specification_value');
        $buyTypeProductSpecificationValue = $request->input('buy_type_product_specification_value');
        $featuredProduct = $request->input('featured_product');

        $productSearchResults = Product::limit(100);

        if ($productCategoryId != '---') {
            $productSearchResults = $productSearchResults->whereHas('productCategory', function ($query) use ($productCategoryId) { $query->where('product_category_id', $productCategoryId);});
        }

        if ($cityProductSpecificationValue != '---') {
            $productSearchResults = $productSearchResults->whereHas('productSpecifications', function ($query) use ($cityProductSpecificationValue) {
                    $query->where('spec_value', $cityProductSpecificationValue);
                });
        }

        if ($buyTypeProductSpecificationValue != '---') {
            $productSearchResults = $productSearchResults->whereHas('productSpecifications', function ($query) use ($buyTypeProductSpecificationValue) {
                    $query->where('spec_value', $buyTypeProductSpecificationValue);
                });
        }

        if ($featuredProduct != '---') {
            $productSearchResults = $productSearchResults->where('featured_product', $featuredProduct);
        }

        $productSearchResults = $productSearchResults->get();

        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();

        return view('website.ecommerce.product-search-results')
            ->with('productSearchResults', $productSearchResults)
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products);
    }

    public function productView($id, $name): View
    {
        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();
        $product = Product::find($id);

        /* Increate product view count. */
        $product->website_views = $product->website_views + 1;
        $product->save();

        return view('website.ecommerce.product-view')
            ->with('product', $product)
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products);
    }

    public function productCategoryProductList($id, $name): View
    {
        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();
        $productCategory = ProductCategory::find($id);

        return view('website.ecommerce.product-category-product-list')
            ->with('productCategory', $productCategory)
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products);
    }

    /**
     * Show the checkout page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function checkout(): View
    {
        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();
        $cartItems = session('cartItems');

        return view('website.ecommerce.checkout')
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products)
            ->with('cartItems', $cartItems);
    }


    /*
     *-------------------------------------------------------------------------
     * CMS website pages
     *-------------------------------------------------------------------------
     */

    /**
     * Show the home page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function cmsHome(): View
    {
        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();
        $cartItems = session('cartItems');
        $featuredWebpages = Webpage::whereHas('webpageCategories', function ($query) { $query->where('name', 'featured');})
                                ->where('visibility', 'public')->orderBy('webpage_id', 'desc')->limit('4')->get();

        return view('website.cms.home')
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products)
            ->with('cartItems', $cartItems)
            ->with('featuredWebpages', $featuredWebpages);
    }

    public function webpage(string $permalink): View
    {
        $path = '/' . $permalink;
        abort_unless(RouteHelper::isPublicPermalink($path), 404);
        $webpage = Webpage::where('permalink', $path)->where('visibility', 'public')->firstOrFail();
        abort_unless(RouteHelper::webpageEnabled($webpage), 404);
        return $this->renderWebpage($webpage);
    }

    private function renderWebpage(Webpage $webpage): View
    {
        $company = Company::first();
        return view('website.cms.webpage')
            ->with('company', $company)
            ->with('webpage', $webpage);
    }

    public function seatTableView($id, $name): View
    {
        $products = Product::all();
        $productCategories = ProductCategory::where('does_sell', 'yes')->get();
        $company = Company::first();
        $seatTable = SeatTable::findOrFail($id);

        return view('website.cafe-sale.seat-table-view')
            ->with('seatTable', $seatTable)
            ->with('company', $company)
            ->with('productCategories', $productCategories)
            ->with('products', $products);
    }

    public function bookAppointment($id): View
    {
        $company = Company::first();
        $teamMember = TeamMember::findOrFail($id);

        return view('website.appointment.book-appointment')
            ->with('teamMember', $teamMember)
            ->with('company', $company);
    }

    public function vacancyView($id, $name): View
    {
        $company = Company::first();
        $vacancy = Vacancy::findOrFail($id);

        return view('website.vacancy.vacancy-view')
            ->with('vacancy', $vacancy)
            ->with('company', $company);
    }

    public function userSignup(): View
    {
        $company = Company::first();

        return view('website.user.signup')
            ->with('company', $company);
    }

    public function userProfile(): View
    {
        $company = Company::first();

        return view('website.user.profile')
            ->with('company', $company);
    }

    public function writeTestimonial(): View
    {
        $company = Company::first();

        return view('website.testimonial.testimonial-create')
            ->with('company', $company);
    }

    public function pdfDisplayFile($documentFileId)
    {
        $document = DocumentFile::findOrFail($documentFileId);
        // No group means public; restricted documents retain the existing group policy.
        abort_if($document->userGroups()->exists() && !Gate::allows('view-document-file', $document), 404);
        $disk = Storage::disk('public');
        $directory = realpath($disk->path('documentFile'));
        $relative = (string) $document->file_path;
        abort_unless(preg_match('~^documentFile/[^/\\\\\x00]+$~D', $relative), 404);
        $target = realpath($disk->path($relative));
        abort_unless($directory && $target && is_file($target) && dirname($target) === $directory, 404);
        $headers = ['Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff',
                    'Content-Security-Policy'=>"default-src 'none'; sandbox"];
        if (request()->boolean('download') || (new \finfo(FILEINFO_MIME_TYPE))->file($target) !== 'application/pdf') {
            return response()->download($target, basename($relative), $headers);
        }
        return response()->file($target, $headers);
    }
}
