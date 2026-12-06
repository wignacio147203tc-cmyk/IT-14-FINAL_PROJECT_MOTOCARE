@extends('layouts.app')
@section('title', 'Bookings & Queue')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Bookings &amp; Queue Management</h1>
            <p class="page-sub">Check in booked customers, add walk-ins, and manage the day's queue.</p>
        </div>
        <form method="GET" class="flex gap-2">
            <input type="date" name="date" value="{{ $date }}" class="input" onchange="this.form.submit()">
            <select name="status" class="input" data-autosubmit>
                <option value="">All statuses</option>
                @foreach (['Pending', 'Confirmed', 'Checked-in', 'Completed', 'Cancelled', 'No-show'] as $s)
                    <option @selected($status === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Slot capacity strip --}}
    <div class="mb-6 grid grid-cols-4 gap-2 md:grid-cols-8">
        @foreach ($slots as $s)
            @php($pct = $s['capacity'] ? $s['booked'] / $s['capacity'] * 100 : 0)
            <div class="rounded-lg border border-slate-200 bg-white p-2 text-center">
                <div class="text-xs font-semibold">{{ \Carbon\Carbon::parse($s['slot'])->format('g A') }}</div>
                <div class="my-1 h-1.5 rounded-full bg-slate-100"><div @class(['h-1.5 rounded-full', 'bg-red-500' => $pct >= 100, 'bg-brand-500' => $pct < 100]) style="width: {{ min(100, $pct) }}%"></div></div>
                <div class="text-[11px] text-slate-500">{{ $s['booked'] }}/{{ $s['capacity'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card overflow-x-auto p-0 xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 class="font-semibold">{{ \Carbon\Carbon::parse($date)->format('l, F j, Y') }} · {{ $bookings->count() }} booking(s)</h2>
                <a href="{{ route('bookings.create', ['date' => $date]) }}" class="btn-light btn-sm">＋ Book for customer</a>
            </div>
            <table class="table">
                <thead><tr><th>Queue</th><th>Slot</th><th>Customer / Motorcycle</th><th>Service</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td class="font-mono font-bold">{{ $b->queueCode() }}<div><x-status :value="$b->source" /></div></td>
                        <td>{{ \Carbon\Carbon::parse($b->time_slot)->format('g:i A') }}</td>
                        <td>
                            <div class="font-medium">{{ $b->customer->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $b->motorcycle->label() }} · {{ $b->customer->phone }}</div>
                            @if ($b->concern)<div class="mt-1 text-xs text-slate-600 italic">“{{ $b->concern }}”</div>@endif
                        </td>
                        <td>{{ $b->service->service_name }}</td>
                        <td>
                            <x-status :value="$b->status" />
                            @if ($b->jobOrder)<div class="mt-1 text-xs text-slate-500">{{ $b->jobOrder->code() }} · {{ $b->jobOrder->status }}<br>{{ $b->jobOrder->mechanic?->full_name }}</div>@endif
                        </td>
                        <td class="text-right">
                            @if ($b->jobOrder)
                                <a href="{{ route('jobs.show', $b->jobOrder) }}" class="btn-light btn-sm">Job order</a>
                            @elseif (in_array($b->status, ['Pending', 'Confirmed']))
                                <div class="flex flex-col items-end gap-1.5">
                                    @if ($b->booking_date->isToday())
                                        <form method="POST" action="{{ route('admin.bookings.checkin', $b) }}" class="flex gap-1">
                                            @csrf
                                            <select name="mechanic_id" class="input py-1 text-xs" title="Assign mechanic">
                                                <option value="">Auto-assign</option>
                                                @foreach ($mechanics as $m)<option value="{{ $m->user_id }}">{{ $m->full_name }}</option>@endforeach
                                            </select>
                                            <button class="btn-primary btn-sm">Check in</button>
                                        </form>
                                    @endif
                                    <div class="flex gap-1">
                                        <a href="{{ route('bookings.edit', $b) }}" class="btn-light btn-sm">Reschedule</a>
                                        @if ($b->booking_date->isToday() || $b->booking_date->isPast())
                                            <form method="POST" action="{{ route('admin.bookings.noshow', $b) }}" data-confirm="Mark {{ $b->queueCode() }} as no-show?">@csrf<button class="btn-light btn-sm">No-show</button></form>
                                        @endif
                                        <form method="POST" action="{{ route('bookings.cancel', $b) }}" data-confirm="Cancel {{ $b->queueCode() }}?">@csrf<button class="btn-danger btn-sm">Cancel</button></form>
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">No bookings for this day.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <form id="walkin" method="POST" action="{{ route('admin.bookings.walkin') }}" class="card h-fit space-y-3">
            @csrf
            <h2 class="card-title mb-1">＋ Add walk-in customer</h2>
            <p class="text-xs text-slate-500">Goes into today's queue at the current slot, or the next open slot. Type the plate: a known plate fills in the owner automatically.</p>

            <div>
                <label class="label" for="plate_number">Plate number</label>
                <input id="plate_number" name="plate_number" list="plates" value="{{ old('plate_number') }}" class="input uppercase" required autocomplete="off">
                <datalist id="plates">
                    @foreach ($plates as $p)<option value="{{ $p->plate_number }}">{{ $p->owner->full_name }} · {{ $p->make }} {{ $p->model }}</option>@endforeach
                </datalist>
            </div>
            <div>
                <label class="label" for="w_service">Service</label>
                <select id="w_service" name="service_id" class="input" required>
                    @foreach ($services as $s)<option value="{{ $s->service_id }}" @selected(old('service_id') == $s->service_id)>{{ $s->service_name }} ({{ $s->est_duration_min }} min)</option>@endforeach
                </select>
            </div>
            <x-field name="concern" label="Concern" />
            <div>
                <label class="label" for="w_mech">Mechanic</label>
                <select id="w_mech" name="mechanic_id" class="input">
                    <option value="">Auto-assign{{ $suggested ? " (suggested: {$suggested->full_name})" : '' }}</option>
                    @foreach ($mechanics as $m)<option value="{{ $m->user_id }}">{{ $m->full_name }}</option>@endforeach
                </select>
            </div>

            <details class="rounded-lg border border-slate-200 p-3" @if ($errors->hasAny(['full_name', 'phone', 'make', 'model', 'current_mileage_km'])) open @endif>
                <summary class="cursor-pointer text-sm font-medium">New plate? Customer &amp; motorcycle details</summary>
                <div class="mt-3 grid gap-3">
                    <x-field name="full_name" label="Customer name" />
                    <x-field name="phone" label="Mobile number" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-field name="make" label="Make" />
                        <x-field name="model" label="Model" />
                    </div>
                    <x-field name="current_mileage_km" label="Odometer (km)" type="number" min="0" />
                </div>
            </details>
            <button class="btn-primary w-full">Add to queue &amp; open job order</button>
        </form>
    </div>
@endsection
