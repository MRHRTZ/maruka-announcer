@extends('layout')

@section('page_title')
    <i class="fa-solid fa-gauge-high text-blue-500"></i> Operation Terminal
@endsection

@section('content')
<div class="space-y-6">

    <!-- 1. OPERATIONAL CONTROL PANEL (TACTILE BUTTONS) -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <!-- Mulai Announce -->
        <button id="btn-mulai" class="relative group bg-slate-900 border border-slate-800 hover:border-blue-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]">
            <div class="absolute inset-0 bg-gradient-to-br from-blue-600/10 to-transparent opacity-0 group-hover:opacity-100 transition duration-300"></div>
            <div class="flex items-center justify-between w-full z-10">
                <span class="w-10 h-10 md:w-12 md:h-12 bg-blue-950 text-blue-400 border border-blue-800/80 rounded-2xl flex items-center justify-center text-lg md:text-xl font-bold group-hover:scale-110 transition duration-300">
                    <i class="fa-solid fa-bullhorn"></i>
                </span>
                <span id="lock-mulai" class="text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-emerald-400 bg-emerald-950/40 border border-emerald-900/50">
                    Active
                </span>
            </div>
            <div class="z-10">
                <p class="text-slate-400 text-[10px] md:text-xs font-bold uppercase tracking-wider mb-0.5 md:mb-1">Step 1 &bull; F1 Key</p>
                <h3 class="text-lg md:text-xl font-extrabold text-white tracking-tight">Mulai Announce</h3>
                <span class="text-[10px] md:text-xs text-slate-500 block truncate mt-0.5 md:mt-1" id="name-start">{{ $startAnnouncer ? $startAnnouncer->name : 'No active file' }}</span>
            </div>
        </button>

        <!-- Selesai Announce -->
        <button id="btn-selesai" class="relative group bg-slate-900 border border-slate-800 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden opacity-50 cursor-not-allowed active:scale-[0.98]" disabled>
            <div class="absolute inset-0 bg-gradient-to-br from-emerald-600/10 to-transparent opacity-0 group-hover:opacity-100 transition duration-300"></div>
            <div class="flex items-center justify-between w-full z-10">
                <span class="w-10 h-10 md:w-12 md:h-12 bg-slate-950 text-slate-400 border border-slate-800 rounded-2xl flex items-center justify-center text-lg md:text-xl font-bold group-hover:scale-110 transition duration-300">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <span id="lock-selesai" class="text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-slate-500 bg-slate-950/80 border border-slate-800">
                    Locked
                </span>
            </div>
            <div class="z-10">
                <p class="text-slate-400 text-[10px] md:text-xs font-bold uppercase tracking-wider mb-0.5 md:mb-1">Step 2 &bull; F2 Key</p>
                <h3 class="text-lg md:text-xl font-extrabold text-white tracking-tight">Selesai Announce</h3>
                <span class="text-[10px] md:text-xs text-slate-500 block truncate mt-0.5 md:mt-1" id="name-end">{{ $endAnnouncer ? $endAnnouncer->name : 'No active file' }}</span>
            </div>
        </button>

        <!-- Keberangkatan -->
        <button id="btn-keberangkatan" class="relative group bg-slate-900 border border-slate-800 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden opacity-50 cursor-not-allowed active:scale-[0.98]" disabled>
            <div class="absolute inset-0 bg-gradient-to-br from-purple-600/10 to-transparent opacity-0 group-hover:opacity-100 transition duration-300"></div>
            <div class="flex items-center justify-between w-full z-10">
                <span class="w-10 h-10 md:w-12 md:h-12 bg-slate-950 text-slate-400 border border-slate-800 rounded-2xl flex items-center justify-center text-lg md:text-xl font-bold group-hover:scale-110 transition duration-300">
                    <i class="fa-solid fa-train"></i>
                </span>
                <span id="lock-keberangkatan" class="text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-slate-500 bg-slate-950/80 border border-slate-800">
                    Locked
                </span>
            </div>
            <div class="z-10">
                <p class="text-slate-400 text-[10px] md:text-xs font-bold uppercase tracking-wider mb-0.5 md:mb-1">Step 3 &bull; F3 Key</p>
                <h3 class="text-lg md:text-xl font-extrabold text-white tracking-tight">Keberangkatan</h3>
                <span class="text-[10px] md:text-xs text-slate-500 block truncate mt-0.5 md:mt-1" id="name-departure">{{ $departureAnnouncer ? $departureAnnouncer->name : 'No active file' }}</span>
            </div>
        </button>

        <!-- Emergency Stop -->
        <button id="btn-emergency" class="relative group bg-red-950/40 border border-red-900/60 hover:bg-red-900/40 hover:border-red-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]">
            <div class="absolute inset-0 bg-gradient-to-br from-red-600/20 to-transparent opacity-100"></div>
            <div class="flex items-center justify-between w-full z-10">
                <span class="w-10 h-10 md:w-12 md:h-12 bg-red-900 text-red-100 border border-red-700 rounded-2xl flex items-center justify-center text-lg md:text-xl font-bold group-hover:scale-110 transition duration-300">
                    <i class="fa-solid fa-hand-holding-hand"></i>
                </span>
                <span class="text-[10px] md:text-xs font-black px-3 py-1 rounded-full uppercase tracking-wider text-red-100 bg-red-900 border border-red-700 animate-pulse">
                    HALT &bull; ESC
                </span>
            </div>
            <div class="z-10">
                <p class="text-red-350 text-[10px] md:text-xs font-bold uppercase tracking-wider mb-0.5 md:mb-1">EMERGENCY RESET</p>
                <h3 class="text-lg md:text-xl font-extrabold text-white tracking-tight">EMERGENCY STOP</h3>
                <span class="text-[10px] md:text-xs text-red-200/70 block mt-0.5 md:mt-1">Stops all queues & sound streams</span>
            </div>
        </button>
    </div>

    <!-- 2. SPLIT LAYOUT: MUSIC CENTER & SOUNDBOARD / PLAY QUEUE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pb-28">
        
        <!-- MUSIC CENTER & SOUNDBOARD / PLAY QUEUE (12 Columns) -->
        <div class="lg:col-span-12 flex flex-col space-y-6">
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-3 sm:p-4 md:p-6 flex flex-col h-[520px]">
                
                <!-- Tab Headers (scrollable on mobile) -->
                <div class="border-b border-slate-800 pb-3 md:pb-4 mb-3 md:mb-4 select-none">
                    <div class="flex gap-1.5 sm:gap-2 overflow-x-auto scrollbar-none whitespace-nowrap">
                        <button id="tab-search" class="px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-bold rounded-xl transition bg-blue-600 text-white shadow-lg shadow-blue-500/10 shrink-0">
                            <i class="fa-solid fa-magnifying-glass sm:mr-1.5"></i><span class="hidden sm:inline"> Music Library Search</span>
                        </button>
                        <button id="tab-playlists" class="px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-bold rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0">
                            <i class="fa-solid fa-compact-disc sm:mr-1.5"></i><span class="hidden sm:inline"> Playlists</span>
                        </button>
                        <button id="tab-queue" class="px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-bold rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0">
                            <i class="fa-solid fa-layer-group sm:mr-1.5"></i><span class="hidden sm:inline"> Play Queue</span>
                        </button>
                        <button id="tab-soundboard" class="px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-bold rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0">
                            <i class="fa-solid fa-volume-high sm:mr-1.5"></i><span class="hidden sm:inline"> Soundboard FX</span>
                        </button>
                    </div>
                </div>

                <!-- Tab Content: SEARCH -->
                <div id="content-search" class="flex-1 flex flex-col overflow-hidden">
                    <!-- Search Form input -->
                    <div class="relative mb-4">
                        <input type="text" id="input-search-song" placeholder="Cari musik tunggu di YouTube Music..." class="w-full pl-12 pr-24 py-3 bg-slate-950 border border-slate-800 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 rounded-2xl text-sm text-slate-100 placeholder-slate-500 transition focus:outline-none">
                        <div class="absolute left-4 top-3.5 text-slate-500">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                        <button id="btn-search-trigger" class="absolute right-2 top-2 bg-blue-600 hover:bg-blue-500 px-4 py-1.5 rounded-xl text-xs font-bold text-white transition active:scale-[0.97]">
                            Search
                        </button>
                    </div>

                    <!-- Search Results Area -->
                    <div id="search-results-list" class="flex-1 overflow-y-auto space-y-2 pr-1">
                        <!-- Empty placeholder state -->
                        <div class="h-full flex flex-col items-center justify-center text-center p-8 select-none text-slate-500">
                            <i class="fa-solid fa-music text-4xl mb-4 text-slate-700 animate-pulse"></i>
                            <p class="text-sm font-semibold">Enter a song title or artist above to query the YouTube Music catalog.</p>
                        </div>
                    </div>
                </div>

                <!-- Tab Content: PLAYLISTS -->
                <div id="content-playlists" class="flex-1 hidden overflow-y-auto space-y-2 pr-1">
                    @forelse($playlists as $playlist)
                        <div class="flex items-center justify-between p-4 bg-slate-950 hover:bg-slate-900 border border-slate-800/80 rounded-2xl transition group">
                            <div class="flex items-center gap-3 overflow-hidden">
                                <div class="w-10 h-10 bg-slate-900 rounded-xl flex items-center justify-center text-blue-400 border border-slate-800">
                                    <i class="fa-solid fa-compact-disc text-lg group-hover:rotate-180 transition duration-1000"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <h4 class="text-sm font-bold text-white truncate leading-none mb-1">{{ $playlist->name }}</h4>
                                    <span class="text-[10px] font-semibold text-slate-400">
                                        {{ $playlist->songs_count }} Tracks &bull; {{ $playlist->is_generated ? 'Generated' : 'Manual' }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button onclick="loadPlaylistToQueue({{ $playlist->id }})" class="bg-blue-600/10 hover:bg-blue-600 text-blue-400 hover:text-white px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-play"></i> Load Playlist
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex flex-col items-center justify-center text-center p-8 select-none text-slate-500">
                            <i class="fa-solid fa-folder-open text-4xl mb-4 text-slate-700"></i>
                            <p class="text-sm font-semibold">No playlists created yet.</p>
                            <p class="text-xs text-slate-600 mt-1">Go to Playlists menu to create or generate music tunggu tracks.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Tab Content: PLAY QUEUE -->
                <div id="content-queue" class="flex-1 hidden flex flex-col overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 select-none">
                        <h3 class="text-xs font-bold text-slate-400 tracking-tight flex items-center gap-2">
                            Play Queue <span id="queue-count-badge" class="bg-blue-900/50 text-blue-400 text-[10px] px-2 py-0.5 rounded-full border border-blue-800/80">0</span>
                        </h3>
                        <button id="btn-clear-queue" class="text-xs font-bold text-red-400 hover:text-red-300 transition flex items-center gap-1.5 focus:outline-none">
                            <i class="fa-solid fa-trash-can"></i> Clear Queue
                        </button>
                    </div>

                    <!-- Queue Items -->
                    <div id="queue-items-list" class="flex-1 min-h-0 overflow-y-auto space-y-2 pr-1">
                        <div class="h-full flex flex-col items-center justify-center text-center p-8 select-none text-slate-500">
                            <i class="fa-solid fa-list-ol text-3xl mb-3 text-slate-700"></i>
                            <p class="text-xs font-semibold">Play queue is currently empty.</p>
                        </div>
                    </div>
                </div>

                <!-- Tab Content: SOUNDBOARD -->
                <div id="content-soundboard" class="flex-1 hidden flex flex-col overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4 select-none">
                        <h3 class="text-xs font-bold text-slate-400 tracking-tight">Soundboard FX</h3>
                        <div class="flex gap-1">
                            <select id="soundboard-category-filter" class="bg-slate-950 border border-slate-800 rounded-xl px-2 py-1 text-xs font-semibold text-slate-300 focus:outline-none">
                                <option value="All">All Categories</option>
                                <option value="Information">Information</option>
                                <option value="Warning">Warning</option>
                                <option value="Announcement">Announcement</option>
                                <option value="Custom">Custom</option>
                            </select>
                        </div>
                    </div>

                    <!-- Soundboard Grid -->
                    <div id="soundboard-grid" class="flex-1 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-2.5 pr-1">
                        @forelse($soundboards as $board)
                            <button onclick="triggerSoundboardFX({{ $board->id }})" class="p-3 bg-slate-950 hover:bg-slate-850 border border-slate-850 hover:border-slate-750 text-left rounded-2xl flex items-center gap-3 transition select-none group focus:outline-none active:scale-[0.98]">
                                <span class="w-8 h-8 rounded-lg bg-slate-900 group-hover:bg-blue-600/10 text-slate-400 group-hover:text-blue-400 flex items-center justify-center border border-slate-800 transition shrink-0">
                                    <i class="fa-solid {{ $board->icon ?: 'fa-volume-high' }} text-sm"></i>
                                </span>
                                <div class="overflow-hidden min-w-0">
                                    <h4 class="text-xs font-bold text-slate-200 truncate leading-none mb-1">{{ $board->name }}</h4>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">{{ $board->category }}</span>
                                </div>
                            </button>
                        @empty
                            <div class="col-span-full h-full flex flex-col items-center justify-center text-center p-4 text-slate-500">
                                <i class="fa-solid fa-drum text-2xl mb-2 text-slate-700"></i>
                                <p class="text-xs font-semibold">No custom sound FX uploaded.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- 3. STICKY TACTILE AUDIO CONTROL PLAYER BAR -->
<div class="fixed bottom-0 right-0 left-0 md:left-72 bg-slate-900/90 backdrop-blur-md border-t border-slate-850 h-20 px-2 sm:px-4 md:px-8 flex items-center justify-between z-30 select-none">
    
    <!-- Absolute Top Progress Bar -->
    <div id="player-progress-container" class="absolute top-0 left-0 right-0 h-1 bg-slate-800 cursor-pointer overflow-hidden group">
        <div id="player-progress-bar" class="h-full bg-blue-500 w-0 transition-all duration-300"></div>
    </div>
    
    <!-- Song Info -->
    <div class="flex items-center gap-2 md:gap-3 w-[30%] sm:w-1/3 md:w-1/4 min-w-0">
        <img id="player-thumb" src="/images/default-album.png" alt="Cover" class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 rounded-lg sm:rounded-xl border border-slate-800 object-cover bg-slate-950 error-image-fallback shrink-0">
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
    <div class="flex items-center justify-end md:justify-center gap-1 sm:gap-2 md:gap-4 w-[38%] sm:w-1/3 md:w-2/4">
        <button id="player-prev-btn" class="text-slate-455 hover:text-white transition focus:outline-none" title="Previous Track">
            <i class="fa-solid fa-backward text-xs sm:text-sm md:text-lg"></i>
        </button>
        <button id="player-play-btn" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-emerald-650 hover:bg-emerald-600 text-white rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none" title="Play/Pause">
            <i id="player-play-icon" class="fa-solid fa-play text-xs sm:text-sm md:text-lg ml-0.5"></i>
        </button>
        <button id="player-play-queue-btn" onclick="window.togglePlayPause()" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-blue-600 hover:bg-blue-500 text-white rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none" title="Play Queue">
            <i class="fa-solid fa-circle-play text-xs sm:text-sm md:text-lg"></i>
        </button>
        <button id="player-stop-end-btn" onclick="window.toggleStopOnEnd()" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-slate-800 text-slate-400 rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none opacity-40 cursor-not-allowed" title="Stop on End" disabled>
            <i class="fa-solid fa-circle-stop text-xs sm:text-sm md:text-lg"></i>
        </button>
        <button id="player-next-btn" class="text-slate-455 hover:text-white transition focus:outline-none" title="Next Track">
            <i class="fa-solid fa-forward text-xs sm:text-sm md:text-lg"></i>
        </button>
    </div>

    <!-- Sound Status Indicators / Volume -->
    <div class="flex items-center justify-end gap-1 sm:gap-1.5 md:gap-4 w-[30%] sm:w-1/3 md:w-1/4 relative">
        <!-- Loop Button -->
        <button id="player-loop-btn" onclick="toggleLoop()" class="text-slate-400 hover:text-white p-1 transition focus:outline-none" title="Loop Track">
            <i class="fa-solid fa-repeat text-xs sm:text-sm md:text-base"></i>
        </button>

        <!-- Desktop: inline volume slider -->
        <div class="hidden md:flex items-center gap-2 text-slate-400">
            <i class="fa-solid fa-volume-low text-xs"></i>
            <input type="range" id="player-volume-slider" min="0" max="100" value="50" class="w-20 accent-blue-500 h-1 bg-slate-800 rounded-lg appearance-none cursor-pointer">
            <i class="fa-solid fa-volume-high text-xs"></i>
        </div>

        <!-- Mobile/Tablet: volume icon button that opens popover -->
        <button id="player-volume-btn" class="md:hidden text-slate-400 hover:text-white p-1 transition focus:outline-none" title="Volume">
            <i class="fa-solid fa-volume-high text-xs sm:text-sm"></i>
        </button>

        <!-- Volume Popover (shown on mobile click) -->
        <div id="volume-popover" class="volume-popover popover-hidden md:hidden">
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

<!-- Modal to add to Manual Playlists -->
<div id="add-playlist-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-md w-full rounded-2xl p-6 shadow-2xl animate__animated animate__zoomIn">
        <h3 class="text-base font-bold text-white mb-4">Add Track to Playlist</h3>
        <input type="hidden" id="modal-song-data">
        
        <div class="space-y-2 max-h-48 overflow-y-auto mb-6 pr-1" id="modal-playlists-list">
            <!-- Populated via JS -->
        </div>

        <div class="flex justify-end gap-3">
            <button id="modal-cancel-btn" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition">
                Cancel
            </button>
        </div>
    </div>
</div>

<!-- INJECT SCRIPTS -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        
        // --- 1. WELCOME EXPERIENCE MODAL HANDLERS ---
        const firstLaunchModal = document.getElementById('first-launch-modal');
        const btnCloseWelcome = document.getElementById('btn-close-welcome');
        
        if (!localStorage.getItem('maruka_first_launch_dismissed')) {
            firstLaunchModal.classList.remove('hidden');
        }
        
        btnCloseWelcome.addEventListener('click', function () {
            localStorage.setItem('maruka_first_launch_dismissed', 'true');
            firstLaunchModal.classList.add('animate__fadeOut');
            setTimeout(() => {
                firstLaunchModal.classList.add('hidden');
            }, 500);
            
            // Trigger auto-initialization of YouTube Iframe if ready
            initYoutubePlayerAPI();
        });

        // Fallback default image helper
        document.querySelectorAll('.error-image-fallback').forEach(img => {
            img.onerror = function() {
                this.src = '/images/default-album.png';
            };
        });
    });
</script>
@endsection
