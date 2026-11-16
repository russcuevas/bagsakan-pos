<?php

use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminExpenseController;
use App\Http\Controllers\Admin\AdminInventoryController;
use App\Http\Controllers\Admin\AdminPricingController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminPurchaseController;
use App\Http\Controllers\Admin\AdminPurchaseRequestController;
use App\Http\Controllers\Admin\AdminQuotationController;
use App\Http\Controllers\Admin\AdminReceivableController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSpoilageController;
use App\Http\Controllers\Admin\AdminSupplierController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminWarehouseController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Cashier\CashierPOSController;
use App\Http\Controllers\Cashier\CashierSalesHistoryController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\TransactionHistoryController;
use App\Http\Controllers\Staff\StaffDashboardController;
use App\Http\Controllers\Staff\StaffInventoryController;
use App\Http\Controllers\Staff\StaffProductController;
use App\Http\Controllers\Staff\StaffPurchaseController;
use App\Http\Controllers\Staff\StaffPurchaseRequestController;
use App\Http\Controllers\Staff\StaffReceivingController;
use App\Http\Controllers\Staff\StaffSpoilageController;
use App\Http\Controllers\Staff\StaffSupplierController;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isAdmin()) return redirect()->route('admin.dashboard');
        if ($user->isPurchasing()) return redirect()->route('staff.dashboard');
        if ($user->isCashier()) return redirect()->route('cashier.pos');
    }
    return redirect()->route('login');
});

// Authentication & Profile Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update')->middleware('auth');

