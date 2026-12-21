<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\JobOrder;
use App\Models\MaintenanceHistory;
use App\Models\Motorcycle;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * End-to-end checks of the proposal's workflow and Beyond-CRUD features,
 * run on a Monday morning so every slot of the day is still open.
 */
class MotoCareFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mech1;
    private User $mech2;
    private User $rider;
    private Motorcycle $bike;
    private Service $oil;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:15', 'Asia/Manila'));

        $this->admin = User::create(['full_name' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'password', 'role' => 'Admin']);
        $this->mech1 = User::create(['full_name' => 'Mech One', 'email' => 'm1@t.test', 'password_hash' => 'password', 'role' => 'Mechanic']);
        $this->mech2 = User::create(['full_name' => 'Mech Two', 'email' => 'm2@t.test', 'password_hash' => 'password', 'role' => 'Mechanic']);
        $this->rider = User::create(['full_name' => 'Rider', 'email' => 'r@t.test', 'password_hash' => 'password', 'role' => 'Customer']);
        $this->bike = Motorcycle::create(['user_id' => $this->rider->user_id, 'plate_number' => 'AAA-111', 'make' => 'Honda', 'model' => 'Click', 'current_mileage_km' => 1000]);
        $this->oil = Service::create(['service_name' => 'Change Oil', 'category' => 'PMS', 'base_price' => 150, 'est_duration_min' => 30, 'pms_interval_km' => 3000, 'pms_interval_months' => 3]);
    }

    private function bookFor(User $u, Motorcycle $m, string $slot = '10:00', string $date = '2026-12-07')
    {
        return $this->actingAs($u)->post('/bookings', [
            'motorcycle_id' => $m->motorcycle_id, 'service_id' => $this->oil->service_id,
            'booking_date' => $date, 'time_slot' => $slot, 'concern' => 'Oil change',
        ]);
    }

    public function test_registration_creates_a_customer_and_login_works(): void
    {
        $this->post('/register', ['full_name' => 'New Rider', 'email' => 'new@t.test', 'phone' => '0917', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect('/motorcycles/create');
        $this->assertSame('Customer', User::where('email', 'new@t.test')->value('role'));

        auth()->logout();
        $this->post('/login', ['email' => 'r@t.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'r@t.test', 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        $this->rider->update(['is_active' => false]);
        $this->post('/login', ['email' => 'r@t.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_booking_assigns_queue_numbers_and_enforces_capacity_and_double_booking(): void
    {
        $this->bookFor($this->rider, $this->bike)->assertSessionHasNoErrors();
        $b = Booking::first();
        $this->assertSame('Confirmed', $b->status);
        $this->assertSame(1, $b->queue_number);
        $this->assertSame('Booking', Notification::where('user_id', $this->rider->user_id)->value('type'));

        // Same motorcycle, same day: rejected.
        $this->bookFor($this->rider, $this->bike, '11:00')->assertSessionHasErrors('booking_date');

        // Capacity = 2 mechanics: a second bike fills 10:00, a third is refused with a suggestion.
        $b2 = Motorcycle::create(['user_id' => $this->rider->user_id, 'plate_number' => 'BBB-222', 'make' => 'X', 'model' => 'Y']);
        $b3 = Motorcycle::create(['user_id' => $this->rider->user_id, 'plate_number' => 'CCC-333', 'make' => 'X', 'model' => 'Y']);
        $this->bookFor($this->rider, $b2)->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::max('queue_number'));
        $resp = $this->bookFor($this->rider, $b3)->assertSessionHasErrors('time_slot');
        $this->assertStringContainsString('Next available slot', session('errors')->first('time_slot'));
        $this->assertStringContainsString('11:00 AM', session('errors')->first('time_slot'));

        // Past slots are refused.
        $this->bookFor($this->rider, $b3, '08:00', '2026-12-06')->assertSessionHasErrors('booking_date');
    }

    public function test_customer_can_reschedule_and_cancel_only_own_bookings(): void
    {
        $this->bookFor($this->rider, $this->bike);
        $b = Booking::first();
        $this->actingAs($this->rider)->put("/bookings/{$b->booking_id}", ['booking_date' => '2026-12-08', 'time_slot' => '14:00'])->assertSessionHasNoErrors();
        $this->assertSame('14:00', $b->fresh()->time_slot);

        $other = User::create(['full_name' => 'Other', 'email' => 'o@t.test', 'password_hash' => 'password', 'role' => 'Customer']);
        $this->actingAs($other)->post("/bookings/{$b->booking_id}/cancel")->assertForbidden();
        $this->actingAs($this->rider)->post("/bookings/{$b->booking_id}/cancel")->assertRedirect();
        $this->assertSame('Cancelled', $b->fresh()->status);
    }

    public function test_full_visit_check_in_work_completion_history_billing_and_receipt(): void
    {
        $this->bookFor($this->rider, $this->bike);
        $booking = Booking::first();

        // Check-in converts the booking to a job order with the service as a line item, auto-assigned.
        $this->actingAs($this->admin)->post("/admin/bookings/{$booking->booking_id}/check-in")->assertSessionHasNoErrors();
        $job = JobOrder::first();
        $this->assertSame('Checked-in', $booking->fresh()->status);
        $this->assertSame($this->mech1->user_id, $job->mechanic_id);
        $this->assertCount(1, $job->items);

        // Another mechanic cannot touch it; a customer cannot either.
        $this->actingAs($this->mech2)->put("/jobs/{$job->job_order_id}/work", ['status' => 'In Progress'])->assertForbidden();
        $this->actingAs($this->rider)->put("/jobs/{$job->job_order_id}/work", ['status' => 'In Progress'])->assertForbidden();

        $this->actingAs($this->mech1)->put("/jobs/{$job->job_order_id}/work", ['status' => 'In Progress'])->assertSessionHasNoErrors();
        // Billing before completion is refused.
        $this->actingAs($this->admin)->get("/admin/billing/{$job->job_order_id}")->assertStatus(422);

        // Completing needs diagnosis, notes and mileage; mileage cannot go backwards.
        $this->actingAs($this->mech1)->put("/jobs/{$job->job_order_id}/work", ['status' => 'Completed'])
            ->assertSessionHasErrors(['diagnosis', 'service_notes', 'mileage_at_service_km']);
        $this->actingAs($this->mech1)->put("/jobs/{$job->job_order_id}/work", ['status' => 'Completed', 'diagnosis' => 'd', 'service_notes' => 'n', 'mileage_at_service_km' => 500])
            ->assertSessionHasErrors('mileage_at_service_km');
        $this->actingAs($this->mech1)->put("/jobs/{$job->job_order_id}/work", ['status' => 'Completed', 'diagnosis' => 'Old oil', 'service_notes' => 'Changed oil', 'mileage_at_service_km' => 1200])
            ->assertSessionHasNoErrors();

        $job->refresh();
        $this->assertSame('Completed', $job->status);
        $this->assertSame(1200, $this->bike->fresh()->current_mileage_km);
        $h = MaintenanceHistory::first();
        $this->assertSame(4200, $h->next_due_km);
        $this->assertSame('2027-03-07', $h->next_due_date->toDateString());

        // Admin adds a part and labor; total = labor + Σ qty × price.
        $this->actingAs($this->admin)->post("/admin/jobs/{$job->job_order_id}/items", ['item_type' => 'Part', 'item_description' => 'Oil 0.8L', 'quantity' => 2, 'unit_price' => 140])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put("/admin/jobs/{$job->job_order_id}/charges", ['labor_cost' => 50, 'mechanic_id' => $this->mech1->user_id])->assertSessionHasNoErrors();
        $this->assertSame(480.0, $job->fresh()->load('items')->computeTotal());

        // Cash tendered below total is refused; then payment succeeds.
        $this->actingAs($this->admin)->post("/admin/billing/{$job->job_order_id}", ['payment_method' => 'Cash', 'amount_tendered' => 100])->assertSessionHasErrors('amount_tendered');
        $this->actingAs($this->admin)->post("/admin/billing/{$job->job_order_id}", ['payment_method' => 'Cash', 'amount_tendered' => 500])->assertRedirect();
        $p = Payment::first();
        $this->assertSame('480.00', $p->total_amount);
        $this->assertSame('Released', $job->fresh()->status);

        // Paid jobs are locked; paying twice is refused.
        $this->actingAs($this->admin)->post("/admin/jobs/{$job->job_order_id}/items", ['item_type' => 'Other', 'item_description' => 'x', 'quantity' => 1, 'unit_price' => 1])->assertStatus(422);
        $this->actingAs($this->admin)->post("/admin/billing/{$job->job_order_id}", ['payment_method' => 'Cash'])->assertSessionHasErrors('payment_method');

        // Receipt: owner and admin can view, another customer cannot.
        $this->actingAs($this->rider)->get("/receipts/{$p->payment_id}")->assertOk()->assertSee('480.00');
        $other = User::create(['full_name' => 'Other', 'email' => 'o@t.test', 'password_hash' => 'password', 'role' => 'Customer']);
        $this->actingAs($other)->get("/receipts/{$p->payment_id}")->assertForbidden();
        $this->actingAs($other)->get("/motorcycles/{$this->bike->motorcycle_id}/history")->assertForbidden();
        $this->actingAs($this->rider)->get("/motorcycles/{$this->bike->motorcycle_id}/history")->assertOk()->assertSee('4,200 km');
    }

    public function test_walk_in_with_new_plate_creates_customer_motorcycle_and_job(): void
    {
        $this->actingAs($this->admin)->post('/admin/bookings/walk-in', [
            'plate_number' => 'new-999', 'service_id' => $this->oil->service_id,
            'full_name' => 'Walk In', 'phone' => '0999', 'make' => 'Yamaha', 'model' => 'Mio', 'current_mileage_km' => 5000,
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/bookings')->assertSessionHas('success');

        $b = Booking::first();
        $this->assertSame('Walk-in', $b->source);
        $this->assertSame('08:00', $b->time_slot);
        $this->assertSame('NEW-999', $b->motorcycle->plate_number);
        $this->assertNotNull($b->jobOrder);

        // Known plate needs no customer details.
        $this->actingAs($this->admin)->post('/admin/bookings/walk-in', ['plate_number' => 'aaa-111', 'service_id' => $this->oil->service_id])->assertSessionHasNoErrors()->assertRedirect('/admin/bookings');
        $this->assertSame($this->rider->user_id, Booking::latest('booking_id')->first()->user_id);
    }

    public function test_queue_estimates_wait_from_service_durations(): void
    {
        $bikes = collect(range(1, 3))->map(fn ($i) => Motorcycle::create(['user_id' => $this->rider->user_id, 'plate_number' => "Q-$i", 'make' => 'X', 'model' => 'Y']));
        foreach ($bikes as $bk) {
            $this->actingAs($this->admin)->post('/admin/bookings/walk-in', ['plate_number' => $bk->plate_number, 'service_id' => $this->oil->service_id]);
        }
        $rows = app(\App\Services\QueueService::class)->today();
        $this->assertSame([1, 2, 3], $rows->pluck('position')->all());
        // 30-minute jobs shared by 2 mechanics: 0 and 15 minutes. The 8:00 slot holds
        // only 2 (one per mechanic), so the third walk-in waits for its 9:00 slot.
        $this->assertSame([0, 15, 45], $rows->pluck('wait_min')->all());
        $this->assertSame(['08:00', '08:00', '09:00'], $rows->map(fn ($r) => $r['booking']->time_slot)->all());

        $this->actingAs($this->rider)->get('/queue')->assertOk()->assertSee('W-001');
    }

    public function test_pms_reminder_is_sent_once_when_due(): void
    {
        $this->bookFor($this->rider, $this->bike);
        $job = app(\App\Services\JobOrderService::class)->checkIn(Booking::first());
        app(\App\Services\JobOrderService::class)->updateWork($job, ['status' => 'Completed', 'diagnosis' => 'd', 'service_notes' => 'n', 'mileage_at_service_km' => 1200]);

        $this->artisan('motocare:pms-reminders')->expectsOutput('Sent 0 PMS reminder(s).');

        $this->bike->update(['current_mileage_km' => 4000]); // within 300 km of 4,200
        $this->artisan('motocare:pms-reminders')->expectsOutput('Sent 1 PMS reminder(s).');
        $this->artisan('motocare:pms-reminders')->expectsOutput('Sent 0 PMS reminder(s).');
        $this->assertSame(1, Notification::where('type', 'PMS Reminder')->count());
    }

    public function test_csv_import_validates_rows_and_updates_or_skips_existing(): void
    {
        $this->actingAs($this->admin);

        $bad = UploadedFile::fake()->createWithContent('bad.csv', "SERVICE_NAME,PRICE\nX,1\n");
        $this->post('/admin/services/import/preview', ['file' => $bad])->assertSessionHasErrors('file');

        $csv = "SERVICE_NAME,CATEGORY,BASE_PRICE,EST_DURATION_MIN,PMS_INTERVAL_KM,PMS_INTERVAL_MONTHS\n"
            ."Change Oil,PMS,175.00,30,3000,3\n"        // existing → update
            ."Tune-Up,pms,450,90,6000,6\n"               // new (category normalised)
            ."Wash,Other,50,10,0,0\n"                    // bad category
            .",Repair,10,10,0,0\n"                       // missing name
            ."Brake,Repair,-5,0,0,0\n"                   // bad price and duration
            ."Tune-Up,PMS,450,90,6000,6\n"               // duplicate in file
            ."Valve Check,PMS,300,40,0,0\n";             // warning: PMS without interval
        $this->post('/admin/services/import/preview', ['file' => UploadedFile::fake()->createWithContent('cat.csv', $csv)])->assertSessionHasNoErrors();

        $rows = collect(session('service_import')['rows']);
        $this->assertSame([false, false, true, true, true, true, false], $rows->map(fn ($r) => (bool) $r['errors'])->all());
        $this->assertTrue($rows[0]['exists']);
        $this->assertNotEmpty($rows[6]['warnings']);
        $this->get('/admin/services/import')->assertOk()->assertSee('Rejected');

        $this->post('/admin/services/import/confirm', ['existing' => 'update'])->assertSessionHasNoErrors();
        $this->assertSame('175.00', $this->oil->fresh()->base_price);
        $this->assertTrue(Service::where('service_name', 'Tune-Up')->exists());
        $this->assertFalse(Service::where('service_name', 'Valve Check')->exists()); // warning not accepted
        $this->assertGreaterThan(0, \App\Models\AuditLog::where('action', 'like', 'service.import%')->count());

        // Skip mode leaves existing prices alone; accepting warnings imports the flagged row.
        $this->post('/admin/services/import/preview', ['file' => UploadedFile::fake()->createWithContent('c2.csv', "SERVICE_NAME,CATEGORY,BASE_PRICE,EST_DURATION_MIN,PMS_INTERVAL_KM,PMS_INTERVAL_MONTHS\nChange Oil,PMS,999,30,3000,3\nValve Check,PMS,300,40,0,0\n")]);
        $this->post('/admin/services/import/confirm', ['existing' => 'skip', 'accept_warnings' => 1]);
        $this->assertSame('175.00', $this->oil->fresh()->base_price);
        $this->assertTrue(Service::where('service_name', 'Valve Check')->exists());
    }

    public function test_users_update_own_profile_and_change_password(): void
    {
        $this->actingAs($this->rider)->get('/profile')->assertOk()->assertSee('r@t.test');

        // Details: validation, unique email, then a real update
        $this->actingAs($this->rider)->put('/profile', ['full_name' => 'Rider', 'email' => 'r@t.test', 'phone' => ''])
            ->assertSessionHasErrors('phone');
        $this->actingAs($this->rider)->put('/profile', ['full_name' => 'Rider', 'email' => 'm1@t.test', 'phone' => '0917'])
            ->assertSessionHasErrors('email');
        $this->actingAs($this->rider)->put('/profile', ['full_name' => 'Rider Santos', 'email' => 'rider@t.test', 'phone' => '09171234567', 'role' => 'Admin'])
            ->assertSessionHasNoErrors();
        $this->rider->refresh();
        $this->assertSame(['Rider Santos', 'rider@t.test', '09171234567', 'Customer'], [$this->rider->full_name, $this->rider->email, $this->rider->phone, $this->rider->role]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'profile.update', 'user_id' => $this->rider->user_id]);

        // Mechanics and admins may leave the phone blank
        $this->actingAs($this->mech1)->put('/profile', ['full_name' => 'Mech One', 'email' => 'm1@t.test', 'phone' => ''])
            ->assertSessionHasNoErrors();

        // Password: wrong current, mismatch, same as current, then success
        $this->actingAs($this->rider)->put('/profile/password', ['current_password' => 'wrong', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($this->rider)->put('/profile/password', ['current_password' => 'password', 'password' => 'newsecret1', 'password_confirmation' => 'other1234'])
            ->assertSessionHasErrors('password');
        $this->actingAs($this->rider)->put('/profile/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');
        $this->actingAs($this->rider)->put('/profile/password', ['current_password' => 'password', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])
            ->assertSessionHasNoErrors();

        auth()->logout();
        $this->post('/login', ['email' => 'rider@t.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'rider@t.test', 'password' => 'newsecret1'])->assertRedirect('/dashboard');

        $this->get('/profile')->assertOk();
        auth()->logout();
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_role_based_access(): void
    {
        foreach (['/admin/bookings', '/admin/billing', '/admin/services', '/admin/users', '/admin/reports', '/admin/audit-logs', '/jobs'] as $url) {
            $this->actingAs($this->rider)->get($url)->assertForbidden();
        }
        foreach (['/admin/bookings', '/admin/services', '/bookings/create', '/motorcycles'] as $url) {
            $this->actingAs($this->mech1)->get($url)->assertForbidden();
        }
        $this->actingAs($this->rider)->get("/motorcycles/{$this->bike->motorcycle_id}/edit")->assertOk();
        $other = User::create(['full_name' => 'Other', 'email' => 'o@t.test', 'password_hash' => 'password', 'role' => 'Customer']);
        $this->actingAs($other)->get("/motorcycles/{$this->bike->motorcycle_id}/edit")->assertForbidden();
    }

    public function test_every_screen_renders_for_its_roles(): void
    {
        $this->seed(); // full demo data, including a paid job and history
        $admin = User::where('role', 'Admin')->first();
        $mech = User::where('email', 'rico@motocare.test')->first();
        $cust = User::where('email', 'maria@motocare.test')->first();
        $job = JobOrder::first();
        $moto = $job->motorcycle;
        $svc = Service::first();

        $pages = [
            [$admin, ['/dashboard', '/queue', '/notifications', '/admin/bookings', '/bookings/create', "/bookings/create?user_id={$cust->user_id}", '/jobs', "/jobs/{$job->job_order_id}",
                '/admin/billing', "/receipts/{$job->payment->payment_id}", '/motorcycles', '/motorcycles/create', "/motorcycles/{$moto->motorcycle_id}/history",
                '/admin/services', '/admin/services/create', "/admin/services/{$svc->service_id}/edit", '/admin/services/import', '/admin/services/import/template',
                '/admin/users', '/admin/users/create', "/admin/users/{$cust->user_id}/edit", '/admin/reports', '/admin/audit-logs', '/profile']],
            [$mech, ['/dashboard', '/queue', '/profile', '/jobs', "/jobs/{$job->job_order_id}", "/motorcycles/{$moto->motorcycle_id}/history"]],
            [$cust, ['/dashboard', '/queue', '/profile', '/notifications', '/motorcycles', '/motorcycles/create', '/bookings/create', '/my-bookings', "/jobs/{$job->job_order_id}", "/motorcycles/{$moto->motorcycle_id}/history", "/receipts/{$job->payment->payment_id}"]],
        ];

        foreach ($pages as [$user, $urls]) {
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }
}
