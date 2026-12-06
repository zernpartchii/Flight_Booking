<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly BookingService $service)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status', PaymentRecordStatus::Submitted->value);

        $payments = Payment::with('booking.user', 'reviewer')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->query('method'), fn ($q, $m) => $q->where('method', $m))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$t}%")
                ->orWhereHas('booking', fn ($b) => $b->where('reference', 'like', "%{$t}%"))))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'submitted' => Payment::where('status', PaymentRecordStatus::Submitted)->sum('amount'),
            'verified_month' => Payment::where('status', PaymentRecordStatus::Verified)->where('reviewed_at', '>=', now()->startOfMonth())->sum('amount'),
            'refunded' => Payment::where('status', PaymentRecordStatus::Refunded)->sum('amount'),
        ];

        return view('admin.payments.index', [
            'payments' => $payments,
            'status' => $status,
            'totals' => $totals,
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function verify(Request $request, Payment $payment)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $this->service->verifyPayment($payment, $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payment verified. Booking {$payment->booking->reference} is confirmed.");
    }

    public function reject(Request $request, Payment $payment)
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:255']], ['note.required' => 'Give the customer a reason for rejecting the payment.']);

        try {
            $this->service->rejectPayment($payment, $request->user(), $data['note']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment rejected. The customer can submit new payment details.');
    }
}
