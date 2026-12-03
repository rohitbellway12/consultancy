<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\Agent;
use App\Models\AgentNotification;
use App\Mail\AgentStudentUpdateMail;
use App\Models\University;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentController extends Controller
{
    use LogsActivity;

    /* ─── Status label map ─── */
    private array $statusLabels = [
        'submitted'           => 'Submitted',
        'under_review'        => 'Under Review',
        'university_assigned' => 'University Assigned',
        'offer_letter'        => 'Offer Letter Phase',
        'visa'                => 'Visa Phase',
        'completed'           => 'Completed / Enrolled',
    ];

    public function create()
    {
        $agents = Agent::where('status', 'active')->orderBy('name')->get();

        return view('pages.admin.students.create', compact('agents'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'agent_id'              => ['required', 'exists:agents,id'],
            'first_name'            => ['required', 'string', 'max:100'],
            'last_name'             => ['required', 'string', 'max:100'],
            'email'                 => ['required', 'email', 'max:255'],
            'phone'                 => ['nullable', 'string', 'max:50'],
            'passport_number'       => ['nullable', 'string', 'max:100'],
            'date_of_birth'         => ['nullable', 'date'],
            'gender'                => ['nullable', 'string', 'max:20'],
            'nationality'           => ['nullable', 'string', 'max:100'],
            'korean_address'        => ['nullable', 'string'],
            'korean_city'           => ['nullable', 'string', 'max:100'],
            'korean_postal_code'    => ['nullable', 'string', 'max:30'],
            'korean_contact_number' => ['nullable', 'string', 'max:50'],
        ]);

        $student = Student::create($data + ['status' => 'submitted']);
        $this->log('create', 'students', "Admin created student {$student->full_name}");

        return redirect()->route('admin.students.show', $student)
            ->with('success', 'Student created successfully.');
    }

    public function edit(Student $student)
    {
        $agents = Agent::where('status', 'active')->orderBy('name')->get();
        $universities = \App\Models\University::where('status', 'active')->orderBy('name')->get();

        return view('pages.admin.students.edit', compact('student', 'agents', 'universities'));
    }

    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'agent_id'              => ['required', 'exists:agents,id'],
            'university_id'         => ['nullable', 'exists:universities,id'],
            'first_name'            => ['required', 'string', 'max:100'],
            'last_name'             => ['required', 'string', 'max:100'],
            'email'                 => ['required', 'email', 'max:255'],
            'phone'                 => ['nullable', 'string', 'max:50'],
            'passport_number'       => ['nullable', 'string', 'max:100'],
            'date_of_birth'         => ['nullable', 'date'],
            'gender'                => ['nullable', 'string', 'max:20'],
            'nationality'           => ['nullable', 'string', 'max:100'],
            'korean_address'        => ['nullable', 'string'],
            'korean_city'           => ['nullable', 'string', 'max:100'],
            'korean_postal_code'    => ['nullable', 'string', 'max:30'],
            'korean_contact_number'  => ['nullable', 'string', 'max:50'],
            'english_language_level' => ['nullable', 'string', Rule::in(['IELTS', 'CEFR', 'TOEFL'])],
            'korean_language_level'  => [
                'nullable',
                'string',
                Rule::in([
                    'TOPIK', 'TOPIK Level 1', 'TOPIK Level 2', 'TOPIK Level 3', 'TOPIK Level 4', 'TOPIK Level 5', 'TOPIK Level 6',
                    'KIIP', 'KIIP Level 1', 'KIIP Level 2', 'KIIP Level 3', 'KIIP Level 4', 'KIIP Level 5',
                ]),
            ],
            'degree_program'         => ['nullable', 'string', Rule::in(['Bachelor', 'Master', 'PhD', 'Language Course'])],
        ]);

        if (!empty($data['university_id'])) {
            $uni = University::find($data['university_id']);
            if ($uni) {
                $data['university_name'] = $uni->name;
            }
        }

        if (!Schema::hasColumn('students', 'degree_program')) {
            if (!empty($data['degree_program'])) {
                return back()
                    ->withErrors(['degree_program' => 'Database migration pending: please run "php artisan migrate" to save Degree Program.'])
                    ->withInput();
            }
            unset($data['degree_program']);
        }

        if (!Schema::hasColumn('students', 'english_language_level')) {
            if (!empty($data['english_language_level'])) {
                return back()
                    ->withErrors(['english_language_level' => 'Database migration pending: please run "php artisan migrate" to save English Language Proficiency.'])
                    ->withInput();
            }
            unset($data['english_language_level']);
        }

        $student->update($data);
        $this->log('update', 'students', "Admin updated student {$student->full_name}");

        return redirect()->route('admin.students.show', $student)
            ->with('success', 'Student details updated successfully.');
    }

    /* ─────────────────────────────────────────────────────────────
     | INDEX
     |───────────────────────────────────────────────────────────── */
    public function index(Request $request)
    {
        $query = Student::with(['agent', 'documents']);

        // Scope filter: agent only or direct/all
        if ($request->get('scope') === 'agent') {
            $query->whereNotNull('agent_id');
        } elseif ($request->get('scope') === 'direct') {
            $query->whereNull('agent_id');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('passport_number', 'like', "%{$search}%")
                  ->orWhere('university_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('agent')) {
            $query->where('agent_id', $request->agent);
        }

        $students = $query->latest()->paginate(15)->withQueryString();

        $pageTitle = $request->get('scope') === 'agent' ? 'Agent Students Directory' : 'Registered Students Directory';
        $pageSubtitle = $request->get('scope') === 'agent' ? 'Manage students registered through agency partners' : 'Master directory of all registered students';
        $agents = Agent::where('status', 'active')->orderBy('name')->get();
        $universities = University::where('status', 'active')->orderBy('name')->get();

        $this->log('view', 'students', 'Viewed students list: ' . ($request->get('scope') ?? 'all'));

        return view('pages.admin.students.index', compact('students', 'pageTitle', 'pageSubtitle', 'agents', 'universities'));
    }

    /* ─────────────────────────────────────────────────────────────
     | BULK IMPORT SAMPLE TEMPLATE (.xlsx) — ADMIN ONLY
     |───────────────────────────────────────────────────────────── */
    public function downloadImportTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Students Import');

        $headers = [
            'first_name',
            'last_name',
            'email',
            'phone',
            'passport_number',
            'date_of_birth',
            'gender',
            'nationality',
            'degree_program',
            'english_language_level',
            'korean_language_level',
            'after_graduation_status',
            'korean_address',
            'korean_city',
            'korean_postal_code',
            'korean_contact_number',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:P1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0C1B33']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sampleRows = [
            [
                'Rakesh',
                'Kumar',
                'rakesh.sample@example.com',
                '+91-9876543210',
                'M1234567',
                '2002-08-15',
                'male',
                'India',
                'Bachelor',
                'IELTS',
                'TOPIK Level 4',
                'Working',
                '145 Anam-ro, Seongbuk-gu',
                'Seoul',
                '02841',
                '010-1234-5678',
            ],
            [
                'Sita',
                'Sharma',
                'sita.sample@example.com',
                '+977-9801234567',
                'NP998877',
                '2003-04-20',
                'female',
                'Nepal',
                'Language Course',
                '',
                'KIIP Level 3',
                '',
                '22 Sinchon-ro, Seodaemun-gu',
                'Seoul',
                '03722',
                '010-9876-5432',
            ],
        ];

        $sheet->fromArray($sampleRows, null, 'A2');
        $sheet->getStyle('A2:P3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach (range('A', 'P') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Second Sheet: Instructions & Allowed Values
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Instructions');
        $guideRows = [
            ['Column Name', 'Required?', 'Allowed Values / Format & Notes'],
            ['first_name, last_name, email', 'Required', 'Existing student is matched by email (or passport_number) and UPDATED; new email ADDS a new student.'],
            ['Agent, University & Status', 'Selected in Modal', 'Do NOT put in Excel — select Agent, University, and Status directly in the Bulk Import modal before uploading.'],
            ['degree_program', 'Optional', 'Bachelor | Master | PhD | Language Course'],
            ['english_language_level', 'Optional', 'IELTS | CEFR | TOEFL (Student can have both English and Korean, or single language).'],
            ['korean_language_level', 'Optional', 'TOPIK Level 1 to TOPIK Level 6 | KIIP Level 1 to KIIP Level 5'],
            ['after_graduation_status', 'Optional', 'Return Country | Working | Job Searching'],
            ['date_of_birth', 'Optional', 'YYYY-MM-DD (e.g. 2002-08-15)'],
            ['gender', 'Optional', 'male | female | other'],
        ];
        $guide->fromArray($guideRows, null, 'A1');
        $guide->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B365D']],
        ]);
        foreach (['A', 'B', 'C'] as $col) {
            $guide->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);
        $fileName = 'student_bulk_import_sample.xlsx';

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

    /* ─────────────────────────────────────────────────────────────
     | BULK IMPORT EXCEL / CSV (UPSERT: UPDATE EXISTING / ADD NEW)
     |───────────────────────────────────────────────────────────── */
    public function importExcel(Request $request)
    {
        $request->validate([
            'import_file'           => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
            'default_agent_id'      => ['nullable', 'exists:agents,id'],
            'default_university_id' => ['nullable', 'exists:universities,id'],
            'default_status'        => ['nullable', Rule::in(array_keys($this->statusLabels))],
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('import_file')->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->with('error', 'Unable to read spreadsheet file: ' . $e->getMessage());
        }

        if (count($rows) < 2) {
            return back()->with('error', 'The uploaded file has no data rows.');
        }

        $rawHeaders = array_shift($rows);
        $headerMap = [];
        foreach ($rawHeaders as $idx => $header) {
            $normalized = strtolower(trim(preg_replace('/[\s\-]+/', '_', (string) $header)));
            if ($normalized !== '') {
                $headerMap[$normalized] = $idx;
            }
        }

        foreach (['first_name', 'last_name', 'email'] as $reqHeader) {
            if (!array_key_exists($reqHeader, $headerMap)) {
                return back()->with('error', "Missing required column '{$reqHeader}' in spreadsheet header. Please download and use the Sample Excel template.");
            }
        }

        $hasEnglishCol = Schema::hasColumn('students', 'english_language_level');
        $hasDegreeCol = Schema::hasColumn('students', 'degree_program');
        $hasAfterGradCol = Schema::hasColumn('students', 'after_graduation_status');

        $agentsByEmail = Agent::all()->keyBy(fn ($a) => strtolower(trim($a->email)));
        $agentsById = Agent::all()->keyBy('id');
        $universitiesByCode = University::all()->keyBy(fn ($u) => strtolower(trim((string) $u->university_code)));
        $universitiesByName = University::all()->keyBy(fn ($u) => strtolower(trim((string) $u->name)));

        $defaultAgentId = $request->input('default_agent_id');
        $defaultUni = $request->filled('default_university_id') ? University::find($request->input('default_university_id')) : null;
        $selectedStatus = $request->filled('default_status') ? $request->input('default_status') : null;

        $createdCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $rowErrors = [];

        foreach ($rows as $rowIndex => $row) {
            $excelRowNum = $rowIndex + 2;
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $cell = function (string $key) use ($row, $headerMap): string {
                if (!isset($headerMap[$key])) {
                    return '';
                }
                return trim((string) ($row[$headerMap[$key]] ?? ''));
            };

            $firstName = $cell('first_name');
            $lastName = $cell('last_name');
            $email = strtolower($cell('email'));
            $passport = $cell('passport_number');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skippedCount++;
                $rowErrors[] = "Row {$excelRowNum}: Valid email is required.";
                continue;
            }

            // Match existing student by email, or valid non-placeholder passport number
            $existing = Student::whereRaw('LOWER(email) = ?', [$email])->first();
            if (!$existing && $passport !== '' && !in_array(strtoupper($passport), ['N/A', 'NA', '-'], true)) {
                $existing = Student::where('passport_number', $passport)->first();
            }

            // Resolve Agent (modal selection takes priority; legacy sheet columns remain fallback)
            $agentEmailVal = strtolower($cell('agent_email'));
            $agentIdVal = $cell('agent_id');
            $resolvedAgentId = null;
            if ($defaultAgentId) {
                $resolvedAgentId = (int) $defaultAgentId;
            } elseif ($agentEmailVal !== '' && isset($agentsByEmail[$agentEmailVal])) {
                $resolvedAgentId = $agentsByEmail[$agentEmailVal]->id;
            } elseif ($agentIdVal !== '' && isset($agentsById[(int) $agentIdVal])) {
                $resolvedAgentId = (int) $agentIdVal;
            }

            if (!$existing) {
                if ($firstName === '' || $lastName === '') {
                    $skippedCount++;
                    $rowErrors[] = "Row {$excelRowNum}: First name and last name are required for new students.";
                    continue;
                }
                if (!$resolvedAgentId) {
                    $skippedCount++;
                    $rowErrors[] = "Row {$excelRowNum}: Please select an Agent in the Import modal before adding new student ({$email}).";
                    continue;
                }
            }

            // Resolve University (modal selection takes priority; legacy sheet columns remain fallback)
            $uniCodeVal = strtolower($cell('university_code'));
            $uniNameVal = strtolower($cell('university_name'));
            $resolvedUni = null;
            if ($defaultUni) {
                $resolvedUni = $defaultUni;
            } elseif ($uniCodeVal !== '' && isset($universitiesByCode[$uniCodeVal])) {
                $resolvedUni = $universitiesByCode[$uniCodeVal];
            } elseif ($uniNameVal !== '' && isset($universitiesByName[$uniNameVal])) {
                $resolvedUni = $universitiesByName[$uniNameVal];
            }

            // Parse optional fields
            $dobRaw = isset($headerMap['date_of_birth']) ? ($row[$headerMap['date_of_birth']] ?? null) : null;
            $dob = $this->parseImportDate($dobRaw);
            $gender = $this->normalizeGender($cell('gender'));
            $degreeProgram = $this->normalizeDegreeProgram($cell('degree_program'));
            $afterGrad = $this->normalizeAfterGraduation($cell('after_graduation_status'));
            $statusVal = $selectedStatus ?: $this->normalizeStatus($cell('status'));

            [$englishLang, $koreanLang] = $this->normalizeLanguagePair(
                $cell('english_language_level'),
                $cell('korean_language_level')
            );

            $payload = [];
            if ($firstName !== '') $payload['first_name'] = $firstName;
            if ($lastName !== '') $payload['last_name'] = $lastName;
            $payload['email'] = $email;
            if ($resolvedAgentId) $payload['agent_id'] = $resolvedAgentId;
            if ($resolvedUni) {
                $payload['university_id'] = $resolvedUni->id;
                $payload['university_name'] = $resolvedUni->name;
            }

            foreach ([
                'phone'                 => $cell('phone'),
                'passport_number'       => $passport,
                'nationality'           => $cell('nationality'),
                'korean_address'        => $cell('korean_address'),
                'korean_city'           => $cell('korean_city'),
                'korean_postal_code'    => $cell('korean_postal_code'),
                'korean_contact_number' => $cell('korean_contact_number'),
            ] as $fieldKey => $fieldVal) {
                if ($fieldVal !== '') {
                    $payload[$fieldKey] = $fieldVal;
                }
            }

            if ($dob !== null) $payload['date_of_birth'] = $dob;
            if ($gender !== null) $payload['gender'] = $gender;
            if ($statusVal !== null) $payload['status'] = $statusVal;
            if ($hasDegreeCol && $degreeProgram !== null) $payload['degree_program'] = $degreeProgram;
            if ($hasAfterGradCol && $afterGrad !== null) $payload['after_graduation_status'] = $afterGrad;
            if ($hasEnglishCol && $englishLang !== null) $payload['english_language_level'] = $englishLang;
            if ($koreanLang !== null) $payload['korean_language_level'] = $koreanLang;

            try {
                if ($existing) {
                    $existing->update($payload);
                    $updatedCount++;
                } else {
                    if (!isset($payload['status'])) {
                        $payload['status'] = $selectedStatus ?? 'submitted';
                    }
                    Student::create($payload);
                    $createdCount++;
                }
            } catch (\Throwable $e) {
                $skippedCount++;
                $rowErrors[] = "Row {$excelRowNum}: Failed to save ({$e->getMessage()}).";
            }
        }

        $this->log('import', 'students', "Admin bulk imported students: {$createdCount} created, {$updatedCount} updated, {$skippedCount} skipped");

        $summaryMsg = "Bulk import finished: {$createdCount} added, {$updatedCount} updated" . ($skippedCount > 0 ? ", {$skippedCount} skipped." : '.');

        return back()
            ->with('import_summary', [
                'created' => $createdCount,
                'updated' => $updatedCount,
                'skipped' => $skippedCount,
                'errors'  => array_slice($rowErrors, 0, 15),
            ])
            ->with($createdCount + $updatedCount > 0 ? 'success' : 'error', $summaryMsg);
    }

    private function parseImportDate(mixed $raw): ?string
    {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }
        try {
            if (is_numeric($raw)) {
                return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            }
            return \Carbon\Carbon::parse((string) $raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeGender(string $val): ?string
    {
        $v = strtolower(trim($val));
        return in_array($v, ['male', 'female', 'other'], true) ? $v : null;
    }

    private function normalizeDegreeProgram(string $val): ?string
    {
        $map = [
            'bachelor'        => 'Bachelor',
            'bachelors'       => 'Bachelor',
            'master'          => 'Master',
            'masters'         => 'Master',
            'phd'             => 'PhD',
            'language course' => 'Language Course',
            'language'        => 'Language Course',
        ];
        return $map[strtolower(trim($val))] ?? null;
    }

    private function normalizeAfterGraduation(string $val): ?string
    {
        $map = [
            'return country' => 'Return Country',
            'working'        => 'Working',
            'job searching'  => 'Job Searching',
        ];
        return $map[strtolower(trim($val))] ?? null;
    }

    private function normalizeStatus(string $val): ?string
    {
        $v = strtolower(str_replace(' ', '_', trim($val)));
        return array_key_exists($v, $this->statusLabels) ? $v : null;
    }

    private function normalizeLanguagePair(string $englishRaw, string $koreanRaw): array
    {
        $englishMap = ['ielts' => 'IELTS', 'cefr' => 'CEFR', 'cerf' => 'CEFR', 'toefl' => 'TOEFL'];
        $englishOut = $englishMap[strtolower(trim($englishRaw))] ?? null;

        $koreanTrim = trim($koreanRaw);
        $koreanLower = strtolower($koreanTrim);
        $koreanOut = null;

        if ($koreanLower !== '') {
            if (isset($englishMap[$koreanLower]) && $englishOut === null) {
                $englishOut = $englishMap[$koreanLower];
            } elseif (preg_match('/^topik(?:\s*(?:level)?\s*([1-6]))?$/i', $koreanTrim, $m)) {
                $koreanOut = !empty($m[1]) ? 'TOPIK Level ' . $m[1] : 'TOPIK';
            } elseif (preg_match('/^kiip(?:\s*(?:level)?\s*([1-5]))?$/i', $koreanTrim, $m)) {
                $koreanOut = !empty($m[1]) ? 'KIIP Level ' . $m[1] : 'KIIP';
            }
        }

        return [$englishOut, $koreanOut];
    }

    /* ─────────────────────────────────────────────────────────────
     | SHOW
     |───────────────────────────────────────────────────────────── */
    public function show(Student $student)
    {
        $student->load(['agent', 'documents']);
        $mandatoryTypes = StudentDocument::allDocumentTypes();

        $this->log('view', 'students', "Viewed student details for {$student->full_name}");

        return view('pages.admin.students.show', compact('student', 'mandatoryTypes'));
    }

    /* ─────────────────────────────────────────────────────────────
     | UPDATE UNIVERSITY
     |───────────────────────────────────────────────────────────── */
    public function updateUniversity(Request $request, Student $student)
    {
        $request->validate([
            'university_name' => ['required', 'string', 'max:255'],
        ]);

        $newUni = $request->university_name;
        $student->update(['university_name' => $newUni]);

        // ── In-app notification ──
        if ($student->agent) {
            AgentNotification::create([
                'agent_id' => $student->agent_id,
                'type'     => 'university_assigned',
                'title'    => 'University Assigned / Updated',
                'message'  => "Admin assigned university '{$newUni}' to student {$student->full_name}.",
                'link'     => route('agent.students.show', $student->id),
            ]);

            // ── Email to Agent ──
            $this->sendAgentEmail(
                agent: $student->agent,
                actionType: 'university_assigned',
                actionTitle: '🏛️ University Assigned',
                studentName: $student->full_name,
                message: "Great news! A university has been assigned to your student {$student->full_name}. They are now in the University Assigned phase of their application.",
                portalLink: route('agent.students.show', $student->id),
                details: [
                    'Student Name'        => $student->full_name,
                    'Assigned University' => $newUni,
                    'Application Phase'   => 'University Assigned',
                ]
            );
        }

        $this->log('update_university', 'students', "Updated university for {$student->full_name} to {$newUni}");

        return back()
            ->with('active_tab', 'status')
            ->with('success', "University assigned successfully: {$newUni}");
    }

    /* ─────────────────────────────────────────────────────────────
     | UPDATE STATUS
     |───────────────────────────────────────────────────────────── */
    public function updateStatus(Request $request, Student $student)
    {
        $request->validate([
            'status' => ['required', 'in:submitted,under_review,university_assigned,offer_letter,visa,completed'],
        ]);

        $newStatus      = $request->status;
        $newStatusLabel = $this->statusLabels[$newStatus] ?? ucfirst(str_replace('_', ' ', $newStatus));

        $student->update(['status' => $newStatus]);

        // ── In-app notification ──
        if ($student->agent) {
            AgentNotification::create([
                'agent_id' => $student->agent_id,
                'type'     => 'status_updated',
                'title'    => 'Application Status Updated',
                'message'  => "Status for student {$student->full_name} updated to {$newStatusLabel}",
                'link'     => route('agent.students.show', $student->id),
            ]);

            // ── Email to Agent ──
            $this->sendAgentEmail(
                agent: $student->agent,
                actionType: 'status_updated',
                actionTitle: '📋 Application Status Updated',
                studentName: $student->full_name,
                message: "The application status for your student {$student->full_name} has been updated by the REIAC Global admin team. Please log into your portal to view the details and any next steps.",
                portalLink: route('agent.students.show', $student->id),
                details: [
                    'Student Name'   => $student->full_name,
                    'New Status'     => $newStatusLabel,
                    'Updated By'     => 'REIAC Global Admin',
                    'Date & Time'    => now()->format('d M Y, h:i A'),
                ]
            );
        }

        $this->log('update_status', 'students', "Updated status for {$student->full_name} to {$newStatus}");

        return back()
            ->with('active_tab', 'status')
            ->with('success', "Application status updated to: {$newStatusLabel}");
    }

    /* ─────────────────────────────────────────────────────────────
     | UPDATE AFTER GRADUATION STATUS
     |───────────────────────────────────────────────────────────── */
    public function updateAfterGraduation(Request $request, Student $student)
    {
        if (!Schema::hasColumn('students', 'after_graduation_status')) {
            return back()
                ->with('active_tab', $request->input('redirect_tab', 'after_graduation'))
                ->with('error_msg', 'Database migration pending: please run "php artisan migrate" to save After Graduation status.');
        }

        $validated = $request->validate([
            'after_graduation_status' => ['nullable', 'string', Rule::in(['Return Country', 'Working', 'Job Searching'])],
        ]);

        $newGradStatus = $validated['after_graduation_status'] ?? null;
        $student->update(['after_graduation_status' => $newGradStatus ?: null]);

        $label = $newGradStatus ?: 'Not Set';
        $this->log('update_after_graduation', 'students', "Updated After Graduation status for {$student->full_name} to {$label}");

        return back()
            ->with('active_tab', $request->input('redirect_tab', 'after_graduation'))
            ->with('success', $newGradStatus
                ? "After Graduation status updated to: {$newGradStatus}"
                : 'After Graduation status cleared.');
    }

    /* ─────────────────────────────────────────────────────────────
     | UPLOAD OFFER LETTER (ADMIN ONLY)
     |───────────────────────────────────────────────────────────── */
    public function uploadOfferLetter(Request $request, Student $student)
    {
        $request->validate([
            'offer_letter_file'    => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'notification_title'   => ['nullable', 'string', 'max:255'],
            'notification_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $customTitle   = trim($request->input('notification_title')) ?: 'Official Offer Letter Available';
        $rawMessage    = trim($request->input('notification_message') ?? '');
        $strippedText  = trim(strip_tags($rawMessage));
        $customMessage = !empty($strippedText) ? $rawMessage : null;
        $hasFile       = $request->hasFile('offer_letter_file');
        $fileName      = null;

        if ($hasFile) {
            $file     = $request->file('offer_letter_file');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('student_documents/offer_letters', 'public');

            // Check if offer letter already exists for this student
            $existing = StudentDocument::where('student_id', $student->id)
                ->where('document_type', 'offer_letter')
                ->first();

            if ($existing) {
                if ($existing->file_path) {
                    Storage::disk('public')->delete($existing->file_path);
                }
                $existing->update([
                    'document_name' => $fileName,
                    'file_path'     => $filePath,
                    'file_size'     => $file->getSize(),
                    'mime_type'     => $file->getClientMimeType(),
                    'status'        => 'verified',
                    'admin_comment' => $customTitle,
                ]);
            } else {
                StudentDocument::create([
                    'student_id'    => $student->id,
                    'agent_id'      => $student->agent_id,
                    'document_type' => 'offer_letter',
                    'document_name' => $fileName,
                    'file_path'     => $filePath,
                    'file_size'     => $file->getSize(),
                    'mime_type'     => $file->getClientMimeType(),
                    'is_mandatory'  => true,
                    'status'        => 'verified',
                    'admin_comment' => $customTitle,
                ]);
            }

            if ($student->status === 'university_assigned') {
                $student->update(['status' => 'offer_letter']);
            }
        } else {
            // If no new file uploaded, update admin_comment if document already exists
            $existing = StudentDocument::where('student_id', $student->id)
                ->where('document_type', 'offer_letter')
                ->first();
            if ($existing) {
                $existing->update([
                    'admin_comment' => $customTitle,
                ]);
            }
        }

        // Notify Agent
        if ($student->agent) {
            $plainTextMsg = $customMessage ? trim(preg_replace('/\s+/', ' ', strip_tags($customMessage))) : null;
            $notifMsg = $plainTextMsg ?: ($hasFile
                ? "Admin uploaded: {$customTitle} for student {$student->full_name}."
                : "Admin update: {$customTitle} for student {$student->full_name}.");

            AgentNotification::create([
                'agent_id' => $student->agent_id,
                'type'     => 'offer_letter_uploaded',
                'title'    => $customTitle,
                'message'  => $notifMsg,
                'link'     => route('agent.students.show', $student->id),
            ]);

            $details = [
                'Student Name'    => $student->full_name,
                'Title / Request' => $customTitle,
            ];
            if ($fileName) {
                $details['Attached File'] = $fileName;
            }
            if ($plainTextMsg) {
                $details['Admin Instructions'] = $plainTextMsg;
            }
            $details['Sent By'] = 'REIAC Global Admin';

            $emailMsg = $customMessage ?: ($hasFile
                ? "Great news! REIAC Global admin team has uploaded/updated: {$customTitle} for student {$student->full_name}. You can view and download it directly from your agent portal."
                : "Important update! REIAC Global admin team has sent a request/notification: '{$customTitle}' for student {$student->full_name}. Please check your agent portal for details.");

            $this->sendAgentEmail(
                agent: $student->agent,
                actionType: 'status_updated',
                actionTitle: '📜 ' . $customTitle,
                studentName: $student->full_name,
                message: $emailMsg,
                portalLink: route('agent.students.show', $student->id),
                details: $details
            );
        }

        $this->log('upload_offer_letter', 'students', "Admin sent update '{$customTitle}' for {$student->full_name}");

        return back()
            ->with('active_tab', 'status')
            ->with('success', "{$customTitle} processed and Agent notified successfully.");
    }

    public function uploadDocument(Request $request, Student $student)
    {
        $documentTypes = StudentDocument::allDocumentTypes();
        $request->validate([
            'document_type' => ['required', 'in:' . implode(',', array_keys($documentTypes))],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $request->file('file');
        $documentType = $request->input('document_type');
        $filePath = $file->store('student_documents/admin_uploads', 'public');
        $existing = StudentDocument::where('student_id', $student->id)
            ->where('document_type', $documentType)
            ->first();

        $data = [
            'agent_id' => $student->agent_id,
            'document_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'is_mandatory' => array_key_exists($documentType, StudentDocument::mandatoryDocumentTypes()),
            'status' => 'verified',
            'admin_comment' => null,
            'removal_request_status' => 'none',
        ];

        if ($existing) {
            if ($existing->file_path) {
                Storage::disk('public')->delete($existing->file_path);
            }
            $existing->update($data);
            $document = $existing;
        } else {
            $document = StudentDocument::create($data + [
                'student_id' => $student->id,
                'document_type' => $documentType,
            ]);
        }

        if ($student->agent) {
            AgentNotification::create([
                'agent_id' => $student->agent_id,
                'type' => 'document_uploaded',
                'title' => 'Document Uploaded by Admin',
                'message' => "Admin uploaded '{$document->document_type_name}' for student {$student->full_name}.",
                'link' => route('agent.students.show', $student->id),
            ]);

            $this->sendAgentEmail(
                agent: $student->agent,
                actionType: 'document_verified',
                actionTitle: 'Document Uploaded by Admin',
                studentName: $student->full_name,
                message: "The REIAC Global Admin team uploaded '{$document->document_type_name}' for student {$student->full_name}. You can view it in your agent portal.",
                portalLink: route('agent.students.show', $student->id),
                details: [
                    'Student Name' => $student->full_name,
                    'Document Type' => $document->document_type_name,
                    'Uploaded By' => 'REIAC Global Admin',
                ]
            );
        }

        $this->log('upload_document', 'students', "Admin uploaded {$document->document_type_name} for {$student->full_name}");

        return back()->with('active_tab', 'documents')->with('success', "{$document->document_type_name} uploaded successfully.");
    }

    /* ─────────────────────────────────────────────────────────────
     | VERIFY DOCUMENT
     |───────────────────────────────────────────────────────────── */
    public function verifyDocument(Request $request, StudentDocument $document)
    {
        $document->update([
            'status'        => 'verified',
            'admin_comment' => null,
        ]);

        $student = $document->student;

        // ── In-app notification ──
        if ($student?->agent) {
            AgentNotification::create([
                'agent_id' => $student->agent_id,
                'type'     => 'document_verified',
                'title'    => 'Document Verified',
                'message'  => "Document '{$document->document_type_name}' for student {$student->full_name} has been verified by Admin.",
                'link'     => route('agent.students.show', $student->id),
            ]);

            // ── Email to Agent ──
            $this->sendAgentEmail(
                agent: $student->agent,
                actionType: 'document_verified',
                actionTitle: '✅ Document Verified',
                studentName: $student->full_name,
                message: "We're pleased to inform you that a document submitted for your student {$student->full_name} has been successfully reviewed and verified by our admin team.",
                portalLink: route('agent.students.show', $student->id),
                details: [
                    'Student Name'  => $student->full_name,
                    'Document Type' => $document->document_type_name,
                    'Status'        => '✅ Verified',
                    'Verified On'   => now()->format('d M Y, h:i A'),
                ]
            );
        }

        $this->log('verify_document', 'students', "Verified document '{$document->document_type_name}' for student {$student?->full_name}");

        return back()
            ->with('active_tab', 'documents')
            ->with('success', "Document '{$document->document_type_name}' verified successfully.");
    }

    /* ─────────────────────────────────────────────────────────────
     | REJECT DOCUMENT
     |───────────────────────────────────────────────────────────── */
    public function rejectDocument(Request $request, StudentDocument $document)
    {
        $request->validate([
            'admin_comment' => ['required', 'string', 'max:500'],
        ]);

        $document->update([
            'status'        => 'rejected',
            'admin_comment' => $request->admin_comment,
        ]);

        $student = $document->student;

        // ── In-app notification ──
        if ($student?->agent) {
            AgentNotification::create([
                'agent_id' => $student->agent_id,
                'type'     => 'document_rejected',
                'title'    => 'Document Rejected – Action Required',
                'message'  => "Document '{$document->document_type_name}' for student {$student->full_name} was rejected. Reason: {$request->admin_comment}",
                'link'     => route('agent.students.show', $student->id),
            ]);

            // ── Email to Agent ──
            $this->sendAgentEmail(
                agent: $student->agent,
                actionType: 'document_rejected',
                actionTitle: '❌ Document Review Required',
                studentName: $student->full_name,
                message: "A document submitted for student {$student->full_name} requires your attention. Please log into your portal and re-upload the document with corrections as indicated below.",
                portalLink: route('agent.students.show', $student->id),
                details: [
                    'Student Name'    => $student->full_name,
                    'Document Type'   => $document->document_type_name,
                    'Status'          => '❌ Rejected',
                    'Reason / Comment' => $request->admin_comment,
                    'Action Required' => 'Please re-upload the corrected document.',
                ]
            );
        }

        $this->log('reject_document', 'students', "Rejected document '{$document->document_type_name}' for student {$student?->full_name}");

        return back()
            ->with('active_tab', 'documents')
            ->with('error_msg', "Document '{$document->document_type_name}' rejected. Agent has been notified.");
    }

    /* ─────────────────────────────────────────────────────────────
     | DELETE STUDENT(S) — SINGLE & BULK
     |───────────────────────────────────────────────────────────── */
    public function destroy(Student $student)
    {
        $name = $student->full_name;
        $this->deleteStudentsAndDocuments([$student->id]);

        $this->log('delete', 'students', "Deleted student: {$name}");

        return back()->with('success', "Student \"{$name}\" deleted successfully.");
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:students,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $deletedCount = $this->deleteStudentsAndDocuments($ids);

        $this->log('delete', 'students', "Bulk deleted {$deletedCount} student(s)");

        return back()->with('success', "{$deletedCount} student(s) deleted successfully.");
    }

    private function deleteStudentsAndDocuments(array $studentIds): int
    {
        $students = Student::with('documents')->whereIn('id', $studentIds)->get();
        if ($students->isEmpty()) {
            return 0;
        }

        foreach ($students as $student) {
            foreach ($student->documents as $doc) {
                if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
                    Storage::disk('public')->delete($doc->file_path);
                }
                $doc->delete();
            }
            $student->delete();
        }

        return $students->count();
    }

    /* ─────────────────────────────────────────────────────────────
     | PRIVATE: Send email to agent (silently catch errors)
     |───────────────────────────────────────────────────────────── */
    private function sendAgentEmail(
        $agent,
        string $actionType,
        string $actionTitle,
        string $studentName,
        string $message,
        string $portalLink,
        array  $details = []
    ): void {
        try {
            Mail::to($agent->email)->send(new AgentStudentUpdateMail(
                agentName:   $agent->name,
                actionType:  $actionType,
                actionTitle: $actionTitle,
                studentName: $studentName,
                message:     $message,
                portalLink:  $portalLink,
                details:     $details
            ));
        } catch (\Exception $e) {
            Log::error("Failed to send agent update email to {$agent->email}: " . $e->getMessage());
        }
    }
}
