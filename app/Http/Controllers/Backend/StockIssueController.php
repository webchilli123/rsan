<?php

namespace App\Http\Controllers\Backend;

use App\Helpers\DateUtility;
use App\Models\AutoIncreament;
use App\Models\Item;
use App\Models\JobCard;
use App\Models\JobCardItem;
use App\Models\StockIssue;
use App\Models\StockIssueItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class StockIssueController extends BackendController
{
    public String $routePrefix = "stock-issue";

    public $modelClass = StockIssue::class;

    public function index()
    {
        $conditions = $this->_get_conditions(Route::currentRouteName());

        $records = $this->getPaginagteRecords(
            $this->modelClass::where($conditions)
                ->with([
                    'jobCard',
                    'warehouse',
                    'items.item'
                ])
                ->withSum('items as total_issue_qty', 'qty')
                ->orderBy('id', 'desc'),
            Route::currentRouteName()
        );

        $this->setForView(compact('records'));

        return $this->viewIndex(__FUNCTION__);
    }


    private function _get_conditions($cache_key)
    {
        return $this->getConditions($cache_key, [
            ['field' => 'issue_no', 'type' => 'string', 'view_field' => 'issue_no'],
            ['field' => 'job_card_id', 'type' => 'int', 'view_field' => 'job_card_id'],
            ['field' => 'warehouse_id', 'type' => 'int', 'view_field' => 'warehouse_id'],
        ]);
    }

    public function create()
    {
        $model = new $this->modelClass();
        $model->issue_no = AutoIncreament::getNextCounter(AutoIncreament::TYPE_STOCK_ISSUE);
        $model->issue_date = date(DateUtility::DATE_OUT_FORMAT);

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $this->_set_list_for_form($model);
        $this->setForView(compact("model", "form"));

        return $this->view("form");
    }

    private function _set_list_for_form($model)
    {
        $jobCardList = JobCard::getList("id", "job_no");
        $itemList = Item::getList('id', 'sku');
        $userList = User::getList('id', 'name');
        $warehouseList = Warehouse::getList('id', 'name');

        $this->setForView(compact("warehouseList", "jobCardList", "itemList", "userList"));
    }

    private function _get_comman_validation_rules()
    {
        return [
            'job_card_id' => ['required'],
            'warehouse_id' => ['required'],
            'issue_date' => ['required', 'date'],
            'items' => ['required', 'array'],
            'items.*.item_id' => ['required'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    private function _get_comman_validation_messages()
    {
        return [
            'items.*.item_id.required' => 'Item required',
            'items.*.qty.required' => 'Issue qty required',
        ];
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->_get_comman_validation_rules(),
            $this->_get_comman_validation_messages()
            );
            
            // dd($request->all());

        try {

            DB::beginTransaction();

            // create issue header
            $issue = StockIssue::create([
                'issue_no' => AutoIncreament::getNextCounter(AutoIncreament::TYPE_STOCK_ISSUE),
                'job_card_id' => $validated['job_card_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'issue_date' => $validated['issue_date']
            ]);

            if (!$issue) {
                throw new Exception("Failed to create Stock Issue");
            }

            foreach ($validated['items'] as $row) {

                // // lock job card item
                // $jobItem = JobCardItem::lockForUpdate()
                //     ->where('job_card_id', $validated['job_card_id'])
                //     ->where('raw_item_id', $row['item_id'])
                //     ->firstOrFail();

                // // already issued qty
                // $issuedQty = StockIssueItem::where('item_id', $row['item_id'])
                //     ->whereHas('issue', function ($q) use ($validated) {
                //         $q->where('job_card_id', $validated['job_card_id']);
                //     })
                //     ->sum('qty');

                // $pendingQty = $jobItem->required_qty - $issuedQty;

                // if ($row['qty'] > $pendingQty) {
                //     throw new Exception("Issue qty cannot exceed pending qty");
                // }

                // check warehouse stock
                $stock = WarehouseStock::lockForUpdate()
                    ->where('warehouse_id', $validated['warehouse_id'])
                    ->where('item_id', $row['item_id'])
                    ->first();

                if (!$stock) {
                    throw new Exception("No record found for the selected Warehouse");
                }

                if ($row['qty'] > $stock->qty) {
                    throw new Exception("Not enough stock available Required is " . $row['qty'] . " and Available is " . $stock->qty . "");
                }

                // save issue item
                StockIssueItem::create([
                    'stock_issue_id' => $issue->id,
                    'item_id' => $row['item_id'],
                    'qty' => $row['qty'],
                ]);

                // reduce warehouse stock
                $stock->decrement('qty', $row['qty']);
            }

            AutoIncreament::increaseCounter(AutoIncreament::TYPE_STOCK_ISSUE);

            DB::commit();

            return redirect()
                ->route($this->routePrefix . '.index')
                ->with('success', 'Stock Issued Successfully');
        } catch (Exception $e) {

            DB::rollBack();

            return back()->withInput()->with('fail', $e->getMessage());
        }
    }

    public function getJobCardDetails(Request $request)
    {
        $job_card_id = $request->job_card_id;

        $jobCard = JobCard::with('item')->find($job_card_id);

        return response()->json($jobCard);
    }
}
