@extends('layouts.admin')

@section('title', 'Universities Management')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-graduation-cap text-[#1a2f5e]"></i>
                <span>Partner Universities Directory</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Register, manage institutional partner credentials, and assign students to universities</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.universities.export-logs') }}"
               class="px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-900 font-bold rounded-xl text-xs transition-all flex items-center gap-2 border border-amber-200/80">
                <i class="fa-solid fa-file-shield text-amber-600"></i>
                <span>Export Reasons ({{ $totalExportLogs }})</span>
            </a>

            <button type="button" onclick="openHistoryModal()"
                    class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition-all flex items-center gap-2 cursor-pointer border border-slate-200/80">
                <i class="fa-solid fa-clock-rotate-left text-slate-500"></i>
                <span>Sent Alerts ({{ $sentNotifications->count() }})</span>
            </button>

            <button type="button" onclick="openNotifyFromToolbar()"
                    id="toolbarNotifyBtn"
                    class="px-4 py-2.5 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-purple-700/20 flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-bullhorn"></i>
                <span id="toolbarNotifyLabel">Send Notification (All / Selected)</span>
            </button>

            <button onclick="openRegisterModal()" class="px-5 py-2.5 bg-[#1a2f5e] hover:bg-[#132347] text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-[#1a2f5e]/20 flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Register New University</span>
            </button>
        </div>
    </div>

    <!-- Stats Bar -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#1a2f5e] flex items-center justify-center text-xl font-black">
                <i class="fa-solid fa-building-columns"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900">{{ $totalUniversities }}</div>
                <div class="text-xs font-semibold text-slate-500">Total Registered Universities</div>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl font-black">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900">{{ $activeUniversities }}</div>
                <div class="text-xs font-semibold text-slate-500">Active Institutional Portals</div>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row gap-3 items-center justify-between">
        <form action="{{ route('admin.universities.index') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            <div class="relative flex-1 md:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search by name, code or email..."
                       class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
            </div>

            <select name="status" class="py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition">
                Filter
            </button>
            @if(request()->anyFilled(['search', 'status']))
            <a href="{{ route('admin.universities.index') }}" class="px-3 py-2 text-rose-600 hover:text-rose-800 text-xs font-semibold">
                Clear
            </a>
            @endif
        </form>
    </div>

    <!-- Universities Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- Bulk Selection Toolbar -->
        <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200/80 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span class="font-bold text-slate-700">
                    Showing {{ $universities->firstItem() ?? 0 }}&ndash;{{ $universities->lastItem() ?? 0 }} of {{ $universities->total() }} university(ies)
                </span>
                <span id="selectedUnisBadge"
                      class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 border border-purple-200 font-bold text-[11px]">
                    <i class="fa-solid fa-check-double text-[10px]"></i>
                    <span id="selectedUnisCount">0</span> selected
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        id="clearUniSelectionBtn"
                        onclick="clearUniSelection()"
                        class="hidden px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                    Unselect
                </button>
                <button type="button"
                        id="bulkDeleteUnisBtn"
                        onclick="confirmBulkDeleteUnis()"
                        disabled
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-400 cursor-not-allowed">
                    <i class="fa-solid fa-trash-can"></i>
                    <span id="bulkDeleteUnisLabel">Delete Selected</span>
                </button>
            </div>
        </div>

        <form id="bulkDeleteUnisForm" action="{{ route('admin.universities.bulk-delete') }}" method="POST" class="hidden">
            @csrf
            <div id="bulkDeleteUnisContainer"></div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3.5 px-4 w-10 text-center">
                            <input type="checkbox" id="selectAllUnisCheckbox" onchange="toggleSelectAllUnis(this)"
                                   class="w-4 h-4 rounded text-purple-700 focus:ring-purple-600 border-slate-300 cursor-pointer"
                                   title="Select All Universities">
                        </th>
                        <th class="py-3.5 px-4">University Details</th>
                        <th class="py-3.5 px-4">Codes</th>
                        <th class="py-3.5 px-4">Contact Info</th>
                        <th class="py-3.5 px-4 text-center">Completed Students</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @forelse($universities as $uni)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3.5 px-4 text-center">
                            <input type="checkbox" value="{{ $uni->id }}" onchange="updateUniSelectionCount()"
                                   class="uni-table-checkbox w-4 h-4 rounded text-purple-700 focus:ring-purple-600 border-slate-300 cursor-pointer">
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-[#1a2f5e]/10 text-[#1a2f5e] flex items-center justify-center font-black text-xs">
                                    {{ substr($uni->name, 0, 2) }}
                                </span>
                                <div>
                                    <div>{{ $uni->name }}</div>
                                    <div class="text-[11px] text-slate-400 font-normal">{{ $uni->country }}</div>
                                    @if($uni->password_reset_requested_at)
                                    <div class="mt-1.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-50 text-amber-900 border border-amber-300 text-[10px] font-bold">
                                        <i class="fa-solid fa-key text-amber-600"></i>
                                        <span>Reset Requested ({{ $uni->password_reset_requested_at->diffForHumans() }})</span>
                                        @if($uni->password_reset_notes)
                                        <span class="text-amber-700 font-normal truncate max-w-[140px]" title="{{ $uni->password_reset_notes }}">— {{ $uni->password_reset_notes }}</span>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="space-y-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-800 font-mono text-[11px] font-bold border border-blue-200/60">
                                    {{ $uni->university_code }}
                                </span>
                                <div class="text-[10px] text-slate-400 font-mono">Unique: {{ $uni->unique_code }}</div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div><i class="fa-solid fa-envelope text-slate-400 mr-1 text-[10px]"></i>{{ $uni->email }}</div>
                            @if($uni->phone)
                            <div class="text-[11px] text-slate-500 mt-0.5"><i class="fa-solid fa-phone text-slate-400 mr-1 text-[10px]"></i>{{ $uni->phone }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="flex flex-col items-center gap-1">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-black {{ $uni->students_count > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $uni->students_count }} Assigned
                                </span>
                                @if(($uni->export_logs_count ?? 0) > 0)
                                <a href="{{ route('admin.universities.export-logs', ['university_id' => $uni->id]) }}"
                                   class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 hover:underline">
                                    <i class="fa-solid fa-file-shield text-amber-600"></i>
                                    {{ $uni->export_logs_count }} Export Log(s)
                                </a>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <form action="{{ route('admin.universities.toggle-status', $uni) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" title="Click to toggle status"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold cursor-pointer transition {{ $uni->status === 'active' ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-rose-100 text-rose-800 hover:bg-rose-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $uni->status === 'active' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    <span>{{ ucfirst($uni->status) }}</span>
                                </button>
                            </form>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" onclick="openNotifyModal({{ $uni->id }}, '{{ addslashes($uni->name) }}')"
                                        title="Send in-app alert"
                                        class="p-2 rounded-lg bg-purple-50 text-purple-700 hover:bg-purple-100 transition">
                                    <i class="fa-solid fa-bell"></i>
                                </button>
                                <button type="button" onclick="openEditModal({{ json_encode($uni) }})"
                                        title="Edit University"
                                        class="p-2 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('admin.universities.destroy', $uni) }}" method="POST" class="inline"
                                      data-confirm-title="Delete University?"
                                      data-confirm="Delete {{ addslashes($uni->name) }}? Any assigned students will remain in the directory with no university assigned."
                                      data-confirm-btn="Yes, Delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete University"
                                            class="p-2 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            <i class="fa-solid fa-building-columns text-4xl mb-2 text-slate-300"></i>
                            <div>No universities found. Click "Register New University" to add one.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($universities->hasPages())
        <div class="p-4 border-t border-slate-200/80">
            {{ $universities->links() }}
        </div>
        @endif
    </div>

</div>

<!-- Modal: Register University -->
<div id="registerModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 space-y-5 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-building-columns text-[#1a2f5e]"></i>
                <span>Register New University</span>
            </h3>
            <button onclick="closeRegisterModal()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="{{ route('admin.universities.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">University Name *</label>
                <input type="text" name="name" required placeholder="e.g. Korea University"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">University Code *</label>
                    <input type="text" name="university_code" required placeholder="e.g. KU-001"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs uppercase font-mono focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Unique Code *</label>
                    <input type="text" name="unique_code" required placeholder="e.g. REIAC-UNI-892"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Official Email *</label>
                    <input type="email" name="email" required placeholder="admin@korea.edu.kr"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Phone Number</label>
                    <input type="text" name="phone" placeholder="+82 2-1234-5678"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password * (min 6 chars)</label>
                    <input type="password" name="password" required placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Confirm Password *</label>
                    <input type="password" name="password_confirmation" required placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Country</label>
                    <input type="text" name="country" value="South Korea"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Initial Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none">
                        <option value="active">Active (Access Allowed)</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Campus Address</label>
                <textarea name="address" rows="2" placeholder="Seoul, South Korea..."
                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeRegisterModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 bg-[#1a2f5e] hover:bg-[#132347] text-white font-bold rounded-xl text-xs transition shadow-md shadow-[#1a2f5e]/20">
                    Register University
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit University -->
<div id="editModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 space-y-5 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-[#1a2f5e]"></i>
                <span>Edit University Details</span>
            </h3>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="editForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">University Name *</label>
                <input type="text" id="edit_name" name="name" required
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">University Code *</label>
                    <input type="text" id="edit_university_code" name="university_code" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs uppercase font-mono focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Unique Code *</label>
                    <input type="text" id="edit_unique_code" name="unique_code" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Official Email *</label>
                    <input type="email" id="edit_email" name="email" required
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Phone Number</label>
                    <input type="text" id="edit_phone" name="phone"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
            </div>

            <!-- Password Reset Request Notice (Visible if requested) -->
            <div id="edit_reset_request_alert" class="hidden p-3.5 bg-amber-50 border border-amber-300 rounded-xl text-xs text-amber-900 font-semibold space-y-1">
                <div class="flex items-center gap-2 font-bold text-amber-900">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                    <span>Password Reset Request Active</span>
                </div>
                <div id="edit_reset_request_notes" class="text-[11px] text-amber-800"></div>
                <p class="text-[10px] text-amber-700/80">Entering a new password below will reset the credentials and automatically resolve this request.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reset Password (leave blank to keep)</label>
                    <input type="password" name="password" placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Confirm New Password</label>
                    <input type="password" name="password_confirmation" placeholder="••••••••"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Country</label>
                    <input type="text" id="edit_country" name="country"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status</label>
                    <select id="edit_status" name="status" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Campus Address</label>
                <textarea id="edit_address" name="address" rows="2"
                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-[#1a2f5e]/20 focus:border-[#1a2f5e]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 bg-[#1a2f5e] hover:bg-[#132347] text-white font-bold rounded-xl text-xs transition shadow-md shadow-[#1a2f5e]/20">
                    Update University
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Send Notification to University (All, Multiple Selected, or Single) -->
<div id="notifyModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 space-y-4 max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-bell text-purple-600"></i>
                <span>Send Alert to <span id="notifyUniName" class="text-purple-700">All Partner Universities</span></span>
            </h3>
            <button onclick="closeNotifyModal()" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="notifyForm" action="{{ route('admin.universities.broadcast') }}" method="POST" enctype="multipart/form-data"
              onsubmit="if(document.getElementById('targetModeSelected').checked && document.querySelectorAll('.modal-uni-checkbox:checked').length === 0){ window.adminSwalAlert('Please select at least 1 university.', 'Select University'); return false; } return true;"
              class="space-y-4">
            @csrf

            <!-- Target Mode Selector -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-700">Recipient Audience *</label>
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:border-purple-300 transition">
                        <input type="radio" name="target_mode" value="all" id="targetModeAll" onchange="toggleTargetMode('all')" class="text-purple-700 focus:ring-purple-600">
                        <div>
                            <div class="font-bold text-slate-900">All Universities</div>
                            <div class="text-[10px] text-slate-500">Broadcast to everyone</div>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:border-purple-300 transition">
                        <input type="radio" name="target_mode" value="selected" id="targetModeSelected" onchange="toggleTargetMode('selected')" class="text-purple-700 focus:ring-purple-600">
                        <div>
                            <div class="font-bold text-slate-900">Select Universities</div>
                            <div class="text-[10px] text-slate-500"><span id="modalSelectedUniCount">0</span> selected</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Multi-Select University Checkboxes Box -->
            <div id="modalUniversityChecklistBox" class="hidden p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-bold text-slate-700">Choose 1 or Multiple Universities:</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="setModalCheckboxes(true)" class="font-bold text-purple-700 hover:underline cursor-pointer">Select All</button>
                        <span class="text-slate-300">|</span>
                        <button type="button" onclick="setModalCheckboxes(false)" class="font-bold text-slate-500 hover:underline cursor-pointer">Clear</button>
                    </div>
                </div>
                <div class="max-h-40 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 pr-1">
                    @foreach($universityOptions ?? [] as $opt)
                    <label class="flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-200/80 hover:border-purple-300 cursor-pointer text-xs">
                        <input type="checkbox" name="university_ids[]" value="{{ $opt->id }}" onchange="syncModalChecklistCount()"
                               class="modal-uni-checkbox w-4 h-4 rounded text-purple-700 focus:ring-purple-600 border-slate-300">
                        <span class="truncate font-semibold text-slate-800">{{ $opt->name }}</span>
                        <span class="ml-auto text-[10px] font-mono text-slate-400 shrink-0">{{ $opt->university_code }}</span>
                    </label>
                    @endforeach
                </div>
            </div>

            <!-- Quick Welcome Circular Fill Helper -->
            <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-amber-50/70 border border-amber-200/70 text-[11px]">
                <span class="text-amber-900 font-semibold">Need a quick official onboarding notice?</span>
                <button type="button" onclick="fillWelcomeCircular()"
                        class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold transition cursor-pointer">
                    ✨ Fill Welcome Notice
                </button>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Notification Title *</label>
                <input type="text" id="adminNotifTitle" name="title" required placeholder="e.g. Spring 2027 Student Applications Batch"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Message Body *</label>
                <textarea id="adminNotifMessage" name="message" rows="4" required placeholder="Type the message or instructions to display on the university dashboard..."
                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Attach File (Optional - PDF, DOCX, JPG, PNG)</label>
                <input type="file" name="attachment" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100 cursor-pointer">
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeNotifyModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-xl text-xs transition shadow-md shadow-purple-700/20 flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Send Notification</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Sent Notifications History & Cleanup -->
<div id="historyModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-100 space-y-4 max-h-[88vh] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 shrink-0">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-purple-600"></i>
                    <span>Sent University Notifications ({{ $sentNotifications->count() }})</span>
                </h3>
                <p class="text-[11px] text-slate-400">Manage or delete old circulars displayed on university dashboards.</p>
            </div>
            <div class="flex items-center gap-2">
                @if($sentNotifications->isNotEmpty())
                <form action="{{ route('admin.universities.notifications.clear-all') }}" method="POST"
                      data-confirm-title="Clear All Notifications?"
                      data-confirm="Delete ALL previous university notifications permanently?"
                      data-confirm-btn="Yes, Clear All">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[11px] font-bold transition cursor-pointer">
                        <i class="fa-solid fa-trash-can mr-1"></i> Clear All Old
                    </button>
                </form>
                @endif
                <button onclick="closeHistoryModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <div class="overflow-y-auto space-y-2.5 pr-1 flex-1">
            @forelse($sentNotifications as $sn)
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-3">
                <div class="space-y-1 min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ is_null($sn->university_id) ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                            {{ $sn->university?->name ?? 'All Universities (Broadcast)' }}
                        </span>
                        <span class="text-[10px] text-slate-400 font-medium">{{ $sn->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <div class="font-bold text-xs text-slate-900">{{ $sn->title }}</div>
                    <p class="text-[11px] text-slate-600 line-clamp-2">{{ $sn->message }}</p>
                </div>

                <form action="{{ route('admin.universities.notifications.destroy', $sn) }}" method="POST"
                      data-confirm-title="Delete Notification?"
                      data-confirm="This notification will be permanently removed."
                      data-confirm-btn="Yes, Delete"
                      class="shrink-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" title="Delete notification"
                            class="p-2 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition cursor-pointer">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </form>
            </div>
            @empty
            <div class="py-10 text-center text-slate-400 text-xs">
                <i class="fa-regular fa-bell-slash text-3xl mb-2 text-slate-300 block"></i>
                <span>No sent notifications found.</span>
            </div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openRegisterModal() {
        document.getElementById('registerModal').classList.remove('hidden');
    }
    function closeRegisterModal() {
        document.getElementById('registerModal').classList.add('hidden');
    }

    function openEditModal(uni) {
        document.getElementById('editForm').action = "{{ url('admin/universities') }}/" + uni.id;
        document.getElementById('edit_name').value = uni.name || '';
        document.getElementById('edit_university_code').value = uni.university_code || '';
        document.getElementById('edit_unique_code').value = uni.unique_code || '';
        document.getElementById('edit_email').value = uni.email || '';
        document.getElementById('edit_phone').value = uni.phone || '';
        document.getElementById('edit_country').value = uni.country || 'South Korea';
        document.getElementById('edit_status').value = uni.status || 'active';
        document.getElementById('edit_address').value = uni.address || '';

        const alertBox = document.getElementById('edit_reset_request_alert');
        const notesBox = document.getElementById('edit_reset_request_notes');
        if (uni.password_reset_requested_at) {
            alertBox.classList.remove('hidden');
            notesBox.innerText = 'Submitted: ' + uni.password_reset_requested_at + (uni.password_reset_notes ? ' | Note: "' + uni.password_reset_notes + '"' : '');
        } else {
            alertBox.classList.add('hidden');
            notesBox.innerText = '';
        }

        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    // Table Checkbox Management
    function toggleSelectAllUnis(master) {
        document.querySelectorAll('.uni-table-checkbox').forEach(cb => cb.checked = master.checked);
        updateUniSelectionCount();
    }

    function updateUniSelectionCount() {
        const checked = document.querySelectorAll('.uni-table-checkbox:checked');
        const all = document.querySelectorAll('.uni-table-checkbox');
        const count = checked.length;
        const label = document.getElementById('toolbarNotifyLabel');
        const master = document.getElementById('selectAllUnisCheckbox');
        const badge = document.getElementById('selectedUnisBadge');
        const countSpan = document.getElementById('selectedUnisCount');
        const clearBtn = document.getElementById('clearUniSelectionBtn');
        const bulkDeleteBtn = document.getElementById('bulkDeleteUnisBtn');
        const bulkDeleteLabel = document.getElementById('bulkDeleteUnisLabel');

        all.forEach(cb => {
            const row = cb.closest('tr');
            if (row) row.classList.toggle('bg-purple-50/30', cb.checked);
        });

        if (label) {
            label.innerText = count > 0
                ? 'Notify Selected (' + count + ')'
                : 'Send Notification (All / Selected)';
        }
        if (master && all.length > 0) {
            master.checked = (count === all.length);
            master.indeterminate = (count > 0 && count < all.length);
        }
        if (countSpan) countSpan.innerText = count;
        if (badge) badge.classList.toggle('hidden', count === 0);
        if (clearBtn) clearBtn.classList.toggle('hidden', count === 0);

        if (bulkDeleteBtn) {
            if (count > 0) {
                bulkDeleteBtn.disabled = false;
                bulkDeleteBtn.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-rose-600 hover:bg-rose-700 text-white shadow-sm cursor-pointer';
                if (bulkDeleteLabel) bulkDeleteLabel.innerText = 'Delete Selected (' + count + ')';
            } else {
                bulkDeleteBtn.disabled = true;
                bulkDeleteBtn.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-400 cursor-not-allowed';
                if (bulkDeleteLabel) bulkDeleteLabel.innerText = 'Delete Selected';
            }
        }
    }

    function clearUniSelection() {
        document.querySelectorAll('.uni-table-checkbox').forEach(cb => cb.checked = false);
        updateUniSelectionCount();
    }

    function confirmBulkDeleteUnis() {
        const checked = Array.from(document.querySelectorAll('.uni-table-checkbox:checked'));
        if (checked.length === 0) return;

        window.adminConfirm({
            title: `Delete ${checked.length} university(ies)?`,
            text: `Are you sure you want to delete ${checked.length} selected university(ies)? Any assigned students will stay in the directory as Unassigned.`,
            icon: 'warning',
            confirmText: 'Yes, Delete',
            confirmColor: '#e11d48',
        }, function () {
            const container = document.getElementById('bulkDeleteUnisContainer');
            const form = document.getElementById('bulkDeleteUnisForm');
            if (!container || !form) return;

            container.innerHTML = '';
            checked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
            form.submit();
        });
    }

    function openNotifyFromToolbar() {
        const checkedIds = Array.from(document.querySelectorAll('.uni-table-checkbox:checked')).map(cb => String(cb.value));
        if (checkedIds.length > 0) {
            openNotifyModal(checkedIds, checkedIds.length + ' Selected University(ies)');
        } else {
            openNotifyModal('all', 'All Partner Universities');
        }
    }

    function openNotifyModal(target, labelText) {
        const modalCheckboxes = document.querySelectorAll('.modal-uni-checkbox');
        modalCheckboxes.forEach(cb => cb.checked = false);

        if (Array.isArray(target)) {
            toggleTargetMode('selected');
            document.getElementById('targetModeSelected').checked = true;
            modalCheckboxes.forEach(cb => {
                if (target.includes(String(cb.value))) cb.checked = true;
            });
        } else if (target && target !== 'all') {
            toggleTargetMode('selected');
            document.getElementById('targetModeSelected').checked = true;
            modalCheckboxes.forEach(cb => {
                if (String(cb.value) === String(target)) cb.checked = true;
            });
        } else {
            toggleTargetMode('all');
            document.getElementById('targetModeAll').checked = true;
        }

        syncModalChecklistCount();
        if (labelText) {
            document.getElementById('notifyUniName').innerText = labelText;
        }
        document.getElementById('notifyModal').classList.remove('hidden');
    }

    function toggleTargetMode(mode) {
        const box = document.getElementById('modalUniversityChecklistBox');
        if (mode === 'selected') {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
            document.getElementById('notifyUniName').innerText = 'All Partner Universities';
        }
        syncModalChecklistCount();
    }

    function setModalCheckboxes(checked) {
        document.querySelectorAll('.modal-uni-checkbox').forEach(cb => cb.checked = checked);
        syncModalChecklistCount();
    }

    function syncModalChecklistCount() {
        const checked = document.querySelectorAll('.modal-uni-checkbox:checked');
        const countEl = document.getElementById('modalSelectedUniCount');
        if (countEl) countEl.innerText = checked.length;

        if (document.getElementById('targetModeSelected')?.checked) {
            document.getElementById('notifyUniName').innerText = checked.length + ' Selected University(ies)';
        }
    }

    function fillWelcomeCircular() {
        document.getElementById('adminNotifTitle').value = 'Welcome to the REIAC Global Institutional Admissions Portal';
        document.getElementById('adminNotifMessage').value = "Dear Institutional Admissions Team,\n\nWarm greetings from REIAC Global! We are delighted to welcome your university to the dedicated REIAC Global University Portal for the 2026–2027 academic intake.\n\nThrough this portal, your admissions desk can:\n• Review verified international candidate dossiers (100% pre-screened documents)\n• Track Korean language proficiency (TOPIK) & interview readiness\n• Dispatch official notices, guidelines, and documents directly to assigned candidates\n\nThank you for partnering with REIAC Global. Please reach out to our central coordination desk anytime for assistance.\n\nBest regards,\nREIAC Global Central Admissions Desk";
    }

    function closeNotifyModal() {
        document.getElementById('notifyModal').classList.add('hidden');
    }

    function openHistoryModal() {
        document.getElementById('historyModal').classList.remove('hidden');
    }
    function closeHistoryModal() {
        document.getElementById('historyModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
