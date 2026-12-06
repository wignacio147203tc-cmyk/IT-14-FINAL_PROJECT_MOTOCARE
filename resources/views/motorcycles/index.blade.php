@extends('layouts.app')
@section('title', auth()->user()->isAdmin() ? 'Motorcycles' : 'My Motorcycles')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">{{ auth()->user()->isAdmin() ? 'Motorcycles' : 'My Motorcycles' }}</h1>
            <p class="page-sub">Plate, model, and current odometer. Mileage is the basis for PMS reminders.</p>
        </div>
        <div class="flex gap-2">
            @if (auth()->user()->isAdmin())
                <form method="GET"><input name="q" value="{{ request('q') }}" class="input" placeholder="Search plate, model, owner…"></form>
            @endif
            <a href="{{ route('motorcycles.create') }}" class="btn-primary">＋ Add motorcycle</a>
        </div>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Plate no.</th><th>Make / Model</th><th>Year</th><th>Odometer</th>@if (auth()->user()->isAdmin())<th>Owner</th>@endif<th>Services</th><th></th></tr></thead>
            <tbody>
            @forelse ($motorcycles as $m)
                <tr>
                    <td class="font-semibold">{{ $m->plate_number }}</td>
                    <td>{{ $m->make }} {{ $m->model }}</td>
                    <td>{{ $m->year ?? '—' }}</td>
                    <td>{{ number_format($m->current_mileage_km) }} km</td>
                    @if (auth()->user()->isAdmin())<td>{{ $m->owner->full_name }}</td>@endif
                    <td>{{ $m->job_orders_count }}</td>
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('history.show', $m) }}" class="btn-light btn-sm">History</a>
                        <a href="{{ route('motorcycles.edit', $m) }}" class="btn-light btn-sm">Edit</a>
                        @if (! $m->job_orders_count)
                            <form method="POST" action="{{ route('motorcycles.destroy', $m) }}" class="inline" data-confirm="Remove {{ $m->plate_number }}?">
                                @csrf @method('DELETE')<button class="btn-danger btn-sm">Remove</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No motorcycles yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $motorcycles->links() }}</div>
@endsection
