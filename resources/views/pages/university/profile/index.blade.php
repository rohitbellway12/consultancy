@extends('layouts.university')

@section('title', 'Institutional Profile')

@section('content')
@php
    $uniWords = preg_split('/\s+/', trim($university->name ?? 'University'));
    $uniInitials = count($uniWords) >= 2
        ? strtoupper(substr($uniWords[0], 0, 1) . substr($uniWords[1], 0, 1))
        : strtoupper(substr($university->name ?? 'U', 0, 2));
@endphp

<div class="w-full space-y-4"
     x-data="{
        copiedField: null,
        copyText(text, field) {
            if (!text) return;
            navigator.clipboard?.writeText(text);
            this.copiedField = field;
            setTimeout(() => { if (this.copiedField === field) this.copiedField = null; }, 1800);
        }
     }">

    @if(isset($errors) && $errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl flex items-start gap-3 text-rose-800 text-xs font-semibold">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm mt-0.5 shrink-0"></i>
        <div class="flex-1">
            <div class="font-bold text-rose-900 mb-1">Please fix the following errors:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <!-- ─────────────────────────────────────────────────────────────
         1. COMPACT INSTITUTIONAL IDENTITY CARD
    ───────────────────────────────────────────────────────────── -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="bg-gradient-to-r from-[#091526] via-[#122645] to-[#1a365d] px-5 py-4 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative overflow-hidden">
            <div class="absolute -right-6 -bottom-8 text-white/[0.05] text-[120px] pointer-events-none select-none">
                <i class="fa-solid fa-building-columns"></i>
            </div>

            <!-- Left Identity -->
            <div class="flex items-center gap-4 min-w-0 relative z-10">
                <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-academic-gold to-academic-goldHover text-navy-950 font-black text-lg flex items-center justify-center shadow-md shrink-0">
                    {{ $uniInitials }}
                </div>

                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-lg sm:text-xl font-black text-white tracking-tight truncate">{{ $university->name }}</h2>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            Active Partner
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-300">
                        <span><i class="fa-solid fa-location-dot text-academic-gold mr-1 text-[10px]"></i>{{ $university->country ?? 'South Korea' }}</span>
                        <span class="text-white/25">•</span>
                        <span><i class="fa-solid fa-envelope text-slate-400 mr-1 text-[10px]"></i>{{ $university->email }}</span>
                        <span class="text-white/25 hidden sm:inline">•</span>
                        <span class="hidden sm:inline text-slate-400">Member since {{ $university->created_at ? $university->created_at->format('M Y') : '2026' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right Metrics + CTA -->
            <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 w-full lg:w-auto shrink-0 relative z-10">
                <div class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/15 text-xs">
                    <span class="text-[10px] text-slate-300 block leading-none">Code</span>
                    <span class="font-mono font-bold text-academic-gold">{{ $university->university_code }}</span>
                </div>

                <a href="{{ route('university.students.index') }}"
                   class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-academic-gold hover:bg-academic-goldHover text-navy-950 text-xs font-extrabold transition shadow-sm inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-user-graduate text-xs"></i>
                    <span>Enrolled Students ({{ $assignedStudentsCount }})</span>
                </a>
            </div>
        </div>
    </div>

    <!-- ─────────────────────────────────────────────────────────────
         2. ALIGNED TWO-COLUMN SETTINGS WORKSPACE
    ───────────────────────────────────────────────────────────── -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">

        <!-- LEFT (5 Cols): Official Registry Info -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs flex flex-col justify-between overflow-hidden">
            <div>
                <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-navy-900 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-certificate text-academic-gold"></i>
                        </span>
                        <div>
                            <h3 class="font-extrabold text-sm text-slate-900">Institutional Registry</h3>
                            <p class="text-[11px] text-slate-400">REIAC verified institutional record</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200/70">
                        <i class="fa-solid fa-lock text-[9px] mr-1"></i>Read-Only
                    </span>
                </div>

                <div class="p-4 space-y-2.5 text-xs">
                    <!-- University Code -->
                    <div class="px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-[11px] text-academic-gold shrink-0">
                                <i class="fa-solid fa-hashtag"></i>
                            </span>
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-tight">University Code</span>
                                <span class="font-mono font-black text-slate-900">{{ $university->university_code }}</span>
                            </div>
                        </div>
                        <button type="button"
                                @click="copyText('{{ $university->university_code }}', 'code')"
                                class="px-2.5 py-1 rounded-lg bg-white hover:bg-navy-900 hover:text-white text-slate-600 border border-slate-200 text-[10px] font-bold transition cursor-pointer shrink-0">
                            <span x-text="copiedField === 'code' ? '✓ Copied' : 'Copy'"></span>
                        </button>
                    </div>

                    <!-- Unique ID -->
                    <div class="px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-[11px] text-blue-600 shrink-0">
                                <i class="fa-solid fa-fingerprint"></i>
                            </span>
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-tight">Unique Registry ID</span>
                                <span class="font-mono font-bold text-slate-800 truncate block">{{ $university->unique_code ?? 'N/A' }}</span>
                            </div>
                        </div>
                        <button type="button"
                                @click="copyText('{{ $university->unique_code }}', 'uid')"
                                class="px-2.5 py-1 rounded-lg bg-white hover:bg-navy-900 hover:text-white text-slate-600 border border-slate-200 text-[10px] font-bold transition cursor-pointer shrink-0">
                            <span x-text="copiedField === 'uid' ? '✓ Copied' : 'Copy'"></span>
                        </button>
                    </div>

                    <!-- Email -->
                    <div class="px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-[11px] text-emerald-600 shrink-0">
                                <i class="fa-solid fa-envelope"></i>
                            </span>
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-tight">Official Login Email</span>
                                <span class="font-semibold text-slate-800 truncate block">{{ $university->email }}</span>
                            </div>
                        </div>
                        <i class="fa-solid fa-circle-check text-emerald-500 text-xs shrink-0"></i>
                    </div>

                    <!-- Territory & Status -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-tight">Country</span>
                            <span class="font-bold text-slate-800 mt-0.5 block">{{ $university->country ?? 'South Korea' }}</span>
                        </div>
                        <div class="px-3 py-2.5 rounded-xl bg-emerald-50/60 border border-emerald-200/70">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700/80 block leading-tight">Portal Status</span>
                            <span class="font-extrabold text-emerald-800 mt-0.5 block capitalize">{{ $university->status ?? 'Active' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3 bg-slate-50/80 border-t border-slate-100 text-[11px] text-slate-500 flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-academic-gold"></i>
                <span>Contact REIAC Admin to update name, code, or email.</span>
            </div>
        </div>

        <!-- RIGHT (7 Cols): Contact Form + Security Card -->
        <div class="lg:col-span-7 flex flex-col gap-4">

            <!-- Card 1: Campus Contact & Address -->
            <form action="{{ route('university.profile.update') }}" method="POST"
                  class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
                @csrf
                @method('PUT')

                <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-amber-50 text-academic-gold flex items-center justify-center text-xs border border-amber-200/60">
                            <i class="fa-solid fa-address-book"></i>
                        </span>
                        <div>
                            <h3 class="font-extrabold text-sm text-slate-900">Campus Contact &amp; Address</h3>
                            <p class="text-[11px] text-slate-400">Admissions phone and campus location</p>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200/70">
                        Editable
                    </span>
                </div>

                <div class="p-4 space-y-3.5">
                    <div>
                        <label for="phone" class="block text-xs font-bold text-slate-700 mb-1">
                            Admissions Office Phone
                        </label>
                        <div class="relative">
                            <i class="fa-solid fa-phone text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <input type="text"
                                   name="phone"
                                   id="phone"
                                   value="{{ old('phone', $university->phone) }}"
                                   placeholder="+82 2-3290-1114"
                                   class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition">
                        </div>
                    </div>

                    <div>
                        <label for="address" class="block text-xs font-bold text-slate-700 mb-1">
                            Campus / Admissions Office Address
                        </label>
                        <textarea name="address"
                                  id="address"
                                  rows="2"
                                  placeholder="Enter campus street address, city, postal code, and country..."
                                  class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition leading-relaxed">{{ old('address', $university->address) }}</textarea>
                    </div>
                </div>

                <div class="px-4 py-3 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <span class="text-[11px] text-slate-400">Shown on official university communications</span>
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 bg-navy-900 hover:bg-navy-950 text-white rounded-xl text-xs font-extrabold transition shadow-xs inline-flex items-center justify-center gap-2 border border-navy-800 hover:border-academic-gold cursor-pointer shrink-0">
                        <i class="fa-solid fa-floppy-disk text-academic-gold text-xs"></i>
                        <span>Save Contact Details</span>
                    </button>
                </div>
            </form>

            <!-- Card 2: Portal Password & Security -->
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex-1 flex flex-col justify-between">
                <div>
                    <div class="px-4 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-slate-100 text-navy-900 flex items-center justify-center text-xs">
                                <i class="fa-solid fa-shield-halved"></i>
                            </span>
                            <div>
                                <h3 class="font-extrabold text-sm text-slate-900">Portal Password &amp; Security</h3>
                                <p class="text-[11px] text-slate-400">Managed by REIAC Central Administration</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80 inline-flex items-center gap-1">
                            <i class="fa-solid fa-lock text-[9px]"></i>
                            <span>Admin Managed</span>
                        </span>
                    </div>

                    <div class="p-4">
                        @if($university->password_reset_requested_at)
                            <div class="p-3.5 bg-amber-50/80 border border-amber-300 rounded-xl space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                            <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                                        </span>
                                        <div>
                                            <div class="font-extrabold text-xs text-amber-950 flex items-center gap-2">
                                                <span>Password Reset Pending</span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200 text-amber-900">Under Review</span>
                                            </div>
                                            <p class="text-[11px] text-amber-900/90 mt-0.5">
                                                Requested {{ $university->password_reset_requested_at->diffForHumans() }} ({{ $university->password_reset_requested_at->format('d M Y, h:i A') }})
                                            </p>
                                        </div>
                                    </div>

                                    <form action="{{ route('university.profile.cancel_password_reset') }}" method="POST"
                                          data-confirm-title="Cancel Reset Request?"
                                          data-confirm="Cancel this password reset request?"
                                          data-confirm-btn="Yes, Cancel Request"
                                          data-confirm-color="#e11d48">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-700 rounded-lg text-[11px] font-bold border border-rose-200 transition cursor-pointer">
                                            Cancel Request
                                        </button>
                                    </form>
                                </div>

                                @if($university->password_reset_notes)
                                <div class="p-2.5 bg-white/80 rounded-lg border border-amber-200 text-[11px] text-slate-700">
                                    <span class="font-bold text-amber-950">Note:</span> "{{ $university->password_reset_notes }}"
                                </div>
                                @endif
                            </div>
                        @else
                            <div x-data="{ openRequestForm: false }" class="space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="text-xs text-slate-600">
                                        Need to change or reset your portal password? Send a request to REIAC Admin.
                                    </div>

                                    <button @click="openRequestForm = !openRequestForm"
                                            type="button"
                                            class="px-3.5 py-2 bg-slate-100 hover:bg-navy-900 text-slate-800 hover:text-white border border-slate-200/80 rounded-xl text-xs font-bold transition inline-flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                                        <i class="fa-solid fa-key text-academic-gold text-xs"></i>
                                        <span x-text="openRequestForm ? 'Close' : 'Request Password Reset'"></span>
                                    </button>
                                </div>

                                <form x-show="openRequestForm" x-cloak
                                      action="{{ route('university.profile.request_password_reset') }}" method="POST"
                                      class="pt-3 border-t border-slate-100 space-y-3">
                                    @csrf
                                    <div>
                                        <label for="notes" class="block text-xs font-bold text-slate-700 mb-1">
                                            Reason / Note for Admin (Optional)
                                        </label>
                                        <textarea name="notes"
                                                  id="notes"
                                                  rows="2"
                                                  placeholder="e.g. Admissions staff rotation or quarterly password update..."
                                                  class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition"></textarea>
                                    </div>

                                    <div class="flex justify-end gap-2">
                                        <button @click="openRequestForm = false" type="button"
                                                class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                                            Cancel
                                        </button>
                                        <button type="submit"
                                                class="px-4 py-1.5 bg-navy-900 hover:bg-navy-950 text-white font-extrabold rounded-xl text-xs transition shadow-xs inline-flex items-center gap-1.5 cursor-pointer">
                                            <i class="fa-solid fa-paper-plane text-academic-gold text-[10px]"></i>
                                            <span>Send Reset Request</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
