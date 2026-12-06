@extends('layouts.guest')
@section('title', 'Log in')
@section('content')
    <h2 class="text-2xl font-bold text-slate-900">Log in</h2>
    <p class="mt-1 text-sm text-slate-500">Riders, mechanics, and shop staff all sign in here.</p>

    <form method="POST" action="{{ url('/login') }}" class="mt-8 space-y-4">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Remember me
        </label>
        <button class="btn-primary w-full py-2.5">Log in</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        New rider? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Create an account</a>
    </p>
@endsection
