<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Maruka Announcer - Sistem Operasi & Kontrol Audio Stasiun</title>
    
    <!-- App Icon / Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    
    <!-- Leaflet Map CSS/JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at top, #0f172a, #090d16, #020617);
        }
        .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glow-button {
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.3);
        }
        .glow-button:hover {
            box-shadow: 0 0 30px rgba(59, 130, 246, 0.5);
        }
        /* Custom scrollbar for welcome panels */
        .custom-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 99px;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between antialiased">

    {{-- Flash Notifications (OAuth errors, etc.) --}}
    @if(session('error'))
    <div class="fixed top-4 left-1/2 -translate-x-1/2 z-[9999] max-w-lg w-full px-4 animate__animated animate__fadeInDown" id="flash-error-banner">
        <div class="flex items-start gap-3 p-4 bg-red-950/90 border border-red-700/60 rounded-2xl shadow-2xl backdrop-blur-sm">
            <div class="text-red-400 text-base mt-0.5 shrink-0"><i class="fa-solid fa-circle-xmark"></i></div>
            <div class="flex-1 min-w-0">
                <h4 class="text-xs font-bold text-red-300">Gagal Masuk</h4>
                <p class="text-[11px] text-red-400/80 mt-0.5 leading-relaxed">{{ session('error') }}</p>
            </div>
            <button onclick="document.getElementById('flash-error-banner').remove()" class="text-red-500 hover:text-red-300 p-1 transition shrink-0">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
    </div>
    @endif

    @if(session('success'))
    <div class="fixed top-4 left-1/2 -translate-x-1/2 z-[9999] max-w-lg w-full px-4 animate__animated animate__fadeInDown" id="flash-success-banner">
        <div class="flex items-start gap-3 p-4 bg-emerald-950/90 border border-emerald-700/60 rounded-2xl shadow-2xl backdrop-blur-sm">
            <div class="text-emerald-400 text-base mt-0.5 shrink-0"><i class="fa-solid fa-circle-check"></i></div>
            <div class="flex-1 min-w-0">
                <h4 class="text-xs font-bold text-emerald-300">Berhasil</h4>
                <p class="text-[11px] text-emerald-400/80 mt-0.5 leading-relaxed">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('flash-success-banner').remove()" class="text-emerald-500 hover:text-emerald-300 p-1 transition shrink-0">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
    </div>
    @endif

    <!-- Header Navigation -->
    <header class="w-full max-w-7xl mx-auto px-4 sm:px-6 py-4 sm:py-6 flex items-center justify-between z-10">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-tr from-blue-600 to-cyan-400 rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/20 overflow-hidden">
                <img src="{{ asset('images/icon.png') }}" class="w-full h-full object-cover" alt="Maruka Icon">
            </div>
            <div>
                <span class="text-lg font-bold tracking-wider bg-gradient-to-r from-blue-400 to-cyan-300 bg-clip-text text-transparent">MARUKA</span>
                <span class="text-xs block text-slate-500 font-semibold uppercase tracking-widest -mt-1">ANNOUNCER</span>
            </div>
        </div>
        <div>
            <a href="https://wa.me/6281234567890?text=Halo%20Admin%2C%20saya%20butuh%20bantuan%20aktivasi%20stasiun%20di%20Maruka%20Announcer." target="_blank" class="flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 rounded-xl font-semibold text-xs transition-all">
                <i class="fa-brands fa-whatsapp text-emerald-400 text-sm"></i> WhatsApp CS
            </a>
        </div>
    </header>

    <!-- Main Landing Page Content -->
    <main class="flex-grow flex items-center justify-center px-4 sm:px-6 py-8 sm:py-12 relative z-10">
        <!-- Abstract background glows -->
        <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute bottom-1/4 left-1/3 w-[300px] h-[300px] bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-4xl w-full text-center space-y-10">
            <!-- Badge Info -->
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 font-bold text-xs animate__animated animate__fadeInDown">
                <i class="fa-solid fa-tower-broadcast text-xs animate-pulse"></i>
                <span>PLATFORM SAAS MULTI-TENANT v1.2.0</span>
            </div>

            <!-- Hero Titles -->
            <div class="space-y-4 animate__animated animate__fadeIn">
                <h1 class="text-4xl md:text-6xl font-extrabold tracking-tight text-white leading-tight">
                    Asisten Suara & Kontrol <br>
                    <span class="bg-gradient-to-r from-blue-400 via-cyan-300 to-blue-500 bg-clip-text text-transparent">Operasional Stasiun Kereta Api</span>
                </h1>
                <p class="max-w-2xl mx-auto text-slate-400 text-sm md:text-base leading-relaxed">
                    Sistem pengumuman otomatis stasiun, manajemen playlist, soundboard instan, dan integrasi Google/YouTube. Dilindungi dengan otentikasi berbasis wilayah (Geofencing GPS) untuk keamanan stasiun Anda.
                </p>
            </div>

            <!-- Primary CTA Button -->
            <div class="animate__animated animate__fadeInUp">
                <button onclick="showAuthModal('guest')" class="glow-button px-8 py-4 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-extrabold rounded-2xl text-base transition-all transform hover:-translate-y-0.5 inline-flex items-center gap-3">
                    <i class="fa-solid fa-circle-play text-lg"></i>
                    <span>Mulai Operasional Stasiun</span>
                </button>
            </div>

            <!-- Features Grid -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 pt-12 text-left animate__animated animate__fadeInUp">
                <!-- Feature 1 -->
                <div class="glass-panel p-6 rounded-2xl hover:border-blue-500/30 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center mb-4 group-hover:bg-blue-500 group-hover:text-white transition-all">
                        <i class="fa-solid fa-server text-base"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-200 mb-1.5">SaaS Multi-Tenant</h3>
                    <p class="text-xs text-slate-400 leading-normal">Pemisahan data stasiun terisolasi penuh dengan dashboard lisensi mandiri.</p>
                </div>
                <!-- Feature 2 -->
                <div class="glass-panel p-6 rounded-2xl hover:border-cyan-500/30 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center mb-4 group-hover:bg-cyan-500 group-hover:text-white transition-all">
                        <i class="fa-solid fa-location-dot text-base"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-200 mb-1.5">Aman dengan Geofencing</h3>
                    <p class="text-xs text-slate-400 leading-normal">Membatasi akses operasional audio stasiun hanya untuk petugas di lokasi fisik.</p>
                </div>
                <!-- Feature 3 -->
                <div class="glass-panel p-6 rounded-2xl hover:border-emerald-500/30 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-4 group-hover:bg-emerald-500 group-hover:text-white transition-all">
                        <i class="fa-solid fa-volume-high text-base"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-200 mb-1.5">Kontrol Pengumuman</h3>
                    <p class="text-xs text-slate-400 leading-normal">Pengumuman kereta otomatis (keberangkatan, kedatangan, peringatan) instan.</p>
                </div>
                <!-- Feature 4 -->
                <div class="glass-panel p-6 rounded-2xl hover:border-rose-500/30 transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center mb-4 group-hover:bg-rose-500 group-hover:text-white transition-all">
                        <i class="fa-solid fa-google text-base"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-200 mb-1.5">Integrasi Google & YT</h3>
                    <p class="text-xs text-slate-400 leading-normal">Sinkronisasi playlist lagu stasiun langsung dari akun Google Anda.</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer Copyright -->
    <footer class="w-full max-w-7xl mx-auto px-4 sm:px-6 py-4 sm:py-6 flex flex-col md:flex-row items-center justify-between text-xs text-slate-500 border-t border-slate-900 z-10">
        <div>&copy; 2026 Maruka Announcer Platform. Hak Cipta Dilindungi.</div>
        <div class="flex items-center gap-4 mt-2 md:mt-0">
            <a href="{{ route('privacy.policy') }}" class="hover:text-slate-300 transition">Privacy Policy</a>
            <a href="{{ route('terms.of.service') }}" class="hover:text-slate-300 transition">Terms of Service</a>
            <span>Server Time: {{ now()->format('Y-m-d H:i:s') }}</span>
        </div>
    </footer>

    <!-- INTERACTIVE AUTH MODAL OVERLAY -->
    <div id="auth-modal" class="fixed inset-0 z-50 hidden items-start md:items-center justify-center px-4 sm:px-6 py-2 sm:py-4 backdrop-blur-md bg-slate-950/80 animate__animated animate__fadeIn animate__faster">
        <div class="w-full max-w-4xl glass-panel rounded-3xl overflow-hidden shadow-2xl flex flex-col md:flex-row max-h-[95vh] md:max-h-[85vh] animate__animated animate__zoomIn animate__faster">
            
            <!-- Left Info Sidebar (Geofence info) -->
            <div class="hidden md:flex md:w-5/12 bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950/40 p-6 md:p-8 flex flex-col justify-between border-r border-slate-800 relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-36 h-36 bg-blue-600/5 rounded-full blur-2xl"></div>
                
                <div class="relative z-10 space-y-6">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-blue-400 text-lg"></i>
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Sistem Proteksi Lokasi</span>
                    </div>

                    <div class="space-y-4">
                        <h2 class="text-xl font-bold text-slate-100">Keamanan Wilayah Kerja Stasiun</h2>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Maruka Announcer melacak koordinat geospasial pengguna untuk memastikan kontrol pengeras suara hanya diakses oleh petugas operasional yang berada di dalam lingkungan stasiun.
                        </p>
                    </div>

                    <!-- Steps info -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                            <span class="text-xs text-slate-300">Izinkan permintaan lokasi GPS browser Anda.</span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                            <span class="text-xs text-slate-300">Pilih stasiun kerja atau gunakan kredensial operator Anda.</span>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-5 h-5 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">3</span>
                            <span class="text-xs text-slate-300">Sistem akan membuka kunci akses jika berada di dalam radius stasiun.</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 md:mt-0 relative z-10 bg-slate-950/60 border border-slate-800 rounded-2xl p-4">
                    <div class="flex gap-2 items-center text-amber-400 font-bold text-[10px] mb-1 uppercase tracking-wider">
                        <i class="fa-solid fa-circle-exclamation text-xs"></i>
                        <span>Pemberitahuan Lisensi</span>
                    </div>
                    <p class="text-[10px] text-slate-400 leading-normal">
                        Stasiun baru mendapatkan uji coba gratis 7 hari. Registrasi stasiun permanen harus disetujui secara manual oleh owner.
                    </p>
                </div>
            </div>

            <!-- Right Forms & Navigation Tabs -->
            <div class="w-full md:w-7/12 p-6 md:p-8 flex flex-col bg-slate-900/20 overflow-y-auto custom-scroll relative">
                
                <!-- Close Button -->
                <button onclick="closeAuthModal()" class="absolute right-4 top-4 w-8 h-8 rounded-full bg-slate-950/50 hover:bg-slate-950 border border-slate-800 flex items-center justify-center text-slate-400 hover:text-slate-200 transition-all z-20">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>

                <!-- Status Notifications inside modal -->
                @if (session('success'))
                    <div class="mb-4 p-3 bg-emerald-950/50 border border-emerald-500/30 text-emerald-300 rounded-xl flex items-center gap-3 text-xs animate__animated animate__fadeIn">
                        <i class="fa-solid fa-circle-check text-emerald-400 text-sm"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 p-3 bg-rose-950/50 border border-rose-500/30 text-rose-300 rounded-xl flex items-center gap-3 text-xs animate__animated animate__fadeIn">
                        <i class="fa-solid fa-triangle-exclamation text-rose-400 text-sm"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 p-3 bg-rose-950/50 border border-rose-500/30 text-rose-300 rounded-xl text-xs space-y-1 animate__animated animate__fadeIn">
                        <div class="font-bold flex items-center gap-1.5 mb-1 text-rose-400">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Kesalahan Validasi:</span>
                        </div>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Navigation Tab Headers -->
                <div class="flex border-b border-slate-800 mb-6 shrink-0 pr-8">
                    <button id="tab-guest" onclick="switchTab('guest')" class="flex-1 text-center py-2.5 text-xs font-bold uppercase tracking-wider border-b-2 border-blue-500 text-blue-400 transition-all">
                        Masuk Petugas
                    </button>
                    <button id="tab-login" onclick="switchTab('login')" class="flex-1 text-center py-2.5 text-xs font-bold uppercase tracking-wider border-b-2 border-transparent text-slate-400 hover:text-slate-300 transition-all">
                        Masuk Operator
                    </button>
                    <button id="tab-register" onclick="switchTab('register')" class="flex-1 text-center py-2.5 text-xs font-bold uppercase tracking-wider border-b-2 border-transparent text-slate-400 hover:text-slate-300 transition-all">
                        Daftar Stasiun
                    </button>
                </div>

                <!-- Forms Wrapper -->
                <div class="flex-grow">
                    
                    <!-- 1. GUEST ACCESS TAB -->
                    <div id="form-guest" class="tab-content animate__animated animate__fadeIn space-y-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-100 mb-1">Masuk Petugas Stasiun</h2>
                            <p class="text-[11px] text-slate-400">Gunakan bypass geofence untuk bertugas instan di stasiun operasional Anda, atau gunakan login akun Google.</p>
                        </div>

                        <form action="{{ route('guest_login') }}" method="POST" class="space-y-4">
                            @csrf
                            
                            <div>
                                <label class="block text-[10px] font-bold text-slate-300 mb-1.5 uppercase tracking-wider">Pilih Stasiun Kerja</label>
                                <div class="relative">
                                    <i class="fa-solid fa-train absolute left-4 top-3 text-slate-500"></i>
                                    <select id="guest-station-select" name="station_id" required class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2.5 pl-11 pr-4 text-xs outline-none text-slate-100 transition-all appearance-none cursor-pointer">
                                        <option value="" disabled selected>Pilih stasiun...</option>
                                        @foreach($stations as $station)
                                            <option value="{{ $station->id }}" data-lat="{{ $station->location->latitude ?? '' }}" data-lng="{{ $station->location->longitude ?? '' }}" data-radius="{{ $station->location->radius_meter ?? 200 }}">
                                                {{ $station->name }} ({{ $station->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <i class="fa-solid fa-chevron-down absolute right-4 top-3.5 text-slate-500 pointer-events-none text-[10px]"></i>
                                </div>
                            </div>

                            <!-- GPS status feedback inside form -->
                            <div class="bg-slate-950/50 border border-slate-800 rounded-2xl p-4 space-y-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-300">Verifikasi Geofence GPS</span>
                                    <span id="gps-status-badge" class="px-2 py-0.5 rounded-full bg-rose-500/10 border border-rose-500/30 text-rose-400 text-[10px] font-semibold">Belum Terdeteksi</span>
                                </div>
                                
                                <div id="distance-feedback-text" class="text-xs text-slate-400 leading-relaxed">
                                    Pilih stasiun kerja terlebih dahulu, kemudian klik deteksi GPS untuk mengevaluasi jarak operasional Anda.
                                </div>

                                <input type="hidden" id="guest-lat" name="latitude" class="gps-lat-input">
                                <input type="hidden" id="guest-lng" name="longitude" class="gps-lng-input">

                                <button type="button" onclick="detectGPSLocation()" class="w-full bg-slate-850 hover:bg-slate-800 border border-slate-800 text-slate-200 font-semibold py-2 px-4 rounded-xl text-xs transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-location-crosshairs text-blue-400"></i> Deteksi Ulang GPS
                                </button>
                            </div>

                            <div class="pt-1">
                                <button type="submit" id="btn-submit-guest" disabled class="w-full bg-slate-800 cursor-not-allowed text-slate-400 font-bold py-2.5 rounded-xl text-sm transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-user-shield"></i> Masuk Sebagai Petugas Tamu
                                </button>
                            </div>
                        </form>

                        <div class="relative my-4 text-center">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-slate-800/80"></div>
                            </div>
                            <span class="relative bg-[#171f30] px-4 text-[10px] font-bold uppercase tracking-widest text-slate-500">ATAU LOGIN</span>
                        </div>

                        <div>
                            <a href="{{ route('google_login') }}" class="w-full flex items-center justify-center gap-3 bg-white hover:bg-slate-100 text-slate-900 font-bold py-2.5 rounded-xl text-sm transition-all shadow-md">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                                </svg>
                                Login dengan Google
                            </a>
                        </div>
                    </div>

                    <!-- 2. OPERATOR / PERMANENT LOGIN TAB -->
                    <div id="form-login" class="tab-content hidden animate__animated animate__fadeIn space-y-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-100 mb-1">Masuk Akun Operator</h2>
                            <p class="text-[11px] text-slate-400">Gunakan akun admin stasiun atau owner terdaftar. Geofence lokasi Anda tetap divalidasi secara otomatis di latar belakang.</p>
                        </div>

                        <form action="{{ route('login') }}" method="POST" class="space-y-4">
                            @csrf
                            
                            <!-- Hidden inputs for coordinates -->
                            <input type="hidden" name="latitude" class="gps-lat-input">
                            <input type="hidden" name="longitude" class="gps-lng-input">

                            <div>
                                <label class="block text-[10px] font-bold text-slate-300 mb-1.5 uppercase tracking-wider">Username atau Email</label>
                                <div class="relative">
                                    <i class="fa-solid fa-user absolute left-4 top-3 text-slate-500"></i>
                                    <input type="text" name="username" required placeholder="Contoh: admin_bandung" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-11 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-300 mb-1.5 uppercase tracking-wider">Kata Sandi</label>
                                <div class="relative">
                                    <i class="fa-solid fa-lock absolute left-4 top-3 text-slate-500"></i>
                                    <input type="password" name="password" required placeholder="••••••••" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-11 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs pt-1">
                                <label class="flex items-center gap-2 cursor-pointer text-slate-400 hover:text-slate-300 select-none">
                                    <input type="checkbox" name="remember" class="w-4 h-4 bg-slate-950/80 border border-slate-800 rounded text-blue-600 focus:ring-0">
                                    <span>Ingat Saya</span>
                                </label>
                            </div>

                            <div class="pt-2">
                                <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold py-2.5 rounded-xl text-sm shadow-lg shadow-blue-500/20 transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-right-to-bracket"></i> Masuk Aplikasi
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- 3. STATION REGISTRATION TAB -->
                    <div id="form-register" class="tab-content hidden animate__animated animate__fadeIn space-y-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-100 mb-1">Daftar Stasiun Baru</h2>
                            <p class="text-[11px] text-slate-400">Daftarkan stasiun Anda untuk memulai uji coba platform asisten announcer.</p>
                        </div>

                        <form action="{{ route('register') }}" method="POST" class="space-y-4">
                            @csrf
                            
                            <div class="bg-slate-950/40 p-4 rounded-xl border border-slate-800/80 space-y-3">
                                <h3 class="text-[10px] font-bold text-blue-400 uppercase tracking-widest">Detail & Lokasi Geofence Stasiun</h3>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Nama Stasiun</label>
                                        <input type="text" name="station_name" required placeholder="Contoh: Stasiun Bandung" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Kode Stasiun</label>
                                        <input type="text" name="station_code" required placeholder="Contoh: BD" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Alamat Fisik</label>
                                    <textarea id="reg-address" name="address" rows="2" placeholder="Alamat lengkap stasiun..." class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all"></textarea>
                                </div>

                                <!-- Leaflet interactive map selector -->
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-300 mb-1.5 uppercase flex justify-between">
                                        <span>Peta Lokasi Stasiun (Drag/Klik Marker)</span>
                                        <button type="button" onclick="getCurrentCoordinates()" class="text-blue-400 hover:text-blue-300 flex items-center gap-1">
                                            <i class="fa-solid fa-compass"></i> Gunakan GPS Perangkat
                                        </button>
                                    </label>
                                    
                                    <!-- Search Address Input -->
                                    <div class="flex gap-2 mb-2">
                                        <input type="text" id="reg-map-search-input" placeholder="Cari nama stasiun, kota, atau alamat..." class="flex-1 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                                        <button type="button" onclick="searchRegAddressCoordinates()" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition-all flex items-center gap-1.5 shrink-0">
                                            <i class="fa-solid fa-magnifying-glass"></i> Cari
                                        </button>
                                    </div>

                                    <div id="register-map" class="h-40 rounded-xl border border-slate-850 overflow-hidden relative" style="min-height: 160px; z-index: 10;"></div>
                                </div>

                                <div class="grid grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Latitude</label>
                                        <input type="number" step="any" id="reg-lat" name="latitude" required readonly class="w-full bg-slate-900 border border-slate-800 rounded-xl py-2 px-3 text-xs text-slate-400 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Longitude</label>
                                        <input type="number" step="any" id="reg-lng" name="longitude" required readonly class="w-full bg-slate-900 border border-slate-800 rounded-xl py-2 px-3 text-xs text-slate-400 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Radius (Meter)</label>
                                        <input type="number" id="reg-radius" name="radius_meter" required value="200" min="50" max="5000" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 transition-all">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Paket Berlangganan</label>
                                    <select name="subscription_plan" required class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 transition-all cursor-pointer">
                                        <option value="MONTHLY">Bulanan (Rp 150.000 / bln) - Free Trial 7 Hari</option>
                                        <option value="YEARLY">Tahunan (Rp 1.500.000 / thn) - Hemat 2 Bulan</option>
                                        <option value="PERMANENT">Permanen (Diskusi Khusus & Aktivasi Owner)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Admin Account Credentials -->
                            <div class="bg-slate-950/40 p-4 rounded-xl border border-slate-800/80 space-y-3">
                                <h3 class="text-[10px] font-bold text-blue-400 uppercase tracking-widest">Kredensial Admin Stasiun</h3>
                                
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Nama Lengkap Admin</label>
                                    <input type="text" name="admin_name" required placeholder="Nama lengkap administrator" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Username</label>
                                        <input type="text" name="admin_username" required placeholder="Contoh: admin_bd" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Email</label>
                                        <input type="email" name="admin_email" required placeholder="admin@bandungstasiun.com" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 placeholder-slate-600 transition-all">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Kata Sandi</label>
                                        <input type="password" name="admin_password" required placeholder="Minimal 6 karakter" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 transition-all">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-300 mb-1 uppercase">Konfirmasi Sandi</label>
                                        <input type="password" name="admin_password_confirmation" required placeholder="Minimal 6 karakter" class="w-full bg-slate-950/80 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-100 transition-all">
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2">
                                <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold py-2.5 rounded-xl text-sm shadow-lg shadow-blue-500/20 transition-all flex items-center justify-center gap-2">
                                    <span>Daftar & Mulai Pembayaran</span>
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- Scripts for UI / Maps / Geofence logic -->
    <script>
        // Modal management
        function showAuthModal(tabId) {
            const modal = document.getElementById('auth-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            switchTab(tabId);
        }

        function closeAuthModal() {
            const modal = document.getElementById('auth-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        // Tab Switching
        function switchTab(tabId) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            
            // Show target content
            const targetContent = document.getElementById('form-' + tabId);
            if (targetContent) {
                targetContent.classList.remove('hidden');
            }

            // Reset tab button states
            document.querySelectorAll('[id^="tab-"]').forEach(el => {
                el.classList.remove('border-blue-500', 'text-blue-400');
                el.classList.add('border-transparent', 'text-slate-400');
            });

            // Set active button state
            const activeTabButton = document.getElementById('tab-' + tabId);
            if (activeTabButton) {
                activeTabButton.classList.remove('border-transparent', 'text-slate-400');
                activeTabButton.classList.add('border-blue-500', 'text-blue-400');
            }

            // Invalidate Map size when register tab is opened
            if (tabId === 'register') {
                setTimeout(() => {
                    initializeRegisterMap();
                    if (regMap) {
                        regMap.invalidateSize();
                    }
                }, 150);
            }
        }

        // LEAFLET REGISTRATION MAP
        let regMap;
        let regMarker;
        let regCircle;

        function initializeRegisterMap() {
            if (regMap) return;

            // Default centered on Jakarta (Monas)
            const defaultLat = -6.1754;
            const defaultLng = 106.8272;

            regMap = L.map('register-map').setView([defaultLat, defaultLng], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap contributors'
            }).addTo(regMap);

            regMarker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(regMap);
            regCircle = L.circle([defaultLat, defaultLng], {
                radius: parseInt(document.getElementById('reg-radius').value) || 200,
                color: '#3b82f6',
                fillColor: '#3b82f6',
                fillOpacity: 0.15
            }).addTo(regMap);

            // Set coordinates
            document.getElementById('reg-lat').value = defaultLat.toFixed(6);
            document.getElementById('reg-lng').value = defaultLng.toFixed(6);

            // Listen drag end
            regMarker.on('dragend', function (e) {
                const position = regMarker.getLatLng();
                updateCoordinatesInputs(position.lat, position.lng);
            });

            // Listen map clicks
            regMap.on('click', function (e) {
                regMarker.setLatLng(e.latlng);
                updateCoordinatesInputs(e.latlng.lat, e.latlng.lng);
            });

            // Update circle radius when input changes
            document.getElementById('reg-radius').addEventListener('input', function() {
                regCircle.setRadius(parseInt(this.value) || 200);
            });
        }

        function updateCoordinatesInputs(lat, lng) {
            document.getElementById('reg-lat').value = lat.toFixed(6);
            document.getElementById('reg-lng').value = lng.toFixed(6);
            if (regCircle) {
                regCircle.setLatLng([lat, lng]);
            }
            if (regMap) {
                regMap.setView([lat, lng]);
            }
        }

        // Get coordinates automatically via geolocation for Registration form
        function getCurrentCoordinates() {
            if (!navigator.geolocation) {
                showAlert('Geolocation Error', 'Geolocation tidak didukung oleh browser Anda.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    if (regMarker) {
                        regMarker.setLatLng([lat, lng]);
                    }
                    updateCoordinatesInputs(lat, lng);
                },
                function(error) {
                    showAlert('Deteksi Lokasi Gagal', 'Gagal mendeteksi lokasi: ' + error.message);
                }
            );
        }

        function searchRegAddressCoordinates() {
            const query = document.getElementById('reg-map-search-input').value.trim();
            if (!query) {
                showAlert('Pencarian Kosong', 'Silakan masukkan nama alamat atau lokasi terlebih dahulu.');
                return;
            }

            const searchBtn = document.querySelector('button[onclick="searchRegAddressCoordinates()"]');
            const originalContent = searchBtn.innerHTML;
            searchBtn.disabled = true;
            searchBtn.innerHTML = '<i class="fa-solid fa-spinner animate-spin"></i> Mencari...';

            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        const result = data[0];
                        const lat = parseFloat(result.lat);
                        const lng = parseFloat(result.lon);

                        updateCoordinatesInputs(lat, lng);
                        
                        if (regMarker) {
                            regMarker.setLatLng([lat, lng]);
                        }

                        const addressField = document.getElementById('reg-address');
                        if (addressField && !addressField.value.trim()) {
                            addressField.value = result.display_name;
                        }
                    } else {
                        showAlert('Lokasi Tidak Ditemukan', 'Lokasi tidak ditemukan. Coba masukkan nama stasiun, kota, atau alamat yang lebih spesifik.');
                    }
                })
                .catch(error => {
                    console.error('Error searching address:', error);
                    showAlert('Koneksi Error', 'Gagal menghubungi layanan pencari lokasi. Periksa koneksi internet Anda.');
                })
                .finally(() => {
                    searchBtn.disabled = false;
                    searchBtn.innerHTML = originalContent;
                });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const regSearchInput = document.getElementById('reg-map-search-input');
            if (regSearchInput) {
                regSearchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        searchRegAddressCoordinates();
                    }
                });
            }
        });

        // GUEST LOGIN BYPASS GEOLOCATION
        let currentLat = null;
        let currentLng = null;

        function detectGPSLocation() {
            const badge = document.getElementById('gps-status-badge');
            const text = document.getElementById('distance-feedback-text');
            
            badge.innerHTML = '<i class="fa-solid fa-arrows-spin fa-spin mr-1"></i>Mencari GPS...';
            badge.className = 'px-2 py-0.5 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 text-[10px] animate-pulse font-semibold';

            if (!navigator.geolocation) {
                badge.textContent = 'Tidak Didukung';
                badge.className = 'px-2 py-0.5 rounded-full bg-rose-500/10 border border-rose-500/30 text-rose-400 text-[10px] font-semibold';
                text.textContent = 'Geolocation tidak didukung oleh browser Anda.';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    currentLat = position.coords.latitude;
                    currentLng = position.coords.longitude;
                    
                    // Update coordinates in inputs for both Guest and Operator Login
                    document.querySelectorAll('.gps-lat-input').forEach(el => el.value = currentLat);
                    document.querySelectorAll('.gps-lng-input').forEach(el => el.value = currentLng);

                    badge.textContent = 'GPS Terdeteksi';
                    badge.className = 'px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-[10px] font-semibold';

                    // Check distance to selected station
                    checkDistanceToSelectedStation();
                },
                (error) => {
                    badge.textContent = 'Deteksi Gagal';
                    badge.className = 'px-2 py-0.5 rounded-full bg-rose-500/10 border border-rose-500/30 text-rose-400 text-[10px] font-semibold';
                    text.textContent = `Gagal memperoleh koordinat GPS: ${error.message}`;
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        function checkDistanceToSelectedStation() {
            const selectEl = document.getElementById('guest-station-select');
            const submitBtn = document.getElementById('btn-submit-guest');
            const text = document.getElementById('distance-feedback-text');
            
            if (!selectEl || selectEl.selectedIndex <= 0) {
                text.textContent = 'Silakan pilih stasiun kerja untuk memvalidasi geofence GPS Anda.';
                submitBtn.disabled = true;
                submitBtn.className = 'w-full bg-slate-800 cursor-not-allowed text-slate-400 font-bold py-2.5 rounded-xl text-sm transition-all flex items-center justify-center gap-2';
                return;
            }

            const selectedOption = selectEl.options[selectEl.selectedIndex];
            const stationLat = parseFloat(selectedOption.getAttribute('data-lat'));
            const stationLng = parseFloat(selectedOption.getAttribute('data-lng'));
            const stationRadius = parseInt(selectedOption.getAttribute('data-radius')) || 200;

            if (isNaN(stationLat) || isNaN(stationLng)) {
                text.textContent = 'Koordinat stasiun ini belum diatur. Hubungi administrator stasiun.';
                submitBtn.disabled = true;
                submitBtn.className = 'w-full bg-slate-800 cursor-not-allowed text-slate-400 font-bold py-2.5 rounded-xl text-sm transition-all flex items-center justify-center gap-2';
                return;
            }

            if (currentLat === null || currentLng === null) {
                text.textContent = 'GPS Anda belum terdeteksi. Silakan klik tombol "Deteksi Ulang GPS" di bawah.';
                submitBtn.disabled = true;
                submitBtn.className = 'w-full bg-slate-800 cursor-not-allowed text-slate-400 font-bold py-2.5 rounded-xl text-sm transition-all flex items-center justify-center gap-2';
                return;
            }

            // Haversine distance formula
            const R = 6371000; // Earth radius in meters
            const dLat = (stationLat - currentLat) * Math.PI / 180;
            const dLon = (stationLng - currentLng) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(currentLat * Math.PI / 180) * Math.cos(stationLat * Math.PI / 180) *
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            const distance = R * c;

            if (distance <= stationRadius) {
                text.innerHTML = `<span class="text-emerald-400 font-bold flex items-center gap-1 mb-1"><i class="fa-solid fa-circle-check"></i> Geofence Cocok!</span> Anda berjarak <strong>${distance.toFixed(1)} meter</strong> dari stasiun. (Maksimum radius: ${stationRadius} meter).`;
                submitBtn.disabled = false;
                submitBtn.className = 'w-full bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold py-2.5 rounded-xl text-sm shadow-lg shadow-blue-500/20 transition-all flex items-center justify-center gap-2';
            } else {
                text.innerHTML = `<span class="text-rose-400 font-bold flex items-center gap-1 mb-1"><i class="fa-solid fa-circle-xmark"></i> Luar Wilayah!</span> Anda berada <strong>${distance.toFixed(1)} meter</strong> di luar wilayah stasiun. (Maksimum radius: ${stationRadius} meter). Akses bypass dinonaktifkan.`;
                submitBtn.disabled = true;
                submitBtn.className = 'w-full bg-slate-800 cursor-not-allowed text-slate-400 font-bold py-2.5 rounded-xl text-sm transition-all flex items-center justify-center gap-2';
            }
        }

        // Initialize listeners and check default session states
        document.addEventListener('DOMContentLoaded', () => {
            const selectEl = document.getElementById('guest-station-select');
            if (selectEl) {
                selectEl.addEventListener('change', checkDistanceToSelectedStation);
            }
            
            // Automatically capture location on load for standard Operator & Guest forms
            detectGPSLocation();

            // Auto-open modal if there are errors or success session flashes
            let activeTab = 'guest'; // default
            let openModal = false;

            @if ($errors->any())
                openModal = true;
                @if ($errors->has('station_name') || $errors->has('station_code') || $errors->has('admin_username') || $errors->has('admin_email') || $errors->has('admin_password'))
                    activeTab = 'register';
                @elseif ($errors->has('username') || $errors->has('password'))
                    activeTab = 'login';
                @endif
            @elseif (session('error'))
                openModal = true;
                if ("{{ session('error') }}".includes("Akses Guest") || "{{ session('error') }}".includes("tamu") || "{{ session('error') }}".includes("GPS")) {
                    activeTab = 'guest';
                } else {
                    activeTab = 'login';
                }
            @elseif (session('success'))
                openModal = true;
            @endif

            if (openModal) {
                showAuthModal(activeTab);
            }
        });
    </script>

    <!-- GLOBAL CONFIRM MODAL -->
    <div id="global-confirm-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-950/85 backdrop-blur-sm animate__animated animate__fadeIn">
        <div class="glass-panel max-w-lg w-full rounded-3xl p-6 shadow-2xl border border-slate-800/80 animate__animated animate__zoomIn">
            <div class="flex items-start gap-4 mb-6">
                <div id="global-confirm-icon-wrap" class="w-12 h-12 rounded-2xl flex items-center justify-center bg-red-950/40 border border-red-900/50 text-red-400 shrink-0">
                    <i id="global-confirm-icon" class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="global-confirm-title" class="text-xl font-extrabold text-white leading-tight">Konfirmasi</h3>
                    <p id="global-confirm-message" class="text-sm text-slate-400 mt-2 leading-relaxed">Apakah Anda yakin?</p>
                </div>
            </div>
            <div class="flex justify-end gap-3">
                <button id="global-confirm-cancel" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition">
                    Batal
                </button>
                <button id="global-confirm-submit" class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-red-500/10">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <script>
        window.__confirmAction = null;

        window.openConfirmModal = function(options = {}) {
            const modal = document.getElementById('global-confirm-modal');
            const title = document.getElementById('global-confirm-title');
            const message = document.getElementById('global-confirm-message');
            const confirmBtn = document.getElementById('global-confirm-submit');
            const cancelBtn = document.getElementById('global-confirm-cancel');
            const iconWrap = document.getElementById('global-confirm-icon-wrap');
            const icon = document.getElementById('global-confirm-icon');

            if (!modal || !title || !message || !confirmBtn || !iconWrap || !icon) return;

            window.__confirmAction = typeof options.onConfirm === 'function' ? options.onConfirm : null;
            title.innerText = options.title || 'Konfirmasi';
            message.innerText = options.message || 'Apakah Anda yakin?';
            confirmBtn.innerText = options.confirmText || 'Mengerti';

            if (options.hideCancel) {
                if (cancelBtn) cancelBtn.classList.add('hidden');
            } else {
                if (cancelBtn) cancelBtn.classList.remove('hidden');
            }

            const isDanger = options.type !== 'primary';
            iconWrap.className = isDanger
                ? 'w-12 h-12 rounded-2xl flex items-center justify-center bg-red-950/40 border border-red-900/50 text-red-400 shrink-0'
                : 'w-12 h-12 rounded-2xl flex items-center justify-center bg-blue-950/40 border border-blue-900/50 text-blue-400 shrink-0';
            icon.className = isDanger
                ? 'fa-solid fa-triangle-exclamation text-lg'
                : 'fa-solid fa-circle-question text-lg';
            confirmBtn.className = isDanger
                ? 'px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-red-500/10'
                : 'px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-blue-500/10';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeConfirmModal = function() {
            const modal = document.getElementById('global-confirm-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.__confirmAction = null;
        };

        window.showAlert = function(title, message, type = 'danger') {
            window.openConfirmModal({
                title: title,
                message: message,
                confirmText: 'Mengerti',
                type: type,
                hideCancel: true
            });
        };

        document.addEventListener('DOMContentLoaded', () => {
            const confirmModal = document.getElementById('global-confirm-modal');
            const cancelBtn = document.getElementById('global-confirm-cancel');
            const submitBtn = document.getElementById('global-confirm-submit');

            if (confirmModal) {
                confirmModal.addEventListener('click', function (event) {
                    if (event.target === confirmModal) {
                        window.closeConfirmModal();
                    }
                });
            }

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function () {
                    window.closeConfirmModal();
                });
            }

            if (submitBtn) {
                submitBtn.addEventListener('click', function () {
                    const action = window.__confirmAction;
                    window.closeConfirmModal();
                    if (typeof action === 'function') {
                        action();
                    }
                });
            }
        });
    </script>

</body>
</html>
