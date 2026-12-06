@extends('layouts.app')
@section('title', $service->exists ? 'Edit Service' : 'Add Service')
@section('content')
    <h1 class="page-title">{{ $service->exists ? 'Edit '.$service->service_name : 'Add a service' }}</h1>

    <form method="POST" action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" class="card mt-6 max-w-2xl space-y-4">
        @csrf
        @if ($service->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="service_name" label="Service name" :value="$service->service_name" required class="sm:col-span-2" />
            <div>
                <label class="label" for="category">Category</label>
                <select id="category" name="category" class="input">
                    @foreach (['PMS', 'Repair'] as $c)<option @selected(old('category', $service->category) === $c)>{{ $c }}</option>@endforeach
                </select>
            </div>
            <x-field name="base_price" label="Base price (₱)" type="number" step="0.01" min="0" :value="$service->base_price" required />
            <x-field name="est_duration_min" label="Estimated duration (minutes)" type="number" min="1" :value="$service->est_duration_min" required hint="Used to estimate queue waiting time." />
            <div></div>
            <x-field name="pms_interval_km" label="PMS interval (km)" type="number" min="0" :value="$service->pms_interval_km ?? 0" hint="0 = not mileage-based" />
            <x-field name="pms_interval_months" label="PMS interval (months)" type="number" min="0" :value="$service->pms_interval_months ?? 0" hint="0 = not time-based" />
        </div>
        <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">The next PMS is due at whichever interval comes first. For example, every 3,000 km or 3 months.</p>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active))> Active (can be booked)</label>
        <div class="flex gap-2">
            <button class="btn-primary">Save</button>
            <a href="{{ route('services.index') }}" class="btn-light">Cancel</a>
        </div>
    </form>
@endsection
