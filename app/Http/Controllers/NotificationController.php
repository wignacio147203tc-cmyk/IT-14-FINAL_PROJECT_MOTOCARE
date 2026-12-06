<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'items' => $request->user()->alerts()->latest('sent_at')->latest('notification_id')->paginate(20),
        ]);
    }

    public function readAll(Request $request)
    {
        $request->user()->alerts()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
