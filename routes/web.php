<?php

use App\Http\Controllers\AdminGrowAdController;
use App\Http\Controllers\BirthdayGreetingController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\ContestController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrowAdController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RecruitmentEventPaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SellingKitController;
use App\Http\Controllers\SubscriberLandingPageController;
use App\Http\Controllers\SubscriberRecruitmentPageController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/heart-service', function () {
    return view('services.heart');
})->name('heart-service');

Route::get('/cody-services', function () {
    return view('services.cody');
})->name('cody-services');

Route::get('/support', function () {
    return view('support');
})->name('support');

Route::get('/subscription-sales', function () {
    return view('subscription-public', [
        'monthlyPrice' => config('subscription.monthly_price'),
        'durations' => config('subscription.durations'),
    ]);
})->name('subscriptions.public');

Route::post('/payments/midtrans/notification', [MidtransWebhookController::class, 'handle'])
    ->name('payments.midtrans.notification');

Route::get('/produk/air-purifier', function () {
    return view('products-public.air-purifier');
})->name('public.products.air-purifier');

Route::get('/produk/air-purifier-squarebig-ap-2425h', function () {
    return view('products-public.air-purifier-squarebig-ap-2425h');
})->name('public.products.air-purifier-squarebig');

Route::get('/produk/water-purifier', function () {
    return view('products-public.water-purifier');
})->name('public.products.water-purifier');

Route::get('/produk/outdoor/outdoor-filter-poe-23a', function () {
    return view('products-public.outdoor-filter-poe-23a');
})->name('public.products.outdoor');

Route::get('/about-coway/{page}', function (string $page) {
    $aboutPages = config('coway_public.about_pages', []);

    abort_unless(array_key_exists($page, $aboutPages), 404);

    return view('about-coway.show', [
        'page' => $aboutPages[$page],
        'aboutPages' => array_values($aboutPages),
    ]);
})->name('about-coway.show');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'active'])
    ->name('dashboard');

Route::get('/dashboard/installations/{salesOrder}', [DashboardController::class, 'showInstallation'])
    ->middleware(['auth', 'verified', 'active'])
    ->name('dashboard.installations.show');

/**
 * Authenticated routes
 */
