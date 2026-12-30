<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DirectoryFilterRequest;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

abstract class ManagedResourceController extends Controller
{
    protected string $modelClass;

    protected string $requestClass;

    protected string $resource;

    protected string $title;

    protected array $fields = [];

    protected array $searchFields = [];

    protected array $statuses = [];

    public function index(DirectoryFilterRequest $request)
    {
        $query = ($this->modelClass)::query();
        if ($this->resource === 'training-groups') {
            $query->with(['course', 'trainer']);
        }
        if ($request->filled('q')) {
            $query->where(function ($builder) use ($request): void {
                foreach ($this->searchFields as $index => $field) {
                    $index ? $builder->orWhere($field, 'like', '%'.$request->string('q').'%') : $builder->where($field, 'like', '%'.$request->string('q').'%');
                }
            });
        }
        if ($request->filled('status') && in_array('status', $this->modelClass::query()->getConnection()->getSchemaBuilder()->getColumnListing((new $this->modelClass)->getTable()), true)) {
            $query->where('status', $request->string('status'));
        }
        $items = $query->latest('id')->paginate(15)->withQueryString();

        return view('admin.managed.index', ['items' => $items, 'title' => $this->title, 'resource' => $this->resource, 'fields' => $this->fields, 'statuses' => $this->statuses]);
    }

    public function create()
    {
        return view('admin.managed.form', ['item' => new $this->modelClass, 'title' => 'Create '.$this->title, 'resource' => $this->resource, 'fields' => $this->fields, 'statuses' => $this->statuses, 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        $data = app($this->requestClass)->validated();
        $item = ($this->modelClass)::query()->create($this->prepare($data));
        app(AuditLogger::class)->record($request->user(), $this->resource.'.created', $item, array_keys($data), $request);

        return redirect()->route('admin.'.$this->resource.'.show', $item)->with('status', $this->title.' created.');
    }

    public function show(int $id)
    {
        $item = ($this->modelClass)::query()->findOrFail($id);
        foreach (['course', 'trainer', 'enrollments.student', 'enrollments.attendanceRecords.trainingSession', 'enrollments.payments', 'payments', 'sessions.trainingGroup.course', 'sessions.classroom', 'sessions.trainer', 'trainingGroups.course', 'trainingGroups.trainer', 'trainingGroups.sessions.classroom', 'trainingGroups.enrollments.student'] as $relation) {
            if (method_exists($item, explode('.', $relation)[0])) {
                $item->loadMissing($relation);
            }
        }

        return view('admin.managed.show', ['item' => $item, 'title' => $this->title, 'resource' => $this->resource, 'fields' => $this->fields, 'statuses' => $this->statuses]);
    }

    public function edit(int $id)
    {
        return view('admin.managed.form', ['item' => ($this->modelClass)::query()->findOrFail($id), 'title' => 'Edit '.$this->title, 'resource' => $this->resource, 'fields' => $this->fields, 'statuses' => $this->statuses, 'options' => $this->options()]);
    }

    public function update(Request $request, int $id)
    {
        $item = ($this->modelClass)::query()->findOrFail($id);
        $item->fill($this->prepare(app($this->requestClass)->validated()));
        $changedFields = array_keys($item->getDirty());
        $item->save();
        app(AuditLogger::class)->record($request->user(), $this->resource.'.updated', $item, $changedFields, $request);

        return redirect()->route('admin.'.$this->resource.'.show', $item)->with('status', $this->title.' updated.');
    }

    public function archive(Request $request, int $id)
    {
        $item = ($this->modelClass)::query()->findOrFail($id);
        $item->status = in_array('archived', $this->statuses, true) ? 'archived' : 'inactive';
        $item->save();
        app(AuditLogger::class)->record($request->user(), $this->resource.'.archived', $item, ['status'], $request);

        return redirect()->route('admin.'.$this->resource.'.show', $item)->with('status', $this->title.' archived.');
    }

    protected function prepare(array $data): array
    {
        return $data;
    }

    protected function options(): array
    {
        return [];
    }
}
