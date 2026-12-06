@extends('layouts.app')
@section('title', 'My Dashboard')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Hi, {{ strtok(auth()->user()->full_name, ' ') }}! 👋</h1>
            <p class="page-sub">Here's what's happening with your motorcycles.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="btn-primary">＋ Book a service</a>
    </div>

    @if ($unpaid->isNotEmpty())
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            @foreach ($unpaid as $j)
                <div>✅ <strong>{{ $j->motorcycle->plate_number }}</strong> is ready. Job {{ $j->code() }} total: <strong>₱{{ number_format($j->computeTotal(), 2) }}</strong>. Please proceed to the cashier. <a class="underline" href="{{ route('jobs.show', $j) }}">View details</a></div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <h2 class="card-title">Upcoming bookings &amp; live status</h2>
            <div class="space-y-3">
                @forelse ($upcoming as $b)
                    @php($q = $queueRows[$b->booking_id] ?? null)
                    <div class="rounded-lg border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-xs text-slate-500">Queue no.</div>
                                <div class="text-2xl font-black tracking-wide text-slate-900">{{ $b->queueCode() }}</div>
                            </div>
                            <div class="flex-1">
                                <div class="font-semibold">{{ $b->service->service_name }}</div>
                                <div class="text-sm text-slate-600">{{ $b->motorcycle->label() }}</div>
                                <div class="text-sm text-slate-600">{{ $b->booking_date->format('D, M j, Y') }} · {{ \Carbon\Carbon::parse($b->time_slot)->format('g:i A') }}</div>
                            </div>
                            <div class="text-right">
                                <x-status :value="$b->jobOrder?->status ?? $b->status" />
                                @if ($q)
                                    <div class="mt-2 text-sm">
                                        @if ($q['position'])
                                            <div><strong>#{{ $q['position'] }}</strong> in line</div>
                                            <div class="text-slate-600">Est. start {{ $q['eta']->format('g:i A') }}</div>
                                        @else
                                            <div class="font-semibold text-amber-700">Being serviced now</div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                        @if ($b->jobOrder)
                            <a href="{{ route('jobs.show', $b->jobOrder) }}" class="mt-2 inline-block text-sm text-brand-700 hover:underline">View job order →</a>
                        @endif
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                        No upcoming bookings. <a href="{{ route('bookings.create') }}" class="font-medium text-brand-700 hover:underline">Book a service</a> to get a queue number.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <h2 class="card-title">PMS reminders</h2>
                <ul class="space-y-3">
                    @forelse ($pmsDue as $h)
                        @php($state = $h->isOverdue() ? 'Overdue' : (($h->next_due_date && $h->next_due_date->lte(today()->addDays(14))) || ($h->next_due_km && $h->motorcycle->current_mileage_km >= $h->next_due_km - 500) ? 'Due soon' : 'OK'))
                        <li class="text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $h->service->service_name }}</span>
                                <x-status :value="$state" />
                            </div>
                            <div class="text-xs text-slate-500">{{ $h->motorcycle->plate_number }} · next {{ $h->next_due_date?->format('M j, Y') }}{{ $h->next_due_date && $h->next_due_km ? ' or ' : '' }}{{ $h->next_due_km ? number_format($h->next_due_km).' km' : '' }}</div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No PMS schedule yet. It starts after your first PMS service.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="card-title mb-0">My motorcycles</h2>
                    <a href="{{ route('motorcycles.create') }}" class="text-sm text-brand-700 hover:underline">＋ Add</a>
                </div>
                <ul class="space-y-2">
                    @forelse ($motorcycles as $m)
                        <li class="flex items-center justify-between text-sm">
                            <div>
                                <div class="font-medium">{{ $m->plate_number }}</div>
                                <div class="text-xs text-slate-500">{{ $m->make }} {{ $m->model }} · {{ number_format($m->current_mileage_km) }} km</div>
                            </div>
                            <a href="{{ route('history.show', $m) }}" class="btn-light btn-sm">History</a>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No motorcycles yet. <a href="{{ route('motorcycles.create') }}" class="text-brand-700 hover:underline">Add one</a>.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="card-title mb-0">Notifications</h2>
                    <a href="{{ route('notifications') }}" class="text-sm text-brand-700 hover:underline">See all</a>
                </div>
                <ul class="space-y-2">
                    @forelse ($alerts as $n)
                        <li @class(['text-sm', 'font-medium' => ! $n->is_read])>
                            {{ $n->message }}
                            <div class="text-xs font-normal text-slate-400">{{ $n->sent_at->diffForHumans() }}</div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No notifications.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
