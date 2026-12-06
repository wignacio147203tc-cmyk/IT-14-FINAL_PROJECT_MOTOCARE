@extends('layouts.app')
@section('title', 'History · '.$moto->plate_number)
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Maintenance history · {{ $moto->plate_number }}</h1>
            <p class="page-sub">{{ $moto->make }} {{ $moto->model }} {{ $moto->year }} · owner {{ $moto->owner->full_name }} · odometer <strong>{{ number_format($moto->current_mileage_km) }} km</strong></p>
        </div>
        @if (auth()->user()->isCustomer())
            <a href="{{ route('bookings.create', ['motorcycle_id' => $moto->motorcycle_id]) }}" class="btn-primary">Book next service</a>
        @endif
    </div>

    <div class="mb-6">
        <h2 class="mb-3 text-sm font-semibold text-slate-500 uppercase">Next PMS due</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($due as $h)
                @php($kmLeft = $h->next_due_km ? $h->next_due_km - $moto->current_mileage_km : null)
                @php($state = $h->isOverdue($moto->current_mileage_km) ? 'Overdue' : (($h->next_due_date && $h->next_due_date->lte(today()->addDays(14))) || ($kmLeft !== null && $kmLeft <= 500) ? 'Due soon' : 'OK'))
                <div class="stat">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-semibold">{{ $h->service->service_name }}</div>
                        <x-status :value="$state" />
                    </div>
                    <div class="mt-2 space-y-0.5 text-sm text-slate-600">
                        @if ($h->next_due_date)<div>📅 {{ $h->next_due_date->format('M j, Y') }} <span class="text-xs text-slate-400">({{ $h->next_due_date->isPast() ? 'passed' : 'in '.(int) today()->diffInDays($h->next_due_date).' days' }})</span></div>@endif
                        @if ($h->next_due_km)<div>🛣 {{ number_format($h->next_due_km) }} km <span class="text-xs text-slate-400">({{ $kmLeft > 0 ? number_format($kmLeft).' km left' : 'reached' }})</span></div>@endif
                    </div>
                    <div class="mt-2 text-xs text-slate-400">Whichever comes first · last done {{ $h->service_date->format('M j, Y') }} at {{ number_format($h->mileage_km) }} km</div>
                </div>
            @empty
                <div class="text-sm text-slate-500">No PMS schedule yet. It is computed after the first PMS service is completed.</div>
            @endforelse
        </div>
    </div>

    <h2 class="mb-3 text-sm font-semibold text-slate-500 uppercase">Service timeline</h2>
    <ol class="relative space-y-4 border-l-2 border-slate-200 pl-6">
        @forelse ($jobs as $j)
            <li class="relative">
                <span class="absolute top-4 -left-[33px] h-4 w-4 rounded-full border-2 border-white bg-brand-500 ring-2 ring-brand-100"></span>
                <div class="card">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold">{{ $j->date_completed?->format('M j, Y') }} · {{ $j->booking->service->service_name }}</div>
                            <div class="text-xs text-slate-500">{{ $j->code() }} · {{ number_format($j->mileage_at_service_km) }} km · mechanic {{ $j->mechanic?->full_name ?? '—' }}</div>
                        </div>
                        <div class="text-right">
                            <x-status :value="$j->payment ? 'Paid' : $j->status" />
                            <div class="mt-1 text-sm font-semibold">₱{{ number_format($j->computeTotal(), 2) }}</div>
                        </div>
                    </div>
                    <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div><div class="text-xs font-semibold text-slate-500 uppercase">Diagnosis</div>{{ $j->diagnosis ?: '—' }}</div>
                        <div><div class="text-xs font-semibold text-slate-500 uppercase">Work performed</div>{{ $j->service_notes ?: '—' }}</div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($j->items as $i)<span class="badge bg-slate-100 text-slate-700">{{ $i->quantity > 1 ? $i->quantity.' × ' : '' }}{{ $i->item_description }}</span>@endforeach
                    </div>
                    <a href="{{ route('jobs.show', $j) }}" class="mt-3 inline-block text-xs text-brand-700 hover:underline">Job order details →</a>
                </div>
            </li>
        @empty
            <li class="text-sm text-slate-500">No completed services yet.</li>
        @endforelse
    </ol>
@endsection
