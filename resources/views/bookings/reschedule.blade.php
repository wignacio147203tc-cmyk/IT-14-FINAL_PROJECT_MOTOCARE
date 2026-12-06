@extends('layouts.app')
@section('title', 'Reschedule Booking')
@section('content')
    <h1 class="page-title">Reschedule {{ $booking->queueCode() }}</h1>
    <p class="page-sub">{{ $booking->service->service_name }} · {{ $booking->motorcycle->label() }} · currently {{ $booking->booking_date->format('D, M j') }} at {{ \Carbon\Carbon::parse($booking->time_slot)->format('g:i A') }}</p>

    <form method="GET" class="card mt-6 max-w-2xl">
        <label class="label" for="date">New date</label>
        <input id="date" type="date" name="date" value="{{ $date }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays(config('motocare.booking_days_ahead'))->toDateString() }}" class="input max-w-xs" onchange="this.form.submit()">
    </form>

    <form method="POST" action="{{ route('bookings.update', $booking) }}" class="card mt-4 max-w-2xl space-y-4">
        @csrf @method('PUT')
        <input type="hidden" name="booking_date" value="{{ $date }}">
        @include('bookings._slots', ['slots' => $slots, 'selected' => $date === $booking->booking_date->toDateString() ? $booking->time_slot : null])
        <div class="flex gap-2">
            <button class="btn-primary">Save new schedule</button>
            <a href="{{ url()->previous() }}" class="btn-light">Back</a>
        </div>
    </form>
@endsection
