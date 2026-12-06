@extends('layouts.app')
@section('title', $job->code())
@section('content')
    @php($me = auth()->user())
    @php($editable = ! $job->isLocked() && $job->status !== 'Completed')
    @php($canWork = $editable && ($me->isAdmin() || $job->mechanic_id === $me->user_id))

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="page-title">Job Order {{ $job->code() }}</h1>
                <x-status :value="$job->status" class="text-sm" />
            </div>
            <p class="page-sub">
                Queue {{ $job->booking->queueCode() }} · opened {{ $job->date_opened->format('M j, Y g:i A') }}
                @if ($job->date_completed) · completed {{ $job->date_completed->format('M j, Y g:i A') }} @endif
            </p>
        </div>
        <div class="flex gap-2">
            @if ($job->payment)
                <a href="{{ route('receipts.show', $job->payment) }}" class="btn-dark">View receipt</a>
            @elseif ($me->isAdmin() && $job->status === 'Completed')
                <a href="{{ route('billing.create', $job) }}" class="btn-primary">Proceed to billing →</a>
            @endif
            <a href="{{ route('history.show', $job->motorcycle) }}" class="btn-light">Service history</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Work details --}}
            @if ($canWork && ! $me->isCustomer())
                <form method="POST" action="{{ route('jobs.work', $job) }}" class="card space-y-4">
                    @csrf @method('PUT')
                    <h2 class="card-title mb-0">Work update</h2>
                    <div>
                        <div class="label">Status</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\JobOrder::MECHANIC_STATUSES as $s)
                                <label class="cursor-pointer rounded-lg border border-slate-300 px-3 py-1.5 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:font-semibold">
                                    <input type="radio" name="status" value="{{ $s }}" class="sr-only" @checked(old('status', $job->status) === $s)> {{ $s }}
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Choosing <strong>Completed</strong> requires the diagnosis, work performed, and odometer reading. It updates the motorcycle's mileage and maintenance history.</p>
                    </div>
                    <x-field name="diagnosis" label="Diagnosis" type="textarea" :value="$job->diagnosis" />
                    <x-field name="service_notes" label="Service notes (work performed)" type="textarea" :value="$job->service_notes" />
                    <x-field name="mileage_at_service_km" label="Odometer at service (km)" type="number" :value="$job->mileage_at_service_km" min="{{ $job->motorcycle->current_mileage_km }}" :hint="'Last recorded: '.number_format($job->motorcycle->current_mileage_km).' km'" class="max-w-xs" />
                    <button class="btn-primary">Save work update</button>
                </form>
            @else
                <div class="card space-y-3 text-sm">
                    <h2 class="card-title mb-1">Work details</h2>
                    <div><div class="text-xs font-semibold text-slate-500 uppercase">Complaint</div>{{ $job->complaint ?: '—' }}</div>
                    <div><div class="text-xs font-semibold text-slate-500 uppercase">Diagnosis</div>{{ $job->diagnosis ?: '—' }}</div>
                    <div><div class="text-xs font-semibold text-slate-500 uppercase">Service notes</div>{{ $job->service_notes ?: '—' }}</div>
                    <div><div class="text-xs font-semibold text-slate-500 uppercase">Odometer at service</div>{{ $job->mileage_at_service_km ? number_format($job->mileage_at_service_km).' km' : '—' }}</div>
                </div>
            @endif

            {{-- Charges --}}
            <div class="card">
                <h2 class="card-title">Charges</h2>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Description</th><th>Type</th><th class="text-right">Qty</th><th class="text-right">Unit price</th><th class="text-right">Amount</th>@if ($me->isAdmin() && ! $job->isLocked())<th></th>@endif</tr></thead>
                        <tbody>
                        @foreach ($job->items as $i)
                            <tr>
                                <td>{{ $i->item_description }}</td>
                                <td><span class="text-xs text-slate-500">{{ $i->item_type }}</span></td>
                                <td class="text-right">{{ $i->quantity }}</td>
                                <td class="text-right">₱{{ number_format($i->unit_price, 2) }}</td>
                                <td class="text-right">₱{{ number_format($i->lineTotal(), 2) }}</td>
                                @if ($me->isAdmin() && ! $job->isLocked())
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('jobs.items.destroy', [$job, $i]) }}" data-confirm="Remove this charge?">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">Remove</button></form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        <tr><td colspan="4" class="text-right">Labor</td><td class="text-right">₱{{ number_format($job->labor_cost, 2) }}</td>@if ($me->isAdmin() && ! $job->isLocked())<td></td>@endif</tr>
                        <tr class="bg-slate-50"><td colspan="4" class="text-right font-bold">Total</td><td class="text-right text-base font-bold">₱{{ number_format($job->computeTotal(), 2) }}</td>@if ($me->isAdmin() && ! $job->isLocked())<td></td>@endif</tr>
                        </tbody>
                    </table>
                </div>

                @if ($me->isAdmin() && ! $job->isLocked())
                    <form method="POST" action="{{ route('jobs.items.store', $job) }}" class="mt-5 grid gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-12">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="label" for="item_type">Type</label>
                            <select id="item_type" name="item_type" class="input">
                                @foreach (['Part', 'Service', 'Other'] as $t)<option @selected(old('item_type') === $t)>{{ $t }}</option>@endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="label" for="item_description">Description</label>
                            <input id="item_description" name="item_description" value="{{ old('item_description') }}" class="input" placeholder="e.g. Brake pads (front)">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="label" for="item_service">or catalog service</label>
                            <select id="item_service" name="service_id" class="input">
                                <option value="">—</option>
                                @foreach ($services as $s)<option value="{{ $s->service_id }}">{{ $s->service_name }} (₱{{ number_format($s->base_price, 0) }})</option>@endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="quantity">Qty</label>
                            <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" class="input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="unit_price">Unit ₱</label>
                            <input id="unit_price" name="unit_price" type="number" step="0.01" min="0" value="{{ old('unit_price') }}" class="input" placeholder="auto for service">
                        </div>
                        <div class="sm:col-span-12"><button class="btn-dark btn-sm">＋ Add charge</button></div>
                    </form>
                @endif
                <p class="mt-3 text-xs text-slate-500">Parts are billed as line items only. MotoCare does not track stock quantities.</p>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card text-sm">
                <h2 class="card-title">Customer &amp; motorcycle</h2>
                <div class="font-semibold">{{ $job->motorcycle->owner->full_name }}</div>
                <div class="text-slate-500">{{ $job->motorcycle->owner->phone }}</div>
                <div class="mt-3 font-semibold">{{ $job->motorcycle->plate_number }}</div>
                <div class="text-slate-500">{{ $job->motorcycle->make }} {{ $job->motorcycle->model }} {{ $job->motorcycle->year }}</div>
                <div class="text-slate-500">Odometer: {{ number_format($job->motorcycle->current_mileage_km) }} km</div>
                <div class="mt-3 text-xs font-semibold text-slate-500 uppercase">Booked service</div>
                <div>{{ $job->booking->service->service_name }}</div>
                <div class="mt-3 text-xs font-semibold text-slate-500 uppercase">Mechanic</div>
                <div>{{ $job->mechanic?->full_name ?? 'Not assigned' }}</div>
            </div>

            @if ($me->isAdmin() && ! $job->isLocked())
                <form method="POST" action="{{ route('jobs.charges', $job) }}" class="card space-y-3">
                    @csrf @method('PUT')
                    <h2 class="card-title mb-1">Labor &amp; assignment</h2>
                    <x-field name="labor_cost" label="Labor charge (₱)" type="number" step="0.01" min="0" :value="$job->labor_cost" />
                    <div>
                        <label class="label" for="mechanic_id">Assigned mechanic</label>
                        <select id="mechanic_id" name="mechanic_id" class="input">
                            <option value="">— Unassigned —</option>
                            @foreach ($mechanics as $m)<option value="{{ $m->user_id }}" @selected($job->mechanic_id === $m->user_id)>{{ $m->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <button class="btn-dark btn-sm">Save</button>
                </form>
            @endif

            @if ($job->payment)
                <div class="card text-sm">
                    <h2 class="card-title">Payment</h2>
                    <div class="flex justify-between"><span>Receipt</span><strong>{{ $job->payment->receiptNo() }}</strong></div>
                    <div class="flex justify-between"><span>Amount</span><strong>₱{{ number_format($job->payment->total_amount, 2) }}</strong></div>
                    <div class="flex justify-between"><span>Method</span><span>{{ $job->payment->payment_method }}</span></div>
                    <div class="flex justify-between"><span>Paid</span><span>{{ $job->payment->paid_at->format('M j, Y g:i A') }}</span></div>
                </div>
            @endif

            @unless ($me->isCustomer())
                <div class="card text-sm">
                    <h2 class="card-title">Previous services</h2>
                    <ul class="space-y-2">
                        @forelse ($recent as $h)
                            <li><span class="font-medium">{{ $h->service->service_name }}</span><div class="text-xs text-slate-500">{{ $h->service_date->format('M j, Y') }} · {{ number_format($h->mileage_km) }} km</div></li>
                        @empty
                            <li class="text-slate-500">No previous services on record.</li>
                        @endforelse
                    </ul>
                </div>
            @endunless
        </div>
    </div>
@endsection
