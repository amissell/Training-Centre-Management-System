<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentFilterRequest;
use App\Http\Requests\Admin\PaymentReversalRequest;
use App\Http\Requests\Admin\StudentPaymentRequest;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\AuditLogger;
use App\Services\StudentPaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(PaymentFilterRequest $r)
    {
        $items = Payment::with(['enrollment.student', 'paymentMethod', 'reversals'])->when($r->filled('from'), fn ($q) => $q->whereDate('paid_at', '>=', $r->from))->when($r->filled('to'), fn ($q) => $q->whereDate('paid_at', '<=', $r->to))->when($r->filled('payment_method_id'), fn ($q) => $q->where('payment_method_id', $r->payment_method_id))->when($r->filled('q'), fn ($q) => $q->whereHas('enrollment.student', fn ($s) => $s->where('first_name', 'like', '%'.$r->q.'%')->orWhere('last_name', 'like', '%'.$r->q.'%')))->latest('paid_at')->paginate(20)->withQueryString();
        $methods = PaymentMethod::where('is_active', true)->get()->mapWithKeys(fn (PaymentMethod $method): array => [$method->id => match ($method->code) {
            'cash' => 'Espèces',
            'bank_transfer' => 'Virement bancaire',
            'other' => 'Autre',
            default => $method->name,
        }]);

        return view('admin.payments.index', compact('items', 'methods'));
    }

    public function create(Request $r)
    {
        $enrollments = Enrollment::with(['student', 'trainingGroup.course', 'payments', 'attendanceRecords'])->whereIn('status', ['pending', 'active'])->orderByDesc('id')->get();
        $methods = PaymentMethod::where('is_active', true)->get()->mapWithKeys(fn (PaymentMethod $method): array => [$method->id => match ($method->code) {
            'cash' => 'Espèces',
            'bank_transfer' => 'Virement bancaire',
            'other' => 'Autre',
            default => $method->name,
        }]);

        return view('admin.payments.form', compact('enrollments', 'methods'));
    }

    public function store(StudentPaymentRequest $r, StudentPaymentService $service, AuditLogger $audit)
    {
        $data = $r->validated();
        $data['recorded_by'] = $r->user()->id;
        $payment = $service->record($data);
        $audit->record($r->user(), 'payment.recorded', $payment, ['enrollment_id', 'payment_method_id', 'amount', 'paid_at'], $r);

        return redirect()->route('admin.payments.show', $payment)->with('status', 'Paiement enregistré et reçu émis.');
    }

    public function show(int $id)
    {
        $item = Payment::with(['enrollment.student', 'enrollment.trainingGroup.course', 'paymentMethod', 'recorder', 'reversals'])->findOrFail($id);

        return view('admin.payments.show', compact('item'));
    }

    public function reverse(PaymentReversalRequest $r, int $id, StudentPaymentService $service, AuditLogger $audit)
    {
        $data = $r->validated();
        $reversal = $service->reverse($id, $data['amount'], $data['reason'], $r->user()->id);
        $audit->record($r->user(), 'payment.reversed', $reversal, ['payment_id', 'amount', 'reason'], $r);

        return back()->with('status', 'Remboursement enregistré.');
    }
}
