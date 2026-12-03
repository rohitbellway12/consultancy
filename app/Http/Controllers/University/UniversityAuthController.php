<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\University;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UniversityAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('university')->check()) {
            return redirect()->route('university.dashboard');
        }

        return view('pages.university.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login_id' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginId = trim($credentials['login_id']);

        $university = University::where('email', $loginId)
            ->orWhere('university_code', $loginId)
            ->orWhere('unique_code', $loginId)
            ->first();

        if (!$university || !Hash::check($credentials['password'], $university->password)) {
            return back()->withErrors(['login_id' => 'Invalid email/code or password.'])->withInput($request->only('login_id'));
        }

        if ($university->status !== 'active') {
            return back()->withErrors(['login_id' => 'Your university account is inactive. Please contact administrator.'])->withInput($request->only('login_id'));
        }

        Auth::guard('university')->login($university, $request->boolean('remember'));
        session(['university_id' => $university->id]);

        return redirect()->route('university.dashboard')->with('success', 'Welcome back, ' . $university->name . '!');
    }

    public function logout(Request $request)
    {
        Auth::guard('university')->logout();
        $request->session()->forget('university_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('university.login')->with('success', 'Logged out successfully.');
    }
}
