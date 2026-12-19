<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AboutUsController;
use App\Http\Controllers\ContactUsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\MeasurementController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\EcommerceController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\StripePaymentController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ShopSettingController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\SiteSettingController;
use App\Http\Controllers\StaffManagementController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\OnlineBookingController;
use App\Http\Controllers\SecurityBackupController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ShopRegistrationController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\NewsletterSubscriberController;

// ========== PUBLIC ROUTES ==========
// Health probe for uptime monitors / deploy checks (no tenant data).
Route::get('/up', \App\Http\Controllers\HealthController::class)->name('health');
Route::get('/health', \App\Http\Controllers\HealthController::class);

Route::get('/', [HomeController::class, 'index']);

Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/branch/switch/{branch}', [HomeController::class, 'switchBranch'])->name('branch.switch');
Route::get('/about-us', [AboutUsController::class, 'index'])->name('about-us');
Route::get('/contact-us', [ContactUsController::class, 'index'])->name('contact-us');
Route::middleware('guest')->group(function () {
    Route::get('/register-shop', [ShopRegistrationController::class, 'create'])->name('shop.register');
    Route::post('/register-shop', [ShopRegistrationController::class, 'store'])->name('shop.register.store');
});
Route::get('/book-online', [OnlineBookingController::class, 'publicForm'])->name('booking.public')->middleware(['storefront', 'feature:bookings']);
Route::post('/book-online', [OnlineBookingController::class, 'submitPublic'])->name('booking.submit')->middleware(['storefront', 'feature:bookings']);

// ========== E-COMMERCE ROUTES (Customer Side) ==========
// Canonical shop URLs are /shop/{tenantSlug}/...; /ecommerce/... remains as
// the default-shop legacy alias. Both resolve one tenant before any data
// is read, and carts are stored per tenant.
$registerStorefrontRoutes = function () {

    // Home & Shop
    Route::get('/', [EcommerceController::class, 'home'])->name('home');
    Route::get('/shop', [EcommerceController::class, 'shop'])->name('shop');
    Route::get('/design/{slug}', [EcommerceController::class, 'design'])->name('design');


    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/remove/{designId}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
    Route::get('/cart/count', [CartController::class, 'count'])->name('cart.count');

    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::get('/order-success/{order}', [CheckoutController::class, 'success'])->name('order-success');

    // Track Order (phone-verified, rate-limited)
    Route::get('/track-order', [EcommerceController::class, 'trackOrder'])->name('track-order');
    Route::post('/track-order', [EcommerceController::class, 'trackOrder'])->name('track-order.submit')->middleware('throttle:10,1');

     // Subscribe (ADD THIS LINE)
    Route::post('/subscribe', [EcommerceController::class, 'subscribe'])->name('subscribe');

    // Customer Auth (separate guard)
    Route::get('/register', [EcommerceController::class, 'registerForm'])->name('register');
    Route::post('/register', [EcommerceController::class, 'register']);
    Route::get('/login', [EcommerceController::class, 'loginForm'])->name('login');
    Route::post('/login', [EcommerceController::class, 'login']);
    Route::post('/logout', [EcommerceController::class, 'logout'])->name('logout');

    // Customer Account (protected)
    Route::middleware('customer.auth')->group(function () {
        Route::get('/account', [EcommerceController::class, 'account'])->name('account');
        Route::get('/orders', [EcommerceController::class, 'orders'])->name('orders');
        Route::get('/measurements', [EcommerceController::class, 'measurements'])->name('measurements');
        Route::get('/profile', [EcommerceController::class, 'profile'])->name('profile');
        Route::post('/profile/update', [EcommerceController::class, 'updateProfile'])->name('profile.update');
    });

    // Tenant-scoped online booking for this shop.
    Route::get('/book-online', [OnlineBookingController::class, 'publicForm'])->name('booking.public')->middleware('feature:bookings');
    Route::post('/book-online', [OnlineBookingController::class, 'submitPublic'])->name('booking.submit')->middleware('feature:bookings');
};

Route::prefix('ecommerce')->name('ecommerce.')->middleware(['storefront', 'feature:ecommerce'])->group($registerStorefrontRoutes);
Route::prefix('shop/{tenantSlug}')->name('storefront.')->middleware(['storefront', 'feature:ecommerce'])->group($registerStorefrontRoutes);

