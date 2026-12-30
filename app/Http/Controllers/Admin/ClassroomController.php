<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ClassroomRequest;
use App\Models\Classroom;

class ClassroomController extends ManagedResourceController
{
    protected string $modelClass = Classroom::class;

    protected string $requestClass = ClassroomRequest::class;

    protected string $resource = 'classrooms';

    protected string $title = 'Salles de formation';

    protected array $fields = ['name' => 'Nom de la salle', 'code' => 'Code de la salle', 'capacity' => 'Capacité', 'status' => 'Statut'];

    protected array $searchFields = ['name', 'code'];

    protected array $statuses = ['active', 'inactive'];
}
