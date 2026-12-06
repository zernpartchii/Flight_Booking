<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $upcoming = $user->bookings()
            ->with('outbound.flight.airline', 'outbound.flight.origin', 'outbound.flight.destination', 'inbound')
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
            ->whereHas('outbound', fn ($q) => $q->where('departs_at', '>=', now()))
            ->get()
            ->sortBy(fn ($b) => $b->outbound->departs_at)
            ->take(3);

        $stats = [
            'upcoming' => $user->bookings()->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
                ->whereHas('outbound', fn ($q) => $q->where('departs_at', '>=', now()))->count(),
            'awaiting_payment' => $user->bookings()->where('status', BookingStatus::Pending->value)->where('payment_status', 'unpaid')->count(),
            'completed' => $user->bookings()->where('status', BookingStatus::Completed->value)->count(),
        ];

        $appointments = $user->appointments()->with('slot')
            ->whereIn('status', ['pending', 'approved'])
            ->whereHas('slot', fn ($q) => $q->whereDate('date', '>=', today()))
            ->get()
            ->sortBy(fn ($a) => $a->slot->startsAt());

        return view('account.index', compact('user', 'upcoming', 'stats', 'appointments'));
    }

    public function edit(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
        ], ['phone.regex' => 'Enter a valid contact number.']);

        $user->fill($data)->save();

        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return back()->with('success', 'Password changed.');
    }
}
