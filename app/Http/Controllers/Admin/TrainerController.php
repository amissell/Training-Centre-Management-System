<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TrainerRequest;
use App\Models\Trainer;

class TrainerController extends ManagedResourceController
{
    protected string $modelClass = Trainer::class;

    protected string $requestClass = TrainerRequest::class;

    protected string $resource = 'trainers';

    protected string $title = 'Formateurs';

    protected array $fields = ['first_name' => 'Prénom', 'last_name' => 'Nom', 'email' => 'E-mail', 'phone' => 'Téléphone', 'specialty' => 'Spécialité', 'biography' => 'Biographie'];

    protected array $searchFields = ['first_name', 'last_name', 'email', 'specialty'];

    protected array $statuses = ['active', 'inactive', 'archived'];
}
