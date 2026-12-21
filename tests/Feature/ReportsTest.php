<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Issue #19: dashboard charts and report export. */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // demo data includes one paid visit
        $this->admin = User::where('role', 'Admin')->first();
        $this->payment = Payment::first();
    }

    public function test_dashboard_and_reports_show_charts(): void
    {
        $this->payment->update(['paid_at' => now()]); // paid today, so it is in this week's chart

        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('Sales, last 7 days')->assertSee('Top services this month')
            ->assertSee('₱'.number_format($this->payment->total_amount));

        $this->actingAs($this->admin)->get('/admin/reports')->assertOk()
            ->assertSee('Sales by payment method')->assertSee('Services performed')
            ->assertSee('Export Excel')->assertSee('Save as PDF');
    }

    public function test_report_exports_to_excel_with_all_sheets(): void
    {
        $day = $this->payment->paid_at->toDateString();

        $response = $this->actingAs($this->admin)->get("/admin/reports/export?from={$day}&to={$day}");
        $response->assertOk()->assertDownload("MotoCare_Report_{$day}_to_{$day}.xlsx");

        $reader = new Reader;
        $reader->open($response->baseResponse->getFile()->getPathname());
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();

        $this->assertSame(['Summary', 'Daily sales', 'Services', 'Transactions'], array_keys($sheets));
        $summary = collect($sheets['Summary'])->filter(fn ($r) => count($r) === 2)->mapWithKeys(fn ($r) => [$r[0] => $r[1]]);
        $this->assertEquals((float) $this->payment->total_amount, $summary['Total sales (₱)']);
        $this->assertSame(1, $summary['Paid job orders']);
        $this->assertSame($this->payment->receiptNo(), $sheets['Transactions'][1][0]);
        $this->assertCount(2, $sheets['Transactions']); // header + the one payment
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.export']);
    }

    public function test_only_admins_can_export(): void
    {
        $rider = User::where('role', 'Customer')->first();
        $mechanic = User::where('role', 'Mechanic')->first();

        $this->actingAs($rider)->get('/admin/reports/export')->assertForbidden();
        $this->actingAs($mechanic)->get('/admin/reports/export')->assertForbidden();
    }
}
