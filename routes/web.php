<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Backend\AutoIncreamentController;
use App\Http\Controllers\Backend\BomController;
use App\Http\Controllers\Backend\BrandController;
use App\Http\Controllers\Backend\CityController;
use App\Http\Controllers\Backend\CompanyController;
use App\Http\Controllers\Backend\ComplaintController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\DepartmentController;
use App\Http\Controllers\Backend\DesignationController;
use App\Http\Controllers\Backend\DeveloperController;
use App\Http\Controllers\Backend\EmployeeController;
use App\Http\Controllers\Backend\IssueChallanController;
use App\Http\Controllers\Backend\ItemCategoryController;
use App\Http\Controllers\Backend\ItemController;
use App\Http\Controllers\Backend\ItemGroupController;
use App\Http\Controllers\Backend\JobCardController;
use App\Http\Controllers\Backend\LeadController;
use App\Http\Controllers\Backend\LedgerAccountController;
use App\Http\Controllers\Backend\LedgerCategoryController;
use App\Http\Controllers\Backend\MailController;
use App\Http\Controllers\Backend\PartyController;
use App\Http\Controllers\Backend\PaymentController;
use App\Http\Controllers\Backend\PermissionController;
use App\Http\Controllers\Backend\ProcessController;
use App\Http\Controllers\Backend\ProductController;
use App\Http\Controllers\Backend\ProformaInvoiceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\PublicController;
use App\Http\Controllers\Backend\PurchaseBillController;
use App\Http\Controllers\Backend\PurchaseOrderController;
use App\Http\Controllers\Backend\QuotationController;
use App\Http\Controllers\Backend\ReportController;
use App\Http\Controllers\Backend\RoleController;
use App\Http\Controllers\Backend\SaleBillController;
use App\Http\Controllers\Backend\SaleOrderController;
use App\Http\Controllers\Backend\SettingController;
use App\Http\Controllers\Backend\SourceController;
use App\Http\Controllers\Backend\StateController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Backend\StaffTypeController;
use App\Http\Controllers\Backend\StockIssueController;
use App\Http\Controllers\Backend\UnitController;
use App\Http\Controllers\Backend\WarehouseController;
use GuzzleHttp\Middleware;
use Illuminate\Http\Request;
use App\Models\City;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return redirect()->route("home");
});

Route::get('/phpinfo', function () {
    phpinfo();
});

Auth::routes();

Route::get('/', [HomeController::class, 'index']);
Route::get('/home', [HomeController::class, 'index'])->name('home');


Route::get('/theme', [HomeController::class, 'theme']);
Route::get('/developer-components', [HomeController::class, 'developer_components']);
Route::get('/test', [HomeController::class, 'test']);



