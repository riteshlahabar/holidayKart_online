<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Admin\TransferSpotController;
use App\Http\Controllers\Admin\TransferRouteController;
use App\Http\Controllers\Admin\TransferVehicleController;
use App\Http\Controllers\Admin\TransferVehicleTypeController;
use App\Http\Controllers\Admin\TransferBookingController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\HotelController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\TradingCountryController;
use App\Http\Controllers\Admin\TaxController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\BlogCategoryController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Customer\AuthController as CustomerAuthController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;

// 1. Frontend Public Routes
Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/packages', [FrontendController::class, 'packages'])->name('packages');
Route::get('/packages/custom/build', [App\Http\Controllers\CustomPackageController::class, 'build'])->name('packages.custom.build');
Route::post('/packages/custom/add-to-cart', [App\Http\Controllers\CustomPackageController::class, 'addToCart'])->name('packages.custom.add-to-cart');
Route::get('/packages/{slug}', [FrontendController::class, 'packageDetails'])->name('packages.details');
Route::get('/destinations', [FrontendController::class, 'destinations'])->name('destinations');
Route::get('/destinations/{slug}', [FrontendController::class, 'destinationDetails'])->name('destinations.details');
Route::get('/hotels', [FrontendController::class, 'hotels'])->name('hotels');
Route::get('/hotels/{slug}', [FrontendController::class, 'hotelDetails'])->name('hotels.details');
Route::get('/blog', [FrontendController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [FrontendController::class, 'blogDetails'])->name('blog.details');
Route::get('/contact', [FrontendController::class, 'contact'])->name('contact');
Route::post('/contact', [FrontendController::class, 'submitContact'])->name('contact.submit');
Route::post('/book', [FrontendController::class, 'bookPackage'])->name('book.submit');
Route::get('/booking-success/{id}', [FrontendController::class, 'bookingSuccess'])->name('booking.success');
Route::get('/booking/ticket/{booking_id}/pdf', [FrontendController::class, 'bookingPdf'])->name('booking.pdf');
Route::get('/transfer', [TransferController::class, 'index'])->name('transfer');
Route::get('/transfer/book', [TransferController::class, 'book'])->name('transfer.book');
Route::post('/transfer/book', [TransferController::class, 'store'])->name('transfer.submit');
Route::get('/transfer/success/{ref}', [TransferController::class, 'success'])->name('transfer.success');
Route::get('/transfer/ticket/{booking_ref}/pdf', [TransferController::class, 'transferPdf'])->name('transfer.pdf');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/quote-activity', [CartController::class, 'quoteActivity'])->name('cart.quote-activity');
Route::post('/cart/validate-coupon', [CartController::class, 'validateCoupon'])->name('cart.validate-coupon');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');

// Razorpay payment
Route::prefix('payment/razorpay')->name('payment.razorpay.')->group(function () {
    Route::get('/pay/{uuid}', [\App\Http\Controllers\RazorPayController::class, 'show'])->name('show');
    Route::post('/create-order', [\App\Http\Controllers\RazorPayController::class, 'createOrder'])->name('create-order');
    Route::get('/verify', [\App\Http\Controllers\RazorPayController::class, 'verify'])->name('verify');
    Route::post('/cancel', [\App\Http\Controllers\RazorPayController::class, 'cancel'])->name('cancel');
    Route::get('/success/{uuid}', [\App\Http\Controllers\RazorPayController::class, 'success'])->name('success');
});

// User account (customer login & bookings)
Route::prefix('account')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('user.login');
        Route::post('/login', [CustomerAuthController::class, 'login'])->name('user.login.submit');
        Route::get('/register', [CustomerAuthController::class, 'showRegisterForm'])->name('user.register');
        Route::post('/register', [CustomerAuthController::class, 'register'])->name('user.register.submit');
    });
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('user.logout')->middleware('auth:customer');
    Route::middleware('auth:customer')->group(function () {
        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('user.bookings');
        Route::get('/pay/booking/{bookingId}', [\App\Http\Controllers\RazorPayController::class, 'payBooking'])->name('user.pay.booking');
        Route::get('/pay/transfer/{bookingRef}', [\App\Http\Controllers\RazorPayController::class, 'payTransfer'])->name('user.pay.transfer');
    });
});