// Password Reset Routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// Shared PO Print & General Authenticated Operations
Route::middleware(['auth'])->group(function () {
    Route::get('/purchases/{purchase}/print', [AdminPurchaseController::class, 'print'])->name('purchases.print.shared');

    // Deliveries Module & Customer Dispatch
    Route::get('/deliveries', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('deliveries.show');
    Route::get('/deliveries/{delivery}/print', [DeliveryController::class, 'print'])->name('deliveries.print');
    Route::post('/deliveries/{delivery}/dispatch', [DeliveryController::class, 'dispatchDelivery'])->name('deliveries.dispatch');
    Route::post('/deliveries/{delivery}/deliver', [DeliveryController::class, 'markDelivered'])->name('deliveries.deliver');
    Route::post('/deliveries/{delivery}/customer-payment', [DeliveryController::class, 'processCustomerPayment'])->name('deliveries.customer-payment');

    // Master Transaction History Report (Per Supplier, Customer, Item)
    Route::get('/reports/transactions', [TransactionHistoryController::class, 'index'])->name('reports.transactions');
});

// Quotations Management (Strictly restricted to Purchasing and Admin only)
Route::middleware(['auth', 'role:admin,purchasing'])->group(function () {
    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
    Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
    Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
    Route::delete('/quotations/{quotation}/items/{item}', [QuotationController::class, 'removeItem'])->name('quotations.items.destroy');
    Route::post('/quotations/{quotation}/generate-pr', [QuotationController::class, 'generatePR'])->name('quotations.generate-pr');
    Route::post('/quotations/{quotation}/items/{item}/generate-pr', [QuotationController::class, 'generatePR'])->name('quotations.items.generate-pr');
    Route::post('/quotations/{quotation}/approve', [QuotationController::class, 'approve'])->name('quotations.approve');
    Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
    Route::put('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.status');
    Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('quotations.convert');
    Route::post('/quotations/{quotation}/return', [AdminQuotationController::class, 'returnForRevision'])->name('quotations.return.shared');
    Route::delete('/quotations/{quotation}', [QuotationController::class, 'destroy'])->name('quotations.destroy');
});

/*
|--------------------------------------------------------------------------
| Admin Routes (Full System Control & Financial Visibility)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Products Masterfile
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [AdminProductController::class, 'show'])->name('products.show');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{product}/units', [AdminProductController::class, 'storeUnit'])->name('products.units.store');
    Route::delete('/products/units/{unit}', [AdminProductController::class, 'destroyUnit'])->name('products.units.destroy');

    // Product Categories (Add, Edit, Delete)
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Pricing & SRP History
    Route::get('/pricing', [AdminPricingController::class, 'index'])->name('pricing.index');
    Route::post('/pricing/update', [AdminPricingController::class, 'updatePrice'])->name('pricing.update');

    // Multiple Warehouses & Transfers
    Route::get('/warehouses', [AdminWarehouseController::class, 'index'])->name('warehouses.index');
    Route::post('/warehouses', [AdminWarehouseController::class, 'store'])->name('warehouses.store');
    Route::put('/warehouses/{warehouse}', [AdminWarehouseController::class, 'update'])->name('warehouses.update');
    Route::post('/warehouses/transfer', [AdminWarehouseController::class, 'transferStock'])->name('warehouses.transfer');

    // Quotations Module
    Route::get('/quotations', [AdminQuotationController::class, 'index'])->name('quotations.index');
    Route::post('/quotations', [AdminQuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{quotation}', [AdminQuotationController::class, 'show'])->name('quotations.show');
    Route::put('/quotations/{quotation}', [AdminQuotationController::class, 'update'])->name('quotations.update');
    Route::delete('/quotations/{quotation}/items/{item}', [AdminQuotationController::class, 'removeItem'])->name('quotations.items.destroy');
    Route::post('/quotations/{quotation}/generate-pr', [AdminQuotationController::class, 'generatePR'])->name('quotations.generate-pr');
    Route::post('/quotations/{quotation}/items/{item}/generate-pr', [AdminQuotationController::class, 'generatePR'])->name('quotations.items.generate-pr');
    Route::post('/quotations/{quotation}/approve', [AdminQuotationController::class, 'approve'])->name('quotations.approve');
    Route::post('/quotations/{quotation}/reject', [AdminQuotationController::class, 'reject'])->name('quotations.reject');
    Route::put('/quotations/{quotation}/status', [AdminQuotationController::class, 'updateStatus'])->name('quotations.status');
    Route::post('/quotations/{quotation}/convert', [AdminQuotationController::class, 'convertToSale'])->name('quotations.convert');
    Route::post('/quotations/{quotation}/return', [AdminQuotationController::class, 'returnForRevision'])->name('quotations.return');
    Route::delete('/quotations/{quotation}', [AdminQuotationController::class, 'destroy'])->name('quotations.destroy');

    // Purchase Requests (PR Approval & Multi-Supplier PO Splitting)
    Route::get('/purchase-requests', [AdminPurchaseRequestController::class, 'index'])->name('purchase-requests.index');
    Route::post('/purchase-requests', [AdminPurchaseRequestController::class, 'store'])->name('purchase-requests.store');
    Route::get('/purchase-requests/{purchaseRequest}', [AdminPurchaseRequestController::class, 'show'])->name('purchase-requests.show');
    Route::put('/purchase-requests/{purchaseRequest}', [AdminPurchaseRequestController::class, 'update'])->name('purchase-requests.update');
    Route::post('/purchase-requests/{purchaseRequest}/review', [AdminPurchaseRequestController::class, 'review'])->name('purchase-requests.review');
    Route::post('/purchase-requests/{purchaseRequest}/convert-to-pos', [AdminPurchaseRequestController::class, 'convertToPOs'])->name('purchase-requests.convert-to-pos');

    // Suppliers & AP
    Route::get('/suppliers', [AdminSupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [AdminSupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/{supplier}', [AdminSupplierController::class, 'show'])->name('suppliers.show');
    Route::put('/suppliers/{supplier}', [AdminSupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [AdminSupplierController::class, 'destroy'])->name('suppliers.destroy');
    Route::post('/suppliers/{supplier}/payment', [AdminSupplierController::class, 'recordPayment'])->name('suppliers.payment');

    // Customers & Credit Terms
    Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [AdminCustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
    Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');

    // Purchases & Orders
    Route::get('/purchases', [AdminPurchaseController::class, 'index'])->name('purchases.index');
    Route::post('/purchases', [AdminPurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [AdminPurchaseController::class, 'show'])->name('purchases.show');
    Route::put('/purchases/{purchase}', [AdminPurchaseController::class, 'update'])->name('purchases.update');
    Route::get('/purchases/{purchase}/print', [AdminPurchaseController::class, 'print'])->name('purchases.print');
    Route::post('/purchases/{purchase}/receive', [AdminPurchaseController::class, 'receive'])->name('purchases.receive');
    Route::get('/purchases/{purchase}/receiving-history', [AdminPurchaseController::class, 'receivingHistory'])->name('purchases.receiving-history');

    // Inventory & Adjustments
    Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/adjust', [AdminInventoryController::class, 'adjustStock'])->name('inventory.adjust');

    // Spoilage & Wastage Approvals
    Route::get('/spoilage', [AdminSpoilageController::class, 'index'])->name('spoilage.index');
    Route::post('/spoilage', [AdminSpoilageController::class, 'store'])->name('spoilage.store');
    Route::put('/spoilage/{spoilage}', [AdminSpoilageController::class, 'update'])->name('spoilage.update');
    Route::post('/spoilage/{spoilage}/approve', [AdminSpoilageController::class, 'approve'])->name('spoilage.approve');
    Route::post('/spoilage/{spoilage}/reject', [AdminSpoilageController::class, 'reject'])->name('spoilage.reject');

    // Operating Expenses
    Route::get('/expenses', [AdminExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [AdminExpenseController::class, 'store'])->name('expenses.store');

    // Accounts Receivable & Collections (with Tax / 2307 handling)
    Route::get('/receivables', [AdminReceivableController::class, 'index'])->name('receivables.index');
    Route::post('/receivables/collect', [AdminReceivableController::class, 'recordCollection'])->name('receivables.collect');

    // Financial & Inventory Reports
    Route::get('/reports/sales', [AdminReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/inventory', [AdminReportController::class, 'inventoryValuation'])->name('reports.inventory');
    Route::get('/reports/suppliers', [AdminReportController::class, 'supplierPurchases'])->name('reports.suppliers');
    Route::get('/reports/pnl', [AdminReportController::class, 'profitAndLoss'])->name('reports.pnl');

    // Users Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Audit Trail
    Route::get('/audit', [AdminAuditLogController::class, 'index'])->name('audit.index');
});

/*
|--------------------------------------------------------------------------
| Purchasing & Inventory Staff Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:purchasing,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

    // Quotations Module for Staff/Purchaser
    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');

    // Products Masterfile (Add, Edit, Delete for Purchasing Staff)
    Route::get('/products', [StaffProductController::class, 'index'])->name('products.index');
    Route::post('/products', [StaffProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [StaffProductController::class, 'show'])->name('products.show');
    Route::put('/products/{product}', [StaffProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [StaffProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{product}/units', [StaffProductController::class, 'storeUnit'])->name('products.units.store');
    Route::delete('/products/units/{unit}', [StaffProductController::class, 'destroyUnit'])->name('products.units.destroy');

    // Suppliers Directory (Add, Edit, Delete for Purchasing Staff)
    Route::get('/suppliers', [StaffSupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [StaffSupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/{supplier}', [StaffSupplierController::class, 'show'])->name('suppliers.show');
    Route::put('/suppliers/{supplier}', [StaffSupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [StaffSupplierController::class, 'destroy'])->name('suppliers.destroy');
    Route::post('/suppliers/{supplier}/payment', [StaffSupplierController::class, 'recordPayment'])->name('suppliers.payment');

    // Purchase Requests
    Route::get('/purchase-requests', [StaffPurchaseRequestController::class, 'index'])->name('purchase-requests.index');
    Route::post('/purchase-requests', [StaffPurchaseRequestController::class, 'store'])->name('purchase-requests.store');
    Route::get('/purchase-requests/{purchaseRequest}', [StaffPurchaseRequestController::class, 'show'])->name('purchase-requests.show');
    Route::put('/purchase-requests/{purchaseRequest}', [StaffPurchaseRequestController::class, 'update'])->name('purchase-requests.update');
    Route::post('/purchase-requests/{purchaseRequest}/resubmit', [StaffPurchaseRequestController::class, 'resubmit'])->name('purchase-requests.resubmit');

    // Purchase Orders
    Route::get('/purchases', [StaffPurchaseController::class, 'index'])->name('purchases.index');
    Route::post('/purchases', [StaffPurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [StaffPurchaseController::class, 'show'])->name('purchases.show');
    Route::get('/purchases/{purchase}/print', [StaffPurchaseController::class, 'print'])->name('purchases.print');
    Route::post('/purchases/{purchase}/receive', [StaffPurchaseController::class, 'receive'])->name('purchases.receive');
    Route::get('/purchases/{purchase}/receiving-history', [StaffPurchaseController::class, 'receivingHistory'])->name('purchases.receiving-history');

    // Inbound Receiving
    Route::get('/receiving', [StaffReceivingController::class, 'index'])->name('receiving.index');
    Route::post('/receiving', [StaffReceivingController::class, 'store'])->name('receiving.store');

    // Inventory View
    Route::get('/inventory', [StaffInventoryController::class, 'index'])->name('inventory.index');

    // Spoilage Submissions
    Route::get('/spoilage', [StaffSpoilageController::class, 'index'])->name('spoilage.index');
    Route::post('/spoilage', [StaffSpoilageController::class, 'store'])->name('spoilage.store');
});

/*
|--------------------------------------------------------------------------
| Cashier & POS Terminal Routes (Strict Cost Privacy Enforced)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:cashier,admin'])->prefix('cashier')->name('cashier.')->group(function () {
    Route::get('/pos', [CashierPOSController::class, 'index'])->name('pos');
    Route::get('/pos/products', [CashierPOSController::class, 'searchProducts'])->name('pos.products');
    Route::post('/pos/checkout', [CashierPOSController::class, 'checkout'])->name('pos.checkout');

    Route::get('/sales', [CashierSalesHistoryController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [CashierSalesHistoryController::class, 'show'])->name('sales.show');
    Route::post('/sales/{sale}/void', [CashierSalesHistoryController::class, 'voidSale'])->name('sales.void');
});

