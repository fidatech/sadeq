<?php

use App\Http\Controllers\Admin\AccountCategoriesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AccountsController;
use App\Http\Controllers\Admin\AccountSubCategoriesController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CurrenciesController;
use App\Http\Controllers\Admin\EmployeesController;
use App\Http\Controllers\Admin\EmployeeAttendanceController;
use App\Http\Controllers\Admin\ExpenseCategoryController;
use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\MaterialPurchasesController;
use App\Http\Controllers\Admin\MaterialsController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\PermissionsController;
use App\Http\Controllers\Admin\ProjectExpenseController;
use App\Http\Controllers\Admin\ProjectMaterialsController;
use App\Http\Controllers\Admin\ProjectPaymentController;
use App\Http\Controllers\Admin\ProjectsController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\ExpensesController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TransactionsController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    // Recalculate Balances
    Route::get('/recalculate-balances', function () {
        Artisan::call('balances:recalculate');
        return 'Balances recalculated successfully.';
    })->middleware('auth');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard')->middleware('permission.feedback:view dashboard');
    Route::get('/dashboard/transactions', [DashboardController::class, 'transactionChartData']);
    Route::get('/dashboard/profit-chart', [DashboardController::class, 'profitChartData']);

    // Accounts
    Route::get('accounts', [AccountsController::class, 'index'])->name('admin.accounts.index')->middleware('permission.feedback:view customers');
    Route::post('accounts', [AccountsController::class, 'store'])->name('admin.accounts.store')->middleware('permission.feedback:create customers');
    Route::get('accounts/{id}/edit', [AccountsController::class, 'edit'])->name('admin.accounts.edit')->middleware('permission.feedback:update customers');
    Route::put('accounts/{id}', [AccountsController::class, 'update'])->name('admin.accounts.update')->middleware('permission.feedback:update customers');
    Route::get('accounts/{id}', [AccountsController::class, 'show'])->name('admin.accounts.show')->middleware('permission.feedback:view customers');
    Route::get('/accounts/{account}/print', [AccountsController::class, 'print'])->name('admin.accounts.print');
    // Route::get('print-accounts/{id}', [AccountsController::class, 'print'])->name('admin.accounts.print')->middleware('permission.feedback:view customers');
    Route::get('/accounts/{account}/export/pdf', [AccountsController::class, 'exportPdf2'])->name('admin.accounts.export.pdf');
    Route::get('accounts/{account}/export-pdf', [AccountsController::class, 'exportPdf'])->name('admin.accounts.exportPdf');
    Route::get('/accounts/{account}/export/image', [AccountsController::class, 'exportImage'])->name('admin.accounts.export.image');
    Route::get('/accounts/{account}/export/view', [AccountsController::class, 'exportView'])->name('admin.accounts.export.view');
    Route::get('/accounts/{id}/send-whatsapp', [AccountsController::class, 'sendWhatsApp'])->name('admin.accounts.send-whatsapp')->middleware('permission.feedback:view customers');
    Route::post('/accounts/create-user', [AccountsController::class, 'createUserForAccount'])->name('admin.accounts.create-user');
    Route::get('/accounts/{id}/info', [AccountsController::class, 'getAccountInfo'])->name('admin.accounts.info');

    Route::get('show-account-details/{id}', [AccountsController::class, 'showAccount'])->name('admin.accounts.showAccount')->middleware('permission.feedback:view customers');
    Route::get('get-balances/{id}', [AccountsController::class, 'getBalancesByAccount'])->name('admin.accounts.getBalances');
    Route::get('accounts/{id}/transactions/{type}', [AccountsController::class, 'transactionData'])->name('admin.accounts.transactionData');
    Route::get('accounts/{account}/balance/{currency}', [AccountsController::class, 'getCurrencyBalance'])->name('admin.accounts.currencyBalance');
    Route::get('fetch-accounts', [AccountsController::class, 'fetchAccounts'])->name('admin.accounts.fetch-accounts')->middleware('permission.feedback:view customers');
    Route::get('update-accounts-stats', [AccountsController::class, 'updateStats'])->name('admin.accounts.update-stats')->middleware('permission.feedback:update customers');
    Route::get('/account/subcategories/{categoryId}', [AccountsController::class, 'getSubcategories'])->name('admin.accounts.subcategories')->middleware('permission.feedback:view customers');
    Route::get('/account/category-prefix/{id}', [AccountsController::class, 'getCategoryPrefix'])->name('admin.accounts.category-prefix')->middleware('permission.feedback:view customers');
    Route::post('/check-code', [AccountsController::class, 'checkCode'])->name('admin.accounts.checkCode');
    Route::delete('/accounts/{id}', [AccountsController::class, 'destroy'])->name('admin.accounts.destroy')->middleware('permission.feedback:delete customers');
    Route::get('/accounts/{id}/summary/filter', [AccountsController::class, 'filteredSummary'])->name('admin.accounts.summary.filter');

    // =====================
    //  EMPLOYEES
    // =====================
    Route::prefix('employees')->name('admin.employees.')->group(function () {
        Route::get('/', [EmployeesController::class, 'index']);
        Route::get('/data', [EmployeesController::class, 'data']);
        Route::post('/', [EmployeesController::class, 'store']);
        Route::get('/{employee}/edit', [EmployeesController::class, 'edit']);
        Route::put('/{employee}', [EmployeesController::class, 'update']);
        Route::delete('/{employee}', [EmployeesController::class, 'destroy']);
    });

    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/', [EmployeeAttendanceController::class, 'index'])->name('index');
        Route::post('/fetch', [EmployeeAttendanceController::class, 'fetch'])->name('fetch');
        Route::post('/save', [EmployeeAttendanceController::class, 'save'])->name('save');
    });

    Route::prefix('payroll')->name('payroll.')->group(function () {
        Route::get('/',        [PayrollController::class, 'index'])->name('index');
        Route::get('/generate', [PayrollController::class, 'generate'])->name('generate');
        Route::post('/pay',    [PayrollController::class, 'pay'])->name('pay');
        Route::post('/pay-all',    [PayrollController::class, 'payAll'])->name('pay_all');
    });

    Route::prefix('projects')->name('admin.projects.')->group(function () {
        // Project
        Route::get('/', [ProjectsController::class, 'index'])->name('index');
        Route::get('/data', [ProjectsController::class, 'data'])->name('data');
        Route::post('/', [ProjectsController::class, 'store'])->name('store');

        Route::get('/{project}/details', [ProjectsController::class, 'details'])->name('details');
        Route::get('/{project}/financials', [ProjectsController::class, 'financials'])->name('financials');
        Route::post('/{project}/mark-completed', [ProjectsController::class, 'markCompleted'])->name('markCompleted');
        Route::post('/store-client', [ProjectsController::class, 'storeClient'])->name('storeClient');

        // Project Employees
        Route::post('/{project}/employees', [ProjectsController::class, 'assignEmployee'])->name('employees.assign');
        Route::delete('/{project}/employees/{employee}', [ProjectsController::class, 'removeEmployee'])->name('employees.remove');
        Route::post('/{project}/attendance/full-save', [ProjectsController::class, 'saveFullAttendance'])->name('attendance.full-save');

        // Project Expenses
        Route::get('{project}/expenses/data', [ProjectExpenseController::class, 'data'])->name('expenses.data');
        Route::post('{project}/expenses', [ProjectExpenseController::class, 'store'])->name('expenses.store');
        Route::get('expenses/{expense}', [ProjectExpenseController::class, 'show'])->name('expenses.show');
        Route::post('expenses/{expense}', [ProjectExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('expenses/{expense}', [ProjectExpenseController::class, 'destroy'])->name('expenses.destroy');

        // Project Materials
        Route::get('/{project}/materials/data', [ProjectMaterialsController::class, 'data'])->name('materials.data');
        Route::post('/{project}/materials', [ProjectMaterialsController::class, 'store'])->name('materials.store');
        Route::get('/materials/{projectMaterial}', [ProjectMaterialsController::class, 'show'])->name('materials.show');
        Route::post('/materials/{projectMaterial}', [ProjectMaterialsController::class, 'update'])->name('materials.update');
        Route::delete('/materials/{projectMaterial}', [ProjectMaterialsController::class, 'destroy'])->name('materials.destroy');
        Route::get('/materials/info/{material}', [ProjectMaterialsController::class, 'materialInfo'])->name('materials.info');

        // Project Payments
        Route::get('/{project}/payments/data', [ProjectPaymentController::class, 'data'])->name('project-payments.data');
        Route::post('/{project}/payments', [ProjectPaymentController::class, 'store'])->name('project-payments.store');
        Route::get('/project-payments/{payment}', [ProjectPaymentController::class, 'show'])->name('project-payments.show');
        Route::put('/project-payments/{payment}', [ProjectPaymentController::class, 'update'])->name('project-payments.update');
        Route::delete('/project-payments/{payment}', [ProjectPaymentController::class, 'destroy'])->name('project-payments.destroy');

        Route::get('/{project}', [ProjectsController::class, 'show'])->name('show');
        Route::post('/{project}', [ProjectsController::class, 'update'])->name('update');
        Route::delete('/{project}', [ProjectsController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('project-reports')->name('admin.project-reports.')->group(function () {

        // Project Expense Report (All Projects)
        Route::get('/expenses/report', [ProjectExpenseController::class, 'reportIndex'])->name('expenses.report');
        Route::get('/expenses/report/data', [ProjectExpenseController::class, 'reportData'])->name('expenses.report.data');
        Route::get('/expenses/report/summary', [ProjectExpenseController::class, 'reportSummary'])->name('expenses.report.summary');

        Route::get('/materials/report', [ProjectMaterialsController::class, 'reportIndex'])->name('materials.report');
        Route::get('/materials/report/data', [ProjectMaterialsController::class, 'reportData'])->name('materials.report.data');
        Route::get('/materials/report/summary', [ProjectMaterialsController::class, 'reportSummary'])->name('materials.report.summary');

        // Payments Report
        Route::get('/payments/report', [ProjectPaymentController::class, 'reportIndex'])->name('payments.report');
        Route::get('/payments/report/data', [ProjectPaymentController::class, 'reportData'])->name('payments.report.data');
        Route::get('/payments/report/summary', [ProjectPaymentController::class, 'reportSummary'])->name('payments.report.summary');
    });

    // Expenses
    Route::prefix('expenses')->name('admin.expenses.')->group(function () {
        Route::get('/', [ExpensesController::class, 'index'])->name('index');
        Route::get('/data', [ExpensesController::class, 'data'])->name('data');
        Route::post('/', [ExpensesController::class, 'store'])->name('store');
        Route::put('/{expense}', [ExpensesController::class, 'update'])->name('update');
        Route::delete('/{expense}', [ExpensesController::class, 'destroy'])->name('destroy');
    });

    // Materials
    Route::prefix('materials')->name('admin.materials.')->group(function () {
        Route::get('/', [MaterialsController::class, 'index'])->name('index');
        Route::get('/data', [MaterialsController::class, 'data'])->name('data');
        Route::post('/', [MaterialsController::class, 'store'])->name('store');
        Route::get('/{material}', [MaterialsController::class, 'show'])->name('show');
        Route::post('/{material}', [MaterialsController::class, 'update'])->name('update');
        Route::delete('/{material}', [MaterialsController::class, 'destroy'])->name('destroy');
    });

    // Material Purchases
    Route::prefix('material-purchases')->name('admin.material_purchases.')->group(function () {
        Route::get('/', [MaterialPurchasesController::class, 'index'])->name('index');
        Route::get('/data', [MaterialPurchasesController::class, 'data'])->name('data');
        Route::post('/', [MaterialPurchasesController::class, 'store'])->name('store');
        Route::get('/{materialPurchase}', [MaterialPurchasesController::class, 'show'])->name('show');
        Route::post('/{materialPurchase}', [MaterialPurchasesController::class, 'update'])->name('update');
        Route::delete('/{materialPurchase}', [MaterialPurchasesController::class, 'destroy'])->name('destroy');
    });


    // Reports
    Route::get('/reports/customers', [ReportsController::class, 'customers'])->name('admin.reports.customers')->middleware('permission.feedback:view customers reports');
    Route::get('/reports/customers/data', [ReportsController::class, 'customersData'])->name('admin.reports.customers.data')->middleware('permission.feedback:view customers reports');
    Route::get('/reports/customers/export/pdf', [ReportsController::class, 'customersPdf'])->name('admin.reports.customers.export.pdf')->middleware('permission.feedback:view customers reports');
    Route::get('reports/customers-by-sub-category', [ReportsController::class, 'getCustomersBySubCategory'])->name('admin.reports.getCustomersBySubCategory')->middleware('permission.feedback:view customers reports');

    Route::get('/reports/creditors', [ReportsController::class, 'creditors'])->name('admin.reports.creditors')->middleware('permission.feedback:view reports');
    Route::get('/reports/creditors/data', [ReportsController::class, 'creditorsData'])->name('admin.reports.creditors.data');
    Route::get('/reports/creditors/export/pdf', [ReportsController::class, 'creditorsPdf'])->name('admin.reports.creditors.export.pdf');

    Route::get('/reports/debtors', [ReportsController::class, 'debtors'])->name('admin.reports.debtors')->middleware('permission.feedback:view reports');
    Route::get('/reports/debtors/data', [ReportsController::class, 'debtorsData'])->name('admin.reports.debtors.data');
    Route::get('/reports/debtors/export/pdf', [ReportsController::class, 'debtorsPdf'])->name('admin.reports.debtors.export.pdf');

    // Users
    Route::get('/users', [UsersController::class, 'index'])->name('admin.users.index')->middleware('permission.feedback:view users');
    Route::get('/users/{id}', [UsersController::class, 'show'])->name('admin.users.show')->middleware('permission.feedback:view users');
    Route::get('/users/create', [UsersController::class, 'create'])->name('admin.users.create')->middleware('permission.feedback:create users');
    Route::post('/users', [UsersController::class, 'store'])->name('admin.users.store')->middleware('permission.feedback:create users');
    Route::get('/users/{id}/edit', [UsersController::class, 'edit'])->name('admin.users.edit')->middleware('permission.feedback:update users');

    Route::put('/users/{id}', [UsersController::class, 'update'])->name('admin.users.update')->middleware('permission.feedback:update users');
    Route::delete('/users/{id}', [UsersController::class, 'destroy'])->name('admin.users.destroy')->middleware('permission.feedback:delete users');
    Route::get('fetch-users', [UsersController::class, 'fetchUsers'])->name('admin.users.fetch-users')->middleware('permission.feedback:view users');
    Route::get('/users/{id}/update-status', [UsersController::class, 'updateStatus'])->name('admin.users.update-status')->middleware('permission.feedback:update users');
    Route::put('/users/{id}/update-password', [UsersController::class, 'updatePassword'])->name('admin.users.update-password')->middleware('permission.feedback:update users');
    Route::post('/users/{id}/assign-permissions', [UsersController::class, 'assignPermissions'])->name('admin.users.assign-permissions')->middleware('permission.feedback:update users');
    Route::post('/admin/users/{id}/update-permissions', [UsersController::class, 'updatePermissions'])->name('admin.users.update-permissions');

    // Roles
    Route::resource('/roles', RolesController::class)->names('admin.roles')->middleware('permission.feedback:view roles');
    Route::get('/roles/{role}/permissions-json', [PermissionsController::class, 'rolePermissionsJson']);

    // Permissions
    Route::prefix('permissions')->middleware(['permission.feedback:view permissions'])->group(function () {
        Route::get('/data', [PermissionsController::class, 'data'])->name('admin.permissions.data');
        Route::resource('/', PermissionsController::class)->names('admin.permissions');
        Route::post('/assign', [PermissionsController::class, 'assign'])->name('admin.permissions.assign');
    });
    // Currencies
    Route::prefix('currencies')->name('admin.currencies.')->middleware('permission.feedback:view currencies')->group(function () {
        Route::get('/', [CurrenciesController::class, 'index'])->name('index');
        Route::post('/', [CurrenciesController::class, 'store'])->name('store')->middleware('permission.feedback:create currencies');
        Route::get('/fetch', [CurrenciesController::class, 'fetch'])->name('fetch');
        Route::get('/{currency}/edit', [CurrenciesController::class, 'edit'])->name('edit')->middleware('permission.feedback:update currencies');
        Route::put('/{currency}', [CurrenciesController::class, 'update'])->name('update')->middleware('permission.feedback:update currencies');
        Route::delete('/{currency}', [CurrenciesController::class, 'destroy'])->name('destroy')->middleware('permission.feedback:delete currencies');
        Route::post('/{currency}/toggle', [CurrenciesController::class, 'toggleActive'])->name('admin.currencies.toggle');
    });

    // Transactions
    Route::prefix('transactions')->name('admin.transactions.')->middleware('permission.feedback:view transactions')->group(function () {
        // Specific routes FIRST
        Route::get('/data', [TransactionsController::class, 'data'])->name('data');
        Route::get('/get-accounts-by-sub-category', [TransactionsController::class, 'getAccountsBySubCategory'])->name('getAccountById');
        Route::get('/fetch/{id}', [TransactionsController::class, 'fetch'])->name('fetch');
        Route::get('/summary', [TransactionsController::class, 'summary'])->name('summary');
        Route::get('/account-balances', [TransactionsController::class, 'getAccountBalances'])->name('account-balances');

        // 🔥 Move this UP here
        Route::get('/export', [TransactionsController::class, 'export'])->name('export');

        Route::get('/{transaction}/edit', [TransactionsController::class, 'edit'])->name('edit')->middleware('permission.feedback:update transactions');
        Route::put('/{transaction}', [TransactionsController::class, 'update'])->name('update')->middleware('permission.feedback:update transactions');
        Route::get('/{transaction}/print', [TransactionsController::class, 'print'])->name('print');
        Route::delete('/{transaction}', [TransactionsController::class, 'destroy'])->name('destroy')->middleware('permission.feedback:delete transactions');

        // Catch-all LAST
        Route::get('/{transaction}', [TransactionsController::class, 'show'])->name('show')->middleware('permission.feedback:view transactions');

        // Index + store
        Route::get('/', [TransactionsController::class, 'index'])->name('index');
        Route::post('/', [TransactionsController::class, 'store'])->name('store')->middleware('permission.feedback:create transactions');
    });



    Route::get('/journal', [JournalController::class, 'index'])->name('admin.journal.index');
    Route::get('/journal/data', [JournalController::class, 'data'])->name('admin.journal.data');
    Route::get('/journal/summary', [JournalController::class, 'summary'])->name('admin.journal.summary');
    Route::get('/journal/export', [JournalController::class, 'export'])->name('admin.journal.export');
    Route::delete('/journal/{transaction}', [JournalController::class, 'destroy'])->name('admin.journal.destroy')->middleware('permission.feedback:delete journal');

    // System Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings.index')->middleware('permission.feedback:view settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update')->middleware('permission.feedback:update settings');

    Route::prefix('/whatsapp')->name('admin.whatsapp.')->group(function () {
        Route::get('/', [WhatsAppController::class, 'index'])->name('index');
        Route::get('/fetch-session-id', [WhatsappController::class, 'fetchSessionId']);
    });



    // Account Categories
    Route::prefix('account-categories')->middleware(['permission.feedback:view account categories'])->group(function () {
        Route::get('/data', [AccountCategoriesController::class, 'data'])->name('admin.account-categories.data');
        Route::resource('/', AccountCategoriesController::class)->names('admin.account-categories');
        Route::put('/{id}', [AccountCategoriesController::class, 'update'])->name('admin.account-categories.update');
        Route::delete('/{id}', [AccountCategoriesController::class, 'destroy'])->name('admin.account-categories.destroy');
    });
    // Account Sub Categories
    Route::prefix('account-sub-categories')->middleware(['permission.feedback:view account sub categories'])->group(function () {
        Route::get('/data', [AccountSubCategoriesController::class, 'data'])->name('admin.account-sub-categories.data');
        Route::resource('/', AccountSubCategoriesController::class)->names('admin.account-sub-categories');
        Route::put('/{id}', [AccountSubCategoriesController::class, 'update'])->name('admin.account-sub-categories.update');
        Route::delete('/{id}', [AccountSubCategoriesController::class, 'destroy'])->name('admin.account-sub-categories.destroy');
    });

    // Expense Categories
    Route::prefix('expense-categories')->name('admin.expense-categories.')->group(function () {
        Route::get('/', [ExpenseCategoryController::class, 'index'])->name('index');
        Route::get('/data', [ExpenseCategoryController::class, 'data'])->name('data');
        Route::post('/', [ExpenseCategoryController::class, 'store'])->name('store');
        Route::put('/{expenseCategory}', [ExpenseCategoryController::class, 'update'])->name('update');
        Route::delete('/{expenseCategory}', [ExpenseCategoryController::class, 'destroy'])->name('destroy');
    });

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit.index')->middleware('permission.feedback:view audit logs');
    Route::get('/audit-logs/data', [AuditLogController::class, 'data'])->name('admin.audit.data');
});
