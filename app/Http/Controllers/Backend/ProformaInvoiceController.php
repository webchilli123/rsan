<?php

namespace App\Http\Controllers\Backend;

use App\Models\ProformaInvoice;
use Exception;
use App\Events\QuotationCreated;
use App\Helpers\ArrayHelper;
use App\Helpers\DateUtility;
use App\Helpers\FileUtility;
use App\Models\AutoIncreament;
use App\Models\Item;
use App\Models\Lead;
use App\Models\NewQuotationAttachment;
use App\Models\NewQuotationFile;
use App\Models\Party;
use App\Models\ProformaInvoiceItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
// use Defuse\Crypto\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

class ProformaInvoiceController extends BackendController
{
    public String $routePrefix = "proforma-invoice";
    public $modelClass = ProformaInvoice::class;

    public function index()
    {
        $conditions = $this->_get_conditions(Route::currentRouteName());

        $records = $this->getPaginagteRecords($this->modelClass::where($conditions)->with([
            "proformaInvoiceItems",
            "party"
        ]), Route::currentRouteName());

        $partyList = Party::getListCache();

        $this->setForView(compact("records", "partyList"));

        return $this->viewIndex(__FUNCTION__);
    }

    private function _get_conditions($cahe_key)
    {
        $conditions = $this->getConditions($cahe_key, [
            ['field' => 'is_email_sent', 'type' => 'int'],
            ['field' => 'is_new', 'type' => 'int'],
            ['field' => 'pi_no', 'type' => 'int'],
            ['field' => 'party_id', 'type' => ''],
            ['field' => 'status', 'type' => ''],
            ['field' => 'follow_up_user_id', 'type' => ''],
            ['field' => 'follow_up_date', 'type' => 'date'],
            ['field' => 'follow_up_type', 'type' => ''],
            ['field' => 'comments', 'type' => 'string'],
            ['field' => 'customer_name', 'type' => 'string'],
        ]);

        return $conditions;
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $model = new $this->modelClass();
        $model->pi_no = AutoIncreament::getNextCounter(AutoIncreament::TYPE_PROFORMA_INVOICE);
        $model->pi_date = date(DateUtility::DATE_OUT_FORMAT);

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $this->_set_list_for_form($model);

        $this->setForView(compact("model", 'form'));

        return $this->view("form");
    }


    private function _set_list_for_form($model)
    {
        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->party_id) {
            $conditions["or_id"] = $model->party_id;
        }

