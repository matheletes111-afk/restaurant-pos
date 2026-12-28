<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\Dashboard;
use App\Http\Controllers\Teacher\TeacherController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\TableManageController;
use App\Http\Controllers\RestaurantStaffController;
use App\Http\Controllers\AIChatController;
use App\Http\Controllers\OrderManagementController; 
use App\Http\Controllers\RestaurantAnalyticsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RapidBillController;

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
Route::get('/clear-cache', function() {
    $exitCode = Artisan::call('config:clear');
    $exitCode = Artisan::call('cache:clear');
    echo "clear-cache".$exitCode;
    // return what you want
});

Route::get('forget-password-user',[LoginController::class, 'forgetPassword'])->name('forget.password.portal');
Route::post('forget-password-user/send-forget-password-mail',[LoginController::class, 'forgetPasswordSubmit'])->name('forget.password.portal.forget.password.submit');
Route::get('forget-password-user/verify-email/{id}',[LoginController::class, 'forgetPasswordMailVerify'])->name('forget.password.portal.forget.password.mail.verify');
Route::post('forget-password-user/enter-new-password',[LoginController::class, 'enterNewPassword'])->name('forget.password.portal.forget.password.enter.new.password');


Route::get('/', [App\Http\Controllers\FrontendController::class, 'index'])->name('home');
Route::get('/pricing', [App\Http\Controllers\FrontendController::class, 'pricing'])->name('pricing');
Route::get('/book-demo', [App\Http\Controllers\FrontendController::class, 'bookDemoPage'])->name('book.demo.page');
Route::get('/bar', [App\Http\Controllers\FrontendController::class, 'bar'])->name('bar.landing');
Route::redirect('/bar-landing', '/bar', 301)->name('bar');
Route::get('/eu-us', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'index'])->name('eu_us.home');
Route::get('/eu-us/pricing', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'pricing'])->name('eu_us.pricing');
Route::get('/eu-us/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'bookDemo'])->name('eu_us.book_demo');
Route::post('/eu-us/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'submitDemo'])->name('eu_us.book_demo.submit');
Route::redirect('/eu_us', '/eu-us', 301);

Route::get('/eu', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'index'])->name('eu.home');
Route::get('/eu/pricing', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'pricing'])->name('eu.pricing');
Route::get('/eu/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'bookDemo'])->name('eu.book_demo');
Route::post('/eu/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'submitDemo'])->name('eu.book_demo.submit');

Route::get('/us', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'index'])->name('us.home');
Route::get('/us/pricing', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'pricing'])->name('us.pricing');
Route::get('/us/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'bookDemo'])->name('us.book_demo');
Route::post('/us/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'submitDemo'])->name('us.book_demo.submit');

Route::get('/en', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'index'])->name('en.home');
Route::get('/en/pricing', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'pricing'])->name('en.pricing');
Route::get('/en/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'bookDemo'])->name('en.book_demo');
Route::post('/en/book-demo', [App\Http\Controllers\EuUs\EuUsFrontendController::class, 'submitDemo'])->name('en.book_demo.submit');
Route::get('/0{num}.png', function ($num) {
    $file = base_path("0{$num}.PNG");
    if (!file_exists($file)) {
        $file = base_path("0{$num}.png");
    }
    if (!file_exists($file)) {
        $file = public_path("0{$num}.png");
    }
    if (file_exists($file)) {
        return response()->file($file);
    }
    abort(404);
})->where('num', '[1-3]');
Route::post('/', function (Request $request) {
    if ($request->hasHeader('X-Razorpay-Signature') || $request->has('event')) {
        return app(\App\Http\Controllers\Admin\WebhookController::class)->handle($request);
    }
    return app(\App\Http\Controllers\FrontendController::class)->index();
});
Route::post('/book-demo', [App\Http\Controllers\FrontendController::class, 'bookDemo'])->name('book.demo');
Route::get('/terms-and-conditions', [App\Http\Controllers\FrontendController::class, 'terms'])->name('terms.conditions');
Route::get('/privacy-policy', [App\Http\Controllers\FrontendController::class, 'privacy'])->name('privacy.policy');
Route::get('/about-us', [App\Http\Controllers\FrontendController::class, 'about'])->name('about.us');
Route::get('/sitemap.xml', [App\Http\Controllers\FrontendController::class, 'sitemap'])->name('sitemap');

// Blog
Route::get('/blog', [App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post}', [App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
// Registration routes
Route::get('/register-restaurant', [App\Http\Controllers\FrontendController::class, 'create'])->name('restaurant.register.form');
Route::post('/register-restaurant', [App\Http\Controllers\FrontendController::class, 'store'])->name('restaurant.register');

Auth::routes();

// Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::post('/custom-login',[LoginController::class,'customLogin'])->name('custom.login');
Route::get('logout',[LoginController::class, 'logout'])->name('logout.user');
Route::get('/login/verify', [LoginController::class, 'showVerifyForm'])->name('login.verify');
Route::post('/login/verify', [LoginController::class, 'verifyOtp']);
Route::get('/login/verify/resend', [LoginController::class, 'resendOtp'])->name('login.verify.resend');



// Scan QR link: /customer/order/{table_id}/{restaurant_id}
Route::get('order-customer/{table_id}/{restaurant_id}', [App\Http\Controllers\TempOrderController::class, 'create'])->name('temp.order.create');
Route::post('order/store', [App\Http\Controllers\TempOrderController::class, 'store'])->name('temp.order.store');
Route::get('/order-success/{id}', [App\Http\Controllers\TempOrderController::class, 'success'])->name('order.success');
Route::get('/order-details/{id}', [App\Http\Controllers\TempOrderController::class, 'orderDetails'])->name('order.details');
Route::get('/order-status-check/{id}', [App\Http\Controllers\TempOrderController::class, 'checkStatus'])->name('order.status.check');
Route::post('/order-customer/add-items', [App\Http\Controllers\TempOrderController::class, 'addItemsToActiveOrder'])->name('temp.order.add_items');
Route::post('/order-customer/item/delete/{id}', [App\Http\Controllers\TempOrderController::class, 'deleteActiveOrderItem'])->name('temp.order.delete_item');
Route::post('/order-customer/item/update-qty/{id}', [App\Http\Controllers\TempOrderController::class, 'updateActiveOrderItemQty'])->name('temp.order.update_item_qty');
Route::post('/order-customer/cancel/{id}', [App\Http\Controllers\TempOrderController::class, 'cancelPendingOrder'])->name('temp.order.cancel');
Route::post('/order-customer/call-waiter', [App\Http\Controllers\TempOrderController::class, 'callWaiter'])->name('temp.order.call_waiter');
Route::get('/order-customer/fresh/{table_id}/{restaurant_id}', [App\Http\Controllers\TempOrderController::class, 'startFreshOrder'])->name('temp.order.fresh');

// Public Bill & Invoice Download (Outside Auth for Customer WhatsApp sharing & Direct Download)
Route::get('/bill/invoice/{id}', [App\Http\Controllers\OrderManagementController::class, 'publicInvoice'])->name('order.public.invoice');
Route::get('/bill/download/{id}', [App\Http\Controllers\OrderManagementController::class, 'publicDownloadInvoice'])->name('order.public.download');
Route::get('/public/invoice/{id}', [App\Http\Controllers\OrderManagementController::class, 'publicInvoice']);
Route::get('/public/order/{id}/download', [App\Http\Controllers\OrderManagementController::class, 'publicDownloadInvoice']);

// Public Table Reservation per Restaurant (using restaurant_id_unique)
Route::get('/reserve/{restaurant_id_unique}', [App\Http\Controllers\PublicReservationController::class, 'show'])->name('public.reservation.form');
Route::post('/reserve/{restaurant_id_unique}', [App\Http\Controllers\PublicReservationController::class, 'store'])->name('public.reservation.store');

// QR Order Notifications (Accessible to all authenticated staff & admins)
Route::middleware('auth')->group(function () {
    Route::get('/restaurant/qr-notifications', [App\Http\Controllers\QrNotificationController::class, 'getNotifications'])->name('restaurant.qr.notifications');
    Route::match(['GET', 'POST'], '/restaurant/qr-notifications/mark-read/{id}', [App\Http\Controllers\QrNotificationController::class, 'markRead'])->name('restaurant.qr.notifications.mark-read');
    Route::match(['GET', 'POST'], '/restaurant/qr-notifications/mark-all-read', [App\Http\Controllers\QrNotificationController::class, 'markAllRead'])->name('restaurant.qr.notifications.mark-all-read');
});

// Razorpay Webhook Routes (Public endpoints for Razorpay server-to-server callbacks)
Route::match(['GET', 'POST'], 'razorpay/webhook', [\App\Http\Controllers\Admin\WebhookController::class, 'handle'])->name('razorpay.webhook');
Route::match(['GET', 'POST'], 'admin/razorpay/webhook', [\App\Http\Controllers\Admin\WebhookController::class, 'handle'])->name('admin.razorpay.webhook');
Route::match(['GET', 'POST'], 'stripe/webhook', [\App\Http\Controllers\Admin\StripeWebhookController::class, 'handle'])->name('stripe.webhook');
Route::match(['GET', 'POST'], 'admin/stripe/webhook', [\App\Http\Controllers\Admin\StripeWebhookController::class, 'handle'])->name('admin.stripe.webhook');

Route::group(['middleware' => ['auth', 'menu.permission', 'secure.restro.data']], function () {

 Route::get('/select-plans', [App\Http\Controllers\PlanController::class, 'selectPlan'])->name('select.plan.page');




Route::get('dashboard',[Dashboard::class,'index'])->name('dashboard');

// Endpoint used by the dish dropdown. Implement it in the same controller:
Route::get('/dashboard/dish-monthly/{id}', [Dashboard::class, 'dishMonthly'])
    ->middleware('auth')
    ->name('dashboard.dish.monthly');

Route::prefix('admin')->group(function () {
    // Admin CRM Lead Management
    Route::get('crm/download-sample', [App\Http\Controllers\Admin\AdminCrmController::class, 'downloadSample'])->name('admin.crm.download-sample');
    Route::post('crm/bulk-upload', [App\Http\Controllers\Admin\AdminCrmController::class, 'bulkUpload'])->name('admin.crm.bulk-upload');
    Route::get('crm', [App\Http\Controllers\Admin\AdminCrmController::class, 'index'])->name('admin.crm.index');
    Route::post('crm/store', [App\Http\Controllers\Admin\AdminCrmController::class, 'store'])->name('admin.crm.store');
    Route::post('crm/update-status/{id}', [App\Http\Controllers\Admin\AdminCrmController::class, 'updateStatus'])->name('admin.crm.update-status');
    Route::post('crm/update-followup/{id}', [App\Http\Controllers\Admin\AdminCrmController::class, 'updateFollowup'])->name('admin.crm.update-followup');
    Route::get('crm/{id}', [App\Http\Controllers\Admin\AdminCrmController::class, 'show'])->name('admin.crm.show');
    Route::post('crm/{id}/log-note', [App\Http\Controllers\Admin\AdminCrmController::class, 'logNote'])->name('admin.crm.log-note');
    Route::post('crm/{id}/add-task', [App\Http\Controllers\Admin\AdminCrmController::class, 'addTask'])->name('admin.crm.add-task');
    Route::post('crm/tasks/{taskId}/toggle', [App\Http\Controllers\Admin\AdminCrmController::class, 'toggleTask'])->name('admin.crm.toggle-task');

    // Admin US / EU Leads Management (same CRM Kanban & detail flow)
    Route::get('eu-us-leads/download-sample', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'downloadSample'])->name('admin.eu-us-leads.download-sample');
    Route::post('eu-us-leads/bulk-upload', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'bulkUpload'])->name('admin.eu-us-leads.bulk-upload');
    Route::get('eu-us-leads', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'index'])->name('admin.eu-us-leads.index');
    Route::post('eu-us-leads/store', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'store'])->name('admin.eu-us-leads.store');
    Route::post('eu-us-leads/update-status/{id}', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'updateStatus'])->name('admin.eu-us-leads.update-status');
    Route::post('eu-us-leads/update-followup/{id}', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'updateFollowup'])->name('admin.eu-us-leads.update-followup');
    Route::get('eu-us-leads/{id}', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'show'])->name('admin.eu-us-leads.show');
    Route::post('eu-us-leads/{id}/log-note', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'logNote'])->name('admin.eu-us-leads.log-note');
    Route::post('eu-us-leads/{id}/add-task', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'addTask'])->name('admin.eu-us-leads.add-task');
    Route::post('eu-us-leads/tasks/{taskId}/toggle', [App\Http\Controllers\Admin\AdminEuUsCrmController::class, 'toggleTask'])->name('admin.eu-us-leads.toggle-task');

    // Admin Region Switcher (IND / US / EU) - Session-based
    Route::get('region/switch/{region}', function (string $region) {
        $region = strtoupper($region);
        $user = auth()->user();

        if ($user && $user->role === 'SA' && in_array($region, ['IND', 'US', 'EU'], true)) {
            session(['admin_region' => $region]);
        } else {
            session(['admin_region' => 'IND']);
        }

        return redirect()->back();
    })->where('region', 'IND|US|EU|ind|us|eu')->name('admin.region.switch');

    // Admin Restaurant Email Notifications (Scalable Queue)
    Route::get('notifications', [App\Http\Controllers\Admin\AdminNotificationController::class, 'index'])->name('admin.notifications.index');
    Route::post('notifications/send', [App\Http\Controllers\Admin\AdminNotificationController::class, 'send'])->name('admin.notifications.send');

    // Admin Marketing Notifications Broadcasts
    Route::get('marketing', [App\Http\Controllers\Admin\AdminMarketingController::class, 'index'])->name('admin.marketing.index');
    Route::get('marketing/create', [App\Http\Controllers\Admin\AdminMarketingController::class, 'create'])->name('admin.marketing.create');
    Route::post('marketing/store', [App\Http\Controllers\Admin\AdminMarketingController::class, 'store'])->name('admin.marketing.store');
    Route::get('marketing/{id}', [App\Http\Controllers\Admin\AdminMarketingController::class, 'show'])->name('admin.marketing.show')->where('id', '[0-9]+');
    Route::get('marketing/{id}/status-ajax', [App\Http\Controllers\Admin\AdminMarketingController::class, 'recipientStatusAjax'])->name('admin.marketing.status.ajax')->where('id', '[0-9]+');
    Route::post('marketing/send-test', [App\Http\Controllers\Admin\AdminMarketingController::class, 'sendTest'])->name('admin.marketing.send-test');
    Route::post('marketing/{id}/retry', [App\Http\Controllers\Admin\AdminMarketingController::class, 'retryFailed'])->name('admin.marketing.retry')->where('id', '[0-9]+');
    Route::delete('marketing/{id}', [App\Http\Controllers\Admin\AdminMarketingController::class, 'destroy'])->name('admin.marketing.destroy')->where('id', '[0-9]+');

    // Admin Blog Posts
    Route::get('blog', [App\Http\Controllers\Admin\AdminBlogController::class, 'index'])->name('admin.blog.index');
    Route::get('blog/create', [App\Http\Controllers\Admin\AdminBlogController::class, 'create'])->name('admin.blog.create');
    Route::post('blog/store', [App\Http\Controllers\Admin\AdminBlogController::class, 'store'])->name('admin.blog.store');
    Route::get('blog/{post}/edit', [App\Http\Controllers\Admin\AdminBlogController::class, 'edit'])->name('admin.blog.edit');
    Route::put('blog/{post}', [App\Http\Controllers\Admin\AdminBlogController::class, 'update'])->name('admin.blog.update');
    Route::post('blog/{post}/toggle-publish', [App\Http\Controllers\Admin\AdminBlogController::class, 'togglePublish'])->name('admin.blog.toggle-publish');
    Route::delete('blog/{post}', [App\Http\Controllers\Admin\AdminBlogController::class, 'destroy'])->name('admin.blog.destroy');

