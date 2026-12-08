<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StudentRequest;
use App\Models\Student;

class StudentController extends ManagedResourceController
{
    protected string $modelClass = Student::class;

    protected string $requestClass = StudentRequest::class;

    protected string $resource = 'students';

    protected string $title = 'Students';

    protected array $fields = ['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'phone' => 'Phone', 'date_of_birth' => 'Date of birth', 'address' => 'Address', 'emergency_contact_name' => 'Emergency contact', 'emergency_contact_phone' => 'Emergency phone', 'notes' => 'Notes'];

    protected array $searchFields = ['first_name', 'last_name', 'email', 'phone'];

    protected array $statuses = ['active', 'inactive', 'archived'];
}
