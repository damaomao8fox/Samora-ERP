<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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
// ModuleSettingsController enforces auth, verification and the administrator gate on both actions.
Route::get('/dashboard/modules', 'ModuleSettingsController@index')->name('modules.index');
Route::post('/dashboard/modules/{module}', 'ModuleSettingsController@update')->name('modules.update');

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
Route::get('/dashboard/takeaway', 'SaleController@takeaway')->middleware('module:catering')->name('takeaway');
Route::get('/dashboard/sale-quotation', 'SaleQuotationController@index')->name('dashboard-sale-quotation');
Route::get('/dashboard/expense', 'ExpenseController@index')->name('dashboard-expense');
Route::get('/dashboard/purchase', 'PurchaseController@index')->name('dashboard-purchase');
Route::get('/dashboard/customer', 'CustomerController@index')->name('customer');
Route::get('/dashboard/vendor', 'VendorController@index')->name('dashboard-vendor');
Route::get('/dashboard/daybook', 'DaybookController@index')->name('daybook');
Route::get('/dashboard/weekbook', 'WeekbookController@index')->name('weekbook');
Route::get('/dashboard/product-vendor', 'ProductVendorController@index')->name('product-vendor');
Route::get('/dashboard/product-question', 'ProductQuestionController@index')->name('product-question');
Route::get('/dashboard/cafesale', 'SeatTableController@index')->middleware('module:catering')->name('cafesale');
Route::get('/dashboard/onlineorder', 'OnlineOrderController@index')->name('online-order');
Route::get('/dashboard/accounting', 'AccountingController@index')->middleware('module:legacy_finance')->name('dashboard-accounting');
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
Route::get('/dashboard/todo', 'TodoController@index')->middleware('module:collaboration')->name('dashboard-todo');
Route::get('/dashboard/team', 'TeamController@index')->middleware('module:appointments')->name('dashboard-team');
Route::get('/dashboard/help', 'HelpController@index')->name('dashboard-help');
Route::get('/dashboard/users', 'UsersController@index')->name('dashboard-users');
Route::get('/dashboard/user-group', 'UserGroupController@index')->name('dashboard-user-group');
Route::get('/dashboard/own-profile', 'UserOwnProfileController@index')->name('dashboard-user-own-profile');
Route::get('/dashboard/contact-form', 'ContactFormController@index')->middleware('module:marketing')->name('dashboard-contact-form');
Route::get('/dashboard/appointment', 'AppointmentController@index')->middleware('module:appointments')->name('dashboard-appointment');
Route::get('/dashboard/vacancy', 'VacancyController@index')->middleware('module:recruitment')->name('dashboard-vacancy');
Route::get('/dashboard/testimonial', 'TestimonialController@index')->middleware('module:marketing')->name('dashboard-testimonial');
Route::get('/dashboard/document/url-link', 'UrlLinkController@index')->middleware('module:documents')->name('dashboard-document-url-link');
Route::get('/dashboard/document/file', 'DocumentFileController@index')->middleware('module:documents')->name('dashboard-document-file');
Route::get('/dashboard/educ/institution', 'EducInstitutionController@index')->middleware('module:education')->name('dashboard-educ-institution');
Route::get('/cms/webpage', 'CmsWebpageController@index')->middleware('module:cms')->name('dashboard-cms-webpage');
Route::get('/cms/post', 'CmsPostController@index')->middleware('module:cms')->name('dashboard-cms-post');
Route::get('/cms/navMenu', 'CmsNavMenuController@index')->middleware('module:cms')->name('dashboard-cms-nav-menu');
Route::get('/cms/theme', 'CmsThemeController@index')->middleware('module:cms')->name('dashboard-cms-theme');
Route::get('/cms/gallery', 'CmsGalleryController@index')->middleware('module:cms')->name('dashboard-cms-gallery');
Route::get('/dashboard/calendar/calendar', 'CalendarController@index')->middleware('module:collaboration')->name('dashboard-calendar');
Route::get('/dashboard/vat', 'VatController@index')->middleware('module:legacy_finance')->name('dashboard-vat');
Route::get('/dashboard/quick-contacts', 'BgcController@quickContacts')->middleware('module:events')->name('dashboard-quick-contacts');
Route::get('/dashboard/sponsors', 'BgcController@sponsors')->middleware('module:events')->name('dashboard-sponsors');

Route::get('/dashboard/document/file/display/{id}', 'WebsiteController@pdfDisplayFile')->whereNumber('id')->middleware(['auth','verified','isAdmin'])->middleware('module:documents')->name('dashboard-document-file-pdf-display');
Route::get('/dashboard/calendar/calendar-group', 'CalendarGroupController@index')->middleware('module:collaboration')->name('dashboard-calendar-group');
Route::get('/dashboard/print/saleInvoice/{id}', 'PrintController@printSaleInvoice')->name('dashboard-print-sale-invoice');
Route::get('/dashboard/print/saleQuotation/{id}', 'PrintController@printSaleQuotation')->name('dashboard-print-sale-quotation');
Route::get('/dashboard/organizing-committee', 'BgcController@organizingCommittee')->middleware('module:events')->name('dashboard-organizing-committee');
Route::get('/dashboard/newsletter-subscription', 'NewsletterSubscriptionController@index')->middleware('module:marketing')->name('dashboard-newsletter-subscription');

/*
 * Website routes: Routes for the website side of this application.
 */

// Storefront is always available. The CMS switch is evaluated at request time.
Route::get('/', 'WebsiteController@landing')->name('website-home');
Route::get('/products', 'WebsiteController@productsLanding')->name('website-products');

Route::get('/user/profile', 'WebsiteController@userProfile')->middleware(['auth', 'verified',])->name('website-user-profile');
Route::get('/product/category/{id}/{name}', 'WebsiteController@productCategoryProductList')->name('website-product-category-product-list');
Route::get('/product/{id}/{name}', 'WebsiteController@productView')->name('website-product-view');
Route::get('/product/search', 'WebsiteController@productSearch')->name('website-product-search');
Route::get('/checkout', 'WebsiteController@checkout')->name('website-checkout');
Route::get('/write-testimonial', 'WebsiteController@writeTestimonial')->middleware('module:marketing')->name('website-write-testimonial');
Route::get('/o/table/{id}/{name}', 'WebsiteController@seatTableView')->middleware('module:catering')->name('website-seat-table-view');
Route::get('/book-appointment/{id}', 'WebsiteController@bookAppointment')->middleware('module:appointments')->name('website-book-appointment');
Route::get('/vacancy/{id}/{name}', 'WebsiteController@vacancyView')->middleware('module:recruitment')->name('website-vacancy-view');
Route::redirect('/user/signup', '/register')->name('website-user-signup');
Route::get('/document/file/display/{id}', 'WebsiteController@pdfDisplayFile')->whereNumber('id')->middleware('module:documents')->name('website-document-file-pdf-display');
// Resolve public CMS permalinks last, never by registering routes from database content.
Route::get('/{permalink}', 'WebsiteController@webpage')->where('permalink', '.*')
    ->fallback()->middleware('module:cms')->name('website-webpage');