Route::get('manage-restaurant', [RestaurantController::class, 'index'])->name('manage.restaurant');
Route::post('manage-restaurant/insert', [RestaurantController::class, 'store'])->name('manage.restaurant.insert');
Route::post('manage-restaurant/update', [RestaurantController::class, 'update'])->name('manage.restaurant.update');
Route::get('manage-restaurant/status/{id}', [RestaurantController::class, 'status'])->name('manage.restaurant.status');
Route::get('manage-restaurant/delete/{id}', [RestaurantController::class, 'delete'])->name('manage.restaurant.delete');
Route::get('subscriptions/invoice/{subscription_id}', [RestaurantController::class, 'downloadInvoice'])->name('admin.subscriptions.invoice');
// Restaurant Custom Plan Assignment Routes
Route::get('manage-restaurant/plans/{id}', [RestaurantController::class, 'showPlans'])->name('manage.restaurant.show.plans');
Route::post('manage-restaurant/save-plans', [RestaurantController::class, 'savePlans'])->name('manage.restaurant.save.plans');

// EU / US Restaurant Master (exact replica of Restaurant Master)
Route::get('eu-us-manage-restaurant', [App\Http\Controllers\EuUsRestaurantController::class, 'index'])->name('eu_us.manage.restaurant');
Route::post('eu-us-manage-restaurant/insert', [App\Http\Controllers\EuUsRestaurantController::class, 'store'])->name('eu_us.manage.restaurant.insert');
Route::post('eu-us-manage-restaurant/update', [App\Http\Controllers\EuUsRestaurantController::class, 'update'])->name('eu_us.manage.restaurant.update');
Route::get('eu-us-manage-restaurant/status/{id}', [App\Http\Controllers\EuUsRestaurantController::class, 'status'])->name('eu_us.manage.restaurant.status');
Route::get('eu-us-manage-restaurant/delete/{id}', [App\Http\Controllers\EuUsRestaurantController::class, 'delete'])->name('eu_us.manage.restaurant.delete');
Route::get('eu-us-manage-restaurant/plans/{id}', [App\Http\Controllers\EuUsRestaurantController::class, 'showPlans'])->name('eu_us.manage.restaurant.show.plans');
Route::post('eu-us-manage-restaurant/save-plans', [App\Http\Controllers\EuUsRestaurantController::class, 'savePlans'])->name('eu_us.manage.restaurant.save.plans');




// manage-menu-category
Route::get('manage-menu-category',[App\Http\Controllers\Category\CategoryController::class,'index'])->name('manage.category');
Route::post('manage-menu-category/insert-category',[App\Http\Controllers\Category\CategoryController::class,'insert'])->name('manage.category.insert');
Route::post('manage-menu-category/update-category',[App\Http\Controllers\Category\CategoryController::class,'update'])->name('manage.category.update');
Route::get('manage-menu-category/delete-category/{id}',[App\Http\Controllers\Category\CategoryController::class,'delete'])->name('manage.category.delete');
Route::post('manage-menu-category/bulk-upload', [App\Http\Controllers\Category\CategoryController::class, 'bulkUploadCategory'])->name('manage.category.bulk.upload');
Route::get('manage-menu-category/bulk-upload-template', [App\Http\Controllers\Category\CategoryController::class, 'downloadCategoryTemplate'])->name('manage.category.template');

Route::get('manage-category/manage-food-items/{id}',[App\Http\Controllers\Category\CategoryController::class,'subCategory'])->name('manage.subcategory.category');
Route::post('manage-category/manage-food-items/insert-sub-category',[App\Http\Controllers\Category\CategoryController::class,'subCategoryinsert'])->name('manage.subcategory.category.insert');
Route::post('manage-category/manage-food-items/update-sub-category',[App\Http\Controllers\Category\CategoryController::class,'subCategoryupdate'])->name('manage.subcategory.category.update');
Route::get('manage-category/manage-food-items/delete-sub-category/{id}',[App\Http\Controllers\Category\CategoryController::class,'subCategorydelete'])->name('manage.subcategory.category.delete');
Route::get('manage-category/manage-food-items/status-sub-category/{id}',[App\Http\Controllers\Category\CategoryController::class,'subCategorystatus'])->name('manage.subcategory.category.status');

Route::post('manage-category/manage-food-items/bulk-upload', [App\Http\Controllers\Category\CategoryController::class, 'bulkUpload'])->name('manage.subcategory.category.bulk.upload');
Route::get('manage-category/bulk-upload-template/{id?}', [App\Http\Controllers\Category\CategoryController::class, 'downloadTemplate'])->name('manage.subcategory.category.template');
Route::post('manage-category/manage-food-items/ai-extract', [App\Http\Controllers\Category\CategoryController::class, 'aiExtractDishes'])->name('manage.subcategory.category.ai.extract');
Route::post('manage-category/manage-food-items/ai-store', [App\Http\Controllers\Category\CategoryController::class, 'aiStoreDishes'])->name('manage.subcategory.category.ai.store');

