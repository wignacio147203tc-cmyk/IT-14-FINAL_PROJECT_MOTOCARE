@extends('layouts.guest')
@section('title', 'Create account')
@section('content')
    <h2 class="text-2xl font-bold text-slate-900">Create your rider account</h2>
    <p class="mt-1 text-sm text-slate-500">Book services online and track your motorcycle's maintenance.</p>

    <form method="POST" action="{{ url('/register') }}" class="mt-8 space-y-4">
        @csrf
        <x-field name="full_name" label="Full name" required autofocus />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="email" label="Email" type="email" required />
            <x-field name="phone" label="Mobile number" placeholder="09XXXXXXXXX" required />
        </div>
        <x-field name="password" label="Password" type="password" required hint="At least 8 characters." autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <button class="btn-primary w-full py-2.5">Create account</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Already registered? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Log in</a>
    </p>
@endsection
