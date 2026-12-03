<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UniversityProfileController extends Controller
{
    public function show()
    {
        $university = Auth::guard('university')->user();
        
        $assignedStudentsCount = Student::where('university_id', $university->id)
            ->whereNotNull('agent_id')
            ->where('status', 'completed')
            ->count();

        return view('pages.university.profile.index', compact('university', 'assignedStudentsCount'));
    }

    public function update(Request $request)
    {
        $university = Auth::guard('university')->user();

        $request->validate([
            'phone'   => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $university->update([
            'phone'   => $request->phone,
            'address' => $request->address,
        ]);

        return back()->with('success', 'Campus contact details updated successfully!');
    }

    public function requestPasswordReset(Request $request)
    {
        $university = Auth::guard('university')->user();

        $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $notes = $request->filled('notes') ? trim($request->notes) : 'Standard institutional password reset requested.';

        $university->update([
            'password_reset_requested_at' => now(),
            'password_reset_notes'        => $notes,
        ]);

        ActivityLog::log(
            'password_reset_request',
            'universities',
            "University '{$university->name}' ({$university->university_code}) submitted a password reset request. Note: {$notes}"
        );

        return back()->with('success', 'Your password reset request has been dispatched to REIAC Central Administration. The administrator will review and update your credentials.');
    }

    public function cancelPasswordReset()
    {
        $university = Auth::guard('university')->user();

        $university->update([
            'password_reset_requested_at' => null,
            'password_reset_notes'        => null,
        ]);

        return back()->with('success', 'Password reset request has been cancelled.');
    }
}