// Dish Addon Master Routes
Route::get('dish-addons', [App\Http\Controllers\DishAddonController::class, 'index'])->name('addon.index');
Route::post('dish-addons/store', [App\Http\Controllers\DishAddonController::class, 'store'])->name('addon.store');
Route::get('dish-addons/{id}/edit', [App\Http\Controllers\DishAddonController::class, 'edit'])->name('addon.edit');
Route::post('dish-addons/{id}/update', [App\Http\Controllers\DishAddonController::class, 'update'])->name('addon.update');
Route::delete('dish-addons/{id}', [App\Http\Controllers\DishAddonController::class, 'destroy'])->name('addon.destroy');
Route::post('dish-addons/{id}/toggle-status', [App\Http\Controllers\DishAddonController::class, 'toggleStatus'])->name('addon.toggle.status');
Route::get('dish-addons/template/download', [App\Http\Controllers\DishAddonController::class, 'downloadTemplate'])->name('addon.template.download');
Route::post('dish-addons/bulk-upload', [App\Http\Controllers\DishAddonController::class, 'bulkUpload'])->name('addon.bulk.upload');
Route::get('dish-addons/{id}/dishes', [App\Http\Controllers\DishAddonController::class, 'getDishes'])->name('addon.dishes');
Route::post('dish-addons/{id}/map-dishes', [App\Http\Controllers\DishAddonController::class, 'mapDishes'])->name('addon.map.dishes');

// manage-table
Route::get('table-manage', [TableManageController::class, 'index'])->name('table.manage');
Route::post('table-manage/insert', [TableManageController::class, 'store'])->name('table.manage.insert');
Route::post('table-manage/update', [TableManageController::class, 'update'])->name('table.manage.update');
Route::get('table-manage/regenerate-qr/{id}', [TableManageController::class, 'regenerateQr'])->name('table.manage.regenerate.qr');
Route::get('table-manage/regenerate-all', [TableManageController::class, 'regenerateAllQr'])->name('table.manage.regenerate.all');
Route::get('table-manage/status/{id}', [TableManageController::class, 'status'])->name('table.manage.status');
Route::get('table-manage/delete/{id}', [TableManageController::class, 'delete'])->name('table.manage.delete');
Route::get('/restaurant/table/{table_id}/{restaurant_id}', function($table_id,$restaurant_id){
    return "Table ID: $table_id <br> Restaurant ID: $restaurant_id";
});

// Table Category Master (Modal-based CRUD)
Route::get('table-category-manage', [App\Http\Controllers\TableCategoryController::class, 'index'])->name('table.category.manage');
Route::post('table-category-manage/insert', [App\Http\Controllers\TableCategoryController::class, 'store'])->name('table.category.insert');
Route::post('table-category-manage/update', [App\Http\Controllers\TableCategoryController::class, 'update'])->name('table.category.update');
Route::get('table-category-manage/status/{id}', [App\Http\Controllers\TableCategoryController::class, 'status'])->name('table.category.status');
Route::get('table-category-manage/delete/{id}', [App\Http\Controllers\TableCategoryController::class, 'delete'])->name('table.category.delete');

// Bar Management - Category Management (category_type = BAR)
Route::get('bar/manage-category', [App\Http\Controllers\Bar\BarCategoryController::class, 'index'])->name('bar.category.index');
Route::get('admin/bar/manage-category', [App\Http\Controllers\Bar\BarCategoryController::class, 'index']);
Route::post('bar/manage-category/insert-category', [App\Http\Controllers\Bar\BarCategoryController::class, 'insert'])->name('bar.category.insert');
Route::post('admin/bar/manage-category/insert-category', [App\Http\Controllers\Bar\BarCategoryController::class, 'insert']);
Route::post('bar/manage-category/update-category', [App\Http\Controllers\Bar\BarCategoryController::class, 'update'])->name('bar.category.update');
Route::post('admin/bar/manage-category/update-category', [App\Http\Controllers\Bar\BarCategoryController::class, 'update']);
Route::get('bar/manage-category/delete-category/{id}', [App\Http\Controllers\Bar\BarCategoryController::class, 'delete'])->name('bar.category.delete');
Route::get('admin/bar/manage-category/delete-category/{id}', [App\Http\Controllers\Bar\BarCategoryController::class, 'delete']);
Route::post('bar/manage-category/bulk-upload', [App\Http\Controllers\Bar\BarCategoryController::class, 'bulkUploadCategory'])->name('bar.category.bulk.upload');
Route::post('admin/bar/manage-category/bulk-upload', [App\Http\Controllers\Bar\BarCategoryController::class, 'bulkUploadCategory']);
Route::get('bar/manage-category/bulk-upload-template', [App\Http\Controllers\Bar\BarCategoryController::class, 'downloadCategoryTemplate'])->name('bar.category.template');
Route::get('admin/bar/manage-category/bulk-upload-template', [App\Http\Controllers\Bar\BarCategoryController::class, 'downloadCategoryTemplate']);

// Bar Brand Management
Route::get('bar/brands', [App\Http\Controllers\Bar\BarBrandController::class, 'index'])->name('bar.brand.index');
Route::get('admin/bar/brands', [App\Http\Controllers\Bar\BarBrandController::class, 'index']);
Route::post('bar/brands/store', [App\Http\Controllers\Bar\BarBrandController::class, 'store'])->name('bar.brand.store');
Route::post('admin/bar/brands/store', [App\Http\Controllers\Bar\BarBrandController::class, 'store']);
Route::post('bar/brands/update', [App\Http\Controllers\Bar\BarBrandController::class, 'update'])->name('bar.brand.update');
Route::post('admin/bar/brands/update', [App\Http\Controllers\Bar\BarBrandController::class, 'update']);
Route::get('bar/brands/delete/{id}', [App\Http\Controllers\Bar\BarBrandController::class, 'delete'])->name('bar.brand.delete');
Route::get('admin/bar/brands/delete/{id}', [App\Http\Controllers\Bar\BarBrandController::class, 'delete']);
Route::post('bar/brands/bulk-upload', [App\Http\Controllers\Bar\BarBrandController::class, 'bulkUpload'])->name('bar.brand.bulk.upload');
Route::post('admin/bar/brands/bulk-upload', [App\Http\Controllers\Bar\BarBrandController::class, 'bulkUpload']);
Route::get('bar/brands/bulk-upload-template', [App\Http\Controllers\Bar\BarBrandController::class, 'downloadTemplate'])->name('bar.brand.template');
Route::get('admin/bar/brands/bulk-upload-template', [App\Http\Controllers\Bar\BarBrandController::class, 'downloadTemplate']);

// Variation Inner Page & Modal CRUD (Inner page of Bar Item Management)
Route::get('bar/items/{item_id}/variations', [App\Http\Controllers\Bar\BarVariationController::class, 'index'])->name('bar.item.variations');
Route::get('bar/items/{item_id}/variations-data', [App\Http\Controllers\Bar\BarItemController::class, 'getVariations'])->name('bar.item.variations.get');
Route::post('bar/items/variations/store', [App\Http\Controllers\Bar\BarItemController::class, 'storeVariation'])->name('bar.item.variations.store');
Route::match(['get', 'post'], 'bar/items/variations/delete/{id}', [App\Http\Controllers\Bar\BarItemController::class, 'deleteVariation'])->name('bar.item.variations.delete');

// Bar Item Management & CRUD
Route::post('bar/items/bulk-upload', [App\Http\Controllers\Bar\BarItemController::class, 'bulkUpload'])->name('bar.item.bulk.upload');
Route::post('admin/bar/items/bulk-upload', [App\Http\Controllers\Bar\BarItemController::class, 'bulkUpload']);
Route::get('bar/items/bulk-upload-template', [App\Http\Controllers\Bar\BarItemController::class, 'downloadTemplate'])->name('bar.item.template');
Route::get('admin/bar/items/bulk-upload-template', [App\Http\Controllers\Bar\BarItemController::class, 'downloadTemplate']);
Route::post('bar/items/store', [App\Http\Controllers\Bar\BarItemController::class, 'store'])->name('bar.item.store');
Route::post('bar/items/update', [App\Http\Controllers\Bar\BarItemController::class, 'update'])->name('bar.item.update');
Route::match(['get', 'post'], 'bar/items/toggle-status/{id}', [App\Http\Controllers\Bar\BarItemController::class, 'toggleStatus'])->name('bar.item.toggle-status');
Route::match(['get', 'post'], 'admin/bar/items/toggle-status/{id}', [App\Http\Controllers\Bar\BarItemController::class, 'toggleStatus']);
Route::get('bar/items/delete/{id}', [App\Http\Controllers\Bar\BarItemController::class, 'delete'])->name('bar.item.delete');
Route::get('bar/items/{category_id?}', [App\Http\Controllers\Bar\BarItemController::class, 'index'])->where('category_id', '[0-9]+')->name('bar.item.index');
Route::get('admin/bar/items/{category_id?}', [App\Http\Controllers\Bar\BarItemController::class, 'index'])->where('category_id', '[0-9]+');