        $partyList = Party::getList("id", "name", $conditions);

        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->proformaInvoiceItems) {
            foreach ($model->proformaInvoiceItems as $proformaInvoiceItems) {
                $conditions["or_id"][] = $proformaInvoiceItems->item_id;
            }
        }

        $itemList = Item::getList("id", "display_name", $conditions);

        $itemList = array_map('strtoupper', $itemList);

        $userList = User::getList("id");

        $this->setForView(compact('partyList', 'itemList', 'userList'));
    }

    private function _get_comman_validation_rules()
    {
        return [
            'pi_date' => 'required|date',
            'customer_name' => 'nullable|string',
            'customer_email' => 'nullable|email',
            'party_id' => 'nullable|exists:parties,id',
            // 'status' => 'required|string',
            // 'follow_up_user_id ' => 'nullable|integer',
            // 'follow_up_date' => 'nullable|date',
            // 'follow_up_type' => 'nullable',
            'comments' => 'nullable|string',
            'terms' => 'nullable|string',
            'amount' => ['required'],
            'other_charge' => "", // saved as GST
            'receivable_amount' => ['required'],

            "pi_items.*.id" => "",
            "pi_items.*.item_id" => ["required"],
            "pi_items.*.weight" => ["required", "numeric"],
            "pi_items.*.rate" => ["required", "numeric", "min:0", "not_in:0"],
            "pi_items.*.qty" => ["required", "numeric"],
            "pi_items.*.color" => "",
            "pi_items.*.remarks" => "",
            "pi_items.*.amount" => ["required", "numeric"],
        ];
    }

    private function _get_comman_validation_messages()
    {
        return [
            "pi_items.*.item_id.required" => "Item is required",

            "pi_items.*.weight_qty.required" => "Item Weight Qty is required",
            "pi_items.*.weight_qty.numeric" => "Item Weight Qty should be numeric",
            "pi_items.*.weight_qty.min" => "Item Weight Qty should be greter than 0",
            "pi_items.*.weight_qty.not_in" => "Item Weight Qty should be greter than 0",

            "pi_items.*.rate.required" => "Item Rate is required",
            "pi_items.*.rate.numeric" => "Item Rate should be numeric",
            "pi_items.*.rate.min" => "Item Rate should be greter than 0",
            "pi_items.*.rate.not_in" => "Item Rate should be greter than 0",

            "pi_items.*.amount.required" => "Item Amount is required",
            "pi_items.*.amount.numeric" => "Item Amount should be numeric",
            "pi_items.*.amount.min" => "Item Amount should be greter than 0",
            "pi_items.*.amount.not_in" => "Item Amount should be greter than 0",
        ];
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // dd($request->all());
        $rules = array_merge($this->_get_comman_validation_rules(), []);

        $messages = $this->_get_comman_validation_messages();

        $validatedData = $request->validate($rules, $messages);

        // dd($validatedData);

        // $validatedData = array_make_all_values_zero_if_null($validatedData);

        try {
            DB::beginTransaction();

            $arry_helper = new ArrayHelper($validatedData);

            $save_data = $arry_helper->ignoreKeys([
                "pi_items",
            ]);

            $save_data['pi_no'] = AutoIncreament::getNextCounter(AutoIncreament::TYPE_PROFORMA_INVOICE);

            $model = $this->modelClass::create($save_data);
            if (!$model) {
                throw_exception("Fail To Save");
            }

            $this->_afterSave($validatedData, $model);

            AutoIncreament::increaseCounter(AutoIncreament::TYPE_PROFORMA_INVOICE);

            DB::commit();

            return back()->with('success', 'Record created successfully');
        } catch (Exception $ex) {
            DB::rollBack();

            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }

    private function _afterSave($validatedData, ProformaInvoice $model)
    {
        if (!$validatedData['pi_items']) {
            throw new Exception("Items are required");
        }

        // old items with qty
        $not_saved_list = $model->proformaInvoiceItems()
            ->pluck('qty', 'id')
            ->toArray();

        foreach ($validatedData['pi_items'] as $arr) {

            if ($arr['qty'] <= 0) {
                continue;
            }

            $bill_item = $model->proformaInvoiceItems()->find($arr['id']);

            if ($bill_item) {

                $bill_item->update($arr);

                unset($not_saved_list[$arr['id']]);
            } else {

                $saleBillItem = new ProformaInvoiceItem();
                $saleBillItem->fill($arr);
                $bill_item = $model->proformaInvoiceItems()->save($saleBillItem);
            }
        }

        if ($not_saved_list) {

            $not_saved_bill_items = $model->proformaInvoiceItems()
                ->whereIn('id', array_keys($not_saved_list))
                ->get();

            foreach ($not_saved_bill_items as $not_saved_bill_item) {

                $not_saved_bill_item->delete();
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $model = $this->modelClass::with([
            "party",
            "quotationItem"
        ])->findOrFail($id);
        // ś
        // dd($model);

        $form = [
            'url' => route($this->routePrefix . '.update', $id),
            'method' => 'PUT',
        ];

        $quotation_items = $model->quotationItem->toArray();
        // dd($quotation_items);

        $model->date = Carbon::today()->format('d-M-Y');

        $this->_set_list_for_form($model);

        $partyList = Party::getList('id');


        $this->setForView(compact("model", "form", "quotation_items", "partyList"));


        return $this->view("form");
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // dd($request->all());
        $quotation = Quotation::findOrFail($id);

        // Validate request
        $validate_data = $request->validate([
            'date' => 'required|date',
            'is_new' => 'nullable|integer',
            'customer_name' => 'nullable|string',
            'customer_email' => 'nullable|email',
            'party_id' => 'nullable|exists:parties,id',
            'status' => 'required|string',
            'follow_up_user_id' => 'nullable|integer', // Fixed space issue
            'follow_up_date' => 'nullable|date',
            'follow_up_type' => 'nullable|string',
            'comments' => 'nullable|string',
            'terms' => 'nullable|string',
            'amount' => ['required'],
            'other_charge' => "", // saved as GST
            'receivable_amount' => ['required'],

            'quotation_items' => 'nullable|array',
            'quotation_items.item_id.*' => 'required|exists:items,id',
            'quotation_items.price.*' => 'required|numeric|min:1',
            'quotation_items.weight.*' => 'required|numeric|min:1',
            'quotation_items.qty.*' => 'required|numeric|min:1',
            'quotation_items.color.*' => 'nullable|string',
            'quotation_items.remarks.*' => 'nullable|string',
            'quotation_items.amount.*' => 'required|numeric|min:1',

            // 'file.*' => 'file|mimes:pdf,jpg,png|max:2048',
        ]);
        $validate_data['date'] = \Carbon\Carbon::parse($validate_data['date'])->format('Y-m-d');
        $validate_data['follow_up_date'] = \Carbon\Carbon::parse($validate_data['follow_up_date'])->format('Y-m-d');

        try {
            DB::beginTransaction();

            $quotation_items = $validate_data['quotation_items'] ?? [];
            unset($validate_data['quotation_items']);

            $quotation->update($validate_data);

            $new_items = [];
            // dd($quotation_items);
            foreach ($quotation_items as $item) {

                // skip empty rows
                if (empty($item['item_id'])) {
                    continue;
                }

                $new_items[] = [
                    'quotation_id' => $quotation->id,
                    'item_id' => $item['item_id'],
                    'price' => $item['price'] ?? 0,
                    'weight' => $item['weight'] ?? 0,
                    'qty' => $item['qty'] ?? 0,
                    'color' => $item['color'] ?? null,
                    'remarks' => $item['remarks'] ?? null,
                    'amount' => $item['amount'] ?? 0,
                ];
            }

            // purane items delete
            QuotationItem::where('quotation_id', $quotation->id)->delete();

            // naye insert
            if (!empty($new_items)) {
                QuotationItem::insert($new_items);
            }

            // Handle file uploads
            // if ($request->hasFile('file')) {
            //     foreach ($request->file('file') as $file) {
            //         $filename = time() . '_' . $file->getClientOriginalName();
            //         $file->storeAs(NewQuotationFile::getFileSavePath(), $filename, 'public');

            //         NewQuotationFile::create([
            //             'quotation_id' => $quotation->id,
            //             'file' => NewQuotationFile::getFileSavePath() . $filename,
            //         ]);
            //     }
            // }
            // $pdfPath = "files/pdfs/quotation_{$quotation->id}.pdf";
            // $fullPdfPath = public_path($pdfPath);

            // $pdfDirectory = public_path('files/pdfs');
            // if (!file_exists($pdfDirectory)) {
            //     mkdir($pdfDirectory, 0755, true);
            // }

            // if (file_exists($fullPdfPath)) {
            //     unlink($fullPdfPath);
            // }

            // $items = QuotationItem::where('quotation_id', $quotation->id)
            //     ->with('Item')
            //     ->get();
            // $pdf = Pdf::loadView('backend.pdf.quotation', [
            //     'quotation' => $quotation,
            //     'items' => $items
            // ]);

            // $pdf->save($fullPdfPath);

            DB::commit();
            return redirect()->route($this->routePrefix . ".index")->with('success', 'Quotation updated successfully');
        } catch (\Exception $ex) {
            DB::rollBack();

            return back()->withInput()->with('fail', 'Error: ' . $ex->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $model = $this->modelClass::findOrFail($id);
        // dd($model);

        return $this->_destroy($model);
    }
    public function deleteAttachment($id)
    {
        $attachment = NewQuotationFile::findOrFail($id);

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        return response()->json(['message' => 'Attachment deleted successfully']);
    }

    protected function beforeViewRender()
    {
        parent::beforeViewRender();

        $statusList = config('constant.status');
        $followtypeList = config('constant.followuptype');
        $quotationstatusList = config('constant.newquotationstatus');

        $this->setForView(compact(
            'statusList',
            'followtypeList',
            'quotationstatusList'
        ));
    }

    public function print($id)
    {
        $conditions = $this->_get_conditions(Route::currentRouteName());

        $record = $this->modelClass::where($conditions)
            ->where('id', $id)
            ->with(['proformaInvoiceItems', 'party'])
            ->firstOrFail();
            
        $this->setForView(compact('record'));

        return $this->viewIndex('print');
    }
}
