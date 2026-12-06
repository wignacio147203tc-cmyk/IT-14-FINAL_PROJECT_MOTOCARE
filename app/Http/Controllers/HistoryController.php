<?php

namespace App\Http\Controllers;

use App\Models\Motorcycle;
use Illuminate\Http\Request;

/** Screen 10: Maintenance History and PMS Reminders (UC-10). */
class HistoryController extends Controller
{
    public function show(Request $request, Motorcycle $motorcycle)
    {
        $u = $request->user();
        abort_unless(
            $u->isAdmin()
            || ($u->isCustomer() && $motorcycle->user_id === $u->user_id)
            // Mechanics see the history of motorcycles they are (or were) servicing.
            || ($u->isMechanic() && $motorcycle->jobOrders()->where('mechanic_id', $u->user_id)->exists()),
            403
        );

        return view('history.show', [
            'moto' => $motorcycle->load('owner'),
            'due' => $motorcycle->nextPmsDue(),
            'jobs' => $motorcycle->jobOrders()->with(['items', 'mechanic', 'booking.service', 'payment'])
                ->whereIn('status', ['Completed', 'Released'])->orderByDesc('date_completed')->get(),
        ]);
    }
}
