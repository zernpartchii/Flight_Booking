<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = User::customers()
            ->withCount('bookings')
            ->withSum(['bookings as spent' => fn ($q) => $q->where('payment_status', 'paid')], 'total_amount')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(User $customer)
    {
        $this->ensureCustomer($customer);

        $bookings = $customer->bookings()
            ->with('outbound.flight.origin', 'outbound.flight.destination', 'outbound.flight.airline')
            ->latest()->paginate(10);

        $appointments = $customer->appointments()->with('slot')->latest()->take(10)->get();

        $stats = [
            'bookings' => $customer->bookings()->count(),
            'active' => $customer->bookings()->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])->count(),
            'cancelled' => $customer->bookings()->where('status', BookingStatus::Cancelled->value)->count(),
            'spent' => (float) $customer->bookings()->where('payment_status', 'paid')->sum('total_amount'),
        ];

        return view('admin.customers.show', compact('customer', 'bookings', 'appointments', 'stats'));
    }

    public function update(Request $request, User $customer)
    {
        $this->ensureCustomer($customer);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
        ], ['phone.regex' => 'Enter a valid contact number.']);

        $customer->fill($data)->save();

        return back()->with('success', 'Customer details updated.');
    }

    public function toggle(User $customer)
    {
        $this->ensureCustomer($customer);

        $customer->is_active = ! $customer->is_active;
        $customer->save();

        return back()->with('success', $customer->is_active ? 'Account activated.' : 'Account deactivated. The customer can no longer log in.');
    }

    /** Administrator accounts are not managed from the customer module. */
    private function ensureCustomer(User $user): void
    {
        abort_if($user->isAdmin(), 404);
    }
}
