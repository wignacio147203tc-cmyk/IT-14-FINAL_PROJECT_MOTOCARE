@extends('layouts.app')
@section('title', 'Reports')
@section('content')
    @php($total = $payments->sum('total_amount'))
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Sales &amp; Service Report</h1>
            <p class="page-sub">Dike Garage · {{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }} · generated {{ now()->format('M j, Y g:i A') }}</p>
        </div>
        <form method="GET" class="no-print flex flex-wrap items-end gap-2">
            <div><label class="label" for="from">From</label><input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="input"></div>
            <div><label class="label" for="to">To</label><input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="input"></div>
            <button class="btn-dark">Generate</button>
            <button type="button" onclick="window.print()" class="btn-light">🖨 Print</button>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat"><div class="stat-label">Total sales</div><div class="stat-value">₱{{ number_format($total, 2) }}</div></div>
        <div class="stat"><div class="stat-label">Paid job orders</div><div class="stat-value">{{ $payments->count() }}</div></div>
        <div class="stat"><div class="stat-label">Average ticket</div><div class="stat-value">₱{{ number_format($payments->count() ? $total / $payments->count() : 0, 2) }}</div></div>
        <div class="stat"><div class="stat-label">Bookings (online / walk-in)</div><div class="stat-value">{{ $bookingStats['online'] }} / {{ $bookingStats['walkin'] }}</div><div class="text-xs text-slate-500">{{ $bookingStats['noshow'] }} no-show · {{ $bookingStats['cancelled'] }} cancelled</div></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <h2 class="card-title">Daily sales</h2>
            @php($max = max(1, $daily->max('total') ?? 1))
            <div class="space-y-1.5">
                @forelse ($daily as $day => $d)
                    <div class="flex items-center gap-3 text-sm">
                        <div class="w-24 shrink-0 text-slate-600">{{ \Carbon\Carbon::parse($day)->format('D, M j') }}</div>
                        <div class="h-5 flex-1 rounded bg-slate-100"><div class="h-5 rounded bg-brand-500" style="width: {{ $d['total'] / $max * 100 }}%"></div></div>
                        <div class="w-28 shrink-0 text-right font-medium">₱{{ number_format($d['total'], 2) }}</div>
                        <div class="w-12 shrink-0 text-right text-xs text-slate-500">{{ $d['count'] }} job{{ $d['count'] > 1 ? 's' : '' }}</div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No sales in this period.</p>
                @endforelse
            </div>
        </div>
        <div class="space-y-6">
            <div class="card">
                <h2 class="card-title">Sales breakdown</h2>
                <dl class="space-y-1.5 text-sm">
                    @foreach ($byType as $type => $amt)<div class="flex justify-between"><dt>{{ $type }} charges</dt><dd>₱{{ number_format($amt, 2) }}</dd></div>@endforeach
                    <div class="flex justify-between"><dt>Labor</dt><dd>₱{{ number_format($labor, 2) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1.5 font-semibold"><dt>Total</dt><dd>₱{{ number_format($total, 2) }}</dd></div>
                </dl>
                <h3 class="mt-4 mb-2 text-xs font-semibold text-slate-500 uppercase">By payment method</h3>
                <dl class="space-y-1 text-sm">
                    @forelse ($byMethod as $m => $amt)<div class="flex justify-between"><dt>{{ $m }}</dt><dd>₱{{ number_format($amt, 2) }}</dd></div>@empty<div class="text-slate-500">—</div>@endforelse
                </dl>
            </div>
            <div class="card">
                <h2 class="card-title">Services performed</h2>
                <dl class="space-y-1 text-sm">
                    @forelse ($byService as $name => $count)<div class="flex justify-between"><dt>{{ $name }}</dt><dd class="font-medium">{{ $count }}</dd></div>@empty<div class="text-slate-500">—</div>@endforelse
                </dl>
            </div>
        </div>
    </div>

    <div class="card mt-6 overflow-x-auto p-0">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Transactions</div>
        <table class="table">
            <thead><tr><th>Receipt</th><th>Date</th><th>Job order</th><th>Customer</th><th>Plate</th><th>Service</th><th>Method</th><th class="text-right">Amount</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td>{{ $p->receiptNo() }}</td>
                    <td>{{ $p->paid_at->format('M j, Y g:i A') }}</td>
                    <td>{{ $p->jobOrder->code() }}</td>
                    <td>{{ $p->jobOrder->motorcycle->owner->full_name }}</td>
                    <td>{{ $p->jobOrder->motorcycle->plate_number }}</td>
                    <td>{{ $p->jobOrder->booking->service->service_name }}</td>
                    <td>{{ $p->payment_method }}</td>
                    <td class="text-right">₱{{ number_format($p->total_amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-6 text-center text-slate-500">No transactions.</td></tr>
            @endforelse
            @if ($payments->isNotEmpty())
                <tr class="bg-slate-50 font-bold"><td colspan="7" class="text-right">Total</td><td class="text-right">₱{{ number_format($total, 2) }}</td></tr>
            @endif
            </tbody>
        </table>
    </div>
@endsection