// Bar Variation Operations (Inner Page Actions)
Route::get('bar/variations/{item_id?}', [App\Http\Controllers\Bar\BarVariationController::class, 'index'])->name('bar.variation.index');
Route::post('bar/variations/store', [App\Http\Controllers\Bar\BarVariationController::class, 'store'])->name('bar.variation.store');
Route::post('bar/variations/update', [App\Http\Controllers\Bar\BarVariationController::class, 'update'])->name('bar.variation.update');
// Bar KOT Counter Routes
Route::get('bar/kot-counter', [App\Http\Controllers\Bar\BarKotController::class, 'index'])->name('bar.kot.index');
Route::get('admin/bar/kot-counter', [App\Http\Controllers\Bar\BarKotController::class, 'index']);
Route::post('bar/kot-counter/update-status', [App\Http\Controllers\Bar\BarKotController::class, 'updateStatus'])->name('bar.kot.status.update');
Route::post('admin/bar/kot-counter/update-status', [App\Http\Controllers\Bar\BarKotController::class, 'updateStatus']);
Route::match(['get', 'post'], 'bar/kot-counter/delete-item/{id?}', [App\Http\Controllers\Bar\BarKotController::class, 'deleteItem'])->name('bar.kot.delete');
Route::match(['get', 'post'], 'admin/bar/kot-counter/delete-item/{id?}', [App\Http\Controllers\Bar\BarKotController::class, 'deleteItem']);
Route::get('bar/kot-counter/refresh', [App\Http\Controllers\Bar\BarKotController::class, 'refreshOrders'])->name('bar.kot.refresh');
Route::get('admin/bar/kot-counter/refresh', [App\Http\Controllers\Bar\BarKotController::class, 'refreshOrders']);



    // Restaurant Analytics Dashboard
    Route::get('/restaurant/analytics/{id?}', [App\Http\Controllers\RestaurantAnalyticsController::class, 'dashboard'])->name('restaurant.analytics');
    Route::post('/restaurant/analytics/filter/{id?}', [App\Http\Controllers\RestaurantAnalyticsController::class, 'filter'])->name('restaurant.analytics.filter');
    
    // Restaurant API endpoints
    Route::get('/api/restaurant/daily-revenue/{id?}', [App\Http\Controllers\RestaurantAnalyticsController::class, 'dailyRevenue'])->name('restaurant.daily.revenue');
    Route::get('/api/restaurant/top-items/{id?}', [App\Http\Controllers\RestaurantAnalyticsController::class, 'topItems'])->name('restaurant.top.items');
    


// order-management
Route::get('/order/print/{order_id}', [App\Http\Controllers\OrderManagementController::class, 'pdfReceipt'])->name('order.print');
Route::get('order-management-dashboard', [App\Http\Controllers\OrderManagementController::class, 'index'])
    ->name('order.management.dashboard');
Route::get('admin/order-management-dashboard', [App\Http\Controllers\OrderManagementController::class, 'index']);

Route::get('order-create/{table_id?}', [App\Http\Controllers\OrderManagementController::class, 'create'])
    ->name('order.create');
Route::get('admin/order-create/{table_id?}', [App\Http\Controllers\OrderManagementController::class, 'create']);

Route::get('order-edit/{order_id}', [App\Http\Controllers\OrderManagementController::class, 'edit'])
    ->name('order.edit');
Route::get('admin/order-edit/{order_id}', [App\Http\Controllers\OrderManagementController::class, 'edit']);

// Rapid Bill One-Page POS Interface
Route::get('rapid-bill', [RapidBillController::class, 'index'])->name('rapid.bill');
Route::get('admin/rapid-bill', [RapidBillController::class, 'index']);
Route::post('rapid-bill/store', [RapidBillController::class, 'store'])->name('rapid.bill.store');
Route::post('admin/rapid-bill/store', [RapidBillController::class, 'store']);
Route::post('rapid-bill/sync-batch', [RapidBillController::class, 'syncBatch'])->name('rapid.bill.sync_batch');
Route::post('admin/rapid-bill/sync-batch', [RapidBillController::class, 'syncBatch']);
Route::get('rapid-bill/ping', [RapidBillController::class, 'ping'])->name('rapid.bill.ping');
Route::get('admin/rapid-bill/ping', [RapidBillController::class, 'ping']);
Route::get('rapid-bill/offline-invoice', [RapidBillController::class, 'offlineInvoice'])->name('rapid.bill.offline_invoice');
Route::get('admin/rapid-bill/offline-invoice', [RapidBillController::class, 'offlineInvoice']);

Route::post('order-save', [App\Http\Controllers\OrderManagementController::class, 'store'])
    ->name('order.save');

    // Invoice Page (iframe & direct)
Route::get('order/{id}/invoice', [OrderManagementController::class, 'invoicePage'])
    ->name('order.invoice');
Route::get('admin/order/{id}/invoice', [OrderManagementController::class, 'invoicePage']);

// PDF Receipt
Route::get('order/{id}/receipt-pdf', [OrderManagementController::class, 'pdfReceipt'])
    ->name('order.receipt.pdf');

// PDF KOT
Route::get('kitchen/kot-pdf/{id}', [OrderManagementController::class, 'kotPdf'])
    ->name('kitchen.kot.pdf');

Route::post('order-update/{order_id}', [App\Http\Controllers\OrderManagementController::class, 'update'])
    ->name('order.update');
Route::get('order/{order}/payment', [App\Http\Controllers\OrderManagementController::class, 'paymentPage'])->name('order.payment');
Route::post('order/{order}/payment', [App\Http\Controllers\OrderManagementController::class, 'submitPayment'])->name('order.payment.submit');
Route::post('order-item-delete/{id}', [App\Http\Controllers\OrderManagementController::class, 'deleteOrderItem'])
    ->name('order.item.delete');

// Make sure these routes exist
Route::get('order/{order_id}/get-payments', [OrderManagementController::class, 'getPayments'])->name('order.get.payments');
Route::get('admin/order/{order_id}/get-payments', [OrderManagementController::class, 'getPayments']);
Route::post('order/{order_id}/add-payment', [OrderManagementController::class, 'addPayment'])->name('order.add.payment');
Route::post('admin/order/{order_id}/add-payment', [OrderManagementController::class, 'addPayment']);
Route::delete('order/delete-payment/{payment_id}', [OrderManagementController::class, 'deletePayment'])->name('order.delete.payment');
Route::delete('admin/order/delete-payment/{payment_id}', [OrderManagementController::class, 'deletePayment']);

// order-report
Route::get('order-report',[App\Http\Controllers\OrderFilterController::class,'index'])->name('order.report');    
Route::get('order-report/details/{order_id}',[App\Http\Controllers\OrderFilterController::class,'orderDetails'])->name('order.report.order.details'); 

// Product Management Routes
Route::get('products/manage', [App\Http\Controllers\ProductController::class, 'index'])->name('products.manage');
Route::post('products/store', [App\Http\Controllers\ProductController::class, 'store'])->name('products.store');
Route::post('products/update', [App\Http\Controllers\ProductController::class, 'update'])->name('products.update');
Route::get('products/delete/{id}', [App\Http\Controllers\ProductController::class, 'delete'])->name('products.delete');

// Excel Import Routes
Route::get('products/import', [App\Http\Controllers\ProductController::class, 'importView'])->name('products.import.view');
Route::post('products/import', [App\Http\Controllers\ProductController::class, 'import'])->name('products.import');

// Export Route (optional)
Route::get('products/export', [App\Http\Controllers\ProductController::class, 'export'])->name('products.export');

// Sample Excel Download Route
Route::get('products/download-sample', [App\Http\Controllers\ProductController::class, 'downloadSample'])->name('products.download-sample');





Route::get('inventory/manage', [App\Http\Controllers\InventoryController::class, 'index'])->name('inventory.manage');
Route::post('inventory/store', [App\Http\Controllers\InventoryController::class, 'store'])->name('inventory.store');
Route::post('inventory/update', [App\Http\Controllers\InventoryController::class, 'update'])->name('inventory.update');
Route::get('inventory/delete/{id}', [App\Http\Controllers\InventoryController::class, 'delete'])->name('inventory.delete');


// manage-role
Route::get('manage-role',[App\Http\Controllers\Role\RoleController::class,'index'])->name('manage.operations.role.management');
Route::post('manage-role/insert-role',[App\Http\Controllers\Role\RoleController::class,'insert'])->name('manage.operations.role.management.insert');
Route::post('manage-role/update-role',[App\Http\Controllers\Role\RoleController::class,'update'])->name('manage.operations.role.management.update');
Route::get('manage-role/delete-role/{id}',[App\Http\Controllers\Role\RoleController::class,'delete'])->name('manage.operations.role.management.delete');

// manage-staff
Route::get('manage-staff',[App\Http\Controllers\Staff\StaffController::class,'index'])->name('manage.operations.staff.management');
Route::post('manage-staff/insert',[App\Http\Controllers\Staff\StaffController::class,'insert'])->name('manage.operations.staff.management.insert');
Route::post('manage-staff/update',[App\Http\Controllers\Staff\StaffController::class,'update'])->name('manage.operations.staff.management.update');
Route::get('manage-staff/delete/{id}',[App\Http\Controllers\Staff\StaffController::class,'delete'])->name('manage.operations.staff.management.delete');

// kitchen-panel
Route::get('kitchen-panel', [App\Http\Controllers\OrderManagementController::class, 'kitchen'])->name('manage.kitchen-panel');
Route::post('update-kitchen-status', [App\Http\Controllers\OrderManagementController::class, 'updateKitchenStatus'])->name('update.kitchen.status');
// Add this route with your other kitchen routes
Route::get('kitchen/orders/refresh', [App\Http\Controllers\OrderManagementController::class, 'refreshOrders'])->name('kitchen.orders.refresh');

// restaurant-staff
Route::prefix('restaurant-staff')->group(function () {

    Route::get('/', [RestaurantStaffController::class, 'index'])
        ->name('restaurant.staff.index');

    Route::post('/insert', [RestaurantStaffController::class, 'insert'])
        ->name('restaurant.staff.insert');

    Route::post('/update', [RestaurantStaffController::class, 'update'])
        ->name('restaurant.staff.update');

    Route::get('/delete/{id}', [RestaurantStaffController::class, 'delete'])
        ->name('restaurant.staff.delete');
    Route::get('/status/{id}', [RestaurantStaffController::class, 'status'])
        ->name('restaurant.staff.status');
    Route::get('/permissions/{id}', [RestaurantStaffController::class, 'permissions'])
        ->name('restaurant.staff.permissions');
    Route::post('/permissions/{id}', [RestaurantStaffController::class, 'updatePermissions'])
        ->name('restaurant.staff.update-permissions');
    Route::get('/operations/{id}', [RestaurantStaffController::class, 'operations'])
        ->name('restaurant.staff.operations');
    Route::get('/salary/{id}', [RestaurantStaffController::class, 'salaryPage'])
        ->name('restaurant.staff.salary');
    Route::get('/leave-policy/{id}', [RestaurantStaffController::class, 'leavePolicyPage'])
        ->name('restaurant.staff.leave-policy');
    Route::get('/documents/{id}', [RestaurantStaffController::class, 'documentsPage'])
        ->name('restaurant.staff.documents');
    Route::get('/calendar/{id}', [RestaurantStaffController::class, 'calendarPage'])
        ->name('restaurant.staff.calendar');
    Route::get('/calendar/{id}/export', [RestaurantStaffController::class, 'exportCalendar'])
        ->name('restaurant.staff.calendar.export');
    Route::get('/salary-data/{id}', [RestaurantStaffController::class, 'getSalary'])
        ->name('restaurant.staff.get-salary');
    Route::post('/salary/save', [RestaurantStaffController::class, 'saveSalary'])
        ->name('restaurant.staff.save-salary');
    Route::post('/leave-policy/save', [RestaurantStaffController::class, 'saveLeavePolicy'])
        ->name('restaurant.staff.save-leave-policy');
    Route::post('/documents/upload', [RestaurantStaffController::class, 'uploadDocument'])
        ->name('restaurant.staff.upload-document');
    Route::get('/documents/{document_id}/download', [RestaurantStaffController::class, 'downloadDocument'])
        ->name('restaurant.staff.download-document');
    Route::get('/documents/{document_id}/delete', [RestaurantStaffController::class, 'deleteDocument'])
        ->name('restaurant.staff.delete-document');
});

