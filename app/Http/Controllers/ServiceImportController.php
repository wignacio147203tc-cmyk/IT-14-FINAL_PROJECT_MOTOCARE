<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\ServiceCatalogImporter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Screen 13: Service Catalog CSV Import (UC-15, Feature 6). */
class ServiceImportController extends Controller
{
    public function __construct(private ServiceCatalogImporter $importer) {}

    public function form()
    {
        return view('services.import');
    }

    public function template()
    {
        $rows = [
            array_map('strtoupper', ServiceCatalogImporter::COLUMNS),
            ['Change Oil (PMS)', 'PMS', '150.00', '30', '3000', '3'],
            ['General Tune-Up', 'PMS', '450.00', '90', '6000', '6'],
            ['Clutch Repair', 'Repair', '600.00', '120', '0', '0'],
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $r) {
                fputcsv($out, $r, ',', '"', '');
            }
            fclose($out);
        }, 'motocare_service_catalog_template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.config('motocare.import_max_kb'), 'mimes:csv,txt,xlsx'],
        ], [
            'file.mimes' => 'Only .csv or .xlsx files are accepted.',
            'file.max' => 'The file is larger than 5 MB.',
        ]);
        $ext = strtolower($request->file('file')->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'xlsx'])) {
            return back()->withErrors(['file' => 'Only .csv or .xlsx files are accepted.']);
        }

        $rows = $this->importer->validate($this->importer->read($request->file('file')));
        $request->session()->put('service_import', ['rows' => $rows, 'file' => $request->file('file')->getClientOriginalName()]);

        return redirect()->route('services.import')->with('preview', true);
    }

    public function confirm(Request $request)
    {
        $pending = $request->session()->get('service_import');
        if (! $pending) {
            return redirect()->route('services.import')->withErrors(['file' => 'Upload a file first.']);
        }
        $data = $request->validate([
            'existing' => ['required', Rule::in(['update', 'skip'])],
        ]);

        $result = $this->importer->import($pending['rows'], $data['existing'], $request->boolean('accept_warnings'));
        $request->session()->forget('service_import');
        AuditLog::record('service.import', "{$pending['file']}: {$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped, {$result['rejected']} rejected");

        return redirect()->route('services.index')->with('success',
            "Import finished: {$result['created']} created, {$result['updated']} updated, {$result['skipped']} skipped, {$result['rejected']} rejected.");
    }
}
