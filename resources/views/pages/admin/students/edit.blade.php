@extends('layouts.admin')

@section('title', 'Edit Student')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Edit Student</h2>
            <p class="text-xs text-slate-500 mt-0.5">Update student profile, institutional assignment, language qualification, and degree program.</p>
        </div>
        <a href="{{ route('admin.students.show', $student) }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">Back to Profile</a>
    </div>

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
        @foreach($errors->all() as $error)
        <div>{{ $error }}</div>
        @endforeach
    </div>
    @endif

    <form action="{{ route('admin.students.update', $student) }}" method="POST" class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-6">
        @csrf
        @method('PUT')

        <!-- Primary Assignment -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="field-label">Assigned Agent *</label>
                <select name="agent_id" required class="field-input">
                    @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" {{ old('agent_id', $student->agent_id) == $agent->id ? 'selected' : '' }}>
                        {{ $agent->name }} — {{ $agent->agency_name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label">Assigned University</label>
                <select name="university_id" class="field-input">
                    <option value="">-- No University Assigned Yet --</option>
                    @foreach($universities as $uni)
                    <option value="{{ $uni->id }}" {{ old('university_id', $student->university_id) == $uni->id ? 'selected' : '' }}>
                        {{ $uni->name }} ({{ $uni->university_code }})
                    </option>
                    @endforeach
                </select>
                <p class="text-[10px] text-slate-400 mt-1">Once assigned and status is "completed", student will be visible in the University portal.</p>
            </div>
        </div>

        <!-- Personal Details -->
        <div class="border-t border-slate-100 pt-5">
            <h3 class="font-bold text-slate-900 text-sm mb-4">Personal Information</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="field-label">First Name *</label><input name="first_name" value="{{ old('first_name', $student->first_name) }}" required class="field-input"></div>
                <div><label class="field-label">Last Name *</label><input name="last_name" value="{{ old('last_name', $student->last_name) }}" required class="field-input"></div>
                <div><label class="field-label">Email Address *</label><input type="email" name="email" value="{{ old('email', $student->email) }}" required class="field-input"></div>
                <div><label class="field-label">Phone Number</label><input name="phone" value="{{ old('phone', $student->phone) }}" class="field-input"></div>
                <div><label class="field-label">Passport Number</label><input name="passport_number" value="{{ old('passport_number', $student->passport_number) }}" class="field-input"></div>
                <div><label class="field-label">Date of Birth</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($student->date_of_birth)->format('Y-m-d')) }}" class="field-input"></div>
                <div><label class="field-label">Nationality</label><input name="nationality" value="{{ old('nationality', $student->nationality) }}" class="field-input"></div>
                <div>
                    <label class="field-label">Gender</label>
                    <select name="gender" class="field-input">
                        <option value="">Select Gender</option>
                        <option value="male" {{ old('gender', $student->gender) === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ old('gender', $student->gender) === 'female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ old('gender', $student->gender) === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Language Qualification & Degree Program Details -->
        <div class="border-t border-slate-100 pt-5">
            <h3 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
                <i class="fa-solid fa-language text-[#1a2f5e]"></i>
                <span>Language Proficiency &amp; Degree Program (Admin Managed)</span>
            </h3>
            @php
                $rawKoreanVal = trim((string) old('korean_language_level', $student->korean_language_level ?? ''));
                $rawEnglishVal = trim((string) old('english_language_level', $student->english_language_level ?? ''));

                // Fallback if an English cert was saved in korean_language_level before migration ran
                $englishOptions = ['IELTS', 'CEFR', 'TOEFL'];
                if ($rawEnglishVal === '' && in_array($rawKoreanVal, $englishOptions, true)) {
                    $rawEnglishVal = $rawKoreanVal;
                }

                $koreanOptions = ['TOPIK', 'KIIP'];
                $selectedCert = '';
                $selectedSubLevel = '';
                if (str_starts_with($rawKoreanVal, 'TOPIK')) {
                    $selectedCert = 'TOPIK';
                    if (preg_match('/Level\s*([1-6])/i', $rawKoreanVal, $m)) {
                        $selectedSubLevel = 'Level ' . $m[1];
                    }
                } elseif (str_starts_with($rawKoreanVal, 'KIIP')) {
                    $selectedCert = 'KIIP';
                    if (preg_match('/Level\s*([1-5])/i', $rawKoreanVal, $m)) {
                        $selectedSubLevel = 'Level ' . $m[1];
                    }
                }

                $selectedProgram = old('degree_program', $student->degree_program);
                $programOptions = ['Bachelor', 'Master', 'PhD', 'Language Course'];
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="field-label">English Language Level</label>
                    <select name="english_language_level" class="field-input">
                        <option value="">-- None / Not Specified --</option>
                        @foreach($englishOptions as $engOpt)
                        <option value="{{ $engOpt }}" {{ $rawEnglishVal === $engOpt ? 'selected' : '' }}>{{ $engOpt }}</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Optional: IELTS, CEFR, or TOEFL.</p>
                </div>

                <div class="space-y-2.5">
                    <div>
                        <label class="field-label">Korean Language Level</label>
                        <input type="hidden" name="korean_language_level" id="koreanLanguageLevelInput" value="{{ in_array($rawKoreanVal, $englishOptions, true) ? '' : $rawKoreanVal }}">
                        <select id="languageCertSelect" class="field-input" onchange="handleLanguageCertChange()">
                            <option value="">-- None / Not Specified --</option>
                            @foreach($koreanOptions as $korOpt)
                            <option value="{{ $korOpt }}" {{ $selectedCert === $korOpt ? 'selected' : '' }}>{{ $korOpt }}</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">Optional: TOPIK (1–6) or KIIP (1–5).</p>
                    </div>

                    <div id="languageSubLevelWrapper" class="{{ in_array($selectedCert, ['TOPIK', 'KIIP'], true) ? '' : 'hidden' }}">
                        <label id="languageSubLevelLabel" class="field-label">
                            {{ $selectedCert === 'KIIP' ? 'KIIP Level (1–5)' : 'TOPIK Level (1–6)' }}
                        </label>
                        <select id="languageSubLevelSelect" class="field-input" data-initial="{{ $selectedSubLevel }}" onchange="syncKoreanLanguageValue()">
                            <option value="">-- Select Level --</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="field-label">Degree Program</label>
                    <select name="degree_program" class="field-input">
                        <option value="">-- Select Degree Program --</option>
                        @foreach($programOptions as $progOpt)
                        <option value="{{ $progOpt }}" {{ $selectedProgram === $progOpt ? 'selected' : '' }}>{{ $progOpt }}</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Select program: Bachelor, Master, PhD, or Language Course.</p>
                </div>
            </div>
        </div>

        <!-- Korean Address -->
        <div class="border-t border-slate-100 pt-5">
            <h3 class="font-bold text-slate-900 text-sm mb-4">Korean Address Details</h3>
            <div class="space-y-4">
                <div>
                    <label class="field-label">Full Address</label>
                    <textarea name="korean_address" rows="2" placeholder="Street, Building, Floor..." class="field-input">{{ old('korean_address', $student->korean_address) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="field-label">City</label>
                        <input name="korean_city" value="{{ old('korean_city', $student->korean_city) }}" placeholder="e.g. Seoul" class="field-input">
                    </div>
                    <div>
                        <label class="field-label">Postal Code</label>
                        <input name="korean_postal_code" value="{{ old('korean_postal_code', $student->korean_postal_code) }}" placeholder="e.g. 03088" class="field-input">
                    </div>
                    <div>
                        <label class="field-label">Korean Contact Number</label>
                        <input name="korean_contact_number" value="{{ old('korean_contact_number', $student->korean_contact_number) }}" placeholder="e.g. 010-1234-5678" class="field-input">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <a href="{{ route('admin.students.show', $student) }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">Cancel</a>
            <button type="submit" class="px-6 py-2.5 bg-[#1a2f5e] hover:bg-[#132347] text-white rounded-xl text-xs font-bold shadow-md shadow-[#1a2f5e]/20 transition flex items-center gap-2">
                <i class="fa-solid fa-save"></i>
                <span>Save All Changes</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    .field-label { display:block; font-size:.7rem; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:.05em; margin-bottom:.35rem }
    .field-input { width:100%; padding:.625rem 1rem; background:#f8fafc; border:1px solid #e2e8f0; border-radius:.75rem; font-size:.8125rem; color:#0f172a; transition:all .15s ease }
    .field-input:focus { background:#ffffff; outline:none; border-color:#1a2f5e; box-shadow:0 0 0 3px rgba(26,47,94,.1) }
</style>
@endpush

@push('scripts')
<script>
    const languageLevelConfig = {
        TOPIK: { label: 'TOPIK Level (1–6)', max: 6 },
        KIIP:  { label: 'KIIP Level (1–5)',  max: 5 },
    };

    function populateSubLevels(cert, preserveValue = '') {
        const wrapper = document.getElementById('languageSubLevelWrapper');
        const label = document.getElementById('languageSubLevelLabel');
        const select = document.getElementById('languageSubLevelSelect');
        if (!wrapper || !label || !select) return;

        const cfg = languageLevelConfig[cert];
        if (!cfg) {
            wrapper.classList.add('hidden');
            select.innerHTML = '<option value="">-- Select Level --</option>';
            return;
        }

        label.textContent = cfg.label;
        select.innerHTML = `<option value="">-- Select ${cert} Level --</option>`;
        for (let i = 1; i <= cfg.max; i++) {
            const val = `Level ${i}`;
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = val;
            if (preserveValue === val) opt.selected = true;
            select.appendChild(opt);
        }
        wrapper.classList.remove('hidden');
    }

    function syncKoreanLanguageValue() {
        const certSelect = document.getElementById('languageCertSelect');
        const subSelect = document.getElementById('languageSubLevelSelect');
        const hiddenInput = document.getElementById('koreanLanguageLevelInput');
        if (!certSelect || !hiddenInput) return;

        const cert = certSelect.value;
        if (!cert) {
            hiddenInput.value = '';
            return;
        }

        if (languageLevelConfig[cert] && subSelect && subSelect.value) {
            hiddenInput.value = `${cert} ${subSelect.value}`;
        } else {
            hiddenInput.value = cert;
        }
    }

    function handleLanguageCertChange() {
        const certSelect = document.getElementById('languageCertSelect');
        const cert = certSelect ? certSelect.value : '';
        populateSubLevels(cert, '');
        syncKoreanLanguageValue();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const certSelect = document.getElementById('languageCertSelect');
        const subSelect = document.getElementById('languageSubLevelSelect');
        if (certSelect && subSelect) {
            populateSubLevels(certSelect.value, subSelect.dataset.initial || '');
            syncKoreanLanguageValue();
        }
    });
</script>
@endpush
