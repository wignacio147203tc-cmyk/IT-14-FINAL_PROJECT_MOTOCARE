<?php

namespace App\Http\Controllers;

use App\Services\BookingScheduler;
use App\Services\QueueService;

class QueueController extends Controller
{
    public function board(QueueService $queue, BookingScheduler $scheduler)
    {
        $rows = $queue->today();

        return view('queue.board', [
            'rows' => $rows,
            'serving' => $rows->where('state', 'Now serving'),
            'mechanics' => $scheduler->capacity(),
        ]);
    }
}
