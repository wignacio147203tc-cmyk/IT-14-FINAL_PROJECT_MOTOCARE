@extends('layouts.app')
@section('title', auth()->user()->isMechanic() ? 'My Assigned Jobs' : 'Job Orders')
@section('content')
    @php($me = auth()->user())
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">{{ $me->isMechanic() ? 'My Assigned Jobs' : 'Job Orders' }}</h1>
            <p class="page-sub">{{ $me->isMechanic() ? 'Open a job to update its status, diagnosis, notes, and mileage.' : 'Every visit\'s official record: assignment, status, labor, charges, and mileage.' }}</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Plate no." class="input w-32">
            <select name="status" class="input" data-autosubmit>
                <option value="">All statuses</option>
                <option value="open" @selected($status === 'open')>Open (not completed)</option>
                @foreach (\App\Models\JobOrder::STATUSES as $s)<option @selected($status === $s)>{{ $s }}</option>@endforeach
            </select>
            @if ($me->isAdmin())
                <select name="mechanic_id" class="input" data-autosubmit>
                    <option value="">All mechanics</option>
                    @foreach ($mechanics as $m)<option value="{{ $m->user_id }}" @selected(request('mechanic_id') == $m->user_id)>{{ $m->full_name }}</option>@endforeach
                </select>
            @endif
        </form>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Job order</th><th>Opened</th><th>Motorcycle</th><th>Service / Complaint</th><th>Mechanic</th><th>Status</th>@if ($me->isAdmin())<th class="text-right">Total</th>@endif<th></th></tr></thead>
            <tbody>
            @forelse ($jobs as $j)
                <tr>
                    <td class="font-semibold">{{ $j->code() }}</td>
                    <td>{{ $j->date_opened->format('M j') }}<div class="text-xs text-slate-500">{{ $j->date_opened->format('g:i A') }}</div></td>
                    <td>{{ $j->motorcycle->plate_number }}<div class="text-xs text-slate-500">{{ $j->motorcycle->owner->full_name }}</div></td>
                    <td>{{ $j->booking->service->service_name }}<div class="max-w-xs truncate text-xs text-slate-500">{{ $j->complaint }}</div></td>
                    <td>{{ $j->mechanic?->full_name ?? '—' }}</td>
                    <td><x-status :value="$j->status" /></td>
                    @if ($me->isAdmin())<td class="text-right">₱{{ number_format($j->computeTotal(), 2) }}</td>@endif
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('jobs.show', $j) }}" class="btn-light btn-sm">Open</a>
                        @if ($me->isAdmin() && $j->status === 'Completed')<a href="{{ route('billing.create', $j) }}" class="btn-primary btn-sm">Bill</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-slate-500">No job orders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $jobs->links() }}</div>
@endsection
