@extends('layout')

@section('page_title')
    <i class="fa-solid fa-music text-blue-500"></i> Playlist Manager
@endsection

@section('content')
<div class="space-y-8 select-none">
    
    <!-- HEADER CONTROLS -->
    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Create manual playlists or automatically generate waiting music tracks using YouTube Music chain recommendations.
        </p>
        <div class="flex gap-3">
            @if(Auth::user()->googleAccounts()->exists())
                <button onclick="openYouTubeSyncModal()" class="bg-red-600 hover:bg-red-400 text-white px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-red-500/20">
                    <i class="fa-brands fa-youtube text-sm"></i> Sync YouTube Playlist
                </button>
            @endif
            <button onclick="openCreateModal()" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-blue-500/10">
                <i class="fa-solid fa-plus"></i> Create Playlist
            </button>
            <button onclick="openGeneratorModal()" class="bg-purple-600 hover:bg-purple-500 text-white px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-purple-500/10">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Generate Playlist
            </button>
        </div>
    </div>

    <!-- MAIN GRID: PLAYLISTS INDEX & SONGS LIST -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- LEFT: PLAYLISTS DIRECTORY (5 Columns) -->
        <div class="lg:col-span-5 bg-slate-900 border border-slate-800 rounded-3xl p-6 h-[600px] flex flex-col">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-folder-open text-blue-400"></i> Active Playlists
            </h3>
            
            <div id="playlists-directory" class="flex-1 overflow-y-auto space-y-3 pr-1">
                @forelse($playlists as $playlist)
                    <div id="playlist-card-{{ $playlist->id }}" onclick="selectPlaylist({{ $playlist->id }})" class="p-4 bg-slate-950 hover:bg-slate-850/80 border border-slate-850 hover:border-slate-700/60 rounded-2xl transition cursor-pointer flex items-center justify-between group">
                        <div class="flex items-center gap-3 overflow-hidden">
                            <div class="w-10 h-10 bg-slate-900 rounded-xl flex items-center justify-center text-blue-400 border border-slate-800 group-hover:scale-105 transition">
                                <i class="fa-solid {{ $playlist->is_generated ? 'fa-wand-magic-sparkles text-purple-400' : 'fa-compact-disc text-blue-400' }} text-lg"></i>
                            </div>
                            <div class="overflow-hidden">
                                <h4 class="text-sm font-bold text-white truncate leading-none mb-1 group-hover:text-blue-400 transition" id="playlist-name-text-{{ $playlist->id }}">{{ $playlist->name }}</h4>
                                <span class="text-[10px] font-semibold text-slate-400 flex items-center gap-2">
                                    <span id="playlist-count-text-{{ $playlist->id }}">{{ $playlist->songs_count }} Tracks</span>
                                    @if($playlist->is_generated)
                                        <span class="inline-flex px-1.5 py-0.2 bg-purple-950 text-purple-400 border border-purple-900/60 rounded text-[9px] font-extrabold uppercase">Auto</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition duration-200">
                            <button onclick="event.stopPropagation(); duplicatePlaylist({{ $playlist->id }})" class="p-2 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition" title="Duplicate">
                                <i class="fa-solid fa-copy text-xs"></i>
                            </button>
                            <button onclick="event.stopPropagation(); editPlaylist({{ $playlist->id }}, '{{ addslashes($playlist->name) }}', '{{ addslashes($playlist->description) }}')" class="p-2 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition" title="Edit">
                                <i class="fa-solid fa-pen text-xs"></i>
                            </button>
                            <button onclick="event.stopPropagation(); deletePlaylist({{ $playlist->id }})" class="p-2 text-red-400 hover:text-red-300 rounded-lg hover:bg-red-950/40 transition" title="Delete">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-500">
                        <i class="fa-solid fa-folder-open text-4xl mb-4 text-slate-700"></i>
                        <p class="text-sm font-semibold">No playlists active</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- RIGHT: SONGS LIST FOR SELECTED PLAYLIST (7 Columns) -->
        <div class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-3xl p-6 h-[600px] flex flex-col justify-between">
            <div class="flex-1 flex flex-col overflow-hidden">
                <!-- Header Details -->
                <div class="border-b border-slate-800 pb-4 mb-4 flex items-center justify-between">
                    <div class="overflow-hidden">
                        <h3 class="text-base font-extrabold text-white truncate" id="selected-playlist-title">Select a Playlist</h3>
                        <p class="text-xs text-slate-400 truncate mt-1" id="selected-playlist-desc">Choose a playlist from the directory to view tracks.</p>
                    </div>
                    <div class="flex gap-2 hidden" id="selected-playlist-actions">
                        <button onclick="randomizeSelectedPlaylist()" class="bg-slate-950 hover:bg-slate-800 border border-slate-850 hover:border-slate-700 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-300 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-shuffle"></i> Shuffle Tracks
                        </button>
                        <button id="btn-load-to-queue-action" class="bg-blue-600 hover:bg-blue-500 text-white px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-lg shadow-blue-500/10">
                            <i class="fa-solid fa-play"></i> Load Playlist
                        </button>
                    </div>
                </div>

                <!-- Song Items List -->
                <div id="selected-playlist-songs-list" class="flex-1 overflow-y-auto space-y-2 pr-1">
                    <div class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-500">
                        <i class="fa-solid fa-circle-info text-3xl mb-3 text-slate-750"></i>
                        <p class="text-xs font-semibold">No playlist currently selected.</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- MODAL: CREATE PLAYLIST -->
