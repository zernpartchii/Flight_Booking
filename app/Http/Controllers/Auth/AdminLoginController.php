<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminLoginController extends Controller
{
    public function create()
    {
        return view('auth.admin-login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $valid = Auth::attempt($credentials, $request->boolean('remember'));

        // Same message for every failure so the form does not reveal which accounts exist.
        if (! $valid || ! Auth::user()->isAdmin() || ! Auth::user()->is_active) {
            if ($valid) {
                Auth::logout();
            }

            return back()->withInput($request->only('email'))->withErrors(['email' => 'These credentials do not match an administrator account.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}