// Staff Attendance Management
Route::prefix('attendance')->group(function () {
    Route::get('/', [\App\Http\Controllers\StaffAttendanceController::class, 'index'])
        ->name('restaurant.attendance.index');
    Route::post('/store', [\App\Http\Controllers\StaffAttendanceController::class, 'store'])
        ->name('restaurant.attendance.store');
    Route::post('/update/{attendance_id}', [\App\Http\Controllers\StaffAttendanceController::class, 'update'])
        ->name('restaurant.attendance.update');
    Route::get('/delete/{attendance_id}', [\App\Http\Controllers\StaffAttendanceController::class, 'destroy'])
        ->name('restaurant.attendance.delete');
    Route::get('/export', [\App\Http\Controllers\StaffAttendanceController::class, 'export'])
        ->name('restaurant.attendance.export');
    Route::post('/save-geofence', [\App\Http\Controllers\StaffAttendanceController::class, 'saveGeofence'])
        ->name('restaurant.attendance.save-geofence');
});

// Staff Leave Management
Route::prefix('leave-management')->group(function () {
    Route::get('/', [\App\Http\Controllers\StaffLeaveController::class, 'index'])
        ->name('restaurant.leaves.index');
    Route::post('/store', [\App\Http\Controllers\StaffLeaveController::class, 'store'])
        ->name('restaurant.leaves.store');
    Route::post('/approve/{leave_id}', [\App\Http\Controllers\StaffLeaveController::class, 'approve'])
        ->name('restaurant.leaves.approve');
    Route::post('/reject/{leave_id}', [\App\Http\Controllers\StaffLeaveController::class, 'reject'])
        ->name('restaurant.leaves.reject');
    Route::get('/details/{leave_id}', [\App\Http\Controllers\StaffLeaveController::class, 'details'])
        ->name('restaurant.leaves.details');
    Route::post('/update/{leave_id}', [\App\Http\Controllers\StaffLeaveController::class, 'update'])
        ->name('restaurant.leaves.update');
    Route::post('/cancel/{leave_id}', [\App\Http\Controllers\StaffLeaveController::class, 'cancel'])
        ->name('restaurant.leaves.cancel');
    Route::get('/quota/{user_id}', [\App\Http\Controllers\StaffLeaveController::class, 'getStaffQuota'])
        ->name('restaurant.leaves.quota');
    Route::get('/export', [\App\Http\Controllers\StaffLeaveController::class, 'export'])
        ->name('restaurant.leaves.export');
});

// Staff Extras (Earnings / Deductions / Advances)
Route::prefix('staff-extras')->group(function () {
    Route::get('/', [\App\Http\Controllers\StaffExtraController::class, 'index'])
        ->name('restaurant.staff.extras.index');
    Route::post('/store', [\App\Http\Controllers\StaffExtraController::class, 'store'])
        ->name('restaurant.staff.extras.store');
    Route::get('/show/{id}', [\App\Http\Controllers\StaffExtraController::class, 'show'])
        ->name('restaurant.staff.extras.show');
    Route::post('/update/{id}', [\App\Http\Controllers\StaffExtraController::class, 'update'])
        ->name('restaurant.staff.extras.update');
    Route::delete('/delete/{id}', [\App\Http\Controllers\StaffExtraController::class, 'destroy'])
        ->name('restaurant.staff.extras.destroy');
    Route::get('/export', [\App\Http\Controllers\StaffExtraController::class, 'export'])
        ->name('restaurant.staff.extras.export');
});

// Staff Salary Management & Permanent Payroll
Route::prefix('salary-management')->group(function () {
    Route::get('/', [\App\Http\Controllers\StaffPayrollController::class, 'index'])
        ->name('restaurant.salary.index');
    Route::post('/save-single', [\App\Http\Controllers\StaffPayrollController::class, 'saveSingle'])
        ->name('restaurant.salary.save-single');
    Route::post('/save-batch', [\App\Http\Controllers\StaffPayrollController::class, 'saveBatch'])
        ->name('restaurant.salary.save-batch');
    Route::get('/export', [\App\Http\Controllers\StaffPayrollController::class, 'export'])
        ->name('restaurant.salary.export');
    Route::post('/hourly-payment', [\App\Http\Controllers\StaffPayrollController::class, 'recordHourlyPayment'])
        ->name('restaurant.salary.record-hourly-payment');
    Route::delete('/hourly-payment/{id}', [\App\Http\Controllers\StaffPayrollController::class, 'deleteHourlyPayment'])
        ->name('restaurant.salary.delete-hourly-payment');
    Route::post('/save-hourly-wage', [\App\Http\Controllers\StaffPayrollController::class, 'saveHourlyWage'])
        ->name('restaurant.salary.save-hourly-wage');
});

// Restaurant Outlets / Branches Management
Route::prefix('outlets')->group(function () {
    Route::get('/', [\App\Http\Controllers\RestaurantOutletController::class, 'index'])->name('restaurant.outlets.index');
    Route::post('/store', [\App\Http\Controllers\RestaurantOutletController::class, 'store'])->name('restaurant.outlets.store');
    Route::post('/update/{id}', [\App\Http\Controllers\RestaurantOutletController::class, 'update'])->name('restaurant.outlets.update');
    Route::get('/status/{id}', [\App\Http\Controllers\RestaurantOutletController::class, 'status'])->name('restaurant.outlets.status');
    Route::get('/delete/{id}', [\App\Http\Controllers\RestaurantOutletController::class, 'delete'])->name('restaurant.outlets.delete');
    Route::get('/switch/{id}', [\App\Http\Controllers\RestaurantOutletController::class, 'switchOutlet'])->name('restaurant.outlets.switch');
});

Route::get('/ask-ai', [AIChatController::class, 'index'])->name('ask-ai');
Route::post('/ask-ai/send', [AIChatController::class, 'send'])->name('ask-ai.send');


// temporary-order
// Temporary Orders - Admin
Route::get('/pending-temp-orders', [App\Http\Controllers\TempOrderAdminController::class, 'index'])->name('temp.orders');
Route::get('/pending-temp-orders/{id}', [App\Http\Controllers\TempOrderAdminController::class, 'view'])->name('temp.orders.view');
Route::get('/pending-temp-orders/delete-item/{id}', [App\Http\Controllers\TempOrderAdminController::class, 'deleteItem'])->name('temp.orders.view.delete.item');
Route::get('/temp-order/approve/{id}', [App\Http\Controllers\TempOrderAdminController::class, 'approveOrder'])
    ->name('admin.temporder.approve');
Route::get('admin/temp-order/approve/{id}', [App\Http\Controllers\TempOrderAdminController::class, 'approveOrder']);
Route::match(['get', 'post'], '/temp-order/reject/{id}', [App\Http\Controllers\TempOrderAdminController::class, 'rejectOrder'])
    ->name('admin.temporder.reject');
Route::match(['get', 'post'], 'admin/temp-order/reject/{id}', [App\Http\Controllers\TempOrderAdminController::class, 'rejectOrder']);

