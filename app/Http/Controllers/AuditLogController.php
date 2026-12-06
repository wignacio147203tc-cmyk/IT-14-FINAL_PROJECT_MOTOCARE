<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** Audit log of critical actions by user and time (Feature 9). */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->query('user_id'), fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', "$a%"))
            ->when($request->query('date'), fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest('created_at')->latest('log_id')
            ->paginate(40)->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'users' => User::where('role', '!=', 'Customer')->orderBy('full_name')->get(),
            'actions' => AuditLog::query()->selectRaw('DISTINCT action')->orderBy('action')->pluck('action')
                ->map(fn ($a) => explode('.', $a)[0])->unique()->values(),
        ]);
    }
}
