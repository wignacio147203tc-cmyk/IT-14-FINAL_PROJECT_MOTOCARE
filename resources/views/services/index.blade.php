@extends('layouts.app')
@section('title', 'Services & PMS Rules')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Services &amp; PMS Rules</h1>
            <p class="page-sub">Prices, estimated durations (used for queue estimates), and PMS intervals (used for reminders).</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('services.import') }}" class="btn-light">⇪ Import CSV / Excel</a>
            <a href="{{ route('services.create') }}" class="btn-primary">＋ Add service</a>
        </div>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Service</th><th>Category</th><th class="text-right">Base price</th><th class="text-right">Est. duration</th><th>PMS interval</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($services as $s)
                <tr @class(['opacity-50' => ! $s->is_active])>
                    <td class="font-medium">{{ $s->service_name }}</td>
                    <td><x-status :value="$s->category" /></td>
                    <td class="text-right">₱{{ number_format($s->base_price, 2) }}</td>
                    <td class="text-right">{{ $s->est_duration_min }} min</td>
                    <td>
                        @if ($s->hasPmsInterval())
                            Every {{ collect([$s->pms_interval_km ? number_format($s->pms_interval_km).' km' : null, $s->pms_interval_months ? $s->pms_interval_months.' months' : null])->filter()->join(' or ') }}
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td>{{ $s->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="text-right"><a href="{{ route('services.edit', $s) }}" class="btn-light btn-sm">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No services yet. Add one or import your price list.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
