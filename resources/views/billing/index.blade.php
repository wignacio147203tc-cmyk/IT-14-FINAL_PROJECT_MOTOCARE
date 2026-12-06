@extends('layouts.app')
@section('title', 'Billing & Payment')
@section('content')
    <h1 class="page-title">Billing &amp; Payment</h1>
    <p class="page-sub">Completed jobs waiting for payment, and recent receipts.</p>

    <div class="card mt-6 overflow-x-auto p-0">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Awaiting payment ({{ $awaiting->count() }})</div>
        <table class="table">
            <thead><tr><th>Job order</th><th>Completed</th><th>Customer / Motorcycle</th><th>Service</th><th class="text-right">Total</th><th></th></tr></thead>
            <tbody>
            @forelse ($awaiting as $j)
                <tr>
                    <td class="font-semibold">{{ $j->code() }}</td>
                    <td>{{ $j->date_completed?->format('M j, g:i A') }}</td>
                    <td>{{ $j->motorcycle->owner->full_name }}<div class="text-xs text-slate-500">{{ $j->motorcycle->plate_number }}</div></td>
                    <td>{{ $j->booking->service->service_name }}</td>
                    <td class="text-right font-semibold">₱{{ number_format($j->computeTotal(), 2) }}</td>
                    <td class="text-right"><a href="{{ route('billing.create', $j) }}" class="btn-primary btn-sm">Bill &amp; pay</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-slate-500">No completed jobs waiting for payment.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card mt-6 overflow-x-auto p-0">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Recent payments</div>
        <table class="table">
            <thead><tr><th>Receipt</th><th>Paid</th><th>Job order</th><th>Customer</th><th>Method</th><th>Received by</th><th class="text-right">Amount</th><th></th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td class="font-semibold">{{ $p->receiptNo() }}</td>
                    <td>{{ $p->paid_at?->format('M j, Y g:i A') }}</td>
                    <td>{{ $p->jobOrder->code() }}</td>
                    <td>{{ $p->jobOrder->motorcycle->owner->full_name }}</td>
                    <td>{{ $p->payment_method }}</td>
                    <td>{{ $p->cashier->full_name }}</td>
                    <td class="text-right">₱{{ number_format($p->total_amount, 2) }}</td>
                    <td class="text-right"><a href="{{ route('receipts.show', $p) }}" class="btn-light btn-sm">Receipt</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-6 text-center text-slate-500">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
