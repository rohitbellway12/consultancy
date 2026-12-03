<?php

namespace App\Http\Middleware;

use App\Models\University;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UniversityAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $university = Auth::guard('university')->user();

        if (!$university) {
            if (session()->has('university_id')) {
                $university = University::find(session('university_id'));
                if ($university) {
                    Auth::guard('university')->login($university);
                }
            }
        }

        if (!$university) {
            return redirect()->route('university.login')
                ->with('error', 'Please login to access the university dashboard.');
        }

        if ($university->status !== 'active') {
            Auth::guard('university')->logout();
            session()->forget('university_id');

            return redirect()->route('university.login')
                ->with('error', 'Your university account is inactive. Please contact system administrator.');
        }

        return $next($request);
    }
}