// Admin Plan Routes

    Route::get('dashboard', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('users', [\App\Http\Controllers\Admin\AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('users/store', [\App\Http\Controllers\Admin\AdminUserController::class, 'store'])->name('admin.users.store');
    Route::post('users/update', [\App\Http\Controllers\Admin\AdminUserController::class, 'update'])->name('admin.users.update');
    Route::get('users/delete/{id}', [\App\Http\Controllers\Admin\AdminUserController::class, 'delete'])->name('admin.users.delete');

    // Franchise Sponsorship Owner (Role: FSO) Management Routes
    Route::get('franchise-owners', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'index'])->name('admin.fso.index');
    Route::get('admin/franchise-owners', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'index']);
    Route::post('franchise-owners/store', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'store'])->name('admin.fso.store');
    Route::post('franchise-owners/update', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'update'])->name('admin.fso.update');
    Route::get('franchise-owners/delete/{id}', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'delete'])->name('admin.fso.delete');
    Route::post('franchise-owners/toggle-status/{id}', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'toggleStatus'])->name('admin.fso.toggle-status');
    Route::get('franchise-owners/mapping/{userId}', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'getMappings'])->name('admin.fso.mapping.list');
    Route::get('admin/franchise-owners/mapping/{userId}', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'getMappings']);
    Route::post('franchise-owners/mapping/attach', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'attachMapping'])->name('admin.fso.mapping.attach');
    Route::post('admin/franchise-owners/mapping/attach', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'attachMapping']);
    Route::post('franchise-owners/mapping/detach', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'detachMapping'])->name('admin.fso.mapping.detach');
    Route::post('admin/franchise-owners/mapping/detach', [\App\Http\Controllers\Admin\FranchiseOwnerController::class, 'detachMapping']);

    // Franchise Sponsorship Owner Dashboard (Admin prefix alias)
    Route::get('franchise-owners-dashboard', [\App\Http\Controllers\Franchise\FranchiseDashboardController::class, 'index'])
        ->middleware('auth');
    Route::get('franchise-dashboard', [\App\Http\Controllers\Franchise\FranchiseDashboardController::class, 'index'])
        ->middleware('auth');

    Route::post('plans/update-order', [\App\Http\Controllers\PlanController::class, 'updateOrder'])->name('admin.plans.update-order');
    Route::resource('plans', \App\Http\Controllers\PlanController::class);
    Route::get('plans/{id}/history', [\App\Http\Controllers\PlanController::class, 'history'])->name('admin.plans.history');
    Route::post('plans/{id}/toggle-default', [\App\Http\Controllers\PlanController::class, 'toggleDefaultPlan'])->name('admin.plans.toggle-default');
    Route::post('plans/{id}/toggle-status', [\App\Http\Controllers\PlanController::class, 'toggleStatus'])->name('admin.plans.toggle-status');

    Route::post('eu-us-plans/update-order', [\App\Http\Controllers\EuUsPlanController::class, 'updateOrder'])->name('admin.eu-us-plans.update-order');
    Route::resource('eu-us-plans', \App\Http\Controllers\EuUsPlanController::class);
    Route::get('eu-us-plans/{id}/history', [\App\Http\Controllers\EuUsPlanController::class, 'history'])->name('admin.eu-us-plans.history');
    Route::post('eu-us-plans/{id}/toggle-default', [\App\Http\Controllers\EuUsPlanController::class, 'toggleDefaultPlan'])->name('admin.eu-us-plans.toggle-default');
    Route::post('eu-us-plans/{id}/toggle-status', [\App\Http\Controllers\EuUsPlanController::class, 'toggleStatus'])->name('admin.eu-us-plans.toggle-status');


    // Payment History Routes
    
        Route::get('/payment-history', [App\Http\Controllers\PaymentHistoryController::class, 'index'])->name('admin.payment.history');
        Route::get('/eu-us-payment-history', [App\Http\Controllers\PaymentHistoryController::class, 'euUsIndex'])->name('admin.eu-us.payment.history');
        Route::get('/payment-history/{id}', [App\Http\Controllers\PaymentHistoryController::class, 'show'])->name('admin.payment.history.show');
        Route::get('/admin/gst-report', [App\Http\Controllers\Admin\SubscriptionGstReportController::class, 'index'])->name('admin.gst.report');
        Route::get('/admin/gst-report/export', [App\Http\Controllers\Admin\SubscriptionGstReportController::class, 'exportExcel'])->name('admin.gst.report.export');

        // WhatsApp Wallet & Global Per-SMS Rate (Admin)
        Route::get('/admin/whatsapp-wallet', [App\Http\Controllers\Admin\WhatsappWalletAdminController::class, 'index'])->name('admin.whatsapp.wallet.index');
        Route::post('/admin/whatsapp-wallet/rate', [App\Http\Controllers\Admin\WhatsappWalletAdminController::class, 'updateRate'])->name('admin.whatsapp.wallet.rate.update');
        Route::post('/admin/whatsapp-wallet/adjust', [App\Http\Controllers\Admin\WhatsappWalletAdminController::class, 'adjustWallet'])->name('admin.whatsapp.wallet.adjust');
   



    // Session-based Navigation Layout Switcher (V1 Classic Sidebar vs V2 Modern Top Dock)
    Route::get('nav-layout/switch/{layout}', function (string $layout) {
        if (in_array($layout, ['v1', 'v2'], true)) {
            session(['nav_layout' => $layout]);
        }
        return redirect()->back();
    })->where('layout', 'v1|v2')->name('nav.layout.switch');

    // Subscription routes
    Route::get('subscriptions', [\App\Http\Controllers\SubscriptionController::class, 'index'])->name('admin.subscriptions.index');
    Route::get('subscriptions/{id}/details', [\App\Http\Controllers\SubscriptionController::class, 'show'])->name('admin.subscriptions.show')->where('id', '[0-9]+');
    Route::get('subscriptions/{id}', [\App\Http\Controllers\SubscriptionController::class, 'show'])->name('admin.subscriptions.details')->where('id', '[0-9]+');
    Route::get('plans/{plan}/subscribe', [\App\Http\Controllers\SubscriptionController::class, 'create'])->name('admin.subscriptions.create');
    Route::post('plans/{plan}/subscribe', [\App\Http\Controllers\SubscriptionController::class, 'store'])->name('admin.subscriptions.store');
    Route::get('subscriptions/payment', [\App\Http\Controllers\SubscriptionController::class, 'payment'])->name('admin.subscriptions.payment');
    Route::get('subscriptions/stripe/success', [\App\Http\Controllers\SubscriptionController::class, 'stripeSuccess'])->name('admin.subscriptions.stripe.success');
    Route::get('subscriptions/stripe/cancel', [\App\Http\Controllers\SubscriptionController::class, 'stripeCancel'])->name('admin.subscriptions.stripe.cancel');
    Route::post('subscriptions/payment-success', [\App\Http\Controllers\SubscriptionController::class, 'paymentSuccess'])->name('admin.subscriptions.payment.success');
    Route::get('subscriptions/payment-success', [\App\Http\Controllers\SubscriptionController::class, 'paymentSuccess'])->name('admin.subscriptions.payment.success.get');
    Route::post('subscriptions/payment-failed', [\App\Http\Controllers\SubscriptionController::class, 'paymentFailed'])->name('admin.subscriptions.payment.failed');
    Route::get('subscriptions/payment-failed', [\App\Http\Controllers\SubscriptionController::class, 'paymentFailed'])->name('admin.subscriptions.payment.failed.get');
    Route::delete('subscriptions/{id}/cancel', [\App\Http\Controllers\SubscriptionController::class, 'cancel'])->name('admin.subscriptions.cancel');
    Route::post('subscriptions/{id}/toggle-auto-renew', [\App\Http\Controllers\SubscriptionController::class, 'toggleAutoRenew'])->name('admin.subscriptions.toggleAutoRenew');
    Route::get('subscriptions/{id}/change-payment-method', [\App\Http\Controllers\SubscriptionController::class, 'changePaymentMethod'])->name('admin.subscriptions.changePaymentMethod')->where('id', '[0-9]+');
    
    // Restaurant Plans View
    Route::get('restaurant/plans', [App\Http\Controllers\RestaurantPlanController::class, 'showPlans'])->name('restaurant.plans');
    Route::get('new-dashboard', function () {
        return view('restaurant.new_dashboard');
    })->name('restaurant.new_dashboard');
    
    // unit master
    Route::get('manage-units', [App\Http\Controllers\UnitMasterController::class, 'index'])->name('manage.units');
    Route::post('manage-units/insert', [App\Http\Controllers\UnitMasterController::class, 'insert'])->name('manage.units.insert');
    Route::post('manage-units/update', [App\Http\Controllers\UnitMasterController::class, 'update'])->name('manage.units.update');
    Route::get('manage-units/delete/{id}', [App\Http\Controllers\UnitMasterController::class, 'delete'])->name('manage.units.delete');




    Route::get('suppliers', [App\Http\Controllers\SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers/store', [App\Http\Controllers\SupplierController::class, 'store'])->name('suppliers.store');
    Route::post('suppliers/update', [App\Http\Controllers\SupplierController::class, 'update'])->name('suppliers.update');
    Route::get('suppliers/delete/{id}', [App\Http\Controllers\SupplierController::class, 'delete'])->name('suppliers.delete');

    // Supplier Ledger Routes
    Route::get('suppliers/{id}/ledger', [App\Http\Controllers\SupplierLedgerController::class, 'ledger'])->name('suppliers.ledger');
    Route::post('suppliers/deposit/store', [App\Http\Controllers\SupplierLedgerController::class, 'storeDeposit'])->name('suppliers.deposit.store');
    Route::get('suppliers/deposit/delete/{id}', [App\Http\Controllers\SupplierLedgerController::class, 'deleteDeposit'])->name('suppliers.deposit.delete');

    // Export routes
    Route::get('suppliers/{id}/ledger/export', [App\Http\Controllers\SupplierLedgerController::class, 'exportLedger'])->name('suppliers.ledger.export');


    // Purchase Management Routes
    Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('purchases/store', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('purchases/{id}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
    Route::post('purchases/update', [PurchaseController::class, 'update'])->name('purchases.update');
    Route::get('purchases/{id}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('purchases/delete/{id}', [PurchaseController::class, 'delete'])->name('purchases.delete');

    // AJAX Routes
    Route::get('purchases/get-product/{id}', [PurchaseController::class, 'getProduct'])->name('purchases.get-product');
    Route::get('purchases/check-stock/{productId}', [PurchaseController::class, 'checkStock'])->name('purchases.check-stock');

    // Inventory Report
    Route::get('inventory/stock-report', [PurchaseController::class, 'stockReport'])->name('inventory.stock-report');




    // Stock Out Management Routes
    Route::get('stock-outs', [App\Http\Controllers\StockOutController::class, 'index'])->name('stock-outs.index');
    Route::get('stock-outs/create', [App\Http\Controllers\StockOutController::class, 'create'])->name('stock-outs.create');
    Route::post('stock-outs/store', [App\Http\Controllers\StockOutController::class, 'store'])->name('stock-outs.store');
    Route::get('stock-outs/{id}/edit', [App\Http\Controllers\StockOutController::class, 'edit'])->name('stock-outs.edit');
    Route::post('stock-outs/update', [App\Http\Controllers\StockOutController::class, 'update'])->name('stock-outs.update');
    Route::get('stock-outs/{id}', [App\Http\Controllers\StockOutController::class, 'show'])->name('stock-outs.show');
    Route::get('stock-outs/delete/{id}', [App\Http\Controllers\StockOutController::class, 'delete'])->name('stock-outs.delete');

    // AJAX Routes
    Route::get('stock-outs/get-product/{id}', [App\Http\Controllers\StockOutController::class, 'getProduct'])->name('stock-outs.get-product');
    Route::get('stock-outs/check-stock/{productId}', [App\Http\Controllers\StockOutController::class, 'checkStock'])->name('stock-outs.check-stock');

    // Waste Inventory Management Routes
    Route::get('waste-inventory', [App\Http\Controllers\WasteInventoryController::class, 'index'])->name('waste-inventory.index');
    Route::get('waste-inventory/create', [App\Http\Controllers\WasteInventoryController::class, 'create'])->name('waste-inventory.create');
    Route::post('waste-inventory/store', [App\Http\Controllers\WasteInventoryController::class, 'store'])->name('waste-inventory.store');
    Route::get('waste-inventory/delete/{id}', [App\Http\Controllers\WasteInventoryController::class, 'delete'])->name('waste-inventory.delete');
    Route::get('waste-inventory/get-product/{id}', [App\Http\Controllers\WasteInventoryController::class, 'getProduct'])->name('waste-inventory.get-product');
    Route::get('waste-inventory/check-stock/{productId}', [App\Http\Controllers\WasteInventoryController::class, 'checkStock'])->name('waste-inventory.check-stock');
    Route::get('waste-inventory/export-excel', [App\Http\Controllers\WasteInventoryController::class, 'exportExcel'])->name('waste-inventory.export-excel');

    // Live Inventory Route
    Route::get('inventory/live', [App\Http\Controllers\InventoryController::class, 'live'])->name('inventory.live');



    // Master Report Routes (7 Dedicated Pages & Routes)
    Route::prefix('admin/reports/master')->name('admin.reports.master.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MasterReportController::class, 'overview'])->name('index');
        Route::get('/overview', [\App\Http\Controllers\MasterReportController::class, 'overview'])->name('overview');
        Route::get('/orders', [\App\Http\Controllers\MasterReportController::class, 'orders'])->name('orders');
        Route::get('/order-items', [\App\Http\Controllers\MasterReportController::class, 'orderItems'])->name('order-items');
        Route::get('/purchases', [\App\Http\Controllers\MasterReportController::class, 'purchases'])->name('purchases');
        Route::get('/stock', [\App\Http\Controllers\MasterReportController::class, 'stock'])->name('stock');
        Route::get('/expenses', [\App\Http\Controllers\MasterReportController::class, 'expenses'])->name('expenses');
        Route::get('/analytics', [\App\Http\Controllers\MasterReportController::class, 'analytics'])->name('analytics');
        Route::get('/customers', [\App\Http\Controllers\MasterReportController::class, 'customers'])->name('customers');
        Route::get('/customers/export', [\App\Http\Controllers\MasterReportController::class, 'exportCustomers'])->name('customers.export');
    });
    Route::get('/master-report', function() {
        return redirect()->route('admin.reports.master.overview');
    })->name('master.report.index');

    // Reports Routes
    Route::get('report-top-analysis', [App\Http\Controllers\ReportController::class, 'topAnalysisReport'])->name('order.report.top.analysis');
    Route::get('report-order-analysis', [App\Http\Controllers\ReportController::class, 'orderAnalysisReport'])->name('order.report.analysis');
    Route::get('report-order-management', [App\Http\Controllers\ReportController::class, 'orderManagementReport'])->name('order.report.management');
    Route::post('report-order-management/delete', [App\Http\Controllers\ReportController::class, 'deleteOrderWithReason'])->name('order.report.management.delete');
    Route::post('report-order-management/send-otp', [App\Http\Controllers\ReportController::class, 'sendOrderDeleteOtp'])->name('order.report.management.send-otp');
    Route::post('report-order-management/verify-delete', [App\Http\Controllers\ReportController::class, 'verifyAndDeleteOrder'])->name('order.report.management.verify-delete');
    Route::get('item-gst-summary', [App\Http\Controllers\ReportController::class, 'itemGstSummary'])->name('report.item.gst.summary');

    // Sales By Category Food Item Report
    Route::get('report-sales-by-category', [App\Http\Controllers\ReportController::class, 'salesByCategoryReport'])->name('report.sales.by.category');
    Route::get('report-sales-by-category/export', [App\Http\Controllers\ReportController::class, 'exportSalesByCategory'])->name('report.sales.by.category.export');

    // Popular Item Report
    Route::get('report-popular-items', [App\Http\Controllers\ReportController::class, 'popularItemsReport'])->name('report.popular.items');
    Route::get('report-popular-items/export', [App\Http\Controllers\ReportController::class, 'exportPopularItems'])->name('report.popular.items.export');

    // Payment Method Report
    Route::get('report-payment-methods', [App\Http\Controllers\ReportController::class, 'paymentMethodsReport'])->name('report.payment.methods');
    Route::get('report-payment-methods/export', [App\Http\Controllers\ReportController::class, 'exportPaymentMethods'])->name('report.payment.methods.export');

    // New vs Return Customer Analysis Report
    Route::get('report-customer-analysis', [App\Http\Controllers\ReportController::class, 'customerAnalysisReport'])->name('report.customer.analysis');
    Route::get('report-customer-analysis/export', [App\Http\Controllers\ReportController::class, 'exportCustomerAnalysis'])->name('report.customer.analysis.export');

    // Staff Attendance Report
    Route::get('report-staff-attendance', [App\Http\Controllers\ReportController::class, 'staffAttendanceReport'])->name('report.staff.attendance');
    Route::get('report-staff-attendance/export', [App\Http\Controllers\ReportController::class, 'exportStaffAttendance'])->name('report.staff.attendance.export');
    // Expense Management Routes
    Route::prefix('expense')->group(function () {
        Route::get('/', [App\Http\Controllers\ExpenseController::class, 'index'])->name('expense.index');
        Route::post('/', [App\Http\Controllers\ExpenseController::class, 'store'])->name('expense.store');
        Route::put('/{id}', [App\Http\Controllers\ExpenseController::class, 'update'])->name('expense.update');
        Route::delete('/{id}', [App\Http\Controllers\ExpenseController::class, 'destroy'])->name('expense.destroy');
        Route::get('/{id}', [App\Http\Controllers\ExpenseController::class, 'show'])->name('expense.show');
        Route::get('/export', [App\Http\Controllers\ExpenseController::class, 'export'])->name('expense.export');
    });

    // Cash Drawer Management Routes
    Route::prefix('cash-drawer')->group(function () {
        Route::get('/', [App\Http\Controllers\CashDrawerController::class, 'index'])->name('cash.drawer.index');
        Route::post('/opening', [App\Http\Controllers\CashDrawerController::class, 'storeOpening'])->name('cash.drawer.opening');
        Route::post('/cash-in', [App\Http\Controllers\CashDrawerController::class, 'storeCashIn'])->name('cash.drawer.cashin');
        Route::post('/cash-out', [App\Http\Controllers\CashDrawerController::class, 'storeCashOut'])->name('cash.drawer.cashout');
        Route::delete('/{id}', [App\Http\Controllers\CashDrawerController::class, 'destroy'])->name('cash.drawer.destroy');
        Route::get('/export', [App\Http\Controllers\CashDrawerController::class, 'export'])->name('cash.drawer.export');
    });


    Route::prefix('debit-notes')->group(function () {
    Route::get('/', [App\Http\Controllers\DebitNoteController::class, 'index'])->name('debit-notes.index');
    Route::get('/create', [App\Http\Controllers\DebitNoteController::class, 'create'])->name('debit-notes.create');
    Route::post('/store', [App\Http\Controllers\DebitNoteController::class, 'store'])->name('debit-notes.store');
    Route::get('/{id}', [App\Http\Controllers\DebitNoteController::class, 'show'])->name('debit-notes.show');
    Route::delete('/{id}', [App\Http\Controllers\DebitNoteController::class, 'destroy'])->name('debit-notes.destroy');
    
    // AJAX routes
    Route::get('/check-stock/{productId}', [App\Http\Controllers\DebitNoteController::class, 'checkStock'])->name('debit-notes.check-stock');
    Route::get('/get-product/{id}', [App\Http\Controllers\DebitNoteController::class, 'getProduct'])->name('debit-notes.get-product');
});

    Route::get('/menu-availability', [App\Http\Controllers\ReportController::class, 'menuAvailability'])->name('menu.availability');
    Route::post('/menu-availability/toggle', [App\Http\Controllers\ReportController::class, 'toggleAvailability'])->name('menu.availability.toggle');
    Route::post('/menu-discount/update', [App\Http\Controllers\ReportController::class, 'updateDiscount'])->name('menu.discount.update');   

    // Enquiry Management Routes (Restaurant User)
    Route::prefix('enquiry')->name('enquiry.')->group(function () {
        Route::get('/', [App\Http\Controllers\EnquiryController::class, 'index'])->name('index');
        Route::post('/store', [App\Http\Controllers\EnquiryController::class, 'store'])->name('store');
        Route::delete('/delete/{id}', [App\Http\Controllers\EnquiryController::class, 'destroy'])->name('delete');
        Route::get('/show/{id}', [App\Http\Controllers\EnquiryController::class, 'show'])->name('show');
        Route::get('/new-count', [App\Http\Controllers\EnquiryController::class, 'getNewEnquiriesCount'])->name('new.count');
    }); 

    // Admin Enquiry Management Routes
Route::prefix('admin-enquiry')->name('admin.enquiry.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'index'])->name('index');
    Route::get('/show/{id}', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'show'])->name('show');
    Route::post('/reply/{id}', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'reply'])->name('reply');
    Route::delete('/delete/{id}', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'destroy'])->name('delete');
    Route::post('/bulk-action', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'bulkAction'])->name('bulk.action');
    Route::get('/export', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'export'])->name('export');
    Route::get('/stats', [App\Http\Controllers\Admin\AdminEnquiryController::class, 'getStats'])->name('stats');
});


