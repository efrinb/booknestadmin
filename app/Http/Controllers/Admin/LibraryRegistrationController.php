<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Library;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class LibraryRegistrationController extends Controller
{
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            // Library Details
            'library_name'    => 'required|string|max:255',
            'library_email'   => 'required|email|max:255|unique:libraries,email',
            'library_phone'   => 'nullable|string|max:20',
            'library_address' => 'nullable|string',
            
            // Admin Details
            'admin_name'      => 'required|string|max:255',
            'admin_email'     => 'required|email|max:255|unique:users,email',
            'admin_password'  => 'required|string|min:8|confirmed',
        ]);

        try {
            DB::beginTransaction();

            // 1. Create Library
            $library = Library::create([
                'name'      => $request->library_name,
                'email'     => $request->library_email,
                'phone'     => $request->library_phone,
                'address'   => $request->library_address,
                'timezone'  => 'Asia/Kolkata', // Default
                'currency'  => 'INR',          // Default
                'is_active' => true,
            ]);

            // 2. Create Admin User
            $user = User::create([
                'library_id' => $library->id,
                'name'       => $request->admin_name,
                'email'      => $request->admin_email,
                'password'   => Hash::make($request->admin_password),
                'role'       => 'admin',
                'is_active'  => true,
            ]);

            DB::commit();

            // 3. Login and Redirect
            Auth::login($user);

            return redirect()->route('admin.dashboard')
                ->with('success', 'Library registered successfully! Welcome to BookNest.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withErrors(['error' => 'Failed to register library. Please try again.'])
                ->withInput();
        }
    }
}
