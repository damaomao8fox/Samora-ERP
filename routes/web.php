<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Helpers\RouteHelper;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/* Authorization routes: Provide by laravel/ui package. */
Auth::routes(['verify' => true, 'register' => false]);
Route::get('/register', 'Auth\RegisterController@showRegistrationForm')->name('register');
Route::post('/register', 'Auth\RegisterController@register')->middleware('throttle:10,1,registration:')->name('register.store');
Route::middleware(['auth', 'verified', 'isAdmin'])->group(function () {
    // China finance is isolated from legacy accounting and restricted to verified administrators.
    Route::get('/dashboard/china-accounting', 'ChinaAccountingController@index')->name('cn.accounting.index');
    Route::post('/dashboard/china-accounting', 'ChinaAccountingController@storeBook')->name('cn.accounting.books.store');
    Route::get('/dashboard/china-accounting/{book}', 'ChinaAccountingController@show')->whereNumber('book')->name('cn.accounting.show');
    Route::post('/dashboard/china-accounting/{book}/vouchers', 'ChinaAccountingController@storeVoucher')->whereNumber('book')->name('cn.accounting.vouchers.store');
    Route::post('/dashboard/china-accounting/{book}/vouchers/{voucher}/{action}', 'ChinaAccountingController@transition')->whereNumber(['book','voucher'])->whereIn('action', ['review','post','reverse','void'])->name('cn.accounting.vouchers.transition');
    Route::post('/dashboard/china-accounting/{book}/close', 'ChinaAccountingController@close')->whereNumber('book')->name('cn.accounting.close');
    Route::get('/dashboard/china-vat', 'ChinaVatController@index')->name('china-vat.index');
    Route::post('/dashboard/china-vat/records', 'ChinaVatController@storeRecord')->name('china-vat.records.store');
    Route::post('/dashboard/china-vat/rules', 'ChinaVatController@storeRule')->name('china-vat.rules.store');
    Route::post('/dashboard/china-vat/records/{record}/reverse', 'ChinaVatController@reverseRecord')->whereNumber('record')->name('china-vat.records.reverse');
    Route::get('/dashboard/admin-invitations', 'AdminInvitationController@index')->name('admin-invitations.index');
    Route::post('/dashboard/admin-invitations', 'AdminInvitationController@store')->middleware('throttle:10,1,admin-invite:')->name('admin-invitations.store');
    Route::get('/dashboard/positions', 'AdminPositionController@index')->name('positions.index');
    Route::post('/dashboard/positions', 'AdminPositionController@store')->name('positions.store');
    Route::post('/dashboard/positions/{position}/update', 'AdminPositionController@update')->whereNumber('position')->name('positions.update');
    Route::post('/dashboard/positions/assign', 'AdminPositionController@assign')->name('positions.assign');
});

/*
 * Dashboard routes: Routes for the dashboard side of this application.
 */

