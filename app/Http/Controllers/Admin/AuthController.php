<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // 1. Check if email exists at all
        $user = \App\Models\User::where('email', $request->email)->first();

        if (! $user) {
            return back()
                ->withErrors(['email' => 'No account found with this email address.'])
                ->withInput();
        }

        // 2. Check if user is an admin
        if ($user->role !== 'admin') {
            return back()
                ->withErrors(['email' => 'This account is not authorized to access the admin panel.'])
                ->withInput();
        }

        // 3. Check if active
        if (! $user->is_active) {
            return back()
                ->withErrors(['email' => 'Your account has been deactivated.'])
                ->withInput();
        }

        if (! \Illuminate\Support\Facades\Auth::attempt(
            ['email' => $request->email, 'password' => $request->password, 'library_id' => $user->library_id],
            $request->boolean('remember')
        )) {
            return back()
                ->withErrors(['email' => 'Incorrect password.'])
                ->withInput();
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
