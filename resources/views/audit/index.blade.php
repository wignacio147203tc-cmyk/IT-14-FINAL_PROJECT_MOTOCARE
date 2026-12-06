@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Audit Log</h1>
            <p class="page-sub">Critical actions by user and time: logins, bookings, job changes, charges, payments, catalog and user changes.</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <select name="user_id" class="input" data-autosubmit>
                <option value="">All staff</option>
                @foreach ($users as $u)<option value="{{ $u->user_id }}" @selected(request('user_id') == $u->user_id)>{{ $u->full_name }}</option>@endforeach
            </select>
            <select name="action" class="input" data-autosubmit>
                <option value="">All actions</option>
                @foreach ($actions as $a)<option @selected(request('action') === $a)>{{ $a }}</option>@endforeach
            </select>
            <input type="date" name="date" value="{{ request('date') }}" class="input" onchange="this.form.submit()">
        </form>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Date &amp; time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap">{{ $l->created_at->format('M j, Y g:i:s A') }}</td>
                    <td>{{ $l->user?->full_name ?? 'System' }}<div class="text-xs text-slate-500">{{ $l->user?->role }}</div></td>
                    <td><code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $l->action }}</code></td>
                    <td class="max-w-md">{{ $l->details }}</td>
                    <td class="text-xs text-slate-500">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No log entries.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
