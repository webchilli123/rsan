<?php

namespace App\Http\Controllers\Backend;

use App\Helpers\DateUtility;
use App\Models\AutoIncreament;
use App\Models\Bom;
use App\Models\BomItem;
use App\Models\Item;
use App\Models\JobCard;
use App\Models\JobCardItem;
use App\Models\JobCardProcess;
use App\Models\Process;
use App\Models\SaleOrderItem;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class JobCardController extends BackendController
{
    public String $routePrefix = "job-card";

    public $modelClass = JobCard::class;

    public function index()
    {
        $conditions = $this->_get_conditions(Route::currentRouteName());

        $records = $this->getPaginagteRecords(
            $this->modelClass::where($conditions)
                ->with([
                    'processes' => function ($q) {
                        $q->orderBy('sequence');
                    },
                    'processes.process',
                    'assignedUser',
                    'saleOrder',
                    'item',
                    'bom',
                    'jobCardItems.rawItem'
                ])
                ->orderBy('id', 'desc'),
            Route::currentRouteName()
        );

        $this->setForView(compact('records'));
        return $this->viewIndex(__FUNCTION__);
    }

    private function _get_conditions($cache_key)
    {
        return $this->getConditions($cache_key, [
            ['field' => 'job_no', 'type' => 'string', 'view_field' => 'job_no'],
            ['field' => 'serial_number', 'type' => 'string', 'view_field' => 'serial_number'],
            ['field' => 'name', 'type' => 'string', 'view_field' => 'name'],
            ['field' => 'status', 'type' => 'string', 'view_field' => 'status'],
        ]);
    }

    public function create()
    {
        $model = new $this->modelClass();
        $model->job_no = AutoIncreament::getNextCounter(AutoIncreament::TYPE_JOB_CARD);
        $model->start_date = date(DateUtility::DATE_OUT_FORMAT);
        $model->due_date = date(DateUtility::DATE_OUT_FORMAT);

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $this->_set_list_for_form($model);
        $this->setForView(compact("model", "form"));

        return $this->view("form");
    }

    public function edit($id)
    {
        $model = $this->modelClass::with([
            'processes' => function ($q) {
                $q->orderBy('sequence');
            },
            'jobCardItems.rawItem'
        ])->findOrFail($id);

        $form = [
            'url' => route($this->routePrefix . '.update', $id),
            'method' => 'PUT',
        ];

        $this->_set_list_for_form($model);
        $this->setForView(compact("model", "form"));

        return $this->view("form");
    }

    private function _set_list_for_form($model)
    {
        $itemList = Item::getList('id', 'sku');
        $userList = User::getList('id', 'name');
        $processList = Process::get();

        $this->setForView(compact("processList", "itemList", "userList"));
    }

    private function _get_comman_validation_rules()
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'process_id' => ['required', 'array', 'min:1'],
            'process_id.*' => ['required'],
            'sequence' => ['required', 'array', 'min:1'],
            'sequence.*' => ['required', 'numeric', 'min:1'],
            'start_date' => ['required', 'date', 'before_or_equal:due_date'],
            'due_date' => ['required', 'date', 'after_or_equal:start_date'],
            'sale_items' => ['required', 'array'],
            'sale_items.*.sale_order_item_id' => ['nullable'],
            'sale_items.*.item_id' => ['required'],
            'sale_items.*.planned_qty' => ['required', 'numeric', 'min:0.01'],
            'sale_items.*.piece' => ['nullable', 'numeric', 'min:0'],
            'sale_items.*.colour' => ['nullable', 'string', 'max:255'],
            'sale_items.*.estimated_piece' => ['nullable', 'numeric', 'min:0'],
            'sale_items.*.total_piece' => ['nullable', 'numeric', 'min:0'],
            'sale_items.*.actual_piece' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function _get_comman_validation_messages()
    {
        return [
            'name.required' => 'Name required',
            'process_id.required' => 'Select at least one production process',
            'process_id.array' => 'Production processes are invalid',
            'process_id.*.required' => 'Production process selection is invalid',
            'sequence.required' => 'Process sequence is required',
            'sequence.array' => 'Process sequence values are invalid',
            'sequence.*.required' => 'Sequence is required for selected process',
            'sequence.*.numeric' => 'Sequence must be a number',
            'sequence.*.min' => 'Sequence must be at least 1',
            'sale_items.*.item_id.required' => 'Item required',
            'sale_items.*.planned_qty.required' => 'Cut length required',
        ];
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->_get_comman_validation_rules(),
            $this->_get_comman_validation_messages()
        );

        try {
            DB::beginTransaction();

            $saleItems = array_values($validated['sale_items']);
            $row = $saleItems[0];
            $totalPlanned = array_sum(array_map(function($r){ return (float) ($r['planned_qty'] ?? 0); }, $saleItems));
            $jobNo = AutoIncreament::getNextCounter(AutoIncreament::TYPE_JOB_CARD);

            $jobCard = JobCard::create($this->jobCardData($validated, $row, $jobNo) + [
                'job_no' => $jobNo,
                'status' => 'pending',
            ]);

            $this->syncJobCardItems($jobCard, $saleItems);
            $this->syncProcesses($jobCard, $validated, $totalPlanned);

            if (!$jobCard) {
                throw new Exception("Failed to create Job Card");
            }

            AutoIncreament::increaseCounter(AutoIncreament::TYPE_JOB_CARD);

            DB::commit();

            return redirect()
                ->route($this->routePrefix . '.index')
                ->with('success', 'Job Cards created successfully');
        } catch (Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('fail', $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate(
            $this->_get_comman_validation_rules(),
            $this->_get_comman_validation_messages()
        );

        try {
            DB::beginTransaction();

            $jobCard = $this->modelClass::findOrFail($id);
            $saleItems = array_values($validated['sale_items']);
            $row = array_shift($saleItems);
            $totalPlanned = array_sum(array_map(function($r){ return (float) ($r['planned_qty'] ?? 0); }, array_merge([$row], $saleItems)));

            $jobCard->fill($this->jobCardData($validated, $row, $jobCard->job_no));
            $jobCard->save();

            $jobCard->processes()->delete();
            $this->syncJobCardItems($jobCard, array_merge([$row], $saleItems));
            $this->syncProcesses($jobCard, $validated, $totalPlanned);

            DB::commit();

            return redirect()
                ->route($this->routePrefix . '.index')
                ->with('success', 'Job Card updated successfully');
        } catch (Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('fail', $e->getMessage());
        }
    }

    private function jobCardData(array $validated, array $row, string $jobNo): array
    {
        return [
            'serial_number' => $jobNo,
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'due_date' => $validated['due_date'],
            'sale_order_id' => null,
            'sale_order_item_id' => null,
            'item_id' => $row['item_id'],
            'planned_qty' => $row['planned_qty'],
            'piece' => $row['piece'] ?? null,
            'colour' => $row['colour'] ?? null,
            'estimated_piece' => $row['estimated_piece'] ?? null,
            'total_piece' => $row['total_piece'] ?? null,
            'actual_piece' => $row['actual_piece'] ?? null,
        ];
    }

    private function syncProcesses(JobCard $jobCard, array $validated, $plannedQty): void
    {
        if (empty($validated['process_id'])) {
            return;
        }

        $sequences = array_filter($validated['sequence'] ?? [], function ($value) {
            return $value !== null && $value !== '';
        });

        if (empty($sequences)) {
            return;
        }

        $firstSequence = min($sequences);

        foreach ($validated['process_id'] as $processId) {
            if (!isset($sequences[$processId])) {
                continue;
            }

            JobCardProcess::create([
                'job_card_id' => $jobCard->id,
                'process_id' => $processId,
                'sequence' => $sequences[$processId],
                'received_qty' => $sequences[$processId] == $firstSequence ? $plannedQty : 0,
                'status' => 'pending'
            ]);
        }
    }

    private function syncJobCardItems(JobCard $jobCard, array $rows): void
    {
        $jobCard->jobCardItems()->delete();

        foreach ($rows as $row) {
            JobCardItem::create([
                'job_card_id' => $jobCard->id,
                'raw_item_id' => $row['item_id'],
                'qty_per_unit' => 0,
                'required_qty' => $row['required_qty'] ?? 0,
                'planned_qty' => $row['planned_qty'],
                'piece' => $row['piece'] ?? null,
                'colour' => $row['colour'] ?? null,
                'estimated_piece' => $row['estimated_piece'] ?? null,
                'total_piece' => $row['total_piece'] ?? null,
                'actual_piece' => $row['actual_piece'] ?? null,
            ]);
        }
    }

    public function saleOrderItems($sale_order_id)
    {
        $items = SaleOrderItem::with('item.unit')
            ->where('sale_order_id', $sale_order_id)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => $row->id,
                    'item_id' => $row->item_id,
                    'item_name' => $row->item->sku ?? '',
                    'unit' => $row->item->unit->code ?? '',
                    'pending_qty' => $row->required_qty - $row->sent_qty,
                    'rate' => $row->rate,
                ];
            });

        return response()->json(['data' => $items]);
    }

    public function bomList($item_id)
    {
        $boms = Bom::where("item_id", $item_id)
            ->where("is_active", 1)
            ->get(["id", "name"]);

        return response()->json([
            'status' => true,
            'data' => $boms
        ]);
    }

    public function bomItems($bom_id, $qty)
    {
        $items = BomItem::where("bom_id", $bom_id)
            ->with("item", "bom", "item.warehouseStocks")
            ->get()
            ->map(function ($row) use ($qty) {
                $row->required_qty = $row->total_qty * $qty;
                return $row;
            });

        return response()->json([
            'status' => true,
            'data' => $items
        ]);
    }

    public function print($id)
    {
        $model = $this->modelClass::with([
            'item',
            'jobCardItems.rawItem.unit',
            'processes' => function ($q) {
                $q->orderBy('sequence');
            },
            'processes.process',
        ])->findOrFail($id);

        $this->setForView(compact("model"));

        return $this->view(__FUNCTION__);
    }

    public function sendProcess(Request $request)
    {
        $process = JobCardProcess::find($request->process_id);

        $sendQty = (int) $request->send_qty;

        if (!$process) {
            return response()->json(['status' => false, 'message' => 'Invalid process']);
        }

        if ($sendQty <= 0) {
            return response()->json([
                'status' => false,
                'message' => 'Please enter quantity'
            ]);
        }

        $jobCardItemId = $request->job_card_item_id ?? null;

        $res = $this->handleSendProcess($process, $sendQty, $jobCardItemId);

        if ($res['status']) {
            return response()->json(['status' => true, 'message' => $res['message']]);
        }

        return response()->json(['status' => false, 'message' => $res['message']]);
    }

    public function createAndSendProcess(Request $request)
    {
        $jobCardId = $request->job_card_id;
        $sendQty = (int) $request->send_qty;

        $jobCard = JobCard::with('jobCardItems')->find($jobCardId);

        if (!$jobCard) {
            return response()->json(['status' => false, 'message' => 'Invalid Job Card']);
        }

        // if there are existing processes, use the first one
        $process = JobCardProcess::where('job_card_id', $jobCard->id)->orderBy('sequence')->first();

        if (!$process) {
            // create a default process entry using the first available Process
            $defaultProcess = Process::orderBy('id')->first();

            $totalPieces = (int) $jobCard->jobCardItems->sum('piece');
            if ($totalPieces <= 0) {
                $totalPieces = (int) $jobCard->jobCardItems->sum('planned_qty');
            }

            $process = JobCardProcess::create([
                'job_card_id' => $jobCard->id,
                'process_id' => $defaultProcess?->id,
                'sequence' => 1,
                'received_qty' => $totalPieces,
                'status' => 'pending'
            ]);
        }


        $jobCardItemId = $request->job_card_item_id ?? null;

        if ($sendQty <= 0) {
            return response()->json(['status' => false, 'message' => 'Please enter quantity']);
        }

        $res = $this->handleSendProcess($process, $sendQty, $jobCardItemId);

        if ($res['status']) {
            return response()->json(['status' => true, 'message' => $res['message']]);
        }

        return response()->json(['status' => false, 'message' => $res['message']]);
    }

    private function handleSendProcess(JobCardProcess $process, int $sendQty, $jobCardItemId = null): array
    {
        // If a specific job card item is specified, validate against that item's pending qty
        if ($jobCardItemId) {
            $jobCardItem = JobCardItem::find($jobCardItemId);
            if (!$jobCardItem) {
                return ['status' => false, 'message' => 'Invalid job card item'];
            }

            $itemReceived = (int) ($jobCardItem->piece ?? $jobCardItem->planned_qty ?? 0);
            $itemSentExisting = (int) ($jobCardItem->sent_qty ?? 0);
            $itemPending = $itemReceived - $itemSentExisting;

            if ($sendQty > $itemPending) {
                return ['status' => false, 'message' => 'Cannot send more than pending quantity for this item'];
            }

            // record per-item sent qty
            $jobCardItem->sent_qty = $itemSentExisting + $sendQty;
            $jobCardItem->save();

        } else {
            // No specific item: validate against process-level pending
            $pending = ($process->received_qty ?? 0) - ($process->send_qty ?? 0);
            if ($sendQty > $pending) {
                return ['status' => false, 'message' => 'Cannot send more than pending quantity'];
            }
        }

        // Update process send total from sum of item sent_qty to keep in sync
        // First increment process->send_qty by requested amount to preserve historical behaviour
        $process->send_qty = ($process->send_qty ?? 0) + $sendQty;

        // Ensure process->send_qty is at least the sum of item sent_qty values
        $sumItemSent = JobCardItem::where('job_card_id', $process->job_card_id)->sum('sent_qty');
        if ($sumItemSent > $process->send_qty) {
            $process->send_qty = $sumItemSent;
        }

        // Determine status based on received vs sent
        if (($process->received_qty ?? 0) > 0 && $process->send_qty >= ($process->received_qty ?? 0)) {
            $process->status = 'completed';
        } else {
            $process->status = 'running';
        }

        $process->save();

        $nextProcess = JobCardProcess::where('job_card_id', $process->job_card_id)
            ->where('sequence', '>', $process->sequence)
            ->orderBy('sequence')
            ->first();

        if ($nextProcess) {
            $nextProcess->received_qty += $sendQty;

            if ($nextProcess->send_qty < $nextProcess->received_qty) {
                $nextProcess->status = 'running';
            }
            $nextProcess->save();
        } else {
            $jobCard = JobCard::find($process->job_card_id);

            $jobCard->completed_qty += $sendQty;

            if ($jobCard->completed_qty >= $jobCard->planned_qty) {
                $jobCard->status = 'completed';
            } else {
                $jobCard->status = 'partial';
            }

            $jobCard->save();
        }

        return ['status' => true, 'message' => 'Quantity sent successfully'];
    }
}
