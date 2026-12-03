@extends('layouts.university')

@section('title', 'Institutional Admissions Overview')

@section('content')
@php
    $total = max($totalCompletedStudents, 1);
    $degreePct = $totalCompletedStudents > 0 ? round(($degreeProgramCount / $total) * 100) : 0;
    $langCoursePct = $totalCompletedStudents > 0 ? round(($languageCourseCount / $total) * 100) : 0;
    $afterGradPct = $totalCompletedStudents > 0 ? round(($afterGraduationTotal / $total) * 100) : 0;
    $certPct = $totalCompletedStudents > 0 ? round(($koreanProficiencyCount / $total) * 100) : 0;

    $donutSlices = [
        ['label' => 'IELTS', 'count' => $certCounts['IELTS'] ?? 0, 'color' => '#2563eb'],
        ['label' => 'CEFR',  'count' => $certCounts['CEFR']  ?? 0, 'color' => '#10b981'],
        ['label' => 'TOEFL', 'count' => $certCounts['TOEFL'] ?? 0, 'color' => '#c59b27'],
        ['label' => 'TOPIK', 'count' => $certCounts['TOPIK'] ?? 0, 'color' => '#0c1b33'],
        ['label' => 'KIIP',  'count' => $certCounts['KIIP']  ?? 0, 'color' => '#7c3aed'],
    ];
    $totalCertMatches = array_sum(array_column($donutSlices, 'count'));
    $certDenom = max($totalCertMatches, $totalCompletedStudents, 1);

    $conicParts = [];
    $cum = 0;
    if ($totalCompletedStudents > 0 && $totalCertMatches > 0) {
        foreach ($donutSlices as $slice) {
            $slicePct = round(($slice['count'] / $certDenom) * 100, 2);
            if ($slicePct > 0) {
                $conicParts[] = $slice['color'] . ' ' . $cum . '% ' . ($cum + $slicePct) . '%';
                $cum += $slicePct;
            }
        }
    }
    if ($cum < 100) {
        $conicParts[] = '#e2e8f0 ' . $cum . '% 100%';
    }
    $donutGradient = 'conic-gradient(' . implode(', ', $conicParts) . ')';
@endphp

