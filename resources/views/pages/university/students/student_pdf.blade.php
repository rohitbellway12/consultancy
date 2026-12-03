<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dossier — {{ $student->full_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .dossier-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
        }
        .dossier-table th,
        .dossier-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            vertical-align: middle;
        }
        .dossier-table th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
            text-align: left;
        }
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .dossier-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            .break-inside-avoid {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
            }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
        }
    </style>
</head>
<body class="p-4 sm:p-6">

    <!-- Top Controls (Hidden on PDF Print) -->
    <div class="no-print max-w-4xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
        <a href="{{ route('university.students.show', $student) }}"
           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Student Profile</span>
        </a>

        <button type="button" onclick="window.print()"
                class="px-5 py-2.5 bg-[#0c1b33] hover:bg-[#14274e] text-white rounded-xl text-xs font-extrabold transition shadow-sm inline-flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-file-pdf text-[#c59b27]"></i>
            <span>Save as PDF / Print</span>
        </button>
    </div>

    <!-- Printable A4 Portrait Student Dossier -->
    <div class="dossier-sheet max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">

        <!-- 1. Letterhead Header -->
        <div class="flex items-start justify-between gap-4 pb-4 border-b-2 border-[#0c1b33]">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-[#0c1b33] text-[#c59b27] flex items-center justify-center font-black text-base shrink-0">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <div class="text-[10px] font-black uppercase tracking-widest text-[#c59b27]">REIAC GLOBAL • UNIVERSITY ERP</div>
                    <h1 class="text-lg font-black text-[#0c1b33] leading-tight">Enrolled Student Academic Dossier</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">Official Institutional Verification Record</p>
                </div>
            </div>

            <div class="text-right shrink-0">
                <div class="text-xs font-black text-[#0c1b33]">{{ $university->name }}</div>
                <div class="text-[11px] font-mono font-bold text-[#c59b27]">Code: {{ $university->university_code }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">Issued: {{ now()->format('d M Y') }}</div>
            </div>
        </div>

        <!-- 2. Summary Status Bar -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <div>
                <span class="text-slate-500 font-semibold">Student ID:</span>
                <span class="font-mono font-extrabold text-[#0c1b33] ml-1">#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div>
                <span class="text-slate-500 font-semibold">Enrolled Date:</span>
                <span class="font-bold text-[#0c1b33] ml-1">{{ optional($student->created_at)->format('d M Y') ?: 'Not specified' }}</span>
            </div>
            <div>
                <span class="text-slate-500 font-semibold">Enrollment Status:</span>
                <span class="ml-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-extrabold border border-emerald-200">
                    Enrolled &amp; Verified
                </span>
            </div>
        </div>

        <!-- 3. Section I: Personal Identification -->
        <div class="break-inside-avoid space-y-2">
            <h2 class="text-xs font-black uppercase tracking-wider text-[#0c1b33] border-b border-[#0c1b33] pb-1">
                I. Personal Identification &amp; Contact Details
            </h2>
            <table class="dossier-table">
                <tr>
                    <th style="width: 22%;">Full Name</th>
                    <td style="width: 28%; font-weight: 800; color: #0c1b33;">{{ $student->full_name }}</td>
                    <th style="width: 22%;">Passport Number</th>
                    <td style="width: 28%; font-family: monospace; font-weight: 700;">{{ $student->passport_number ?: 'Not provided' }}</td>
                </tr>
                <tr>
                    <th>Email Address</th>
                    <td>{{ $student->email }}</td>
                    <th>Korean Contact</th>
                    <td>{{ $student->korean_contact_number ?: 'Not provided' }}</td>
                </tr>
                <tr>
                    <th>Date of Birth</th>
                    <td>{{ optional($student->date_of_birth)->format('d F Y') ?: 'Not provided' }}</td>
                    <th>Gender / Nationality</th>
                    <td>{{ ucfirst($student->gender ?: 'N/A') }} / {{ $student->nationality ?: 'International' }}</td>
                </tr>
                <tr>
                    <th>Korean Residence</th>
                    <td>{{ $student->korean_address ?: 'Not provided' }}{{ $student->korean_city ? ', ' . $student->korean_city : '' }}{{ $student->korean_postal_code ? ' (' . $student->korean_postal_code . ')' : '' }}</td>
                    <th>Guardian Phone (Overseas)</th>
                    <td>{{ $student->phone ?: 'Not provided' }}</td>
                </tr>
            </table>
        </div>

        <!-- 4. Section II: Language, Program & Post-Graduation -->
        <div class="break-inside-avoid space-y-2">
            <h2 class="text-xs font-black uppercase tracking-wider text-[#0c1b33] border-b border-[#0c1b33] pb-1">
                II. Academic Program &amp; Language Qualification
            </h2>
            <table class="dossier-table">
                <tr>
                    <th style="width: 28%;">English Language Level</th>
                    <td style="width: 72%; font-weight: 800; color: #0369a1;">
                        {{ $student->english_language_level ?: 'Not Specified' }}
                    </td>
                </tr>
                <tr>
                    <th style="width: 28%;">Korean Language Level</th>
                    <td style="width: 72%; font-weight: 800; color: #1e3a8a;">
                        {{ $student->korean_language_level ?: 'Not Specified' }}
                    </td>
                </tr>
                <tr>
                    <th>Degree Program / Track</th>
                    <td style="font-weight: 800; color: #166534;">
                        {{ $student->degree_program ?: 'Not Specified' }}
                    </td>
                </tr>
                <tr>
                    <th>Current Status</th>
                    <td style="font-weight: 800; color: #92400e;">
                        {{ $student->after_graduation_status ?: 'Currently Enrolled' }}
                    </td>
                </tr>
            </table>
        </div>

        <!-- 5. Official Sign-off -->
        <div class="break-inside-avoid pt-4 border-t border-slate-200 flex items-end justify-between gap-6">
            <div class="text-[10px] text-slate-500 leading-relaxed flex-1">
                <strong class="text-[#0c1b33]">Institutional Certification Notice:</strong>
                This official dossier confirms that the enrolled student listed above is verified and enrolled under REIAC Global admissions records.
            </div>
            <div class="w-48 text-center shrink-0">
                <div class="border-b border-slate-800 h-8 mb-1"></div>
                <div class="text-[10px] font-extrabold text-[#0c1b33]">Authorized Admissions Signatory</div>
                <div class="text-[9px] text-slate-500">REIAC Global Admissions Directorate</div>
            </div>
        </div>

    </div>

    @if(request()->boolean('autoprint'))
    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 350);
        });
    </script>
    @endif
</body>
</html>
