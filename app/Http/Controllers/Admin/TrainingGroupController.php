<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TrainingGroupRequest;
use App\Models\Course;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Services\AuditLogger;
use App\Services\TrainingGroupService;
use Illuminate\Http\Request;

class TrainingGroupController extends ManagedResourceController
{
    protected string $modelClass = TrainingGroup::class;

    protected string $requestClass = TrainingGroupRequest::class;

    protected string $resource = 'training-groups';

    protected string $title = 'Groupes de formation';

    protected array $fields = ['code' => 'Code du groupe', 'course_id' => 'Formation', 'trainer_id' => 'Formateur', 'capacity' => 'Capacité', 'start_date' => 'Date de début', 'end_date' => 'Date de fin', 'status' => 'Statut'];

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
        app(AuditLogger::class)->record($request->user(), 'training-groups.created', $group, array_keys($data), $request);

        return redirect()->route('admin.training-groups.show', $group)->with('status', 'Groupe de formation créé.');
    }

    public function update(Request $request, int $id)
    {
        $data = app(TrainingGroupRequest::class)->validated();
        $group = app(TrainingGroupService::class)->update($id, $data);
        app(AuditLogger::class)->record($request->user(), 'training-groups.updated', $group, array_keys($data), $request);

        return redirect()->route('admin.training-groups.show', $group)->with('status', 'Groupe de formation mis à jour.');
    }
}
