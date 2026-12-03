<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Institutional Portal') — REIAC Global</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//unpkg.com/alpinejs" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            800: '#14274e',
                            850: '#0f1f40',
                            900: '#0c1b33',
                            950: '#071124',
                        },
                        academic: {
                            gold: '#c59b27',
                            goldLight: '#fef3c7',
                            goldHover: '#b38a1f',
                            blue: '#1b365d',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
    
    <style>
        [x-cloak] { display: none !important; }
        .sidebar-link {
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        .sidebar-link.active {
            background: linear-gradient(90deg, rgba(197, 155, 39, 0.18) 0%, rgba(255, 255, 255, 0.08) 100%);
            color: #ffffff !important;
            font-weight: 700;
            border-left: 3.5px solid #c59b27;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }
        .sidebar-link.active i {
            color: #c59b27 !important;
        }
        .sidebar-link:not(.active):hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: #ffffff;
            transform: translateX(2px);
        }
        .sidebar-link:not(.active):hover i {
            color: #fef3c7;
        }

        .sidebar-expanded {
            width: 17.5rem;
        }
        .sidebar-collapsed {
            width: 17.5rem;
        }
        @media (min-width: 768px) {
            .sidebar-expanded {
                width: 15.5rem !important;
            }
            .sidebar-collapsed {
                width: 5rem !important;
            }
        }
        @media (min-width: 1024px) {
            .sidebar-expanded {
                width: 17.5rem !important;
            }
        }

        /* ─── Global Clean Print Resets ─── */
        @media print {
            html, body {
                height: auto !important;
                min-height: 100% !important;
                overflow: visible !important;
                background: #ffffff !important;
                color: #0f172a !important;
                font-size: 11pt !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .h-screen, .overflow-hidden, .overflow-y-auto {
                height: auto !important;
                overflow: visible !important;
                max-height: none !important;
            }
            aside, header, nav, footer, .no-print, button {
                display: none !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 12mm 12mm 12mm;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased min-h-screen flex flex-col overflow-x-hidden selection:bg-academic-gold selection:text-navy-950">
@php
    $authUni = auth('university')->user();
    $uniWords = preg_split('/\s+/', trim($authUni->name ?? 'University'));
    $uniInitials = count($uniWords) >= 2
        ? strtoupper(substr($uniWords[0], 0, 1) . substr($uniWords[1], 0, 1))
        : strtoupper(substr($authUni->name ?? 'U', 0, 2));

    $navNotifications = \App\Models\UniversityNotification::forUniversity($authUni->id)->latest()->take(10)->get();
    $navUnreadCount = \App\Models\UniversityNotification::unreadCountFor($authUni->id);
    $navNotificationItems = $navNotifications->map(function ($n) use ($authUni) {
        return [
            'id'           => $n->id,
            'title'        => $n->title,
            'message'      => $n->message,
            'time'         => $n->created_at->diffForHumans(),
            'date'         => $n->created_at->format('d M Y, h:i A'),
            'scope'        => is_null($n->university_id) ? 'All Universities' : 'Direct Alert',
            'is_broadcast' => is_null($n->university_id),
            'is_read'      => $n->isReadBy($authUni->id),
            'attachment'   => $n->attachment_path ? asset('storage/' . $n->attachment_path) : null,
            'download_url' => $n->attachment_path ? route('university.notifications.download', $n) : null,
            'read_url'     => route('university.notifications.read', $n),
        ];
    })->values();
@endphp

    <div x-data="{ 
            collapsed: localStorage.getItem('university_sidebar_collapsed') === 'true',
            mobileSidebarOpen: false,
            notifOpen: false,
            activeNotice: null,
            unreadCount: {{ $navUnreadCount }},
            notifications: {{ \Illuminate\Support\Js::from($navNotificationItems) }},
            markingAll: false,
            toggleCollapse() {
                this.collapsed = !this.collapsed;
                localStorage.setItem('university_sidebar_collapsed', this.collapsed);
            },
            async markRead(id, readUrl = null) {
                const item = this.notifications.find(n => n.id === id);
                const url = readUrl || (item ? item.read_url : null);
                if (!url) return;

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (item) item.is_read = true;
                        this.unreadCount = data.unread_count;
                        this.$dispatch('notification-read', { id, unreadCount: data.unread_count });
                    }
                } catch (e) {
                    console.error('Mark read failed:', e);
                }
            },
            async markAllRead() {
                if (this.markingAll || this.unreadCount === 0) return;
                this.markingAll = true;
                try {
                    const res = await fetch('{{ route('university.notifications.read-all') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        }
                    });
                    if (res.ok) {
                        this.notifications.forEach(n => n.is_read = true);
                        this.unreadCount = 0;
                        this.$dispatch('notifications-all-read');
                    }
                } catch (e) {
                    console.error('Mark all read failed:', e);
                } finally {
                    this.markingAll = false;
                }
            },
            openNoticeModal(item) {
                this.activeNotice = item;
                this.notifOpen = false;
                if (item && item.id && !item.is_read) {
                    this.markRead(item.id, item.read_url || null);
                }
            }
         }" 
         @open-notice.window="openNoticeModal($event.detail)"
         @mark-notice-read.window="markRead($event.detail.id, $event.detail.read_url || null)"
         class="flex h-screen overflow-hidden">

        <!-- Mobile Sidebar Overlay Backdrop -->
        <div x-show="mobileSidebarOpen" x-cloak
             @click="mobileSidebarOpen = false"
             class="fixed inset-0 bg-slate-900/60 z-30 md:hidden backdrop-blur-xs"></div>

        <!-- ─────────────────────────────────────────────────────────────
             SIDEBAR: Academic Navy & Institutional Prestige (Collapsible)
        ───────────────────────────────────────────────────────────── -->
        <aside :class="{
                   'translate-x-0': mobileSidebarOpen,
                   '-translate-x-full': !mobileSidebarOpen,
                   'sidebar-expanded': !collapsed,
                   'sidebar-collapsed': collapsed
               }"
               class="fixed inset-y-0 left-0 z-40 sidebar-expanded bg-gradient-to-b from-[#0b172a] via-[#0f213d] to-[#081120] text-white transition-all duration-300 ease-in-out md:static md:translate-x-0 flex flex-col justify-between shadow-2xl border-r border-white/10 shrink-0">
            
            <div class="min-h-0 flex flex-col">
                <!-- University Institutional Branding Header -->
                <div :class="(collapsed && !mobileSidebarOpen) ? 'md:px-2 md:justify-center px-4 justify-between' : 'px-4 justify-between'"
                     class="h-16 flex items-center border-b border-white/10 shrink-0 relative overflow-hidden transition-all duration-300">
                    <div class="absolute inset-0 bg-gradient-to-r from-academic-gold/10 to-transparent pointer-events-none"></div>
                    
                    <a href="{{ route('university.dashboard') }}"
                       class="flex items-center gap-3 relative z-10 min-w-0"
                       :class="{ 'md:justify-center': collapsed && !mobileSidebarOpen }">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-academic-gold to-academic-goldHover text-navy-950 font-black flex items-center justify-center text-base shadow-md border border-amber-300/40 shrink-0">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div x-show="!collapsed || mobileSidebarOpen" x-cloak class="min-w-0">
                            <span class="font-black text-sm text-white tracking-wide block leading-tight truncate">REIAC GLOBAL</span>
                            <span class="text-[9px] text-academic-gold font-bold uppercase tracking-widest block">University ERP</span>
                        </div>
                    </a>

                    <!-- Mobile Close Button -->
                    <button @click="mobileSidebarOpen = false" class="md:hidden w-8 h-8 rounded-lg flex items-center justify-center text-slate-300 hover:text-white hover:bg-white/10 transition relative z-10 cursor-pointer">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <!-- Verified Institutional Partner Badge Card -->
                <div class="mx-3 mt-3 relative">
                    <!-- Expanded Card View -->
                    <div x-show="!collapsed || mobileSidebarOpen" x-cloak class="p-3.5 bg-white/5 rounded-2xl border border-white/10">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-academic-gold/15 border border-academic-gold/30 text-academic-gold font-black flex items-center justify-center text-sm shadow-inner shrink-0">
                                {{ $uniInitials }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="font-extrabold text-xs text-white truncate" title="{{ $authUni->name }}">
                                    {{ $authUni->name }}
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono flex items-center gap-1.5 mt-0.5">
                                    <span class="text-academic-gold font-bold">{{ $authUni->university_code }}</span>
                                    <span>•</span>
                                    <span class="truncate">{{ $authUni->country }}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-2.5 pt-2 border-t border-white/10 flex items-center justify-between text-[11px]">
                            <span class="inline-flex items-center gap-1.5 text-emerald-400 font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Admissions Active
                            </span>
                            <span class="text-[10px] font-mono font-bold text-academic-gold bg-academic-gold/15 px-2 py-0.5 rounded-full border border-academic-gold/30">
                                2026/27
                            </span>
                        </div>
                    </div>

                    <!-- Collapsed Mini Avatar View (Desktop Only) -->
                    <div x-show="collapsed && !mobileSidebarOpen" x-cloak class="hidden md:flex flex-col items-center justify-center py-2" title="{{ $authUni->name }} ({{ $authUni->university_code }})">
                        <div class="relative">
                            <div class="w-10 h-10 rounded-xl bg-academic-gold/15 border border-academic-gold/40 text-academic-gold font-black flex items-center justify-center text-xs shadow-inner">
                                {{ $uniInitials }}
                            </div>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-[#0f213d] absolute -top-0.5 -right-0.5 animate-pulse" title="Admissions Active"></span>
                        </div>
                    </div>
                </div>

                <!-- Navigation Menu -->
                <nav class="p-3 space-y-1.5 overflow-y-auto">
                    
                    <!-- Category Header 1 -->
                    <p x-show="!collapsed || mobileSidebarOpen" x-cloak class="text-[10px] uppercase font-bold text-academic-gold/70 tracking-widest px-3 mb-2 pt-2 truncate">
                        Admissions Console
                    </p>
                    <div x-show="collapsed && !mobileSidebarOpen" x-cloak class="hidden md:block my-2 h-px bg-white/10"></div>

                    <!-- Link 1: Dashboard Overview -->
                    <a href="{{ route('university.dashboard') }}"
                       @click="mobileSidebarOpen = false"
                       :class="(collapsed && !mobileSidebarOpen) ? 'md:justify-center md:px-0 justify-start px-3.5' : 'justify-start px-3.5'"
                       class="sidebar-link {{ request()->routeIs('university.dashboard') ? 'active' : '' }} flex items-center gap-3 py-3 rounded-xl text-xs font-semibold text-slate-300 relative group"
                       :title="(collapsed && !mobileSidebarOpen) ? 'Dashboard Overview' : ''">
                        <i class="fa-solid fa-gauge-high w-5 text-center text-slate-400" :class="{ 'md:text-base': collapsed && !mobileSidebarOpen }"></i>
                        <span x-show="!collapsed || mobileSidebarOpen" x-cloak class="truncate">Dashboard Overview</span>
                    </a>

                    @php
                        $assignedTotal = \App\Models\Student::where('university_id', auth('university')->id())->whereNotNull('agent_id')->where('status', 'completed')->count();
                    @endphp
                    <!-- Link 2: Enrolled Students -->
                    <a href="{{ route('university.students.index') }}"
                       @click="mobileSidebarOpen = false"
                       :class="(collapsed && !mobileSidebarOpen) ? 'md:justify-center md:px-0 justify-between px-3.5' : 'justify-between px-3.5'"
                       class="sidebar-link {{ request()->routeIs('university.students.*') ? 'active' : '' }} flex items-center py-3 rounded-xl text-xs font-semibold text-slate-300 relative group"
                       :title="(collapsed && !mobileSidebarOpen) ? 'Enrolled Students ({{ $assignedTotal }})' : ''">
                        <div class="flex items-center gap-3" :class="{ 'md:justify-center': collapsed && !mobileSidebarOpen }">
                            <i class="fa-solid fa-user-graduate w-5 text-center text-slate-400" :class="{ 'md:text-base': collapsed && !mobileSidebarOpen }"></i>
                            <span x-show="!collapsed || mobileSidebarOpen" x-cloak class="truncate">Enrolled Students</span>
                        </div>
                        @if($assignedTotal > 0)
                        <!-- Expanded Badge -->
                        <span x-show="!collapsed || mobileSidebarOpen" x-cloak class="px-2 py-0.5 rounded-full text-[10px] font-black bg-academic-gold text-navy-950 shadow-xs">
                            {{ $assignedTotal }}
                        </span>
                        <!-- Collapsed Mini Badge Dot -->
                        <span x-show="collapsed && !mobileSidebarOpen" x-cloak class="hidden md:flex absolute top-1.5 right-2 min-w-[16px] h-4 px-1 rounded-full text-[9px] font-black bg-academic-gold text-navy-950 items-center justify-center shadow-xs">
                            {{ $assignedTotal }}
                        </span>
                        @endif
                    </a>

                    <div class="my-3 h-px bg-gradient-to-r from-transparent via-white/10 to-transparent"></div>

                    <!-- Category Header 2 -->
                    <p x-show="!collapsed || mobileSidebarOpen" x-cloak class="text-[10px] uppercase font-bold text-academic-gold/70 tracking-widest px-3 mb-2 pt-1 truncate">
                        Institutional Governance
                    </p>

                    <!-- Link 3: Notifications Center -->
                    <a href="{{ route('university.notifications.index') }}"
                       @click="mobileSidebarOpen = false"
                       :class="(collapsed && !mobileSidebarOpen) ? 'md:justify-center md:px-0 justify-between px-3.5' : 'justify-between px-3.5'"
                       class="sidebar-link {{ request()->routeIs('university.notifications.*') ? 'active' : '' }} flex items-center py-3 rounded-xl text-xs font-semibold text-slate-300 relative group"
                       :title="(collapsed && !mobileSidebarOpen) ? 'Notifications' : ''">
                        <div class="flex items-center gap-3" :class="{ 'md:justify-center': collapsed && !mobileSidebarOpen }">
                            <i class="fa-solid fa-bell w-5 text-center text-slate-400" :class="{ 'md:text-base': collapsed && !mobileSidebarOpen }"></i>
                            <span x-show="!collapsed || mobileSidebarOpen" x-cloak class="truncate">Notifications</span>
                        </div>
                        <span x-show="(!collapsed || mobileSidebarOpen) && unreadCount > 0" x-cloak x-text="unreadCount"
                              class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white shadow-xs"></span>
                        <span x-show="collapsed && !mobileSidebarOpen && unreadCount > 0" x-cloak x-text="unreadCount"
                              class="hidden md:flex absolute top-1.5 right-2 min-w-[16px] h-4 px-1 rounded-full text-[9px] font-black bg-rose-500 text-white items-center justify-center shadow-xs"></span>
                    </a>

                    <!-- Link 4: Institutional Profile -->
                    <a href="{{ route('university.profile') }}"
                       @click="mobileSidebarOpen = false"
                       :class="(collapsed && !mobileSidebarOpen) ? 'md:justify-center md:px-0 justify-start px-3.5' : 'justify-start px-3.5'"
                       class="sidebar-link {{ request()->routeIs('university.profile*') ? 'active' : '' }} flex items-center gap-3 py-3 rounded-xl text-xs font-semibold text-slate-300 relative group"
                       :title="(collapsed && !mobileSidebarOpen) ? 'Institutional Profile' : ''">
                        <i class="fa-solid fa-building-columns w-5 text-center text-slate-400" :class="{ 'md:text-base': collapsed && !mobileSidebarOpen }"></i>
                        <span x-show="!collapsed || mobileSidebarOpen" x-cloak class="truncate">Institutional Profile</span>
                    </a>
                </nav>
            </div>

            <!-- University Identity & Account Footer -->
            <div class="p-3 border-t border-white/10 bg-black/20">
                <form action="{{ route('university.logout') }}" method="POST">
                    @csrf
                    <button type="submit" 
                            :class="(collapsed && !mobileSidebarOpen) ? 'md:justify-center md:px-0 justify-center px-4' : 'justify-center px-4'"
                            class="w-full py-2.5 bg-white/5 hover:bg-rose-950/80 hover:text-rose-200 text-slate-300 rounded-xl text-xs font-bold transition flex items-center gap-2 border border-white/10 hover:border-rose-500/30 cursor-pointer"
                            :title="(collapsed && !mobileSidebarOpen) ? 'Sign Out Portal' : ''">
                        <i class="fa-solid fa-arrow-right-from-bracket text-xs" :class="{ 'md:text-sm': collapsed && !mobileSidebarOpen }"></i>
                        <span x-show="!collapsed || mobileSidebarOpen" x-cloak class="truncate">Sign Out Portal</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- ─────────────────────────────────────────────────────────────
             MAIN CONTENT WRAPPER
        ───────────────────────────────────────────────────────────── -->
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            
            <!-- Top Navbar (h-16 aligned with sidebar header) -->
            <header class="h-16 bg-white border-b border-slate-200/90 px-3 sm:px-6 flex items-center justify-between gap-2 sticky top-0 z-30 shrink-0">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    
                    <!-- Desktop Sidebar Collapse/Expand Toggle -->
                    <button @click="toggleCollapse()" 
                            class="hidden md:flex items-center justify-center w-9 h-9 rounded-xl bg-slate-50 text-slate-600 hover:text-navy-900 hover:bg-slate-100 transition border border-slate-200/90 cursor-pointer shrink-0"
                            :title="collapsed ? 'Expand Sidebar' : 'Collapse Sidebar'">
                        <i class="fa-solid text-xs" :class="collapsed ? 'fa-angles-right text-navy-900' : 'fa-bars'"></i>
                    </button>

                    <!-- Mobile Sidebar Hamburger -->
                    <button @click="mobileSidebarOpen = !mobileSidebarOpen"
                            class="md:hidden flex items-center justify-center w-9 h-9 rounded-xl bg-slate-50 text-slate-600 hover:text-navy-900 hover:bg-slate-100 border border-slate-200/90 shrink-0 cursor-pointer">
                        <i class="fa-solid fa-bars text-sm"></i>
                    </button>

                    <div class="min-w-0">
                        <div class="hidden sm:flex items-center gap-1.5 text-[11px] text-slate-400 font-medium">
                            <span>REIAC Global</span>
                            <span class="text-slate-300">/</span>
                            <span class="text-navy-900 font-semibold truncate">@yield('title')</span>
                        </div>
                        <h1 class="text-sm sm:text-[15px] font-extrabold text-slate-900 leading-tight truncate">@yield('title')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Spring / Fall 2027 Intake
                    </span>

                    <!-- Notification Bell Icon + Dropdown -->
                    <div class="relative" @click.away="notifOpen = false">
                        <button type="button"
                                @click="notifOpen = !notifOpen"
                                class="relative w-9 h-9 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/90 text-slate-600 hover:text-navy-900 flex items-center justify-center transition cursor-pointer"
                                title="REIAC Central Desk Notifications">
                            <i class="fa-solid fa-bell text-sm" :class="unreadCount > 0 ? 'text-navy-900' : 'text-slate-400'"></i>
                            <span x-show="unreadCount > 0" x-cloak x-text="unreadCount"
                                  class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-black flex items-center justify-center shadow-xs border-2 border-white"></span>
                        </button>

                        <!-- Bell Dropdown Popover -->
                        <div x-show="notifOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="fixed inset-x-3 top-16 sm:inset-x-auto sm:top-auto sm:absolute sm:right-0 sm:mt-2 w-auto sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200/90 overflow-hidden z-50">
                            
                            <!-- Header with Unread Count & Mark All Read -->
                            <div class="px-4 py-3 bg-navy-900 text-white flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-bell text-academic-gold text-xs"></i>
                                    <span class="font-extrabold text-xs">Notifications</span>
                                    <span x-show="unreadCount > 0" x-cloak
                                          class="text-[10px] font-bold bg-rose-500 text-white px-2 py-0.5 rounded-full">
                                        <span x-text="unreadCount"></span> Unread
                                    </span>
                                </div>

                                <button type="button"
                                        x-show="unreadCount > 0" x-cloak
                                        @click.stop="markAllRead()"
                                        :disabled="markingAll"
                                        class="text-[11px] font-bold text-academic-gold hover:text-white transition inline-flex items-center gap-1 cursor-pointer disabled:opacity-50">
                                    <i class="fa-solid fa-check-double text-[10px]"></i>
                                    <span x-text="markingAll ? 'Updating...' : 'Mark all read'"></span>
                                </button>
                            </div>

                            <!-- Notification List -->
                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="notifications.length > 0">
                                    <div>
                                        <template x-for="item in notifications" :key="item.id">
                                            <div class="p-3.5 transition space-y-1.5 border-l-2"
                                                 :class="item.is_read ? 'bg-white hover:bg-slate-50 border-l-transparent' : 'bg-amber-50/40 hover:bg-amber-50/70 border-l-academic-gold'">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-1.5">
                                                        <span x-show="!item.is_read" class="w-2 h-2 rounded-full bg-rose-500 shrink-0" title="Unread"></span>
                                                        <span class="text-[9px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded"
                                                              :class="item.is_broadcast ? 'bg-purple-50 text-purple-700 border border-purple-200/70' : 'bg-amber-50 text-amber-800 border border-amber-200/70'"
                                                              x-text="item.scope"></span>
                                                    </div>
                                                    <span class="text-[10px] text-slate-400 font-medium" x-text="item.time"></span>
                                                </div>

                                                <div @click="openNoticeModal(item)" class="cursor-pointer space-y-1">
                                                    <div class="text-xs leading-snug"
                                                         :class="item.is_read ? 'font-semibold text-slate-700' : 'font-extrabold text-slate-900'"
                                                         x-text="item.title"></div>
                                                    <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed" x-text="item.message"></p>
                                                </div>

                                                <div class="flex items-center justify-between gap-2 pt-1">
                                                    <button type="button" @click="openNoticeModal(item)"
                                                            class="text-[10px] font-bold text-navy-900 hover:text-academic-gold transition cursor-pointer">
                                                        Open Notice →
                                                    </button>

                                                    <div class="flex items-center gap-2">
                                                        <template x-if="item.download_url">
                                                            <a :href="item.download_url" @click.stop
                                                               class="text-[10px] font-bold text-slate-600 hover:text-navy-900 inline-flex items-center gap-1">
                                                                <i class="fa-solid fa-download text-academic-gold"></i>
                                                                <span>Download</span>
                                                            </a>
                                                        </template>

                                                        <button type="button"
                                                                x-show="!item.is_read"
                                                                @click.stop="markRead(item.id, item.read_url)"
                                                                class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 transition inline-flex items-center gap-1 cursor-pointer">
                                                            <i class="fa-solid fa-check text-[9px]"></i>
                                                            <span>Mark read</span>
                                                        </button>
                                                        <span x-show="item.is_read" class="text-[10px] font-medium text-slate-400 inline-flex items-center gap-1">
                                                            <i class="fa-solid fa-check-double text-[9px] text-emerald-500"></i>
                                                            <span>Read</span>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="notifications.length === 0">
                                    <div class="py-8 text-center text-slate-400 text-xs">
                                        <i class="fa-regular fa-bell-slash text-xl mb-1 text-slate-300 block"></i>
                                        <span>No notifications from REIAC Desk yet.</span>
                                    </div>
                                </template>
                            </div>

                            <!-- Footer: Show All Notifications -->
                            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                                <a href="{{ route('university.notifications.index') }}"
                                   class="w-full text-center py-1 text-[11px] font-extrabold text-navy-900 hover:text-academic-gold transition flex items-center justify-center gap-1.5">
                                    <span>Show All Notifications</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('university.profile') }}"
                       class="flex items-center gap-2 pl-1.5 pr-3 py-1 bg-slate-50 hover:bg-slate-100 border border-slate-200/90 rounded-xl text-xs text-slate-700 hover:text-navy-900 font-semibold transition"
                       title="Institutional Profile">
                        <span class="w-6 h-6 rounded-lg bg-navy-900 text-academic-gold font-black text-[10px] flex items-center justify-center">
                            {{ $uniInitials }}
                        </span>
                        <span class="hidden sm:inline truncate max-w-[140px]">{{ $authUni->name }}</span>
                    </a>
                </div>
            </header>

            <!-- Page Body Content -->
            <main class="p-3.5 sm:p-5 flex-1 w-full max-w-full space-y-4">
                <!-- Flash Notices -->
                @if(session('success'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-3 shadow-xs">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                    <span>{{ session('success') }}</span>
                </div>
                @endif

                @if(session('error'))
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-3 shadow-xs">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
                    <span>{{ session('error') }}</span>
                </div>
                @endif

                @yield('content')
            </main>
        </div>

        <!-- Global Official Circular / Notification Reader Modal -->
        <div x-show="activeNotice !== null" x-cloak
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 no-print">
            <div @click.away="activeNotice = null"
                 class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-6 py-4 bg-navy-900 text-white flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-academic-gold text-navy-950 flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-bullhorn"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-academic-gold block" x-text="activeNotice?.scope || 'REIAC Circular'"></span>
                            <h3 class="text-sm font-extrabold truncate" x-text="activeNotice?.title || ''"></h3>
                        </div>
                    </div>
                    <button type="button" @click="activeNotice = null" class="text-slate-400 hover:text-white p-1 cursor-pointer">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                    <div class="flex items-center justify-between text-[11px] text-slate-400 border-b border-slate-100 pb-3">
                        <span>Issued by REIAC Global Central Desk</span>
                        <span class="font-medium text-slate-500" x-text="activeNotice?.date || ''"></span>
                    </div>

                    <div class="text-xs sm:text-[13px] text-slate-700 leading-relaxed whitespace-pre-line" x-text="activeNotice?.message || ''"></div>

                    <template x-if="activeNotice?.attachment || activeNotice?.download_url">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700 flex items-center gap-2">
                                <i class="fa-solid fa-paperclip text-academic-gold"></i>
                                <span>Attached Official Document</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <template x-if="activeNotice?.attachment">
                                    <a :href="activeNotice.attachment" target="_blank"
                                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-bold transition inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-eye text-[10px]"></i>
                                        <span>Preview</span>
                                    </a>
                                </template>
                                <template x-if="activeNotice?.download_url">
                                    <a :href="activeNotice.download_url"
                                       class="px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-950 text-white text-[11px] font-bold transition inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-download text-academic-gold text-[10px]"></i>
                                        <span>Download</span>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button type="button" @click="activeNotice = null"
                            class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold transition cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>

    </div>

    @stack('scripts')
    <script>
        window.uniConfirm = function(options, onConfirm) {
            var opts = typeof options === 'string' ? { text: options } : (options || {});
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: opts.title || 'Are you sure?',
                    text: opts.text || '',
                    icon: opts.icon || 'warning',
                    showCancelButton: true,
                    confirmButtonColor: opts.confirmColor || '#0c1b33',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: opts.confirmText || 'Yes, Confirm',
                    cancelButtonText: opts.cancelText || 'Cancel',
                    reverseButtons: true,
                }).then(function(result) {
                    if (result.isConfirmed && typeof onConfirm === 'function') {
                        onConfirm();
                    }
                });
            } else if (window.confirm(opts.text || opts.title || 'Are you sure?')) {
                if (typeof onConfirm === 'function') onConfirm();
            }
        };

        window.uniAlert = function(message, title, icon) {
            if (typeof Swal !== 'undefined') {
                return Swal.fire({
                    title: title || 'Notice',
                    text: message || '',
                    icon: icon || 'warning',
                    confirmButtonColor: '#0c1b33',
                    confirmButtonText: 'OK',
                });
            } else {
                window.alert(message || '');
                return Promise.resolve();
            }
        };

        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
            if (form.dataset.confirmed === 'true') {
                form.dataset.confirmed = '';
                return;
            }
            e.preventDefault();
            window.uniConfirm({
                title: form.dataset.confirmTitle || 'Are you sure?',
                text: form.dataset.confirm || '',
                icon: form.dataset.confirmIcon || 'warning',
                confirmText: form.dataset.confirmBtn || 'Yes, Confirm',
                confirmColor: form.dataset.confirmColor || '#e11d48',
            }, function() {
                form.dataset.confirmed = 'true';
                form.submit();
            });
        });
    </script>
</body>
</html>
