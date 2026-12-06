<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · MotoCare</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 font-sans antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="hidden flex-col justify-between bg-gradient-to-br from-slate-900 via-slate-800 to-amber-900 p-12 text-white lg:flex">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-500 text-xl font-black text-slate-900">M</span>
            <div>
                <div class="text-xl font-bold">MotoCare</div>
                <div class="text-sm text-slate-400">Dike Garage · Purok 9, San Miguel, Tagum City</div>
            </div>
        </div>
        <div>
            <h1 class="text-4xl leading-tight font-bold">Book your service.<br>Skip the waiting line.</h1>
            <ul class="mt-8 space-y-3 text-slate-300">
                <li>✓ Book a time slot online and get a queue number</li>
                <li>✓ Follow your queue position and job status live</li>
                <li>✓ See your motorcycle's full service history</li>
                <li>✓ Get reminded before your next PMS is due</li>
            </ul>
        </div>
        <div class="text-xs text-slate-500">Smart Motorshop Service, Queue, and Maintenance Management System</div>
    </div>
    <div class="flex items-center justify-center bg-slate-50 p-6">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-500 text-lg font-black">M</span>
                <span class="text-xl font-bold">MotoCare</span>
            </div>
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
