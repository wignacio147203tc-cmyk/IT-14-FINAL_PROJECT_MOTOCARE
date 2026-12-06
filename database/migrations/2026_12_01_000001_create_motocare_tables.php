<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MotoCare core tables, as designed in Section 8.2 of the proposal (3NF).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorcycles', function (Blueprint $table) {
            $table->id('motorcycle_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('plate_number', 20)->unique();
            $table->string('make', 60);
            $table->string('model', 60);
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('current_mileage_km')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id('service_id');
            $table->string('service_name', 120)->unique();
            $table->enum('category', ['PMS', 'Repair']);
            $table->decimal('base_price', 10, 2)->default(0);
            $table->unsignedInteger('est_duration_min');
            $table->unsignedInteger('pms_interval_km')->default(0);
            $table->unsignedInteger('pms_interval_months')->default(0);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id('booking_id');
            $table->foreignId('user_id')->constrained('users', 'user_id');
            $table->foreignId('motorcycle_id')->constrained('motorcycles', 'motorcycle_id');
            $table->foreignId('service_id')->constrained('services', 'service_id');
            $table->date('booking_date');
            $table->string('time_slot', 5); // HH:MM, start of the slot
            $table->unsignedInteger('queue_number');
            $table->enum('status', ['Pending', 'Confirmed', 'Checked-in', 'Completed', 'Cancelled', 'No-show'])->default('Confirmed');
            $table->enum('source', ['Online', 'Walk-in'])->default('Online');
            $table->string('concern', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['booking_date', 'time_slot']);
        });

        Schema::create('job_orders', function (Blueprint $table) {
            $table->id('job_order_id');
            $table->foreignId('booking_id')->unique()->constrained('bookings', 'booking_id');
            $table->foreignId('motorcycle_id')->constrained('motorcycles', 'motorcycle_id');
            $table->foreignId('mechanic_id')->nullable()->constrained('users', 'user_id');
            $table->text('complaint')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('service_notes')->nullable();
            $table->decimal('labor_cost', 10, 2)->default(0);
            $table->unsignedInteger('mileage_at_service_km')->nullable();
            $table->enum('status', ['Pending', 'In Progress', 'On Hold', 'Completed', 'Released'])->default('Pending');
            $table->timestamp('date_opened')->useCurrent();
            $table->timestamp('date_completed')->nullable();
        });

        Schema::create('job_order_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('job_order_id')->constrained('job_orders', 'job_order_id')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services', 'service_id')->nullOnDelete();
            $table->string('item_description', 200);
            $table->enum('item_type', ['Service', 'Part', 'Other']);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->foreignId('job_order_id')->unique()->constrained('job_orders', 'job_order_id');
            $table->decimal('total_amount', 10, 2);
            $table->enum('payment_method', ['Cash', 'GCash', 'Other']);
            $table->enum('payment_status', ['Paid', 'Unpaid'])->default('Paid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('received_by')->constrained('users', 'user_id');
        });

        Schema::create('maintenance_history', function (Blueprint $table) {
            $table->id('history_id');
            $table->foreignId('motorcycle_id')->constrained('motorcycles', 'motorcycle_id')->cascadeOnDelete();
            $table->foreignId('job_order_id')->constrained('job_orders', 'job_order_id');
            $table->foreignId('service_id')->constrained('services', 'service_id');
            $table->date('service_date');
            $table->unsignedInteger('mileage_km');
            $table->date('next_due_date')->nullable();
            $table->unsignedInteger('next_due_km')->nullable();
            $table->timestamp('reminded_at')->nullable(); // set when a PMS reminder has been sent
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->enum('type', ['PMS Reminder', 'Booking', 'Job Update']);
            $table->string('message', 500);
            $table->boolean('is_read')->default(false);
            $table->timestamp('sent_at')->useCurrent();
        });

        // Audit log for critical actions (Feature 9)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('log_id');
            $table->foreignId('user_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('action', 60);
            $table->string('details', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notifications', 'maintenance_history', 'payments', 'job_order_items', 'job_orders', 'bookings', 'services', 'motorcycles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
