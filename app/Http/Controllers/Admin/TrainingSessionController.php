<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompleteTrainingSessionRequest;
use App\Http\Requests\Admin\ScheduleFilterRequest;
use App\Http\Requests\Admin\TrainingSessionRequest;
use App\Models\Classroom;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Services\AuditLogger;
use App\Services\TrainingSessionService;
use Illuminate\Http\Request;

class TrainingSessionController extends Controller
{
    public function index(ScheduleFilterRequest $r)
    {
        $items = TrainingSession::with(['trainingGroup.course', 'trainer', 'classroom'])->when($r->filled('from'), fn ($q) => $q->whereDate('starts_at', '>=', $r->from))->when($r->filled('to'), fn ($q) => $q->whereDate('starts_at', '<=', $r->to))->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))->orderBy('starts_at')->paginate(20)->withQueryString();

        return view('admin.schedules.index', compact('items'));
    }

    public function create()
    {
        return view('admin.schedules.form', ['item' => new TrainingSession, 'groups' => TrainingGroup::with('trainer', 'course')->whereIn('status', ['planned', 'active'])->get(), 'classrooms' => Classroom::where('status', 'active')->orderBy('name')->get()]);
    }

    public function store(TrainingSessionRequest $r, TrainingSessionService $s, AuditLogger $audit)
    {
        $session = $s->create($r->validated());
        $audit->record($r->user(), 'training-session.created', $session, ['training_group_id', 'classroom_id', 'starts_at', 'ends_at'], $r);

        return redirect()->route('admin.schedules.show', $session)->with('status', 'Séance planifiée.');
    }

    public function show(int $id)
    {
        $item = TrainingSession::with(['trainingGroup.course', 'trainer', 'classroom', 'attendanceRecords.enrollment.student'])->findOrFail($id);

        return view('admin.schedules.show', compact('item'));
    }

    public function edit(int $id)
    {
        $item = TrainingSession::findOrFail($id);

        return view('admin.schedules.form', ['item' => $item, 'groups' => TrainingGroup::with('trainer', 'course')->whereKey($item->training_group_id)->get(), 'classrooms' => Classroom::where('status', 'active')->orWhereKey($item->classroom_id)->get()]);
    }

    public function update(TrainingSessionRequest $r, int $id, TrainingSessionService $s, AuditLogger $audit)
    {
        $session = $s->update($id, $r->validated());
        $audit->record($r->user(), 'training-session.updated', $session, ['classroom_id', 'starts_at', 'ends_at'], $r);

        return redirect()->route('admin.schedules.show', $session)->with('status', 'Séance mise à jour.');
    }

    public function complete(CompleteTrainingSessionRequest $r, int $id, TrainingSessionService $s, AuditLogger $audit)
    {
        $session = $s->complete($id, (int) $r->validated('actual_minutes'));
        $audit->record($r->user(), 'training-session.completed', $session, ['status', 'actual_minutes'], $r);

        return back()->with('status', 'Séance marquée comme terminée.');
    }

    public function cancel(Request $request, int $id, TrainingSessionService $s, AuditLogger $audit)
    {
        $session = $s->cancel($id);
        $audit->record($request->user(), 'training-session.cancelled', $session, ['status'], $request);

        return back()->with('status', 'Séance annulée.');
    }
}