// Restaurant Support Routes
Route::prefix('restaurant-support')->name('restaurant.support.')->group(function () {
    Route::get('/create', [App\Http\Controllers\SupportController::class, 'createTicket'])->name('create');
    Route::post('/store', [App\Http\Controllers\SupportController::class, 'storeTicket'])->name('store');
    Route::get('/tickets', [App\Http\Controllers\SupportController::class, 'restaurantTickets'])->name('tickets');
    Route::get('/ticket/{id}', [App\Http\Controllers\SupportController::class, 'viewTicket'])->name('ticket.view');
    Route::post('/ticket/{id}/comment', [App\Http\Controllers\SupportController::class, 'addComment'])->name('comment.add');
    Route::post('/ticket/{id}/resolve', [App\Http\Controllers\SupportController::class, 'markResolved'])->name('ticket.resolve');
});

// Admin Support Routes
Route::prefix('admin-support')->name('admin.support.')->group(function () {
    Route::get('/tickets', [App\Http\Controllers\SupportController::class, 'adminTickets'])->name('tickets');
    Route::get('/ticket/{id}', [App\Http\Controllers\SupportController::class, 'adminViewTicket'])->name('ticket.view');
    Route::post('/ticket/{id}/comment', [App\Http\Controllers\SupportController::class, 'adminAddComment'])->name('comment.add');
    Route::post('/ticket/{id}/status', [App\Http\Controllers\SupportController::class, 'updateStatus'])->name('status.update');
    Route::post('/ticket/{id}/assign', [App\Http\Controllers\SupportController::class, 'assignTicket'])->name('ticket.assign');
});

