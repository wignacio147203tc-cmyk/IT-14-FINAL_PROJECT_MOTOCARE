@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <div class="mb-6 flex items-end justify-between">
        <h1 class="page-title">Notifications</h1>
        <form method="POST" action="{{ route('notifications.read') }}">@csrf<button class="btn-light">Mark all as read</button></form>
    </div>
    <div class="card divide-y divide-slate-100 p-0">
        @forelse ($items as $n)
            <div @class(['flex gap-3 px-5 py-4', 'bg-brand-50' => ! $n->is_read])>
                <div class="text-xl">{{ ['PMS Reminder' => '🛠', 'Booking' => '🗓', 'Job Update' => '🔧'][$n->type] ?? '•' }}</div>
                <div class="flex-1">
                    <div class="flex items-center gap-2 text-xs text-slate-500"><span class="font-semibold text-slate-700">{{ $n->type }}</span> · {{ $n->sent_at->format('M j, Y g:i A') }}</div>
                    <div class="mt-0.5 text-sm">{{ $n->message }}</div>
                </div>
            </div>
        @empty
            <p class="p-6 text-center text-sm text-slate-500">No notifications yet.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
