@extends('layouts.app')
@section('title', 'My Bookings')
@section('content')
    <div class="mb-6 flex items-end justify-between">
        <div>
            <h1 class="page-title">My Bookings</h1>
            <p class="page-sub">Reschedule or cancel any booking before its slot starts.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="btn-primary">＋ Book a service</a>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Queue no.</th><th>Date &amp; slot</th><th>Motorcycle</th><th>Service</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td class="font-mono font-bold">{{ $b->queueCode() }}</td>
                    <td>{{ $b->booking_date->format('D, M j, Y') }}<div class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($b->time_slot)->format('g:i A') }}</div></td>
                    <td>{{ $b->motorcycle->plate_number }}</td>
                    <td>{{ $b->service->service_name }}</td>
                    <td><x-status :value="$b->jobOrder?->status ?? $b->status" /></td>
                    <td class="text-right whitespace-nowrap">
                        @if ($b->jobOrder)
                            <a href="{{ route('jobs.show', $b->jobOrder) }}" class="btn-light btn-sm">Job order</a>
                            @if ($b->jobOrder->payment)
                                <a href="{{ route('receipts.show', $b->jobOrder->payment) }}" class="btn-light btn-sm">Receipt</a>
                            @endif
                        @elseif ($b->canBeChangedByCustomer())
                            <a href="{{ route('bookings.edit', $b) }}" class="btn-light btn-sm">Reschedule</a>
                            <form method="POST" action="{{ route('bookings.cancel', $b) }}" class="inline" data-confirm="Cancel this booking?">
                                @csrf<button class="btn-danger btn-sm">Cancel</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">No bookings yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
@endsection
