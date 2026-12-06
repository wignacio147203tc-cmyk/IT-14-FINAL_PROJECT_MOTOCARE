@extends('layouts.app')
@section('title', $user->exists ? 'Edit User' : 'Add User')
@section('content')
    <h1 class="page-title">{{ $user->exists ? 'Edit '.$user->full_name : 'Add a user' }}</h1>

    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card mt-6 max-w-2xl space-y-4">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="full_name" label="Full name" :value="$user->full_name" required class="sm:col-span-2" />
            <x-field name="email" label="Email (login)" type="email" :value="$user->email" :required="! $user->exists" />
            <x-field name="phone" label="Mobile number" :value="$user->phone" />
            <div>
                <label class="label" for="role">Role</label>
                <select id="role" name="role" class="input">
                    @foreach (['Admin' => 'Admin / Cashier', 'Mechanic' => 'Mechanic', 'Customer' => 'Customer / Rider'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('role', $user->role) === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                @error('role')<p class="error">{{ $message }}</p>@enderror
            </div>
            <x-field name="password" :label="$user->exists ? 'New password (leave blank to keep)' : 'Password'" type="password" :required="! $user->exists" hint="At least 8 characters." autocomplete="new-password" />
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Active (can log in)</label>
        <p class="text-xs text-slate-500">Mechanics on duty set each booking slot's capacity, so deactivate a mechanic who has left the shop.</p>
        <div class="flex gap-2">
            <button class="btn-primary">Save</button>
            <a href="{{ route('users.index') }}" class="btn-light">Cancel</a>
        </div>
    </form>
@endsection
