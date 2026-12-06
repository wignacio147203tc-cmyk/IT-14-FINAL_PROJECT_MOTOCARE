@extends('layouts.app')
@section('title', 'Book a Service')
@section('content')
    <h1 class="page-title">Book a service</h1>
    <p class="page-sub">Choose a service, a date, and an open time slot. You'll get a queue number right away.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            {{-- Date / customer picker reloads the page with that day's availability --}}
            <form method="GET" class="card mb-6 grid gap-4 sm:grid-cols-2">
                @if (auth()->user()->isAdmin())
                    <div>
                        <label class="label" for="pick_user">Customer</label>
                        <select id="pick_user" name="user_id" class="input" data-autosubmit>
                            <option value="">Select a customer…</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->user_id }}" @selected($customerId == $c->user_id)>{{ $c->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="label" for="pick_date">Date</label>
                    <input id="pick_date" type="date" name="date" value="{{ $date }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays(config('motocare.booking_days_ahead'))->toDateString() }}" class="input" onchange="this.form.submit()">
                    <p class="mt-1 text-xs text-slate-500">{{ \Carbon\Carbon::parse($date)->format('l, F j, Y') }}</p>
                </div>
            </form>

            <form method="POST" action="{{ route('bookings.store') }}" class="card space-y-5">
                @csrf
                <input type="hidden" name="booking_date" value="{{ $date }}">
                @if (auth()->user()->isAdmin())<input type="hidden" name="user_id" value="{{ $customerId }}">@endif

                @if (auth()->user()->isAdmin() && ! $customerId)
                    <p class="text-sm text-slate-500">Select a customer above first.</p>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="motorcycle_id">Motorcycle</label>
                            <select id="motorcycle_id" name="motorcycle_id" class="input" required>
                                @foreach ($motorcycles as $m)
                                    <option value="{{ $m->motorcycle_id }}" @selected(old('motorcycle_id', request('motorcycle_id')) == $m->motorcycle_id)>{{ $m->label() }}</option>
                                @endforeach
                            </select>
                            @if ($motorcycles->isEmpty())
                                <p class="error">This customer has no motorcycle. <a class="underline" href="{{ route('motorcycles.create', ['user_id' => $customerId]) }}">Add one</a>.</p>
                            @endif
                        </div>
                        <div>
                            <label class="label" for="service_id">Service</label>
                            <select id="service_id" name="service_id" class="input" required>
                                @foreach ($services->groupBy('category') as $cat => $list)
                                    <optgroup label="{{ $cat }}">
                                        @foreach ($list as $s)
                                            <option value="{{ $s->service_id }}" @selected(old('service_id', request('service_id')) == $s->service_id)>{{ $s->service_name }} — ₱{{ number_format($s->base_price, 2) }} (~{{ $s->est_duration_min }} min)</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="label">Time slot on {{ \Carbon\Carbon::parse($date)->format('D, M j') }}</div>
                        @include('bookings._slots', ['slots' => $slots])
                        @if (! collect($slots)->contains('available', true) && $next)
                            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                                This day is fully booked. Next available:
                                <a class="font-semibold underline" href="{{ request()->fullUrlWithQuery(['date' => $next['date']]) }}">{{ \Carbon\Carbon::parse($next['date'])->format('D, M j') }} at {{ \Carbon\Carbon::parse($next['slot'])->format('g:i A') }}</a>
                            </p>
                        @endif
                    </div>

                    <x-field name="concern" label="Describe the concern (optional)" type="textarea" placeholder="e.g. Engine hard to start in the morning, squeaking brakes…" />

                    <button class="btn-primary" @disabled($motorcycles->isEmpty())>Confirm booking</button>
                @endif
            </form>
        </div>

        <div class="card h-fit text-sm text-slate-600">
            <h2 class="card-title">How booking works</h2>
            <ol class="list-inside list-decimal space-y-2">
                <li>Each slot takes as many motorcycles as there are mechanics on duty.</li>
                <li>Full slots are blocked, so the shop never overbooks.</li>
                <li>Your queue number is issued immediately.</li>
                <li>On the day, check in at the counter. You can follow your place in line on the Live Queue Board.</li>
                <li>You can reschedule or cancel until your slot starts.</li>
            </ol>
        </div>
    </div>
@endsection
