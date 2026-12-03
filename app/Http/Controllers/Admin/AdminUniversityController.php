<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityExportLog;
use App\Models\UniversityNotification;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminUniversityController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        UniversityExportLog::ensureTableExists();

        $query = University::withCount([
            'students' => function ($q) {
                $q->where('status', 'completed');
            },
            'exportLogs',
        ]);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('university_code', 'like', "%{$search}%")
                  ->orWhere('unique_code', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $universities = $query->latest()->paginate(15)->withQueryString();
        $universityOptions = University::orderBy('name')->get(['id', 'name', 'university_code']);
        $sentNotifications = UniversityNotification::with('university')->latest()->take(50)->get();
        $totalUniversities = University::count();
        $activeUniversities = University::where('status', 'active')->count();
        $totalExportLogs = UniversityExportLog::count();

        $this->log('view', 'universities', 'Admin viewed Universities management list');

        return view('pages.admin.universities.index', compact(
            'universities',
            'universityOptions',
            'sentNotifications',
            'totalUniversities',
            'activeUniversities',
            'totalExportLogs'
        ));
    }

    public function exportLogs(Request $request)
    {
        UniversityExportLog::ensureTableExists();

        $query = UniversityExportLog::with('university')->latest();

        if ($request->filled('university_id')) {
            $query->where('university_id', $request->university_id);
        }

        if ($request->filled('export_type')) {
            $query->where('export_type', $request->export_type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                  ->orWhere('filters_summary', 'like', "%{$search}%")
                  ->orWhereHas('university', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('university_code', 'like', "%{$search}%");
                  });
            });
        }

        $logs = $query->paginate(20)->withQueryString();
        $universities = University::orderBy('name')->get(['id', 'name', 'university_code']);
        $stats = [
            'total'       => UniversityExportLog::count(),
            'excel'       => UniversityExportLog::where('export_type', 'excel')->count(),
            'pdf'         => UniversityExportLog::whereIn('export_type', ['pdf', 'student_pdf'])->count(),
            'today'       => UniversityExportLog::whereDate('created_at', today())->count(),
        ];

        $this->log('view', 'universities', 'Admin viewed University Export Reason Logs');

        return view('pages.admin.universities.export_logs', compact(
            'logs',
            'universities',
            'stats'
        ));
    }

    public function destroyExportLog(UniversityExportLog $exportLog)
    {
        $logId = $exportLog->id;
        $uniName = $exportLog->university->name ?? 'Deleted University';
        $type = $exportLog->export_type;

        $exportLog->delete();

        $this->log('delete', 'universities', "Deleted export log #{$logId} ({$type}) for {$uniName}");

        return back()->with('success', 'Export log deleted successfully.');
    }

    public function bulkDestroyExportLogs(Request $request)
    {
        UniversityExportLog::ensureTableExists();

        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:university_export_logs,id'],
        ]);

        $ids = array_unique(array_map('intval', $data['ids']));
        $deletedCount = UniversityExportLog::whereIn('id', $ids)->delete();

        $this->log('delete', 'universities', "Bulk deleted {$deletedCount} university export log(s)");

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'deleted' => $deletedCount,
                'message' => "{$deletedCount} export log(s) deleted successfully.",
            ]);
        }

        return back()->with('success', "{$deletedCount} export log(s) deleted successfully.");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'university_code' => ['required', 'string', 'max:100', 'unique:universities,university_code'],
            'unique_code'     => ['required', 'string', 'max:100', 'unique:universities,unique_code'],
            'email'           => ['required', 'string', 'email', 'max:255', 'unique:universities,email'],
            'phone'           => ['nullable', 'string', 'max:50'],
            'password'        => ['required', 'string', 'min:6', 'confirmed'],
            'country'         => ['nullable', 'string', 'max:100'],
            'address'         => ['nullable', 'string'],
            'status'          => ['required', 'in:active,inactive'],
        ]);

        $university = University::create([
            'name'            => $data['name'],
            'university_code' => strtoupper($data['university_code']),
            'unique_code'     => $data['unique_code'],
            'email'           => $data['email'],
            'phone'           => $data['phone'] ?? null,
            'password'        => $data['password'], // hashed cast in model
            'country'         => $data['country'] ?: 'South Korea',
            'address'         => $data['address'] ?? null,
            'status'          => $data['status'],
        ]);

        $this->log('create', 'universities', "Registered new university: {$university->name} ({$university->university_code})");

        return redirect()->route('admin.universities.index')->with('success', 'University registered successfully!');
    }

    public function update(Request $request, University $university)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'university_code' => ['required', 'string', 'max:100', 'unique:universities,university_code,' . $university->id],
            'unique_code'     => ['required', 'string', 'max:100', 'unique:universities,unique_code,' . $university->id],
            'email'           => ['required', 'string', 'email', 'max:255', 'unique:universities,email,' . $university->id],
            'phone'           => ['nullable', 'string', 'max:50'],
            'password'        => ['nullable', 'string', 'min:6', 'confirmed'],
            'country'         => ['nullable', 'string', 'max:100'],
            'address'         => ['nullable', 'string'],
            'status'          => ['required', 'in:active,inactive'],
        ]);

        $updateData = [
            'name'            => $data['name'],
            'university_code' => strtoupper($data['university_code']),
            'unique_code'     => $data['unique_code'],
            'email'           => $data['email'],
            'phone'           => $data['phone'] ?? null,
            'country'         => $data['country'] ?: 'South Korea',
            'address'         => $data['address'] ?? null,
            'status'          => $data['status'],
        ];

        if (!empty($data['password'])) {
            $updateData['password'] = $data['password'];
            $updateData['password_reset_requested_at'] = null;
            $updateData['password_reset_notes'] = null;
        }

        $university->update($updateData);

        $this->log('update', 'universities', "Updated university details for: {$university->name}");

        return redirect()->route('admin.universities.index')->with('success', 'University updated successfully!');
    }

    public function toggleStatus(University $university)
    {
        $newStatus = $university->status === 'active' ? 'inactive' : 'active';
        $university->update(['status' => $newStatus]);

        $this->log('status_change', 'universities', "Changed status of {$university->name} to {$newStatus}");

        return back()->with('success', "University status changed to {$newStatus} successfully!");
    }

    public function sendNotification(Request $request, University $university)
    {
        $request->validate([
            'title'      => ['required', 'string', 'max:255'],
            'message'    => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        $filePath = $this->uploadNotificationAttachment($request);
        $this->createNotificationRecord($request->title, $request->message, $filePath, $university->id);
        $this->log('notification_sent', 'universities', "Sent notification to university: {$university->name}");

        return back()->with('success', "Notification sent to {$university->name} successfully!");
    }

    public function broadcastNotification(Request $request)
    {
        $targetMode = $request->input('target_mode', 'all');

        $rules = [
            'target_mode' => ['required', 'in:all,selected'],
            'title'       => ['required', 'string', 'max:255'],
            'message'     => ['required', 'string', 'max:5000'],
            'attachment'  => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];

        if ($targetMode === 'selected') {
            $rules['university_ids'] = ['required', 'array', 'min:1'];
            $rules['university_ids.*'] = ['integer', 'exists:universities,id'];
        }

        $request->validate($rules);

        $filePath = $this->uploadNotificationAttachment($request);

        if ($targetMode === 'all') {
            $this->createNotificationRecord($request->title, $request->message, $filePath, null);
            $this->log('notification_sent', 'universities', 'Sent broadcast notification to: All Universities');

            return back()->with('success', 'Broadcast notification sent to All Partner Universities successfully!');
        }

        $selectedIds = array_unique(array_map('intval', $request->input('university_ids', [])));
        foreach ($selectedIds as $uniId) {
            $this->createNotificationRecord($request->title, $request->message, $filePath, $uniId);
        }

        $count = count($selectedIds);
        $this->log('notification_sent', 'universities', "Sent notification to {$count} selected university(ies)");

        return back()->with('success', "Notification sent to {$count} selected university(ies) successfully!");
    }

    private function uploadNotificationAttachment(Request $request): ?string
    {
        if (! $request->hasFile('attachment')) {
            return null;
        }

        return $request->file('attachment')->store('university_notifications', 'public');
    }

    private function createNotificationRecord(string $title, string $message, ?string $filePath, ?int $universityId): void
    {
        UniversityNotification::create([
            'university_id'   => $universityId,
            'title'           => $title,
            'message'         => $message,
            'attachment_path' => $filePath,
            'created_by'      => session('admin_id'),
        ]);
    }

    public function destroyNotification(UniversityNotification $notification)
    {
        $title = $notification->title;
        if ($notification->attachment_path && Storage::disk('public')->exists($notification->attachment_path)) {
            $stillUsed = UniversityNotification::where('attachment_path', $notification->attachment_path)
                ->where('id', '!=', $notification->id)
                ->exists();
            if (! $stillUsed) {
                Storage::disk('public')->delete($notification->attachment_path);
            }
        }

        $notification->delete();
        $this->log('delete', 'universities', "Deleted university notification: {$title}");

        return back()->with('success', "Notification \"{$title}\" deleted successfully.");
    }

    public function clearAllNotifications()
    {
        $paths = UniversityNotification::whereNotNull('attachment_path')->pluck('attachment_path')->unique();
        foreach ($paths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        UniversityNotification::query()->delete();

        foreach (University::pluck('id') as $uniId) {
            Cache::forget(UniversityNotification::readBroadcastCacheKey((int) $uniId));
        }

        $this->log('delete', 'universities', 'Cleared all university notifications');

        return back()->with('success', 'All previous university notifications have been deleted successfully.');
    }

    public function destroy(University $university)
    {
        $name = $university->name;
        $this->deleteUniversitiesAndUnlinkStudents([$university->id]);

        $this->log('delete', 'universities', "Deleted university: {$name}");

        return redirect()->route('admin.universities.index')->with('success', "University \"{$name}\" deleted successfully. Assigned students remain in the directory as Unassigned.");
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:universities,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $deletedCount = $this->deleteUniversitiesAndUnlinkStudents($ids);

        $this->log('delete', 'universities', "Bulk deleted {$deletedCount} university(ies)");

        return back()->with('success', "{$deletedCount} university(ies) deleted successfully. Any assigned students remain in the directory as Unassigned.");
    }

    private function deleteUniversitiesAndUnlinkStudents(array $universityIds): int
    {
        $universities = University::whereIn('id', $universityIds)->get(['id', 'name']);
        if ($universities->isEmpty()) {
            return 0;
        }

        $names = $universities->pluck('name')->filter()->unique()->values()->all();

        // Keep student records intact; clear university assignment and stored name
        Student::whereIn('university_id', $universityIds)->update([
            'university_id'   => null,
            'university_name' => null,
        ]);

        if (! empty($names)) {
            Student::whereNull('university_id')
                ->whereIn('university_name', $names)
                ->update(['university_name' => null]);
        }

        // Remove notification attachment files belonging exclusively to these universities
        $attachmentPaths = UniversityNotification::whereIn('university_id', $universityIds)
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path')
            ->unique();

        foreach ($attachmentPaths as $path) {
            $stillUsedElsewhere = UniversityNotification::where('attachment_path', $path)
                ->where(function ($q) use ($universityIds) {
                    $q->whereNull('university_id')
                      ->orWhereNotIn('university_id', $universityIds);
                })
                ->exists();

            if (! $stillUsedElsewhere && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return University::whereIn('id', $universityIds)->delete();
    }
}
