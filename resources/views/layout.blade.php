<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $settings['station_name'] ?? 'Maruka Central Station' }} - Maruka Announcer</title>
    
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
    
    <!-- Tailwind Asset -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-radial-gradient: radial-gradient(circle at top, #1e293b, #0f172a, #020617);
        }
        .glass {
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-primary {
            background: rgba(30, 41, 59, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(59, 130, 246, 0.3);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(59, 130, 246, 0.5);
        }
    </style>
</head>
<body class="h-full overflow-hidden flex flex-col antialiased">

    <!-- FIRST LAUNCH MODAL -->
    <div id="first-launch-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 sm:p-8 overflow-y-auto bg-slate-950/95 backdrop-blur-md animate__animated animate__fadeIn">
        <div class="glass-primary max-w-2xl w-full rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden flex flex-col items-center text-center animate__animated animate__zoomIn my-auto">
            <div class="absolute -right-16 -top-16 w-48 h-48 bg-blue-600/10 rounded-full blur-3xl"></div>
            <div class="absolute -left-16 -bottom-16 w-48 h-48 bg-blue-600/10 rounded-full blur-3xl"></div>
            
            <!-- Logo & Title -->
            <div class="w-20 h-20 bg-gradient-to-tr from-blue-600 to-cyan-400 rounded-2xl flex items-center justify-center shadow-lg shadow-blue-500/20 mb-6 overflow-hidden">
                <img src="{{ asset('images/icon.png') }}" class="w-full h-full object-cover animate-pulse" alt="Maruka Icon">
            </div>
            
            <h1 class="text-3xl font-extrabold tracking-tight bg-gradient-to-r from-blue-400 to-cyan-300 bg-clip-text text-transparent">
                MARUKA ANNOUNCER
            </h1>
            <p class="text-sm font-semibold text-blue-400 mb-2">Version 1.0.0 (L12 Production)</p>
            <p class="text-slate-300 text-sm max-w-lg mb-6 leading-relaxed">
                Smart operations terminal for railway station controllers. Built to simplify announcer queues, auto-play waiting music, and trigger immediate warnings.
            </p>
            
            <!-- Guides and Keyboard Shortcuts -->
            <div class="w-full text-left bg-slate-900/60 border border-slate-800 rounded-2xl p-5 mb-8">
                <h3 class="font-bold text-slate-100 text-sm mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-keyboard text-blue-400"></i> Keyboard Operations & Shortcuts
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 text-xs">
                    <div class="flex items-center gap-2">
                        <kbd class="px-2 py-1 bg-slate-800 rounded border border-slate-700 text-slate-200">F1</kbd>
                        <span class="text-slate-300">Mulai Announce</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <kbd class="px-2 py-1 bg-slate-800 rounded border border-slate-700 text-slate-200">F2</kbd>
                        <span class="text-slate-300">Selesai Announce</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <kbd class="px-2 py-1 bg-slate-800 rounded border border-slate-700 text-slate-200">F3</kbd>
                        <span class="text-slate-300">Keberangkatan Kereta</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <kbd class="px-2 py-1 bg-slate-800 rounded border border-slate-700 text-slate-200">SPACE</kbd>
                        <span class="text-slate-300">Play / Pause Music</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <kbd class="px-2 py-1 bg-slate-800 rounded border border-slate-700 text-slate-200">ESC</kbd>
                        <span class="text-red-400 font-bold">EMERGENCY STOP</span>
                    </div>
                </div>
                
                <h3 class="font-bold text-slate-100 text-sm mt-4 mb-2 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-blue-400"></i> Smart Lock Workflow
                </h3>
                <p class="text-[11px] text-slate-400 leading-normal">
                    When **Safe Mode** is ON, the system blocks incorrect operational steps. Announcer triggers must go in sequence: **Mulai Announce** &rarr; **Selesai Announce** &rarr; **Keberangkatan**.
                </p>
            </div>
            
            <button id="btn-close-welcome" class="w-full py-4 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-500 hover:to-blue-600 text-white font-bold rounded-2xl transition duration-300 shadow-lg shadow-blue-500/25 active:scale-[0.98]">
                Mulai Operasional
            </button>
        </div>
    </div>

    <!-- MAIN CONTAINER -->
    <div class="flex-1 flex overflow-hidden">
        
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-sm hidden md:hidden"></div>

        <!-- SIDEBAR -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-slate-900 border-r border-slate-800 flex flex-col justify-between select-none transition-transform duration-300 ease-in-out -translate-x-full md:translate-x-0 md:static">
            <div>
                <!-- Brand Header -->
                <div class="p-6 flex items-center gap-3 border-b border-slate-800/80">
                    <div class="w-10 h-10 bg-gradient-to-tr from-blue-600 to-cyan-400 rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/10 overflow-hidden">
                        <img src="{{ asset('images/icon.png') }}" class="w-full h-full object-cover" alt="Maruka Icon">
                    </div>
                    <div>
                        <h2 class="font-black tracking-tight text-white leading-none">MARUKA</h2>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Announcer system</span>
                    </div>
                </div>
                
                <!-- Nav Menu Links -->
                <nav class="p-4 space-y-1">
                    @if(Auth::user() && Auth::user()->isOwner())
                        <div class="px-4 pt-2 pb-1 text-[10px] uppercase font-bold text-amber-500 tracking-wider">Control Center (BCC)</div>
                        <a href="{{ route('owner.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('owner.dashboard') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-chart-line text-lg"></i> Dashboard Owner
                        </a>
                        <a href="{{ route('owner.stations') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('owner.stations') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-network-wired text-lg"></i> Kelola Stasiun
                        </a>
                        <a href="{{ route('owner.users') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('owner.users') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-users-gear text-lg"></i> Kelola User Global
                        </a>
                        <a href="{{ route('owner.invoices') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('owner.invoices') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-file-invoice-dollar text-lg"></i> Tagihan & Lisensi
                        </a>
                        <a href="{{ route('owner.settings') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('owner.settings') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-screwdriver-wrench text-lg"></i> Setting Owner
                        </a>
                        <a href="{{ route('owner.audit_logs') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('owner.audit_logs') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-clock-rotate-left text-lg"></i> Log Audit Global
                        </a>
                        <a href="{{ route('bugs.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('bugs.index') ? 'bg-amber-600 text-white shadow-lg shadow-amber-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-triangle-exclamation text-lg"></i> Laporan Bug
                        </a>
                        <div class="h-px bg-slate-800 my-2"></div>
                    @endif

                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('dashboard') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-gauge-high text-lg"></i> Dashboard
                    </a>
                    <a href="{{ route('playlists.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('playlists.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-music text-lg"></i> Playlists
                    </a>
                    <a href="{{ route('soundboard.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('soundboard.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-volume-high text-lg"></i> Soundboard
                    </a>
                    <a href="{{ route('announcer.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('announcer.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-bullhorn text-lg"></i> Announcer Audio
                    </a>
                    <a href="{{ route('history.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('history.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-clock-rotate-left text-lg"></i> Audit Logs
                    </a>
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('settings.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-sliders text-lg"></i> Settings
                    </a>
                    <a href="{{ route('bugs.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('bugs.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-triangle-exclamation text-lg"></i> Laporan Bug
                    </a>
                    @if(Auth::user() && Auth::user()->isAdmin())
                        <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('users.index') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                            <i class="fa-solid fa-users text-lg"></i> User Management
                        </a>
                    @endif
                    @if(Auth::user() && Auth::user()->isAdmin())
                    <a href="{{ route('billing.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition {{ Route::is('billing.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-credit-card text-lg"></i> Billing & Lisensi
                    </a>
                    @endif
                </nav>
            </div>
            
            <!-- User Footer Status -->
            <div class="h-20 px-6 border-t border-slate-850 bg-slate-950/40 flex items-center justify-between">
                <div class="flex items-center gap-3 px-2 overflow-hidden">
                    <div class="w-10 h-10 bg-slate-800 rounded-full flex items-center justify-center text-blue-400 border border-slate-700 shrink-0 overflow-hidden">
                        @if(Auth::user() && Auth::user()->avatar_url)
                            <img src="{{ Auth::user()->avatar_url }}" alt="Avatar" class="w-full h-full object-cover">
                        @else
                            <i class="fa-solid fa-user-circle text-2xl"></i>
                        @endif
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-bold text-white truncate leading-none mb-1">{{ Auth::user() ? Auth::user()->name : 'Guest Operator' }}</p>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-slate-800 text-blue-400 border border-slate-700">
                            {{ Auth::user() ? Auth::user()->role->name : 'guest' }}
                        </span>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-rose-400 p-2" title="Keluar">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </aside>

        <!-- CONTENT AREA -->
        <main class="flex-1 flex flex-col bg-slate-950 overflow-hidden relative">
            <!-- Header bar -->
            <header class="h-16 border-b border-slate-900 px-4 md:px-8 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button id="btn-toggle-sidebar" class="text-slate-450 hover:text-white p-2 hover:bg-slate-900 rounded-xl focus:outline-none" title="Toggle Sidebar">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <h2 class="text-sm md:text-lg font-bold text-white tracking-tight flex items-center gap-2 md:gap-3">
                        <span id="header-page-title">@yield('page_title', 'Operator Dashboard')</span>
                    </h2>
                </div>
                
                <!-- Safe Mode & Station status indicators -->
                <div class="flex items-center gap-4">
                    <!-- Station Indicator -->
                    @php
                        $activeStation = app(\App\Tenancy\TenantManager::class)->getTenant();
                    @endphp
                    <span id="geofence-countdown-badge" class="hidden items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/10 border border-rose-500/30 text-rose-300"></span>
                    <span class="text-xs font-semibold text-slate-400 hidden sm:inline flex items-center gap-2">
                        <i class="fa-solid fa-network-wired text-blue-500"></i> 
                        <span id="header-station-name">{{ $activeStation ? $activeStation->name : 'Maruka Central Platform' }}</span>
                    </span>
                    
                    <!-- Safe Mode Global Indicator Toggle -->
                    <div class="flex items-center gap-2 bg-slate-900 border border-slate-800 rounded-full px-3 py-1.5">
                        <span class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Safe Mode</span>
                        <button id="global-safe-mode-toggle" class="relative inline-flex h-5 w-10 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-blue-600" role="switch" aria-checked="true">
                            <span aria-hidden="true" class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out translate-x-5"></span>
                        </button>
                    </div>
                </div>
            </header>
            
            <!-- Main Sub-View Content -->
            <!-- Keep bottom padding for the sticky audio bar; do not add right padding so player stays below -->
            <div id="main-content-container" class="flex-1 overflow-y-auto p-4 md:p-8 pb-32">
                @yield('content')
            </div>

            @if(Auth::check() && (!Auth::user()->isOwner() || session()->has('selected_station_id')))
            <!-- 3. STICKY TACTILE AUDIO CONTROL PLAYER BAR -->
            <!-- Bottom bar across all viewports. Outer container passes through pointer events except interactive children. -->
            <div id="audio-player-bar" class="fixed bottom-0 right-0 left-0 bg-slate-900/90 backdrop-blur-md border-t border-slate-850 h-20 md:h-20 px-2 sm:px-4 z-30 pointer-events-none">
                <div class="flex items-center justify-between h-full w-full select-none pointer-events-none">

                <!-- Absolute Top Progress Bar -->
                <div id="player-progress-container" class="absolute top-0 left-0 right-0 h-1 bg-slate-800 cursor-pointer overflow-hidden group pointer-events-auto">
                    <div id="player-progress-bar" class="h-full bg-blue-500 w-0 transition-all duration-300"></div>
                </div>
                
                <!-- Song Info -->
                <div class="flex items-center gap-2 md:gap-3 w-[30%] sm:w-1/3 md:w-1/3 min-w-0 md:justify-start md:text-left md:px-3">
                    <img id="player-thumb" src="/images/default-album.png" alt="Cover" class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 rounded-lg sm:rounded-xl border border-slate-800 object-cover bg-slate-950 error-image-fallback shrink-0 pointer-events-auto">
                    <div class="overflow-hidden min-w-0 flex-1">
                        <!-- Marquee title wrapper -->
                        <div id="player-title-marquee" class="marquee-container mb-1">
                            <span id="player-title" class="marquee-content text-[10px] sm:text-xs md:text-sm font-bold text-white leading-none">Not Playing</span>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-1.5 text-slate-400">
                            <span id="player-artist" class="text-[9px] sm:text-[10px] md:text-xs text-slate-400 truncate block">No track in active deck</span>
                            <span class="text-[8px] sm:text-[9px] text-slate-650">•</span>
                            <span id="player-duration-combined" class="text-[9px] sm:text-[10px] md:text-xs font-bold text-slate-400 whitespace-nowrap">
                                <span id="player-time-current">00:00</span>/<span id="player-time-total">00:00</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Playback Controls -->
                <div class="flex items-center justify-end md:justify-center gap-1 sm:gap-2 md:gap-4 w-[38%] sm:w-1/3 md:w-2/4 md:w-full md:justify-center">
                    <button id="player-prev-btn" class="w-8 h-8 sm:w-10 sm:h-10 text-slate-400 hover:text-blue-400 hover:bg-slate-800/80 hover:scale-110 active:scale-95 rounded-full flex items-center justify-center transition-all duration-200 focus:outline-none pointer-events-auto cursor-pointer" title="Previous Track">
                        <i class="fa-solid fa-backward text-xs sm:text-sm md:text-lg"></i>
                    </button>
                    <button id="player-play-btn" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-emerald-650 hover:bg-emerald-600 text-white rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none pointer-events-auto" title="Play/Pause">
                        <i id="player-play-icon" class="fa-solid fa-play text-xs sm:text-sm md:text-lg ml-0.5"></i>
                    </button>
                    <button id="player-play-queue-btn" onclick="window.togglePlayPause()" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-blue-600 hover:bg-blue-500 text-white rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none pointer-events-auto" title="Play Queue">
                        <i class="fa-solid fa-circle-play text-xs sm:text-sm md:text-lg"></i>
                    </button>
                    <button id="player-stop-end-btn" type="button" onclick="window.toggleStopOnEnd()" class="relative z-50 w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-slate-800 text-slate-400 rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none opacity-40 cursor-not-allowed pointer-events-auto" title="Stop on End">
                        <i class="fa-solid fa-circle-stop text-xs sm:text-sm md:text-lg"></i>
                    </button>
                    <button id="player-next-btn" class="w-8 h-8 sm:w-10 sm:h-10 text-slate-400 hover:text-blue-400 hover:bg-slate-800/80 hover:scale-110 active:scale-95 rounded-full flex items-center justify-center transition-all duration-200 focus:outline-none pointer-events-auto cursor-pointer" title="Next Track">
                        <i class="fa-solid fa-forward text-xs sm:text-sm md:text-lg"></i>
                    </button>
                </div>

                <!-- Sound Status Indicators / Volume -->
                <div class="flex items-center justify-end gap-1 sm:gap-1.5 md:gap-4 w-[30%] sm:w-1/3 md:w-1/4 relative md:w-full md:justify-center">
                    <!-- Shuffle Button -->
                    <button id="player-shuffle-btn" class="text-slate-400 hover:text-white p-1 transition focus:outline-none pointer-events-auto" title="Shuffle Off">
                        <i class="fa-solid fa-shuffle text-xs sm:text-sm md:text-base"></i>
                    </button>

                    <!-- Loop Button -->
                    <button id="player-loop-btn" onclick="toggleLoop()" class="text-slate-400 hover:text-white p-1 transition focus:outline-none pointer-events-auto" title="Loop Track">
                        <i class="fa-solid fa-repeat text-xs sm:text-sm md:text-base"></i>
                    </button>

                    <!-- Desktop: inline volume slider -->
                    <div class="hidden md:flex items-center gap-2 text-slate-450 pointer-events-auto">
                        <i class="fa-solid fa-volume-low text-xs"></i>
                        <input type="range" id="player-volume-slider" min="0" max="100" value="50" class="w-20 accent-blue-500 h-1 bg-slate-800 rounded-lg appearance-none cursor-pointer">
                        <i class="fa-solid fa-volume-high text-xs"></i>
                    </div>

                    <!-- Mobile/Tablet: volume icon button that opens popover -->
                    <button id="player-volume-btn" class="md:hidden text-slate-400 hover:text-white p-1 transition focus:outline-none pointer-events-auto" title="Volume">
                        <i class="fa-solid fa-volume-high text-xs sm:text-sm"></i>
                    </button>

                    <!-- Volume Popover (shown on mobile click) -->
                    <div id="volume-popover" class="volume-popover popover-hidden md:hidden pointer-events-auto">
                        <i class="fa-solid fa-volume-low text-[10px] text-slate-400"></i>
                        <input type="range" id="player-volume-slider-mobile" min="0" max="100" value="50" class="w-24 accent-blue-500 h-1 bg-slate-700 rounded-lg appearance-none cursor-pointer">
                        <i class="fa-solid fa-volume-high text-[10px] text-slate-400"></i>
                    </div>

                    <!-- Deck status: dot on mobile, text badge on desktop -->
                    <span id="indicator-deck-dot" class="deck-status-dot dot-empty md:hidden"></span>
                    <div id="indicator-deck-type" class="hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider whitespace-nowrap">
                        DECK EMPTY
                    </div>
                </div>
            </div>
            @endif
        </main>
    </div>

    <!-- TOAST ALERTS CONTAINER -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none"></div>

    <!-- GLOBAL LOADING OVERLAY -->
    <div id="global-loading-overlay" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/85 backdrop-blur-sm">
        <div class="glass-primary w-full max-w-sm rounded-3xl p-6 shadow-2xl text-center animate__animated animate__fadeIn">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-blue-600/10 border border-blue-500/20 flex items-center justify-center mb-4">
                <i class="fa-solid fa-spinner animate-spin text-2xl text-blue-400"></i>
            </div>
            <h3 id="global-loading-title" class="text-lg font-bold text-white mb-1">Loading</h3>
            <p id="global-loading-message" class="text-sm text-slate-400">Please wait...</p>
        </div>
    </div>

    <!-- GLOBAL CONFIRM MODAL -->
    <div id="global-confirm-modal" class="fixed inset-0 z-[61] hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/85 backdrop-blur-sm animate__animated animate__fadeIn">
        <div class="glass-primary max-w-lg w-full rounded-3xl p-6 shadow-2xl animate__animated animate__zoomIn my-auto">
            <div class="flex items-start gap-4 mb-6">
                <div id="global-confirm-icon-wrap" class="w-12 h-12 rounded-2xl flex items-center justify-center bg-red-950/40 border border-red-900/50 text-red-400 shrink-0">
                    <i id="global-confirm-icon" class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="global-confirm-title" class="text-xl font-extrabold text-white leading-tight">Confirm Action</h3>
                    <p id="global-confirm-message" class="text-sm text-slate-400 mt-2 leading-relaxed">Are you sure?</p>
                </div>
            </div>
            <div class="flex justify-end gap-3">
                <button id="global-confirm-cancel" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition">
                    Cancel
                </button>
                <button id="global-confirm-submit" class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-red-500/10">
                    Confirm
                </button>
            </div>
        </div>
    </div>

    <!-- GLOBAL GEOFENCE STATUS MODAL -->
    <div id="global-geofence-modal" class="fixed inset-0 z-[62] hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/85 backdrop-blur-sm animate__animated animate__fadeIn">
        <div class="glass-primary max-w-lg w-full rounded-3xl p-6 shadow-2xl animate__animated animate__zoomIn border border-rose-500/30 my-auto">
            <div class="flex items-start gap-4 mb-6">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-rose-950/40 border border-rose-900/50 text-rose-400 shrink-0">
                    <i class="fa-solid fa-location-crosshairs text-lg"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="global-geofence-title" class="text-xl font-extrabold text-white leading-tight">Anda di luar area stasiun</h3>
                    <p id="global-geofence-message" class="text-sm text-slate-300 mt-2 leading-relaxed">Anda masih memiliki waktu toleransi sebelum sistem mengakhiri sesi.</p>
                </div>
            </div>
            <div id="global-geofence-countdown" class="mb-5 p-3 rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-300 font-semibold"></div>
            <button id="global-geofence-ok" class="w-full px-4 py-2.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-rose-500/10">
                Oke
            </button>
        </div>
    </div>

    <!-- HIDDEN YOUTUBE IFRAME PLAYER FOR AUDIO API BRIDGING -->
    <div id="yt-player-container" class="fixed bottom-0 right-0 w-1 h-1 pointer-events-none overflow-hidden" style="opacity: 0.001; z-index: -9999;">
        <div id="hidden-youtube-player"></div>
    </div>

    <!-- Global Javascript Variables and Iframe API Loader -->
    <script>
        @php
            $geofenceGraceMinutes = 60;
            if (Auth::check() && Auth::user() && !Auth::user()->isOwner()) {
                $tenant = app(\App\Tenancy\TenantManager::class)->getTenant() ?: Auth::user()->station;
                if ($tenant) {
                    $geofenceGraceMinutes = (int) $tenant->getSetting('geofence_grace_minutes', '60');
                    $geofenceGraceMinutes = max(1, min(1440, $geofenceGraceMinutes));
                }
            }
            $settingsService = app(\App\Services\SettingsService::class);
            $audioFadeInDuration = $settingsService->getAudioFadeInDuration();
            $audioFadeOutDuration = $settingsService->getAudioFadeOutDuration();

            // Resolve AnnouncerService and fetch active tracks
            $announcerService = app(\App\Services\AnnouncerService::class);
            $activeStart = $announcerService->getActiveAudio('START_ANNOUNCE');
            $activeEnd = $announcerService->getActiveAudio('END_ANNOUNCE');
            $activeDeparture = $announcerService->getActiveAudio('DEPARTURE');
        @endphp

        // Store user role and state on window
        window.Maruka = {
            userId: {{ Auth::id() ?? 0 }},
            role: "{{ Auth::user() && Auth::user()->role ? Auth::user()->role->name : 'guest' }}",
            safeMode: {{ App\Models\Setting::getValue('safe_mode', '1') === '1' ? 'true' : 'false' }},
            stationId: {{ $activeStation ? $activeStation->id : 0 }},
            stationCode: "{{ $activeStation ? $activeStation->code : '' }}",
            geofenceGraceMinutes: {{ $geofenceGraceMinutes }},
            activeAudio: null,
            audioQueue: [],
            currentQueueIndex: -1,
            isSongPlaying: false,
            isLoopActive: false,
            stationName: "{{ App\Models\Setting::getValue('station_name', 'Maruka Central Station') }}",
            audioFadeInDuration: {{ $audioFadeInDuration }},
            audioFadeOutDuration: {{ $audioFadeOutDuration }},
            recommendationsLimit: {{ (int) App\Models\Setting::getValue('recommendations_count', '5') }},
            announcerPaths: {
                START_ANNOUNCE: "{{ $activeStart ? $activeStart->file_path : '' }}",
                END_ANNOUNCE: "{{ $activeEnd ? $activeEnd->file_path : '' }}",
                DEPARTURE: "{{ $activeDeparture ? $activeDeparture->file_path : '' }}"
            }
        };


        window.__confirmAction = null;

        window.showLoadingOverlay = function(message = 'Please wait...') {
            const overlay = document.getElementById('global-loading-overlay');
            const title = document.getElementById('global-loading-title');
            const msg = document.getElementById('global-loading-message');
            if (!overlay) return;
            if (title) title.innerText = 'Loading';
            if (msg) msg.innerText = message;
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
        };

        window.hideLoadingOverlay = function() {
            const overlay = document.getElementById('global-loading-overlay');
            if (!overlay) return;
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
        };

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
            title.innerText = options.title || 'Confirm Action';
            message.innerText = options.message || 'Are you sure?';
            confirmBtn.innerText = options.confirmText || 'Confirm';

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

        // Initialize shuffle button state and persist preference
        document.addEventListener('DOMContentLoaded', function () {
            try {
                window.Maruka = window.Maruka || {};
                const shuffleKey = 'maruka_shuffle_active';
                // read persisted state
                const saved = localStorage.getItem(shuffleKey);
                window.Maruka.isShuffleActive = (saved === '1');

                const shuffleBtn = document.getElementById('player-shuffle-btn');
                if (shuffleBtn) {
                    // reflect initial state
                    if (window.Maruka.isShuffleActive) {
                        shuffleBtn.classList.remove('text-slate-400', 'text-slate-450');
                        shuffleBtn.classList.add('text-blue-500');
                        shuffleBtn.title = 'Shuffle: On';
                    } else {
                        shuffleBtn.classList.remove('text-blue-500');
                        shuffleBtn.classList.add('text-slate-400');
                        shuffleBtn.title = 'Shuffle: Off';
                    }

                    shuffleBtn.addEventListener('click', function () {
                        window.Maruka.isShuffleActive = !window.Maruka.isShuffleActive;
                        localStorage.setItem(shuffleKey, window.Maruka.isShuffleActive ? '1' : '0');
                        if (window.Maruka.isShuffleActive) {
                            this.classList.remove('text-slate-400', 'text-slate-450');
                            this.classList.add('text-blue-500');
                        } else {
                            this.classList.remove('text-blue-500');
                            this.classList.add('text-slate-400');
                        }
                        this.title = window.Maruka.isShuffleActive ? 'Shuffle: On' : 'Shuffle: Off';
                        if (typeof showToast === 'function') showToast('Shuffle ' + (window.Maruka.isShuffleActive ? 'On' : 'Off'), '', 'info');
                    });
                }

                // Wrap playNextSong to implement shuffle
                function wrapPlayNext() {
                    if (typeof window.playNextSong !== 'function') return;
                    if (window.__maruka_orig_playNext) return;
                    window.__maruka_orig_playNext = window.playNextSong;
                    window.playNextSong = function () {
                        if (window.Maruka && window.Maruka.isShuffleActive) {
                            // fetch next queue and pick random
                            axios.get('/api/queue').then(function (res) {
                                const next = (res.data && res.data.next_queue) ? res.data.next_queue : [];
                                if (next.length > 0) {
                                    const idx = Math.floor(Math.random() * next.length);
                                    const item = next[idx];
                                    try { playQueueItem(item.id, item.song.ytmusic_id, item.song.title, item.song.artist, item.song.thumbnail, item.song.duration); } catch (e) { window.__maruka_orig_playNext(); }
                                } else {
                                    window.__maruka_orig_playNext();
                                }
                            }).catch(function () { window.__maruka_orig_playNext(); });
                        } else {
                            window.__maruka_orig_playNext();
                        }
                    }
                }

                wrapPlayNext();
                setTimeout(wrapPlayNext, 1000);
            } catch (e) { console.error('Shuffle init error', e); }
        });

        window.confirmSubmit = function(formElement, title, message, type = 'danger') {
            window.openConfirmModal({
                title: title,
                message: message,
                confirmText: 'Ya, Lanjutkan',
                type: type,
                onConfirm: function() {
                    formElement.submit();
                }
            });
            return false;
        };
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // --- WELCOME EXPERIENCE MODAL HANDLERS ---
            const firstLaunchModal = document.getElementById('first-launch-modal');
            const btnCloseWelcome = document.getElementById('btn-close-welcome');
            
            if (firstLaunchModal && btnCloseWelcome) {
                if (!localStorage.getItem('maruka_first_launch_dismissed')) {
                    firstLaunchModal.classList.remove('hidden');
                } else {
                    // Welcome already dismissed, initialize YouTube API immediately
                    if (typeof initYoutubePlayerAPI === 'function') {
                        initYoutubePlayerAPI();
                    }
                }
                
                btnCloseWelcome.addEventListener('click', function () {
                    localStorage.setItem('maruka_first_launch_dismissed', 'true');
                    firstLaunchModal.classList.add('animate__fadeOut');
                    setTimeout(() => {
                        firstLaunchModal.classList.add('hidden');
                        firstLaunchModal.classList.remove('animate__fadeOut');
                    }, 500);
                    
                    // Trigger auto-initialization of YouTube Iframe if ready
                    if (typeof initYoutubePlayerAPI === 'function') {
                        initYoutubePlayerAPI();
                    }
                });
            } else {
                // If welcome elements are not present, initialize API directly
                if (typeof initYoutubePlayerAPI === 'function') {
                    initYoutubePlayerAPI();
                }
            }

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
