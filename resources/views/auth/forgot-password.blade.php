@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
    <h2 class="text-2xl font-bold text-slate-900">Forgot your password?</h2>
    <p class="mt-1 text-sm text-slate-500">Enter the email of your MotoCare account. We'll email you a link to set a new password.</p>

    @if (session('status'))
        <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="email" />
        <button class="btn-primary w-full py-2.5">Email me a reset link</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Remembered it? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Back to log in</a>
    </p>
    <p class="mt-2 text-center text-xs text-slate-500">No email on your account (walk-in customers)? Ask the shop's front desk to reset it.</p>
@endsection
