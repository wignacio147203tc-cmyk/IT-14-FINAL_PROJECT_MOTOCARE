@extends('layouts.app')
@section('title', 'Bill '.$job->code())
@section('content')
    @php($total = $job->computeTotal())
    <h1 class="page-title">Bill {{ $job->code() }}</h1>
    <p class="page-sub">{{ $job->motorcycle->owner->full_name }} · {{ $job->motorcycle->label() }}</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <h2 class="card-title">Bill computation</h2>
            <table class="table">
                <thead><tr><th>Description</th><th class="text-right">Qty</th><th class="text-right">Unit price</th><th class="text-right">Amount</th></tr></thead>
                <tbody>
                @foreach ($job->items as $i)
                    <tr><td>{{ $i->item_description }} <span class="text-xs text-slate-400">{{ $i->item_type }}</span></td><td class="text-right">{{ $i->quantity }}</td><td class="text-right">₱{{ number_format($i->unit_price, 2) }}</td><td class="text-right">₱{{ number_format($i->lineTotal(), 2) }}</td></tr>
                @endforeach
                <tr><td colspan="3" class="text-right">Items subtotal</td><td class="text-right">₱{{ number_format($job->itemsTotal(), 2) }}</td></tr>
                <tr><td colspan="3" class="text-right">Labor</td><td class="text-right">₱{{ number_format($job->labor_cost, 2) }}</td></tr>
                <tr class="bg-slate-50"><td colspan="3" class="text-right text-base font-bold">Total due</td><td class="text-right text-lg font-black">₱{{ number_format($total, 2) }}</td></tr>
                </tbody>
            </table>
            <p class="mt-3 text-xs text-slate-500">Total = labor + Σ (quantity × unit price). <a class="underline" href="{{ route('jobs.show', $job) }}">Edit charges on the job order</a> before taking payment.</p>
        </div>

        <form method="POST" action="{{ route('billing.store', $job) }}" class="card h-fit space-y-4" data-confirm="Record payment of ₱{{ number_format($total, 2) }}? This cannot be changed afterwards.">
            @csrf
            <h2 class="card-title mb-0">Record payment</h2>
            <div>
                <div class="label">Payment method</div>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['Cash', 'GCash', 'Other'] as $m)
                        <label class="cursor-pointer rounded-lg border border-slate-300 py-2 text-center text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:font-semibold">
                            <input type="radio" name="payment_method" value="{{ $m }}" class="sr-only" @checked(old('payment_method', 'Cash') === $m)> {{ $m }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="label" for="amount_tendered">Amount tendered (cash, optional)</label>
                <input id="amount_tendered" name="amount_tendered" type="number" step="0.01" min="0" value="{{ old('amount_tendered') }}" class="input" oninput="document.getElementById('change').textContent = this.value ? '₱' + Math.max(0, this.value - {{ $total }}).toFixed(2) : '—'">
                @error('amount_tendered')<p class="error">{{ $message }}</p>@enderror
                <p class="mt-1 text-sm">Change: <strong id="change">—</strong></p>
            </div>
            <div class="rounded-lg bg-slate-900 p-4 text-white">
                <div class="text-xs text-slate-400 uppercase">Total due</div>
                <div class="text-3xl font-black">₱{{ number_format($total, 2) }}</div>
            </div>
            <button class="btn-primary w-full py-2.5">Record payment &amp; print receipt</button>
        </form>
    </div>
@endsection
