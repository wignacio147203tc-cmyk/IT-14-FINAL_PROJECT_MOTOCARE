@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ strtok(auth()->user()->full_name, ' ') }}</h1>
            <p class="page-sub">{{ now()->format('l, F j, Y') }} · Shop overview</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.bookings') }}#walkin" class="btn-primary">＋ Add walk-in</a>
            <a href="{{ route('bookings.create') }}" class="btn-light">Book for a customer</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="stat"><div class="stat-label">Today's bookings</div><div class="stat-value">{{ $todayBookings }}</div></div>
        <div class="stat"><div class="stat-label">Active jobs</div><div class="stat-value">{{ $activeJobs }}</div></div>
        <div class="stat"><div class="stat-label">Awaiting payment</div><div class="stat-value">{{ $awaitingPayment }}</div></div>
        <div class="stat"><div class="stat-label">Sales today</div><div class="stat-value">₱{{ number_format($salesToday, 2) }}</div></div>
        <div class="stat"><div class="stat-label">Sales this month</div><div class="stat-value">₱{{ number_format($salesMonth, 2) }}</div></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="card-title mb-0">Queue status</h2>
                <a href="{{ route('queue') }}" class="text-sm text-brand-700 hover:underline">Open queue board →</a>
            </div>
            @include('queue._table', ['rows' => $queue, 'compact' => true])
        </div>

        <div class="card">
            <h2 class="card-title">Mechanic workload</h2>
            <ul class="space-y-3">
                @forelse ($mechanicLoad as $m)
                    <li>
                        <div class="flex justify-between text-sm"><span>{{ $m->full_name }}</span><span class="text-slate-500">{{ $m->open_jobs }} open</span></div>
                        <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-500" style="width: {{ min(100, $m->open_jobs * 25) }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No active mechanics.</li>
                @endforelse
            </ul>
        </div>

        <div class="card lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="card-title mb-0">Active job orders</h2>
                <a href="{{ route('jobs.index') }}" class="text-sm text-brand-700 hover:underline">All job orders →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Job</th><th>Motorcycle</th><th>Service</th><th>Mechanic</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($jobs as $j)
                        <tr>
                            <td class="font-medium">{{ $j->code() }}</td>
                            <td>{{ $j->motorcycle->plate_number }}</td>
                            <td>{{ $j->booking->service->service_name }}</td>
                            <td>{{ $j->mechanic?->full_name ?? '—' }}</td>
                            <td><x-status :value="$j->status" /></td>
                            <td class="text-right">
                                @if ($j->status === 'Completed')
                                    <a href="{{ route('billing.create', $j) }}" class="btn-primary btn-sm">Bill</a>
                                @else
                                    <a href="{{ route('jobs.show', $j) }}" class="btn-light btn-sm">Open</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-500">No active job orders.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 class="card-title">Upcoming PMS due</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($pmsDue as $h)
                    <li class="py-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('history.show', $h->motorcycle) }}" class="text-sm font-medium hover:underline">{{ $h->motorcycle->plate_number }}</a>
                                <div class="text-xs text-slate-500">{{ $h->service->service_name }} · {{ $h->motorcycle->owner->full_name }}</div>
                            </div>
                            <x-status :value="$h->isOverdue() ? 'Overdue' : 'Due soon'" />
                        </div>
                        <div class="mt-1 text-xs text-slate-600">
                            {{ $h->next_due_date?->format('M j, Y') }}{{ $h->next_due_date && $h->next_due_km ? ' or ' : '' }}{{ $h->next_due_km ? number_format($h->next_due_km).' km' : '' }}
                            <span class="text-slate-400">(now {{ number_format($h->motorcycle->current_mileage_km) }} km)</span>
                        </div>
                    </li>
                @empty
                    <li class="py-2 text-sm text-slate-500">Nothing due in the next 14 days.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
