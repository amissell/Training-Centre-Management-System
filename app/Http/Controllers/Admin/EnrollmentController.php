<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeEnrollmentStatusRequest;
use App\Http\Requests\Admin\CreateEnrollmentRequest;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TrainingGroup;
use App\Services\AuditLogger;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Request $r)
    {
        $items = Enrollment::with(['student', 'trainingGroup.course'])->when($r->filled('q'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('first_name', 'like', '%'.$r->q.'%')->orWhere('last_name', 'like', '%'.$r->q.'%')))->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))->latest('id')->paginate(15)->withQueryString();

        return view('admin.enrollments.index', compact('items'));
    }

    public function create()
    {
        return view('admin.enrollments.form', ['students' => Student::where('status', 'active')->orderBy('first_name')->get(), 'groups' => TrainingGroup::with('course')->whereIn('status', ['planned', 'active'])->orderBy('code')->get()]);
    }

    public function store(CreateEnrollmentRequest $request, EnrollmentService $service, AuditLogger $audit)
    {
        $enrollment = $service->enroll((int) $request->student_id, (int) $request->training_group_id, $request->status);
        $audit->record($request->user(), 'enrollment.created', $enrollment, ['student_id', 'training_group_id', 'status', 'agreed_price'], $request);

        return redirect()->route('admin.enrollments.show', $enrollment)->with('status', 'Inscription enregistrée.');
    }

    public function show(int $id)
    {
        $item = Enrollment::with(['student', 'trainingGroup.course', 'payments.paymentMethod', 'attendanceRecords.trainingSession'])->findOrFail($id);

        return view('admin.enrollments.show', compact('item'));
    }

    public function status(ChangeEnrollmentStatusRequest $request, int $id, EnrollmentService $service, AuditLogger $audit)
    {
        $enrollment = $service->changeStatus($id, $request->validated('status'));
        $audit->record($request->user(), 'enrollment.status_changed', $enrollment, ['status'], $request);

        return back()->with('status', 'Statut de l’inscription mis à jour.');
    }
}
