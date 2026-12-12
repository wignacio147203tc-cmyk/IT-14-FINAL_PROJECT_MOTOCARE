@extends('layouts.app')
@section('title', 'My Profile')
@section('content')
    <h1 class="page-title">My Profile</h1>
    <p class="page-sub">Update your contact details and change your password.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <form method="POST" action="{{ route('profile.update') }}" class="card space-y-4">
                @csrf @method('PUT')
                <h2 class="card-title mb-1">Personal details</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="full_name" label="Full name" :value="$user->full_name" required maxlength="120" autocomplete="name" class="sm:col-span-2" />
                    <x-field name="email" label="Email (used to log in)" type="email" :value="$user->email" required maxlength="150" autocomplete="email" />
                    <x-field name="phone" label="Mobile number" :value="$user->phone" :required="$user->isCustomer()" maxlength="30" autocomplete="tel" placeholder="09XX XXX XXXX"
                             :hint="$user->isCustomer() ? 'The shop uses this to contact you about your bookings.' : null" />
                </div>
                <button class="btn-primary">Save details</button>
            </form>

            <form method="POST" action="{{ route('profile.password') }}" class="card space-y-4">
                @csrf @method('PUT')
                <h2 class="card-title mb-1">Change password</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field name="current_password" label="Current password" type="password" required autocomplete="current-password" class="sm:col-span-2 sm:max-w-sm" />
                    <x-field name="password" label="New password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
                    <x-field name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
                </div>
                <button class="btn-dark">Change password</button>
            </form>
        </div>

        <div class="space-y-6">
            <div class="card text-sm">
                <div class="flex items-center gap-3">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-brand-500 text-lg font-bold text-slate-900">
                        {{ mb_strtoupper(mb_substr($user->full_name, 0, 1)) }}
                    </span>
                    <div>
                        <div class="font-semibold">{{ $user->full_name }}</div>
                        <div class="text-slate-500">{{ $user->role === 'Admin' ? 'Admin / Cashier' : ($user->role === 'Customer' ? 'Customer / Rider' : $user->role) }}</div>
                    </div>
                </div>
                <dl class="mt-4 space-y-2">
                    <div class="flex justify-between"><dt class="text-slate-500">Member since</dt><dd>{{ $user->created_at?->format('M j, Y') ?? '—' }}</dd></div>
                    @if ($user->isCustomer())
                        <div class="flex justify-between"><dt class="text-slate-500">Motorcycles</dt><dd>{{ $user->motorcycles_count }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Bookings made</dt><dd>{{ $user->bookings_count }}</dd></div>
                    @elseif ($user->isMechanic())
                        <div class="flex justify-between"><dt class="text-slate-500">Jobs assigned</dt><dd>{{ $user->assigned_jobs_count }}</dd></div>
                    @endif
                </dl>
                @if ($user->isCustomer())
                    <a href="{{ route('motorcycles.index') }}" class="btn-light btn-sm mt-4">Manage my motorcycles</a>
                @endif
            </div>
            <p class="px-1 text-xs text-slate-500">Your role and account status can only be changed by the shop admin.</p>
        </div>
    </div>
@endsection
