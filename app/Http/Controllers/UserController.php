<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Screen 14: User Management (UC-13). Accounts are deactivated, never deleted. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->query('role'), fn ($q, $r) => $q->where('role', $r))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('full_name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->withCount('motorcycles')
            ->orderBy('role')->orderBy('full_name')
            ->paginate(25)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'Mechanic', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = User::create($data);
        AuditLog::record('user.create', "{$user->full_name} ({$user->role})");

        return redirect()->route('users.index')->with('success', "Account for {$user->full_name} created.");
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->user_id === $request->user()->user_id && ($data['role'] !== 'Admin' || ! $data['is_active'])) {
            return back()->withErrors(['role' => 'You cannot remove your own admin access or deactivate yourself.']);
        }

        $changes = collect($data)->except('password_hash')->filter(fn ($v, $k) => $user->$k != $v)->keys()->join(', ');
        $user->update($data);
        AuditLog::record('user.update', "{$user->full_name}: ".($changes ?: 'no field changes').(isset($data['password_hash']) ? ', password reset' : ''));

        return redirect()->route('users.index')->with('success', 'Account updated.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => [$user ? 'nullable' : 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->user_id, 'user_id')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['Customer', 'Mechanic', 'Admin'])],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        if (! empty($data['password'])) {
            $data['password_hash'] = $data['password'];
        }
        unset($data['password']);

        return $data;
    }
}
