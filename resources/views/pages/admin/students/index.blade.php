@extends('layouts.admin')

@section('title', $pageTitle ?? 'Students Directory')

@section('content')
<div x-data="{ importModalOpen: {{ $errors->has('import_file') ? 'true' : 'false' }} }" class="space-y-6">

    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-user-graduate text-primary"></i>
                <span>{{ $pageTitle ?? 'Students Directory' }}</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ $pageSubtitle ?? 'Manage registered students and university assignments' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.students.import-template') }}"
               class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-2 border border-slate-200">
                <i class="fa-solid fa-file-arrow-down text-emerald-600"></i> Sample Excel
            </a>
            <button type="button" @click="importModalOpen = true"
                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-2 shadow-sm cursor-pointer">
                <i class="fa-solid fa-file-excel"></i> Import Excel / CSV
            </button>
            <a href="{{ route('admin.students.create') }}" class="px-4 py-2.5 bg-primary text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition-colors inline-flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i> Add Student
            </a>
        </div>
    </div>

    @if(session('import_summary'))
    @php $sum = session('import_summary'); @endphp
    <div class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs font-extrabold text-slate-800">
                <i class="fa-solid fa-file-import text-emerald-600"></i>
                <span>Bulk Import Summary</span>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $sum['created'] }} Added</span>
                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200">{{ $sum['updated'] }} Updated</span>
                @if($sum['skipped'] > 0)
                <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200">{{ $sum['skipped'] }} Skipped</span>
                @endif
            </div>
        </div>
        @if(!empty($sum['errors']))
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1 max-h-40 overflow-y-auto">
            @foreach($sum['errors'] as $errLine)
            <div>• {{ $errLine }}</div>
            @endforeach
        </div>
        @endif
    </div>
    @endif

    <!-- Filters -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form action="{{ route('admin.students.index') }}" method="GET" class="flex flex-col md:flex-row gap-3">
            @if(request('scope'))
            <input type="hidden" name="scope" value="{{ request('scope') }}">
            @endif
            <div class="flex-1 relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3.5 text-slate-400 text-sm"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                    class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-gold transition-colors"
                    placeholder="Search student name, email, passport, university...">
            </div>

            <div class="w-full md:w-48">
                <select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-gold transition-colors">
                    <option value="">All Statuses</option>
                    <option value="submitted" {{ request('status') === 'submitted' ? 'selected' : '' }}>Submitted</option>
                    <option value="under_review" {{ request('status') === 'under_review' ? 'selected' : '' }}>Under Review</option>
                    <option value="university_assigned" {{ request('status') === 'university_assigned' ? 'selected' : '' }}>University Assigned</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>

            <button type="submit" class="px-5 py-2.5 bg-primary text-white font-bold rounded-xl text-sm hover:bg-slate-800 transition-colors">
                Filter
            </button>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- Bulk Selection Toolbar -->
        <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200/80 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span class="font-bold text-slate-700">
                    Showing {{ $students->firstItem() ?? 0 }}&ndash;{{ $students->lastItem() ?? 0 }} of {{ $students->total() }} student(s)
                </span>
                <span id="selectedStudentsBadge"
                      class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px]">
                    <i class="fa-solid fa-check-double text-[10px]"></i>
                    <span id="selectedStudentsCount">0</span> selected
                </span>
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                        id="clearStudentSelectionBtn"
                        class="hidden px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                    Unselect
                </button>
                <button type="button"
                        id="bulkDeleteStudentsBtn"
                        disabled
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-400 cursor-not-allowed">
                    <i class="fa-solid fa-trash-can"></i>
                    <span id="bulkDeleteStudentsLabel">Delete Selected</span>
                </button>
            </div>
        </div>

        <form id="bulkDeleteStudentsForm" action="{{ route('admin.students.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <div id="bulkDeleteStudentsContainer"></div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="py-4 px-4 w-11 text-center">
                            <input type="checkbox"
                                   id="selectAllStudentsCheckbox"
                                   title="Select all on this page"
                                   class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/30 cursor-pointer">
                        </th>
                        <th class="py-4 px-3 w-14 whitespace-nowrap">SN</th>
                        <th class="py-4 px-5">Student Info</th>
                        <th class="py-4 px-5">Agency Partner</th>
                        <th class="py-4 px-5">Assigned University</th>
                        <th class="py-4 px-5">Status</th>
                        <th class="py-4 px-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $student)
                    <tr class="student-row hover:bg-slate-50/60 transition-colors">
                        <td class="py-4 px-4 text-center">
                            <input type="checkbox"
                                   value="{{ $student->id }}"
                                   aria-label="Select {{ $student->full_name }}"
                                   class="student-table-checkbox w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary/30 cursor-pointer">
                        </td>
                        <td class="py-4 px-3 text-xs font-bold text-slate-500 tabular-nums whitespace-nowrap">
                            {{ ($students->firstItem() ?? 0) + $loop->index }}
                        </td>
                        <td class="py-4 px-5">
                            <div class="font-extrabold text-slate-900 text-base">{{ $student->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ $student->email }}</div>
                            @if($student->passport_number)<div class="text-[11px] font-mono text-slate-400">PP: {{ $student->passport_number }}</div>@endif
                        </td>

                        <td class="py-4 px-5">
                            <div class="font-bold text-slate-900 text-xs">{{ $student->agent?->agency_name ?? 'N/A' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $student->agent?->name }}</div>
                        </td>

                        <td class="py-4 px-5">
                            @if($student->university_name)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-100">
                                <i class="fa-solid fa-building-columns"></i>
                                {{ $student->university_name }}
                            </span>
                            @else
                            <span class="text-xs text-amber-600 font-bold italic"><i class="fa-solid fa-circle-exclamation mr-1"></i>Unassigned</span>
                            @endif
                        </td>

                        <td class="py-4 px-5">
                            <span class="px-3 py-1 rounded-full text-xs font-bold 
                                @if($student->status === 'completed') bg-emerald-100 text-emerald-800
                                @elseif($student->status === 'under_review') bg-amber-100 text-amber-800
                                @else bg-blue-100 text-blue-800 @endif">
                                {{ ucfirst(str_replace('_', ' ', $student->status)) }}
                            </span>
                        </td>

                        <td class="py-4 px-5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.students.edit', [$student, 'scope' => request('scope')]) }}" class="px-3.5 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold hover:bg-slate-200 transition-colors inline-flex items-center gap-1">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    <span>Edit</span>
                                </a>
                                <a href="{{ route('admin.students.show', [$student, 'scope' => request('scope')]) }}" class="px-3.5 py-1.5 bg-primary text-white rounded-lg text-xs font-bold hover:bg-slate-800 transition-colors inline-flex items-center gap-1">
                                    <i class="fa-solid fa-sliders"></i>
                                    <span>Manage & Assign</span>
                                </a>
                                <form action="{{ route('admin.students.destroy', $student) }}"
                                      method="POST"
                                      class="inline"
                                      data-confirm-title="Delete Student?"
                                      data-confirm="Delete {{ addslashes($student->full_name) }} and all uploaded documents? This cannot be undone."
                                      data-confirm-btn="Yes, Delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            title="Delete Student"
                                            class="p-2 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white border border-rose-200/70 transition-colors inline-flex items-center justify-center cursor-pointer">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-user-slash text-3xl text-slate-300 mb-2 block"></i>
                            <p class="font-semibold text-slate-600">No {{ request('scope') === 'agent' ? 'agent' : 'registered' }} students found.</p>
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

    <!-- Bulk Import Modal (Admin Only) -->
    <div x-show="importModalOpen" x-cloak
         class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="importModalOpen = false"
             class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
            <div class="bg-[#1a2f5e] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-file-excel text-emerald-400 text-lg"></i>
                    <div>
                        <h3 class="font-extrabold text-sm">Bulk Import Students (Excel / CSV)</h3>
                        <p class="text-[11px] text-white/70">Existing students update automatically; new students are added.</p>
                    </div>
                </div>
                <button type="button" @click="importModalOpen = false" class="text-white/75 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('admin.students.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf

                <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200/80 text-xs text-blue-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="font-bold">Simple Sample Excel Template</div>
                        <div class="text-[11px] text-blue-700 mt-0.5">Fill only student details in Excel — select Agent, University, and Status below.</div>
                    </div>
                    <a href="{{ route('admin.students.import-template') }}"
                       class="px-3 py-1.5 bg-white hover:bg-blue-100 text-blue-800 border border-blue-300 rounded-lg text-[11px] font-bold whitespace-nowrap inline-flex items-center gap-1.5 self-start sm:self-auto">
                        <i class="fa-solid fa-download"></i> Download Sample
                    </a>
                </div>

                @if($errors->has('import_file'))
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-semibold">
                    {{ $errors->first('import_file') }}
                </div>
                @endif

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Select Spreadsheet (.xlsx, .xls, .csv) *
                    </label>
                    <input type="file" name="import_file" accept=".xlsx,.xls,.csv" required
                           class="w-full text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-xl p-2.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#1a2f5e] file:text-white hover:file:bg-[#132347]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                            Select Agent
                        </label>
                        <select name="default_agent_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                            <option value="">-- Keep Existing (Select for new) --</option>
                            @foreach($agents as $ag)
                            <option value="{{ $ag->id }}">{{ $ag->name }} ({{ $ag->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                            Select Status
                        </label>
                        <select name="default_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                            <option value="">-- Keep Existing (New = Submitted) --</option>
                            <option value="submitted">Submitted</option>
                            <option value="under_review">Under Review</option>
                            <option value="university_assigned">University Assigned</option>
                            <option value="offer_letter">Offer Letter</option>
                            <option value="visa">Visa Phase</option>
                            <option value="completed">Completed / Enrolled</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                        Select University
                    </label>
                    <select name="default_university_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium">
                        <option value="">-- Keep Existing / None --</option>
                        @foreach($universities as $uni)
                        <option value="{{ $uni->id }}">{{ $uni->name }} ({{ $uni->university_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="importModalOpen = false"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-upload"></i>
                        <span>Upload &amp; Import Students</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('selectAllStudentsCheckbox');
    const checkboxes = Array.from(document.querySelectorAll('.student-table-checkbox'));
    const badge = document.getElementById('selectedStudentsBadge');
    const countSpan = document.getElementById('selectedStudentsCount');
    const clearBtn = document.getElementById('clearStudentSelectionBtn');
    const bulkBtn = document.getElementById('bulkDeleteStudentsBtn');
    const bulkLabel = document.getElementById('bulkDeleteStudentsLabel');
    const bulkForm = document.getElementById('bulkDeleteStudentsForm');
    const bulkContainer = document.getElementById('bulkDeleteStudentsContainer');

    if (selectAll && checkboxes.length === 0) {
        selectAll.disabled = true;
        selectAll.classList.add('opacity-40', 'cursor-not-allowed');
    }

    function updateState() {
        const checked = checkboxes.filter(cb => cb.checked);
        const count = checked.length;

        checkboxes.forEach(cb => {
            const row = cb.closest('.student-row');
            if (row) row.classList.toggle('bg-rose-50/40', cb.checked);
        });

        if (selectAll && checkboxes.length > 0) {
            selectAll.checked = (count === checkboxes.length);
            selectAll.indeterminate = (count > 0 && count < checkboxes.length);
        }

        if (countSpan) countSpan.textContent = count;
        if (badge) badge.classList.toggle('hidden', count === 0);
        if (clearBtn) clearBtn.classList.toggle('hidden', count === 0);

        if (bulkBtn) {
            if (count > 0) {
                bulkBtn.disabled = false;
                bulkBtn.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-rose-600 hover:bg-rose-700 text-white shadow-sm cursor-pointer';
                if (bulkLabel) bulkLabel.textContent = `Delete Selected (${count})`;
            } else {
                bulkBtn.disabled = true;
                bulkBtn.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-400 cursor-not-allowed';
                if (bulkLabel) bulkLabel.textContent = 'Delete Selected';
            }
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateState();
        });
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateState));

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            checkboxes.forEach(cb => cb.checked = false);
            updateState();
        });
    }

    if (bulkBtn && bulkForm) {
        bulkBtn.addEventListener('click', function () {
            const checked = checkboxes.filter(cb => cb.checked);
            if (checked.length === 0) return;

            window.adminConfirm({
                title: `Delete ${checked.length} student(s)?`,
                text: `Are you sure you want to permanently delete ${checked.length} selected student(s) and their uploaded documents?`,
                icon: 'warning',
                confirmText: 'Yes, Delete',
                confirmColor: '#e11d48',
            }, function () {
                bulkContainer.innerHTML = '';
                checked.forEach(cb => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    bulkContainer.appendChild(input);
                });
                bulkForm.submit();
            });
        });
    }

    updateState();
});
</script>
@endpush
@endsection
