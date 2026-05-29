<?php

namespace App\Http\Controllers\Backend;

use App\Models\State;
use App\Models\EmployeeDocumentFile;
use App\Models\DocumentFile;
use App\Models\City;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Type;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class EmployeeController extends BackendController
{
    public String $routePrefix = "employee";

    protected $modelClass = Employee::class;

    public function index()
    {
        $cache_key_prefix = Route::currentRouteName();

        $builder = $this->_getBuildeForIndex($cache_key_prefix);

        $records = $this->getPaginagteRecords($builder, $cache_key_prefix);

        $this->setForView(compact("records"));

        return $this->viewIndex(__FUNCTION__);
    }

    private function _getBuildeForIndex($cache_key_prefix, $apply_sort = true)
    {
        $cache_key = $cache_key_prefix . "-index";

        $conditions = $this->getConditions($cache_key, [
            ["field" => "name", "type" => "string", "view_field" => "name"],
            ["field" => "type", "type" => "string", "view_field" => "type"],
            ["field" => "is_active", "type" => "", "view_field" => "is_active"],
        ]);

        $builder = $this->modelClass::where($conditions);

        if ($apply_sort) {
            $cache_key_for_sort = $cache_key_prefix . "-index-extra-params";

            $clear_cache = request('is_sort_clear', false);

            $sort_params = $this->getRequestData($cache_key_for_sort, [
                ["key" => "sort_by", "default" => "id"],
                ["key" => "sort_dir", "default" => "DESC"],
            ], $clear_cache);

            $builder->orderBy($sort_params['sort_by'], $sort_params['sort_dir']);
        }

        return $builder;
    }

    public function create()
    {
        $this->beforeCreate();

        $model = new $this->modelClass();

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $model->is_active = 1;

        $departments = Department::getList("id", "name");
        $designations = Designation::getList("id", "name");
        $states = State::getList("id", "name");

        $records = [
            'departments' =>  $departments,
            'designations' =>  $designations,
            'states' =>  $states,
        ];

        $this->setForView(compact("model", 'form', 'records'));

        return $this->view("form");
    }

    private function _get_common_validation_rules($id = null)
    {
        $emailRule  = 'nullable|email|unique:employees,email';
        $mobileRule = 'required|digits_between:10,12|unique:employees,mobile';

        // 🔁 If update, ignore current record
        if ($id) {
            $emailRule  .= ',' . $id;
            $mobileRule .= ',' . $id;
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'mobile' => $mobileRule,

            'department_id' => ['required', 'exists:departments,id'],
            'designation_id' => ['required', 'exists:designations,id'],

            'current_state_id' => ['required'],
            'current_city_id' => ['required'],
            // 'permanent_state_id' => ['required'],
            // 'permanent_city_id' => ['required'],

            // 'image' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'is_active' => ['nullable', 'in:0,1'],
        ];
    }


    private function _get_common_validation_messages()
    {
        return [
            'name.required' => 'Employee name is required',
            'email.required' => 'Email is required',
            'email.unique' => 'Email already exists',
            'mobile.required' => 'Mobile number is required',
            'mobile.unique' => 'Mobile number already exists',

            'department_id.required' => 'Department is required',
            'designation_id.required' => 'Designation is required',

            'current_state_id.required' => 'Current state is required',
            'current_city_id.required' => 'Current city is required',
            'permanent_state_id.required' => 'Permanent state is required',
            'permanent_city_id.required' => 'Permanent city is required',
        ];
    }


    public function store(Request $request)
    {

        $validatedData = $request->validate(
            $this->_get_common_validation_rules(),
            $this->_get_common_validation_messages()
        );

        DB::beginTransaction();

        try {
            $model = $this->modelClass::create($validatedData);

            if ($request->hasFile('image')) {

                $file = $request->file('image');
                $filepath = $file->store('documents');

                $documentFile = DocumentFile::create([
                    'type_id' => $request->type_id,
                    'file' => $filepath,
                    'filename' => $file->getClientOriginalName(),
                    'ext' => $file->extension(),
                    'file_size_in_mb' => $file->getSize() / 1024 / 1024,
                ]);

                EmployeeDocumentFile::create([
                    'employee_id' => $model->id,
                    'document_file_id' => $documentFile->id,
                ]);
            }

            DB::commit();

            return $this->afterSave($model);
        } catch (Exception $ex) {
            DB::rollBack();

            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }

    public function edit($id)
    {
        $model = $this->modelClass::findOrFail($id);

        $form = [
            'url' => route($this->routePrefix . '.update', $id),
            'method' => 'PUT',
        ];

        $cityName = City::findOrFail($model->current_city_id);

        $cities = $cityName->name;

        $departments = Department::getList("id", "name");
        $designations = Designation::getList("id", "name");
        $states = State::getList("id", "name");

        $records = [
            'departments' =>  $departments,
            'designations' =>  $designations,
            'states' =>  $states,
            'cities' =>  $cityName,
        ];

        $this->setForView(compact("model", "form", 'records'));

        return $this->view("form");
    }

    public function update(Request $request, $id)
    {
        $model = $this->modelClass::findOrFail($id);

        $validatedData = $request->validate(
            $this->_get_common_validation_rules($id),
            $this->_get_common_validation_messages()
        );

        DB::beginTransaction();

        try {
            $model->update($validatedData);

            DB::commit();
        } catch (Exception $ex) {
            DB::rollBack();

            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }
}
