<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SmsLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', \App\Http\Middleware\CheckPermission::class])->prefix('admin')->group(function () {
    Route::resource('staff', \App\Http\Controllers\StaffController::class)->except(['show', 'destroy']);
    Route::post('staff/{staff}/toggle', [\App\Http\Controllers\StaffController::class, 'toggle'])->name('staff.toggle');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('packages', PackageController::class)->except(['show', 'destroy']);
    Route::resource('customers', CustomerController::class)->except(['index', 'show', 'destroy']);
    Route::get('customers', [\App\Http\Controllers\ClientListController::class, 'index'])->name('customers.index');
    Route::post('customers/{customer}/toggle', [CustomerController::class, 'toggle'])->name('customers.toggle');
    Route::post('customers/{customer}/portal-password', [CustomerController::class, 'portalPassword'])->name('customers.portal-password');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('invoices/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('invoices/{invoice}/pay', [PaymentController::class, 'store'])->name('invoices.pay');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('sms', [SmsLogController::class, 'index'])->name('sms.index');
    Route::get('online', [\App\Http\Controllers\OnlineController::class, 'index'])->name('online.index');
    Route::post('online/disconnect', [\App\Http\Controllers\OnlineController::class, 'disconnect'])->name('online.disconnect');
    Route::post('online/recheck', [\App\Http\Controllers\OnlineController::class, 'recheck'])->name('online.recheck');
    Route::post('online/ping', [\App\Http\Controllers\OnlineController::class, 'ping'])->name('online.ping');
    Route::get('online/traffic', [\App\Http\Controllers\OnlineController::class, 'traffic'])->name('online.traffic');
    Route::get('usage', [\App\Http\Controllers\OnlineController::class, 'usage'])->name('usage.index');

    Route::get('referrals', [\App\Http\Controllers\ReferralAdminController::class, 'index'])->name('referrals.index');
    Route::post('referrals/{referral}/qualify', [\App\Http\Controllers\ReferralAdminController::class, 'qualify'])->name('referrals.qualify');
    Route::post('referrals/award-prize', [\App\Http\Controllers\ReferralAdminController::class, 'awardMonthlyPrize'])->name('referrals.award-prize');

    Route::resource('resellers', \App\Http\Controllers\ResellerController::class)->except(['destroy']);
    Route::post('resellers/{reseller}/fund', [\App\Http\Controllers\ResellerController::class, 'fund'])->name('resellers.fund');
    Route::post('resellers/{reseller}/portal-password', [\App\Http\Controllers\ResellerController::class, 'portalPassword'])->name('resellers.portal-password');
    Route::post('resellers/{reseller}/toggle', [\App\Http\Controllers\ResellerController::class, 'toggleStatus'])->name('resellers.toggle');
    Route::post('resellers/{reseller}/impersonate', [\App\Http\Controllers\ResellerController::class, 'impersonate'])->name('resellers.impersonate');
    Route::get('resellers/{reseller}/tariff', [\App\Http\Controllers\ResellerTariffController::class, 'edit'])->name('resellers.tariff');
    Route::post('resellers/{reseller}/tariff', [\App\Http\Controllers\ResellerTariffController::class, 'update'])->name('resellers.tariff.update');
    Route::get('reseller-charges', [\App\Http\Controllers\ResellerReportController::class, 'dailyCharges'])->name('reseller-charges.index');
    Route::post('reseller-charges/run', [\App\Http\Controllers\ResellerReportController::class, 'run'])->name('reseller-charges.run');
    Route::get('reseller-funding', [\App\Http\Controllers\ResellerReportController::class, 'funding'])->name('reseller-funding.index');
    Route::get('reseller-clients', [\App\Http\Controllers\ResellerClientController::class, 'index'])->name('reseller-clients.index');
    Route::get('reseller-notices', [\App\Http\Controllers\ResellerNoticeController::class, 'index'])->name('reseller-notices.index');
    Route::post('reseller-notices', [\App\Http\Controllers\ResellerNoticeController::class, 'store'])->name('reseller-notices.store');
    Route::post('reseller-notices/{notice}/toggle', [\App\Http\Controllers\ResellerNoticeController::class, 'toggle'])->name('reseller-notices.toggle');
    Route::delete('reseller-notices/{notice}', [\App\Http\Controllers\ResellerNoticeController::class, 'destroy'])->name('reseller-notices.destroy');
    Route::get('fund-requests', [\App\Http\Controllers\FundRequestController::class, 'index'])->name('fund-requests.index');
    Route::post('fund-requests/{fundRequest}/approve', [\App\Http\Controllers\FundRequestController::class, 'approve'])->name('fund-requests.approve');
    Route::post('fund-requests/{fundRequest}/reject', [\App\Http\Controllers\FundRequestController::class, 'reject'])->name('fund-requests.reject');

    Route::get('config/{type}', [\App\Http\Controllers\LookupController::class, 'index'])->where('type', '[a-z_]+')->name('lookups.index');
    Route::post('config/{type}', [\App\Http\Controllers\LookupController::class, 'store'])->where('type', '[a-z_]+')->name('lookups.store');
    Route::put('config/{type}/{lookup}', [\App\Http\Controllers\LookupController::class, 'update'])->where('type', '[a-z_]+')->name('lookups.update');
    Route::delete('config/{type}/{lookup}', [\App\Http\Controllers\LookupController::class, 'destroy'])->where('type', '[a-z_]+')->name('lookups.destroy');

    Route::post('bulk', [\App\Http\Controllers\BulkController::class, 'apply'])->name('bulk.apply');
    Route::get('client-export', [\App\Http\Controllers\ExportController::class, 'clients'])->name('export.clients');
    Route::get('client-print', [\App\Http\Controllers\ExportController::class, 'clientsPrint'])->name('print.clients');
    Route::get('invoice-export', [\App\Http\Controllers\ExportController::class, 'invoices'])->name('export.invoices');
    Route::get('invoice-print', [\App\Http\Controllers\ExportController::class, 'invoicesPrint'])->name('print.invoices');
    Route::post('invoice-print-selected', [\App\Http\Controllers\ExportController::class, 'invoiceDocs'])->name('print.invoice-docs');
    Route::post('clients/sync', [\App\Http\Controllers\ClientToolsController::class, 'sync'])->name('clients.sync');
    Route::post('invoices/{invoice}/extend', [\App\Http\Controllers\ClientQuickController::class, 'extendInvoice'])->whereNumber('invoice')->name('invoices.extend');
    Route::post('mikrotik/servers/{id}/test', [\App\Http\Controllers\MikrotikServerController::class, 'test'])->whereNumber('id')->name('mikrotik.servers.test');
    Route::post('mikrotik/servers/{id}/toggle', [\App\Http\Controllers\MikrotikServerController::class, 'toggle'])->whereNumber('id')->name('mikrotik.servers.toggle');
    Route::post('import/fetch', [\App\Http\Controllers\ImportController::class, 'fetch'])->name('import.fetch');
    Route::get('gateways/{gateway?}', [\App\Http\Controllers\PaymentGatewayController::class, 'index'])->where('gateway', 'bkash|nagad')->name('gateways.index');
    Route::post('gateways/{gateway}', [\App\Http\Controllers\PaymentGatewayController::class, 'save'])->where('gateway', 'bkash|nagad')->name('gateways.save');
    Route::post('gateways/{gateway}/test', [\App\Http\Controllers\PaymentGatewayController::class, 'test'])->where('gateway', 'bkash|nagad')->name('gateways.test');
    Route::post('customers/{customer}/sync', [\App\Http\Controllers\ClientQuickController::class, 'sync'])->name('customers.sync');
    Route::post('customers/{customer}/expiry', [\App\Http\Controllers\ClientQuickController::class, 'expiry'])->name('customers.expiry');
    Route::delete('customers/{customer}', [\App\Http\Controllers\ClientQuickController::class, 'destroy'])->name('customers.destroy');
    Route::post('invoices/{invoice}/collect', [\App\Http\Controllers\PaymentController::class, 'collect'])->whereNumber('invoice')->name('invoices.collect');
    Route::post('mikrotik/servers/{id}/sync', [\App\Http\Controllers\MikrotikServerController::class, 'sync'])->whereNumber('id')->name('mikrotik.servers.sync');
    Route::post('mikrotik/servers/{id}/poll', [\App\Http\Controllers\MikrotikServerController::class, 'poll'])->whereNumber('id')->name('mikrotik.servers.poll');
    Route::get('mikrotik/profiles', [\App\Http\Controllers\MikrotikProfileController::class, 'index'])->name('mikrotik.profiles');
    Route::post('mikrotik/profiles', [\App\Http\Controllers\MikrotikProfileController::class, 'save'])->name('mikrotik.profiles.save');
    Route::post('reseller-fund/restrict-bulk', [\App\Http\Controllers\FundInvoiceController::class, 'restrictBulk'])->name('fund-invoices.restrict-bulk');
    Route::post('reseller-fund/restrict/{reseller}', [\App\Http\Controllers\FundInvoiceController::class, 'restrict'])->whereNumber('reseller')->name('fund-invoices.restrict');
    Route::get('reseller-fund', [\App\Http\Controllers\FundInvoiceController::class, 'index'])->name('fund-invoices.index');
    Route::post('reseller-fund', [\App\Http\Controllers\FundInvoiceController::class, 'store'])->name('fund-invoices.store');
    Route::get('reseller-fund/{id}', [\App\Http\Controllers\FundInvoiceController::class, 'show'])->whereNumber('id')->name('fund-invoices.show');
    Route::post('reseller-fund/{id}/pay', [\App\Http\Controllers\FundInvoiceController::class, 'pay'])->whereNumber('id')->name('fund-invoices.pay');
    Route::post('reseller-fund/{id}/refund', [\App\Http\Controllers\FundInvoiceController::class, 'refund'])->whereNumber('id')->name('fund-invoices.refund');
    Route::delete('reseller-fund/{id}', [\App\Http\Controllers\FundInvoiceController::class, 'destroy'])->whereNumber('id')->name('fund-invoices.destroy');
    Route::get('reseller-tariffs', [\App\Http\Controllers\ResellerTariffMatrixController::class, 'index'])->name('reseller-tariffs.index');
    Route::post('reseller-tariffs', [\App\Http\Controllers\ResellerTariffMatrixController::class, 'save'])->name('reseller-tariffs.save');
    Route::get('pgw/client-payments', [\App\Http\Controllers\PgwController::class, 'clientPayments'])->name('pgw.client-payments');
    Route::get('pgw/reseller-payments', [\App\Http\Controllers\PgwController::class, 'resellerPayments'])->name('pgw.reseller-payments');
    Route::get('pgw/settlement', [\App\Http\Controllers\PgwController::class, 'settlement'])->name('pgw.settlement');
    Route::post('pgw/settlement', [\App\Http\Controllers\PgwController::class, 'settle'])->name('pgw.settle');

    Route::get('client-requests', [\App\Http\Controllers\ClientRequestController::class, 'index'])->name('client-requests.index');
    Route::post('client-requests', [\App\Http\Controllers\ClientRequestController::class, 'store'])->name('client-requests.store');
    Route::post('client-requests/{clientRequest}/reject', [\App\Http\Controllers\ClientRequestController::class, 'reject'])->name('client-requests.reject');
    Route::get('left-clients', [\App\Http\Controllers\LeftClientController::class, 'index'])->name('left-clients.index');
    Route::post('left-clients/{customer}/rejoin', [\App\Http\Controllers\LeftClientController::class, 'rejoin'])->name('left-clients.rejoin');
    Route::get('change-requests', [\App\Http\Controllers\ChangeRequestController::class, 'index'])->name('change-requests.index');
    Route::post('change-requests/{changeRequest}/approve', [\App\Http\Controllers\ChangeRequestController::class, 'approve'])->name('change-requests.approve');
    Route::post('change-requests/{changeRequest}/reject', [\App\Http\Controllers\ChangeRequestController::class, 'reject'])->name('change-requests.reject');
    Route::get('schedules', [\App\Http\Controllers\ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('schedules', [\App\Http\Controllers\ScheduleController::class, 'store'])->name('schedules.store');
    Route::post('schedules/{schedule}/cancel', [\App\Http\Controllers\ScheduleController::class, 'cancel'])->name('schedules.cancel');

    Route::get('tickets', [\App\Http\Controllers\TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/history', [\App\Http\Controllers\TicketController::class, 'history'])->name('tickets.history');
    Route::get('tickets/create', [\App\Http\Controllers\TicketController::class, 'create'])->name('tickets.create');
    Route::post('tickets', [\App\Http\Controllers\TicketController::class, 'store'])->name('tickets.store');
    Route::get('tickets/{ticket}', [\App\Http\Controllers\TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
    Route::post('tickets/{ticket}/reply', [\App\Http\Controllers\TicketController::class, 'reply'])->whereNumber('ticket')->name('tickets.reply');
    Route::post('tickets/{ticket}/update', [\App\Http\Controllers\TicketController::class, 'update'])->whereNumber('ticket')->name('tickets.update');
    Route::get('ticket-categories', [\App\Http\Controllers\TicketCategoryController::class, 'index'])->name('ticket-categories.index');
    Route::post('ticket-categories', [\App\Http\Controllers\TicketCategoryController::class, 'store'])->name('ticket-categories.store');
    Route::put('ticket-categories/{category}', [\App\Http\Controllers\TicketCategoryController::class, 'update'])->name('ticket-categories.update');
    Route::delete('ticket-categories/{category}', [\App\Http\Controllers\TicketCategoryController::class, 'destroy'])->name('ticket-categories.destroy');

    Route::get('accounts/dashboard', [\App\Http\Controllers\AccountingController::class, 'dashboard'])->name('accounts.dashboard');
    Route::get('accounts/daily-account', [\App\Http\Controllers\AccountingController::class, 'dailyAccount'])->name('accounts.daily-account');
    Route::get('accounts/cash-book', [\App\Http\Controllers\AccountingController::class, 'cashBook'])->name('accounts.cash-book');
    Route::get('accounts/balances', [\App\Http\Controllers\AccountingController::class, 'balances'])->name('accounts.balances');
    Route::post('accounts/balances', [\App\Http\Controllers\AccountingController::class, 'openings'])->name('accounts.openings');
    Route::get('accounts/profit-loss', [\App\Http\Controllers\AccountingController::class, 'profitLoss'])->name('accounts.profit-loss');

    Route::get('accounts/categories/{type}', [\App\Http\Controllers\AccountCategoryController::class, 'index'])->where('type', 'income|expense')->name('accounts.categories.index');
    Route::post('accounts/categories/{type}', [\App\Http\Controllers\AccountCategoryController::class, 'store'])->where('type', 'income|expense')->name('accounts.categories.store');
    Route::put('accounts/categories/{type}/{category}', [\App\Http\Controllers\AccountCategoryController::class, 'update'])->where('type', 'income|expense')->name('accounts.categories.update');
    Route::delete('accounts/categories/{type}/{category}', [\App\Http\Controllers\AccountCategoryController::class, 'destroy'])->where('type', 'income|expense')->name('accounts.categories.destroy');

    Route::get('accounts/{kind}/history', [\App\Http\Controllers\EntryController::class, 'history'])->where('kind', 'income|expense')->name('accounts.history');
    Route::get('accounts/{kind}', [\App\Http\Controllers\EntryController::class, 'daily'])->where('kind', 'income|expense')->name('accounts.entries');
    Route::post('accounts/{kind}', [\App\Http\Controllers\EntryController::class, 'store'])->where('kind', 'income|expense')->name('accounts.entries.store');
    Route::delete('accounts/{kind}/{id}', [\App\Http\Controllers\EntryController::class, 'destroy'])->where('kind', 'income|expense')->whereNumber('id')->name('accounts.entries.destroy');

    // Reports
    Route::get('reports', [\App\Http\Controllers\ReportController::class, 'hub'])->name('reports.hub');
    Route::get('reports/bill-collection', [\App\Http\Controllers\ReportController::class, 'billCollection'])->name('reports.bill-collection');
    Route::get('reports/discounts', [\App\Http\Controllers\ReportController::class, 'discounts'])->name('reports.discounts');
    Route::get('reports/customers', [\App\Http\Controllers\ReportController::class, 'customers'])->name('reports.customers');
    Route::get('reports/messages', [\App\Http\Controllers\ReportController::class, 'messages'])->name('reports.messages');
    Route::get('reports/due-sms', [\App\Http\Controllers\ReportController::class, 'dueSms'])->name('reports.due-sms');
    Route::post('reports/due-sms', [\App\Http\Controllers\ReportController::class, 'dueSmsSend'])->name('reports.due-sms.send');
    Route::get('reports/processing-fee', [\App\Http\Controllers\ReportController::class, 'processingFee'])->name('reports.processing-fee');
    Route::get('reports/btrc', [\App\Http\Controllers\ReportController::class, 'btrc'])->name('reports.btrc');
    Route::get('reports/financial', [\App\Http\Controllers\ReportController::class, 'financial'])->name('reports.financial');

    // HR & Payroll
    $mp = 'department|position|payhead|resign-rule|leave-type';
    Route::get('hr/masters/{master}', [\App\Http\Controllers\MasterController::class, 'index'])->where('master', $mp)->name('hr.masters.index');
    Route::post('hr/masters/{master}', [\App\Http\Controllers\MasterController::class, 'store'])->where('master', $mp)->name('hr.masters.store');
    Route::put('hr/masters/{master}/{id}', [\App\Http\Controllers\MasterController::class, 'update'])->where('master', $mp)->whereNumber('id')->name('hr.masters.update');
    Route::delete('hr/masters/{master}/{id}', [\App\Http\Controllers\MasterController::class, 'destroy'])->where('master', $mp)->whereNumber('id')->name('hr.masters.destroy');

    Route::get('hr/employees', [\App\Http\Controllers\EmployeeController::class, 'index'])->name('hr.employees.index');
    Route::get('hr/employees/create', [\App\Http\Controllers\EmployeeController::class, 'create'])->name('hr.employees.create');
    Route::post('hr/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('hr.employees.store');
    Route::get('hr/employees/{id}/edit', [\App\Http\Controllers\EmployeeController::class, 'edit'])->whereNumber('id')->name('hr.employees.edit');
    Route::put('hr/employees/{id}', [\App\Http\Controllers\EmployeeController::class, 'update'])->whereNumber('id')->name('hr.employees.update');

    Route::get('hr/attendance', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('hr.attendance');
    Route::post('hr/attendance', [\App\Http\Controllers\AttendanceController::class, 'store'])->name('hr.attendance.store');

    Route::get('hr/payroll', [\App\Http\Controllers\PayrollController::class, 'index'])->name('hr.payroll');
    Route::post('hr/payroll/generate', [\App\Http\Controllers\PayrollController::class, 'generate'])->name('hr.payroll.generate');
    Route::post('hr/payroll/pay-all', [\App\Http\Controllers\PayrollController::class, 'payAll'])->name('hr.payroll.pay-all');
    Route::post('hr/payroll/{id}/pay', [\App\Http\Controllers\PayrollController::class, 'pay'])->whereNumber('id')->name('hr.payroll.pay');
    Route::delete('hr/payroll/{id}', [\App\Http\Controllers\PayrollController::class, 'destroy'])->whereNumber('id')->name('hr.payroll.destroy');
    Route::get('hr/payslips', [\App\Http\Controllers\PayrollController::class, 'payslips'])->name('hr.payslips');
    Route::get('hr/payslips/{id}', [\App\Http\Controllers\PayrollController::class, 'payslip'])->whereNumber('id')->name('hr.payslips.show');
    Route::get('hr/salary-sheet', [\App\Http\Controllers\HrReportController::class, 'salarySheet'])->name('hr.salary-sheet');
    Route::get('hr/salary-sheet-old', [\App\Http\Controllers\HrReportController::class, 'salarySheetOld'])->name('hr.salary-sheet-old');

    Route::get('hr/resignations', [\App\Http\Controllers\ResignationController::class, 'index'])->name('hr.resignations');
    Route::post('hr/resignations', [\App\Http\Controllers\ResignationController::class, 'store'])->name('hr.resignations.store');
    Route::post('hr/resignations/{id}/approve', [\App\Http\Controllers\ResignationController::class, 'approve'])->whereNumber('id')->name('hr.resignations.approve');
    Route::post('hr/resignations/{id}/reject', [\App\Http\Controllers\ResignationController::class, 'reject'])->whereNumber('id')->name('hr.resignations.reject');
    Route::get('hr/rejoin', [\App\Http\Controllers\ResignationController::class, 'rejoin'])->name('hr.rejoin');
    Route::post('hr/rejoin', [\App\Http\Controllers\ResignationController::class, 'rejoinStore'])->name('hr.rejoin.store');

    // Setup masters (bandwidth, supplier, inventory)
    $sp = 'bw-category|bw-item|bw-provider|bw-client|supplier|inv-category|inv-item';
    Route::get('setup/{master}', [\App\Http\Controllers\MasterController::class, 'index'])->where('master', $sp)->name('setup.masters.index');
    Route::post('setup/{master}', [\App\Http\Controllers\MasterController::class, 'store'])->where('master', $sp)->name('setup.masters.store');
    Route::put('setup/{master}/{id}', [\App\Http\Controllers\MasterController::class, 'update'])->where('master', $sp)->whereNumber('id')->name('setup.masters.update');
    Route::delete('setup/{master}/{id}', [\App\Http\Controllers\MasterController::class, 'destroy'])->where('master', $sp)->whereNumber('id')->name('setup.masters.destroy');

    // Bandwidth buy / sale
    Route::get('bandwidth/bills', [\App\Http\Controllers\BandwidthBillController::class, 'index'])->name('bandwidth.bills');
    Route::post('bandwidth/bills', [\App\Http\Controllers\BandwidthBillController::class, 'store'])->name('bandwidth.bills.store');
    Route::post('bandwidth/bills/{id}/pay', [\App\Http\Controllers\BandwidthBillController::class, 'pay'])->whereNumber('id')->name('bandwidth.bills.pay');
    Route::delete('bandwidth/bills/{id}', [\App\Http\Controllers\BandwidthBillController::class, 'destroy'])->whereNumber('id')->name('bandwidth.bills.destroy');
    Route::get('bandwidth/sales', [\App\Http\Controllers\BandwidthSaleController::class, 'index'])->name('bandwidth.sales');
    Route::post('bandwidth/sales', [\App\Http\Controllers\BandwidthSaleController::class, 'store'])->name('bandwidth.sales.store');
    Route::post('bandwidth/sales/generate', [\App\Http\Controllers\BandwidthSaleController::class, 'generate'])->name('bandwidth.sales.generate');
    Route::post('bandwidth/sales/{id}/receive', [\App\Http\Controllers\BandwidthSaleController::class, 'receive'])->whereNumber('id')->name('bandwidth.sales.receive');
    Route::delete('bandwidth/sales/{id}', [\App\Http\Controllers\BandwidthSaleController::class, 'destroy'])->whereNumber('id')->name('bandwidth.sales.destroy');

    // Purchase / Inventory
    Route::get('purchases', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('purchases/create', [\App\Http\Controllers\PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('purchases', [\App\Http\Controllers\PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('purchases/{id}', [\App\Http\Controllers\PurchaseController::class, 'show'])->whereNumber('id')->name('purchases.show');
    Route::post('purchases/{id}/pay', [\App\Http\Controllers\PurchaseController::class, 'pay'])->whereNumber('id')->name('purchases.pay');
    Route::delete('purchases/{id}', [\App\Http\Controllers\PurchaseController::class, 'destroy'])->whereNumber('id')->name('purchases.destroy');
    Route::get('inventory', [\App\Http\Controllers\InventoryController::class, 'stock'])->name('inventory.stock');
    Route::post('inventory/sell', [\App\Http\Controllers\InventoryController::class, 'sell'])->name('inventory.sell');
    Route::post('inventory/issue', [\App\Http\Controllers\InventoryController::class, 'issue'])->name('inventory.issue');

    // Accounting G2
    Route::get('accounts/chart', [\App\Http\Controllers\ChartController::class, 'index'])->name('accounts.chart');
    Route::post('accounts/chart', [\App\Http\Controllers\ChartController::class, 'store'])->name('accounts.chart.store');
    Route::delete('accounts/chart/{id}', [\App\Http\Controllers\ChartController::class, 'destroy'])->whereNumber('id')->name('accounts.chart.destroy');
    Route::get('accounts/journal', [\App\Http\Controllers\JournalController::class, 'index'])->name('accounts.journal');
    Route::get('accounts/journal/create', [\App\Http\Controllers\JournalController::class, 'create'])->name('accounts.journal.create');
    Route::post('accounts/journal', [\App\Http\Controllers\JournalController::class, 'store'])->name('accounts.journal.store');
    Route::delete('accounts/journal/{id}', [\App\Http\Controllers\JournalController::class, 'destroy'])->whereNumber('id')->name('accounts.journal.destroy');
    Route::get('accounts/transactions', [\App\Http\Controllers\LedgerReportController::class, 'transactions'])->name('accounts.transactions');
    Route::get('accounts/trial-balance', [\App\Http\Controllers\LedgerReportController::class, 'trialBalance'])->name('accounts.trial-balance');
    Route::get('accounts/balance-sheet', [\App\Http\Controllers\LedgerReportController::class, 'balanceSheet'])->name('accounts.balance-sheet');
    Route::get('accounts/compare-profit-loss', [\App\Http\Controllers\LedgerReportController::class, 'comparePnl'])->name('accounts.compare-pl');

    // Leave management
    Route::get('leave', [\App\Http\Controllers\LeaveController::class, 'index'])->name('leave.index');
    Route::get('leave/balance', [\App\Http\Controllers\LeaveController::class, 'balance'])->name('leave.balance');
    Route::post('leave', [\App\Http\Controllers\LeaveController::class, 'store'])->name('leave.store');
    Route::post('leave/{id}/approve', [\App\Http\Controllers\LeaveController::class, 'approve'])->whereNumber('id')->name('leave.approve');
    Route::post('leave/{id}/reject', [\App\Http\Controllers\LeaveController::class, 'reject'])->whereNumber('id')->name('leave.reject');
    Route::delete('leave/{id}', [\App\Http\Controllers\LeaveController::class, 'destroy'])->whereNumber('id')->name('leave.destroy');

    // Task management
    Route::get('tasks', [\App\Http\Controllers\TaskController::class, 'index'])->name('tasks.index');
    Route::post('tasks', [\App\Http\Controllers\TaskController::class, 'store'])->name('tasks.store');
    Route::get('tasks/{id}', [\App\Http\Controllers\TaskController::class, 'show'])->whereNumber('id')->name('tasks.show');
    Route::post('tasks/{id}', [\App\Http\Controllers\TaskController::class, 'update'])->whereNumber('id')->name('tasks.update');
    Route::post('tasks/{id}/status', [\App\Http\Controllers\TaskController::class, 'status'])->whereNumber('id')->name('tasks.status');
    Route::post('tasks/{id}/comment', [\App\Http\Controllers\TaskController::class, 'comment'])->whereNumber('id')->name('tasks.comment');
    Route::delete('tasks/{id}', [\App\Http\Controllers\TaskController::class, 'destroy'])->whereNumber('id')->name('tasks.destroy');

    // MikroTik server
    Route::get('mikrotik/servers', [\App\Http\Controllers\MikrotikServerController::class, 'index'])->name('mikrotik.servers');
    Route::post('mikrotik/servers', [\App\Http\Controllers\MikrotikServerController::class, 'store'])->name('mikrotik.servers.store');
    Route::put('mikrotik/servers/{id}', [\App\Http\Controllers\MikrotikServerController::class, 'update'])->whereNumber('id')->name('mikrotik.servers.update');
    Route::delete('mikrotik/servers/{id}', [\App\Http\Controllers\MikrotikServerController::class, 'destroy'])->whereNumber('id')->name('mikrotik.servers.destroy');
    Route::get('mikrotik/servers/{id}/script', [\App\Http\Controllers\MikrotikServerController::class, 'script'])->whereNumber('id')->name('mikrotik.servers.script');
    Route::post('mikrotik/radius-restart', [\App\Http\Controllers\MikrotikServerController::class, 'restart'])->name('mikrotik.restart');

    Route::get('mikrotik/backup', [\App\Http\Controllers\ServerBackupController::class, 'index'])->name('mikrotik.backup');
    Route::post('mikrotik/backup', [\App\Http\Controllers\ServerBackupController::class, 'run'])->name('mikrotik.backup.run');
    Route::get('mikrotik/backup/download/{name}', [\App\Http\Controllers\ServerBackupController::class, 'download'])->where('name', 'isp_portal-\d{8}-\d{6}\.sql\.gz')->name('mikrotik.backup.download');
    Route::delete('mikrotik/backup/{name}', [\App\Http\Controllers\ServerBackupController::class, 'destroy'])->where('name', 'isp_portal-\d{8}-\d{6}\.sql\.gz')->name('mikrotik.backup.destroy');

    // Import
    Route::get('import/mikrotik', [\App\Http\Controllers\ImportController::class, 'index'])->defaults('kind', 'secrets')->name('import.mikrotik');
    Route::get('import/csv', [\App\Http\Controllers\ImportController::class, 'index'])->defaults('kind', 'csv')->name('import.csv');
    Route::get('import/template', [\App\Http\Controllers\ImportController::class, 'template'])->name('import.template');
    Route::post('import/upload', [\App\Http\Controllers\ImportController::class, 'upload'])->name('import.upload');
    Route::get('import/{id}', [\App\Http\Controllers\ImportController::class, 'show'])->whereNumber('id')->name('import.show');
    Route::post('import/{id}/run', [\App\Http\Controllers\ImportController::class, 'run'])->whereNumber('id')->name('import.run');
});

Route::prefix('my')->group(function () {
    Route::get('login', [\App\Http\Controllers\CustomerPortalController::class, 'showLogin'])->name('my.login');
    Route::post('login', [\App\Http\Controllers\CustomerPortalController::class, 'login']);

    Route::middleware(\App\Http\Middleware\CustomerAuth::class)->group(function () {
        Route::get('/', [\App\Http\Controllers\CustomerPortalController::class, 'dashboard'])->name('my.dashboard');
        Route::get('invoices/{invoice}', [\App\Http\Controllers\CustomerPortalController::class, 'invoice'])->name('my.invoice');
        Route::post('password', [\App\Http\Controllers\CustomerPortalController::class, 'password'])->name('my.password');
        Route::post('change-request', [\App\Http\Controllers\CustomerPortalController::class, 'requestChange'])->name('my.change-request');
        Route::post('tickets', [\App\Http\Controllers\CustomerPortalController::class, 'storeTicket'])->name('my.tickets.store');
        Route::get('tickets/{ticket}', [\App\Http\Controllers\CustomerPortalController::class, 'showTicket'])->whereNumber('ticket')->name('my.tickets.show');
        Route::post('tickets/{ticket}/reply', [\App\Http\Controllers\CustomerPortalController::class, 'replyTicket'])->whereNumber('ticket')->name('my.tickets.reply');
        Route::post('logout', [\App\Http\Controllers\CustomerPortalController::class, 'logout'])->name('my.logout');
    });
});

Route::prefix('my')->group(function () {
    Route::get('bkash/callback', [\App\Http\Controllers\BkashController::class, 'callback'])->name('my.bkash.callback');
    Route::get('bkash/mock', [\App\Http\Controllers\BkashController::class, 'mock'])->name('my.bkash.mock');
    Route::post('invoices/{invoice}/pay-bkash', [\App\Http\Controllers\BkashController::class, 'pay'])
        ->middleware(\App\Http\Middleware\CustomerAuth::class)->name('my.bkash.pay');
});


Route::prefix('reseller')->group(function () {
    Route::get('login', [\App\Http\Controllers\ResellerPortalController::class, 'showLogin'])->name('reseller.login');
    Route::post('login', [\App\Http\Controllers\ResellerPortalController::class, 'login']);

    Route::middleware(\App\Http\Middleware\ResellerAuth::class)->group(function () {
        Route::get('/', [\App\Http\Controllers\ResellerPortalController::class, 'dashboard'])->name('reseller.dashboard');
        Route::post('password', [\App\Http\Controllers\ResellerPortalController::class, 'password'])->name('reseller.password');
        Route::get('clients', [\App\Http\Controllers\ResellerPortalController::class, 'clients'])->name('reseller.clients');
        Route::get('clients/create', [\App\Http\Controllers\ResellerPortalController::class, 'createClient'])->name('reseller.clients.create');
        Route::post('clients', [\App\Http\Controllers\ResellerPortalController::class, 'storeClient'])->name('reseller.clients.store');
        Route::get('clients/{customer}/edit', [\App\Http\Controllers\ResellerPortalController::class, 'editClient'])->name('reseller.clients.edit');
        Route::put('clients/{customer}', [\App\Http\Controllers\ResellerPortalController::class, 'updateClient'])->name('reseller.clients.update');
        Route::post('clients/{customer}/toggle', [\App\Http\Controllers\ResellerPortalController::class, 'toggleClient'])->name('reseller.clients.toggle');
        Route::get('ledger', [\App\Http\Controllers\ResellerPortalController::class, 'ledger'])->name('reseller.ledger');
        Route::get('billing', [\App\Http\Controllers\ResellerPortalController::class, 'billing'])->name('reseller.billing');
        Route::get('billing/export', [\App\Http\Controllers\ResellerPortalController::class, 'exportBilling'])->name('reseller.billing.export');
        Route::post('billing/{customer}/refresh', [\App\Http\Controllers\ResellerPortalController::class, 'refreshBillingClient'])->name('reseller.billing.refresh');
        Route::post('billing/{customer}/pay', [\App\Http\Controllers\ResellerPortalController::class, 'payBillingClient'])->name('reseller.billing.pay');
        Route::get('ledger/export', [\App\Http\Controllers\ResellerPortalController::class, 'exportLedger'])->name('reseller.ledger.export');
        Route::get('clients/export', [\App\Http\Controllers\ResellerPortalController::class, 'exportClients'])->name('reseller.clients.export');
        Route::get('clients/import-sample', [\App\Http\Controllers\ResellerPortalController::class, 'importSample'])->name('reseller.clients.import-sample');
        Route::post('clients/import', [\App\Http\Controllers\ResellerPortalController::class, 'importClients'])->name('reseller.clients.import');
        Route::post('logout', [\App\Http\Controllers\ResellerPortalController::class, 'logout'])->name('reseller.logout');
    });
});


Route::prefix('reseller')->group(function () {
    Route::get('bkash/callback', [\App\Http\Controllers\ResellerFundController::class, 'callback'])->name('reseller.bkash.callback');
    Route::get('bkash/mock', [\App\Http\Controllers\ResellerFundController::class, 'mock'])->name('reseller.bkash.mock');

    Route::middleware(\App\Http\Middleware\ResellerAuth::class)->group(function () {
        Route::get('fund', [\App\Http\Controllers\ResellerFundController::class, 'index'])->name('reseller.fund');
        Route::post('fund/bkash', [\App\Http\Controllers\ResellerFundController::class, 'payBkash'])->name('reseller.fund.bkash');
        Route::post('fund/request', [\App\Http\Controllers\ResellerFundController::class, 'requestFund'])->name('reseller.fund.request');
    });
});


Route::prefix('my')->group(function () {
    Route::get('nagad/callback', [\App\Http\Controllers\NagadController::class, 'callbackCustomer'])->name('my.nagad.callback');
    Route::post('invoices/{invoice}/pay-nagad', [\App\Http\Controllers\NagadController::class, 'payCustomer'])
        ->middleware(\App\Http\Middleware\CustomerAuth::class)->name('my.nagad.pay');
});

Route::prefix('reseller')->group(function () {
    Route::get('nagad/callback', [\App\Http\Controllers\NagadController::class, 'callbackReseller'])->name('reseller.nagad.callback');
    Route::post('fund/nagad', [\App\Http\Controllers\NagadController::class, 'payReseller'])
        ->middleware(\App\Http\Middleware\ResellerAuth::class)->name('reseller.nagad.pay');
});
Route::post('reseller/leave-impersonate', function (\Illuminate\Http\Request $request) {
    $request->session()->forget(['reseller_id', 'impersonating_reseller']);
    return redirect()->route('resellers.index')->with('success', 'Admin session e fire asha hoyeche.');
})->middleware('auth')->name('reseller.leave-impersonate');

Route::get('app/pay/result/{op}', [\App\Http\Controllers\AppPayResultController::class, 'show'])->whereNumber('op')->middleware('signed')->name('app.pay.result');
