@extends('layouts.app')
@section('title', 'Live Queue Board')
@push('head')<meta http-equiv="refresh" content="30">@endpush
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Live Queue Board</h1>
            <p class="page-sub">{{ now()->format('l, F j · g:i A') }} · {{ $mechanics }} mechanic(s) on duty · refreshes every 30 seconds</p>
        </div>
    </div>

    <div class="mb-6 grid gap-4 md:grid-cols-3">
        <div class="rounded-xl bg-slate-900 p-5 text-white md:col-span-2">
            <div class="text-xs font-semibold tracking-wider text-brand-500 uppercase">Now serving</div>
            <div class="mt-3 flex flex-wrap gap-3">
                @forelse ($serving as $r)
                    <div class="rounded-lg bg-slate-800 px-4 py-3">
                        <div class="font-mono text-3xl font-black">{{ $r['booking']->queueCode() }}</div>
                        <div class="text-xs text-slate-400">{{ $r['booking']->service->service_name }}</div>
                    </div>
                @empty
                    <div class="text-slate-400">No motorcycle is being serviced right now.</div>
                @endforelse
            </div>
        </div>
        <div class="stat flex flex-col justify-center">
            <div class="stat-label">Waiting in line</div>
            <div class="stat-value text-4xl">{{ $rows->whereNotNull('position')->count() }}</div>
            @php($next = $rows->firstWhere('position', 1))
            @if ($next)<div class="mt-1 text-sm text-slate-500">Next up: <strong class="font-mono">{{ $next['booking']->queueCode() }}</strong></div>@endif
        </div>
    </div>

    <div class="card">
        @include('queue._table', ['rows' => $rows])
        <p class="mt-4 text-xs text-slate-500">Estimated start times add up the service durations of everyone ahead, shared across the mechanics on duty. They are estimates and may change.</p>
    </div>
@endsection
