<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ClassroomRequest;
use App\Models\Classroom;

class ClassroomController extends ManagedResourceController
{
    protected string $modelClass = Classroom::class;

    protected string $requestClass = ClassroomRequest::class;

    protected string $resource = 'classrooms';

    protected string $title = 'Classrooms';

    protected array $fields = ['name' => 'Room name', 'code' => 'Room code', 'capacity' => 'Capacity', 'status' => 'Status'];

    protected array $searchFields = ['name', 'code'];

    protected array $statuses = ['active', 'inactive'];
}
