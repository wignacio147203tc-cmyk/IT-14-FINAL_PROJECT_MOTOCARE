<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Screen 12: Services and PMS Rules Setup (UC-14). */
class ServiceController extends Controller
{
    public function index()
    {
        return view('services.index', ['services' => Service::orderBy('category')->orderBy('service_name')->get()]);
    }

    public function create()
    {
        return view('services.form', ['service' => new Service(['category' => 'PMS', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $service = Service::create($this->validated($request));
        AuditLog::record('service.create', "{$service->service_name} ₱{$service->base_price}");

        return redirect()->route('services.index')->with('success', "Service “{$service->service_name}” added.");
    }

    public function edit(Service $service)
    {
        return view('services.form', compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $old = "₱{$service->base_price}, {$service->est_duration_min} min, {$service->pms_interval_km} km / {$service->pms_interval_months} mo";
        $service->update($this->validated($request, $service));
        AuditLog::record('service.update', "{$service->service_name}: {$old} → ₱{$service->base_price}, {$service->est_duration_min} min, {$service->pms_interval_km} km / {$service->pms_interval_months} mo".($service->is_active ? '' : ' (inactive)'));

        return redirect()->route('services.index')->with('success', 'Service updated.');
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:120', Rule::unique('services', 'service_name')->ignore($service?->service_id, 'service_id')],
            'category' => ['required', Rule::in(['PMS', 'Repair'])],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'est_duration_min' => ['required', 'integer', 'min:1', 'max:1440'],
            'pms_interval_km' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'pms_interval_months' => ['nullable', 'integer', 'min:0', 'max:60'],
        ]);
        $data['pms_interval_km'] = (int) ($data['pms_interval_km'] ?? 0);
        $data['pms_interval_months'] = (int) ($data['pms_interval_months'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
