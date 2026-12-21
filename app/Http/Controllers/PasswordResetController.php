<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/**
 * Forgot password: the user asks for a link by email, then sets a new password.
 * Links expire after 60 minutes and can only be used once.
 */
class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Only active accounts get a link.
        try {
            $status = Password::sendResetLink(['email' => $request->input('email'), 'is_active' => true]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['email' => 'The email could not be sent right now. Please try again later or ask the shop to reset your password.'])->onlyInput('email');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'A reset link was just sent. Please wait a minute before asking again.'])->onlyInput('email');
        }

        // The same message whether or not the email has an account, so nobody can
        // use this form to find out who is registered.
        return back()->with('status', 'If that email belongs to a MotoCare account, a password reset link has been sent to it. The link works for 60 minutes.');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            [...$request->only('email', 'password', 'password_confirmation', 'token'), 'is_active' => true],
            function (User $user, string $password) {
                $user->forceFill(['password_hash' => $password])->setRememberToken(Str::random(60));
                $user->save();
                AuditLog::create(['user_id' => $user->user_id, 'action' => 'auth.password_reset', 'details' => $user->email, 'ip_address' => request()->ip()]);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This reset link is invalid or has expired. Please ask for a new one.'])->onlyInput('email');
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now log in with your new password.');
    }
}
