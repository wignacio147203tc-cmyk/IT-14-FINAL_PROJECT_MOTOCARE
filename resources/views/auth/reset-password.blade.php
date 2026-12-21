@extends('layouts.guest')
@section('title', 'Set a new password')
@section('content')
    <h2 class="text-2xl font-bold text-slate-900">Set a new password</h2>
    <p class="mt-1 text-sm text-slate-500">Use at least 8 characters.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required autocomplete="email" />
        <x-field name="password" label="New password" type="password" required autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
        <button class="btn-primary w-full py-2.5">Save new password</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Link expired? <a href="{{ route('password.request') }}" class="font-semibold text-brand-700 hover:underline">Ask for a new one</a>
    </p>
@endsection
