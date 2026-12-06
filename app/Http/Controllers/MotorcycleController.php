<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Motorcycle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Feature 2: Motorcycle Profile Management (Customer: own; Admin: all). */
class MotorcycleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = Motorcycle::with('owner')->withCount('jobOrders')->orderBy('plate_number');

        if ($user->isCustomer()) {
            $q->where('user_id', $user->user_id);
        } elseif ($search = $request->query('q')) {
            $q->where(fn ($w) => $w->where('plate_number', 'like', "%$search%")
                ->orWhere('model', 'like', "%$search%")
                ->orWhereHas('owner', fn ($o) => $o->where('full_name', 'like', "%$search%")));
        }

        return view('motorcycles.index', ['motorcycles' => $q->paginate(20)->withQueryString()]);
    }

    public function create(Request $request)
    {
        return view('motorcycles.form', ['moto' => new Motorcycle(['user_id' => $request->query('user_id')]), 'customers' => $this->customers($request)]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $moto = Motorcycle::create($data);
        AuditLog::record('motorcycle.create', $moto->label());

        return redirect()->to($request->input('back', route('motorcycles.index')))->with('success', "Motorcycle {$moto->plate_number} added.");
    }

    public function edit(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeOwner($request, $motorcycle);

        return view('motorcycles.form', ['moto' => $motorcycle, 'customers' => $this->customers($request)]);
    }

    public function update(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeOwner($request, $motorcycle);
        $data = $this->validated($request, $motorcycle);

        // The odometer never goes backwards.
        if ($data['current_mileage_km'] < $motorcycle->current_mileage_km && ! $request->user()->isAdmin()) {
            return back()->withInput()->withErrors(['current_mileage_km' => "Mileage cannot be lower than the recorded {$motorcycle->current_mileage_km} km."]);
        }

        $motorcycle->update($data);
        AuditLog::record('motorcycle.update', $motorcycle->label());

        return redirect()->route('motorcycles.index')->with('success', 'Motorcycle updated.');
    }

    public function destroy(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeOwner($request, $motorcycle);

        if ($motorcycle->bookings()->exists()) {
            return back()->withErrors(['motorcycle' => 'This motorcycle has bookings or service records, so it cannot be removed.']);
        }
        AuditLog::record('motorcycle.delete', $motorcycle->label());
        $motorcycle->delete();

        return back()->with('success', 'Motorcycle removed.');
    }

    private function authorizeOwner(Request $request, Motorcycle $m): void
    {
        abort_unless($request->user()->isAdmin() || $m->user_id === $request->user()->user_id, 403);
    }

    private function customers(Request $request)
    {
        return $request->user()->isAdmin() ? User::where('role', 'Customer')->orderBy('full_name')->get() : collect();
    }

    private function validated(Request $request, ?Motorcycle $moto = null): array
    {
        $request->merge(['plate_number' => strtoupper(trim((string) $request->input('plate_number')))]);

        $data = $request->validate([
            'user_id' => [Rule::requiredIf($request->user()->isAdmin()), 'nullable', Rule::exists('users', 'user_id')->where('role', 'Customer')],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('motorcycles', 'plate_number')->ignore($moto?->motorcycle_id, 'motorcycle_id')],
            'make' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'between:1970,'.(now()->year + 1)],
            'current_mileage_km' => ['required', 'integer', 'min:0', 'max:999999'],
        ]);

        if (! $request->user()->isAdmin()) {
            $data['user_id'] = $request->user()->user_id;
        }

        return $data;
    }
}
