@extends('layouts.university')

@section('title', 'Candidate Dossier — ' . $student->full_name)

@push('styles')
<style>
    .print-only {
        display: none !important;
    }
    @media print {
        .screen-only {
            display: none !important;
        }
        .print-only {
            display: block !important;
        }
        .print-dossier {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            color: #0f172a !important;
            background: #ffffff !important;
            line-height: 1.4 !important;
        }
        .print-table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 11px !important;
        }
        .print-table th, .print-table td {
            border: 1px solid #cbd5e1 !important;
            padding: 6px 8px !important;
            vertical-align: middle !important;
        }
        .print-table th {
            background-color: #f8fafc !important;
            font-weight: 700 !important;
            color: #334155 !important;
            text-align: left !important;
        }
        .break-inside-avoid {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $displayName = ucwords(strtolower($student->full_name));
    $koreanPhone = trim((string) ($student->korean_contact_number ?? ''));
    $guardianPhone = trim((string) ($student->phone ?? ''));
    $headerPhoneParts = array_filter([
        $koreanPhone !== '' ? 'KR: ' . $koreanPhone : null,
        ($guardianPhone !== '' && $guardianPhone !== $koreanPhone) ? 'Guardian: ' . $guardianPhone : null,
    ]);
    $headerPhoneDisplay = !empty($headerPhoneParts) ? implode(' • ', $headerPhoneParts) : 'Not provided';
    $enrolledDate = optional($student->created_at)->format('d M Y') ?: 'Not specified';
    $certSummary = array_filter([$student->english_language_level, $student->korean_language_level]);
@endphp
<div class="w-full" x-data="{ dossierExportOpen: {{ $errors->has('reason') ? 'true' : 'false' }}, exportReason: @js(old('reason', '')) }">

    <!-- ═════════════════════════════════════════════════════════════
         A. ON-SCREEN MODERN INTERACTIVE VIEW (Hidden during print)
    ═════════════════════════════════════════════════════════════ -->
    <div class="screen-only space-y-6">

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

        <!-- 1. TOP NAVIGATION & DOSSIER CONTROLS -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
            <a href="{{ route('university.students.index') }}"
               class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs self-start">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Enrolled Students</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="exportReason = ''; dossierExportOpen = true; $nextTick(() => $refs.dossierReasonInput?.focus())"
                        class="px-3.5 sm:px-4 py-2 bg-navy-900 hover:bg-navy-950 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-sm border border-navy-800 hover:border-academic-gold cursor-pointer"
                        title="Open clean PDF dossier to print or save as PDF">
                    <i class="fa-solid fa-file-pdf text-academic-gold"></i>
                    <span>Print / Export PDF Dossier</span>
                </button>

                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-2xs">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span>Certified Pre-Screened</span>
                </span>
                <span class="text-xs font-mono font-bold text-slate-500 bg-white border border-slate-200 px-3 py-2 rounded-xl">
                    #REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}
                </span>
            </div>
        </div>

        <!-- 2. CANDIDATE PROFILE HEADER CARD -->
        <div class="bg-white rounded-2xl p-4 sm:p-6 border border-slate-200/80 shadow-xs relative overflow-hidden">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-navy-900 to-navy-800 text-academic-gold font-black flex items-center justify-center text-2xl shadow-sm shrink-0">
                        {{ strtoupper(substr($student->first_name, 0, 1) . substr($student->last_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-tight">
                                {{ $displayName }}
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold uppercase tracking-wider border border-slate-200/70">
                                <i class="fa-solid fa-globe text-slate-400 mr-1"></i>{{ $student->nationality ?: 'International' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200/70 inline-flex items-center gap-1">
                                <i class="fa-regular fa-calendar text-amber-600"></i>
                                Enrolled: {{ $enrolledDate }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-y-1.5 gap-x-4 text-xs text-slate-500 mt-2 font-medium">
                            <div class="inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-phone text-emerald-600 text-[11px]"></i>
                                <span class="font-bold text-slate-900">{{ $headerPhoneDisplay }}</span>
                            </div>
                            <div class="inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-envelope text-slate-400 text-[11px]"></i>
                                <span class="font-semibold text-slate-800">{{ $student->email }}</span>
                            </div>
                            <div class="inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-passport text-slate-400 text-[11px]"></i>
                                <span class="font-mono font-bold text-slate-800">{{ $student->passport_number ?: 'Not provided' }}</span>
                            </div>
                        </div>

                        <div class="mt-2.5 text-xs text-slate-600 flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-800 font-semibold text-[11px] border border-blue-200/60">
                                <i class="fa-solid fa-shield-halved mr-1 text-blue-600"></i>REIAC Global International Candidate Pool
                            </span>
                            @if(!empty($student->degree_program))
                            <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 font-bold text-[11px] border border-emerald-200/60">
                                {{ $student->degree_program }}
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Target University Identity Badge -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 lg:text-right shrink-0">
                    <div class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Assigned Institution</div>
                    <div class="text-sm font-black text-navy-900 mt-0.5">{{ $university->name }}</div>
                    <div class="text-[11px] font-mono text-academic-gold font-bold mt-0.5">{{ $university->university_code }}</div>
                </div>
            </div>
        </div>

        <!-- 3. BALANCED 3-CARD INSTITUTIONAL DOSSIER GRID -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">

            <!-- Card 1: Language Proficiency & Academic Track -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-language text-blue-600"></i> Language &amp; Academic Track
                        </span>
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Korean Language</div>
                            <div class="text-sm font-black text-indigo-800 mt-1">
                                {{ $student->korean_language_level ?: 'Not Specified' }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">English Language</div>
                            <div class="text-sm font-black text-sky-800 mt-1">
                                {{ $student->english_language_level ?: 'Not Specified' }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Program / Track</div>
                            <div class="text-sm font-black text-emerald-700 mt-1">
                                {{ $student->degree_program ?: 'Not Specified' }}
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Current Status</div>
                            <div class="text-sm font-black text-amber-700 mt-1">
                                {{ $student->after_graduation_status ?: 'Currently Enrolled' }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-blue-50/70 rounded-xl border border-blue-100 text-[11px] text-blue-900 leading-relaxed">
                    @if(!empty($certSummary))
                    <i class="fa-solid fa-circle-check text-blue-600 mr-1"></i>
                    Language proficiency certified (<strong>{{ implode(' & ', $certSummary) }}</strong>) under REIAC Global admissions records.
                    @else
                    <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i>
                    Language proficiency evaluation pending update.
                    @endif
                </div>
            </div>

            <!-- Card 2: Personal & Contact Identification -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-address-card text-emerald-600"></i> Contact &amp; Identity Details
                        </span>
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Korean Contact</span>
                            <span class="font-bold text-slate-900 mt-0.5 block">{{ $student->korean_contact_number ?: 'Not provided' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Guardian (Overseas)</span>
                            <span class="font-bold text-slate-900 mt-0.5 block">{{ $student->phone ?: 'Not provided' }}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Email Address</span>
                            <span class="font-bold text-slate-900 mt-0.5 block break-all">{{ $student->email }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Passport Number</span>
                            <span class="font-mono font-bold text-slate-900 mt-0.5 block">{{ $student->passport_number ?: 'Not provided' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Enrolled Date</span>
                            <span class="font-bold text-slate-900 mt-0.5 block">{{ $enrolledDate }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Date of Birth</span>
                            <span class="font-bold text-slate-800 mt-0.5 block">{{ optional($student->date_of_birth)->format('d M Y') ?: 'Not provided' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Gender</span>
                            <span class="font-bold text-slate-800 capitalize mt-0.5 block">{{ $student->gender ?: 'Not specified' }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-emerald-50/60 rounded-xl border border-emerald-100 text-[11px] text-emerald-900 leading-relaxed">
                    <i class="fa-solid fa-user-check text-emerald-600 mr-1"></i>
                    Student identity &amp; institutional enrollment verified by REIAC Global.
                </div>
            </div>

            <!-- Card 3: Korean Residence & Address -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-location-dot text-rose-600"></i> Korean Residence &amp; Address
                        </span>
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Street Address</span>
                            <span class="font-bold text-slate-900 mt-1 block leading-relaxed">
                                {{ $student->korean_address ?: 'Not provided' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">City / Province</span>
                                <span class="font-bold text-slate-800 mt-1 block">{{ $student->korean_city ?: 'Not provided' }}</span>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Postal Code</span>
                                <span class="font-mono font-bold text-slate-800 mt-1 block">{{ $student->korean_postal_code ?: 'Not provided' }}</span>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100 flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Origin Nationality</span>
                            <span class="font-bold text-slate-800">{{ $student->nationality ?: 'International' }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-[11px] text-slate-600 leading-relaxed">
                    <i class="fa-solid fa-map-pin text-rose-500 mr-1"></i>
                    Residential contact address recorded for university communication.
                </div>
            </div>

        </div>

        <!-- 4. MODAL: REASON FOR STUDENT PDF DOSSIER EXPORT -->
        <div x-show="dossierExportOpen" x-cloak
             class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
             @keydown.escape.window="dossierExportOpen = false">
            <div @click.away="dossierExportOpen = false"
                 class="bg-white w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-3xl shadow-2xl border border-slate-100">

                <div class="bg-navy-900 px-6 py-4 text-white flex items-center justify-between border-b border-navy-800">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-400/30 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-file-pdf"></i>
                        </span>
                        <div>
                            <h3 class="font-black text-sm tracking-tight">Export Student PDF Dossier</h3>
                            <p class="text-[11px] text-slate-300">Reason will be logged for REIAC Global Admin compliance</p>
                        </div>
                    </div>
                    <button type="button" @click="dossierExportOpen = false" class="text-slate-300 hover:text-white cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('university.students.pdf-request', $student) }}"
                      method="POST"
                      target="_blank"
                      @submit="if (exportReason.trim().length < 5) { $event.preventDefault(); window.uniAlert('Please enter a valid export reason (at least 5 characters).', 'Export Reason Required').then(() => { $refs.dossierReasonInput?.focus(); }); } else { setTimeout(() => { dossierExportOpen = false; exportReason = ''; }, 250); }"
                      class="p-6 space-y-4">
                    @csrf

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-slate-500">Student:</span>
                            <span class="font-extrabold text-slate-900 ml-1">{{ $displayName }}</span>
                            <span class="font-mono text-slate-500 ml-1">(#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }})</span>
                        </div>
                        <span class="text-[11px] text-slate-500 font-medium">
                            <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i>Logged to Admin
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Reason for Downloading PDF Dossier <span class="text-rose-500">*</span>
                        </label>
                        <textarea x-ref="dossierReasonInput"
                                  name="reason"
                                  x-model="exportReason"
                                  rows="3"
                                  required
                                  minlength="5"
                                  maxlength="1000"
                                  placeholder="Enter why you need to download/print this student's PDF dossier..."
                                  class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition leading-relaxed"></textarea>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="dossierExportOpen = false"
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-extrabold rounded-xl text-xs transition shadow-sm inline-flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>Confirm &amp; Open PDF Dossier</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>


    <!-- ═════════════════════════════════════════════════════════════
         B. OFFICIAL PRINTABLE / PDF DOSSIER VIEW (Fallback if Ctrl+P pressed directly)
    ═════════════════════════════════════════════════════════════ -->
    <div class="print-only print-dossier space-y-4">

        <!-- 1. Formal Letterhead Header -->
        <div class="border-b-2 border-slate-900 pb-3 flex items-start justify-between">
            <div class="flex items-center gap-3">
                <div style="width: 42px; height: 42px; background: #0c1b33; color: #c59b27; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 16px;">
                    RG
                </div>
                <div>
                    <h1 style="font-size: 16px; font-weight: 900; letter-spacing: 0.5px; margin: 0; color: #0c1b33;">
                        REIAC GLOBAL ADMISSIONS NETWORK
                    </h1>
                    <p style="font-size: 10px; font-weight: 700; color: #64748b; margin: 2px 0 0 0; text-transform: uppercase; letter-spacing: 1px;">
                        Enrolled Student Academic &amp; Verification Dossier
                    </p>
                </div>
            </div>

            <div style="text-align: right; font-size: 10px;">
                <div style="font-weight: 800; font-size: 11px; color: #0c1b33;">{{ $university->name }}</div>
                <div style="color: #64748b; font-family: monospace;">Partner Code: {{ $university->university_code }}</div>
                <div style="color: #94a3b8; margin-top: 2px;">Date of Issue: {{ now()->format('d M Y') }}</div>
            </div>
        </div>

        <!-- 2. Student Status Bar -->
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 12px; display: flex; justify-content: space-between; align-items: center; font-size: 11px;">
            <div>
                <span style="color: #64748b; font-weight: 600;">Dossier Reference:</span>
                <span style="font-family: monospace; font-weight: 800; color: #0c1b33; margin-left: 4px;">#REC-{{ str_pad($student->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div>
                <span style="color: #64748b; font-weight: 600;">Enrolled Date:</span>
                <span style="font-weight: 700; color: #0c1b33; margin-left: 4px;">{{ $enrolledDate }}</span>
            </div>
            <div>
                <span style="color: #64748b; font-weight: 600;">Enrollment Status:</span>
                <span style="background: #dcfce7; color: #166534; font-weight: 800; padding: 2px 8px; border-radius: 4px; border: 1px solid #86efac; margin-left: 4px;">
                    ENROLLED &amp; VERIFIED
                </span>
            </div>
        </div>

        <!-- 3. Section I: Personal Identification Particulars -->
        <div class="break-inside-avoid">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #0c1b33; border-bottom: 1.5px solid #0c1b33; padding-bottom: 3px; margin-bottom: 4px;">
                I. Student Identification &amp; Contact Details
            </div>
            
            <table class="print-table">
                <tr>
                    <th style="width: 20%;">Full Name</th>
                    <td style="width: 30%; font-weight: 800; font-size: 12px; color: #0c1b33;">{{ $student->full_name }}</td>
                    <th style="width: 20%;">Passport Number</th>
                    <td style="width: 30%; font-family: monospace; font-weight: 700;">{{ $student->passport_number ?: 'Not provided' }}</td>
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
                    <td>{{ $student->korean_address ?: 'Not provided' }} {{ $student->korean_city ? ', '.$student->korean_city : '' }} {{ $student->korean_postal_code ? '('.$student->korean_postal_code.')' : '' }}</td>
                    <th>Guardian Phone (Overseas)</th>
                    <td>{{ $student->phone ?: 'Not provided' }}</td>
                </tr>
            </table>
        </div>

        <!-- 4. Section II: Language & Academic Assessment -->
        <div class="break-inside-avoid">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #0c1b33; border-bottom: 1.5px solid #0c1b33; padding-bottom: 3px; margin-bottom: 4px;">
                II. Language Proficiency &amp; Academic Track
            </div>

            <table class="print-table">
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
                    <td style="color: #166534; font-weight: 700;">
                        {{ $student->degree_program ?: 'Not Specified' }}
                    </td>
                </tr>
                <tr>
                    <th>Current Status</th>
                    <td style="color: #92400e; font-weight: 700;">
                        {{ $student->after_graduation_status ?: 'Currently Enrolled' }}
                    </td>
                </tr>
            </table>
        </div>

        <!-- 5. Section III: Certification Sign-off & Institutional Seal -->
        <div class="break-inside-avoid" style="margin-top: 14px; padding-top: 8px; border-top: 1px solid #cbd5e1;">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 20px;">
                <div style="flex: 1; font-size: 9.5px; color: #64748b; line-height: 1.4;">
                    <strong style="color: #0c1b33;">Institutional Certification Notice:</strong>
                    This official dossier confirms the enrolled student's academic, language, and institutional profile verified by REIAC Global.
                </div>

                <div style="width: 190px; text-align: center; font-size: 10px; flex-shrink: 0;">
                    <div style="border-bottom: 1px solid #0f172a; height: 35px; margin-bottom: 4px;"></div>
                    <div style="font-weight: 800; color: #0c1b33;">Authorized Admissions Signatory</div>
                    <div style="color: #64748b; font-size: 9px;">REIAC Global Admissions Directorate</div>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
