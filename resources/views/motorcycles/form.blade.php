@extends('layouts.app')
@section('title', $moto->exists ? 'Edit Motorcycle' : 'Add Motorcycle')
@section('content')
    <h1 class="page-title">{{ $moto->exists ? 'Edit '.$moto->plate_number : 'Add a motorcycle' }}</h1>
    <p class="page-sub">Enter the current odometer reading so MotoCare can schedule your PMS.</p>

    <form method="POST" action="{{ $moto->exists ? route('motorcycles.update', $moto) : route('motorcycles.store') }}" class="card mt-6 max-w-2xl space-y-4">
        @csrf
        @if ($moto->exists) @method('PUT') @endif
        @if (request('back'))<input type="hidden" name="back" value="{{ request('back') }}">@endif

        @if (auth()->user()->isAdmin())
            <div>
                <label class="label" for="user_id">Owner (customer)</label>
                <select id="user_id" name="user_id" class="input" required>
                    <option value="">Select a customer…</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->user_id }}" @selected(old('user_id', $moto->user_id) == $c->user_id)>{{ $c->full_name }} {{ $c->phone ? "({$c->phone})" : '' }}</option>
                    @endforeach
                </select>
                @error('user_id')<p class="error">{{ $message }}</p>@enderror
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="plate_number" label="Plate number" :value="$moto->plate_number" required class="sm:col-span-2" placeholder="e.g. 123-ABC" />
            <x-field name="make" label="Make" :value="$moto->make" required placeholder="Honda, Yamaha, Suzuki…" />
            <x-field name="model" label="Model" :value="$moto->model" required placeholder="Click 125i" />
            <x-field name="year" label="Year" type="number" :value="$moto->year" min="1970" :max="now()->year + 1" />
            <x-field name="current_mileage_km" label="Current odometer (km)" type="number" :value="$moto->current_mileage_km ?? 0" min="0" required />
        </div>

        <div class="flex gap-2 pt-2">
            <button class="btn-primary">{{ $moto->exists ? 'Save changes' : 'Add motorcycle' }}</button>
            <a href="{{ route('motorcycles.index') }}" class="btn-light">Cancel</a>
        </div>
    </form>
@endsection