// 2. Admin Authentication (Guest)
Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// 3. Admin Protected Routes (Auth + Role checks)
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth']], function () {
    
    // Content Manager Roles & Above (dashboard, destinations, hotels, packages, inquiries, media, blog)
    Route::group(['middleware' => ['role:content_manager,admin,super_admin,staff']], function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
        Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
        Route::post('/change-password', [AuthController::class, 'changePassword'])->name('change-password');

        // Destinations CRUD
        Route::resource('destinations', DestinationController::class)->except(['show'])->middleware('permission:destinations');
        
        // Hotels CRUD
        Route::resource('hotels', HotelController::class)->except(['show'])->middleware('permission:hotels');
        
        // Packages CRUD
        Route::resource('packages', PackageController::class)->except(['show'])->middleware('permission:packages');

        // Activities CRUD (separate from packages)
        Route::resource('activities', ActivityController::class)->except(['show'])->middleware('permission:packages');

        // Trading countries & currencies
        Route::resource('trading-countries', TradingCountryController::class)->except(['show'])->middleware('permission:packages');
        Route::resource('taxes', TaxController::class)->except(['show'])->middleware('permission:packages');
        Route::resource('coupons', CouponController::class)->except(['show'])->middleware('permission:packages');

        // Transfer Module
        Route::middleware('permission:transfer')->group(function () {
            Route::resource('transfer-spots', TransferSpotController::class)->except(['show']);
            Route::resource('transfer-routes', TransferRouteController::class)->except(['show']);
            Route::resource('transfer-vehicle-types', TransferVehicleTypeController::class)->except(['show']);
            Route::patch('transfer-vehicles/{transfer_vehicle}/sort-order', [TransferVehicleController::class, 'updateSortOrder'])
                ->name('transfer-vehicles.sort-order');
            Route::resource('transfer-vehicles', TransferVehicleController::class)->except(['show']);
        });
        
        // Transfer Bookings (requires bookings permission)
        Route::middleware('permission:bookings')->group(function () {
            Route::get('transfer-bookings/{transfer_booking}/air-ticket', [TransferBookingController::class, 'airTicket'])
                ->name('transfer-bookings.air-ticket');
            Route::post('transfer-bookings/{transfer_booking}/resend-whatsapp', [TransferBookingController::class, 'resendWhatsapp'])
                ->name('transfer-bookings.resend-whatsapp');
            Route::resource('transfer-bookings', TransferBookingController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy']);
        });
        
        // Media Manager Panel
        Route::middleware('permission:media')->group(function () {
            Route::get('/media', [MediaController::class, 'index'])->name('media.index');
            Route::post('/media', [MediaController::class, 'store'])->name('media.store');
            Route::delete('/media/{id}', [MediaController::class, 'destroy'])->name('media.destroy');
        });
        
        // Inquiries Management
        Route::middleware('permission:inquiries')->group(function () {
            Route::resource('inquiries', InquiryController::class)->only(['index', 'show', 'update', 'destroy']);
            Route::post('/inquiries/{id}/reply', [InquiryController::class, 'reply'])->name('inquiries.reply');
        });
        
        // Blog Posts CRUD
        Route::middleware('permission:blog')->group(function () {
            Route::resource('blog', BlogPostController::class)->except(['show']);
            Route::get('/blog-categories', [BlogCategoryController::class, 'index'])->name('blog-categories.index');
            Route::post('/blog-categories', [BlogCategoryController::class, 'store'])->name('blog-categories.store');
            Route::put('/blog-categories/{id}', [BlogCategoryController::class, 'update'])->name('blog-categories.update');
            Route::delete('/blog-categories/{id}', [BlogCategoryController::class, 'destroy'])->name('blog-categories.destroy');
        });

        // Bookings & Customer Management
        Route::middleware('permission:customers')->group(function () {
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        });

        Route::middleware('permission:bookings')->group(function () {
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{id}', [BookingController::class, 'show'])->name('bookings.show');
            Route::put('/bookings/{id}', [BookingController::class, 'update'])->name('bookings.update');
            Route::post('/bookings/{id}/send-driver-details', [BookingController::class, 'sendDriverDetails'])->name('bookings.send-driver-details');
            Route::post('/bookings/{id}/send-message', [BookingController::class, 'sendMessage'])->name('bookings.send-message');
            Route::get('/bookings/{id}/document/{type}', [BookingController::class, 'document'])->name('bookings.document');
            Route::get('/bookings-export', [BookingController::class, 'export'])->name('bookings.export');
        });
        
        // Global Settings Panel
        Route::middleware('permission:settings')->group(function () {
            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/whatsapp/test', [SettingController::class, 'testWhatsapp'])->name('settings.whatsapp.test');

            // SMTP Settings Module
            Route::get('/smtp-settings', [\App\Http\Controllers\Admin\SmtpSettingController::class, 'index'])->name('smtp.index');
            Route::post('/smtp-settings', [\App\Http\Controllers\Admin\SmtpSettingController::class, 'update'])->name('smtp.update');
            Route::post('/smtp-settings/test', [\App\Http\Controllers\Admin\SmtpSettingController::class, 'sendTest'])->name('smtp.test');
        });

        // Vendor CRUD
        Route::resource('vendors', \App\Http\Controllers\Admin\VendorController::class)->except(['show'])->middleware('permission:vendors');

        // Reports Panel
        Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports');
    });

    // Admin & Super Admin Only Roles (Staff Management CRUD)
    Route::group(['middleware' => ['role:admin,super_admin']], function () {
        Route::resource('staff', StaffController::class);

        // Database Health — check for missing tables & create them
        Route::get('/system-health', [\App\Http\Controllers\Admin\SystemHealthController::class, 'index'])->name('system-health.index');
        Route::post('/system-health/fix', [\App\Http\Controllers\Admin\SystemHealthController::class, 'fix'])->name('system-health.fix');
    });
});

