@extends('layouts.university')

@section('title', 'Enrolled Students Directory')

@section('content')
<div id="studentsPageWrapper" x-data="{ notifyModalOpen: {{ request()->boolean('notify') ? 'true' : 'false' }}, exportModalOpen: {{ $errors->has('reason') ? 'true' : 'false' }}, exportType: '{{ old('export_type', 'excel') }}', exportReason: @js(old('reason', '')), exportScopeLabel: 'Filtered Enrolled Students', selectedCount: 0 }" class="space-y-6">

    @if(session('error'))
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if($errors->has('reason'))
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2.5 shadow-2xs">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
        <span>{{ $errors->first('reason') }}</span>
    </div>
    @endif

    <!-- ─────────────────────────────────────────────────────────────
         1. TOP EXECUTIVE HEADER & PRIMARY ACTIONS
    ───────────────────────────────────────────────────────────── -->
    <div class="bg-white p-4 sm:p-6 lg:p-8 rounded-3xl border border-slate-200/80 shadow-xs flex flex-col xl:flex-row xl:items-center justify-between gap-5">
        
        <div class="space-y-2 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-navy-900 text-academic-gold">
                    <i class="fa-solid fa-building-columns text-[9px]"></i> {{ $university->name }}
                </span>
                <span class="text-xs text-slate-400 font-medium">• Enrolled Students Directory</span>
            </div>
            
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-tight">
                Enrolled Students
            </h2>
            
            <p class="text-xs text-slate-500 font-normal leading-relaxed">
                Review enrolled international students at your university. Filter by degree program or language proficiency certificate, and dispatch official correspondence.
            </p>
        </div>

        <!-- Quick Action & Stats -->
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full xl:w-auto shrink-0">
            <div class="col-span-2 sm:col-auto px-4 py-2.5 bg-slate-50 border border-slate-200/80 rounded-2xl text-xs font-bold text-slate-700 flex items-center justify-center sm:justify-start gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>{{ $totalCount }} Enrolled Students</span>
            </div>

            <button type="button" onclick="exportStudents('excel')"
                    class="px-3.5 sm:px-4 py-2.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-800 hover:text-white border border-emerald-200 font-bold rounded-2xl text-xs transition-all flex items-center justify-center gap-2 cursor-pointer shadow-2xs"
                    title="Export selected or filtered students to Excel (.xlsx)">
                <i class="fa-solid fa-file-excel text-sm"></i>
                <span>Export Excel</span>
            </button>

            <button type="button" onclick="exportStudents('pdf')"
                    class="px-3.5 sm:px-4 py-2.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 font-bold rounded-2xl text-xs transition-all flex items-center justify-center gap-2 cursor-pointer shadow-2xs"
                    title="Export selected or filtered students as PDF">
                <i class="fa-solid fa-file-pdf text-sm"></i>
                <span>Export PDF</span>
            </button>

            <!-- Primary Dispatch Modal Trigger Button -->
            <button @click="notifyModalOpen = true"
                    class="col-span-2 sm:col-auto px-5 py-2.5 sm:py-3 bg-navy-900 hover:bg-navy-950 text-white font-extrabold rounded-2xl text-xs transition-all shadow-md shadow-navy-900/15 flex items-center justify-center gap-2.5 cursor-pointer border border-navy-800 hover:border-academic-gold">
                <i class="fa-solid fa-paper-plane text-academic-gold text-xs"></i>
                <span x-text="selectedCount > 0 ? 'Notify ' + selectedCount + ' Selected Student(s)' : 'Notify Students / Send Notice'"></span>
            </button>
        </div>

    </div>

    <!-- ─────────────────────────────────────────────────────────────
         2. SEARCH, PROGRAM & LANGUAGE CERTIFICATE FILTER TOOLBAR
    ───────────────────────────────────────────────────────────── -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col lg:flex-row gap-3 lg:items-center justify-between">
        
        <form action="{{ route('university.students.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5 w-full flex-1">
            <div class="relative sm:col-span-2 lg:flex-1 lg:min-w-[220px] lg:max-w-md">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search name, phone, email, address, passport..."
                       class="w-full pl-9 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition font-medium">
            </div>

            <select name="program" class="w-full lg:w-auto py-2.5 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15">
                <option value="">All Programs</option>
                <option value="degree" {{ request('program') === 'degree' ? 'selected' : '' }}>Degree Program (All)</option>
                <option value="Bachelor" {{ request('program') === 'Bachelor' ? 'selected' : '' }}>Bachelor</option>
                <option value="Master" {{ request('program') === 'Master' ? 'selected' : '' }}>Master</option>
                <option value="PhD" {{ request('program') === 'PhD' ? 'selected' : '' }}>PhD</option>
                <option value="Language Course" {{ request('program') === 'Language Course' ? 'selected' : '' }}>Language Course</option>
            </select>

            <select name="korean_level" class="w-full lg:w-auto py-2.5 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15">
                <option value="">All Language Certs</option>
                @foreach(['IELTS', 'CEFR', 'TOEFL', 'TOPIK', 'KIIP'] as $certOption)
                <option value="{{ $certOption }}" {{ request('korean_level') === $certOption ? 'selected' : '' }}>{{ $certOption }}</option>
                @endforeach
            </select>

            <select name="after_graduation" class="w-full lg:w-auto py-2.5 px-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15">
                <option value="">All Current Statuses</option>
                <option value="all" {{ request('after_graduation') === 'all' ? 'selected' : '' }}>Any Updated Status</option>
                @foreach(['Return Country', 'Working', 'Job Searching'] as $gradOpt)
                <option value="{{ $gradOpt }}" {{ request('after_graduation') === $gradOpt ? 'selected' : '' }}>{{ $gradOpt }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 lg:flex-none px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition cursor-pointer">
                    Filter
                </button>

                @if(request()->anyFilled(['search', 'korean_level', 'program', 'after_graduation']))
                <a href="{{ route('university.students.index') }}" class="px-3 py-2 text-rose-600 hover:text-rose-800 text-xs font-semibold whitespace-nowrap">
                    Reset All
                </a>
                @endif
            </div>
        </form>

        <!-- Selection Counter Badge -->
        <div x-show="selectedCount > 0" x-cloak
             class="text-xs font-bold text-navy-900 bg-academic-gold/15 px-3.5 py-2 rounded-xl border border-academic-gold/30 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-academic-gold animate-pulse"></span>
            <span x-text="selectedCount + ' student(s) selected'"></span>
        </div>

    </div>

    <!-- ─────────────────────────────────────────────────────────────
         4. ENROLLED STUDENTS DIRECTORY TABLE
    ───────────────────────────────────────────────────────────── -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Mobile Card List (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @if($students->count() > 0)
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200/80 flex items-center justify-between text-xs font-bold text-slate-600">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="selectAllMobileCheckbox" onchange="toggleSelectAll(this)"
                           class="w-4 h-4 rounded text-navy-900 focus:ring-navy-900 border-slate-300 cursor-pointer">
                    <span>Select All on Page</span>
                </label>
                <span class="text-[11px] text-slate-400">{{ $students->total() }} total</span>
            </div>
            @endif

            @forelse($students as $student)
            @php
                $displayName = ucwords(strtolower($student->full_name));
                $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
                $guardianPhone = trim((string) ($student->phone ?? ''));
                $addressText = implode(', ', array_filter([
                    $student->korean_address,
                    $student->korean_city,
                    $student->korean_postal_code,
                ]));
                $enrolledDate = optional($student->created_at)->format('d M Y');
                $isDeg = in_array($student->degree_program ?? '', ['Bachelor', 'Master', 'PhD']);
            @endphp
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <input type="checkbox" value="{{ $student->id }}" onchange="syncCheckboxAndCount(this)"
                               class="student-checkbox w-4 h-4 rounded text-navy-900 focus:ring-navy-900 border-slate-300 cursor-pointer mt-1 shrink-0">
                        <div class="w-9 h-9 rounded-xl bg-navy-900 text-academic-gold font-extrabold flex items-center justify-center text-xs shrink-0">
                            {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <a href="{{ route('university.students.show', $student) }}"
                               class="font-extrabold text-slate-900 text-sm leading-tight hover:text-navy-900 hover:underline block truncate">
                                {{ $displayName }}
                            </a>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                <span class="font-mono">#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}</span> • {{ $student->nationality ?: 'International' }}
                            </div>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/70 shrink-0">
                        {{ $student->after_graduation_status ?: 'Enrolled' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 text-[11px] bg-slate-50/80 p-3 rounded-xl border border-slate-100">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Passport</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $student->passport_number ?: 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Enrolled Date</span>
                        <span class="font-semibold text-slate-800">{{ $enrolledDate ?: '—' }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Phone Number</span>
                        @if($koreanPhone !== '')
                            <div class="font-bold text-slate-800">KR: {{ $koreanPhone }}</div>
                        @endif
                        @if($guardianPhone !== '' && $guardianPhone !== $koreanPhone)
                            <div class="text-slate-600 font-semibold">Guardian: {{ $guardianPhone }}</div>
                        @endif
                        @if($koreanPhone === '' && $guardianPhone === '')
                            <span class="text-slate-400 italic">N/A</span>
                        @endif
                    </div>
                    <div class="col-span-2">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Email</span>
                        <span class="font-semibold text-slate-800 break-all">{{ $student->email }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Address</span>
                        <span class="text-slate-700">{{ $addressText !== '' ? $addressText : 'Not Provided' }}</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    @if(!empty($student->degree_program))
                    <span class="px-2 py-0.5 rounded-lg font-bold {{ $isDeg ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-indigo-50 text-indigo-700 border border-indigo-200/70' }}">
                        {{ $student->degree_program }}
                    </span>
                    @endif
                    @if($student->korean_language_level)
                    <span class="px-2 py-0.5 rounded-lg font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                        {{ $student->korean_language_level }}
                    </span>
                    @endif
                    @if($student->english_language_level)
                    <span class="px-2 py-0.5 rounded-lg font-bold bg-sky-50 text-sky-800 border border-sky-200/70">
                        {{ $student->english_language_level }}
                    </span>
                    @endif
                </div>
            </div>
            @empty
            <div class="py-14 px-4 text-center text-slate-400">
                <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300 block"></i>
                <div class="font-bold text-slate-700 text-sm">No enrolled students found.</div>
            </div>
            @endforelse
        </div>

        <!-- Tablet & Desktop Table (md+) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-500 uppercase tracking-wider font-bold text-[10px] border-b border-slate-200/80">
                    <tr>
                        <th class="py-3.5 px-3 w-10 text-center">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)"
                                   class="w-4 h-4 rounded text-navy-900 focus:ring-navy-900 border-slate-300 cursor-pointer">
                        </th>
                        <th class="py-3.5 px-3 whitespace-nowrap">Student</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Passport</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Phone Number</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Email</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Enrolled Date</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Program</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Korean Language</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">English Language</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">Address</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">Current Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($students as $student)
                    @php
                        $displayName = ucwords(strtolower($student->full_name));
                        $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
                        $guardianPhone = trim((string) ($student->phone ?? ''));
                        $addressText = implode(', ', array_filter([
                            $student->korean_address,
                            $student->korean_city,
                            $student->korean_postal_code,
                        ]));
                        $enrolledDate = optional($student->created_at)->format('d M Y');
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition student-row align-top">
                        <td class="py-3.5 px-3 text-center">
                            <input type="checkbox" value="{{ $student->id }}" onchange="syncCheckboxAndCount(this)"
                                   class="student-checkbox w-4 h-4 rounded text-navy-900 focus:ring-navy-900 border-slate-300 cursor-pointer mt-1">
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="flex items-start gap-2">
                                <div class="w-8 h-8 rounded-lg bg-navy-900 text-academic-gold font-extrabold flex items-center justify-center text-[11px] shadow-2xs shrink-0 mt-0.5">
                                    {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('university.students.show', $student) }}"
                                       class="font-extrabold text-slate-900 text-xs leading-tight hover:text-navy-900 hover:underline block truncate max-w-[140px]" title="{{ $displayName }}">
                                        {{ $displayName }}
                                    </a>
                                    <div class="text-[10px] text-slate-400 font-medium mt-0.5 flex items-center gap-1 whitespace-nowrap">
                                        <span class="font-mono">#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}</span>
                                        <span>•</span>
                                        <span class="text-slate-600 font-semibold">{{ $student->nationality ?: 'International' }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">
                            @if($student->passport_number)
                            <span class="font-mono text-[11px] font-semibold text-slate-800">
                                {{ $student->passport_number }}
                            </span>
                            @else
                            <span class="text-[11px] text-slate-400 italic">N/A</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">
                            @if($koreanPhone !== '' || $guardianPhone !== '')
                                @if($koreanPhone !== '')
                                <div class="text-[11px] font-bold text-slate-800 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-phone text-[9px] text-emerald-600"></i>
                                    <span>KR: {{ $koreanPhone }}</span>
                                </div>
                                @endif
                                @if($guardianPhone !== '' && $guardianPhone !== $koreanPhone)
                                <div class="text-[10.5px] {{ $koreanPhone !== '' ? 'text-slate-500 mt-0.5' : 'text-slate-800 font-bold inline-flex items-center gap-1' }}">
                                    @if($koreanPhone === '')<i class="fa-solid fa-phone text-[9px] text-emerald-600"></i>@endif
                                    <span>Guardian: {{ $guardianPhone }}</span>
                                </div>
                                @endif
                            @else
                                <span class="text-[11px] text-slate-400 italic">N/A</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-2.5">
                            <div class="text-[11px] font-semibold text-slate-800 truncate max-w-[165px]" title="{{ $student->email }}">
                                {{ $student->email }}
                            </div>
                        </td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">
                            @if($enrolledDate)
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-700">
                                <i class="fa-regular fa-calendar text-[10px] text-slate-400"></i>
                                <span>{{ $enrolledDate }}</span>
                            </span>
                            @else
                            <span class="text-slate-400 text-[11px] italic">—</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">
                            @if(!empty($student->degree_program))
                            @php $isDeg = in_array($student->degree_program, ['Bachelor', 'Master', 'PhD']); @endphp
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold
                                {{ $isDeg ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-indigo-50 text-indigo-700 border border-indigo-200/70' }}">
                                <i class="fa-solid {{ $isDeg ? 'fa-graduation-cap' : 'fa-book-open' }} text-[10px]"></i>
                                <span>{{ $student->degree_program }}</span>
                            </span>
                            @else
                            <span class="text-slate-400 text-[11px] italic">Not Assigned</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">
                            @if($student->korean_language_level)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                <i class="fa-solid fa-award text-[10px]"></i>
                                <span>{{ $student->korean_language_level }}</span>
                            </span>
                            @else
                            <span class="text-slate-400 text-[11px] italic">—</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">
                            @if($student->english_language_level)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-sky-50 text-sky-800 border border-sky-200/70">
                                <i class="fa-solid fa-award text-[10px]"></i>
                                <span>{{ $student->english_language_level }}</span>
                            </span>
                            @else
                            <span class="text-slate-400 text-[11px] italic">—</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3">
                            @if($addressText !== '')
                            <div class="text-slate-700 text-[11px] min-w-[140px] max-w-[185px] whitespace-normal leading-snug line-clamp-2" title="{{ $addressText }}">
                                {{ $addressText }}
                            </div>
                            @else
                            <span class="text-[11px] text-slate-400 italic">Not Provided</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            @if(!empty($student->after_graduation_status))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/70">
                                <i class="fa-solid fa-briefcase text-[10px]"></i>
                                <span>{{ $student->after_graduation_status }}</span>
                            </span>
                            @else
                            <span class="text-slate-400 text-[11px] italic">Enrolled</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" class="py-16 text-center text-slate-400">
                            <i class="fa-solid fa-users-slash text-4xl mb-3 text-slate-300"></i>
                            <div class="font-bold text-slate-700 text-sm">No enrolled students found.</div>
                            <div class="text-xs text-slate-400 mt-1">Students will appear here once assigned to your university as enrolled.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $students->links() }}
        </div>
        @endif
    </div>

    <!-- ─────────────────────────────────────────────────────────────
         5. MODAL FOR DISPATCHING NOTIFICATIONS WITH PRE-MADE TEMPLATES
    ───────────────────────────────────────────────────────────── -->
    <div x-show="notifyModalOpen" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        
        <div @click.away="notifyModalOpen = false"
             class="bg-white rounded-3xl max-w-3xl w-full p-6 sm:p-8 shadow-2xl border border-slate-100 space-y-5 max-h-[92vh] overflow-y-auto">
            
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-navy-900 text-academic-gold flex items-center justify-center text-base font-black shadow-xs">
                        <i class="fa-solid fa-paper-plane"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Notify Students</h3>
                        <p class="text-xs text-slate-400">Send official guidelines, academic updates, or notices to enrolled students.</p>
                    </div>
                </div>
                <button @click="notifyModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form id="notifyStudentsForm" action="{{ route('university.students.notify') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- Target Recipients Notice -->
                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700">Recipient Audience:</span>
                    <span id="modalSelectedBadge" class="px-3 py-1 rounded-full bg-navy-900 text-academic-gold font-extrabold text-[11px]">
                        All Enrolled Students ({{ $totalCount }})
                    </span>
                </div>

                <!-- Title -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Notification / Document Title *
                    </label>
                    <input type="text" id="notificationTitleInput" name="title" required
                           value="{{ old('title', '') }}"
                           placeholder="e.g. Official Notice, Academic Schedule, Document Request..."
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition">
                </div>

                <!-- CKEditor Message -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Message Content *
                    </label>
                    <textarea id="modalStudentEmailEditor" name="message" rows="5"
                              placeholder="Type custom notification message for the candidate here...">{!! old('message', '') !!}</textarea>
                </div>

                <!-- 5-Language Smart Translation (Google Translate Integration — Direct Replace) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-navy-900 text-academic-gold flex items-center justify-center text-xs shrink-0">
                                <i class="fa-solid fa-language"></i>
                            </span>
                            <div>
                                <div class="text-xs font-extrabold text-slate-800">5-Language Smart Translation (Google Translate)</div>
                                <div class="text-[10px] text-slate-500">Click any language below to translate and replace the title &amp; message above.</div>
                            </div>
                        </div>

                        <button type="button" id="btnRestoreOriginal" onclick="restoreOriginalMessage()"
                                class="hidden px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-bold transition cursor-pointer shrink-0">
                            <i class="fa-solid fa-rotate-left text-[10px] mr-1"></i> Reset Original
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 text-xs">
                        @php
                            $translateLanguages = [
                                ['code' => 'en', 'flag' => '🇬🇧', 'name' => 'English'],
                                ['code' => 'ne', 'flag' => '🇳🇵', 'name' => 'Nepali'],
                                ['code' => 'ko', 'flag' => '🇰🇷', 'name' => 'Korean'],
                                ['code' => 'bn', 'flag' => '🇧🇩', 'name' => 'Bangladeshi'],
                                ['code' => 'si', 'flag' => '🇱🇰', 'name' => 'Sri Lankan'],
                            ];
                        @endphp
                        @foreach($translateLanguages as $tl)
                        <button type="button"
                                data-lang="{{ $tl['code'] }}"
                                onclick="translateAndReplace('{{ $tl['code'] }}')"
                                class="translate-pill-btn flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-xl bg-white hover:bg-navy-900 hover:text-white text-slate-700 border border-slate-200 hover:border-navy-900 font-bold text-[11px] transition cursor-pointer disabled:opacity-50">
                            <span class="text-sm leading-none">{{ $tl['flag'] }}</span>
                            <span class="truncate">{{ $tl['name'] }}</span>
                        </button>
                        @endforeach
                    </div>

                    <div id="translateStatusMsg" class="text-[11px] font-semibold hidden"></div>
                </div>

                <!-- Attachment -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Attach File (Optional - PDF, DOCX, JPG - Max 10MB)
                    </label>
                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl">
                        <input type="file" name="attachment"
                               class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-navy-900 file:text-white hover:file:bg-navy-800 cursor-pointer">
                    </div>
                </div>

                <!-- Hidden inputs for selected IDs -->
                <div id="hiddenStudentIdsContainer"></div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="notifyModalOpen = false"
                            class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-6 py-2.5 bg-navy-900 hover:bg-navy-950 text-white font-extrabold rounded-xl text-xs transition shadow-md shadow-navy-900/15 flex items-center gap-2 cursor-pointer border border-navy-800 hover:border-academic-gold">
                        <i class="fa-solid fa-paper-plane text-academic-gold text-xs"></i>
                        <span>Send / Update Student Notification</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

    <!-- ─────────────────────────────────────────────────────────────
         6. MODAL: EXPORT REASON CONFIRMATION (EXCEL / PDF)
    ───────────────────────────────────────────────────────────── -->
    <div x-show="exportModalOpen" x-cloak
         class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
         @keydown.escape.window="exportModalOpen = false">
        <div @click.away="exportModalOpen = false"
             class="bg-white w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-3xl shadow-2xl border border-slate-100">

            <div class="bg-navy-900 px-6 py-4 text-white flex items-center justify-between border-b border-navy-800">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-sm border"
                          :class="exportType === 'excel' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border-rose-400/30'">
                        <i class="fa-solid" :class="exportType === 'excel' ? 'fa-file-excel' : 'fa-file-pdf'"></i>
                    </span>
                    <div>
                        <h3 class="font-black text-sm tracking-tight"
                            x-text="exportType === 'excel' ? 'Export Students to Excel (.xlsx)' : 'Export Students to PDF Roster'"></h3>
                        <p class="text-[11px] text-slate-300">Mandatory reason log for REIAC Global Admin compliance</p>
                    </div>
                </div>
                <button type="button" @click="exportModalOpen = false" class="text-slate-300 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="exportReasonForm"
                  action="{{ route('university.students.export-request') }}"
                  method="POST"
                  :target="exportType === 'pdf' ? '_blank' : '_self'"
                  @submit="handleExportFormSubmit($event)"
                  class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="export_type" :value="exportType">
                <input type="hidden" name="search" id="exportSearchInput" value="{{ request('search') }}">
                <input type="hidden" name="program" id="exportProgramInput" value="{{ request('program') }}">
                <input type="hidden" name="korean_level" id="exportLanguageInput" value="{{ request('korean_level') }}">
                <input type="hidden" name="after_graduation" id="exportAfterGradInput" value="{{ request('after_graduation') }}">
                <input type="hidden" name="student_ids" id="exportStudentIdsInput" value="{{ old('student_ids') }}">

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-500">Export Scope:</span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-navy-900 text-academic-gold font-bold text-[11px]"
                              x-text="exportScopeLabel"></span>
                    </div>
                    <span class="text-[11px] text-slate-500 font-medium">
                        <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i>Shared with Admin
                    </span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Reason for Downloading / Exporting <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="exportReasonTextarea"
                              name="reason"
                              x-model="exportReason"
                              rows="3"
                              required
                              minlength="5"
                              maxlength="1000"
                              placeholder="Enter why you need to download/export these student records (minimum 5 characters)..."
                              class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition leading-relaxed"></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">
                        This reason, timestamp, and format will be recorded for REIAC Global Admin review.
                    </p>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="exportModalOpen = false"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 text-white font-extrabold rounded-xl text-xs transition shadow-sm inline-flex items-center gap-2 cursor-pointer"
                            :class="exportType === 'excel' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'">
                        <i class="fa-solid" :class="exportType === 'excel' ? 'fa-file-excel' : 'fa-file-pdf'"></i>
                        <span x-text="exportType === 'excel' ? 'Confirm & Download Excel' : 'Confirm & Generate PDF'"></span>
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>

@push('styles')
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <style>
        .ck-editor__editable_inline {
            min-height: 120px !important;
            max-height: 220px !important;
            font-size: 13px !important;
            line-height: 1.6 !important;
            border-bottom-left-radius: 12px !important;
            border-bottom-right-radius: 12px !important;
        }
        .ck.ck-toolbar {
            border-top-left-radius: 12px !important;
            border-top-right-radius: 12px !important;
            background: #f8fafc !important;
            border-color: #e2e8f0 !important;
        }
        .ck.ck-editor__main>.ck-editor__editable {
            border-color: #e2e8f0 !important;
            background: #ffffff !important;
        }
    </style>
@endpush

@push('scripts')
<script>
    let studentEditorInstance = null;
    let originalSourceTitle = null;
    let originalSourceMessage = null;
    let isUpdatingFromTranslate = false;

    document.addEventListener('DOMContentLoaded', function () {
        const editorEl = document.querySelector('#modalStudentEmailEditor');
        const titleInput = document.getElementById('notificationTitleInput');

        if (titleInput) {
            titleInput.addEventListener('input', () => {
                if (!isUpdatingFromTranslate) {
                    originalSourceTitle = titleInput.value.trim();
                }
            });
        }

        if (editorEl && typeof ClassicEditor !== 'undefined') {
            ClassicEditor
                .create(editorEl, {
                    toolbar: [
                        'heading', '|',
                        'bold', 'italic', '|',
                        'bulletedList', 'numberedList', '|',
                        'link', '|',
                        'undo', 'redo'
                    ],
                    placeholder: 'Type custom notification message for the candidate here...'
                })
                .then(editor => {
                    studentEditorInstance = editor;

                    editor.model.document.on('change:data', () => {
                        if (!isUpdatingFromTranslate) {
                            originalSourceMessage = editor.getData();
                            if (titleInput) originalSourceTitle = titleInput.value.trim();
                            clearActiveLangPills();
                        }
                    });

                    const form = document.querySelector('#notifyStudentsForm');
                    if (form) {
                        form.addEventListener('submit', () => {
                            editorEl.value = editor.getData();
                            syncSelectedStudentsToForm();
                        });
                    }
                })
                .catch(err => console.error('CKEditor init error:', err));
        }
    });

    function clearActiveLangPills() {
        document.querySelectorAll('.translate-pill-btn').forEach(btn => {
            btn.classList.remove('bg-navy-900', 'text-white', 'border-academic-gold');
            btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
        });
    }

    function setActiveLangPill(langCode) {
        clearActiveLangPills();
        const activeBtn = document.querySelector(`.translate-pill-btn[data-lang="${langCode}"]`);
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            activeBtn.classList.add('bg-navy-900', 'text-white', 'border-academic-gold');
        }
    }

    function showTranslateStatus(message, isError = false) {
        const box = document.getElementById('translateStatusMsg');
        if (!box) return;
        box.classList.remove('hidden', 'text-emerald-700', 'text-rose-600');
        box.classList.add(isError ? 'text-rose-600' : 'text-emerald-700');
        box.innerText = message;
    }

    function restoreOriginalMessage() {
        if (originalSourceMessage === null) return;
        const titleInput = document.getElementById('notificationTitleInput');
        const editorEl = document.getElementById('modalStudentEmailEditor');

        isUpdatingFromTranslate = true;
        if (titleInput && originalSourceTitle !== null) titleInput.value = originalSourceTitle;
        if (studentEditorInstance) {
            studentEditorInstance.setData(originalSourceMessage);
        } else if (editorEl) {
            editorEl.value = originalSourceMessage;
        }
        isUpdatingFromTranslate = false;

        clearActiveLangPills();
        showTranslateStatus('Restored original composed message.', false);
    }

    async function translateAndReplace(langCode) {
        const titleInput = document.getElementById('notificationTitleInput');
        const editorEl = document.getElementById('modalStudentEmailEditor');
        const currentTitle = titleInput ? titleInput.value.trim() : '';
        const currentMessage = studentEditorInstance ? studentEditorInstance.getData() : (editorEl ? editorEl.value : '');

        // Capture clean original draft before first translation so switching languages stays accurate
        if (originalSourceMessage === null) {
            originalSourceTitle = currentTitle;
            originalSourceMessage = currentMessage;
        }

        const sourceTitle = originalSourceTitle !== null ? originalSourceTitle : currentTitle;
        const sourceMessage = originalSourceMessage !== null ? originalSourceMessage : currentMessage;

        if (!sourceMessage || sourceMessage.replace(/<[^>]*>/g, '').trim() === '') {
            showTranslateStatus('Please enter a message body first before translating.', true);
            return;
        }

        const pills = document.querySelectorAll('.translate-pill-btn');
        pills.forEach(b => b.disabled = true);
        showTranslateStatus('Translating via Google Translate API...', false);

        try {
            const res = await fetch('{{ route('university.students.translate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    title: sourceTitle,
                    message: sourceMessage,
                    target_languages: [langCode]
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                showTranslateStatus(data.message || 'Translation failed. Please verify Google API key.', true);
                return;
            }

            const tr = data.translations[0];
            if (tr) {
                isUpdatingFromTranslate = true;
                if (titleInput && tr.title) titleInput.value = tr.title;
                if (studentEditorInstance) {
                    studentEditorInstance.setData(tr.message);
                } else if (editorEl) {
                    editorEl.value = tr.message;
                }
                setTimeout(() => { isUpdatingFromTranslate = false; }, 50);

                setActiveLangPill(langCode);
                const restoreBtn = document.getElementById('btnRestoreOriginal');
                if (restoreBtn) restoreBtn.classList.remove('hidden');

                showTranslateStatus(`✓ Translated and replaced in ${tr.flag} ${tr.label} (${tr.native}).`, false);
            }
        } catch (err) {
            console.error('Translate error:', err);
            showTranslateStatus('Network error while connecting to Google Translate.', true);
        } finally {
            pills.forEach(b => b.disabled = false);
        }
    }

    // Open mandatory export reason modal before Excel / PDF download
    function exportStudents(type) {
        const params = new URLSearchParams(window.location.search);
        const checkedIds = Array.from(new Set(
            Array.from(document.querySelectorAll('.student-checkbox:checked'))
                .map(cb => cb.value)
                .filter(Boolean)
        ));

        const searchEl = document.getElementById('exportSearchInput');
        const progEl = document.getElementById('exportProgramInput');
        const langEl = document.getElementById('exportLanguageInput');
        const gradEl = document.getElementById('exportAfterGradInput');
        const idsEl = document.getElementById('exportStudentIdsInput');

        if (searchEl) searchEl.value = params.get('search') || '';
        if (progEl) progEl.value = params.get('program') || '';
        if (langEl) langEl.value = params.get('korean_level') || '';
        if (gradEl) gradEl.value = params.get('after_graduation') || '';
        if (idsEl) idsEl.value = checkedIds.join(',');

        const alpineEl = document.getElementById('studentsPageWrapper');
        if (alpineEl && alpineEl._x_dataStack) {
            const state = alpineEl._x_dataStack[0];
            state.exportType = type;
            state.exportReason = '';
            state.exportScopeLabel = checkedIds.length > 0
                ? `${checkedIds.length} Selected Student(s)`
                : 'Filtered Enrolled Students ({{ $students->total() }})';
            state.exportModalOpen = true;
        }

        setTimeout(() => {
            const textarea = document.getElementById('exportReasonTextarea');
            if (textarea) textarea.focus();
        }, 100);
    }

    function handleExportFormSubmit(event) {
        const textarea = document.getElementById('exportReasonTextarea');
        if (!textarea || textarea.value.trim().length < 5) {
            event.preventDefault();
            window.uniAlert('Please enter a valid export reason (at least 5 characters).', 'Export Reason Required')
                .then(() => { if (textarea) textarea.focus(); });
            return false;
        }

        setTimeout(() => {
            const alpineEl = document.getElementById('studentsPageWrapper');
            if (alpineEl && alpineEl._x_dataStack) {
                alpineEl._x_dataStack[0].exportModalOpen = false;
                alpineEl._x_dataStack[0].exportReason = '';
            }
        }, 250);

        return true;
    }

    // Keep mobile card and desktop table checkboxes synced
    function syncCheckboxAndCount(sourceCheckbox) {
        document.querySelectorAll(`.student-checkbox[value="${sourceCheckbox.value}"]`).forEach(cb => {
            cb.checked = sourceCheckbox.checked;
        });
        updateSelectedCount();
    }

    // Checkbox master toggle
    function toggleSelectAll(masterCheckbox) {
        const checkboxes = document.querySelectorAll('.student-checkbox');
        checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
        const deskMaster = document.getElementById('selectAllCheckbox');
        const mobMaster = document.getElementById('selectAllMobileCheckbox');
        if (deskMaster) deskMaster.checked = masterCheckbox.checked;
        if (mobMaster) mobMaster.checked = masterCheckbox.checked;
        updateSelectedCount();
    }

    // Dynamic Selected Counter
    function updateSelectedCount() {
        const uniqueSelected = Array.from(new Set(
            Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value)
        ));
        const count = uniqueSelected.length;
        
        const alpineEl = document.getElementById('studentsPageWrapper');
        if (alpineEl && alpineEl._x_dataStack) {
            alpineEl._x_dataStack[0].selectedCount = count;
        }

        const badge = document.getElementById('modalSelectedBadge');
        if (badge) {
            if (count === 0) {
                badge.innerText = 'All Enrolled Students ({{ $totalCount }})';
            } else {
                badge.innerText = count + ' Specific Student(s) Selected';
            }
        }

        const uniqueTotal = new Set(
            Array.from(document.querySelectorAll('.student-checkbox')).map(cb => cb.value)
        ).size;
        const allChecked = uniqueTotal > 0 && count === uniqueTotal;
        const deskMaster = document.getElementById('selectAllCheckbox');
        const mobMaster = document.getElementById('selectAllMobileCheckbox');
        if (deskMaster) deskMaster.checked = allChecked;
        if (mobMaster) mobMaster.checked = allChecked;
    }

    // Sync selected student checkboxes into hidden inputs inside the dispatch form
    function syncSelectedStudentsToForm() {
        const container = document.getElementById('hiddenStudentIdsContainer');
        container.innerHTML = '';

        const uniqueIds = Array.from(new Set(
            Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value).filter(Boolean)
        ));
        if (uniqueIds.length === 0) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'student_ids[]';
            hidden.value = 'all';
            container.appendChild(hidden);
        } else {
            uniqueIds.forEach(idVal => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'student_ids[]';
                hidden.value = idVal;
                container.appendChild(hidden);
            });
        }
    }
</script>
@endpush
@endsection