// Stripe Payment Routes (Storefront & Admin)
Route::get('/stripe/checkout/{order}', [StripePaymentController::class, 'checkout'])->name('stripe.checkout');
Route::get('/stripe/success/{order}', [StripePaymentController::class, 'success'])->name('stripe.success');
Route::get('/stripe/cancel/{order}', [StripePaymentController::class, 'cancel'])->name('stripe.cancel');
Route::post('/stripe/webhook', [StripePaymentController::class, 'webhook'])->name('stripe.webhook');

// ========== ADMIN ROUTES (Staff Only - Customers Blocked) ==========
Route::middleware(['auth', 'tenant.active', 'branch.access', 'role:master_admin,admin,manager,receptionist,cutting_master,tailor,accountant,cashier'])->group(function () {
    // Profile (also reachable by customer-role web users via the group below)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Global Search (name / phone / Tracking ID -> Customer Page)
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('search.index');
    Route::get('/search/suggest', [GlobalSearchController::class, 'suggest'])->name('search.suggest');

    // Own subscription / plan usage (read-only access remains while locked)
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::get('/subscription/locked', [SubscriptionController::class, 'locked'])->name('subscription.locked');

    // Customers
    Route::middleware('module:customers')->group(function () {
        Route::resource('customers', CustomerController::class)->except(['destroy']);
        Route::get('/customers/{customer}/workspace', [CustomerController::class, 'workspace'])->name('customers.workspace');
        Route::get('/customers/{customer}/ledger', [CustomerController::class, 'ledger'])->name('customers.ledger');
        Route::get('/customers/{customer}/measurements-json', [CustomerController::class, 'measurementsJson'])->name('customers.measurements.json');
    });
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
        ->middleware('role:master_admin,admin,manager')->name('customers.destroy');

    // Designs
    Route::middleware('module:designs')->group(function () {
        Route::resource('designs', DesignController::class)->except(['store', 'update', 'destroy']);
    });
    Route::middleware('role:master_admin,admin,manager')->group(function () {
        Route::post('/designs', [DesignController::class, 'store'])->name('designs.store');
        Route::put('/designs/{design}', [DesignController::class, 'update'])->name('designs.update');
        Route::patch('/designs/{design}', [DesignController::class, 'update']);
        Route::delete('/designs/{design}', [DesignController::class, 'destroy'])->name('designs.destroy');
    });

    // Measurements
    Route::middleware('module:measurements')->group(function () {
        Route::resource('measurements', MeasurementController::class)->except(['destroy']);
        Route::get('/measurements/{measurement}/print', [MeasurementController::class, 'printSlip'])->name('measurements.print');
    });
    Route::delete('/measurements/{measurement}', [MeasurementController::class, 'destroy'])
        ->middleware('role:master_admin,admin,manager')->name('measurements.destroy');

    // Main Tracking (A to F Workflow Views)
    Route::middleware('module:tracking')->group(function () {
        Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
        Route::post('/tracking/{order}/assign', [TrackingController::class, 'assignStage'])->name('tracking.assign');
    });

    // Orders
    Route::middleware('module:orders')->group(function () {
        Route::resource('orders', OrderController::class)->except(['destroy']);
        Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    });
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])
        ->middleware('role:master_admin,admin,manager')->name('orders.destroy');

    // Payments (financial module; deletes are admin-only)
    Route::middleware('module:payments')->group(function () {
        Route::resource('payments', PaymentController::class)->except(['update', 'destroy']);
        Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    });
    Route::middleware('role:master_admin,admin,accountant')->group(function () {
        Route::put('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
        Route::patch('/payments/{payment}', [PaymentController::class, 'update']);
    });
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])
        ->middleware('role:master_admin,admin')->name('payments.destroy');

    // Staff Attendance & Payouts
    Route::middleware(['module:staff','feature:staff'])->group(function () {
        Route::get('/staff', [StaffManagementController::class, 'index'])->name('staff.index');
        Route::get('/staff/payouts', [StaffManagementController::class, 'payouts'])->name('staff.payouts');
    });
    Route::middleware('role:master_admin,admin,manager,receptionist')->group(function () {
        Route::post('/staff/attendance', [StaffManagementController::class, 'markAttendance'])->name('staff.attendance');
    });
    Route::middleware('role:master_admin,admin,manager,accountant')->group(function () {
        Route::post('/staff/payout', [StaffManagementController::class, 'storePayout'])->name('staff.payout');
        Route::post('/staff/payouts/{payout}/mark-paid', [StaffManagementController::class, 'markPayoutPaid'])->name('staff.payouts.mark-paid');
        Route::post('/staff/{user}/commission', [StaffManagementController::class, 'updateCommission'])->name('staff.commission.update');
    });
    Route::get('/staff/payouts/{payout}/slip', [StaffManagementController::class, 'payoutSlip'])
        ->middleware('role:master_admin,admin,manager,accountant')->name('staff.payouts.slip');
    Route::delete('/staff/payouts/{payout}', [StaffManagementController::class, 'destroyPayout'])
        ->middleware('role:master_admin,admin,accountant')->name('staff.payouts.destroy');

    // Inventory & Suppliers
    Route::middleware(['module:inventory','feature:inventory'])->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/suppliers', [InventoryController::class, 'suppliers'])->name('suppliers.index');
    });
    Route::middleware('role:master_admin,admin,manager')->group(function () {
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->name('inventory.items.store');
        Route::put('/inventory/items/{item}', [InventoryController::class, 'updateItem'])->name('inventory.items.update');
        Route::patch('/inventory/items/{item}', [InventoryController::class, 'updateItem']);
        Route::delete('/inventory/items/{item}', [InventoryController::class, 'destroyItem'])->name('inventory.items.destroy');
        Route::post('/inventory/items/{item}/adjust', [InventoryController::class, 'adjustStock'])->name('inventory.adjust');
        Route::post('/inventory/suppliers', [InventoryController::class, 'storeSupplier'])->name('inventory.suppliers.store');
        Route::post('/inventory/suppliers/{supplier}/pay', [InventoryController::class, 'paySupplier'])->name('inventory.suppliers.pay');
    });
    Route::delete('/inventory/supplier-payments/{payment}', [InventoryController::class, 'deleteSupplierPayment'])
        ->middleware('role:master_admin,admin,accountant')->name('inventory.supplier-payments.destroy');

    // Expenses & Daily Cash Closing
    Route::middleware(['module:expenses','feature:expenses'])->group(function () {
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/cash-closing', [ExpenseController::class, 'cashClosing'])->name('cash-closing.index');
    });
    Route::middleware('role:master_admin,admin,manager,accountant')->group(function () {
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/cash-closing', [ExpenseController::class, 'storeCashClosing'])->name('expenses.cash-closing');
    });
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])
        ->middleware('role:master_admin,admin,accountant')->name('expenses.destroy');

    // Online Bookings Approval Queue & Notification Logs
    Route::middleware(['module:bookings','feature:bookings'])->group(function () {
        Route::get('/bookings', [OnlineBookingController::class, 'index'])->name('bookings.index');
        Route::get('/notifications', [OnlineBookingController::class, 'notifications'])->name('notifications.index');
    });
    Route::middleware('role:master_admin,admin,manager,receptionist')->group(function () {
        Route::post('/bookings/{booking}/confirm', [OnlineBookingController::class, 'confirm'])->name('bookings.confirm');
        Route::post('/bookings/{booking}/approve', [OnlineBookingController::class, 'approveAndConvert'])->name('bookings.approve');
        Route::post('/bookings/{booking}/reject', [OnlineBookingController::class, 'reject'])->name('bookings.reject');
        Route::post('/notifications/send/{order}', [OnlineBookingController::class, 'logOrderNotification'])->name('notifications.send');
        Route::post('/notifications/{log}/mark-sent', [OnlineBookingController::class, 'markNotificationSent'])->name('notifications.mark-sent');
    });

    // Invoice Printing
    Route::middleware('module:invoices')->group(function () {
        Route::get('/invoices/a4/{order}', [InvoiceController::class, 'printA4'])->name('invoices.a4');
        Route::get('/invoices/thermal/{order}', [InvoiceController::class, 'printThermal'])->name('invoices.thermal');
        Route::get('/invoices/pdf/{order}', [InvoiceController::class, 'downloadPDF'])->name('invoices.pdf');
    });

    // Reports
    Route::middleware('module:reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/payments', [ReportController::class, 'payments'])->name('reports.payments');
        Route::get('/reports/outstanding', [ReportController::class, 'outstanding'])->name('reports.outstanding');
        Route::middleware('feature:reports_advanced')->group(function () {
            Route::get('/reports/customers', [ReportController::class, 'customers'])->name('reports.customers');
            Route::get('/reports/staff', [ReportController::class, 'staff'])->name('reports.staff');
            Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
            Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
            Route::get('/reports/payments/export', [ReportController::class, 'exportPayments'])->name('reports.payments.export');
            Route::get('/reports/outstanding/export', [ReportController::class, 'exportOutstanding'])->name('reports.outstanding.export');
            Route::get('/reports/staff/export', [ReportController::class, 'exportStaff'])->name('reports.staff.export');
            Route::get('/reports/inventory/export', [ReportController::class, 'exportInventory'])->name('reports.inventory.export');
        });
    });

    // Newsletter subscribers collected from this shop's storefront
    Route::middleware('role:master_admin,admin,manager')->group(function () {
        Route::get('/subscribers', [NewsletterSubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('/subscribers/export', [NewsletterSubscriberController::class, 'export'])->name('subscribers.export');
        Route::delete('/subscribers/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])->name('subscribers.destroy');
    });

    // Activity Log (admins see their own tenant; master admin sees all)
    Route::get('/activity', [ActivityLogController::class, 'index'])
        ->middleware('role:master_admin,admin')->name('activity.index');

    // Multi-Tenant Master Admin Control (/admin/*)
    Route::middleware('role:master_admin')->group(function () {
        Route::get('/admin/dashboard', [TenantController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/admin/tenants', [TenantController::class, 'index'])->name('admin.tenants.index');
        Route::post('/admin/tenants', [TenantController::class, 'store'])->name('admin.tenants.store');
        Route::post('/admin/tenants/{tenant}/limit', [TenantController::class, 'updateMode'])->name('admin.tenants.limit');
        Route::post('/admin/tenants/{tenant}/toggle', [TenantController::class, 'toggleStatus'])->name('admin.tenants.toggle');
        Route::post('/admin/tenants/{tenant}/renew', [TenantController::class, 'renew'])->name('admin.tenants.renew');
        Route::post('/admin/tenants/{tenant}/approve', [TenantController::class, 'approve'])->name('admin.tenants.approve');
        Route::post('/admin/tenants/{tenant}/extend-trial', [TenantController::class, 'extendTrial'])->name('admin.tenants.extend-trial');
        Route::post('/admin/tenants/{tenant}/record-payment', [TenantController::class, 'recordPayment'])->name('admin.tenants.record-payment');
        Route::get('/admin/backup', [TenantController::class, 'backup'])->name('admin.backup');

        Route::get('/admin/settings', [SiteSettingController::class, 'index'])->name('admin.settings.index');
        Route::post('/admin/settings', [SiteSettingController::class, 'update'])->name('admin.settings.update');

        Route::get('/admin/security', [SecurityBackupController::class, 'index'])->name('admin.security.index');
        Route::post('/admin/security/backup', [SecurityBackupController::class, 'createBackup'])->name('admin.security.backup.create');
        Route::get('/admin/security/backup/{filename}', [SecurityBackupController::class, 'downloadBackup'])->name('admin.security.backup.download');
        Route::post('/admin/security/backup/{filename}/restore', [SecurityBackupController::class, 'restoreBackup'])->name('admin.security.backup.restore');
        Route::get('/admin/security/safe-export', [SecurityBackupController::class, 'downloadSafeExport'])->name('admin.security.safe-export');

        // SaaS Plans
        Route::get('/admin/plans', [PlanController::class, 'index'])->name('admin.plans.index');
        Route::post('/admin/plans', [PlanController::class, 'store'])->name('admin.plans.store');
        Route::put('/admin/plans/{plan}', [PlanController::class, 'update'])->name('admin.plans.update');
        Route::patch('/admin/plans/{plan}', [PlanController::class, 'update']);
        Route::delete('/admin/plans/{plan}', [PlanController::class, 'destroy'])->name('admin.plans.destroy');
        Route::post('/admin/tenants/{tenant}/plan', [PlanController::class, 'assign'])->name('admin.tenants.plan');
    });

    // Branches: master admin manages all shops; a shop admin manages
    // only their own branches (tenant scope + forced tenant_id).
    Route::middleware('role:master_admin,admin')->group(function () {
        Route::resource('branches', BranchController::class)->except(['show']);
    });

    // Per-shop storefront settings (tenant admins manage only their own shop)
    Route::middleware('role:master_admin,admin')->group(function () {
        Route::get('/settings/shop', [ShopSettingController::class, 'edit'])->name('settings.shop.edit');
        Route::post('/settings/shop', [ShopSettingController::class, 'update'])->name('settings.shop.update');
    });

    // Users Resource (Master Admin & Admin)
    Route::resource('users', UserController::class)->middleware('role:master_admin,admin');
});

// Profile for any authenticated web user (incl. customer-role accounts).
Route::middleware('auth')->group(function () {
    Route::get('/account/profile', [ProfileController::class, 'edit'])->name('account.profile.edit');
    Route::patch('/account/profile', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::delete('/account/profile', [ProfileController::class, 'destroy'])->name('account.profile.destroy');
});

require __DIR__ . '/auth.php';
