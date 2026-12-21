<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\JobOrderItem;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Screen 15: sales and service reports (UC-16), with charts and Excel export. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.index', $this->report($request));
    }

    /** Download the same report as an Excel workbook (.xlsx). */
    public function export(Request $request)
    {
        $r = $this->report($request);
        $bold = new Style(fontBold: true);
        $money = new Style(format: '#,##0.00');
        $name = 'MotoCare_Report_'.$r['from']->format('Y-m-d').'_to_'.$r['to']->format('Y-m-d').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'report');

        $writer = new XlsxWriter;
        $writer->openToFile($path);

        // Sheet 1: summary
        $writer->getCurrentSheet()->setName('Summary');
        $writer->addRow(Row::fromValuesWithStyle(['MotoCare Sales & Service Report · Dike Garage'], $bold));
        $writer->addRow(Row::fromValues(['Period', $r['from']->format('M j, Y').' – '.$r['to']->format('M j, Y')]));
        $writer->addRow(Row::fromValues(['Generated', now()->format('M j, Y g:i A')]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Item', 'Value'], $bold));
        $writer->addRow(Row::fromValuesWithStyles(['Total sales (₱)', (float) $r['total']], [1 => $money]));
        $writer->addRow(Row::fromValues(['Paid job orders', $r['payments']->count()]));
        $writer->addRow(Row::fromValuesWithStyles(['Average ticket (₱)', (float) $r['average']], [1 => $money]));
        foreach (['total' => 'Bookings', 'online' => 'Online bookings', 'walkin' => 'Walk-ins', 'noshow' => 'No-shows', 'cancelled' => 'Cancelled'] as $key => $label) {
            $writer->addRow(Row::fromValues([$label, $r['bookingStats'][$key]]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Sales by payment method', '₱'], $bold));
        foreach ($r['byMethod'] as $method => $amount) {
            $writer->addRow(Row::fromValuesWithStyles([$method, (float) $amount], [1 => $money]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(['Sales breakdown', '₱'], $bold));
        foreach ($r['byType'] as $type => $amount) {
            $writer->addRow(Row::fromValuesWithStyles([$type.' charges', (float) $amount], [1 => $money]));
        }
        $writer->addRow(Row::fromValuesWithStyles(['Labor', (float) $r['labor']], [1 => $money]));

        // Sheet 2: daily sales
        $writer->addNewSheetAndMakeItCurrent()->setName('Daily sales');
        $writer->addRow(Row::fromValuesWithStyle(['Date', 'Paid jobs', 'Sales (₱)'], $bold));
        foreach ($r['daily'] as $day => $d) {
            $writer->addRow(Row::fromValuesWithStyles([$day, $d['count'], (float) $d['total']], [2 => $money]));
        }

        // Sheet 3: services performed
        $writer->addNewSheetAndMakeItCurrent()->setName('Services');
        $writer->addRow(Row::fromValuesWithStyle(['Service', 'Times performed'], $bold));
        foreach ($r['byService'] as $service => $count) {
            $writer->addRow(Row::fromValues([$service, $count]));
        }

        // Sheet 4: every transaction
        $writer->addNewSheetAndMakeItCurrent()->setName('Transactions');
        $writer->addRow(Row::fromValuesWithStyle(['Receipt', 'Date paid', 'Job order', 'Customer', 'Plate', 'Service', 'Method', 'Amount (₱)'], $bold));
        foreach ($r['payments'] as $p) {
            $writer->addRow(Row::fromValuesWithStyles([
                $p->receiptNo(),
                $p->paid_at->format('Y-m-d H:i'),
                $p->jobOrder->code(),
                $p->jobOrder->motorcycle->owner->full_name,
                $p->jobOrder->motorcycle->plate_number,
                $p->jobOrder->booking->service->service_name,
                $p->payment_method,
                (float) $p->total_amount,
            ], [7 => $money]));
        }
        $writer->close();

        AuditLog::record('report.export', $r['from']->toDateString().' to '.$r['to']->toDateString());

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** All figures for one date range (default: this month so far). */
    private function report(Request $request): array
    {
        try {
            $from = Carbon::parse($request->query('from', now()->startOfMonth()))->startOfDay();
            $to = Carbon::parse($request->query('to', today()))->endOfDay();
        } catch (\Throwable) {
            [$from, $to] = [now()->startOfMonth(), now()->endOfDay()];
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $payments = Payment::with(['jobOrder.motorcycle.owner', 'jobOrder.booking.service'])
            ->where('payment_status', 'Paid')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();

        $daily = $payments->groupBy(fn ($p) => $p->paid_at->toDateString())
            ->map(fn ($g) => ['count' => $g->count(), 'total' => $g->sum('total_amount')]);

        $paidJobIds = $payments->pluck('job_order_id');
        $items = JobOrderItem::whereIn('job_order_id', $paidJobIds)->get();

        $byService = Booking::with('service')
            ->whereHas('jobOrder', fn ($q) => $q->whereIn('job_order_id', $paidJobIds))->get()
            ->groupBy('service.service_name')
            ->map(fn ($g) => $g->count())->sortDesc();

        $bookings = Booking::whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->get();
        $total = $payments->sum('total_amount');

        return [
            'from' => $from, 'to' => $to,
            'payments' => $payments,
            'total' => $total,
            'average' => $payments->count() ? $total / $payments->count() : 0,
            'daily' => $daily,
            'byService' => $byService,
            'byMethod' => $payments->groupBy('payment_method')->map(fn ($g) => $g->sum('total_amount'))->sortDesc(),
            'byType' => $items->groupBy('item_type')->map(fn ($g) => $g->sum(fn ($i) => $i->lineTotal())),
            'labor' => $payments->sum(fn ($p) => $p->jobOrder->labor_cost),
            'bookingStats' => [
                'total' => $bookings->count(),
                'online' => $bookings->where('source', 'Online')->count(),
                'walkin' => $bookings->where('source', 'Walk-in')->count(),
                'noshow' => $bookings->where('status', 'No-show')->count(),
                'cancelled' => $bookings->where('status', 'Cancelled')->count(),
            ],
        ];
    }
}
