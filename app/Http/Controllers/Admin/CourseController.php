<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CourseRequest;
use App\Models\Course;

class CourseController extends ManagedResourceController
{
    protected string $modelClass = Course::class;

    protected string $requestClass = CourseRequest::class;

    protected string $resource = 'courses';

    protected string $title = 'Courses';

    protected array $fields = ['name' => 'Course name', 'description' => 'Description', 'duration_hours' => 'Duration (hours)', 'default_price' => 'Price (MAD)'];

    protected array $searchFields = ['name', 'description'];

    protected array $statuses = ['active', 'inactive', 'archived'];

    protected function prepare(array $data): array
    {
        return $data + ['currency_code' => 'MAD'];
    }
}