Route::group(['middleware' => ['auth']], function () {

    $name = "dashboard";
    Route::get($name, [DashboardController::class, 'index'])->name($name);

    Route::get('dashboard-ajax_admin_role_counters/{date_type}', [DashboardController::class, "ajax_admin_role_counters"])->name('dashboard.ajax_admin_role_counters');


    $route_prefix = "user";
    $controllerClass = UserController::class;
    Route::resource($route_prefix, $controllerClass)->except("show");
    Route::group(['prefix' => $route_prefix, 'as' => $route_prefix . '.'], function () use ($controllerClass) {

        $name = "activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);

        $name = "de_activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);

        Route::get("my-profile", [$controllerClass, 'my_profile'])->name("my.profile");

        Route::any("change-password", [$controllerClass, 'change_password'])->name("change.password");
    });

    $route_prefix = "role";
    $controllerClass = RoleController::class;
    Route::resource($route_prefix, $controllerClass);
    Route::group(['prefix' => $route_prefix, 'as' => $route_prefix . '.'], function () use ($controllerClass) {

        $name = "activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);

        $name = "de_activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);
    });

    $route_prefix = "state";
    $controllerClass = StateController::class;
    Route::resource($route_prefix, $controllerClass);
    Route::group(['prefix' => $route_prefix, 'as' => $route_prefix . '.'], function () use ($controllerClass) {});

    // cities
    $controller_prefix = "cities";
    $controllerClass = CityController::class;
    Route::resource($controller_prefix, $controllerClass)->except(['show']);
    $name = "ajax_get";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_list";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    Route::get('cities/options', function () {
        $cities = App\Models\City::where('state_id', request()->state_id)->pluck('name', 'id');
        return view('cities.options', compact('cities'));
    })->name('cities.options');

    // Department
    $route_prefix = "department";
    $controllerClass = DepartmentController::class;
    Route::resource($route_prefix, $controllerClass);
    Route::group(['prefix' => $route_prefix, 'as' => $route_prefix . '.'], function () use ($controllerClass) {

        $name = "activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);

        $name = "de_activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);
    });

    $controller_prefix = "reports";
    $controllerClass = ReportController::class;
    $name = "ledger";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // item-stock
    Route::get('item-stock', [ReportController::class, 'item_stock'])->name('reports.itemStock');
    Route::get('/item-stock-detail/{item_id}', [ReportController::class, 'itemStockDetail'])->name('item.stock.detail');


    Route::get('reports-inventory', [ReportController::class, 'current_stock'])->name('reports.inventory');
    Route::get('reports-stock-movement', [ReportController::class, 'stock_movement'])->name('reports.stock_movement');
    Route::get('party-products', [ReportController::class, 'party_products'])->name('reports.party_products');
    Route::get('reports-joborder', [ReportController::class, 'job_order'])->name('reports.joborder');
    Route::get('reports-joborderreceive', [ReportController::class, 'job_order_receive'])->name('reports.joborderreceive');


    $controller_prefix = "lead";
    $controllerClass = LeadController::class;
    Route::resource($controller_prefix, $controllerClass);
    Route::post('/lead/update-missed', [LeadController::class, 'updateMissed'])->name('lead.updateMissed');
    Route::get('get-lead', [LeadController::class, 'getLead'])->name('get-lead');

    $controller_prefix = "source";
    $controllerClass = SourceController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // product
    $controller_prefix = "item";
    $controllerClass = ItemController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // Quotation
    $controller_prefix = "quotation";
    $controllerClass = QuotationController::class;
    Route::resource($controller_prefix, $controllerClass);
    Route::post('/quotation/update-missed', [QuotationController::class, 'updateMissed'])->name('quotation.updateMissed');
    $name = "print";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    Route::delete('/quotations/attachments/{id?}', [QuotationController::class, 'deleteAttachment'])->name('quotations.attachment.delete');
    Route::post('/send-email', [MailController::class, 'sendEmail'])->name('send.email');

    // unit
    $controller_prefix = "unit";
    $controllerClass = UnitController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // ItemGroup
    $controller_prefix = "item-group";
    $controllerClass = ItemGroupController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // Item Category
    $controller_prefix = "item-category";
    $controllerClass = ItemCategoryController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);


    // Complaint    
    Route::resource('complaint', ComplaintController::class);
    $controller_prefix = "complaint";
    $controllerClass = ComplaintController::class;
    $name = "ajax_get";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    Route::get('/get-customer-details/{id}', [ComplaintController::class, 'getCustomerDetails']);
    Route::get('/get-party-products/{party}', [ComplaintController::class, 'getPartyProducts']);

    // party
    $controller_prefix = "party";
    $controllerClass = PartyController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // proforma-invoice
    $controller_prefix = "proforma-invoice";
    $controllerClass = ProformaInvoiceController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "pdf";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "print";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_items";
    Route::get($controller_prefix . "-" . $name . "/{party_id}/{purchase_order_ids}/{id?}/", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    $controller_prefix = "purchase-orders";
    $controllerClass = PurchaseOrderController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "print";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_list";
    Route::get($controller_prefix . "-" . $name . "/{id}/{ignore_ids?}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_already_order_qty";
    Route::get($controller_prefix . "-" . $name . "/{party_id}/{item_id}/{id?}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    $controller_prefix = "purchase-bill";
    $controllerClass = PurchaseBillController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "pdf";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_items";
    Route::get($controller_prefix . "-" . $name . "/{party_id}/{purchase_order_ids}/{id?}/", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    // $name = "return_items";
    // Route::any($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    $controller_prefix = "sale-orders";
    $controllerClass = SaleOrderController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "print";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_list";
    Route::get($controller_prefix . "-" . $name . "/{id}/{ignore_ids?}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_already_order_qty";
    Route::get($controller_prefix . "-" . $name . "/{party_id}/{item_id}/{id?}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // salebills
    $controller_prefix = "sale-bill";
    $controllerClass = SaleBillController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "pdf";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "print";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_items";
    Route::get($controller_prefix . "-" . $name . "/{party_id}/{purchase_order_ids}/{id?}/", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // issueChallan
    $controllerClass = IssueChallanController::class;
    Route::resource("issue-challan", $controllerClass);

    //     // jobCard
    $controllerClass = StockIssueController::class;
    $controller_prefix = "stock-issue";
    Route::resource($controller_prefix, $controllerClass);

    /* AJAX */
    Route::get('/job-card-details', [StockIssueController::class, 'getJobCardDetails'])
        ->name($controller_prefix . '.getJobCardDetails');

    //     // jobCard
    $controllerClass = JobCardController::class;
    Route::resource("job-card", $controllerClass);
    Route::get("job-card-print/{id}", [JobCardController::class, 'print'])->name('job-card.print');
    Route::post('process-send', [JobCardController::class, 'sendProcess'])->name('process.send');
    Route::post('process-create-send', [JobCardController::class, 'createAndSendProcess'])->name('process.create_send');

    /* AJAX */

    Route::get("job-cards-ajax/sale-order-items/{sale_order_id}", [JobCardController::class, 'saleOrderItems']);
    Route::get("job-cards-ajax/bom-list/{item_id}", [JobCardController::class, 'bomList']);
    Route::get("job-cards-ajax/bom-details/{bom_id}/{qty}", [JobCardController::class, 'bomItems']);


    // bom
    $controller_prefix = "bom";
    $controllerClass = BomController::class;
    Route::resource($controller_prefix, $controllerClass);
    // $name = "csv";
    // Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    // $name = "pdf";
    // Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    // $name = "ajax_get_items";
    // Route::get($controller_prefix . "-" . $name . "/{party_id}/{purchase_order_ids}/{id?}/", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // // item
    // $controller_prefix = "item";
    // $controllerClass = ItemController::class;
    // Route::resource($controller_prefix, $controllerClass);
    // $name = "ajax_get";
    // Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    // $name = "csv";
    // Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    // $name = "activate";
    // Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    // $name = "de_activate";
    // Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // brand
    $controller_prefix = "brand";
    $controllerClass = BrandController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    $controller_prefix = "process";
    $controllerClass = ProcessController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // warehouse
    $controller_prefix = "warehouse";
    $controllerClass = WarehouseController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    // auto-increaments
    $controller_prefix = "auto-increaments";
    $controllerClass = AutoIncreamentController::class;
    Route::resource($controller_prefix, $controllerClass);

    // Designation
    $route_prefix = "designation";
    $controllerClass = DesignationController::class;
    Route::resource($route_prefix, $controllerClass);
    Route::group(['prefix' => $route_prefix, 'as' => $route_prefix . '.'], function () use ($controllerClass) {

        $name = "activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);

        $name = "de_activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);
    });

    // Employee
    $route_prefix = "employee";
    $controllerClass = EmployeeController::class;
    Route::resource($route_prefix, $controllerClass);
    Route::group(['prefix' => $route_prefix, 'as' => $route_prefix . '.'], function () use ($controllerClass) {

        $name = "activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);

        $name = "de_activate";
        Route::get($name . "/{id}", [$controllerClass, $name])->name($name);
    });

    // Staff Type

    $controller_prefix = "staff-type";
    $controllerClass = StaffTypeController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);

    Route::group(['prefix' => 'permissions', 'as' => 'permissions.'], function () {

        $name = "index";
        Route::get($name, [PermissionController::class, $name])->name($name);

        $name = "assign";
        Route::any($name, [PermissionController::class, $name])->name($name);

        $name = "assign_to_many";
        Route::any($name, [PermissionController::class, $name])->name($name);

        $name = "ajax_get_permissions";
        Route::get("$name/{id}", [PermissionController::class, $name])->name($name);

        $name = "ajax_delete";
        Route::post($name, [PermissionController::class, $name])->name($name);

        $name = "ajax_request_access";
        Route::any($name . "/{route_name}", [PermissionController::class, $name])->name($name);
    });

    Route::group(['prefix' => 'logs', 'as' => 'logs.'], function () {
        $name = "email";
        Route::get($name, [DeveloperController::class, $name])->name($name);
    });

    Route::group(['prefix' => "developer", 'as' => "developer."], function () {

        $name = "sql_log";
        Route::get($name, [DeveloperController::class, $name])->name($name);

        $name = "laravel_routes_index";
        Route::get($name, [DeveloperController::class, $name])->name($name);
    });

    $controller_prefix = "settings";
    $controllerClass = SettingController::class;
    $name = "general";
    Route::any($controller_prefix . "/" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);

    Route::get('/phpinfo', function () {
        phpinfo();
    });

    Route::resource('companies', CompanyController::class)->only(['index', 'update']);

    // account

    $controller_prefix = "ledger-accounts";
    $controllerClass = LedgerAccountController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "de_activate";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "set-opening-balance";
    Route::any($controller_prefix . "-" . $name, [$controllerClass, "set_opening_balance"])->name($controller_prefix . "." . $name);
    
    $controller_prefix = "ledger-payments";
    $controllerClass = PaymentController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "csv";
    Route::get($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "pay_for_purchase";
    Route::any($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_pending_payable_amount";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "receive_for_sale";
    Route::any($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "ajax_get_pending_receiveable_amount";
    Route::get($controller_prefix . "-" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
    $name = "pay_for_job_work";
    Route::any($controller_prefix . "-" . $name, [$controllerClass, $name])->name($controller_prefix . "." . $name);

     // Ledger Category]
    $controller_prefix = "ledger-category";
    $controllerClass = LedgerCategoryController::class;
    Route::resource($controller_prefix, $controllerClass);
    $name = "ajax_get";
    Route::get($controller_prefix . "_" . $name . "/{id}", [$controllerClass, $name])->name($controller_prefix . "." . $name);
});

Route::get('verify-otp/{email}', [UserController::class, 'otp_verified_view'])->name('verify.otp')->middleware('auth');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

// show cities based on selected state //
Route::get('/cities/{stateId}', function ($stateId) {

    $cities = City::where('state_id', $stateId)->pluck('name', 'id');

    return response()->json(['cities' => $cities]);
});
// // show cities based on selected state //

// // show cities based on Saved Records in edit case //
Route::get('/cityname/{cityId}', function ($cityId) {

    $cities = City::where('id', $cityId)->pluck('name', 'id');

    return response()->json(['cities' => $cities]);
});
// show cities based on Saved Records in edit case //
Route::group(['prefix' => 'public', 'as' => 'public.'], function () {
    Route::post('ajax_upload', [PublicController::class, 'ajax_upload']);
    Route::post('ajax_upload_base64', [PublicController::class, 'ajax_upload_base64']);
});


Route::get('/storage-test', function () {
    Storage::disk('public')->put('test.txt', 'OK');
    return Storage::url('test.txt');
});
