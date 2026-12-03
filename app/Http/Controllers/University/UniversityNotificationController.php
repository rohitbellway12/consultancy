<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\UniversityNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UniversityNotificationController extends Controller
{
    public function index(Request $request)
    {
        $university = Auth::guard('university')->user();
        $filter = $request->get('filter', 'all');

        $query = UniversityNotification::forUniversity($university->id)->latest();

        if ($filter === 'unread') {
            $readBroadcastIds = UniversityNotification::readBroadcastIds($university->id);
            $query->where(function ($q) use ($university, $readBroadcastIds) {
                $q->where(function ($sub) use ($university) {
                    $sub->where('university_id', $university->id)
                        ->where('is_read', false);
                })->orWhere(function ($sub) use ($readBroadcastIds) {
                    $sub->whereNull('university_id');
                    if (! empty($readBroadcastIds)) {
                        $sub->whereNotIn('id', $readBroadcastIds);
                    }
                });
            });
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = UniversityNotification::unreadCountFor($university->id);
        $totalCount = UniversityNotification::forUniversity($university->id)->count();

        return view('pages.university.notifications.index', compact(
            'university',
            'notifications',
            'unreadCount',
            'totalCount',
            'filter'
        ));
    }

    public function markAsRead(Request $request, UniversityNotification $notification)
    {
        $university = Auth::guard('university')->user();

        if (! is_null($notification->university_id) && (int) $notification->university_id !== (int) $university->id) {
            abort(403, 'Unauthorized notification access.');
        }

        UniversityNotification::markAsReadFor($university->id, $notification);
        $unreadCount = UniversityNotification::unreadCountFor($university->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request)
    {
        $university = Auth::guard('university')->user();
        UniversityNotification::markAllAsReadFor($university->id);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function downloadAttachment(UniversityNotification $notification)
    {
        $university = Auth::guard('university')->user();

        if (! is_null($notification->university_id) && (int) $notification->university_id !== (int) $university->id) {
            abort(403, 'Unauthorized notification attachment access.');
        }

        if (! $notification->attachment_path || ! Storage::disk('public')->exists($notification->attachment_path)) {
            return back()->with('error', 'Circular attachment file could not be found.');
        }

        $fullPath = Storage::disk('public')->path($notification->attachment_path);
        $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeBase = \Illuminate\Support\Str::slug($notification->title) ?: 'reiac-circular';
        $downloadName = $extension ? "{$safeBase}.{$extension}" : $safeBase;

        return response()->download($fullPath, $downloadName);
    }
}