<div id="create-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/80 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-md w-full rounded-3xl p-6 shadow-2xl animate__animated animate__zoomIn my-auto">
        <h3 class="text-lg font-bold text-white mb-4" id="create-modal-title">Create New Playlist</h3>
        <input type="hidden" id="edit-playlist-id">
        
        <div class="space-y-4 mb-6">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Playlist Name</label>
                <input type="text" id="playlist-name-input" placeholder="e.g. Waiting Music Classic" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Description (Optional)</label>
                <textarea id="playlist-desc-input" rows="3" placeholder="Describe the tracks in this playlist..." class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition"></textarea>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button onclick="closeCreateModal()" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition">
                Cancel
            </button>
            <button id="btn-save-playlist" onclick="submitCreatePlaylist()" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-blue-500/10">
                Save Playlist
            </button>
        </div>
    </div>
</div>

<!-- MODAL: AUTO-GENERATOR PLAYLIST -->
<div id="generator-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/90 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-xl w-full rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden animate__animated animate__zoomIn my-auto">
        <div class="absolute -right-16 -top-16 w-36 h-36 bg-purple-600/10 rounded-full blur-3xl"></div>
        
        <h3 class="text-xl font-extrabold text-white mb-1 flex items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles text-purple-400"></i> Chain Playlist Generator
        </h3>
        <p class="text-xs text-slate-400 mb-6 leading-relaxed">
            Select an initial seed song. The system will recursively fetch related YouTube Music recommendations in a chain until a fully populated playlist is generated.
        </p>

        <div class="space-y-4 mb-6">
            <!-- Search for seed song -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">1. Search Seed Track</label>
                <div class="relative">
                    <input type="text" id="gen-search-input" placeholder="Search song title or artist..." class="w-full pl-10 pr-24 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-purple-500 transition">
                    <div class="absolute left-3 top-3 text-slate-500">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </div>
                    <button onclick="triggerGeneratorSearch()" class="absolute right-1.5 top-1.5 bg-purple-650 hover:bg-purple-600 px-3.5 py-1.5 rounded-lg text-[10px] font-bold text-white transition active:scale-[0.97]">
                        Find Seed
                    </button>
                </div>
            </div>

            <!-- Seed Results -->
            <div id="gen-search-results" class="max-h-40 overflow-y-auto space-y-1.5 bg-slate-950/50 rounded-xl border border-slate-850 p-2 hidden">
                <!-- Loaded dynamically -->
            </div>

            <!-- Selected Seed Song Display -->
            <div id="selected-seed-display" class="flex items-center gap-3 p-3 bg-purple-950/20 border border-purple-900/40 rounded-2xl hidden">
                <img id="seed-thumb" src="" class="w-12 h-12 rounded-lg object-cover border border-purple-900/50">
                <div class="overflow-hidden flex-1">
                    <h4 id="seed-title" class="text-xs font-bold text-white truncate leading-none mb-1">Title</h4>
                    <span id="seed-artist" class="text-[10px] text-purple-300 truncate block">Artist</span>
                </div>
                <button onclick="clearSelectedSeed()" class="text-slate-400 hover:text-red-400 p-2 transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Target count slider & manual input -->
            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider">2. Track Quantity</label>
                    <div class="flex items-center gap-1.5 bg-purple-950 border border-purple-900/80 px-2 py-0.5 rounded-lg">
                        <input type="number" id="gen-count-number" min="5" max="100" value="50" class="w-10 bg-transparent text-xs font-extrabold text-purple-400 focus:outline-none text-center [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                        <span class="text-[10px] font-bold text-purple-400">Songs</span>
                    </div>
                </div>
                <input type="range" id="gen-count-input" min="5" max="100" value="50" class="w-full accent-purple-500 h-1.5 bg-slate-950 rounded-lg appearance-none cursor-pointer">
            </div>
        </div>

        <!-- Progress Indicator -->
        <div id="gen-progress-area" class="space-y-2 mb-6 hidden">
            <div class="flex justify-between text-xs font-bold">
                <span class="text-purple-400 animate-pulse flex items-center gap-1.5">
                    <i class="fa-solid fa-spinner animate-spin"></i> Generating Playlist Chain... (<span id="gen-progress-percent">0</span>%)
                </span>
                <span class="text-slate-400" id="gen-progress-status">Preparing seed...</span>
            </div>
            <div class="w-full h-2 bg-slate-950 rounded-full overflow-hidden">
                <div id="gen-progress-bar-inner" class="h-full bg-purple-500 w-0 transition-all duration-300"></div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button onclick="closeGeneratorModal()" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition" id="gen-cancel-btn">
                Cancel
            </button>
            <button id="btn-submit-generator" onclick="submitGenerator()" class="px-4 py-2 bg-purple-650 hover:bg-purple-600 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-purple-500/10 flex items-center gap-1.5">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Generate Playlist
            </button>
        </div>
    </div>