Route::middleware('auth', 'active')->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::middleware('role:Admin|Head Admin|Health Planner|Health Manager')->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    });
    Route::middleware('role:Admin|Head Admin')->group(function () {
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    });

    Route::middleware('role:Health Planner|Health Manager|Sales Manager')->group(function () {
        Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('/subscription/payment-finish', [SubscriptionController::class, 'finishPayment'])
            ->name('subscriptions.payment-finish');
        Route::post('/subscription/checkout', [SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::post('/subscription/{subscription}/sync-payment', [SubscriptionController::class, 'syncPayment'])
            ->name('subscriptions.sync-payment');
    });

    Route::middleware('role:Admin|Head Admin')->group(function () {
        Route::prefix('admin/grow-ads')->name('admin.grow-ads.')->group(function () {
            Route::get('/', [AdminGrowAdController::class, 'index'])->name('index');
            Route::get('/contents', [AdminGrowAdController::class, 'contents'])->name('contents');
            Route::get('/contents/create', [AdminGrowAdController::class, 'createContent'])->name('contents.create');
            Route::post('/contents', [AdminGrowAdController::class, 'storeContent'])->name('contents.store');
            Route::get('/contents/{content}/edit', [AdminGrowAdController::class, 'editContent'])->name('contents.edit');
            Route::put('/contents/{content}', [AdminGrowAdController::class, 'updateContent'])->name('contents.update');
            Route::get('/{campaign}', [AdminGrowAdController::class, 'show'])->name('show');
            Route::put('/{campaign}', [AdminGrowAdController::class, 'update'])->name('update');
            Route::patch('/{campaign}/leads/{lead}', [AdminGrowAdController::class, 'updateLead'])->name('leads.update');
        });
        Route::get('/admin/subscriptions', [SubscriptionController::class, 'adminIndex'])->name('admin.subscriptions.index');
        Route::patch('/admin/subscriptions/{subscription}/approve', [SubscriptionController::class, 'approve'])->name('admin.subscriptions.approve');
        Route::patch('/admin/subscriptions/{subscription}/reject', [SubscriptionController::class, 'reject'])->name('admin.subscriptions.reject');
        Route::get('/admin/selling-kit', [SellingKitController::class, 'manage'])->name('admin.selling-kit.index');
        Route::post('/admin/selling-kit', [SellingKitController::class, 'store'])->name('admin.selling-kit.store');
        Route::get('/admin/selling-kit/{document}/view', [SellingKitController::class, 'show'])->name('admin.selling-kit.show');
        Route::get('/admin/selling-kit/{document}/download', [SellingKitController::class, 'download'])->name('admin.selling-kit.download');
    });

    Route::middleware('subscriber')->group(function () {
        Route::middleware('role:Health Planner|Health Manager')->prefix('grow-ads')->name('grow-ads.')->group(function () {
            Route::get('/', [GrowAdController::class, 'index'])->name('index');
            Route::post('/activate', [GrowAdController::class, 'activate'])->name('activate');
            Route::get('/create', [GrowAdController::class, 'create'])->name('create');
            Route::post('/select', [GrowAdController::class, 'select'])->name('select');
            Route::get('/payment-finish', [GrowAdController::class, 'finishPayment'])->name('payment-finish');
            Route::get('/{campaign}/budget', [GrowAdController::class, 'budget'])->name('budget');
            Route::post('/{campaign}/checkout', [GrowAdController::class, 'checkout'])->name('checkout');
            Route::post('/{campaign}/sync-payment', [GrowAdController::class, 'syncPayment'])->name('sync-payment');
            Route::get('/{campaign}', [GrowAdController::class, 'show'])->name('show');
        });
        Route::middleware('role:Health Planner|Health Manager')->prefix('birthday-greetings')->name('birthday-greetings.')->group(function () {
            Route::get('/', [BirthdayGreetingController::class, 'index'])->name('index');
            Route::post('/activate', [BirthdayGreetingController::class, 'activate'])->name('activate');
            Route::put('/recipients', [BirthdayGreetingController::class, 'update'])->name('update');
            Route::post('/deactivate', [BirthdayGreetingController::class, 'deactivate'])->name('deactivate');
        });
        Route::get('/selling-kit', [SellingKitController::class, 'index'])->name('selling-kit.index');
        Route::get('/selling-kit/category/{category}', [SellingKitController::class, 'category'])->name('selling-kit.category');
        Route::get('/selling-kit/{document}', [SellingKitController::class, 'show'])->name('selling-kit.show');
        Route::get('/selling-kit/{document}/download', [SellingKitController::class, 'download'])->name('selling-kit.download');
    });

    Route::get('/landing-page-produk', [SubscriberLandingPageController::class, 'index'])
        ->middleware('subscriber')
        ->name('subscriber-landing.index');

    Route::get('/landing-page-rekrutmen', [SubscriberRecruitmentPageController::class, 'index'])
        ->middleware('subscriber')
        ->name('subscriber-recruitment.index');

    Route::get('/landing-page-rekrutmen/pendaftar', [SubscriberRecruitmentPageController::class, 'leads'])
        ->middleware('subscriber')
        ->name('subscriber-recruitment.leads');

    Route::post('/landing-page-rekrutmen/pendaftar/{lead}/link-pembayaran', [SubscriberRecruitmentPageController::class, 'preparePaymentLink'])
        ->whereNumber('lead')->middleware(['subscriber', 'throttle:20,1'])
        ->name('subscriber-recruitment.payment-link');

    // Profile (semua role): redirect ke halaman detail user yang login
    Route::get('/profile', function (\Illuminate\Http\Request $request) {
        return redirect()->route('users.show', $request->user()->id);
    })->name('profile');

    // Admin-only: manajemen user (kecuali show karena sudah di atas)
    Route::middleware('role:Admin|Head Admin')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{user}/transfer-health-planners', [UserController::class, 'transferHealthPlanners'])
            ->name('users.transfer-health-planners');

        Route::resource('users', UserController::class)
            ->only(['destroy']);

        Route::get('/users/referrers/search', [UserController::class, 'searchReferrers'])
            ->name('users.referrers.search');
        Route::get('/users/primary-accounts/search', [UserController::class, 'searchPrimaryAccounts'])
            ->name('users.primary-accounts.search');

        Route::get('/customers/{customer}/documents/{document}', [CustomerController::class, 'document'])->name('customers.document');

        // Sales Order
        Route::get('/sales-orders/create', [SalesOrderController::class, 'create'])->name('sales-orders.create');
        Route::post('/sales-orders', [SalesOrderController::class, 'store'])->name('sales-orders.store');
        Route::get('/sales-orders/{salesOrder}/edit', [SalesOrderController::class, 'edit'])->name('sales-orders.edit');
        Route::put('/sales-orders/{salesOrder}', [SalesOrderController::class, 'update'])->name('sales-orders.update');
        Route::get('/sales-orders/health-managers/search', [SalesOrderController::class, 'searchHealthManagers'])
            ->name('sales-orders.health-managers.search');

        Route::get('/sales-orders/health-planners/search', [SalesOrderController::class, 'searchHealthPlanners'])
            ->name('sales-orders.health-planners.search');
        Route::get('/sales-orders/health-planners/list', [SalesOrderController::class, 'listHealthPlanners'])
            ->name('sales-orders.health-planners.list');
    });

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('role:Admin|Head Admin|Health Manager')
        ->name('users.index');

    Route::middleware('role:Admin|Head Admin')->group(function () {
        Route::get('/users/bulk-upload', [UserController::class, 'bulkUploadForm'])->name('users.bulk.form');
        Route::get('/users/bulk-upload/template', [UserController::class, 'bulkUploadTemplate'])->name('users.bulk.template');
        Route::post('/users/bulk-upload', [UserController::class, 'bulkUploadStore'])->name('users.bulk.store');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/users/search-referrers', [UserController::class, 'searchReferrers'])
            ->name('users.search-referrers');
    });

    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

    // Bulk-upload Produk
    Route::middleware(['auth', 'active', 'role:Admin|Head Admin'])->group(function () {
        Route::get('/products/bulk-upload', [\App\Http\Controllers\ProductController::class, 'bulkUploadForm'])
            ->name('products.bulk.form');
        Route::get('/products/bulk-upload/template', [\App\Http\Controllers\ProductController::class, 'bulkUploadTemplate'])
            ->name('products.bulk.template');
        Route::post('/products/bulk-upload', [\App\Http\Controllers\ProductController::class, 'bulkUploadStore'])
            ->name('products.bulk.store');
    });

    // Products
    Route::resource('products', ProductController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update']);

    // Sales Orders
    Route::get('/sales-orders', [SalesOrderController::class, 'index'])->name('sales-orders.index');
    Route::middleware('role:Head Admin|Admin|Health Manager')->group(function () {
        Route::get('/sales-orders/export', [SalesOrderController::class, 'export'])
            ->name('sales-orders.export');
        Route::get('/sales-orders/export-pdf', [SalesOrderController::class, 'exportPdf'])
            ->name('sales-orders.export-pdf');
    });
    Route::get('/sales-orders/{salesOrder}', [SalesOrderController::class, 'show'])->name('sales-orders.show');

    // Autocomplete / Search
    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::get('/sales-orders/sales-users/search', [SalesOrderController::class, 'searchSalesUsers'])
        ->name('sales-orders.sales-users.search');

    // Performances
    Route::get('/performance', [PerformanceController::class, 'index'])
        ->name('performance.index'); // ✅ konsisten

    Route::get('/performance/recap', [PerformanceController::class, 'recap'])
        ->middleware('role:Health Manager|Sales Manager|Head Admin')
        ->name('performance.recap');

    Route::post('/performance/cutoff', [PerformanceController::class, 'updateCutoff'])
        ->middleware('role:Head Admin') // ✅ hanya Head Admin
        ->name('performance.cutoff.update');

    Route::get('/performance/team/{user}', [PerformanceController::class, 'teamDetail'])
        ->name('performance.team-detail');

    Route::get('/performance/export', [PerformanceController::class, 'export'])
        ->name('performance.export');

    Route::get('/performance/export-new-format', [PerformanceController::class, 'exportNewFormat'])
        ->name('performance.export-new-format');

    Route::get('/performance/export-pdf', [PerformanceController::class, 'exportPdf'])
        ->name('performance.export-pdf');

    // Reports
    Route::middleware(['auth'])->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');
        Route::get('/reports/hp-status', [ReportController::class, 'hpStatus'])
            ->name('reports.hp-status');
    });

    // LIST
    Route::middleware('can:viewAny,App\Models\Contest')->group(function () {
        Route::get('/contests', [ContestController::class, 'index'])->name('contests.index');
    });

    // CREATE (harus sebelum {contest})
    Route::middleware('can:create,App\Models\Contest')->group(function () {
        Route::get('/contests/create', [ContestController::class, 'create'])->name('contests.create');
        Route::post('/contests', [ContestController::class, 'store'])->name('contests.store');
    });

    // SHOW (taruh setelah create)
    Route::middleware('can:viewAny,App\Models\Contest')->group(function () {
        Route::get('/contests/{contest}', [ContestController::class, 'show'])->name('contests.show');
    });

    // EDIT/UPDATE/DELETE (setelah show juga aman)
    Route::middleware('can:update,contest')->group(function () {
        Route::get('/contests/{contest}/edit', [ContestController::class, 'edit'])->name('contests.edit');
        Route::put('/contests/{contest}', [ContestController::class, 'update'])->name('contests.update');
        Route::delete('/contests/{contest}', [ContestController::class, 'destroy'])->name('contests.destroy');
    });

    Route::post('/contests/{contest}/publish', [ContestController::class, 'publish'])
        ->name('contests.publish');
    Route::post('/contests/{contest}/unpublish', [ContestController::class, 'unpublish'])
        ->name('contests.unpublish');

    // Bundles Product
    Route::get('/bundles', [BundleController::class, 'index'])->name('bundles.index');
    Route::get('/bundles/create', [BundleController::class, 'create'])->name('bundles.create');
    Route::post('/bundles', [BundleController::class, 'store'])->name('bundles.store');

    Route::get('/bundles/{bundle}', [BundleController::class, 'show'])->name('bundles.show');
    Route::get('/bundles/{bundle}/edit', [BundleController::class, 'edit'])->name('bundles.edit');
    Route::put('/bundles/{bundle}', [BundleController::class, 'update'])->name('bundles.update');
});

