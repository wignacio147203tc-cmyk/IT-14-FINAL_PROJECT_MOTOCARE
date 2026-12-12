<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** My Profile: every user edits their own details and changes their own password. */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->loadCount(['motorcycles', 'bookings', 'assignedJobs']);

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
            'phone' => [$user->isCustomer() ? 'required' : 'nullable', 'string', 'max:30'],
        ]);

        $changes = collect($data)->filter(fn ($v, $k) => $user->$k != $v)->keys()->join(', ');
        if ($changes === '') {
            return back()->with('success', 'No changes to save.');
        }

        $user->update($data);
        AuditLog::record('profile.update', "{$user->full_name}: {$changes}");

        return back()->with('success', 'Your profile has been updated.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'The new password must be different from your current password.',
        ]);

        $user = $request->user();
        $user->update(['password_hash' => $request->input('password')]);
        $request->session()->regenerate();
        AuditLog::record('profile.password', $user->full_name);

        return back()->with('success', 'Your password has been changed.');
    }
}