</div>

<!-- MODAL: SYNC YOUTUBE PLAYLIST -->
<div id="youtube-sync-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/90 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-xl w-full rounded-3xl p-6 sm:p-8 shadow-2xl relative overflow-hidden animate__animated animate__zoomIn my-auto">
        <div class="absolute -right-16 -top-16 w-36 h-36 bg-red-600/10 rounded-full blur-3xl"></div>
        
        <h3 class="text-xl font-extrabold text-white mb-1 flex items-center gap-2">
            <i class="fa-brands fa-youtube text-red-500"></i> Sync YouTube Playlist
        </h3>
        <p class="text-xs text-slate-400 mb-6 leading-relaxed">
            Select a playlist from your connected Google account to import it as an automatic read-only station playlist.
        </p>

        <!-- Playlist list area -->
        <div id="youtube-playlists-container" class="space-y-3 max-h-[300px] overflow-y-auto mb-6 pr-1">
            <div class="text-center py-8 text-slate-500">
                <i class="fa-solid fa-spinner animate-spin text-2xl mb-2"></i>
                <p class="text-xs">Fetching playlists from YouTube...</p>
            </div>
        </div>

        <!-- Sync Progress Indicator -->
        <div id="sync-progress-area" class="space-y-2 mb-6 hidden">
            <div class="flex justify-between text-xs font-bold">
                <span class="text-red-400 animate-pulse flex items-center gap-1.5">
                    <i class="fa-solid fa-spinner animate-spin"></i> Syncing Playlist...
                </span>
                <span class="text-slate-400" id="sync-progress-status">Importing tracks...</span>
            </div>
            <div class="w-full h-2 bg-slate-950 rounded-full overflow-hidden">
                <div id="sync-progress-bar-inner" class="h-full bg-red-500 w-0 transition-all duration-300"></div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button id="btn-close-sync" onclick="closeYouTubeSyncModal()" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    var activePlaylistId = null;
    var selectedSeedSong = null;

    function openCreateModal() {
        document.getElementById('create-modal-title').innerText = 'Create New Playlist';
        document.getElementById('edit-playlist-id').value = '';
        document.getElementById('playlist-name-input').value = '';
        document.getElementById('playlist-desc-input').value = '';
        document.getElementById('create-modal').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('create-modal').classList.add('hidden');
    }

    function editPlaylist(id, name, description) {
        document.getElementById('create-modal-title').innerText = 'Edit Playlist Details';
        document.getElementById('edit-playlist-id').value = id;
        document.getElementById('playlist-name-input').value = name;
        document.getElementById('playlist-desc-input').value = description;
        document.getElementById('create-modal').classList.remove('hidden');
    }

    function openGeneratorModal() {
        clearSelectedSeed();
        document.getElementById('gen-search-input').value = '';
        document.getElementById('gen-search-results').classList.add('hidden');
        document.getElementById('gen-search-results').innerHTML = '';
        document.getElementById('gen-progress-area').classList.add('hidden');
        document.getElementById('gen-count-input').value = 50;
        document.getElementById('gen-count-number').value = 50;
        document.getElementById('gen-cancel-btn').disabled = false;
        document.getElementById('btn-submit-generator').disabled = false;
        document.getElementById('generator-modal').classList.remove('hidden');
    }

    function closeGeneratorModal() {
        document.getElementById('generator-modal').classList.add('hidden');
    }

    // Load selected playlist tracks
    function selectPlaylist(id) {
        activePlaylistId = id;
        
        // Highlight active card
        document.querySelectorAll('[id^="playlist-card-"]').forEach(card => {
            card.classList.remove('bg-blue-650/10', 'border-blue-500/60');
            card.classList.add('bg-slate-950', 'border-slate-850');
        });
        const card = document.getElementById(`playlist-card-${id}`);
        if(card) {
            card.classList.remove('bg-slate-950', 'border-slate-850');
            card.classList.add('bg-blue-650/10', 'border-blue-500/60');
        }

        const songListContainer = document.getElementById('selected-playlist-songs-list');
        songListContainer.innerHTML = `
            <div class="h-full flex items-center justify-center text-slate-500">
                <i class="fa-solid fa-spinner animate-spin text-2xl mr-2"></i> Loading tracks...
            </div>
        `;

        window.axios.get(`/api/playlists/${id}`)
            .then(res => {
                const playlist = res.data;
                document.getElementById('selected-playlist-title').innerText = playlist.name;
                document.getElementById('selected-playlist-desc').innerText = playlist.description || 'No description provided.';
                
                // Show actions bar
                document.getElementById('selected-playlist-actions').classList.remove('hidden');
                
                // Update load playlist btn trigger
                document.getElementById('btn-load-to-queue-action').onclick = function() {
                    loadPlaylistToQueue(id);
                };

                if (!playlist.songs || playlist.songs.length === 0) {
                    songListContainer.innerHTML = `
                        <div class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-500">
                            <i class="fa-solid fa-compact-disc text-3xl mb-3 text-slate-700 animate-pulse"></i>
                            <p class="text-xs font-semibold">This playlist has no tracks.</p>
                            <p class="text-[11px] text-slate-600 mt-1">Search songs on the Dashboard and add them to this playlist.</p>
                        </div>
                    `;
                    return;
                }

                // Render tracks
                let html = '';
                playlist.songs.forEach((song, idx) => {
                    const durationStr = formatDuration(song.duration);
                    html += `
                        <div class="flex items-center justify-between p-3 bg-slate-950 hover:bg-slate-850/60 border border-slate-850 rounded-2xl transition group select-none">
                            <div class="flex items-center gap-3 overflow-hidden">
                                <span class="text-xs font-bold text-slate-500 w-4 text-right">${idx + 1}</span>
                                <img src="${song.thumbnail || '/images/default-album.png'}" class="w-10 h-10 rounded-xl border border-slate-800 object-cover bg-slate-900" onerror="this.src='/images/default-album.png'">
                                <div class="overflow-hidden">
                                    <h4 class="text-xs font-bold text-white truncate leading-none mb-1">${song.title}</h4>
                                    <span class="text-[10px] text-slate-400 truncate block">${song.artist}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-[10px] font-bold text-slate-500">${durationStr}</span>
                                <button onclick="removeSongFromPlaylist(${id}, ${song.id})" class="text-slate-500 hover:text-red-400 p-2 opacity-0 group-hover:opacity-100 transition rounded-lg hover:bg-slate-800 focus:outline-none" title="Remove track">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });
                songListContainer.innerHTML = html;
            })
            .catch(err => {
                showToast('Error', 'Failed to retrieve playlist details.', 'danger');
            });
    }

    // Save Playlist
    function submitCreatePlaylist() {
        const id = document.getElementById('edit-playlist-id').value;
        const name = document.getElementById('playlist-name-input').value;
        const desc = document.getElementById('playlist-desc-input').value;

        if (!name.trim()) {
            showToast('Warning', 'Playlist name is required.', 'warning');
            return;
        }

        const data = { name: name, description: desc };

        if (id) {
            window.axios.put(`/api/playlists/${id}`, data)
                .then(() => {
                    showToast('Success', 'Playlist updated successfully.', 'success');
                    closeCreateModal();
                    // Reload page to reflect directory changes
                    window.location.reload();
                });
        } else {
            window.axios.post('/api/playlists', data)
                .then(() => {
                    showToast('Success', 'Playlist created successfully.', 'success');
                    closeCreateModal();
                    window.location.reload();
                });
        }
    }

    // Duplicate
    function duplicatePlaylist(id) {
        window.axios.post(`/api/playlists/${id}/duplicate`)
            .then(res => {
                showToast('Success', 'Playlist duplicated successfully.', 'success');
                window.location.reload();
            });
    }

    // Delete
    function deletePlaylist(id) {
        window.openConfirmModal({
            title: 'Delete Playlist',
            message: 'This will permanently remove the playlist and all of its track ordering. This action cannot be undone.',
            confirmText: 'Delete Playlist',
            type: 'danger',
            onConfirm: function() {
                window.axios.delete(`/api/playlists/${id}`)
                    .then(() => {
                        showToast('Success', 'Playlist deleted successfully.', 'success');
                        window.location.reload();
                    })
                    .catch(err => {
                        const status = err.response?.status;
                        const msg = err.response?.data?.message || err.response?.data?.error || 'Unknown error';
                        showToast('Error', `Delete failed (${status}): ${msg}`, 'danger');
                    });
            }
        });
    }

    // Remove song
    function removeSongFromPlaylist(playlistId, songId) {
        window.axios.delete(`/api/playlists/${playlistId}/songs/${songId}`)
            .then(() => {
                showToast('Success', 'Track removed from playlist.', 'success');
                selectPlaylist(playlistId);
                
                const countBadge = document.getElementById(`playlist-count-text-${playlistId}`);
                if (countBadge) {
                    const currentCount = parseInt(countBadge.innerText);
                    countBadge.innerText = (currentCount - 1) + ' Tracks';
                }
            })
            .catch(err => {
                const status = err.response?.status;
                const msg = err.response?.data?.message || err.response?.data?.error || 'Unknown error';
                showToast('Error', `Remove failed (${status}): ${msg}`, 'danger');
            });
    }

    // Randomize
    function randomizeSelectedPlaylist() {
        if (!activePlaylistId) return;
        window.axios.post(`/api/playlists/${activePlaylistId}/randomize`)
            .then(() => {
                showToast('Success', 'Playlist shuffled successfully.', 'success');
                selectPlaylist(activePlaylistId);
            });
    }

    // Load Playlist to Queue
    window.loadPlaylistToQueue = window.loadPlaylistToQueue || function(playlistId) {
        window.axios.get(`/api/playlists/${playlistId}`)
            .then(async res => {
                const playlist = res.data;
                if (!playlist.songs || playlist.songs.length === 0) {
                    showToast('Warning', 'Playlist is empty.', 'warning');
                    return;
                }

                for (const song of playlist.songs) {
                    let metadata = song.metadata ?? null;
                    if (typeof metadata === 'string' && metadata.trim() !== '') {
                        try {
                            metadata = JSON.parse(metadata);
                        } catch (e) {
                            metadata = { raw: metadata };
                        }
                    }

                    await window.axios.post('/api/queue', {
                        ytmusic_id: song.ytmusic_id,
                        title: song.title,
                        artist: song.artist,
                        album: song.album,
                        thumbnail: song.thumbnail,
                        duration: song.duration,
                        metadata: metadata,
                        is_playlist: true
                    });
                }

                showToast('Success', `Loaded ${playlist.songs.length} tracks into the play queue.`, 'success');

                if (window.loadQueueDetails) {
                    window.loadQueueDetails();
                }
                if (window.location.pathname === '/') {
                    document.getElementById('tab-queue')?.click();
                } else if (typeof window.navigateToPath === 'function') {
                    window.navigateToPath('/?tab=queue');
                } else {
                    window.location.href = '/?tab=queue';
                }
            })
            .catch(err => {
                showToast('Error', 'Failed to load tracks into queue.', 'danger');
            });
    }

    // --- AUTOMATED GENERATOR HANDLERS ---
    function triggerGeneratorSearch() {
        const query = document.getElementById('gen-search-input').value;
        if (!query || query.trim().length < 2) {
            showToast('Warning', 'Enter at least 2 characters to search.', 'warning');
            return;
        }

        const resultsArea = document.getElementById('gen-search-results');
        resultsArea.classList.remove('hidden');
        resultsArea.innerHTML = `<div class="p-4 text-center text-xs text-slate-500 font-semibold"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Searching YTMusic...</div>`;

        window.axios.get(`/api/ytmusic/search?query=${encodeURIComponent(query)}`)
            .then(res => {
                const songs = res.data;
                if (songs.length === 0) {
                    resultsArea.innerHTML = `<div class="p-4 text-center text-xs text-slate-500">No tracks found matching query.</div>`;
                    return;
                }

                let html = '';
                songs.slice(0, 5).forEach(song => {
                    html += `
                        <div onclick='selectSeedSong(${JSON.stringify(song).replace(/'/g, "&#39;")})' class="flex items-center gap-3 p-2 bg-slate-900 hover:bg-purple-950/30 border border-slate-850 hover:border-purple-900/50 rounded-xl cursor-pointer transition select-none group">
                            <img src="${song.thumbnail || '/images/default-album.png'}" class="w-8 h-8 rounded-lg object-cover bg-slate-950">
                            <div class="overflow-hidden flex-1">
                                <h4 class="text-xs font-bold text-white truncate leading-none mb-1 group-hover:text-purple-400 transition">${song.title}</h4>
                                <span class="text-[10px] text-slate-400 truncate block">${song.artist}</span>
                            </div>
                        </div>
                    `;
                });
                resultsArea.innerHTML = html;
            })
            .catch(() => {
                resultsArea.innerHTML = `<div class="p-4 text-center text-xs text-red-400">Failed to query catalog. Try again later.</div>`;
            });
    }

    function selectSeedSong(song) {
        selectedSeedSong = song;
        
        // Hide results
        document.getElementById('gen-search-results').classList.add('hidden');
        
        // Render seed display
        document.getElementById('seed-thumb').src = song.thumbnail || '/images/default-album.png';
        document.getElementById('seed-title').innerText = song.title;
        document.getElementById('seed-artist').innerText = song.artist;
        document.getElementById('selected-seed-display').classList.remove('hidden');
        
        // Enable generator button
        document.getElementById('btn-submit-generator').disabled = false;
    }

    function clearSelectedSeed() {
        selectedSeedSong = null;
        document.getElementById('selected-seed-display').classList.add('hidden');
        document.getElementById('btn-submit-generator').disabled = false;
    }

    function submitGenerator() {
        if (!selectedSeedSong) {
            showToast('Warning', 'Please search and select a seed song first.', 'warning');
            return;
        }

        const count = document.getElementById('gen-count-input').value;
        const submitBtn = document.getElementById('btn-submit-generator');
        const cancelBtn = document.getElementById('gen-cancel-btn');
        const progressArea = document.getElementById('gen-progress-area');
        const progressPercent = document.getElementById('gen-progress-percent');
        const progressStatus = document.getElementById('gen-progress-status');
        const progressBarInner = document.getElementById('gen-progress-bar-inner');

        // Lock form
        submitBtn.disabled = true;
        cancelBtn.disabled = true;
        progressArea.classList.remove('hidden');

        const payload = {
            ytmusic_id: selectedSeedSong.ytmusic_id,
            title: selectedSeedSong.title,
            artist: selectedSeedSong.artist,
            album: selectedSeedSong.album,
            thumbnail: selectedSeedSong.thumbnail,
            duration: selectedSeedSong.duration,
            metadata: selectedSeedSong.metadata,
            count: parseInt(count)
        };

        if (progressPercent) progressPercent.innerText = '0';
        if (progressStatus) progressStatus.innerText = 'Connecting to YouTube Music...';
        if (progressBarInner) progressBarInner.style.width = '5%';

        let currentPercent = 5;
        const progressInterval = setInterval(() => {
            if (currentPercent < 90) {
                currentPercent += Math.floor(Math.random() * 10) + 2;
                if (currentPercent > 90) currentPercent = 90;
                if (progressPercent) progressPercent.innerText = currentPercent;
                if (progressBarInner) progressBarInner.style.width = `${currentPercent}%`;
                
                if (currentPercent > 35) {
                    if (progressStatus) progressStatus.innerText = 'Fetching recommendations in bulk...';
                }
                if (currentPercent > 70) {
                    if (progressStatus) progressStatus.innerText = 'Assembling playlist and saving entries...';
                }
            }
        }, 150);

        window.axios.post('/api/playlists/generate', payload)
            .then(res => {
                clearInterval(progressInterval);
                if (progressPercent) progressPercent.innerText = '100';
                if (progressStatus) progressStatus.innerText = 'Playlist generated!';
                if (progressBarInner) progressBarInner.style.width = '100%';
                
                showToast('Success', 'Playlist chain generated successfully.', 'success');
                setTimeout(() => {
                    closeGeneratorModal();
                    window.location.reload();
                }, 800);
            })
            .catch(err => {
                clearInterval(progressInterval);
                console.error(err);
                showToast('Error', 'Failed to generate playlist.', 'danger');
                resetGeneratorUI();
            });

        function resetGeneratorUI() {
            submitBtn.disabled = false;
            cancelBtn.disabled = false;
            progressArea.classList.add('hidden');
        }
    }

    // Helper: format duration in seconds to MM:SS
    function formatDuration(sec) {
        if (!sec) return '00:00';
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
    }

    // Helper alert toast builder
    function showToast(title, message, type = 'info') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        let icon = 'fa-info-circle';
        let borderClass = 'border-blue-500';
        let textClass = 'text-blue-400';
        
        if (type === 'success') {
            icon = 'fa-check-circle';
            borderClass = 'border-emerald-500';
            textClass = 'text-emerald-400';
        } else if (type === 'warning') {
            icon = 'fa-exclamation-triangle';
            borderClass = 'border-amber-500';
            textClass = 'text-amber-400';
        } else if (type === 'danger') {
            icon = 'fa-circle-xmark';
            borderClass = 'border-red-500';
            textClass = 'text-red-400';
        }

        const toast = document.createElement('div');
        toast.className = `p-4 bg-slate-900 border border-slate-800 rounded-2xl shadow-xl flex items-start justify-between gap-3 pointer-events-auto border-l-4 ${borderClass} animate__animated animate__fadeInRight cursor-pointer`;
        toast.innerHTML = `
            <div class="flex gap-3 flex-1 min-w-0">
                <div class="${textClass} text-base mt-0.5 shrink-0"><i class="fa-solid ${icon}"></i></div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-xs font-bold text-white leading-tight">${title}</h4>
                    <p class="text-[11px] text-slate-400 mt-0.5 leading-normal">${message}</p>
                </div>
            </div>
            <button class="toast-close-btn text-slate-500 hover:text-slate-355 transition focus:outline-none -mt-1 -mr-1 p-1">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        `;

        let autoRemoveTimeout;
        let dismissed = false;
        const dismissToast = () => {
            if (dismissed) return;
            dismissed = true;
            if (autoRemoveTimeout) clearTimeout(autoRemoveTimeout);
            toast.classList.remove('animate__fadeInRight');
            toast.classList.add('animate__fadeOutRight');
            setTimeout(() => toast.remove(), 500);
        };

        toast.addEventListener('click', dismissToast);

        container.appendChild(toast);

        autoRemoveTimeout = setTimeout(dismissToast, 4000);
    }

    // Sync slider and number input
    document.addEventListener('DOMContentLoaded', function() {
        const genRange = document.getElementById('gen-count-input');
        const genNumber = document.getElementById('gen-count-number');
        if (genRange && genNumber) {
            genRange.addEventListener('input', function() {
                genNumber.value = this.value;
            });
            genNumber.addEventListener('input', function() {
                let val = parseInt(this.value);
                if (isNaN(val)) return;
                if (val < 5) val = 5;
                if (val > 100) val = 100;
                genRange.value = val;
            });
            genNumber.addEventListener('blur', function() {
                let val = parseInt(this.value);
                if (isNaN(val) || val < 5) val = 5;
                if (val > 100) val = 100;
                this.value = val;
                genRange.value = val;
            });
        }
    }); // end DOMContentLoaded

    // YouTube Playlist Sync Functions (global scope, not inside DOMContentLoaded)
    window.openYouTubeSyncModal = function() {
        const container = document.getElementById('youtube-playlists-container');
        container.innerHTML = `
            <div class="text-center py-8 text-slate-500">
                <i class="fa-solid fa-spinner animate-spin text-2xl mb-2 text-red-500"></i>
                <p class="text-xs">Fetching playlists from YouTube...</p>
            </div>
        `;
        document.getElementById('sync-progress-area').classList.add('hidden');
        document.getElementById('btn-close-sync').disabled = false;
        document.getElementById('youtube-sync-modal').classList.remove('hidden');

        window.axios.get('/api/youtube/playlists')
            .then(res => {
                const playlists = res.data;
                if (!playlists || playlists.length === 0) {
                    container.innerHTML = `
                        <div class="text-center py-8 text-slate-500">
                            <i class="fa-solid fa-folder-open text-2xl mb-2"></i>
                            <p class="text-xs">No YouTube playlists found in this account.</p>
                        </div>
                    `;
                    return;
                }

                let html = '';
                playlists.forEach(pl => {
                    const title = pl.snippet?.title || 'YouTube Playlist';
                    const thumb = pl.snippet?.thumbnails?.default?.url || '/images/default-album.png';
                    const id = pl.id;

                    html += `
                        <div class="flex items-center justify-between p-3.5 bg-slate-950 hover:bg-slate-850 border border-slate-855 rounded-2xl transition group select-none gap-3">
                            <div class="flex items-center gap-3 overflow-hidden min-w-0 flex-1">
                                <img src="${thumb}" class="w-10 h-10 rounded-xl object-cover bg-slate-900 border border-slate-800 shrink-0" onerror="this.src='/images/default-album.png'">
                                <div class="overflow-hidden min-w-0 flex-1">
                                    <h4 class="text-xs font-bold text-white leading-tight line-clamp-1 mb-0.5">${title}</h4>
                                    <span class="text-[9px] text-slate-500 truncate block">YouTube ID: ${id}</span>
                                </div>
                            </div>
                            <button onclick="triggerSyncPlaylist('${id}')" class="sync-btn-action bg-red-600/15 hover:bg-red-500 text-red-400 hover:text-white px-3.5 py-1.5 rounded-xl text-[10px] font-bold transition flex items-center gap-1 shrink-0 active:scale-[0.98]">
                                <i class="fa-solid fa-sync"></i> Sync
                            </button>
                        </div>
                    `;
                });
                container.innerHTML = html;
            })
            .catch(err => {
                console.error(err);
                container.innerHTML = `
                    <div class="text-center py-8 text-slate-500">
                        <i class="fa-solid fa-circle-exclamation text-2xl mb-2 text-red-500"></i>
                        <p class="text-xs">Failed to load YouTube playlists.</p>
                    </div>
                `;
                showToast('Error', 'Failed to fetch playlists from Google Account.', 'danger');
            });
    };

    window.closeYouTubeSyncModal = function() {
        document.getElementById('youtube-sync-modal').classList.add('hidden');
    };

    window.triggerSyncPlaylist = function(youtubePlaylistId) {
        const progressArea = document.getElementById('sync-progress-area');
        const progressBarInner = document.getElementById('sync-progress-bar-inner');
        const progressStatus = document.getElementById('sync-progress-status');
        const closeBtn = document.getElementById('btn-close-sync');

        // Disable all sync buttons
        document.querySelectorAll('.sync-btn-action').forEach(btn => btn.disabled = true);
        closeBtn.disabled = true;

        progressArea.classList.remove('hidden');
        progressBarInner.style.width = '5%';
        progressStatus.innerText = 'Connecting to YouTube API...';

        let currentPercent = 5;
        const progressInterval = setInterval(() => {
            if (currentPercent < 90) {
                currentPercent += Math.floor(Math.random() * 8) + 2;
                if (currentPercent > 90) currentPercent = 90;
                progressBarInner.style.width = `${currentPercent}%`;
                
                if (currentPercent > 30) {
                    progressStatus.innerText = 'Downloading playlist video metadata...';
                }
                if (currentPercent > 65) {
                    progressStatus.innerText = 'Creating local tracks and mapping station...';
                }
            }
        }, 150);

        window.axios.post('/api/youtube/playlists/sync', { youtube_playlist_id: youtubePlaylistId })
            .then(res => {
                clearInterval(progressInterval);
                progressBarInner.style.width = '100%';
                progressStatus.innerText = 'Sync complete!';
                showToast('Success', 'YouTube playlist synced successfully.', 'success');
                setTimeout(() => {
                    closeYouTubeSyncModal();
                    window.location.reload();
                }, 800);
            })
            .catch(err => {
                clearInterval(progressInterval);
                console.error(err);
                const errorMsg = err.response?.data?.error || 'Failed to sync playlist.';
                showToast('Error', errorMsg, 'danger');
                
                progressArea.classList.add('hidden');
                document.querySelectorAll('.sync-btn-action').forEach(btn => btn.disabled = false);
                closeBtn.disabled = false;
            });
    };
</script>
@endsection
