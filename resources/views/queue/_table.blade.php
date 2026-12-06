{{-- Shared queue table. Customers see only their own names; others' plates are partly hidden. --}}
@php($me = auth()->user())
<div class="overflow-x-auto">
    <table class="table">
        <thead>
        <tr>
            <th>Queue no.</th>
            <th>Status</th>
            <th>{{ $me->isCustomer() ? 'Motorcycle' : 'Customer / Motorcycle' }}</th>
            <th>Service</th>
            <th>Slot</th>
            <th>Est. start</th>
            @unless ($compact ?? false)<th>Mechanic</th>@endunless
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $r)
            @php($b = $r['booking'])
            @php($mine = $b->user_id === $me->user_id)
            <tr @class(['bg-brand-50' => $mine && $me->isCustomer()])>
                <td class="font-mono font-bold">{{ $b->queueCode() }}@if ($mine && $me->isCustomer()) <span class="badge bg-brand-500 text-slate-900">You</span>@endif</td>
                <td><x-status :value="$r['state']" /></td>
                <td>
                    @if ($me->isCustomer())
                        {{ $mine ? $b->motorcycle->plate_number : substr($b->motorcycle->plate_number, 0, 2).'•••' }}
                    @else
                        <div class="font-medium">{{ $b->customer->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $b->motorcycle->plate_number }}</div>
                    @endif
                </td>
                <td>{{ $b->service->service_name }} <span class="text-xs text-slate-400">({{ $b->service->est_duration_min }} min)</span></td>
                <td>{{ \Carbon\Carbon::parse($b->time_slot)->format('g:i A') }}</td>
                <td>
                    @if ($r['position'])
                        {{ $r['eta']->format('g:i A') }}
                        <div class="text-xs text-slate-500">{{ $r['wait_min'] ? '~'.$r['wait_min'].' min' : 'next' }}</div>
                    @else
                        <span class="text-amber-700">in service</span>
                    @endif
                </td>
                @unless ($compact ?? false)<td>{{ $b->jobOrder?->mechanic?->full_name ?? '—' }}</td>@endunless
            </tr>
        @empty
            <tr><td colspan="7" class="py-6 text-center text-slate-500">The queue is empty today.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
