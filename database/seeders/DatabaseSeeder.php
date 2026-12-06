<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Motorcycle;
use App\Models\Service;
use App\Models\User;
use App\Services\JobOrderService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data. Every account's password is "password".
     * Change or deactivate these accounts before the shop goes live.
     */
    public function run(): void
    {
        $admin = User::create(['full_name' => 'Bernardo E. Peteros Jr.', 'email' => 'admin@motocare.test', 'phone' => '09170000001', 'password_hash' => 'password', 'role' => 'Admin']);
        $m1 = User::create(['full_name' => 'Rico Dalisay', 'email' => 'rico@motocare.test', 'phone' => '09170000002', 'password_hash' => 'password', 'role' => 'Mechanic']);
        User::create(['full_name' => 'Jun Mercado', 'email' => 'jun@motocare.test', 'phone' => '09170000003', 'password_hash' => 'password', 'role' => 'Mechanic']);
        User::create(['full_name' => 'Allan Cruz', 'email' => 'allan@motocare.test', 'phone' => '09170000004', 'password_hash' => 'password', 'role' => 'Mechanic']);
        $c1 = User::create(['full_name' => 'Maria Santos', 'email' => 'maria@motocare.test', 'phone' => '09181234567', 'password_hash' => 'password', 'role' => 'Customer']);
        $c2 = User::create(['full_name' => 'Jose Ramos', 'email' => 'jose@motocare.test', 'phone' => '09187654321', 'password_hash' => 'password', 'role' => 'Customer']);

        // Sample catalog from Section 8.3 (replace with the shop's actual price list).
        $services = collect([
            ['Change Oil (PMS)', 'PMS', 150, 30, 3000, 3],
            ['General Tune-Up', 'PMS', 450, 90, 6000, 6],
            ['Brake Inspection and Adjustment', 'PMS', 200, 45, 6000, 6],
            ['Clutch Repair', 'Repair', 600, 120, 0, 0],
            ['Electrical and Wiring Check', 'Repair', 350, 60, 0, 0],
            ['Tire Replacement (Labor)', 'Repair', 150, 40, 0, 0],
        ])->map(fn ($s) => Service::create(array_combine(['service_name', 'category', 'base_price', 'est_duration_min', 'pms_interval_km', 'pms_interval_months'], $s)));

        $bike1 = Motorcycle::create(['user_id' => $c1->user_id, 'plate_number' => '123-ABC', 'make' => 'Honda', 'model' => 'Click 125i', 'year' => 2022, 'current_mileage_km' => 5000]);
        $bike2 = Motorcycle::create(['user_id' => $c2->user_id, 'plate_number' => '456-DEF', 'make' => 'Yamaha', 'model' => 'Mio i 125', 'year' => 2021, 'current_mileage_km' => 15400]);
        Motorcycle::create(['user_id' => $c2->user_id, 'plate_number' => '789-GHI', 'make' => 'Suzuki', 'model' => 'Raider R150', 'year' => 2019, 'current_mileage_km' => 30210]);

        // A past, paid change-oil for Maria's bike: gives history and a PMS due soon.
        $jobs = app(JobOrderService::class);
        $past = Booking::create(['user_id' => $c1->user_id, 'motorcycle_id' => $bike1->motorcycle_id, 'service_id' => $services[0]->service_id,
            'booking_date' => now()->subMonths(3)->toDateString(), 'time_slot' => '09:00', 'queue_number' => 1, 'status' => 'Confirmed', 'source' => 'Online']);
        auth()->setUser($admin);
        $job = $jobs->checkIn($past, $m1->user_id);
        $job->update(['date_opened' => now()->subMonths(3)]);
        $job->items()->create(['item_description' => 'Engine oil 0.8L', 'item_type' => 'Part', 'quantity' => 1, 'unit_price' => 280]);
        $job->update(['labor_cost' => 50]);
        $jobs->updateWork($job, ['status' => 'Completed', 'diagnosis' => 'Oil due for change.', 'service_notes' => 'Replaced engine oil.', 'mileage_at_service_km' => 5300]);
        $job->update(['date_completed' => now()->subMonths(3)]);
        $bike1->update(['current_mileage_km' => 8200]); // ridden since then
        $jobs->pay($job->fresh(), 'Cash', $admin->user_id)->update(['paid_at' => now()->subMonths(3)]);
        \App\Models\MaintenanceHistory::where('job_order_id', $job->job_order_id)->update([
            'service_date' => now()->subMonths(3)->toDateString(),
            'next_due_date' => now()->addDays(3)->toDateString(),
        ]);
        auth()->forgetUser();
    }
}
