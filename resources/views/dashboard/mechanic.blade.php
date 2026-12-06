@extends('layouts.app')
@section('title', 'Mechanic Dashboard')
@section('content')
    <h1 class="page-title">Hello, {{ strtok(auth()->user()->full_name, ' ') }}</h1>
    <p class="page-sub">{{ now()->format('l, F j, Y') }}</p>

    <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="stat"><div class="stat-label">Assigned (open)</div><div class="stat-value">{{ $jobs->count() }}</div></div>
        <div class="stat"><div class="stat-label">In progress</div><div class="stat-value">{{ $jobs->where('status', 'In Progress')->count() }}</div></div>
        <div class="stat"><div class="stat-label">On hold</div><div class="stat-value">{{ $jobs->where('status', 'On Hold')->count() }}</div></div>
        <div class="stat"><div class="stat-label">Completed today</div><div class="stat-value">{{ $doneToday }}</div></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="card-title">My assigned jobs</h2>
            <div class="space-y-3">
                @forelse ($jobs as $j)
                    <a href="{{ route('jobs.show', $j) }}" class="block rounded-lg border border-slate-200 p-3 hover:border-brand-500 hover:bg-brand-50">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold">{{ $j->code() }} · {{ $j->motorcycle->plate_number }}</span>
                            <x-status :value="$j->status" />
                        </div>
                        <div class="mt-1 text-sm text-slate-600">{{ $j->booking->service->service_name }} — {{ $j->motorcycle->make }} {{ $j->motorcycle->model }}</div>
                        <div class="mt-1 text-xs text-slate-500">Concern: {{ $j->complaint }}</div>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">No assigned jobs right now.</p>
                @endforelse
            </div>
        </div>
        <div class="card">
            <h2 class="card-title">Today's queue</h2>
            @include('queue._table', ['rows' => $queue, 'compact' => true])
        </div>
    </div>
@endsection
