@extends('layouts.app')
@section('title', 'Receipt '.$payment->receiptNo())
@section('content')
    <div class="no-print mb-4 flex gap-2">
        <button onclick="window.print()" class="btn-primary">🖨 Print receipt</button>
        <a href="{{ auth()->user()->isAdmin() ? route('billing.index') : route('bookings.index') }}" class="btn-light">Back</a>
    </div>

    <div class="card mx-auto max-w-md font-mono text-sm">
        <div class="text-center">
            <div class="text-lg font-black tracking-wide">DIKE GARAGE</div>
            <div class="text-xs">Purok 9, San Miguel, Tagum City</div>
            <div class="mt-2 text-xs font-semibold">OFFICIAL RECEIPT · MotoCare</div>
        </div>
        <div class="my-3 border-t border-dashed border-slate-400"></div>
        <div class="space-y-0.5 text-xs">
            <div class="flex justify-between"><span>Receipt no.</span><span>{{ $payment->receiptNo() }}</span></div>
            <div class="flex justify-between"><span>Date</span><span>{{ $payment->paid_at->format('M j, Y g:i A') }}</span></div>
            <div class="flex justify-between"><span>Job order</span><span>{{ $job->code() }}</span></div>
            <div class="flex justify-between"><span>Customer</span><span>{{ $job->motorcycle->owner->full_name }}</span></div>
            <div class="flex justify-between"><span>Motorcycle</span><span>{{ $job->motorcycle->plate_number }} {{ $job->motorcycle->model }}</span></div>
            <div class="flex justify-between"><span>Odometer</span><span>{{ $job->mileage_at_service_km ? number_format($job->mileage_at_service_km).' km' : '—' }}</span></div>
            <div class="flex justify-between"><span>Mechanic</span><span>{{ $job->mechanic?->full_name ?? '—' }}</span></div>
        </div>
        <div class="my-3 border-t border-dashed border-slate-400"></div>
        @foreach ($job->items as $i)
            <div class="flex justify-between gap-2"><span>{{ $i->quantity }} × {{ $i->item_description }}</span><span>{{ number_format($i->lineTotal(), 2) }}</span></div>
            @if ($i->quantity > 1)<div class="pl-4 text-xs text-slate-500">@ {{ number_format($i->unit_price, 2) }}</div>@endif
        @endforeach
        <div class="flex justify-between"><span>Labor</span><span>{{ number_format($job->labor_cost, 2) }}</span></div>
        <div class="my-3 border-t border-dashed border-slate-400"></div>
        <div class="flex justify-between text-base font-black"><span>TOTAL</span><span>₱{{ number_format($payment->total_amount, 2) }}</span></div>
        <div class="flex justify-between text-xs"><span>Paid via</span><span>{{ $payment->payment_method }}</span></div>
        @if ($tendered)
            <div class="flex justify-between text-xs"><span>Tendered</span><span>{{ number_format($tendered, 2) }}</span></div>
            <div class="flex justify-between text-xs"><span>Change</span><span>{{ number_format(max(0, $tendered - $payment->total_amount), 2) }}</span></div>
        @endif
        <div class="flex justify-between text-xs"><span>Received by</span><span>{{ $payment->cashier->full_name }}</span></div>
        <div class="my-3 border-t border-dashed border-slate-400"></div>
        @php($due = $job->motorcycle->nextPmsDue()->first())
        @if ($due)
            <div class="text-center text-xs">Next PMS: {{ $due->service->service_name }}<br>{{ $due->next_due_date?->format('M j, Y') }}{{ $due->next_due_date && $due->next_due_km ? ' or ' : '' }}{{ $due->next_due_km ? number_format($due->next_due_km).' km' : '' }}</div>
        @endif
        <div class="mt-2 text-center text-xs">Thank you! Ride safe. 🏍</div>
    </div>
@endsection