// Restaurant Profile Routes
Route::prefix('restaurant/profile')->name('restaurant.profile.')->group(function () {
    Route::get('/', [App\Http\Controllers\RestaurantProfileController::class, 'showProfile'])->name('index');
    Route::post('/update', [App\Http\Controllers\RestaurantProfileController::class, 'updateProfile'])->name('update');
    Route::post('/update-password', [App\Http\Controllers\RestaurantProfileController::class, 'updatePassword'])->name('password.update');
});

// Restaurant WhatsApp Wallet Routes
Route::prefix('whatsapp-wallet')->group(function () {
    Route::get('/', [App\Http\Controllers\WhatsappWalletController::class, 'index'])->name('restaurant.whatsapp.wallet');
    Route::post('/create-order', [App\Http\Controllers\WhatsappWalletController::class, 'createRechargeOrder'])->name('restaurant.whatsapp.wallet.create_order');
    Route::post('/verify-payment', [App\Http\Controllers\WhatsappWalletController::class, 'verifyRecharge'])->name('restaurant.whatsapp.wallet.verify');
});

// Restaurant WhatsApp Campaign Routes
Route::prefix('whatsapp-campaigns')->group(function () {
    Route::get('/', [App\Http\Controllers\WhatsappCampaignController::class, 'index'])->name('restaurant.whatsapp.campaigns.index');
    Route::post('/', [App\Http\Controllers\WhatsappCampaignController::class, 'store'])->name('restaurant.whatsapp.campaigns.store');
    Route::get('/sample-csv', [App\Http\Controllers\WhatsappCampaignController::class, 'downloadSampleCsv'])->name('restaurant.whatsapp.campaigns.sample_csv');
    Route::get('/{campaign}/users', [App\Http\Controllers\WhatsappCampaignController::class, 'users'])->name('restaurant.whatsapp.campaigns.users');
    Route::post('/{campaign}/users', [App\Http\Controllers\WhatsappCampaignController::class, 'storeUser'])->name('restaurant.whatsapp.campaigns.users.store');
    Route::put('/{campaign}/users/{user}', [App\Http\Controllers\WhatsappCampaignController::class, 'updateUser'])->name('restaurant.whatsapp.campaigns.users.update');
    Route::delete('/{campaign}/users/{user}', [App\Http\Controllers\WhatsappCampaignController::class, 'destroyUser'])->name('restaurant.whatsapp.campaigns.users.destroy');
    Route::post('/{campaign}/users/bulk', [App\Http\Controllers\WhatsappCampaignController::class, 'bulkUploadUsers'])->name('restaurant.whatsapp.campaigns.users.bulk');
    Route::get('/{campaign}/import-customers', [App\Http\Controllers\WhatsappCampaignController::class, 'importCustomersPage'])->name('restaurant.whatsapp.campaigns.import_customers');
    Route::post('/{campaign}/import-customers', [App\Http\Controllers\WhatsappCampaignController::class, 'importCustomersStore'])->name('restaurant.whatsapp.campaigns.import_customers.store');
});

// Restaurant Table Reservations
Route::prefix('restaurant-reservations')->group(function () {
    Route::get('/', [App\Http\Controllers\RestaurantReservationController::class, 'index'])->name('restaurant.reservations.index');
    Route::get('/{id}', [App\Http\Controllers\RestaurantReservationController::class, 'show'])->name('restaurant.reservations.show')->where('id', '[0-9]+');
    Route::post('/{id}/update', [App\Http\Controllers\RestaurantReservationController::class, 'update'])->name('restaurant.reservations.update')->where('id', '[0-9]+');
    Route::post('/{id}/allot', [App\Http\Controllers\RestaurantReservationController::class, 'allot'])->name('restaurant.reservations.allot')->where('id', '[0-9]+');
    Route::delete('/{id}', [App\Http\Controllers\RestaurantReservationController::class, 'destroy'])->name('restaurant.reservations.destroy')->where('id', '[0-9]+');
});

});

// Root aliases for Bar Item Management (supports both /bar/items/... and /admin/bar/items/...)
Route::post('bar/items/store', [App\Http\Controllers\Bar\BarItemController::class, 'store']);
Route::post('bar/items/update', [App\Http\Controllers\Bar\BarItemController::class, 'update']);
Route::get('bar/items/delete/{id}', [App\Http\Controllers\Bar\BarItemController::class, 'delete']);
Route::match(['get', 'post'], 'bar/items/toggle-status/{id}', [App\Http\Controllers\Bar\BarItemController::class, 'toggleStatus']);

});

// Root Aliases for Expense and Cash Drawer
Route::get('/expense', function() {
    return redirect()->route('expense.index');
});
Route::get('/cash-drawer', function() {
    return redirect()->route('cash.drawer.index');
});

// Root Aliases for Staff Extras (supports direct /staff-extras/... requests)
Route::prefix('staff-extras')->middleware(['auth', 'menu.permission', 'secure.restro.data'])->group(function () {
    Route::get('/', [\App\Http\Controllers\StaffExtraController::class, 'index']);
    Route::post('/store', [\App\Http\Controllers\StaffExtraController::class, 'store']);
    Route::get('/show/{id}', [\App\Http\Controllers\StaffExtraController::class, 'show']);
    Route::post('/update/{id}', [\App\Http\Controllers\StaffExtraController::class, 'update']);
    Route::delete('/delete/{id}', [\App\Http\Controllers\StaffExtraController::class, 'destroy']);
    Route::get('/export', [\App\Http\Controllers\StaffExtraController::class, 'export']);
});

// Root Aliases for Staff Salary Management (supports direct /salary-management/... requests)
Route::prefix('salary-management')->middleware(['auth', 'menu.permission', 'secure.restro.data'])->group(function () {
    Route::get('/', [\App\Http\Controllers\StaffPayrollController::class, 'index']);
    Route::post('/save-single', [\App\Http\Controllers\StaffPayrollController::class, 'saveSingle']);
    Route::post('/save-batch', [\App\Http\Controllers\StaffPayrollController::class, 'saveBatch']);
    Route::get('/export', [\App\Http\Controllers\StaffPayrollController::class, 'export']);
    Route::post('/hourly-payment', [\App\Http\Controllers\StaffPayrollController::class, 'recordHourlyPayment']);
    Route::delete('/hourly-payment/{id}', [\App\Http\Controllers\StaffPayrollController::class, 'deleteHourlyPayment']);
    Route::post('/save-hourly-wage', [\App\Http\Controllers\StaffPayrollController::class, 'saveHourlyWage']);
});

// Franchise Sponsorship Owner Dashboard (Root route)
Route::get('/franchise-owners-dashboard', [\App\Http\Controllers\Franchise\FranchiseDashboardController::class, 'index'])
    ->name('franchise.dashboard')
    ->middleware('auth');
Route::get('/franchise-dashboard', [\App\Http\Controllers\Franchise\FranchiseDashboardController::class, 'index'])
    ->middleware('auth');

// Franchise Performance Tracking Routes (Dedicated separate pages)
Route::prefix('franchise/performance')->name('franchise.performance.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'index'])->name('index');
    Route::get('/parent/{parentId}', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'branches'])->name('parent');

    // Dedicated Master Report Pages for Performance Tracking
    Route::get('/report/{restaurantId}', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportOverview'])->name('report');
    Route::get('/report/{restaurantId}', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportDashboard'])->name('report');
    Route::prefix('report/{restaurantId}')->name('report.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportDashboard'])->name('dashboard');
        Route::get('/overview', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportOverview'])->name('overview');
        Route::get('/orders', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportOrders'])->name('orders');
        Route::get('/order-items', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportOrderItems'])->name('order-items');
        Route::get('/purchases', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportPurchases'])->name('purchases');
        Route::get('/stock', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportStock'])->name('stock');
        Route::get('/expenses', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportExpenses'])->name('expenses');
        Route::get('/analytics', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportAnalytics'])->name('analytics');
        Route::get('/customers', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'reportCustomers'])->name('customers');
        Route::get('/customers/export', [\App\Http\Controllers\Franchise\FranchisePerformanceController::class, 'exportCustomers'])->name('customers.export');
    });
});
Route::get('/franchise-performance', function() {
    return redirect()->route('franchise.performance.index');
})->middleware('auth');

// Restaurant Customer List Routes (Root routes)
Route::prefix('customers')->name('restaurant.customers.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\Restaurant\CustomerController::class, 'index'])->name('index');
    Route::get('/export', [\App\Http\Controllers\Restaurant\CustomerController::class, 'export'])->name('export');
});
Route::get('/customer-list', function() {
    return redirect()->route('restaurant.customers.index');
})->name('restaurant.customer-list')->middleware('auth');
Route::get('/admin/customers', function() {
    return redirect()->route('restaurant.customers.index');
})->middleware('auth');

// User HRM (Staff Self-Service Portal)
Route::prefix('user-hrm')->name('user.hrm.')->middleware('auth')->group(function () {
    Route::get('/', [\App\Http\Controllers\UserHrmController::class, 'index'])->name('index');
    Route::get('/attendance/export', [\App\Http\Controllers\UserHrmController::class, 'exportAttendance'])->name('attendance.export');
    Route::get('/salary/slip/{id}', [\App\Http\Controllers\UserHrmController::class, 'getSalarySlipData'])->name('salary.slip');
    Route::get('/salary/slip/{id}/print', [\App\Http\Controllers\UserHrmController::class, 'printSalarySlip'])->name('salary.slip.print');
    Route::post('/leaves/apply', [\App\Http\Controllers\UserHrmController::class, 'applyLeave'])->name('leaves.apply');
    Route::post('/attendance/clock-in', [\App\Http\Controllers\UserHrmController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [\App\Http\Controllers\UserHrmController::class, 'clockOut'])->name('attendance.clock-out');
});

Route::get('/admin/user-hrm', function() {
    return redirect()->route('user.hrm.index');
})->middleware('auth');

Route::middleware(['auth'])->group(function () {
    Route::post('/device-token/store', [App\Http\Controllers\DeviceTokenController::class, 'store'])->name('device.token.store');
    Route::post('/device-token/remove', [App\Http\Controllers\DeviceTokenController::class, 'destroy'])->name('device.token.remove');
});


