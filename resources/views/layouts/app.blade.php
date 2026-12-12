<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'MotoCare') · MotoCare</title>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
@php($u = auth()->user())
@php($unread = $u->alerts()->where('is_read', false)->count())

<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-30 w-64 -translate-x-full overflow-y-auto bg-slate-900 p-4 transition lg:static lg:translate-x-0">
        <a href="{{ route('dashboard') }}" class="mb-6 flex items-center gap-2 px-2">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-brand-500 text-lg font-black text-slate-900">M</span>
            <span>
                <span class="block text-lg font-bold text-white">MotoCare</span>
                <span class="block text-[11px] text-slate-400">Dike Garage</span>
            </span>
        </a>

        <nav class="space-y-0.5">
            <x-nav route="dashboard" icon="▦">Dashboard</x-nav>
            <x-nav route="queue" icon="☰">Live Queue Board</x-nav>

            @if ($u->isCustomer())
                <div class="nav-head">My Garage</div>
                <x-nav route="motorcycles.index" match="motorcycles.*" icon="🏍">My Motorcycles</x-nav>
                <x-nav route="bookings.create" icon="＋">Book a Service</x-nav>
                <x-nav route="bookings.index" icon="🗓">My Bookings</x-nav>
            @endif

            @if ($u->isMechanic())
                <div class="nav-head">Workshop</div>
                <x-nav route="jobs.index" match="jobs.*" icon="🔧">My Assigned Jobs</x-nav>
            @endif

            @if ($u->isAdmin())
                <div class="nav-head">Front Desk</div>
                <x-nav route="admin.bookings" icon="🗓">Bookings &amp; Queue</x-nav>
                <x-nav route="jobs.index" match="jobs.*" icon="🔧">Job Orders</x-nav>
                <x-nav route="billing.index" match="billing.*" icon="₱">Billing &amp; Payment</x-nav>
                <x-nav route="motorcycles.index" match="motorcycles.*" icon="🏍">Motorcycles</x-nav>
                <div class="nav-head">Setup</div>
                <x-nav route="services.index" match="services.*" icon="⚙">Services &amp; PMS Rules</x-nav>
                <x-nav route="users.index" match="users.*" icon="👤">User Management</x-nav>
                <div class="nav-head">Insights</div>
                <x-nav route="reports" icon="📊">Reports</x-nav>
                <x-nav route="audit" icon="📜">Audit Log</x-nav>
            @endif

            <div class="nav-head">Account</div>
            <x-nav route="profile.edit" icon="🪪">My Profile</x-nav>
        </nav>
    </aside>
    <div id="backdrop" class="no-print fixed inset-0 z-20 hidden bg-black/40 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="no-print sticky top-0 z-10 flex items-center gap-3 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur lg:px-8">
            <button id="menuBtn" class="btn-light btn-sm lg:hidden" type="button" aria-label="Open menu">☰</button>
            <div class="flex-1"></div>
            <a href="{{ route('notifications') }}" class="relative rounded-lg p-2 text-slate-600 hover:bg-slate-100" title="Notifications">
                🔔
                @if ($unread)
                    <span class="absolute -top-0.5 -right-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $unread }}</span>
                @endif
            </a>
            <a href="{{ route('profile.edit') }}" class="rounded-lg px-2 py-1 text-right leading-tight hover:bg-slate-100" title="My Profile">
                <div class="text-sm font-semibold">{{ $u->full_name }}</div>
                <div class="text-xs text-slate-500">{{ $u->role === 'Admin' ? 'Admin / Cashier' : $u->role }}</div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-light btn-sm">Log out</button>
            </form>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 p-4 lg:p-8">
            @if (session('success'))
                <div class="no-print mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="no-print mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
            @endif
            @if ($errors->any())
                <div class="no-print mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
