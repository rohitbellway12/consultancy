<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrolled Students PDF Report — {{ $university->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        table {
            page-break-inside: auto;
        }
        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        thead {
            display: table-header-group;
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
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            @page {
                size: A4 landscape;
                margin: 7mm;
            }
        }
    </style>
</head>
<body class="p-4 sm:p-6">

    <!-- Top Controls (Hidden when printing/saving as PDF) -->
    <div class="no-print max-w-7xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
        <div class="flex items-center gap-3">
            <a href="{{ route('university.students.index', request()->except('autoprint')) }}"
               class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Enrolled Students</span>
            </a>
            <span class="text-xs text-slate-500 font-medium">
                Ready to save as PDF ({{ $students->count() }} student(s))
            </span>
        </div>

        <button type="button" onclick="window.print()"
                class="px-5 py-2.5 bg-[#0c1b33] hover:bg-[#14274e] text-white rounded-xl text-xs font-extrabold transition shadow-sm inline-flex items-center gap-2 cursor-pointer">
            <i class="fa-solid fa-file-pdf text-[#c59b27]"></i>
            <span>Save as PDF / Print</span>
        </button>
    </div>

    <!-- Printable PDF Sheet -->
    <div class="print-sheet max-w-7xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">

        <!-- Institutional Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b-2 border-[#0c1b33]">
            <div>
                <div class="text-[10px] font-black uppercase tracking-widest text-[#c59b27]">
                    REIAC GLOBAL • UNIVERSITY ERP
                </div>
                <h1 class="text-xl font-black text-[#0c1b33] mt-0.5">
                    Enrolled Students Roster Report
                </h1>
                <div class="text-xs text-slate-500 mt-1">
                    Generated on {{ now()->format('d M Y, h:i A') }}
                    @if(!empty($activeFilters))
                        <span class="mx-1.5">•</span>
                        <span class="font-semibold text-slate-700">Filters: {{ implode(' | ', $activeFilters) }}</span>
                    @endif
                </div>
            </div>

            <div class="text-left sm:text-right">
                <div class="text-sm font-black text-[#0c1b33]">{{ $university->name }}</div>
                <div class="text-xs font-mono font-bold text-[#c59b27]">Code: {{ $university->university_code }}</div>
                <div class="text-xs text-slate-500 mt-0.5">Total Students: <strong class="text-slate-900">{{ $students->count() }}</strong></div>
            </div>
        </div>

        <!-- Students Table -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[9.5px] leading-tight">
                <thead>
                    <tr class="bg-[#0c1b33] text-white uppercase tracking-wider text-[8.5px]">
                        <th class="border border-slate-300 py-2 px-1 text-center w-6">#</th>
                        <th class="border border-slate-300 py-2 px-2 text-left">Student</th>
                        <th class="border border-slate-300 py-2 px-1.5 text-left">Passport</th>
                        <th class="border border-slate-300 py-2 px-2 text-left">Phone Number</th>
                        <th class="border border-slate-300 py-2 px-2 text-left">Email</th>
                        <th class="border border-slate-300 py-2 px-1.5 text-left">Enrolled<br>Date</th>
                        <th class="border border-slate-300 py-2 px-1.5 text-left">Program</th>
                        <th class="border border-slate-300 py-2 px-1.5 text-left">Korean<br>Language</th>
                        <th class="border border-slate-300 py-2 px-1.5 text-left">English<br>Language</th>
                        <th class="border border-slate-300 py-2 px-2 text-left">Address</th>
                        <th class="border border-slate-300 py-2 px-1.5 text-left">Current<br>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $idx => $student)
                    @php
                        $displayName = ucwords(strtolower($student->full_name));
                        $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
                        $guardianPhone = trim((string) ($student->phone ?? ''));
                        $addressText = implode(', ', array_filter([
                            $student->korean_address,
                            $student->korean_city,
                            $student->korean_postal_code,
                        ]));
                        $enrolledDate = optional($student->created_at)->format('d M Y') ?: '—';
                        $rawKor = trim((string) ($student->korean_language_level ?? ''));
                        $rawEng = trim((string) ($student->english_language_level ?? ''));
                        if ($rawEng === '' && in_array($rawKor, ['IELTS', 'CEFR', 'TOEFL'], true)) {
                            $rawEng = $rawKor;
                            $rawKor = '';
                        }
                    @endphp
                    <tr class="{{ $idx % 2 === 0 ? 'bg-white' : 'bg-slate-50' }} align-top">
                        <td class="border border-slate-200 py-1.5 px-1 text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                        <td class="border border-slate-200 py-1.5 px-2 whitespace-nowrap">
                            <div class="font-extrabold text-slate-900">{{ $displayName }}</div>
                            <div class="text-[8.5px] text-slate-500 mt-0.5">
                                <span class="font-mono font-bold text-[#0c1b33]">#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}</span>
                                <span class="mx-0.5">•</span>
                                <span>{{ $student->nationality ?: 'International' }}</span>
                            </div>
                        </td>
                        <td class="border border-slate-200 py-1.5 px-1.5 font-mono text-slate-800 whitespace-nowrap">
                            {{ $student->passport_number ?: 'N/A' }}
                        </td>
                        <td class="border border-slate-200 py-1.5 px-2 whitespace-nowrap">
                            @if($koreanPhone !== '' || $guardianPhone !== '')
                                @if($koreanPhone !== '')
                                <div class="font-bold text-slate-800">KR: {{ $koreanPhone }}</div>
                                @endif
                                @if($guardianPhone !== '' && $guardianPhone !== $koreanPhone)
                                <div class="{{ $koreanPhone !== '' ? 'text-[9px] text-slate-600 mt-0.5' : 'font-bold text-slate-800' }}">Guardian: {{ $guardianPhone }}</div>
                                @endif
                            @else
                                <span class="text-slate-400 italic">N/A</span>
                            @endif
                        </td>
                        <td class="border border-slate-200 py-1.5 px-2 font-semibold text-slate-800 min-w-[135px] max-w-[165px] break-words">
                            {{ $student->email }}
                        </td>
                        <td class="border border-slate-200 py-1.5 px-1.5 font-semibold text-slate-700 whitespace-nowrap">{{ $enrolledDate }}</td>
                        <td class="border border-slate-200 py-1.5 px-1.5 font-semibold text-emerald-800 whitespace-nowrap">{{ $student->degree_program ?: 'Not Assigned' }}</td>
                        <td class="border border-slate-200 py-1.5 px-1.5 font-semibold text-indigo-800 whitespace-nowrap">{{ $rawKor !== '' ? $rawKor : '—' }}</td>
                        <td class="border border-slate-200 py-1.5 px-1.5 font-semibold text-sky-800 whitespace-nowrap">{{ $rawEng !== '' ? $rawEng : '—' }}</td>
                        <td class="border border-slate-200 py-1.5 px-2 text-slate-700 leading-snug min-w-[140px]">
                            {{ $addressText !== '' ? $addressText : 'Not Provided' }}
                        </td>
                        <td class="border border-slate-200 py-1.5 px-1.5 font-semibold text-amber-800 whitespace-nowrap">{{ $student->after_graduation_status ?: 'Enrolled' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" class="border border-slate-200 py-8 text-center text-slate-400">
                            No enrolled students match the selected criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-400">
            <span>REIAC Global Institutional Admissions Directorate — Confidential Student Record</span>
            <span>{{ $university->name }} ({{ $university->university_code }})</span>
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
