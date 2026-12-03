<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Mail\UniversityStudentNotificationMail;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\UniversityExportLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class UniversityStudentController extends Controller
{
    private function filteredStudentsQuery(Request $request, $university)
    {
        $query = Student::where('university_id', $university->id)
            ->whereNotNull('agent_id')
            ->where('status', 'completed');

        if ($request->filled('student_ids')) {
            $ids = is_array($request->student_ids)
                ? $request->student_ids
                : array_filter(explode(',', (string) $request->student_ids));
            $ids = array_values(array_filter(array_map('intval', $ids)));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('korean_contact_number', 'like', "%{$search}%")
                  ->orWhere('korean_address', 'like', "%{$search}%")
                  ->orWhere('korean_city', 'like', "%{$search}%")
                  ->orWhere('passport_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('korean_level')) {
            $lvl = $request->korean_level;
            $hasEnglishCol = Schema::hasColumn('students', 'english_language_level');
            if (in_array($lvl, ['TOPIK', 'KIIP'], true)) {
                $query->where('korean_language_level', 'like', $lvl . '%');
            } elseif ($hasEnglishCol && in_array($lvl, ['IELTS', 'CEFR', 'TOEFL'], true)) {
                $query->where(function ($q) use ($lvl) {
                    $q->where('english_language_level', $lvl)
                      ->orWhere('korean_language_level', $lvl);
                });
            } else {
                $query->where('korean_language_level', $lvl);
            }
        }

        if ($request->filled('program') && Schema::hasColumn('students', 'degree_program')) {
            if ($request->program === 'degree') {
                $query->whereIn('degree_program', ['Bachelor', 'Master', 'PhD']);
            } else {
                $query->where('degree_program', $request->program);
            }
        }

        if ($request->filled('after_graduation') && Schema::hasColumn('students', 'after_graduation_status')) {
            if ($request->after_graduation === 'all') {
                $query->whereIn('after_graduation_status', ['Return Country', 'Working', 'Job Searching']);
            } else {
                $query->where('after_graduation_status', $request->after_graduation);
            }
        }

        return $query;
    }

    private function safeSpreadsheetCell(mixed $value): string
    {
        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return '';
        }
        if (preg_match('/^[=+\-@]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    public function index(Request $request)
    {
        $university = Auth::guard('university')->user();

        $students = $this->filteredStudentsQuery($request, $university)
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $totalCount = Student::where('university_id', $university->id)->whereNotNull('agent_id')->where('status', 'completed')->count();

        return view('pages.university.students.index', compact(
            'students',
            'totalCount',
            'university'
        ));
    }

    private function buildActiveFilters(Request $request, int $studentCount): array
    {
        $activeFilters = [];
        if ($request->filled('search')) {
            $activeFilters[] = 'Search: ' . $request->search;
        }
        if ($request->filled('program')) {
            $activeFilters[] = 'Program: ' . ($request->program === 'degree' ? 'Degree Program (All)' : $request->program);
        }
        if ($request->filled('korean_level')) {
            $activeFilters[] = 'Language: ' . $request->korean_level;
        }
        if ($request->filled('after_graduation')) {
            $activeFilters[] = 'Current Status: ' . ($request->after_graduation === 'all' ? 'All Updated Statuses' : $request->after_graduation);
        }
        if ($request->filled('student_ids')) {
            $activeFilters[] = 'Selected Students (' . $studentCount . ')';
        }

        return $activeFilters;
    }

    private function recordExportLog(
        $university,
        string $exportType,
        string $reason,
        int $studentCount,
        ?string $filtersSummary,
        ?array $studentIds,
        Request $request
    ): string {
        UniversityExportLog::ensureTableExists();

        $cleanReason = trim($reason);
        UniversityExportLog::create([
            'university_id'   => $university->id,
            'export_type'     => $exportType,
            'reason'          => $cleanReason,
            'student_count'   => $studentCount,
            'filters_summary' => $filtersSummary ?: 'All Enrolled Students',
            'student_ids'     => !empty($studentIds) ? array_values($studentIds) : null,
            'ip_address'      => $request->ip(),
            'user_agent'      => substr((string) $request->userAgent(), 0, 500),
        ]);

        try {
            $typeLabel = match ($exportType) {
                'excel'       => 'Excel Roster (.xlsx)',
                'pdf'         => 'PDF Roster',
                'student_pdf' => 'Student PDF Dossier',
                default       => strtoupper($exportType),
            };
            ActivityLog::create([
                'admin_name'  => "{$university->name} ({$university->university_code})",
                'action'      => 'export',
                'module'      => 'university_exports',
                'description' => "Exported {$typeLabel} ({$studentCount} student(s)) — Reason: {$cleanReason}",
                'ip_address'  => $request->ip(),
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to mirror university export to activity_logs: ' . $e->getMessage());
        }

        $token = bin2hex(random_bytes(16));
        session()->put("university_export_tokens.{$token}", [
            'type'      => $exportType,
            'issued_at' => now()->timestamp,
        ]);

        return $token;
    }

    private function hasValidExportToken(Request $request, string $expectedType): bool
    {
        $token = trim((string) $request->query('export_token', ''));
        if ($token === '') {
            return false;
        }

        $payload = session("university_export_tokens.{$token}");

        return is_array($payload) && ($payload['type'] ?? null) === $expectedType;
    }

    private function buildExcelDownloadResponse($students, $university)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Enrolled Students');

        // Title Banner
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', "{$university->name} ({$university->university_code}) — Enrolled Students Report");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0C1B33']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'Generated on ' . now()->format('d M Y, h:i A') . ' | Total Enrolled Students: ' . $students->count());
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headers = [
            'Student ID',
            'Student Name',
            'Nationality',
            'Passport',
            'Phone Number',
            'Email',
            'Enrolled Date',
            'Program',
            'Korean Language',
            'English Language',
            'Address',
            'Current Status',
        ];

        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:L4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B365D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $row = 5;
        foreach ($students as $student) {
            $addressParts = array_filter([
                $student->korean_address,
                $student->korean_city,
                $student->korean_postal_code,
            ]);
            $rawKor = trim((string) ($student->korean_language_level ?? ''));
            $rawEng = trim((string) ($student->english_language_level ?? ''));
            if ($rawEng === '' && in_array($rawKor, ['IELTS', 'CEFR', 'TOEFL'], true)) {
                $rawEng = $rawKor;
                $rawKor = '';
            }
            $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
            $guardianPhone = trim((string) ($student->phone ?? ''));
            $phoneParts = array_filter([
                $koreanPhone !== '' ? 'KR: ' . $koreanPhone : null,
                ($guardianPhone !== '' && $guardianPhone !== $koreanPhone) ? 'Guardian: ' . $guardianPhone : null,
            ]);
            $formattedPhone = !empty($phoneParts) ? implode("\n", $phoneParts) : 'N/A';

            $sheet->fromArray([
                '#REC-' . str_pad($student->id, 5, '0', STR_PAD_LEFT),
                $this->safeSpreadsheetCell(ucwords(strtolower($student->full_name))),
                $this->safeSpreadsheetCell($student->nationality ?: 'International'),
                $this->safeSpreadsheetCell($student->passport_number ?: 'N/A'),
                $this->safeSpreadsheetCell($formattedPhone),
                $this->safeSpreadsheetCell($student->email),
                optional($student->created_at)->format('d M Y') ?: '—',
                $this->safeSpreadsheetCell($student->degree_program ?: 'Not Assigned'),
                $this->safeSpreadsheetCell($rawKor !== '' ? $rawKor : '—'),
                $this->safeSpreadsheetCell($rawEng !== '' ? $rawEng : '—'),
                $this->safeSpreadsheetCell(!empty($addressParts) ? implode(', ', $addressParts) : 'Not Provided'),
                $this->safeSpreadsheetCell($student->after_graduation_status ?: 'Enrolled'),
            ], null, "A{$row}");

            $bgColor = ($row % 2 === 1) ? 'FFFFFF' : 'F8FAFC';
            $sheet->getStyle("A{$row}:L{$row}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("E{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("K{$row}")->getAlignment()->setWrapText(true);
            $sheet->getRowDimension($row)->setRowHeight(count($phoneParts) > 1 ? 32 : 22);
            $row++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $university->university_code ?? 'UNI');
        $fileName = 'enrolled_students_' . $safeCode . '_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            if (ob_get_level()) {
                ob_end_clean();
            }
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
            'Pragma' => 'public',
            'Expires' => '0',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function exportRequest(Request $request)
    {
        $university = Auth::guard('university')->user();

        $validated = $request->validate([
            'export_type' => ['required', 'in:excel,pdf'],
            'reason'      => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reason.required' => 'Please provide a reason for exporting student data.',
            'reason.min'      => 'Please enter a brief valid reason (at least 5 characters).',
        ]);

        $students = $this->filteredStudentsQuery($request, $university)->latest()->get();
        $activeFilters = $this->buildActiveFilters($request, $students->count());
        $filtersSummary = !empty($activeFilters) ? implode(' | ', $activeFilters) : 'All Enrolled Students';
        $studentIds = $students->pluck('id')->all();

        $token = $this->recordExportLog(
            $university,
            $validated['export_type'],
            $validated['reason'],
            $students->count(),
            $filtersSummary,
            $studentIds,
            $request
        );

        if ($validated['export_type'] === 'excel') {
            return $this->buildExcelDownloadResponse($students, $university);
        }

        $params = array_filter(
            $request->only(['search', 'program', 'korean_level', 'after_graduation', 'student_ids']),
            fn ($v) => $v !== null && $v !== ''
        );
        $params['autoprint'] = 1;
        $params['export_token'] = $token;

        return redirect()->route('university.students.export-pdf', $params);
    }

    public function exportExcel(Request $request)
    {
        if (!$this->hasValidExportToken($request, 'excel')) {
            return redirect()
                ->route('university.students.index', $request->only(['search', 'program', 'korean_level', 'after_graduation']))
                ->with('error', 'Please click "Export Excel" and submit a download reason first.');
        }

        $university = Auth::guard('university')->user();
        $students = $this->filteredStudentsQuery($request, $university)->latest()->get();

        return $this->buildExcelDownloadResponse($students, $university);
    }

    public function exportPdf(Request $request)
    {
        if (!$this->hasValidExportToken($request, 'pdf')) {
            return redirect()
                ->route('university.students.index', $request->only(['search', 'program', 'korean_level', 'after_graduation']))
                ->with('error', 'Please click "Export PDF" and submit a download reason first.');
        }

        $university = Auth::guard('university')->user();
        $students = $this->filteredStudentsQuery($request, $university)->latest()->get();
        $activeFilters = $this->buildActiveFilters($request, $students->count());

        return view('pages.university.students.export_pdf', compact(
            'students',
            'university',
            'activeFilters'
        ));
    }

    public function exportStudentPdfRequest(Request $request, Student $student)
    {
        $university = Auth::guard('university')->user();

        if ($student->university_id !== $university->id || !$student->agent_id || $student->status !== 'completed') {
            abort(403, 'Unauthorized access to student record.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reason.required' => 'Please provide a reason for downloading this student dossier.',
            'reason.min'      => 'Please enter a brief valid reason (at least 5 characters).',
        ]);

        $summary = '#REC-' . str_pad($student->id, 5, '0', STR_PAD_LEFT) . ' — ' . $student->full_name;
        $token = $this->recordExportLog(
            $university,
            'student_pdf',
            $validated['reason'],
            1,
            $summary,
            [$student->id],
            $request
        );

        return redirect()->route('university.students.pdf', [
            $student,
            'autoprint'    => 1,
            'export_token' => $token,
        ]);
    }

    public function exportStudentPdf(Request $request, Student $student)
    {
        $university = Auth::guard('university')->user();

        if ($student->university_id !== $university->id || !$student->agent_id || $student->status !== 'completed') {
            abort(403, 'Unauthorized access to student record.');
        }

        if (!$this->hasValidExportToken($request, 'student_pdf')) {
            return redirect()
                ->route('university.students.show', $student)
                ->with('error', 'Please click "Print / Export PDF Dossier" and submit a download reason first.');
        }

        return view('pages.university.students.student_pdf', compact('student', 'university'));
    }

    public function show(Student $student)
    {
        $university = Auth::guard('university')->user();

        if ($student->university_id !== $university->id || !$student->agent_id || $student->status !== 'completed') {
            abort(403, 'Unauthorized access to student record.');
        }

        return view('pages.university.students.show', compact('student', 'university'));
    }

    public function notifyStudents(Request $request)
    {
        $university = Auth::guard('university')->user();

        $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'message'     => ['required', 'string'],
            'attachment'  => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'student_ids' => ['nullable', 'array'],
        ]);

        $studentIds = $request->input('student_ids', []);

        $query = Student::where('university_id', $university->id)
            ->whereNotNull('agent_id')
            ->where('status', 'completed');

        if (!empty($studentIds) && !in_array('all', $studentIds)) {
            $query->whereIn('id', $studentIds);
        }

        $recipients = $query->get();

        if ($recipients->isEmpty()) {
            return back()->with('error', 'No eligible completed candidates found to send notification.');
        }

        $filePath = null;
        $fileName = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('university_student_notifications', 'public');
        }

        foreach ($recipients as $student) {
            try {
                Mail::to($student->email)->send(
                    new UniversityStudentNotificationMail(
                        universityName: $university->name,
                        studentName: $student->full_name,
                        notificationTitle: $request->title,
                        messageBody: $request->message,
                        attachmentPath: $filePath,
                        attachmentName: $fileName
                    )
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('University notify student mail error: ' . $e->getMessage());
            }
        }

        return back()->with('success', "Official notification dispatched successfully to {$recipients->count()} candidate(s)!");
    }

    public function translateMessage(Request $request)
    {
        $request->validate([
            'title'              => ['nullable', 'string', 'max:255'],
            'message'            => ['required', 'string', 'max:15000'],
            'target_languages'   => ['required', 'array', 'min:1'],
            'target_languages.*' => ['in:en,ne,ko,bn,si'],
        ]);

        $title = trim((string) $request->input('title', ''));
        $message = (string) $request->input('message', '');

        if (trim(strip_tags($message)) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a message body before translating.',
            ], 422);
        }

        $apiKey = config('services.google_translate.key');
        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'GOOGLE_TRANSLATE_API_KEY is not configured in .env.',
            ], 422);
        }

        $langMeta = [
            'en' => ['label' => 'English', 'native' => 'English', 'flag' => '🇬🇧'],
            'ne' => ['label' => 'Nepali', 'native' => 'नेपाली', 'flag' => '🇳🇵'],
            'ko' => ['label' => 'Korean', 'native' => '한국어', 'flag' => '🇰🇷'],
            'bn' => ['label' => 'Bangladeshi', 'native' => 'বাংলা', 'flag' => '🇧🇩'],
            'si' => ['label' => 'Sri Lankan', 'native' => 'සිංහල', 'flag' => '🇱🇰'],
        ];

        $q = [];
        if ($title !== '') {
            $q[] = $title;
        }
        $q[] = $message;

        $translations = [];
        $endpoint = 'https://translation.googleapis.com/language/translate/v2?key=' . urlencode($apiKey);

        foreach (array_unique($request->input('target_languages')) as $lang) {
            try {
                $response = Http::timeout(15)->post($endpoint, [
                    'q'      => $q,
                    'target' => $lang,
                    'format' => 'html',
                ]);

                if ($response->failed()) {
                    $apiErr = $response->json('error.message') ?? ('HTTP ' . $response->status());
                    Log::error("Google Translate API error ({$lang}): " . $response->body());

                    return response()->json([
                        'success' => false,
                        'message' => "Google Translate API Error: {$apiErr}",
                    ], 422);
                }

                $items = $response->json('data.translations', []);
                $translatedTitle = $title !== ''
                    ? html_entity_decode($items[0]['translatedText'] ?? $title, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    : '';
                $translatedBody = $title !== ''
                    ? ($items[1]['translatedText'] ?? $message)
                    : ($items[0]['translatedText'] ?? $message);

                $meta = $langMeta[$lang] ?? ['label' => strtoupper($lang), 'native' => strtoupper($lang), 'flag' => '🌐'];

                $translations[] = [
                    'code'    => $lang,
                    'label'   => $meta['label'],
                    'native'  => $meta['native'],
                    'flag'    => $meta['flag'],
                    'title'   => $translatedTitle,
                    'message' => $translatedBody,
                ];
            } catch (\Throwable $e) {
                Log::error("Google Translate connection error ({$lang}): " . $e->getMessage());

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to connect to Google Translate API: ' . $e->getMessage(),
                ], 500);
            }
        }

        return response()->json([
            'success'      => true,
            'translations' => $translations,
        ]);
    }
}
