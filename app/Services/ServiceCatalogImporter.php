<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Service;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Feature 6: bulk CSV / Excel import of the service catalog (Section 8.3).
 * Every row is validated first; the admin reviews a preview with a
 * row-level report before anything is saved.
 */
class ServiceCatalogImporter
{
    public const COLUMNS = ['service_name', 'category', 'base_price', 'est_duration_min', 'pms_interval_km', 'pms_interval_months'];
    public const REQUIRED = ['service_name', 'category', 'base_price', 'est_duration_min'];

    /** Read the file into rows keyed by lower-case header. */
    public function read(UploadedFile $file): array
    {
        $raw = strtolower($file->getClientOriginalExtension()) === 'xlsx'
            ? $this->readXlsx($file->getRealPath())
            : $this->readCsv($file->getRealPath());

        $raw = array_values(array_filter($raw, fn ($r) => count(array_filter($r, fn ($v) => trim((string) $v) !== '')) > 0));
        if (! $raw) {
            throw ValidationException::withMessages(['file' => 'The file is empty.']);
        }

        $headers = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), array_shift($raw));
        $missing = array_diff(self::REQUIRED, $headers);
        if ($missing) {
            throw ValidationException::withMessages(['file' => 'Missing required column(s): '.implode(', ', array_map('strtoupper', $missing)).'. The whole file was rejected.']);
        }
        if (count($raw) > config('motocare.import_max_rows')) {
            throw ValidationException::withMessages(['file' => 'The file has '.count($raw).' rows. The limit is '.config('motocare.import_max_rows').'.']);
        }

        $rows = [];
        foreach ($raw as $i => $values) {
            $row = [];
            foreach (self::COLUMNS as $col) {
                $idx = array_search($col, $headers, true);
                $row[$col] = $idx === false ? '' : trim((string) ($values[$idx] ?? ''));
            }
            $rows[] = ['line' => $i + 2, 'data' => $row];
        }

        return $rows;
    }

    /** Apply the validation rules from Section 8.3 to every row. */
    public function validate(array $rows): array
    {
        $seen = [];
        $existing = Service::pluck('service_name')->map(fn ($n) => mb_strtolower($n))->flip();

        foreach ($rows as &$row) {
            $d = &$row['data'];
            $errors = [];
            $warnings = [];

            foreach (self::REQUIRED as $col) {
                if ($d[$col] === '') {
                    $errors[] = strtoupper($col).' is required.';
                }
            }

            $d['category'] = match (strtolower($d['category'])) { 'pms' => 'PMS', 'repair' => 'Repair', default => $d['category'] };
            if ($d['category'] !== '' && ! in_array($d['category'], ['PMS', 'Repair'], true)) {
                $errors[] = 'CATEGORY must be PMS or Repair.';
            }
            if ($d['base_price'] !== '' && (! is_numeric($d['base_price']) || $d['base_price'] < 0)) {
                $errors[] = 'BASE_PRICE must be a number ≥ 0.';
            }
            if ($d['est_duration_min'] !== '' && (! ctype_digit($d['est_duration_min']) || (int) $d['est_duration_min'] <= 0)) {
                $errors[] = 'EST_DURATION_MIN must be a whole number > 0.';
            }
            foreach (['pms_interval_km', 'pms_interval_months'] as $col) {
                if ($d[$col] === '') {
                    $d[$col] = '0';
                } elseif (! ctype_digit($d[$col])) {
                    $errors[] = strtoupper($col).' must be a whole number ≥ 0.';
                }
            }
            if (mb_strlen($d['service_name']) > 120) {
                $errors[] = 'SERVICE_NAME is longer than 120 characters.';
            }

            $key = mb_strtolower($d['service_name']);
            if ($key !== '' && isset($seen[$key])) {
                $errors[] = "Duplicate of line {$seen[$key]} in this file.";
            } elseif ($key !== '') {
                $seen[$key] = $row['line'];
            }

            if (! $errors && $d['category'] === 'PMS' && (int) $d['pms_interval_km'] === 0 && (int) $d['pms_interval_months'] === 0) {
                $warnings[] = 'PMS service has no interval (km or months), so no reminder will be computed.';
            }

            $row['errors'] = $errors;
            $row['warnings'] = $warnings;
            $row['exists'] = ! $errors && $existing->has($key);
        }

        return $rows;
    }

    /**
     * Save the valid rows. $existingMode is "update" or "skip";
     * rows with warnings are saved only when $acceptWarnings is true.
     */
    public function import(array $rows, string $existingMode, bool $acceptWarnings): array
    {
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'rejected' => 0];

        DB::transaction(function () use ($rows, $existingMode, $acceptWarnings, &$result) {
            foreach ($rows as $row) {
                if ($row['errors'] || ($row['warnings'] && ! $acceptWarnings)) {
                    $result['rejected']++;
                    continue;
                }
                $d = $row['data'];
                $values = [
                    'category' => $d['category'],
                    'base_price' => round((float) $d['base_price'], 2),
                    'est_duration_min' => (int) $d['est_duration_min'],
                    'pms_interval_km' => (int) $d['pms_interval_km'],
                    'pms_interval_months' => (int) $d['pms_interval_months'],
                ];
                $service = Service::whereRaw('LOWER(service_name) = ?', [mb_strtolower($d['service_name'])])->first();

                if ($service && $existingMode === 'skip') {
                    $result['skipped']++;
                    continue;
                }
                if ($service) {
                    $service->update($values);
                    $result['updated']++;
                    AuditLog::record('service.import.update', "Line {$row['line']}: {$service->service_name}");
                } else {
                    Service::create(['service_name' => $d['service_name'], ...$values]);
                    $result['created']++;
                    AuditLog::record('service.import.create', "Line {$row['line']}: {$d['service_name']}");
                }
            }
        });

        return $result;
    }

    private function readCsv(string $path): array
    {
        $rows = [];
        $fh = fopen($path, 'r');
        while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            $rows[] = $r;
        }
        fclose($fh);

        return $rows;
    }

    private function readXlsx(string $path): array
    {
        $rows = [];
        $reader = new XlsxReader;
        $reader->open($path);
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v, $row->toArray());
            }
            break; // first sheet only
        }
        $reader->close();

        return $rows;
    }
}
