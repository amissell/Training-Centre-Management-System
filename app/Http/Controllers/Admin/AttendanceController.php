<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarkAttendanceRequest;
use App\Models\TrainingSession;
use App\Services\AttendanceService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $r)
    {
        $items = TrainingSession::with(['trainingGroup.course', 'trainer', 'classroom'])->when($r->filled('date'), fn ($q) => $q->whereDate('starts_at', $r->date))->orderByDesc('starts_at')->paginate(20)->withQueryString();

        return view('admin.attendance.index', compact('items'));
    }

    public function show(int $session)
    {
        $item = TrainingSession::with(['trainingGroup.enrollments.student', 'attendanceRecords'])->findOrFail($session);
        $records = $item->attendanceRecords->keyBy('enrollment_id');

        return view('admin.attendance.show', compact('item', 'records'));
    }

    public function update(MarkAttendanceRequest $r, int $session, AttendanceService $service, AuditLogger $audit)
    {
        $service->saveForSession($session, $r->validated('records'), $r->user()->id);
        $audit->record($r->user(), 'attendance.updated', TrainingSession::query()->findOrFail($session), ['attendance_records'], $r);

        return back()->with('status', 'Présences enregistrées.');
    }
}
