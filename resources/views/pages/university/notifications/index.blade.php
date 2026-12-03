@extends('layouts.university')

@section('title', 'REIAC Notifications Center')

@section('content')
<div class="space-y-5">

    <!-- Top Header & Controls -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 sm:px-5 sm:py-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-bell text-academic-gold"></i>
                    <span>All REIAC Notifications</span>
                </h2>
                @if($unreadCount > 0)
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-rose-100 text-rose-700 border border-rose-200">
                    {{ $unreadCount }} Unread
                </span>
                @else
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    All Caught Up
                </span>
                @endif
            </div>
            <p class="text-xs text-slate-500">
                Official announcements, batch alerts, and circulars sent to {{ $university->name }} by REIAC Global.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 shrink-0">
            <!-- Filter Tabs -->
            <div class="grid grid-cols-2 sm:inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/80 text-xs font-bold text-center">
                <a href="{{ route('university.notifications.index', ['filter' => 'all']) }}"
                   class="px-3.5 py-1.5 rounded-lg transition {{ $filter !== 'unread' ? 'bg-white text-navy-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                    All ({{ $totalCount }})
                </a>
                <a href="{{ route('university.notifications.index', ['filter' => 'unread']) }}"
                   class="px-3.5 py-1.5 rounded-lg transition {{ $filter === 'unread' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                    Unread ({{ $unreadCount }})
                </a>
            </div>

            @if($unreadCount > 0)
            <form action="{{ route('university.notifications.read-all') }}" method="POST" class="w-full sm:w-auto">
                @csrf
                <button type="submit"
                        class="w-full sm:w-auto px-4 py-2 rounded-xl bg-navy-900 hover:bg-navy-950 text-white text-xs font-extrabold transition shadow-xs inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-check-double text-academic-gold text-xs"></i>
                    <span>Mark All as Read</span>
                </button>
            </form>
            @endif
        </div>
    </div>

    <!-- Notifications List -->
    <div class="space-y-3">
        @forelse($notifications as $notif)
        @php
            $isRead = $notif->isReadBy($university->id);
            $isBroadcast = is_null($notif->university_id);
        @endphp
        <div class="bg-white rounded-xl border p-4 sm:p-5 shadow-xs transition-all {{ $isRead ? 'border-slate-200/80' : 'border-amber-300 border-l-4 border-l-academic-gold bg-amber-50/20' }}">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="space-y-2 flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        @if(! $isRead)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-rose-100 text-rose-700 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Unread
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500 border border-slate-200">
                            <i class="fa-solid fa-check-double text-emerald-500 text-[9px]"></i>
                            Read
                        </span>
                        @endif

                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider {{ $isBroadcast ? 'bg-purple-50 text-purple-700 border border-purple-200/80' : 'bg-navy-900 text-academic-gold' }}">
                            {{ $isBroadcast ? 'All Partner Universities Broadcast' : 'Direct Institutional Alert' }}
                        </span>

                        <span class="text-[11px] text-slate-400 font-medium">
                            {{ $notif->created_at->format('d M Y, h:i A') }} ({{ $notif->created_at->diffForHumans() }})
                        </span>
                    </div>

                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">
                        {{ $notif->title }}
                    </h3>

                    <div class="text-xs sm:text-[13px] text-slate-600 leading-relaxed whitespace-pre-line">
                        {{ $notif->message }}
                    </div>

                    @if($notif->attachment_path)
                    <div class="pt-2 flex flex-wrap items-center gap-2">
                        <a href="{{ asset('storage/' . $notif->attachment_path) }}" target="_blank"
                           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 transition">
                            <i class="fa-solid fa-eye text-slate-500"></i>
                            <span>Preview File</span>
                        </a>
                        <a href="{{ route('university.notifications.download', $notif) }}"
                           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-navy-900 hover:bg-navy-950 text-white text-xs font-bold transition shadow-2xs">
                            <i class="fa-solid fa-download text-academic-gold"></i>
                            <span>Download Attachment</span>
                        </a>
                    </div>
                    @endif
                </div>

                <div class="shrink-0 flex items-center gap-2">
                    @if(! $isRead)
                    <form action="{{ route('university.notifications.read', $notif) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-check text-[11px]"></i>
                            <span>Mark as Read</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl border border-slate-200/80 p-12 text-center text-slate-400">
            <i class="fa-regular fa-bell-slash text-4xl mb-3 text-slate-300 block"></i>
            <div class="font-bold text-slate-700 text-sm">
                {{ $filter === 'unread' ? 'No unread notifications!' : 'No notifications received yet.' }}
            </div>
            <div class="text-xs text-slate-400 mt-1">
                {{ $filter === 'unread' ? 'You are completely caught up with all REIAC announcements.' : 'Official announcements from REIAC Central Desk will appear here.' }}
            </div>
            @if($filter === 'unread' && $totalCount > 0)
            <a href="{{ route('university.notifications.index', ['filter' => 'all']) }}"
               class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition">
                <span>View All Notifications ({{ $totalCount }})</span>
            </a>
            @endif
        </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
    <div class="bg-white rounded-xl border border-slate-200/80 p-4">
        {{ $notifications->links() }}
    </div>
    @endif

</div>
@endsection
