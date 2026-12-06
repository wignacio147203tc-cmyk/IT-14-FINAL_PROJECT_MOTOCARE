<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JobOrder;
use App\Models\JobOrderItem;
use App\Models\Service;
use App\Models\User;
use App\Services\JobOrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Screens 8-9: Job-Order Management and Mechanic Work Page (UC-08, UC-09). */
class JobOrderController extends Controller
{
    public function __construct(private JobOrderService $jobs) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', $user->isMechanic() ? 'open' : null);

        $q = JobOrder::with(['motorcycle.owner', 'mechanic', 'booking.service', 'items'])
            ->when($user->isMechanic(), fn ($q) => $q->where('mechanic_id', $user->user_id))
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['Pending', 'In Progress', 'On Hold']))
            ->when($status && $status !== 'open', fn ($q) => $q->where('status', $status))
            ->when($request->query('mechanic_id'), fn ($q, $m) => $q->where('mechanic_id', $m))
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('motorcycle', fn ($m) => $m->where('plate_number', 'like', "%$s%")))
            ->orderByRaw("CASE status WHEN 'In Progress' THEN 0 WHEN 'Pending' THEN 1 WHEN 'On Hold' THEN 2 WHEN 'Completed' THEN 3 ELSE 4 END")
            ->orderByDesc('date_opened');

        return view('jobs.index', [
            'jobs' => $q->paginate(20)->withQueryString(),
            'status' => $status,
            'mechanics' => $user->isAdmin() ? User::where('role', 'Mechanic')->orderBy('full_name')->get() : collect(),
        ]);
    }

    public function show(Request $request, JobOrder $job)
    {
        $this->authorizeView($request, $job);
        $job->load(['motorcycle.owner', 'mechanic', 'booking.service', 'items.service', 'payment.cashier']);

        return view('jobs.show', [
            'job' => $job,
            'services' => Service::where('is_active', true)->orderBy('service_name')->get(),
            'mechanics' => User::where('role', 'Mechanic')->where('is_active', true)->orderBy('full_name')->get(),
            'recent' => $job->motorcycle->history()->with('service')->where('job_order_id', '!=', $job->job_order_id)
                ->orderByDesc('service_date')->take(5)->get(),
        ]);
    }

    /** Mechanic (assigned) or Admin: status, diagnosis, service notes, mileage. */
    public function updateWork(Request $request, JobOrder $job)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $job->mechanic_id === $user->user_id, 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(JobOrder::MECHANIC_STATUSES)],
            'diagnosis' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('status') === 'Completed')],
            'service_notes' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('status') === 'Completed')],
            'mileage_at_service_km' => ['nullable', 'integer', 'min:0', 'max:999999', Rule::requiredIf($request->input('status') === 'Completed')],
        ], [
            'diagnosis.required' => 'Enter the diagnosis before completing the job.',
            'service_notes.required' => 'Describe the work performed before completing the job.',
            'mileage_at_service_km.required' => 'Record the odometer reading before completing the job.',
        ]);

        $this->jobs->updateWork($job, $data);

        return back()->with('success', $data['status'] === 'Completed'
            ? "{$job->code()} completed. Mileage and maintenance history updated; the job is ready for billing."
            : "{$job->code()} saved ({$job->status}).");
    }

    /** Admin: labor charge and mechanic assignment. */
    public function updateCharges(Request $request, JobOrder $job)
    {
        abort_if($job->isLocked(), 422, 'This job order is already paid.');
        $data = $request->validate([
            'labor_cost' => ['required', 'numeric', 'min:0', 'max:999999'],
            'mechanic_id' => ['nullable', Rule::exists('users', 'user_id')->where('role', 'Mechanic')],
        ]);
        $old = $job->only(['labor_cost', 'mechanic_id']);
        $job->update($data);
        AuditLog::record('job.charges', "{$job->code()}: labor {$old['labor_cost']} → {$job->labor_cost}, mechanic #{$old['mechanic_id']} → #{$job->mechanic_id}");

        return back()->with('success', 'Labor and assignment saved.');
    }

    public function addItem(Request $request, JobOrder $job)
    {
        abort_if($job->isLocked(), 422, 'This job order is already paid.');
        $data = $request->validate([
            'item_type' => ['required', Rule::in(['Service', 'Part', 'Other'])],
            'service_id' => ['nullable', 'required_if:item_type,Service', Rule::exists('services', 'service_id')],
            'item_description' => ['nullable', 'required_unless:item_type,Service', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'unit_price' => ['nullable', 'required_unless:item_type,Service', 'numeric', 'min:0', 'max:999999'],
        ], ['service_id.required_if' => 'Choose a service from the catalog.', 'item_description.required_unless' => 'Enter a description.', 'unit_price.required_unless' => 'Enter the unit price.']);

        if ($data['item_type'] === 'Service') {
            $service = Service::find($data['service_id']);
            $data['item_description'] = $data['item_description'] ?: $service->service_name;
            $data['unit_price'] = $data['unit_price'] ?? $service->base_price;
        } else {
            $data['service_id'] = null;
        }

        $item = $job->items()->create($data);
        AuditLog::record('job.item.add', "{$job->code()}: {$item->quantity} × {$item->item_description} @ {$item->unit_price}");

        // A service added to an already completed job still goes into the history.
        if ($job->status === 'Completed' && $item->service_id) {
            $job->load('items');
            $exists = $job->motorcycle->history()->where('job_order_id', $job->job_order_id)->where('service_id', $item->service_id)->exists();
            if (! $exists) {
                $job->motorcycle->history()->create([
                    'job_order_id' => $job->job_order_id,
                    'service_id' => $item->service_id,
                    'service_date' => $job->date_completed->toDateString(),
                    'mileage_km' => $job->mileage_at_service_km,
                    ...\App\Services\PmsCalculator::nextDue($item->service, $job->date_completed, (int) $job->mileage_at_service_km),
                ]);
            }
        }

        return back()->with('success', 'Charge added.');
    }

    public function removeItem(JobOrder $job, JobOrderItem $item)
    {
        abort_if($job->isLocked(), 422, 'This job order is already paid.');
        abort_unless($item->job_order_id === $job->job_order_id, 404);
        AuditLog::record('job.item.remove', "{$job->code()}: {$item->quantity} × {$item->item_description} @ {$item->unit_price}");
        $item->delete();

        return back()->with('success', 'Charge removed.');
    }

    private function authorizeView(Request $request, JobOrder $job): void
    {
        $u = $request->user();
        abort_unless(
            $u->isAdmin()
            || ($u->isMechanic() && $job->mechanic_id === $u->user_id)
            || ($u->isCustomer() && $job->motorcycle->user_id === $u->user_id),
            403
        );
    }
}
