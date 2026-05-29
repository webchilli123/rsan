<?php

namespace App\Http\Controllers\Backend;

use App\Helpers\DateUtility;
use App\Models\Complaint;
use App\Models\Followup;
use App\Models\JobOrder;
use App\Models\NewComplaint;
use App\Models\NewQuotation;
use App\Models\Party;
use App\Models\ProformaInvoice;
use App\Models\PurchaseBill;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\SaleBill;
use App\Models\SaleReturn;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends BackendController
{
    public String $routePrefix = "dashboard";

    public function index()
    {
        $auth_user = Auth::user();

        if ($auth_user->isAdmin()) {
            return $this->admin();
        } else {
            return $this->other();
        }
    }

    public function admin()
    {
        $duration_type_list = [
            0 => "Today",
            'yesterday' => "Yesterday",
            'last_7_days' => "Last 7 Days",
            'last_15_days' => "Last 15 Days",
            'last_30_days' => "Last 30 Days",
            'last_60_days' => "Last 60 Days",
            'last_90_days' => "Last 90 Days",
            'this_month' => "This Month",
            'this_year' => "This Year",
        ];

        $this->setForView(compact("duration_type_list"));

        return $this->view(__FUNCTION__);
    }

    public function other()
    {
        $auth_user = Auth::user();

        // dd($auth_user['id']);

         $today = Carbon::today();
        $tomorrow = Carbon::today()->addDays(1);
        $next7 = Carbon::today()->addDays(7);
        $activeQuotationStatuses = ['pending', 'follow_up'];
        $activePurchaseOrderStatuses = ['pending', 'follow_up'];

        // 1. Today's Quotations
        $todayLeads = Quotation::where('follow_up_user_id', $auth_user['id'])
                            ->whereDate('follow_up_date', $today)
                            ->whereIn('status', $activeQuotationStatuses)
                            ->orderBy('follow_up_date','desc')->get();

        // 2. Missing Quotations (follow-up date < today and still not done)
        $missingLeads = Quotation::where('follow_up_user_id', $auth_user['id'])
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<', $today)
            ->whereIn('status', $activeQuotationStatuses)
            ->orderBy('follow_up_date','desc')
            ->limit(10)
            ->get();

        // 3. Next 7 days Quotations
        $nextDaysLeads = Quotation::where('follow_up_user_id', $auth_user['id'])
            ->whereNotNull('follow_up_date')
            ->whereBetween('follow_up_date', [$tomorrow, $next7])
            ->whereIn('status', $activeQuotationStatuses)
            ->orderBy('follow_up_date','desc')
            ->get();

        // Purchase Order follow-ups
        $todayPurchaseOrders = PurchaseOrder::where('follow_up_user_id', $auth_user['id'])
            ->whereDate('follow_up_date', $today)
            ->whereIn('status', $activePurchaseOrderStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->with('party')
            ->get();

        $missingPurchaseOrders = PurchaseOrder::where('follow_up_user_id', $auth_user['id'])
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<', $today)
            ->whereIn('status', $activePurchaseOrderStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->limit(10)
            ->with('party')
            ->get();

        $nextDaysPurchaseOrders = PurchaseOrder::where('follow_up_user_id', $auth_user['id'])
            ->whereNotNull('follow_up_date')
            ->whereBetween('follow_up_date', [$tomorrow, $next7])
            ->whereIn('status', $activePurchaseOrderStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->with('party')
            ->get();

        $followtypeList = config('constant.followuptype');
        $statusList = config('constant.newquotationstatus');
        $tParties = Party::count();
        $tQuotations = Quotation::count();
        $tPurchaseOrders = PurchaseOrder::count();
        $quotationFollowUpCounters = [
            'today' => $todayLeads->count(),
            'next_7_days' => $nextDaysLeads->count(),
            'missing' => $missingLeads->count(),
        ];
        $purchaseOrderFollowUpCounters = [
            'today' => $todayPurchaseOrders->count(),
            'next_7_days' => $nextDaysPurchaseOrders->count(),
            'missing' => $missingPurchaseOrders->count(),
        ];

        $this->setForView(compact(
            "tQuotations",
            "tPurchaseOrders",
            "tParties",
            "todayLeads",
            "missingLeads",
            "nextDaysLeads",
            "todayPurchaseOrders",
            "missingPurchaseOrders",
            "nextDaysPurchaseOrders",
            "followtypeList",
            "statusList",
            "quotationFollowUpCounters",
            "purchaseOrderFollowUpCounters"
        ));

        return $this->view(__FUNCTION__);
    }

    public function ajax_admin_role_counters($duration_type)
    {
        $date = date(DateUtility::DATE_FORMAT);
        if ($duration_type == "yesterday") {
            $date = DateUtility::change($date, -1, DateUtility::DAYS, DateUtility::DATE_FORMAT);
        } else if ($duration_type == "last_7_days") {
            $date = DateUtility::change($date, -7, DateUtility::DAYS, DateUtility::DATE_FORMAT);
        } else if ($duration_type == "last_15_days") {
            $date = DateUtility::change($date, -15, DateUtility::DAYS, DateUtility::DATE_FORMAT);
        } else if ($duration_type == "last_30_days") {
            $date = DateUtility::change($date, -30, DateUtility::DAYS, DateUtility::DATE_FORMAT);
        } else if ($duration_type == "last_60_days") {
            $date = DateUtility::change($date, -60, DateUtility::DAYS, DateUtility::DATE_FORMAT);
        } else if ($duration_type == "last_90_days") {
            $date = DateUtility::change($date, -90, DateUtility::DAYS, DateUtility::DATE_FORMAT);
        } else if ($duration_type == "this_month") {
            $date = date("Y-m-01");
        } else if ($duration_type == "this_year") {
            $date = date("Y-01-01");
        }

        $tParties = Party::count();
        $tQuotations = Quotation::count();
        $tPurchaseOrders = PurchaseOrder::count();

        $auth_user = Auth::user();

        $today = Carbon::today();
        $tomorrow = Carbon::today()->addDays(1);
        $next7 = Carbon::today()->addDays(7);
        $activeQuotationStatuses = ['pending', 'follow_up'];
        $activePurchaseOrderStatuses = ['pending', 'follow_up'];

        // 1. Today's Quotations
        $todayLeads = Quotation::with(['latestFollowUp', 'party'])
            ->whereDate('follow_up_date', $today)
            ->whereNotNull('follow_up_date')
            ->whereIn('status', $activeQuotationStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->get();


        // 2. Missing Quotations (follow-up date < today and still not done)

        $missingLeads = Quotation::with(['latestFollowUp', 'party'])
            ->whereDate('follow_up_date', '<', $today)
            ->whereNotNull('follow_up_date')
            ->whereIn('status', $activeQuotationStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->limit(20)
            ->get();


        // 3. Next 7 days Quotations

        $nextDaysLeads = Quotation::with(['latestFollowUp', 'party'])
            ->whereBetween('follow_up_date', [$tomorrow, $next7])
            ->whereNotNull('follow_up_date')
            ->whereIn('status', $activeQuotationStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->get();

        // Purchase Order follow-ups
        $todayPurchaseOrders = PurchaseOrder::with('party')
            ->where('follow_up_user_id', $auth_user['id'])
            ->whereDate('follow_up_date', $today)
            ->whereIn('status', $activePurchaseOrderStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->get();

        $missingPurchaseOrders = PurchaseOrder::with('party')
            ->where('follow_up_user_id', $auth_user['id'])
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<', $today)
            ->whereIn('status', $activePurchaseOrderStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->limit(20)
            ->get();

        $nextDaysPurchaseOrders = PurchaseOrder::with('party')
            ->where('follow_up_user_id', $auth_user['id'])
            ->whereNotNull('follow_up_date')
            ->whereBetween('follow_up_date', [$tomorrow, $next7])
            ->whereIn('status', $activePurchaseOrderStatuses)
            ->orderBy('follow_up_date', 'desc')
            ->get();

        $followtypeList = config('constant.followuptype');
        $statusList = config('constant.newquotationstatus');
        $quotationFollowUpCounters = [
            'today' => $todayLeads->count(),
            'next_7_days' => $nextDaysLeads->count(),
            'missing' => $missingLeads->count(),
        ];
        $purchaseOrderFollowUpCounters = [
            'today' => $todayPurchaseOrders->count(),
            'next_7_days' => $nextDaysPurchaseOrders->count(),
            'missing' => $missingPurchaseOrders->count(),
        ];

        $this->setForView(compact(
            "tQuotations",
            "tPurchaseOrders",
            "tParties",
            "todayLeads",
            "missingLeads",
            "nextDaysLeads",
            "todayPurchaseOrders",
            "missingPurchaseOrders",
            "nextDaysPurchaseOrders",
            "followtypeList",
            "statusList",
            "quotationFollowUpCounters",
            "purchaseOrderFollowUpCounters"
        ));

        return $this->view(__FUNCTION__);
    }
    // public String $routePrefix = "dashbaord";

    // public function index()
    // {
    //     $view_name = "admin";

    //     $msg = "Comming Soon";

    //     $this->setForView(compact("view_name", "msg"));

    //     return $this->view($view_name);
    // }
}
