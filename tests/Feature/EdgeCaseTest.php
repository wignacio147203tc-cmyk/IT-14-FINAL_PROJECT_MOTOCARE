<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\JobOrder;
use App\Models\MaintenanceHistory;
use App\Models\Motorcycle;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use App\Services\JobOrderService;
use App\Services\PmsCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Boundary inputs for the client's business rules (README, "Edge cases").
 * Each test pins the exact value where a rule switches from yes to no.
 * The shop has 2 active mechanics here, so each slot takes 2 motorcycles.
 */
class EdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mech;
    private User $rider;
    private Service $oil;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:15', 'Asia/Manila')); // Monday morning

        $this->admin = User::create(['full_name' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'password', 'role' => 'Admin']);
        $this->mech = User::create(['full_name' => 'Mech One', 'email' => 'm1@t.test', 'password_hash' => 'password', 'role' => 'Mechanic']);
        User::create(['full_name' => 'Mech Two', 'email' => 'm2@t.test', 'password_hash' => 'password', 'role' => 'Mechanic']);
        $this->rider = User::create(['full_name' => 'Rider', 'email' => 'r@t.test', 'phone' => '0917', 'password_hash' => 'password', 'role' => 'Customer']);
        $this->oil = Service::create(['service_name' => 'Change Oil', 'category' => 'PMS', 'base_price' => 150, 'est_duration_min' => 30, 'pms_interval_km' => 3000, 'pms_interval_months' => 3]);
    }

    private function bike(string $plate, int $km = 1000): Motorcycle
    {
        return Motorcycle::create(['user_id' => $this->rider->user_id, 'plate_number' => $plate, 'make' => 'Honda', 'model' => 'Click', 'current_mileage_km' => $km]);
    }

    private function book(Motorcycle $m, string $date, string $slot)
    {
        return $this->actingAs($this->rider)->post('/bookings', [
            'motorcycle_id' => $m->motorcycle_id, 'service_id' => $this->oil->service_id,
            'booking_date' => $date, 'time_slot' => $slot,
        ]);
    }

    /** Book, check in and complete a job for this motorcycle at the given odometer reading. */
    private function completedJob(Motorcycle $m, int $odometer): JobOrder
    {
        $this->book($m, today()->toDateString(), '16:00')->assertSessionHasNoErrors();
        $jobs = app(JobOrderService::class);
        $job = $jobs->checkIn(Booking::where('motorcycle_id', $m->motorcycle_id)->latest('booking_id')->first());
        $jobs->updateWork($job, ['status' => 'Completed', 'diagnosis' => 'd', 'service_notes' => 'n', 'mileage_at_service_km' => $odometer]);

        return $job->fresh();
    }

    // ── Feature 3: slot capacity and booking window ─────────────────────────

    public function test_slot_takes_exactly_as_many_bookings_as_mechanics_then_suggests_the_next_slot(): void
    {
        $this->book($this->bike('AAA-001'), '2026-12-07', '10:00')->assertSessionHasNoErrors();
        $this->book($this->bike('AAA-002'), '2026-12-07', '10:00')->assertSessionHasNoErrors(); // 2 of 2: still allowed

        $this->book($this->bike('AAA-003'), '2026-12-07', '10:00')
            ->assertSessionHasErrors(['time_slot' => 'That time slot is full or no longer available. Next available slot: Mon, Dec 7 at 11:00 AM.']);
        $this->assertSame(2, Booking::count());
    }

    public function test_a_slot_stays_bookable_until_its_hour_ends(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:59:59', 'Asia/Manila'));
        $this->book($this->bike('AAA-001'), '2026-12-07', '10:00')->assertSessionHasNoErrors();

        Carbon::setTestNow(Carbon::parse('2026-12-07 11:00:01', 'Asia/Manila'));
        $this->book($this->bike('AAA-002'), '2026-12-07', '10:00')->assertSessionHasErrors('time_slot');
    }

    public function test_booking_window_is_today_up_to_30_days_ahead(): void
    {
        $this->book($this->bike('AAA-001'), '2026-12-06', '10:00')->assertSessionHasErrors('booking_date'); // yesterday
        $this->book($this->bike('AAA-002'), '2027-01-06', '10:00')->assertSessionHasNoErrors();         // exactly +30 days
        $this->book($this->bike('AAA-003'), '2027-01-07', '10:00')->assertSessionHasErrors('booking_date'); // +31 days
    }

    public function test_same_motorcycle_cannot_be_booked_twice_on_one_day_but_can_after_cancelling(): void
    {
        $bike = $this->bike('AAA-001');
        $this->book($bike, '2026-12-08', '09:00')->assertSessionHasNoErrors();
        $this->book($bike, '2026-12-08', '14:00')->assertSessionHasErrors('booking_date');

        $this->actingAs($this->rider)->post('/bookings/'.Booking::first()->booking_id.'/cancel')->assertSessionHasNoErrors();
        $this->book($bike, '2026-12-08', '14:00')->assertSessionHasNoErrors();
    }

    // ── Feature 7: PMS due date and reminders ───────────────────────────────

    public function test_next_pms_uses_whichever_comes_first_and_handles_month_end(): void
    {
        $due = PmsCalculator::nextDue($this->oil, Carbon::parse('2027-01-31'), 12000);
        $this->assertSame(['next_due_date' => '2027-04-30', 'next_due_km' => 15000], $due); // Jan 31 + 3 months has no Apr 31

        $monthly = Service::create(['service_name' => 'Monthly Check', 'category' => 'PMS', 'base_price' => 0, 'est_duration_min' => 10, 'pms_interval_km' => 0, 'pms_interval_months' => 1]);
        $this->assertSame('2027-02-28', PmsCalculator::nextDue($monthly, Carbon::parse('2027-01-31'), 0)['next_due_date']);

        $kmOnly = Service::create(['service_name' => 'Km Check', 'category' => 'PMS', 'base_price' => 0, 'est_duration_min' => 10, 'pms_interval_km' => 5000, 'pms_interval_months' => 0]);
        $this->assertSame(['next_due_date' => null, 'next_due_km' => 17000], PmsCalculator::nextDue($kmOnly, Carbon::parse('2027-01-31'), 12000));
    }

    public function test_reminder_is_sent_exactly_7_days_before_the_due_date_but_not_8(): void
    {
        $a = $this->bike('AAA-001');
        $b = $this->bike('AAA-002');
        $this->completedJob($a, 1000);
        $this->completedJob($b, 1000);
        MaintenanceHistory::where('motorcycle_id', $a->motorcycle_id)->update(['next_due_date' => '2026-12-14', 'next_due_km' => null]); // today + 7
        MaintenanceHistory::where('motorcycle_id', $b->motorcycle_id)->update(['next_due_date' => '2026-12-15', 'next_due_km' => null]); // today + 8

        $this->assertSame(1, app(PmsCalculator::class)->sendReminders());
        $this->assertStringContainsString('AAA-001', Notification::where('type', 'PMS Reminder')->sole()->message);
    }

    public function test_reminder_is_sent_exactly_300_km_before_the_due_mileage_but_not_301(): void
    {
        $a = $this->bike('AAA-001');
        $b = $this->bike('AAA-002');
        $this->completedJob($a, 1200); // next due at 4,200 km
        $this->completedJob($b, 1200);
        $a->update(['current_mileage_km' => 3900]); // 300 km before
        $b->update(['current_mileage_km' => 3899]); // 301 km before

        $this->assertSame(1, app(PmsCalculator::class)->sendReminders());
        $this->assertStringContainsString('AAA-001', Notification::where('type', 'PMS Reminder')->sole()->message);
    }

    // ── Job completion and billing ──────────────────────────────────────────

    public function test_odometer_equal_to_the_last_reading_is_accepted_one_km_lower_is_not(): void
    {
        $bike = $this->bike('AAA-001', 5000);
        $this->book($bike, '2026-12-07', '16:00');
        $job = app(JobOrderService::class)->checkIn(Booking::first());
        $url = "/jobs/{$job->job_order_id}/work";
        $done = ['status' => 'Completed', 'diagnosis' => 'Worn oil', 'service_notes' => 'Changed oil'];

        $this->actingAs($this->admin)->put($url, $done + ['mileage_at_service_km' => 4999])->assertSessionHasErrors('mileage_at_service_km');
        $this->actingAs($this->admin)->put($url, $done + ['mileage_at_service_km' => 5000])->assertSessionHasNoErrors();
        $this->assertSame('Completed', $job->fresh()->status);
    }

    public function test_cash_exactly_equal_to_the_total_is_accepted_one_centavo_short_is_not(): void
    {
        $job = $this->completedJob($this->bike('AAA-001'), 1000);
        $this->assertSame(150.0, $job->load('items')->computeTotal());

        $this->actingAs($this->admin)->post("/admin/billing/{$job->job_order_id}", ['payment_method' => 'Cash', 'amount_tendered' => '149.99'])
            ->assertSessionHasErrors('amount_tendered');
        $this->actingAs($this->admin)->post("/admin/billing/{$job->job_order_id}", ['payment_method' => 'Cash', 'amount_tendered' => '150.00'])
            ->assertSessionHasNoErrors();
        $this->assertSame('150.00', $job->fresh()->payment->total_amount);
    }

    // ── Feature 6: the panel's messy file test ──────────────────────────────

    public function test_clean_sample_file_imports_every_row(): void
    {
        $file = UploadedFile::fake()->createWithContent('sample.csv', file_get_contents(base_path('docs/sample/service-catalog-sample.csv')));
        $this->actingAs($this->admin)->post('/admin/services/import/preview', ['file' => $file])->assertSessionHasNoErrors();

        $rows = collect(session('service_import')['rows']);
        $this->assertCount(15, $rows);
        $this->assertSame([], $rows->flatMap(fn ($r) => $r['errors'])->all());

        $this->actingAs($this->admin)->post('/admin/services/import/confirm', ['existing' => 'update'])->assertSessionHasNoErrors();
        $this->assertSame(16, Service::count()); // 15 imported + the existing Change Oil
    }

    public function test_messy_file_imports_good_rows_and_reports_each_bad_row_with_a_reason(): void
    {
        $csv = file_get_contents(base_path('docs/sample/service-catalog-sample.csv'))
            .",PMS,100,20,0,0\n"                          // line 17: blank required name
            ."Fork Oil Change,PMS,\"1,200\",45,8000,12\n" // line 18: number with a comma
            ."Headlight Repair,Repair,250,1 hour,0,0\n"    // line 19: duration not a number
            ."Gear Oil Change,PMS,120.00,20,6000,6\n"      // line 20: duplicate of line 8
            ."Seat Repair,Upholstery,300,60,0,0\n";        // line 21: unknown category

        $this->actingAs($this->admin)->post('/admin/services/import/preview', ['file' => UploadedFile::fake()->createWithContent('messy.csv', $csv)])
            ->assertSessionHasNoErrors();

        $bad = collect(session('service_import')['rows'])->filter(fn ($r) => $r['errors'])->mapWithKeys(fn ($r) => [$r['line'] => $r['errors'][0]]);
        $this->assertSame([
            17 => 'SERVICE_NAME is required.',
            18 => 'BASE_PRICE must be a number ≥ 0.',
            19 => 'EST_DURATION_MIN must be a whole number > 0.',
            20 => 'Duplicate of line 8 in this file.',
            21 => 'CATEGORY must be PMS or Repair.',
        ], $bad->all());

        $this->get('/admin/services/import')->assertOk()->assertSee('Duplicate of line 8 in this file.');
        $this->post('/admin/services/import/confirm', ['existing' => 'update'])->assertSessionHasNoErrors();
        $this->assertSame(16, Service::count()); // only the 15 good rows were added
        $this->assertFalse(Service::where('service_name', 'Fork Oil Change')->exists());
    }
}
