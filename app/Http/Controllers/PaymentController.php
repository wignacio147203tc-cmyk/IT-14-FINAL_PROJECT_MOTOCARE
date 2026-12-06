<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\Payment;
use App\Services\JobOrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Screen 11: Billing and Payment (UC-12, Feature 8). */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        return view('billing.index', [
            'awaiting' => JobOrder::with(['motorcycle.owner', 'items', 'booking.service'])->where('status', 'Completed')->orderBy('date_completed')->get(),
            'payments' => Payment::with(['jobOrder.motorcycle.owner', 'cashier'])->latest('paid_at')->paginate(15),
        ]);
    }

    public function create(JobOrder $job)
    {
        if ($job->payment) {
            return redirect()->route('receipts.show', $job->payment);
        }
        abort_unless($job->status === 'Completed', 422, 'Only completed job orders can be billed. Ask the mechanic to complete the job first.');

        return view('billing.create', ['job' => $job->load(['motorcycle.owner', 'items', 'mechanic', 'booking.service'])]);
    }

    public function store(Request $request, JobOrder $job, JobOrderService $jobs)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(['Cash', 'GCash', 'Other'])],
            'amount_tendered' => ['nullable', 'numeric', 'min:0'],
        ]);
        $total = $job->load('items')->computeTotal();
        if ($data['payment_method'] === 'Cash' && isset($data['amount_tendered']) && $data['amount_tendered'] < $total) {
            return back()->withInput()->withErrors(['amount_tendered' => 'Amount tendered is less than the total of ₱'.number_format($total, 2).'.']);
        }

        $payment = $jobs->pay($job, $data['payment_method'], $request->user()->user_id);

        return redirect()->route('receipts.show', [$payment, 'tendered' => $data['amount_tendered'] ?? null])
            ->with('success', "Payment recorded. Receipt {$payment->receiptNo()}.");
    }

    public function receipt(Request $request, Payment $payment)
    {
        $payment->load(['jobOrder.items', 'jobOrder.motorcycle.owner', 'jobOrder.mechanic', 'jobOrder.booking.service', 'cashier']);
        $u = $request->user();
        abort_unless($u->isAdmin() || ($u->isCustomer() && $payment->jobOrder->motorcycle->user_id === $u->user_id), 403);

        return view('billing.receipt', ['payment' => $payment, 'job' => $payment->jobOrder, 'tendered' => $request->query('tendered')]);
    }
}
