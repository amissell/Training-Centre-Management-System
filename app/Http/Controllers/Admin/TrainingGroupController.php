<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TrainingGroupRequest;
use App\Models\Course;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Services\TrainingGroupService;
use Illuminate\Http\Request;

class TrainingGroupController extends ManagedResourceController
{
    protected string $modelClass = TrainingGroup::class;

    protected string $requestClass = TrainingGroupRequest::class;

    protected string $resource = 'training-groups';

    protected string $title = 'Training groups';

    protected array $fields = ['code' => 'Group code', 'course_id' => 'Course', 'trainer_id' => 'Trainer', 'capacity' => 'Capacity', 'start_date' => 'Start date', 'end_date' => 'End date', 'status' => 'Status'];

    protected array $searchFields = ['code'];

    protected array $statuses = ['planned', 'active', 'completed', 'cancelled'];

    protected function options(): array
    {
        return ['course_id' => Course::where('status', 'active')->orderBy('name')->pluck('name', 'id')->all(), 'trainer_id' => Trainer::where('status', 'active')->orderBy('first_name')->get()->mapWithKeys(fn ($t) => [$t->id => $t->first_name.' '.$t->last_name])->all()];
    }

    public function store(Request $request)
    {
        $data = app(TrainingGroupRequest::class)->validated();
        $group = app(TrainingGroupService::class)->create($data);
        app(\App\Services\AuditLogger::class)->record($request->user(), 'training-groups.created', $group, array_keys($data), $request);

        return redirect()->route('admin.training-groups.show', $group)->with('status', 'Training group created.');
    }

    public function update(Request $request, int $id)
    {
        $data = app(TrainingGroupRequest::class)->validated();
        $group = app(TrainingGroupService::class)->update($id, $data);
        app(\App\Services\AuditLogger::class)->record($request->user(), 'training-groups.updated', $group, array_keys($data), $request);

        return redirect()->route('admin.training-groups.show', $group)->with('status', 'Training group updated.');
    }
}
