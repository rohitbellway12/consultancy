@extends('layouts.admin')

@section('title', 'University Export Logs & Reasons')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-file-shield text-[#1a2f5e]"></i>
                <span>University Export Reasons &amp; Audit Logs</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Track every Excel &amp; PDF download performed by partner universities along with their submitted reason</p>
        </div>

        <a href="{{ route('admin.universities.index') }}"
           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition flex items-center gap-2 border border-slate-200/80 self-start sm:self-auto">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Universities</span>
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#1a2f5e] flex items-center justify-center text-lg">
                <i class="fa-solid fa-download"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900">{{ $stats['total'] }}</div>
                <div class="text-xs font-semibold text-slate-500">Total Exports</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-file-excel"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900">{{ $stats['excel'] }}</div>
                <div class="text-xs font-semibold text-slate-500">Excel Downloads</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-file-pdf"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900">{{ $stats['pdf'] }}</div>
                <div class="text-xs font-semibold text-slate-500">PDF Downloads</div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900">{{ $stats['today'] }}</div>
                <div class="text-xs font-semibold text-slate-500">Today's Exports</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form action="{{ route('admin.universities.export-logs') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search reason, university name, code, or student..."
                       class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
            </div>

            <select name="university_id" class="py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none">
                <option value="">All Universities</option>
                @foreach($universities as $uniOption)
                <option value="{{ $uniOption->id }}" {{ (string) request('university_id') === (string) $uniOption->id ? 'selected' : '' }}>
                    {{ $uniOption->name }} ({{ $uniOption->university_code }})
                </option>
                @endforeach
            </select>

            <select name="export_type" class="py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none">
                <option value="">All Formats</option>
                <option value="excel" {{ request('export_type') === 'excel' ? 'selected' : '' }}>Excel (.xlsx)</option>
                <option value="pdf" {{ request('export_type') === 'pdf' ? 'selected' : '' }}>PDF Roster</option>
                <option value="student_pdf" {{ request('export_type') === 'student_pdf' ? 'selected' : '' }}>Student PDF Dossier</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-[#1a2f5e] hover:bg-[#132347] text-white font-bold rounded-xl text-xs transition cursor-pointer">
                Filter
            </button>

            @if(request()->anyFilled(['search', 'university_id', 'export_type']))
            <a href="{{ route('admin.universities.export-logs') }}" class="px-3 py-2 text-rose-600 hover:text-rose-800 text-xs font-semibold">
                Clear
            </a>
            @endif
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- Bulk Action Toolbar -->
        <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200/80 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span class="font-bold text-slate-700">
                    Showing {{ $logs->firstItem() ?? 0 }}&ndash;{{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} log(s)
                </span>
                <span id="selectedLogsBadge"
                      class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px]">
                    <i class="fa-solid fa-check-double text-[10px]"></i>
                    <span id="selectedLogsCount">0</span> selected
                </span>
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                        id="clearSelectionBtn"
                        class="hidden px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                    Unselect
                </button>
                <button type="button"
                        id="bulkDeleteLogsBtn"
                        disabled
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-400 cursor-not-allowed">
                    <i class="fa-solid fa-trash-can"></i>
                    <span id="bulkDeleteBtnLabel">Delete Selected</span>
                </button>
            </div>
        </div>

        <form id="bulkDeleteLogsForm" action="{{ route('admin.universities.export-logs.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <div id="bulkDeleteIdsContainer"></div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase tracking-wider font-bold text-[10px] border-b border-slate-200/80">
                    <tr>
                        <th class="py-3.5 px-4 w-11">
                            <input type="checkbox"
                                   id="selectAllLogs"
                                   title="Select all on this page"
                                   class="w-4 h-4 rounded border-slate-300 text-[#1a2f5e] focus:ring-[#1a2f5e]/30 cursor-pointer">
                        </th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Date &amp; Time</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">University</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">Format</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">Records &amp; Scope</th>
                        <th class="py-3.5 px-4">Download Reason</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">IP Address</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($logs as $log)
                    <tr class="log-row hover:bg-slate-50/70 transition align-top">
                        <td class="py-3.5 px-4">
                            <input type="checkbox"
                                   class="export-log-checkbox w-4 h-4 rounded border-slate-300 text-[#1a2f5e] focus:ring-[#1a2f5e]/30 cursor-pointer"
                                   value="{{ $log->id }}"
                                   aria-label="Select export log #{{ $log->id }}">
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="font-bold text-slate-900">{{ $log->created_at->format('d M Y') }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $log->created_at->format('h:i A') }}</div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($log->university)
                            <div class="font-extrabold text-slate-900">{{ $log->university->name }}</div>
                            <div class="text-[10px] font-mono text-blue-700 font-bold mt-0.5">{{ $log->university->university_code }}</div>
                            @else
                            <span class="text-slate-400 italic">Deleted University</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            @if($log->export_type === 'excel')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-file-excel"></i>
                                <span>Excel (.xlsx)</span>
                            </span>
                            @elseif($log->export_type === 'student_pdf')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                <i class="fa-solid fa-id-card"></i>
                                <span>Student PDF</span>
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>PDF Roster</span>
                            </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3">
                            <div class="font-bold text-slate-900 whitespace-nowrap">{{ $log->student_count }} student(s)</div>
                            @if($log->filters_summary)
                            <div class="text-[11px] text-slate-500 mt-0.5 max-w-[220px] leading-snug">
                                {{ $log->filters_summary }}
                            </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="p-2.5 rounded-xl bg-amber-50/70 border border-amber-200/70 text-slate-800 font-semibold text-xs leading-relaxed min-w-[220px] max-w-md">
                                "{{ $log->reason }}"
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                            {{ $log->ip_address ?: 'N/A' }}
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <form action="{{ route('admin.universities.export-logs.destroy', $log) }}"
                                  method="POST"
                                  class="inline delete-single-log-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        title="Delete this log"
                                        class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white border border-rose-200/80 inline-flex items-center justify-center transition cursor-pointer">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-file-shield text-4xl mb-2 text-slate-300 block"></i>
                            <div class="font-bold text-slate-600 text-sm">No university export logs recorded yet.</div>
                            <div class="text-xs text-slate-400 mt-1">Whenever a university downloads Excel or PDF student lists, their submitted reason appears here.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
        <div class="p-4 border-t border-slate-200/80">
            {{ $logs->links() }}
        </div>
        @endif
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAllCheckbox = document.getElementById('selectAllLogs');
    const rowCheckboxes = Array.from(document.querySelectorAll('.export-log-checkbox'));
    const bulkDeleteBtn = document.getElementById('bulkDeleteLogsBtn');
    const bulkDeleteBtnLabel = document.getElementById('bulkDeleteBtnLabel');
    const clearSelectionBtn = document.getElementById('clearSelectionBtn');
    const selectedLogsBadge = document.getElementById('selectedLogsBadge');
    const selectedLogsCount = document.getElementById('selectedLogsCount');
    const bulkDeleteForm = document.getElementById('bulkDeleteLogsForm');
    const bulkDeleteIdsContainer = document.getElementById('bulkDeleteIdsContainer');

    if (selectAllCheckbox && rowCheckboxes.length === 0) {
        selectAllCheckbox.disabled = true;
        selectAllCheckbox.classList.add('opacity-40', 'cursor-not-allowed');
    }

    function updateSelectionState() {
        const checked = rowCheckboxes.filter(cb => cb.checked);
        const count = checked.length;

        rowCheckboxes.forEach(cb => {
            const row = cb.closest('.log-row');
            if (row) {
                row.classList.toggle('bg-rose-50/40', cb.checked);
            }
        });

        if (selectAllCheckbox && rowCheckboxes.length > 0) {
            selectAllCheckbox.checked = count === rowCheckboxes.length;
            selectAllCheckbox.indeterminate = count > 0 && count < rowCheckboxes.length;
        }

        if (selectedLogsCount) selectedLogsCount.textContent = count;
        if (selectedLogsBadge) selectedLogsBadge.classList.toggle('hidden', count === 0);
        if (clearSelectionBtn) clearSelectionBtn.classList.toggle('hidden', count === 0);

        if (bulkDeleteBtn) {
            if (count > 0) {
                bulkDeleteBtn.disabled = false;
                bulkDeleteBtn.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-rose-600 hover:bg-rose-700 text-white shadow-sm cursor-pointer';
                bulkDeleteBtnLabel.textContent = `Delete Selected (${count})`;
            } else {
                bulkDeleteBtn.disabled = true;
                bulkDeleteBtn.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-400 cursor-not-allowed';
                bulkDeleteBtnLabel.textContent = 'Delete Selected';
            }
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            rowCheckboxes.forEach(cb => {
                cb.checked = selectAllCheckbox.checked;
            });
            updateSelectionState();
        });
    }

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateSelectionState);
    });

    if (clearSelectionBtn) {
        clearSelectionBtn.addEventListener('click', function () {
            rowCheckboxes.forEach(cb => {
                cb.checked = false;
            });
            updateSelectionState();
        });
    }

    function confirmDelete(title, text, onConfirm) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    onConfirm();
                }
            });
        } else if (window.confirm(text)) {
            onConfirm();
        }
    }

    if (bulkDeleteBtn && bulkDeleteForm) {
        bulkDeleteBtn.addEventListener('click', function () {
            const checked = rowCheckboxes.filter(cb => cb.checked);
            if (checked.length === 0) return;

            confirmDelete(
                `Delete ${checked.length} export log(s)?`,
                `Are you sure you want to permanently delete ${checked.length} selected export log(s)? This action cannot be undone.`,
                function () {
                    bulkDeleteIdsContainer.innerHTML = '';
                    checked.forEach(cb => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'ids[]';
                        input.value = cb.value;
                        bulkDeleteIdsContainer.appendChild(input);
                    });
                    bulkDeleteForm.submit();
                }
            );
        });
    }

    document.querySelectorAll('.delete-single-log-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            confirmDelete(
                'Delete this export log?',
                'This export audit log will be permanently removed.',
                function () {
                    form.submit();
                }
            );
        });
    });

    updateSelectionState();
});
</script>
@endpush
@endsection