// 4. XML Sitemap Endpoint
Route::get('/sitemap.xml', function () {
    $packages = \App\Models\TravelPackage::where('status', 'published')->get();
    $destinations = \App\Models\Destination::where('status', 'published')->get();
    $hotels = \App\Models\Hotel::where('status', 'published')->get();
    $posts = \App\Models\BlogPost::where('status', 'published')->get();

    $content = view('frontend.sitemap', compact('packages', 'destinations', 'hotels', 'posts'))->render();
    return response($content, 200)->header('Content-Type', 'text/xml');
})->name('sitemap');

// 5. Shared Hosting cPanel Deployment Utility Route (Maintenance tool)
Route::get('/admin/system/deploy', function (Illuminate\Http\Request $request) {
    if ($request->get('token') !== 'HolidayKartDeploySecretToken2026') {
        abort(403, 'Unauthorized.');
    }
    
    $action = $request->get('action');
    
    switch ($action) {
        case 'migrate':
            \Illuminate\Support\Facades\Artisan::call('migrate --force');
            return "Migration successful:<pre>" . \Illuminate\Support\Facades\Artisan::output() . "</pre>";
        case 'seed':
            \Illuminate\Support\Facades\Artisan::call('db:seed --force');
            return "Seeding successful:<pre>" . \Illuminate\Support\Facades\Artisan::output() . "</pre>";
        case 'clear-cache':
            \Illuminate\Support\Facades\Artisan::call('config:clear');
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            \Illuminate\Support\Facades\Artisan::call('view:clear');
            \Illuminate\Support\Facades\Artisan::call('route:clear');
            return "Caches cleared successfully.";
        case 'check-key':
            return "Current API Key: " . \App\Models\Setting::get('whatsapp_api_key');
        case 'set-key':
            \App\Models\Setting::set('whatsapp_api_key', 'tk_live_45688d7789553224f6bc347b806abc75');
            return "API Key updated to: " . \App\Models\Setting::get('whatsapp_api_key');
        default:
            return "Deploy Route Active. Actions: migrate, seed, clear-cache, check-key, set-key.";
    }
})->name('admin.deploy');

// Vendor Panel Routes
Route::prefix('vendor')->group(function () {
    Route::get('/login', [App\Http\Controllers\Vendor\VendorPanelController::class, 'showLoginForm'])->name('vendor.login');
    Route::post('/login', [App\Http\Controllers\Vendor\VendorPanelController::class, 'login'])->name('vendor.login.submit');
    Route::post('/logout', [App\Http\Controllers\Vendor\VendorPanelController::class, 'logout'])->name('vendor.logout');

    Route::middleware('auth:vendor')->group(function () {
        Route::get('/bookings', [App\Http\Controllers\Vendor\VendorPanelController::class, 'bookings'])->name('vendor.bookings');
        Route::post('/bookings/{booking}/accept', [App\Http\Controllers\Vendor\VendorPanelController::class, 'accept'])->name('vendor.bookings.accept');
        Route::post('/bookings/{booking}/reject', [App\Http\Controllers\Vendor\VendorPanelController::class, 'reject'])->name('vendor.bookings.reject');
        
        Route::post('/bookings/package/{booking}/accept', [App\Http\Controllers\Vendor\VendorPanelController::class, 'acceptPackage'])->name('vendor.bookings.package.accept');
        Route::post('/bookings/package/{booking}/reject', [App\Http\Controllers\Vendor\VendorPanelController::class, 'rejectPackage'])->name('vendor.bookings.package.reject');
    });
});
