<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Institutional Portal — REIAC Global</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            800: '#13284c',
                            900: '#0c1b33',
                            950: '#071021',
                        },
                        academic: {
                            blue: '#1b365d',
                            accent: '#2b5394',
                            gold: '#c59b27',
                            goldHover: '#b1891d',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                        serif: ['Merriweather', 'Georgia', 'serif'],
                    }
                }
            }
        }
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4 sm:p-6 lg:p-8">

    <!-- Container -->
    <div class="w-full max-w-5xl bg-white rounded-2xl sm:rounded-3xl shadow-xl shadow-slate-200/60 overflow-hidden border border-slate-200/80 grid grid-cols-1 lg:grid-cols-12 lg:min-h-[580px]">

        <!-- ─────────────────────────────────────────────────────────────
             LEFT PANEL: Classic Academic Navy & Institutional Prestige
        ───────────────────────────────────────────────────────────── -->
        <div class="lg:col-span-5 bg-navy-900 p-6 sm:p-8 lg:p-12 text-white flex flex-col justify-between relative overflow-hidden">
            
            <!-- Subtle Watermark Shield -->
            <div class="absolute -right-10 -bottom-10 opacity-5 pointer-events-none text-white">
                <i class="fa-solid fa-graduation-cap text-[200px] sm:text-[260px] lg:text-[280px]"></i>
            </div>

            <!-- Header Branding -->
            <div class="relative z-10 space-y-3 sm:space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-academic-gold text-navy-950 flex items-center justify-center font-black text-lg sm:text-xl shadow-sm">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div>
                        <div class="text-sm sm:text-base font-extrabold tracking-tight text-white leading-tight">REIAC GLOBAL</div>
                        <div class="text-[11px] text-slate-300 font-medium">Institutional Partner Network</div>
                    </div>
                </div>

                <div class="inline-block px-3 py-1 rounded-md bg-white/10 text-academic-gold text-[10px] font-bold uppercase tracking-wider border border-white/10">
                    Official University Portal
                </div>
            </div>

            <!-- Middle Value Proposition -->
            <div class="my-5 sm:my-6 lg:my-8 relative z-10 space-y-3 sm:space-y-4">
                <h2 class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-white leading-snug">
                    International Student Admissions & Verification
                </h2>
                <p class="text-xs text-slate-300 leading-relaxed font-normal">
                    Secure institutional access to verified student applications, academic qualifications, Korean language standards, and enrollment credentials.
                </p>

                <!-- Professional Bullet Points -->
                <div class="pt-2 space-y-2.5 text-xs text-slate-200">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-academic-gold text-xs"></i>
                        <span>Pre-screened &amp; verified enrolled student portfolios</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-academic-gold text-xs"></i>
                        <span>Language proficiency certificates &amp; degree program tracking</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-academic-gold text-xs"></i>
                        <span>Direct authorized enrollment pipeline</span>
                    </div>
                </div>
            </div>

            <!-- Footer Security Note -->
            <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between text-[11px] text-slate-400">
                <div class="flex items-center gap-1.5">
                    <i class="fa-solid fa-lock text-slate-400"></i>
                    <span>Authorized University Access</span>
                </div>
                <span>ISO/IEC 27001</span>
            </div>

        </div>

        <!-- ─────────────────────────────────────────────────────────────
             RIGHT PANEL: Clean, Pristine Professional White Auth Card
        ───────────────────────────────────────────────────────────── -->
        <div class="lg:col-span-7 bg-white p-6 sm:p-10 lg:p-14 flex flex-col justify-center">
            
            <div class="max-w-md w-full mx-auto space-y-6">

                <!-- Title -->
                <div>
                    <h3 class="text-2xl font-extrabold text-slate-900 tracking-tight">University Sign In</h3>
                    <p class="text-xs text-slate-500 mt-1">Please enter your assigned institutional credentials to access your dashboard.</p>
                </div>

                <!-- Alert Messages -->
                @if(session('success'))
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                    <span>{{ session('success') }}</span>
                </div>
                @endif

                @if(session('error'))
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
                    <span>{{ session('error') }}</span>
                </div>
                @endif

                @if($errors->any())
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    @foreach($errors->all() as $error)
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 text-xs"></i>
                        <span>{{ $error }}</span>
                    </div>
                    @endforeach
                </div>
                @endif

                <!-- Form -->
                <form action="{{ route('university.login.post') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Email or Code -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Institutional Email or University Code
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fa-solid fa-building-columns text-xs"></i>
                            </span>
                            <input type="text" name="login_id" value="{{ old('login_id') }}" required autofocus
                                   placeholder="e.g. korea.uni@reiac.com or KU-001"
                                   class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 text-xs placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition font-medium">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </span>
                            <input id="universityPassword" type="password" name="password" required
                                   placeholder="Enter password"
                                   class="w-full pl-10 pr-10 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 text-xs placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-navy-900/15 focus:border-navy-900 transition font-medium">
                            <button type="button" onclick="togglePasswordVisibility()"
                                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition">
                                <i id="eyeToggleIcon" class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Device -->
                    <div class="flex items-center justify-between text-xs pt-0.5">
                        <label class="flex items-center gap-2 cursor-pointer select-none text-slate-600 hover:text-slate-900 font-medium">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-slate-50 border-slate-300 text-navy-900 focus:ring-navy-900/30">
                            <span>Remember this device</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2">
                        <button type="submit"
                                class="w-full py-3.5 bg-navy-900 hover:bg-navy-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-2 shadow-sm">
                            <span>Sign In to University Portal</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </div>

                </form>

                <!-- Footer Support Note -->
                <div class="pt-5 border-t border-slate-100 text-center">
                    <p class="text-xs text-slate-500">
                        Institutional account inquiries: <span class="font-bold text-slate-700">REIAC Global Administration</span>
                    </p>
                </div>

            </div>

        </div>

    </div>

    <!-- Toggle Password Visibility Script -->
    <script>
        function togglePasswordVisibility() {
            const pwdInput = document.getElementById('universityPassword');
            const icon = document.getElementById('eyeToggleIcon');
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pwdInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

</body>
</html>