require __DIR__.'/auth.php';

Route::get('/rekrutmen/{slug}', [SubscriberRecruitmentPageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('subscriber-recruitment.show');
Route::post('/rekrutmen/{slug}', [SubscriberRecruitmentPageController::class, 'submit'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:10,1')
    ->name('subscriber-recruitment.submit');
Route::post('/rekrutmen/{slug}/klik-form', [SubscriberRecruitmentPageController::class, 'trackFormClick'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:90,1,grow-ads-cta')
    ->name('subscriber-recruitment.form-click');
Route::prefix('/rekrutmen/{slug}/pembayaran/{checkout}')
    ->where(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'checkout' => '[0-9a-f-]{36}'])
    ->name('subscriber-recruitment.payment.')
    ->group(function () {
        Route::get('/', [RecruitmentEventPaymentController::class, 'show'])->name('show');
        Route::post('/', [RecruitmentEventPaymentController::class, 'pay'])->middleware('throttle:10,1')->name('pay');
        Route::get('/status', [RecruitmentEventPaymentController::class, 'refresh'])->middleware('throttle:10,1')->name('return');
        Route::get('/tanya-admin', [RecruitmentEventPaymentController::class, 'contactAdmin'])->name('contact-admin');
    });
Route::get('/rekrutmen/{slug}/terima-kasih/{checkout?}', [RecruitmentEventPaymentController::class, 'thankYou'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->whereUuid('checkout')
    ->name('subscriber-recruitment.thank-you');

// Harus menjadi route terakhir agar slug member tidak mengambil route aplikasi.
Route::get('/{slug}', [SubscriberLandingPageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('subscriber-landing.show');
