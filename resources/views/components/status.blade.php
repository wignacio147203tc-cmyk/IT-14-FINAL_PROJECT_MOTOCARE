@props(['value'])
@php
    $colors = [
        'Pending' => 'bg-slate-100 text-slate-700',
        'Confirmed' => 'bg-sky-100 text-sky-800',
        'Checked-in' => 'bg-indigo-100 text-indigo-800',
        'In Progress' => 'bg-amber-100 text-amber-800',
        'On Hold' => 'bg-orange-100 text-orange-800',
        'Completed' => 'bg-emerald-100 text-emerald-800',
        'Released' => 'bg-teal-100 text-teal-800',
        'Paid' => 'bg-emerald-100 text-emerald-800',
        'Cancelled' => 'bg-red-100 text-red-700',
        'No-show' => 'bg-red-100 text-red-700',
        'Online' => 'bg-sky-50 text-sky-700',
        'Walk-in' => 'bg-violet-100 text-violet-700',
        'PMS' => 'bg-emerald-50 text-emerald-700',
        'Repair' => 'bg-slate-100 text-slate-700',
        'Admin' => 'bg-slate-800 text-white',
        'Mechanic' => 'bg-amber-100 text-amber-800',
        'Customer' => 'bg-sky-100 text-sky-800',
        'Now serving' => 'bg-amber-100 text-amber-800',
        'Waiting' => 'bg-indigo-100 text-indigo-800',
        'On hold' => 'bg-orange-100 text-orange-800',
        'Not yet arrived' => 'bg-slate-100 text-slate-600',
        'Overdue' => 'bg-red-100 text-red-700',
        'Due soon' => 'bg-amber-100 text-amber-800',
        'OK' => 'bg-emerald-100 text-emerald-800',
    ];
@endphp
<span {{ $attributes->class(['badge', $colors[$value] ?? 'bg-slate-100 text-slate-700']) }}>{{ $value }}</span>