<div class="space-y-5"
     x-data="{
        search: '',
        filter: 'all',
        unreadBannerId: {{ $latestUnreadNotification ? $latestUnreadNotification->id : 'null' }}
     }"
     @notification-read.window="if (unreadBannerId === $event.detail.id) { unreadBannerId = null; }"
     @notifications-all-read.window="unreadBannerId = null;">

    <!-- ─────────────────────────────────────────────────────────────
         1. TOP UNREAD ADMIN NOTIFICATION BAR (ONLY WHEN UNREAD)
    ───────────────────────────────────────────────────────────── -->
    @if($latestUnreadNotification)
    @php
        $latestPayload = [
            'id'           => $latestUnreadNotification->id,
            'title'        => $latestUnreadNotification->title,
            'message'      => $latestUnreadNotification->message,
            'time'         => $latestUnreadNotification->created_at->diffForHumans(),
            'date'         => $latestUnreadNotification->created_at->format('d M Y, h:i A'),
            'scope'        => is_null($latestUnreadNotification->university_id) ? 'All Partner Universities Broadcast' : 'Direct Institutional Alert',
            'is_broadcast' => is_null($latestUnreadNotification->university_id),
            'is_read'      => false,
            'attachment'   => $latestUnreadNotification->attachment_path ? asset('storage/' . $latestUnreadNotification->attachment_path) : null,
            'download_url' => $latestUnreadNotification->attachment_path ? route('university.notifications.download', $latestUnreadNotification) : null,
            'read_url'     => route('university.notifications.read', $latestUnreadNotification),
        ];
    @endphp
    <div x-show="unreadBannerId === {{ $latestUnreadNotification->id }}" x-cloak
         class="bg-gradient-to-r from-amber-50 via-white to-amber-50/70 border border-amber-300/90 border-l-4 border-l-academic-gold rounded-xl px-4 py-3.5 sm:px-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-academic-gold/20 border border-academic-gold/30 text-navy-900 flex items-center justify-center text-sm shrink-0 mt-0.5">
                <i class="fa-solid fa-bullhorn text-academic-gold"></i>
            </div>

            <div class="min-w-0 space-y-0.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded {{ is_null($latestUnreadNotification->university_id) ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-navy-900 text-academic-gold' }}">
                        {{ is_null($latestUnreadNotification->university_id) ? 'All Universities Broadcast' : 'Direct Notice' }}
                    </span>
                    <span class="font-extrabold text-xs sm:text-sm text-slate-900 truncate">{{ $latestUnreadNotification->title }}</span>
                    <span class="text-[10px] text-slate-400 font-medium">• {{ $latestUnreadNotification->created_at->diffForHumans() }}</span>
                </div>
                <p class="text-xs text-slate-600 line-clamp-1 leading-relaxed">{{ $latestUnreadNotification->message }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0 sm:pl-12 lg:pl-0">
            <button type="button"
                    @click="$dispatch('open-notice', {{ \Illuminate\Support\Js::from($latestPayload) }})"
                    class="px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-950 text-white text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-envelope-open-text text-academic-gold text-[10px]"></i>
                <span>Read Notice</span>
            </button>

            @if($latestUnreadNotification->attachment_path)
            <a href="{{ route('university.notifications.download', $latestUnreadNotification) }}"
               class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-navy-900 border border-slate-200 text-[11px] font-bold transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-download text-academic-gold text-[10px]"></i>
                <span>Download</span>
            </a>
            @endif

            <button type="button"
                    @click="$dispatch('mark-notice-read', { id: {{ $latestUnreadNotification->id }}, read_url: '{{ route('university.notifications.read', $latestUnreadNotification) }}' })"
                    class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition inline-flex items-center gap-1 cursor-pointer">
                <i class="fa-solid fa-check text-[10px]"></i>
                <span>Mark Read</span>
            </button>

            @if($unreadNotificationCount > 1)
            <a href="{{ route('university.notifications.index', ['filter' => 'unread']) }}"
               class="px-2.5 py-1.5 rounded-lg bg-amber-100/80 hover:bg-amber-200 text-amber-900 text-[11px] font-bold transition">
                +{{ $unreadNotificationCount - 1 }} more
            </a>
            @endif
        </div>
    </div>
    @endif

    <!-- ─────────────────────────────────────────────────────────────
         2. CLEAN INSTITUTIONAL ACTION BAR (ZERO DUPLICATION)
    ───────────────────────────────────────────────────────────── -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        <div>
            <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                Welcome, {{ $university->name }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                <span class="font-mono font-bold text-navy-900">{{ $university->university_code }}</span>
                <span class="text-slate-300">•</span>
                <span>{{ $university->country }}</span>
                <span class="text-slate-300">•</span>
                <span>{{ $totalCompletedStudents }} enrolled student(s) ready for review</span>
            </p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full sm:w-auto shrink-0">
            <a href="{{ route('university.students.index') }}"
               class="px-3.5 sm:px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-bold transition shadow-2xs inline-flex items-center justify-center gap-2">
                <i class="fa-solid fa-users text-slate-400 text-xs"></i>
                <span>Full Directory</span>
            </a>

            <a href="{{ route('university.students.index', ['notify' => 1]) }}"
               class="px-3.5 sm:px-4 py-2 rounded-xl bg-navy-900 hover:bg-navy-950 text-white border border-navy-800 hover:border-academic-gold text-xs font-extrabold transition shadow-xs inline-flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane text-academic-gold text-xs"></i>
                <span>Notify Students</span>
            </a>
        </div>
    </div>

    <!-- ─────────────────────────────────────────────────────────────
         3. 4 ACADEMIC KPI METRIC CARDS
    ───────────────────────────────────────────────────────────── -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">

        <!-- Card 1: Enrolled Students -->
        <a href="{{ route('university.students.index') }}"
           class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs hover:shadow-md hover:border-slate-300 transition-all group flex flex-col justify-between">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Enrolled Students</p>
                    <h3 class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $totalCompletedStudents }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-navy-900 group-hover:bg-navy-900 group-hover:text-academic-gold transition-colors flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full bg-navy-900 rounded-full" style="width: {{ $totalCompletedStudents > 0 ? 100 : 0 }}%"></div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-700 font-bold"><i class="fa-solid fa-circle-check mr-1"></i>100% Enrolled</span>
                    <span class="text-slate-400 group-hover:text-navy-900 transition font-semibold">View all →</span>
                </div>
            </div>
        </a>

        <!-- Card 2: Degree Program (Bachelor, Master, PhD) -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs hover:shadow-md hover:border-emerald-200 transition-all flex flex-col justify-between">
            <a href="{{ route('university.students.index', ['program' => 'degree']) }}" class="flex items-start justify-between gap-2 group">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 group-hover:text-emerald-700 transition">Degree Program</p>
                    <h3 class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $degreeProgramCount }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-colors flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-award"></i>
                </div>
            </a>
            <div class="mt-3 grid grid-cols-3 gap-1.5 text-center">
                <a href="{{ route('university.students.index', ['program' => 'Bachelor']) }}"
                   class="px-1.5 py-1.5 rounded-lg bg-emerald-50/70 hover:bg-emerald-100/80 border border-emerald-100 transition block">
                    <span class="block text-[9px] font-bold uppercase text-emerald-700 leading-tight">Bachelor</span>
                    <span class="block text-xs font-black text-slate-900 tabular-nums mt-0.5">{{ $bachelorCount }}</span>
                </a>
                <a href="{{ route('university.students.index', ['program' => 'Master']) }}"
                   class="px-1.5 py-1.5 rounded-lg bg-emerald-50/70 hover:bg-emerald-100/80 border border-emerald-100 transition block">
                    <span class="block text-[9px] font-bold uppercase text-emerald-700 leading-tight">Master</span>
                    <span class="block text-xs font-black text-slate-900 tabular-nums mt-0.5">{{ $masterCount }}</span>
                </a>
                <a href="{{ route('university.students.index', ['program' => 'PhD']) }}"
                   class="px-1.5 py-1.5 rounded-lg bg-emerald-50/70 hover:bg-emerald-100/80 border border-emerald-100 transition block">
                    <span class="block text-[9px] font-bold uppercase text-emerald-700 leading-tight">PhD</span>
                    <span class="block text-xs font-black text-slate-900 tabular-nums mt-0.5">{{ $phdCount }}</span>
                </a>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-[11px]">
                <span class="text-slate-500 font-medium">Bachelor • Master • PhD</span>
                <span class="font-bold text-emerald-700 tabular-nums">{{ $degreePct }}%</span>
            </div>
        </div>

        <!-- Card 3: Language Course -->
        <a href="{{ route('university.students.index', ['program' => 'Language Course']) }}"
           class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs hover:shadow-md hover:border-blue-200 transition-all group flex flex-col justify-between">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Language Course</p>
                    <h3 class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $languageCourseCount }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition-colors flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full bg-blue-500 rounded-full" style="width: {{ $langCoursePct }}%"></div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500 font-medium">Language Course Track</span>
                    <span class="font-bold text-blue-700 tabular-nums">{{ $langCoursePct }}%</span>
                </div>
            </div>
        </a>

        <!-- Card 4: After Graduation (Return Country, Working, Job Searching) -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs hover:shadow-md hover:border-amber-200 transition-all flex flex-col justify-between">
            <a href="{{ route('university.students.index', ['after_graduation' => 'all']) }}" class="flex items-start justify-between gap-2 group">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 group-hover:text-amber-700 transition">Current Status</p>
                    <h3 class="text-2xl font-black text-slate-900 mt-1 tabular-nums">{{ $afterGraduationTotal }}</h3>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-academic-gold group-hover:bg-academic-gold group-hover:text-navy-950 transition-colors flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
            </a>
            <div class="mt-3 grid grid-cols-3 gap-1.5 text-center">
                <a href="{{ route('university.students.index', ['after_graduation' => 'Return Country']) }}"
                   class="px-1 py-1.5 rounded-lg bg-amber-50/70 hover:bg-amber-100/80 border border-amber-200/60 transition block">
                    <span class="block text-[8.5px] font-bold uppercase text-amber-800 leading-tight">Return Country</span>
                    <span class="block text-xs font-black text-slate-900 tabular-nums mt-0.5">{{ $returnCountryCount }}</span>
                </a>
                <a href="{{ route('university.students.index', ['after_graduation' => 'Working']) }}"
                   class="px-1 py-1.5 rounded-lg bg-amber-50/70 hover:bg-amber-100/80 border border-amber-200/60 transition block">
                    <span class="block text-[8.5px] font-bold uppercase text-amber-800 leading-tight">Working</span>
                    <span class="block text-xs font-black text-slate-900 tabular-nums mt-0.5">{{ $workingCount }}</span>
                </a>
                <a href="{{ route('university.students.index', ['after_graduation' => 'Job Searching']) }}"
                   class="px-1 py-1.5 rounded-lg bg-amber-50/70 hover:bg-amber-100/80 border border-amber-200/60 transition block">
                    <span class="block text-[8.5px] font-bold uppercase text-amber-800 leading-tight">Job Searching</span>
                    <span class="block text-xs font-black text-slate-900 tabular-nums mt-0.5">{{ $jobSearchingCount }}</span>
                </a>
            </div>
            <div class="mt-2.5 flex items-center justify-between text-[11px]">
                <span class="text-slate-500 font-medium">Current Status Track</span>
                <span class="font-bold text-amber-700 tabular-nums">{{ $afterGradPct }}%</span>
            </div>
        </div>

    </div>

    <!-- ─────────────────────────────────────────────────────────────
         4. FULL-WIDTH LANGUAGE PROFICIENCY CERTIFICATE ANALYTICS
    ───────────────────────────────────────────────────────────── -->
    <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200/90 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-sm sm:text-base text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-navy-900"></i>
                <span>Student having language proficiency cert</span>
            </h3>
            <div class="flex items-center gap-2">
                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-md border border-emerald-200/70">
                    {{ $certPct }}% Certified ({{ $koreanProficiencyCount }} / {{ $totalCompletedStudents }} Students)
                </span>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">2026/27</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-center">
            <!-- Left (4 Cols): Donut Chart + Legend -->
            <div class="lg:col-span-4 flex flex-col sm:flex-row items-center gap-4 sm:gap-5">
                <div class="w-28 h-28 rounded-full flex items-center justify-center shrink-0 shadow-inner"
                     style="background: {{ $donutGradient }};">
                    <div class="w-[72px] h-[72px] bg-white rounded-full flex flex-col items-center justify-center shadow-2xs">
                        <span class="text-xl font-black text-slate-900 leading-none tabular-nums">{{ $koreanProficiencyCount }}</span>
                        <span class="text-[9px] font-bold uppercase text-slate-400 mt-0.5">Students</span>
                    </div>
                </div>

                <div class="w-full sm:flex-1 space-y-1.5 text-xs">
                    @foreach($donutSlices as $slice)
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 text-slate-700 font-semibold">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $slice['color'] }}"></span>
                            <span>{{ $slice['label'] }}</span>
                        </span>
                        <span class="font-extrabold text-slate-900 tabular-nums">{{ $slice['count'] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Right (8 Cols): Breakdown Cards for IELTS, CEFR, TOEFL, TOPIK, KIIP -->
            <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3">
                @foreach($donutSlices as $slice)
                @php
                    $sliceBarPct = $totalCompletedStudents > 0 ? round(($slice['count'] / $total) * 100) : 0;
                @endphp
                <a href="{{ route('university.students.index', ['korean_level' => $slice['label']]) }}"
                   class="p-3.5 rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 hover:border-slate-300 hover:shadow-xs transition-all group block space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $slice['color'] }}"></span>
                            {{ $slice['label'] }}
                        </span>
                        <span class="text-[11px] font-bold text-slate-400 group-hover:text-navy-900 tabular-nums">{{ $sliceBarPct }}%</span>
                    </div>

                    <div class="flex items-baseline justify-between">
                        <span class="text-2xl font-black text-slate-900 tabular-nums leading-none">{{ $slice['count'] }}</span>
                        <span class="text-[10px] font-medium text-slate-400">student(s)</span>
                    </div>

                    <div class="w-full h-1.5 rounded-full bg-slate-200/80 overflow-hidden">
                        <div class="h-full rounded-full transition-all" style="width: {{ $sliceBarPct }}%; background: {{ $slice['color'] }};"></div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- ─────────────────────────────────────────────────────────────
         5. FULL-WIDTH ENROLLED STUDENTS ROSTER
    ───────────────────────────────────────────────────────────── -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">

        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-sm sm:text-base text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-navy-900"></i>
                    <span>Enrolled Students</span>
                    <span class="text-[11px] font-bold text-navy-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/70">
                        {{ $totalCompletedStudents }}
                    </span>
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Search, filter by program, or open individual student portfolios.</p>
            </div>

            <!-- Live Search & Quick Track Tabs -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 w-full md:w-auto">
                <div class="relative w-full sm:w-56 lg:w-60">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
                    <input type="text"
                           x-model.trim="search"
                           placeholder="Search name, email, phone, passport..."
                           class="w-full pl-8 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                        <i class="fa-solid fa-xmark text-[11px]"></i>
                    </button>
                </div>

                <div class="grid grid-cols-3 sm:inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200/70 text-[11px] font-bold">
                    <button type="button" @click="filter = 'all'"
                            :class="filter === 'all' ? 'bg-white text-navy-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                            class="px-2.5 sm:px-3 py-1 rounded-md transition cursor-pointer text-center">All</button>
                    <button type="button" @click="filter = 'degree'"
                            :class="filter === 'degree' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                            class="px-2.5 sm:px-3 py-1 rounded-md transition cursor-pointer text-center whitespace-nowrap">Degree Program</button>
                    <button type="button" @click="filter = 'language'"
                            :class="filter === 'language' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
                            class="px-2.5 sm:px-3 py-1 rounded-md transition cursor-pointer text-center whitespace-nowrap">Language Course</button>
                </div>
            </div>
        </div>

        <!-- Mobile Card List (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($recentStudents as $student)
            @php
                $isDegreeProgram = in_array($student->degree_program ?? '', ['Bachelor', 'Master', 'PhD']);
                $isLanguageCourse = ($student->degree_program ?? '') === 'Language Course';
                $programType = $isDegreeProgram ? 'degree' : ($isLanguageCourse ? 'language' : 'other');
                $displayName = ucwords(strtolower($student->full_name));
                $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
                $guardianPhone = trim((string) ($student->phone ?? ''));
                $addressText = implode(', ', array_filter([
                    $student->korean_address,
                    $student->korean_city,
                    $student->korean_postal_code,
                ]));
                $enrolledDate = optional($student->created_at)->format('d M Y');
                $searchBlob = strtolower(
                    $student->full_name . ' ' .
                    ($student->email ?? '') . ' ' .
                    ($student->phone ?? '') . ' ' .
                    ($student->korean_contact_number ?? '') . ' ' .
                    $addressText . ' ' .
                    ($enrolledDate ?? '') . ' ' .
                    ($student->passport_number ?? '') . ' ' .
                    ($student->nationality ?? '') . ' ' .
                    ($student->degree_program ?? '') . ' ' .
                    ($student->english_language_level ?? '') . ' ' .
                    ($student->korean_language_level ?? '') . ' ' .
                    ($student->after_graduation_status ?? '') . ' ' .
                    '#rec-' . str_pad($student->id, 5, '0', STR_PAD_LEFT)
                );
            @endphp
            <div class="p-4 space-y-3"
                 data-search="{{ $searchBlob }}"
                 data-program="{{ $programType }}"
                 x-show="(search === '' || $el.dataset.search.includes(search.toLowerCase())) && (filter === 'all' || (filter === 'degree' && $el.dataset.program === 'degree') || (filter === 'language' && $el.dataset.program === 'language'))">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-navy-900 text-academic-gold font-black flex items-center justify-center text-xs shrink-0">
                            {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <a href="{{ route('university.students.show', $student) }}"
                               class="font-bold text-slate-900 text-sm hover:text-navy-900 hover:underline block truncate">
                                {{ $displayName }}
                            </a>
                            <div class="text-[11px] text-slate-500 font-medium">
                                <span class="font-mono">#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}</span> • {{ $student->nationality ?: 'International' }}
                            </div>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80 shrink-0">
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
                    <span class="px-2 py-0.5 rounded-md font-bold {{ $isDegreeProgram ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-blue-50 text-blue-700 border border-blue-200/80' }}">
                        {{ $student->degree_program }}
                    </span>
                    @endif
                    @if($student->korean_language_level)
                    <span class="px-2 py-0.5 rounded-md font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                        {{ $student->korean_language_level }}
                    </span>
                    @endif
                    @if($student->english_language_level)
                    <span class="px-2 py-0.5 rounded-md font-bold bg-sky-50 text-sky-700 border border-sky-200/80">
                        {{ $student->english_language_level }}
                    </span>
                    @endif
                </div>
            </div>
            @empty
            <div class="py-12 px-4 text-center text-slate-400">
                <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300 block"></i>
                <div class="font-bold text-slate-600 text-xs">No enrolled students found yet.</div>
            </div>
            @endforelse
        </div>

        <!-- Tablet & Desktop Table (md+) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-500 uppercase tracking-wider font-bold text-[10px] border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-3 whitespace-nowrap">Student</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Passport</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Phone Number</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Email</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Enrolled Date</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Program</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Korean Language</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">English Language</th>
                        <th class="py-3 px-3 whitespace-nowrap">Address</th>
                        <th class="py-3 px-3 whitespace-nowrap">Current Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($recentStudents as $student)
                    @php
                        $isDegreeProgram = in_array($student->degree_program ?? '', ['Bachelor', 'Master', 'PhD']);
                        $isLanguageCourse = ($student->degree_program ?? '') === 'Language Course';
                        $programType = $isDegreeProgram ? 'degree' : ($isLanguageCourse ? 'language' : 'other');
                        $displayName = ucwords(strtolower($student->full_name));
                        $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
                        $guardianPhone = trim((string) ($student->phone ?? ''));
                        $addressText = implode(', ', array_filter([
                            $student->korean_address,
                            $student->korean_city,
                            $student->korean_postal_code,
                        ]));
                        $enrolledDate = optional($student->created_at)->format('d M Y');
                        $searchBlob = strtolower(
                            $student->full_name . ' ' .
                            ($student->email ?? '') . ' ' .
                            ($student->phone ?? '') . ' ' .
                            ($student->korean_contact_number ?? '') . ' ' .
                            $addressText . ' ' .
                            ($enrolledDate ?? '') . ' ' .
                            ($student->passport_number ?? '') . ' ' .
                            ($student->nationality ?? '') . ' ' .
                            ($student->degree_program ?? '') . ' ' .
                            ($student->english_language_level ?? '') . ' ' .
                            ($student->korean_language_level ?? '') . ' ' .
                            ($student->after_graduation_status ?? '') . ' ' .
                            '#rec-' . str_pad($student->id, 5, '0', STR_PAD_LEFT)
                        );
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors align-top"
                        data-search="{{ $searchBlob }}"
                        data-program="{{ $programType }}"
                        x-show="(search === '' || $el.dataset.search.includes(search.toLowerCase())) && (filter === 'all' || (filter === 'degree' && $el.dataset.program === 'degree') || (filter === 'language' && $el.dataset.program === 'language'))">

                        <!-- Student -->
                        <td class="py-3 px-3">
                            <div class="flex items-start gap-2">
                                <div class="w-7 h-7 rounded-lg bg-navy-900 text-academic-gold font-black flex items-center justify-center text-[10px] shrink-0 mt-0.5">
                                    {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('university.students.show', $student) }}"
                                       class="font-bold text-slate-900 text-xs hover:text-navy-900 hover:underline block truncate max-w-[135px]" title="{{ $displayName }}">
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

                        <!-- Passport -->
                        <td class="py-3 px-2.5 whitespace-nowrap">
                            @if($student->passport_number)
                            <span class="font-mono text-[11px] font-semibold text-slate-800">
                                {{ $student->passport_number }}
                            </span>
                            @else
                            <span class="text-[11px] text-slate-400 italic">N/A</span>
                            @endif
                        </td>

                        <!-- Phone Number -->
                        <td class="py-3 px-2.5 whitespace-nowrap">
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

                        <!-- Email -->
                        <td class="py-3 px-2.5">
                            <div class="text-[11px] font-semibold text-slate-800 truncate max-w-[165px]" title="{{ $student->email }}">
                                {{ $student->email }}
                            </div>
                        </td>

                        <!-- Enrolled Date -->
                        <td class="py-3 px-2.5 whitespace-nowrap">
                            @if($enrolledDate)
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-700">
                                <i class="fa-regular fa-calendar text-[10px] text-slate-400"></i>
                                <span>{{ $enrolledDate }}</span>
                            </span>
                            @else
                            <span class="text-xs text-slate-400 italic">—</span>
                            @endif
                        </td>

                        <!-- Program -->
                        <td class="py-3 px-2.5 whitespace-nowrap">
                            @if(!empty($student->degree_program))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold
                                {{ $isDegreeProgram ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-blue-50 text-blue-700 border border-blue-200/80' }}">
                                <i class="fa-solid {{ $isDegreeProgram ? 'fa-graduation-cap' : 'fa-book-open' }} text-[10px]"></i>
                                {{ $student->degree_program }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400 italic">Not Assigned</span>
                            @endif
                        </td>

                        <!-- Korean Language -->
                        <td class="py-3 px-2.5 whitespace-nowrap">
                            @if($student->korean_language_level)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                <i class="fa-solid fa-award text-[10px]"></i>
                                {{ $student->korean_language_level }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400 italic">—</span>
                            @endif
                        </td>

                        <!-- English Language -->
                        <td class="py-3 px-2.5 whitespace-nowrap">
                            @if($student->english_language_level)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200/80">
                                <i class="fa-solid fa-award text-[10px]"></i>
                                {{ $student->english_language_level }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400 italic">—</span>
                            @endif
                        </td>

                        <!-- Address -->
                        <td class="py-3 px-3">
                            @if($addressText !== '')
                            <div class="text-slate-700 text-[11px] min-w-[140px] max-w-[185px] whitespace-normal leading-snug line-clamp-2" title="{{ $addressText }}">
                                {{ $addressText }}
                            </div>
                            @else
                            <span class="text-[11px] text-slate-400 italic">Not Provided</span>
                            @endif
                        </td>

                        <!-- After Graduation -->
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if(!empty($student->after_graduation_status))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80">
                                <i class="fa-solid fa-briefcase text-[10px]"></i>
                                {{ $student->after_graduation_status }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400 italic">Enrolled</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300 block"></i>
                            <div class="font-bold text-slate-600 text-xs">No enrolled students found yet.</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Students appear automatically once certified by REIAC Global.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($totalCompletedStudents > 0)
        <div class="px-4 sm:px-5 py-3 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-slate-500">
            <span>Showing {{ $recentStudents->count() }} of {{ $totalCompletedStudents }} enrolled student(s)</span>
            <a href="{{ route('university.students.index') }}" class="font-bold text-navy-900 hover:text-academic-gold transition-colors">
                Open Full Directory & Batch Notify <i class="fa-solid fa-arrow-right text-[9px] ml-1"></i>
            </a>
        </div>
        @endif
    </div>

</div>
@endsection
