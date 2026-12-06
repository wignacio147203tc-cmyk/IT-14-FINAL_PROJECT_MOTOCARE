@extends('layouts.app')
@section('title', 'Service Catalog Import')
@section('content')
    @php($pending = session('service_import'))
    <h1 class="page-title">Import service catalog</h1>
    <p class="page-sub">Bulk-load or update services and prices from a CSV or Excel (.xlsx) file. Every row is checked before anything is saved.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('services.import.preview') }}" enctype="multipart/form-data" class="card space-y-4 lg:col-span-2">
            @csrf
            <h2 class="card-title mb-0">1. Upload file</h2>
            <input type="file" name="file" accept=".csv,.xlsx" required class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-4 file:py-2 file:text-white">
            <p class="text-xs text-slate-500">.csv or .xlsx · max 5 MB · max {{ config('motocare.import_max_rows') }} rows · the first row must hold the column headers.</p>
            <div class="flex gap-2">
                <button class="btn-primary">Validate &amp; preview</button>
                <a href="{{ route('services.import.template') }}" class="btn-light">⇩ Download template</a>
            </div>
        </form>
        <div class="card text-xs text-slate-600">
            <h2 class="card-title">Required columns</h2>
            <code class="block rounded bg-slate-100 p-2 leading-relaxed">SERVICE_NAME, CATEGORY, BASE_PRICE, EST_DURATION_MIN, PMS_INTERVAL_KM, PMS_INTERVAL_MONTHS</code>
            <ul class="mt-3 list-inside list-disc space-y-1">
                <li>CATEGORY: PMS or Repair</li>
                <li>BASE_PRICE: number ≥ 0</li>
                <li>EST_DURATION_MIN: whole number &gt; 0</li>
                <li>Intervals: whole numbers ≥ 0 (blank = 0)</li>
                <li>A PMS service with no interval gets a warning</li>
            </ul>
        </div>
    </div>

    @if ($pending)
        @php($rows = collect($pending['rows']))
        @php($errorsCount = $rows->filter(fn ($r) => $r['errors'])->count())
        @php($warnCount = $rows->filter(fn ($r) => ! $r['errors'] && $r['warnings'])->count())
        @php($existCount = $rows->where('exists', true)->count())
        <form method="POST" action="{{ route('services.import.confirm') }}" class="card mt-6 space-y-4">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="card-title mb-0">2. Review “{{ $pending['file'] }}”</h2>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="badge bg-slate-100">{{ $rows->count() }} rows</span>
                    <span class="badge bg-emerald-100 text-emerald-800">{{ $rows->count() - $errorsCount - $warnCount }} valid</span>
                    <span class="badge bg-amber-100 text-amber-800">{{ $warnCount }} warning(s)</span>
                    <span class="badge bg-red-100 text-red-700">{{ $errorsCount }} rejected</span>
                    <span class="badge bg-sky-100 text-sky-800">{{ $existCount }} already exist</span>
                </div>
            </div>
            <div class="max-h-[28rem] overflow-auto rounded-lg border border-slate-200">
                <table class="table">
                    <thead class="sticky top-0"><tr><th>Line</th><th>Service</th><th>Category</th><th class="text-right">Price</th><th class="text-right">Min</th><th class="text-right">km</th><th class="text-right">Months</th><th>Result</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $r)
                        <tr @class(['bg-red-50' => $r['errors'], 'bg-amber-50' => ! $r['errors'] && $r['warnings']])>
                            <td>{{ $r['line'] }}</td>
                            <td>{{ $r['data']['service_name'] }}</td>
                            <td>{{ $r['data']['category'] }}</td>
                            <td class="text-right">{{ $r['data']['base_price'] }}</td>
                            <td class="text-right">{{ $r['data']['est_duration_min'] }}</td>
                            <td class="text-right">{{ $r['data']['pms_interval_km'] }}</td>
                            <td class="text-right">{{ $r['data']['pms_interval_months'] }}</td>
                            <td class="text-xs">
                                @if ($r['errors'])
                                    <span class="font-semibold text-red-700">Rejected:</span> {{ implode(' ', $r['errors']) }}
                                @elseif ($r['warnings'])
                                    <span class="font-semibold text-amber-700">Warning:</span> {{ implode(' ', $r['warnings']) }}
                                @elseif ($r['exists'])
                                    <span class="text-sky-700">Exists in catalog</span>
                                @else
                                    <span class="text-emerald-700">New service</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <div class="label">Services that already exist</div>
                    <label class="mr-4 text-sm"><input type="radio" name="existing" value="update" checked> Update existing</label>
                    <label class="text-sm"><input type="radio" name="existing" value="skip"> Skip</label>
                </div>
                @if ($warnCount)
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_warnings" value="1" class="mt-1"> Accept the {{ $warnCount }} row(s) with warnings (otherwise they are left out so you can fix them)</label>
                @endif
            </div>
            <p class="text-xs text-slate-500">Rejected rows are not imported. Fix them in your file and upload it again. Every imported row is recorded in the audit log.</p>
            <button class="btn-primary" @disabled($errorsCount === $rows->count())>Import valid rows</button>
        </form>
    @endif
@endsection
