<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StudentRequest;
use App\Models\Student;

class StudentController extends ManagedResourceController
{
    protected string $modelClass = Student::class;

    protected string $requestClass = StudentRequest::class;

    protected string $resource = 'students';

    protected string $title = 'Étudiants';

    protected array $fields = ['first_name' => 'Prénom', 'last_name' => 'Nom', 'email' => 'E-mail', 'phone' => 'Téléphone', 'date_of_birth' => 'Date de naissance', 'address' => 'Adresse', 'emergency_contact_name' => 'Contact d’urgence', 'emergency_contact_phone' => 'Téléphone d’urgence', 'notes' => 'Notes'];

    protected array $searchFields = ['first_name', 'last_name', 'email', 'phone'];

    protected array $statuses = ['active', 'inactive', 'archived'];
}