Route::get('/dashboard', 'DashboardController@index')->middleware('isAdmin')->name('dashboard');
Route::get('/dashboard/product-category', 'ProductCategoryController@index')->name('product-category');
Route::get('/dashboard/product', 'ProductController@index')->name('product');
Route::get('/dashboard/sale', 'SaleController@saleInvoice')->name('sale');
Route::get('/dashboard/takeaway', 'SaleController@takeaway')->name('takeaway');
Route::get('/dashboard/sale-quotation', 'SaleQuotationController@index')->name('dashboard-sale-quotation');
Route::get('/dashboard/expense', 'ExpenseController@index')->name('dashboard-expense');
Route::get('/dashboard/purchase', 'PurchaseController@index')->name('dashboard-purchase');
Route::get('/dashboard/customer', 'CustomerController@index')->name('customer');
Route::get('/dashboard/vendor', 'VendorController@index')->name('dashboard-vendor');
Route::get('/dashboard/daybook', 'DaybookController@index')->name('daybook');
Route::get('/dashboard/weekbook', 'WeekbookController@index')->name('weekbook');
Route::get('/dashboard/product-vendor', 'ProductVendorController@index')->name('product-vendor');
Route::get('/dashboard/product-question', 'ProductQuestionController@index')->name('product-question');
Route::get('/dashboard/cafesale', 'SeatTableController@index')->name('cafesale');
Route::get('/dashboard/onlineorder', 'OnlineOrderController@index')->name('online-order');
Route::get('/dashboard/accounting', 'AccountingController@index')->name('dashboard-accounting');
Route::get('/dashboard/settings', 'SettingsController@index')->name('dashboard-settings');
Route::get('/dashboard/company', 'CompanyController@index')->name('company');
Route::get('/dashboard/report', 'ReportController@index')->name('dashboard-report');
Route::get('/dashboard/changePassword', 'ChangePasswordController@index')->name('dashboard-change-password');
Route::get('/dashboard/inventory', 'InventoryController@index')->name('dashboard-inventory');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/staff', 'StaffWorkspaceController@index')->name('staff.index');
    Route::get('/staff/documents/{kind}', 'StaffWorkspaceController@documents')->whereIn('kind',['sales','purchase','expense'])->name('staff.documents');
    Route::get('/dashboard/inventory/warehouses', 'WarehouseInventoryController@index')->name('inventory.warehouses');
    Route::post('/dashboard/inventory/warehouses', 'WarehouseInventoryController@storeWarehouse')->name('inventory.warehouses.store');
    Route::post('/dashboard/inventory/movements', 'WarehouseInventoryController@postMovement')->name('inventory.movements.store');
    Route::get('/dashboard/inventory/returns', 'InventoryReturnsController@index')->name('inventory.returns.index');
    Route::post('/dashboard/inventory/returns', 'InventoryReturnsController@store')->name('inventory.returns.store');
});
Route::get('/dashboard/todo', 'TodoController@index')->name('dashboard-todo');
Route::get('/dashboard/team', 'TeamController@index')->name('dashboard-team');
Route::get('/dashboard/help', 'HelpController@index')->name('dashboard-help');
Route::get('/dashboard/users', 'UsersController@index')->name('dashboard-users');
Route::get('/dashboard/user-group', 'UserGroupController@index')->name('dashboard-user-group');
Route::get('/dashboard/own-profile', 'UserOwnProfileController@index')->name('dashboard-user-own-profile');
Route::get('/dashboard/contact-form', 'ContactFormController@index')->name('dashboard-contact-form');
Route::get('/dashboard/appointment', 'AppointmentController@index')->name('dashboard-appointment');
Route::get('/dashboard/vacancy', 'VacancyController@index')->name('dashboard-vacancy');
Route::get('/dashboard/testimonial', 'TestimonialController@index')->name('dashboard-testimonial');
Route::get('/dashboard/document/url-link', 'UrlLinkController@index')->name('dashboard-document-url-link');
Route::get('/dashboard/document/file', 'DocumentFileController@index')->name('dashboard-document-file');
Route::get('/dashboard/educ/institution', 'EducInstitutionController@index')->name('dashboard-educ-institution');
Route::get('/cms/webpage', 'CmsWebpageController@index')->name('dashboard-cms-webpage');
Route::get('/cms/post', 'CmsPostController@index')->name('dashboard-cms-post');
Route::get('/cms/navMenu', 'CmsNavMenuController@index')->name('dashboard-cms-nav-menu');
Route::get('/cms/theme', 'CmsThemeController@index')->name('dashboard-cms-theme');
Route::get('/cms/gallery', 'CmsGalleryController@index')->name('dashboard-cms-gallery');
Route::get('/dashboard/calendar/calendar', 'CalendarController@index')->name('dashboard-calendar');
Route::get('/dashboard/vat', 'VatController@index')->name('dashboard-vat');
Route::get('/dashboard/quick-contacts', 'BgcController@quickContacts')->name('dashboard-quick-contacts');
Route::get('/dashboard/sponsors', 'BgcController@sponsors')->name('dashboard-sponsors');

Route::get('/dashboard/document/file/display/{id}', 'DocumentFileController@pdfDisplayFile')->name('dashboard-document-file-pdf-display');
Route::get('/dashboard/calendar/calendar-group', 'CalendarGroupController@index')->name('dashboard-calendar-group');
Route::get('/dashboard/print/saleInvoice/{id}', 'PrintController@printSaleInvoice')->name('dashboard-print-sale-invoice');
Route::get('/dashboard/print/saleQuotation/{id}', 'PrintController@printSaleQuotation')->name('dashboard-print-sale-quotation');
Route::get('/dashboard/organizing-committee', 'BgcController@organizingCommittee')->name('dashboard-organizing-committee');
Route::get('/dashboard/newsletter-subscription', 'NewsletterSubscriptionController@index')->name('dashboard-newsletter-subscription');

/*
 * Website routes: Routes for the website side of this application.
 */

if (config('app.site_type') === 'erp') {
    Route::get('/', 'WebsiteController@homePage')->name('website-home');
} else {
    Route::get('/', 'WebsiteController@cmsHome')->name('website-home');
}

RouteHelper::loadDynamicRoutes();

Route::get('/user/profile', 'WebsiteController@userProfile')->middleware(['auth', 'verified',])->name('website-user-profile');
Route::get('/product/category/{id}/{name}', 'WebsiteController@productCategoryProductList')->name('website-product-category-product-list');
Route::get('/product/{id}/{name}', 'WebsiteController@productView')->name('website-product-view');
Route::get('/product/search', 'WebsiteController@productSearch')->name('website-product-search');
Route::get('/checkout', 'WebsiteController@checkout')->name('website-checkout');
Route::get('/write-testimonial', 'WebsiteController@writeTestimonial')->name('website-write-testimonial');
Route::get('/o/table/{id}/{name}', 'WebsiteController@seatTableView')->name('website-seat-table-view');
Route::get('/book-appointment/{id}', 'WebsiteController@bookAppointment')->name('website-book-appointment');
Route::get('/vacancy/{id}/{name}', 'WebsiteController@vacancyView')->name('website-vacancy-view');
Route::redirect('/user/signup', '/register')->name('website-user-signup');
Route::get('/document/file/display/{id}', 'WebsiteController@pdfDisplayFile')->name('website-document-file-pdf-display');