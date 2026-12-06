@extends('layouts.app')
@section('title', 'User Management')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">User Management</h1>
            <p class="page-sub">Create staff accounts, assign roles, and deactivate access.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="GET" class="flex gap-2">
                <input name="q" value="{{ request('q') }}" class="input" placeholder="Search name, email, phone">
                <select name="role" class="input" data-autosubmit>
                    <option value="">All roles</option>
                    @foreach (['Admin', 'Mechanic', 'Customer'] as $r)<option @selected(request('role') === $r)>{{ $r }}</option>@endforeach
                </select>
            </form>
            <a href="{{ route('users.create') }}" class="btn-primary">＋ Add user</a>
        </div>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Motorcycles</th><th>Status</th><th>Created</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr @class(['opacity-50' => ! $u->is_active])>
                    <td class="font-medium">{{ $u->full_name }}</td>
                    <td>{{ $u->email ?? '—' }}</td>
                    <td>{{ $u->phone ?? '—' }}</td>
                    <td><x-status :value="$u->role" /></td>
                    <td>{{ $u->role === 'Customer' ? $u->motorcycles_count : '' }}</td>
                    <td>{{ $u->is_active ? 'Active' : 'Inactive' }}</td>
                    <td>{{ $u->created_at->format('M j, Y') }}</td>
                    <td class="text-right"><a href="{{ route('users.edit', $u) }}" class="btn-light btn-sm">Edit</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
