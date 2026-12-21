<?php

namespace Tests\Feature;

use App\Mail\PmsReminderMail;
use App\Models\MaintenanceHistory;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Issue #18: forgot password and email reminders. */
class PasswordResetAndEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $rider;

    private const SENT = 'If that email belongs to a MotoCare account, a password reset link has been sent to it.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->rider = User::create(['full_name' => 'Rider', 'email' => 'r@t.test', 'password_hash' => 'old-password', 'role' => 'Customer']);
    }

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get('/login')->assertOk()->assertSee('Forgot password?');
        $this->get('/forgot-password')->assertOk()->assertSee('Email me a reset link');
    }

    public function test_reset_link_is_emailed_to_a_registered_active_account(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'r@t.test'])->assertSessionHas('status', fn ($s) => str_starts_with($s, self::SENT));

        Notification::assertSentTo($this->rider, ResetPassword::class, function (ResetPassword $n) {
            $mail = $n->toMail($this->rider);

            return $mail->subject === 'Reset your MotoCare password'
                && str_contains($mail->actionUrl, '/reset-password/'.$n->token);
        });
    }

    public function test_unknown_and_inactive_emails_get_the_same_answer_but_no_email(): void
    {
        Notification::fake();
        $inactive = User::create(['full_name' => 'Old', 'email' => 'old@t.test', 'password_hash' => 'x', 'role' => 'Customer', 'is_active' => false]);

        $this->post('/forgot-password', ['email' => 'nobody@t.test'])->assertSessionHas('status', fn ($s) => str_starts_with($s, self::SENT));
        $this->post('/forgot-password', ['email' => 'old@t.test'])->assertSessionHas('status', fn ($s) => str_starts_with($s, self::SENT));

        Notification::assertNotSentTo($inactive, ResetPassword::class);
        Notification::assertNothingSent();
    }

    public function test_a_valid_link_sets_the_new_password_once(): void
    {
        $token = Password::createToken($this->rider);
        $this->get("/reset-password/{$token}?email=r@t.test")->assertOk()->assertSee('Set a new password');

        $this->post('/reset-password', ['token' => $token, 'email' => 'r@t.test', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect('/login')->assertSessionHas('status');

        $this->post('/login', ['email' => 'r@t.test', 'password' => 'old-password'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'r@t.test', 'password' => 'new-password'])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password_reset', 'user_id' => $this->rider->user_id]);

        // The same link cannot be used twice.
        auth()->logout();
        $this->post('/reset-password', ['token' => $token, 'email' => 'r@t.test', 'password' => 'another-one', 'password_confirmation' => 'another-one'])
            ->assertSessionHasErrors('email');
    }

    public function test_bad_tokens_and_weak_passwords_are_refused(): void
    {
        $this->post('/reset-password', ['token' => 'wrong', 'email' => 'r@t.test', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasErrors('email');

        $token = Password::createToken($this->rider);
        $this->post('/reset-password', ['token' => $token, 'email' => 'r@t.test', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => $token, 'email' => 'r@t.test', 'password' => 'new-password', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
    }

    public function test_mail_server_failure_shows_a_friendly_message(): void
    {
        Password::shouldReceive('sendResetLink')->andThrow(new \RuntimeException('Connection timed out'));

        $this->post('/forgot-password', ['email' => 'r@t.test'])
            ->assertSessionHasErrors(['email' => 'The email could not be sent right now. Please try again later or ask the shop to reset your password.']);
    }

    public function test_pms_reminder_is_emailed_and_admin_can_send_reminders_now(): void
    {
        Mail::fake();
        $this->seed(); // demo data has a completed Change Oil for Maria's 123-ABC
        $admin = User::where('role', 'Admin')->first();
        $history = MaintenanceHistory::with('motorcycle.owner')->whereNotNull('next_due_km')->first();
        $history->motorcycle->update(['current_mileage_km' => $history->next_due_km - 100]); // within 300 km

        $this->actingAs($admin)->post('/admin/pms-reminders')->assertSessionHas('success', 'Sent 1 PMS reminder(s) to riders.');

        Mail::assertSent(PmsReminderMail::class, function (PmsReminderMail $mail) use ($history) {
            $html = $mail->render();

            return $mail->hasTo($history->motorcycle->owner->email)
                && str_contains($html, $history->motorcycle->plate_number)
                && str_contains($html, 'Book a slot');
        });
        $this->assertDatabaseHas('audit_logs', ['action' => 'pms.remind']);

        // Reminders go out once: pressing again sends nothing new.
        $this->actingAs($admin)->post('/admin/pms-reminders')->assertSessionHas('success', fn ($s) => str_starts_with($s, 'No PMS reminders are due'));
        Mail::assertSentCount(1);

        $rider = User::where('role', 'Customer')->first();
        $this->actingAs($rider)->post('/admin/pms-reminders')->assertForbidden();
    }
}
