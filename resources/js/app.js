import './bootstrap';

// Global Playback & State Coordinator
window.ytPlayer = null;
window.Maruka = window.Maruka || {};
window.Maruka.stopAndClearOnEnd = false;
window.Maruka.isSongPlaying = false;
window.Maruka.isLoopActive = false;
window.Maruka.activeAudioObj = null;
window.Maruka.activeAudioType = null;
window.Maruka.pausedSongByAnnouncer = false;
window.Maruka.nowPlayingItem = null;

// Registry of preloaded HTML5 Audio objects
window.preloadedAudios = window.preloadedAudios || {};

window.preloadAudioFiles = function () {
    // 1. Preload active announcer tracks from window.Maruka.announcerPaths
    if (window.Maruka && window.Maruka.announcerPaths) {
        Object.keys(window.Maruka.announcerPaths).forEach(key => {
            const path = window.Maruka.announcerPaths[key];
            if (path && !window.preloadedAudios[path]) {
                const audio = new Audio(path);
                audio.preload = 'auto';
                audio.load();
                window.preloadedAudios[path] = audio;
            }
        });
    }

    // 2. Preload soundboard tracks from /api/soundboard JSON endpoint
    axios.get('/api/soundboard')
        .then(response => {
            const audios = response.data || [];
            audios.forEach(item => {
                if (item.file_path && !window.preloadedAudios[item.file_path]) {
                    const audio = new Audio(item.file_path);
                    audio.preload = 'auto';
                    audio.load();
                    window.preloadedAudios[item.file_path] = audio;
                }
            });
        })
        .catch(err => {
            console.error("Failed to preload soundboard audios:", err);
        });
};

// Start preloading immediately on load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.preloadAudioFiles);
} else {
    window.preloadAudioFiles();
}

// Map legacy globals to window.Maruka properties via getters/setters
Object.defineProperty(window, 'activeAudioObj', {
    get() { return window.Maruka.activeAudioObj; },
    set(val) { window.Maruka.activeAudioObj = val; }
});
Object.defineProperty(window, 'activeAudioType', {
    get() { return window.Maruka.activeAudioType; },
    set(val) { window.Maruka.activeAudioType = val; }
});
Object.defineProperty(window, 'pausedSongByAnnouncer', {
    get() { return window.Maruka.pausedSongByAnnouncer; },
    set(val) { window.Maruka.pausedSongByAnnouncer = val; }
});
Object.defineProperty(window, 'nowPlayingItem', {
    get() { return window.Maruka.nowPlayingItem; },
    set(val) { window.Maruka.nowPlayingItem = val; }
});

function isAudioPlaying() {
    if (window.Maruka && window.Maruka.isSongPlaying) return true;
    if (window.activeAudioObj && !window.activeAudioObj.paused) return true;
    return false;
}

window.activeYtFadeInterval = null;
window.ytPlayerIsFadingOut = false;
window.ytPlayerIsFadingIn = false;

function getVolumeSliderValue() {
    const slider = document.getElementById('player-volume-slider');
    return slider ? parseInt(slider.value, 10) : 100;
}

function fadeYtPlayer(targetVolume, durationSec, onComplete) {
    if (window.activeYtFadeInterval) {
        clearInterval(window.activeYtFadeInterval);
        window.activeYtFadeInterval = null;
    }

    if (!window.ytPlayer || typeof window.ytPlayer.setVolume !== 'function' || typeof window.ytPlayer.getVolume !== 'function') {
        if (typeof onComplete === 'function') onComplete();
        return;
    }

    const startVol = window.ytPlayer.getVolume();
    const targetVol = Math.round(targetVolume);

    if (startVol === targetVol || durationSec <= 0) {
        window.ytPlayer.setVolume(targetVol);
        if (typeof onComplete === 'function') onComplete();
        return;
    }

    const stepTime = 50; // ms
    const totalSteps = (durationSec * 1000) / stepTime;
    let currentStep = 0;

    window.activeYtFadeInterval = setInterval(() => {
        currentStep++;
        const ratio = currentStep / totalSteps;
        const currentVol = Math.round(startVol + (targetVol - startVol) * ratio);

        try {
            if (window.ytPlayer && typeof window.ytPlayer.setVolume === 'function') {
                window.ytPlayer.setVolume(currentVol);
            }
        } catch (e) {
            console.error("Error setting volume during fade", e);
        }

        if (currentStep >= totalSteps) {
            clearInterval(window.activeYtFadeInterval);
            window.activeYtFadeInterval = null;
            try {
                if (window.ytPlayer && typeof window.ytPlayer.setVolume === 'function') {
                    window.ytPlayer.setVolume(targetVol);
                }
            } catch (e) { }
            if (typeof onComplete === 'function') onComplete();
        }
    }, stepTime);
}


// Safe DOM helpers to prevent errors on pages without the player footer
function safeSetText(id, text) {
    const el = document.getElementById(id);
    if (el) {
        el.innerText = text;
        // Trigger marquee check if this is the player title
        if (id === 'player-title') {
            requestAnimationFrame(() => checkMarqueeOverflow('player-title-marquee', 'player-title'));
        }
    }
}
function safeSetSrc(id, src) {
    const el = document.getElementById(id);
    if (el) el.src = src;
}
function safeSetClass(id, className) {
    const el = document.getElementById(id);
    if (el) el.className = className;
}
function safeSetStyleWidth(id, width) {
    const el = document.getElementById(id);
    if (el) el.style.width = width;
}

// Marquee overflow detection: duplicates text and animates only if overflow
function checkMarqueeOverflow(containerId, contentId) {
    const container = document.getElementById(containerId);
    const content = document.getElementById(contentId);
    if (!container || !content) return;

    // Remove old duplicate if any
    container.querySelectorAll('.marquee-dup').forEach(e => e.remove());
    container.classList.remove('marquee-animating');

    // Wait a frame for layout
    requestAnimationFrame(() => {
        if (content.scrollWidth > container.clientWidth + 2) {
            // Clone text for seamless loop
            const dup = content.cloneNode(true);
            dup.removeAttribute('id');
            dup.classList.add('marquee-dup');
            dup.style.paddingLeft = '2rem';
            container.appendChild(dup);
            container.classList.add('marquee-animating');
        }
    });
}

// Sync deck status dot (mobile) based on state keyword
function syncDeckDot(state) {
    const dot = document.getElementById('indicator-deck-dot');
    if (!dot) return;
    dot.className = 'deck-status-dot md:hidden';
    if (state === 'PLAYING') dot.classList.add('dot-playing');
    else if (state === 'PAUSED') dot.classList.add('dot-paused');
    else if (state === 'LOADED' || state === 'BUFFERING') dot.classList.add('dot-buffering');
    else dot.classList.add('dot-empty');
}

// 1. YouTube Player API Setup
window.initYoutubePlayerAPI = function () {
    // If YT is already loaded and YT.Player is available, but ytPlayer is not created yet
    if (window.YT && typeof window.YT.Player === 'function') {
        if (!window.ytPlayer) {
            console.log('YouTube API already loaded, initializing player immediately.');
            if (typeof window.onYouTubeIframeAPIReady === 'function') {
                window.onYouTubeIframeAPIReady();
            }
        }
        return;
    }

    // If script is already injecting or loaded, do not inject again
    if (document.querySelector('script[src="https://www.youtube.com/iframe_api"]')) {
        return;
    }

    // Inject YT Player script
    const tag = document.createElement('script');
    tag.src = "https://www.youtube.com/iframe_api";
    const firstScriptTag = document.getElementsByTagName('script')[0];
    if (firstScriptTag && firstScriptTag.parentNode) {
        firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
    } else {
        document.head.appendChild(tag);
    }
};

window.onYouTubeIframeAPIReady = function () {
    window.ytPlayer = new YT.Player('hidden-youtube-player', {
        height: '10',
        width: '10',
        videoId: '',
        playerVars: {
            'playsinline': 1,
            'controls': 0,
            'disablekb': 1,
            'rel': 0
        },
        events: {
            'onReady': onPlayerReady,
            'onStateChange': onPlayerStateChange,
            'onError': onPlayerError
        }
    });
};

// Handle YT player errors (e.g., UNPLAYABLE videos). Remove/skip and continue playback.
window.onPlayerError = function (event) {
    const errCode = event.data;
    const now = window.nowPlayingItem;

    console.warn('YouTube Player Error', errCode, now);

    // Notify user
    showToast('Playback Error', 'Current video is unavailable, skipping.', 'warning');

    if (now && now.ytmusic_id) {
        // Send request to mark the song as unavailable
        axios.post(`/api/songs/${now.ytmusic_id}/unavailable`, {
            title: now.title,
            artist: now.artist
        })
        .then(() => {
            // Remove from the local window.fullQueue cache so it is immediately gone
            if (window.fullQueue) {
                window.fullQueue = window.fullQueue.filter(item => item.song.ytmusic_id !== now.ytmusic_id);
            }
            // Refresh UI and play next
            if (window.loadQueueDetails) window.loadQueueDetails(false);
            try { window.playNextSong(); } catch (e) { console.error(e); }
        })
        .catch(err => {
            console.error("Failed to mark song as unavailable on server:", err);
            // Fallback: delete only this queue item and advance
            if (now.id) {
                axios.delete(`/api/queue/${now.id}`).catch(() => {});
            }
            if (window.fullQueue) {
                window.fullQueue = window.fullQueue.filter(item => item.id !== now.id);
            }
            if (window.loadQueueDetails) window.loadQueueDetails(false);
            try { window.playNextSong(); } catch (e) { console.error(e); }
        });
    } else {
        // If we don't have a current song, just advance
        try { window.playNextSong(); } catch (e) { console.error(e); }
    }
};

function onPlayerReady(event) {
    const slider = document.getElementById('player-volume-slider');
    if (slider) {
        window.ytPlayer.setVolume(slider.value);
    }

    // Check if we have a saved state to restore from sessionStorage
    resumePlaybackState();
}

function savePlaybackState() {
    if (!window.nowPlayingItem) {
        sessionStorage.removeItem('maruka_playback_state');
        return;
    }

    let currentTime = 0;
    let isPlaying = false;

    if (window.activeAudioType === 'SONG' && window.ytPlayer && typeof window.ytPlayer.getCurrentTime === 'function') {
        currentTime = window.ytPlayer.getCurrentTime();
        const state = window.ytPlayer.getPlayerState();
        isPlaying = (state === YT.PlayerState.PLAYING || state === YT.PlayerState.BUFFERING);
    } else if (window.activeAudioObj) {
        currentTime = window.activeAudioObj.currentTime;
        isPlaying = !window.activeAudioObj.paused;
    }

    const stateToSave = {
        nowPlayingItem: window.nowPlayingItem,
        activeAudioType: window.activeAudioType,
        currentTime: currentTime,
        isPlaying: isPlaying,
        timestamp: Date.now()
    };

    sessionStorage.setItem('maruka_playback_state', JSON.stringify(stateToSave));
}

function updatePlayerUIWithTrack(track) {
    safeSetText('player-title', track.title);
    safeSetText('player-artist', track.artist);
    const fallbackThumb = track.thumbnail || (track.ytmusic_id ? `https://i.ytimg.com/vi/${track.ytmusic_id}/hqdefault.jpg` : '/images/default-album.png');
    safeSetSrc('player-thumb', fallbackThumb);
    safeSetText('player-time-total', formatDuration(track.duration));
}

function syncPlayPauseButtonState(isPlaying) {
    const playIcon = document.getElementById('player-play-icon');
    if (playIcon) {
        if (isPlaying) {
            playIcon.className = 'fa-solid fa-pause text-lg';
            safeSetText('indicator-deck-type', 'DECK PLAYING');
            safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-emerald-950 text-emerald-450 border border-emerald-900 tracking-wider');
            syncDeckDot('PLAYING');
        } else {
            playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
            safeSetText('indicator-deck-type', 'DECK PAUSED');
            safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
            syncDeckDot('PAUSED');
        }
    }
}

function resumePlaybackState() {
    const saved = sessionStorage.getItem('maruka_playback_state');
    if (!saved) {
        if (window.nowPlayingItem && window.nowPlayingItem.ytmusic_id && typeof window.ytPlayer.cueVideoById === 'function') {
            window.ytPlayer.cueVideoById(window.nowPlayingItem.ytmusic_id);
        }
        return;
    }

    try {
        const state = JSON.parse(saved);
        if (!state || !state.nowPlayingItem) {
            if (window.nowPlayingItem && window.nowPlayingItem.ytmusic_id && typeof window.ytPlayer.cueVideoById === 'function') {
                window.ytPlayer.cueVideoById(window.nowPlayingItem.ytmusic_id);
            }
            return;
        }

        // Verify if it is recent (e.g. 2 hours)
        if (Date.now() - state.timestamp > 2 * 3600 * 1000) {
            sessionStorage.removeItem('maruka_playback_state');
            if (window.nowPlayingItem && window.nowPlayingItem.ytmusic_id && typeof window.ytPlayer.cueVideoById === 'function') {
                window.ytPlayer.cueVideoById(window.nowPlayingItem.ytmusic_id);
            }
            return;
        }

        window.nowPlayingItem = state.nowPlayingItem;
        window.activeAudioType = state.activeAudioType;

        // Update player UI
        updatePlayerUIWithTrack(window.nowPlayingItem);
        syncPlayPauseButtonState(state.isPlaying);

        if (state.activeAudioType === 'SONG') {
            if (window.ytPlayer && typeof window.ytPlayer.cueVideoById === 'function') {
                const startSec = Math.round(state.currentTime || 0);
                if (state.isPlaying) {
                    window.Maruka.isSongPlaying = true;
                    window.ytPlayer.loadVideoById(state.nowPlayingItem.ytmusic_id, startSec);
                    window.ytPlayer.playVideo();

                    // Programmatically click tab queue to show playing song
                    const tQ = document.getElementById('tab-queue');
                    if (tQ && typeof tQ.click === 'function') {
                        tQ.click();
                    }
                } else {
                    window.Maruka.isSongPlaying = false;
                    window.ytPlayer.cueVideoById(state.nowPlayingItem.ytmusic_id, startSec);
                }
            }
        }
    } catch (e) {
        console.error("Failed to resume playback state:", e);
    }
}

function onPlayerStateChange(event) {
    // YT.PlayerState.PLAYING = 1, PAUSED = 2, ENDED = 0
    const playIcon = document.getElementById('player-play-icon');

    if (event.data === YT.PlayerState.PLAYING) {
        window.Maruka.isSongPlaying = true;
        window.activeAudioType = 'SONG';
        if (playIcon) {
            playIcon.className = 'fa-solid fa-pause text-lg';
        }
        safeSetText('indicator-deck-type', 'DECK PLAYING');
        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-emerald-950 text-emerald-450 border border-emerald-900 tracking-wider');
        syncDeckDot('PLAYING');
        loadQueueDetails();
        // Ensure queue control buttons (stop on end) reflect current playing state immediately
        try { updateQueueControlButtons(); } catch (e) { /* ignore */ }
    } else if (event.data === YT.PlayerState.PAUSED || event.data === YT.PlayerState.BUFFERING) {
        window.Maruka.isSongPlaying = false;
        if (playIcon) {
            playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
        }
        loadQueueDetails();
    } else if (event.data === YT.PlayerState.ENDED) {
        window.Maruka.isSongPlaying = false;
        if (playIcon) {
            playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
        }

        if (window.Maruka.isLoopActive) {
            if (window.ytPlayer && typeof window.ytPlayer.playVideo === 'function') {
                window.ytPlayer.playVideo();
            }
        } else if (window.Maruka.stopAndClearOnEnd) {
            triggerStopOnEnd();
        } else {
            const currentItem = window.nowPlayingItem;
            if (currentItem && currentItem.id) {
                // Update local cache immediately
                if (window.fullQueue) {
                    const idx = window.fullQueue.findIndex(item => item.id === currentItem.id);
                    if (idx !== -1) {
                        window.fullQueue.forEach((item, i) => {
                            item.is_played = i <= idx;
                        });
                    }
                }
                
                // Play next song immediately using updated cache to prevent race conditions
                playNextSong();

                // Send background update
                axios.post(`/api/queue/${currentItem.id}/played`)
                    .then(() => {
                        loadQueueDetails(false);
                    })
                    .catch(err => {
                        console.error("Failed to sync played state:", err);
                    });
            } else {
                playNextSong();
            }
        }
    }
}

// 2. Playback Functions
window.silentBackgroundAudio = null;

function startSilentBackgroundAudio() {
    if (!window.silentBackgroundAudio) {
        // A base64 silent 1-second audio mp3 / wav
        const silenceSrc = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBAAAAABAAEARKwAAIhYAQACABAAZGF0YQQAAAAAAA==';
        window.silentBackgroundAudio = new Audio(silenceSrc);
        window.silentBackgroundAudio.loop = true;
    }
    window.silentBackgroundAudio.play().catch(err => {
        console.warn("Silent background audio failed to play:", err);
    });
}

function stopSilentBackgroundAudio() {
    if (window.silentBackgroundAudio) {
        window.silentBackgroundAudio.pause();
    }
}

function updateMediaSession(title, artist, artworkUrl = '/images/icon.png') {
    if ('mediaSession' in navigator) {
        let resolvedArt = artworkUrl;
        if (artworkUrl && !artworkUrl.startsWith('http') && !artworkUrl.startsWith('data:')) {
            resolvedArt = window.location.origin + artworkUrl;
        }

        navigator.mediaSession.metadata = new MediaMetadata({
            title: title || 'Maruka Broadcast',
            artist: artist || 'Maruka Operations',
            album: 'Maruka Announcer',
            artwork: [
                { src: resolvedArt, sizes: '512x512', type: 'image/png' }
            ]
        });

        // Register Media Session event handlers
        try {
            navigator.mediaSession.setActionHandler('play', function() {
                window.togglePlayPause();
            });
            navigator.mediaSession.setActionHandler('pause', function() {
                window.togglePlayPause();
            });
            navigator.mediaSession.setActionHandler('previoustrack', function() {
                if (typeof window.playPreviousSong === 'function') {
                    window.playPreviousSong();
                }
            });
            navigator.mediaSession.setActionHandler('nexttrack', function() {
                if (typeof window.playNextSong === 'function') {
                    window.playNextSong();
                }
            });
        } catch (e) {
            console.warn("MediaSession action handlers failed to bind:", e);
        }
    }
}

window.playSong = function (ytmusicId, title, artist, thumbnail, durationSec, queueItemId = null) {
    // Stop any active local HTML5 audio
    stopLocalAudio();

    if (window.ytPlayer && typeof window.ytPlayer.loadVideoById === 'function') {
        const fallbackThumb = thumbnail || (ytmusicId ? `https://i.ytimg.com/vi/${ytmusicId}/hqdefault.jpg` : '/images/default-album.png');
        // Update now playing item tracking
        window.nowPlayingItem = {
            id: queueItemId,
            ytmusic_id: ytmusicId,
            title: title,
            artist: artist,
            thumbnail: fallbackThumb,
            duration: durationSec
        };

        window.Maruka.isSongPlaying = true;
        window.activeAudioType = 'SONG';

        window.ytPlayer.loadVideoById(ytmusicId);
        window.ytPlayer.playVideo();

        // Enable silent background audio & media session controls
        startSilentBackgroundAudio();
        updateMediaSession(title, artist, fallbackThumb);
        if ('mediaSession' in navigator) {
            navigator.mediaSession.playbackState = 'playing';
        }

        // Update player deck UI safely
        safeSetText('player-title', title);
        safeSetText('player-artist', artist);
        safeSetSrc('player-thumb', fallbackThumb);
        safeSetText('player-time-total', formatDuration(durationSec));

        updateQueueControlButtons();
    }
};

window.playWebAudio = function (filePath, type, name) {
    const startPlay = () => {
        // Stop current local audio if any
        stopLocalAudio();

        window.activeAudioType = type;

        // Check if we have a preloaded audio object for this filePath
        if (window.preloadedAudios && window.preloadedAudios[filePath]) {
            window.activeAudioObj = window.preloadedAudios[filePath];
            // Reset position to start
            window.activeAudioObj.currentTime = 0;
        } else {
            window.activeAudioObj = new Audio(filePath);
        }

        // Set loop value if active
        window.activeAudioObj.loop = !!window.Maruka.isLoopActive;

        // Set volume based on slider
        const slider = document.getElementById('player-volume-slider');
        if (slider) {
            window.activeAudioObj.volume = slider.value / 100;
        }

        // Sync play/pause button state to show pause icon
        const playIcon = document.getElementById('player-play-icon');
        if (playIcon) {
            playIcon.className = 'fa-solid fa-pause text-lg';
        }

        // Enable silent background audio & media session controls
        startSilentBackgroundAudio();
        updateMediaSession(name, type, '/images/default-album.png');
        if ('mediaSession' in navigator) {
            navigator.mediaSession.playbackState = 'playing';
        }

        // Update Player Deck UI safely
        safeSetText('player-title', name);
        safeSetText('player-artist', type);
        safeSetSrc('player-thumb', '/images/default-album.png');
        safeSetText('indicator-deck-type', `DECK ${type}`);
        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-indigo-950 text-indigo-400 border border-indigo-900 tracking-wider');
        syncDeckDot('PLAYING');

        // Immediately reset times to prevent duration sticking
        safeSetText('player-time-total', '00:00');
        safeSetText('player-time-current', '00:00');
        safeSetStyleWidth('player-progress-bar', '0%');

        window.activeAudioObj.onloadedmetadata = function () {
            safeSetText('player-time-total', formatDuration(Math.round(window.activeAudioObj.duration)));
        };

        window.activeAudioObj.onerror = function (err) {
            console.error("Audio failed to load:", err);
            showToast('Playback Error', 'Failed to load announcement clip.', 'warning');

            // Restore deck state
            if (window.pausedSongByAnnouncer && window.activeAudioType !== 'ANNOUNCER') {
                if (window.ytPlayer && typeof window.ytPlayer.playVideo === 'function') {
                    window.ytPlayer.setVolume(0);
                    window.ytPlayer.playVideo();

                    const fadeInDuration = (window.Maruka && typeof window.Maruka.audioFadeInDuration === 'number') ? window.Maruka.audioFadeInDuration : 2.0;
                    const targetVol = getVolumeSliderValue();
                    fadeYtPlayer(targetVol, fadeInDuration);
                }
                window.pausedSongByAnnouncer = false;
                window.activeAudioType = 'SONG';

                if (window.nowPlayingItem) {
                    safeSetText('player-title', window.nowPlayingItem.title);
                    safeSetText('player-artist', window.nowPlayingItem.artist);
                    safeSetSrc('player-thumb', window.nowPlayingItem.thumbnail || '/images/default-album.png');
                    safeSetText('player-time-total', formatDuration(window.nowPlayingItem.duration));
                }
            } else {
                const wasPausedByAnnouncer = window.pausedSongByAnnouncer && window.activeAudioType === 'ANNOUNCER';
                window.pausedSongByAnnouncer = false;

                if (window.nowPlayingItem) {
                    window.activeAudioType = 'SONG';
                    safeSetText('player-title', window.nowPlayingItem.title);
                    safeSetText('player-artist', window.nowPlayingItem.artist);
                    safeSetSrc('player-thumb', window.nowPlayingItem.thumbnail || '/images/default-album.png');
                    safeSetText('player-time-total', formatDuration(window.nowPlayingItem.duration));

                    if (wasPausedByAnnouncer) {
                        safeSetText('indicator-deck-type', 'DECK PAUSED');
                        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                        syncDeckDot('PAUSED');
                    } else {
                        safeSetText('indicator-deck-type', 'DECK LOADED');
                        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                        syncDeckDot('LOADED');
                    }

                    const playIcon = document.getElementById('player-play-icon');
                    if (playIcon) {
                        playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
                    }
                } else {
                    safeSetText('player-title', 'Not Playing');
                    safeSetText('player-artist', 'No track in active deck');
                    safeSetSrc('player-thumb', '/images/default-album.png');
                    safeSetText('indicator-deck-type', 'DECK EMPTY');
                    safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                    syncDeckDot('EMPTY');

                    const playIcon = document.getElementById('player-play-icon');
                    if (playIcon) {
                        playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
                    }
                    window.activeAudioType = null;
                }
            }
            loadQueueDetails();
        };

        window.activeAudioObj.onended = function () {
            // If we paused a song, resume it automatically
            if (window.pausedSongByAnnouncer && window.activeAudioType !== 'ANNOUNCER') {
                if (window.ytPlayer && typeof window.ytPlayer.playVideo === 'function') {
                    window.ytPlayer.setVolume(0);
                    window.ytPlayer.playVideo();

                    const fadeInDuration = (window.Maruka && typeof window.Maruka.audioFadeInDuration === 'number') ? window.Maruka.audioFadeInDuration : 2.0;
                    const targetVol = getVolumeSliderValue();
                    fadeYtPlayer(targetVol, fadeInDuration);
                }
                window.pausedSongByAnnouncer = false;
                window.activeAudioType = 'SONG';

                // Restore song title to deck
                if (window.nowPlayingItem) {
                    safeSetText('player-title', window.nowPlayingItem.title);
                    safeSetText('player-artist', window.nowPlayingItem.artist);
                    safeSetSrc('player-thumb', window.nowPlayingItem.thumbnail || '/images/default-album.png');
                    safeSetText('player-time-total', formatDuration(window.nowPlayingItem.duration));
                }
            } else {
                const wasPausedByAnnouncer = window.pausedSongByAnnouncer && window.activeAudioType === 'ANNOUNCER';
                window.pausedSongByAnnouncer = false;

                // No paused song by announcer. Check if there's a cued song in the deck
                if (window.nowPlayingItem) {
                    window.activeAudioType = 'SONG';
                    safeSetText('player-title', window.nowPlayingItem.title);
                    safeSetText('player-artist', window.nowPlayingItem.artist);
                    safeSetSrc('player-thumb', window.nowPlayingItem.thumbnail || '/images/default-album.png');
                    safeSetText('player-time-total', formatDuration(window.nowPlayingItem.duration));

                    if (wasPausedByAnnouncer) {
                        safeSetText('indicator-deck-type', 'DECK PAUSED');
                        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                        syncDeckDot('PAUSED');
                    } else {
                        safeSetText('indicator-deck-type', 'DECK LOADED');
                        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                        syncDeckDot('LOADED');
                    }

                    // Sync play/pause button state back to play icon since it's only cued (not playing)
                    const playIcon = document.getElementById('player-play-icon');
                    if (playIcon) {
                        playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
                    }
                } else {
                    // Truly nothing in deck
                    safeSetText('player-title', 'Not Playing');
                    safeSetText('player-artist', 'No track in active deck');
                    safeSetSrc('player-thumb', '/images/default-album.png');
                    safeSetText('indicator-deck-type', 'DECK EMPTY');
                    safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                    syncDeckDot('EMPTY');

                    // Sync play/pause button state back to play icon
                    const playIcon = document.getElementById('player-play-icon');
                    if (playIcon) {
                        playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
                    }
                    window.activeAudioType = null;
                }
            }
            loadQueueDetails();
        };

        window.activeAudioObj.play().catch(err => {
            console.error("Audio playback error:", err);
        });
        loadQueueDetails();
    };

    // If a song is currently playing, pause it automatically with fade-out
    if (window.ytPlayer && typeof window.ytPlayer.getPlayerState === 'function' && window.ytPlayer.getPlayerState() === YT.PlayerState.PLAYING) {
        const fadeOutDuration = (window.Maruka && typeof window.Maruka.audioFadeOutDuration === 'number') ? window.Maruka.audioFadeOutDuration : 2.0;

        fadeYtPlayer(0, fadeOutDuration, function () {
            window.ytPlayer.pauseVideo();
            window.pausedSongByAnnouncer = true;

            // Restore volume back to slider level
            const targetVol = getVolumeSliderValue();
            window.ytPlayer.setVolume(targetVol);

            // Start local audio
            startPlay();
        });
    } else {
        startPlay();
    }
};


function stopLocalAudio() {
    if (window.activeAudioObj) {
        window.activeAudioObj.pause();
        window.activeAudioObj = null;
        loadQueueDetails();
    }
    window.activeAudioType = null;
    if ('mediaSession' in navigator) {
        navigator.mediaSession.playbackState = 'none';
    }
}

function stopAllPlayback() {
    if (window.activeYtFadeInterval) {
        clearInterval(window.activeYtFadeInterval);
        window.activeYtFadeInterval = null;
    }
    window.ytPlayerIsFadingOut = false;
    window.ytPlayerIsFadingIn = false;

    if (window.ytPlayer && typeof window.ytPlayer.stopVideo === 'function') {
        window.ytPlayer.stopVideo();
        // Clear the loaded video so it truly stops
        try { window.ytPlayer.clearVideo(); } catch (e) { }
    }
    window.Maruka.isSongPlaying = false;
    stopLocalAudio();
    stopSilentBackgroundAudio();
    window.pausedSongByAnnouncer = false;
    window.nowPlayingItem = null;

    if ('mediaSession' in navigator) {
        navigator.mediaSession.playbackState = 'none';
    }

    // Reset UI safely
    safeSetText('player-title', 'Not Playing');
    safeSetText('player-artist', 'No track in active deck');
    safeSetSrc('player-thumb', '/images/default-album.png');
    safeSetStyleWidth('player-progress-bar', '0%');
    safeSetText('player-time-current', '00:00');
    safeSetText('player-time-total', '00:00');
    safeSetText('indicator-deck-type', 'DECK EMPTY');
    safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
    syncDeckDot('EMPTY');

    // Sync play/pause button state back to play icon
    const playIcon = document.getElementById('player-play-icon');
    if (playIcon) {
        playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
    }

    updateQueueControlButtons();
}

function updateQueueControlButtons() {
    const playQueueBtn = document.getElementById('player-play-queue-btn');
    const stopEndBtn = document.getElementById('player-stop-end-btn');

    const isPlaying = window.Maruka.isSongPlaying && window.activeAudioType === 'SONG' && window.nowPlayingItem !== null;

    if (playQueueBtn) {
        if (isPlaying) {
            playQueueBtn.disabled = true;
            playQueueBtn.classList.add('opacity-40', 'cursor-not-allowed');
            playQueueBtn.classList.remove('hover:bg-blue-500');
        } else {
            playQueueBtn.disabled = false;
            playQueueBtn.classList.remove('opacity-40', 'cursor-not-allowed');
            playQueueBtn.classList.add('hover:bg-blue-500');
        }
    }

    if (stopEndBtn) {
        if (isPlaying) {
            stopEndBtn.classList.remove('opacity-40', 'cursor-not-allowed');
            stopEndBtn.classList.add('hover:bg-slate-700');
            // If already active, keep active style
            if (window.Maruka.stopAndClearOnEnd) {
                stopEndBtn.className = 'w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-rose-600 hover:bg-rose-500 text-white rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none pointer-events-auto';
            } else {
                stopEndBtn.className = 'w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-slate-800 hover:bg-slate-700 text-slate-400 rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none pointer-events-auto';
            }
        } else {
            window.Maruka.stopAndClearOnEnd = false;
            stopEndBtn.className = 'w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-slate-800 text-slate-400 rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none opacity-40 cursor-not-allowed pointer-events-auto';
        }
    }
}
window.updateQueueControlButtons = updateQueueControlButtons;

function triggerStopOnEnd() {
    const currentItem = window.nowPlayingItem;

    const stopAction = () => {
        if (window.activeYtFadeInterval) {
            clearInterval(window.activeYtFadeInterval);
            window.activeYtFadeInterval = null;
        }
        window.ytPlayerIsFadingOut = false;
        window.ytPlayerIsFadingIn = false;

        // Stop playback
        if (window.ytPlayer && typeof window.ytPlayer.stopVideo === 'function') {
            window.ytPlayer.stopVideo();
            try { window.ytPlayer.clearVideo(); } catch (e) { }
        }
        stopLocalAudio();
        window.pausedSongByAnnouncer = false;
        window.nowPlayingItem = null;
        window.Maruka.isSongPlaying = false;

        // Reset UI safely
        safeSetText('player-title', 'Not Playing');
        safeSetText('player-artist', 'No track in active deck');
        safeSetSrc('player-thumb', '/images/default-album.png');
        safeSetStyleWidth('player-progress-bar', '0%');
        safeSetText('player-time-current', '00:00');
        safeSetText('player-time-total', '00:00');
        safeSetText('indicator-deck-type', 'DECK EMPTY');
        safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
        syncDeckDot('EMPTY');

        const playIcon = document.getElementById('player-play-icon');
        if (playIcon) {
            playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
        }

        // Reset Stop on End button state
        window.Maruka.stopAndClearOnEnd = false;

        // Enable Play Queue button, disable Stop button
        updateQueueControlButtons();

        loadQueueDetails();

        // Cue/load the next song in a stopped state so the deck displays it
        axios.get('/api/queue')
            .then(res => {
                const data = res.data;
                if (data.next_queue && data.next_queue.length > 0) {
                    const nextItem = data.next_queue[0];
                    const fallbackThumb = nextItem.song.thumbnail || (nextItem.song.ytmusic_id ? `https://i.ytimg.com/vi/${nextItem.song.ytmusic_id}/hqdefault.jpg` : '/images/default-album.png');
                    window.nowPlayingItem = {
                        id: nextItem.id,
                        ytmusic_id: nextItem.song.ytmusic_id,
                        title: nextItem.song.title,
                        artist: nextItem.song.artist,
                        thumbnail: fallbackThumb,
                        duration: nextItem.song.duration
                    };
                    if (window.ytPlayer && typeof window.ytPlayer.cueVideoById === 'function') {
                        window.ytPlayer.cueVideoById(nextItem.song.ytmusic_id);
                    }
                    safeSetText('player-title', nextItem.song.title);
                    safeSetText('player-artist', nextItem.song.artist);
                    safeSetSrc('player-thumb', fallbackThumb);
                    safeSetText('player-time-total', formatDuration(nextItem.song.duration));
                }
            });
    };

    if (currentItem && currentItem.id) {
        axios.post(`/api/queue/${currentItem.id}/played`)
            .then(() => {
                stopAction();
            })
            .catch(() => {
                stopAction();
            });
    } else {
        stopAction();
    }
}

window.toggleStopOnEnd = function () {
    const isPlaying = window.Maruka.isSongPlaying && window.activeAudioType === 'SONG' && window.nowPlayingItem !== null;
    if (!isPlaying) {
        showToast('Stop on End', 'Play music first to use Stop on End.', 'info');
        return;
    }

    window.Maruka.stopAndClearOnEnd = !window.Maruka.stopAndClearOnEnd;
    const btn = document.getElementById('player-stop-end-btn');
    if (btn) {
        if (window.Maruka.stopAndClearOnEnd) {
            btn.className = 'w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-rose-600 hover:bg-rose-500 text-white rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none pointer-events-auto';
            showToast('Stop on End', 'Playback will stop and advance to the next track when this song finishes.', 'warning');
        } else {
            btn.className = 'w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-slate-800 hover:bg-slate-700 text-slate-400 rounded-full flex items-center justify-center shadow-lg transition active:scale-95 focus:outline-none pointer-events-auto';
            showToast('Stop on End', 'Auto-stop on track completion disabled.', 'info');
        }
    }
};

// 3. Queue Drag & Drop Handlers
window.onQueueDragStart = function (e, id) {
    if (window.Maruka.safeMode) {
        e.preventDefault();
        if (window.showToast) {
            window.showToast('Safe Mode Active', 'Disable Safe Mode in the top-right toggle switch to reorder the play queue.', 'warning');
        }
        return;
    }
    e.dataTransfer.setData('text/plain', id);
    e.dataTransfer.effectAllowed = 'move';
    e.currentTarget.classList.add('opacity-20');
};

window.onQueueDragEnd = function (e) {
    e.currentTarget.classList.remove('opacity-20');
};

window.onQueueDragOver = function (e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
};

window.onQueueDragEnter = function (e) {
    e.preventDefault();
    const container = e.currentTarget.closest('[draggable]');
    if (container) {
        container.classList.add('border-blue-500/80', 'bg-slate-900/80');
    }
};

window.onQueueDragLeave = function (e) {
    const container = e.currentTarget.closest('[draggable]');
    if (container) {
        container.classList.remove('border-blue-500/80', 'bg-slate-900/80');
    }
};

window.onQueueDrop = function (e, targetId) {
    e.preventDefault();
    const container = e.currentTarget.closest('[draggable]');
    if (container) {
        container.classList.remove('border-blue-500/80', 'bg-slate-900/80');
    }

    const sourceId = parseInt(e.dataTransfer.getData('text/plain'), 10);
    if (isNaN(sourceId) || sourceId === targetId) {
        return;
    }

    const list = document.getElementById('queue-items-list');
    if (!list) return;

    const itemElements = Array.from(list.querySelectorAll('[data-id]'));
    const itemIds = itemElements.map(el => parseInt(el.getAttribute('data-id'), 10));

    const sourceIndex = itemIds.indexOf(sourceId);
    const targetIndex = itemIds.indexOf(targetId);

    if (sourceIndex !== -1 && targetIndex !== -1) {
        itemIds.splice(sourceIndex, 1);
        itemIds.splice(targetIndex, 0, sourceId);

        window.showLoadingOverlay('Reordering play queue...');
        axios.post('/api/queue/reorder', { item_ids: itemIds })
            .then(() => {
                showToast('Queue Reordered', 'Tracks rearranged successfully.', 'success');
                loadQueueDetails(false);
            })
            .catch(err => {
                showToast('Error', 'Failed to reorder queue.', 'danger');
                loadQueueDetails(false);
            })
            .finally(() => {
                window.hideLoadingOverlay();
            });
    }
};

// 3. Queue Logic
window.loadQueueDetails = function (forceSpinner = false) {
    const list = document.getElementById('queue-items-list');
    const badge = document.getElementById('queue-count-badge');
    if (!list) return;

    if (forceSpinner) {
        list.innerHTML = `
            <div class="h-full flex items-center justify-center py-12">
                <i class="fa-solid fa-circle-notch animate-spin text-3xl text-blue-500"></i>
            </div>
        `;
    }

    axios.get('/api/queue')
        .then(res => {
            const data = res.data;
            const items = data.full_queue || [];
            window.fullQueue = items;

            // Auto-cue the first unplayed track if nothing is currently playing
            if (!window.nowPlayingItem && items.length > 0) {
                const firstUnplayed = items.find(i => !i.is_played);
                if (firstUnplayed && firstUnplayed.song) {
                    const fallbackThumb = firstUnplayed.song.thumbnail || (firstUnplayed.song.ytmusic_id ? `https://i.ytimg.com/vi/${firstUnplayed.song.ytmusic_id}/hqdefault.jpg` : '/images/default-album.png');
                    window.nowPlayingItem = {
                        id: firstUnplayed.id,
                        ytmusic_id: firstUnplayed.song.ytmusic_id,
                        title: firstUnplayed.song.title,
                        artist: firstUnplayed.song.artist,
                        thumbnail: fallbackThumb,
                        duration: firstUnplayed.song.duration
                    };

                    // Update the player deck UI to show the cued track
                    safeSetText('player-title', firstUnplayed.song.title);
                    safeSetText('player-artist', firstUnplayed.song.artist);
                    safeSetSrc('player-thumb', fallbackThumb);
                    safeSetText('player-time-total', formatDuration(firstUnplayed.song.duration));
                    safeSetText('indicator-deck-type', 'DECK LOADED');
                    safeSetClass('indicator-deck-type', 'hidden md:block text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-md bg-slate-800 text-slate-400 border border-slate-700 tracking-wider');
                    syncDeckDot('LOADED');

                    // Pre-cue the video in the YouTube player without playing
                    if (window.ytPlayer && typeof window.ytPlayer.cueVideoById === 'function') {
                        window.ytPlayer.cueVideoById(firstUnplayed.song.ytmusic_id);
                    }
                }
            }

            if (badge) {
                // Count only unplayed items for the active badge
                const activeCount = items.filter(i => !i.is_played).length;
                badge.innerText = activeCount;
            }

            if (window.Maruka && data.recommendations_count !== undefined) {
                window.Maruka.recommendationsLimit = data.recommendations_count;
            }

            if (items.length === 0) {
                list.innerHTML = `
                    <div class="h-full flex flex-col items-center justify-center text-center p-8 select-none text-slate-500">
                        <i class="fa-solid fa-list-ol text-3xl mb-3 text-slate-700"></i>
                        <p class="text-xs font-semibold">Play queue is currently empty.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            items.forEach((item, idx) => {
                const thumb = item.song.thumbnail || '/images/default-album.png';
                const durationStr = formatDuration(item.song.duration);

                // Only the currently playing item is fully opaque; all other items are transparent
                const isNowPlaying = window.nowPlayingItem && window.nowPlayingItem.id === item.id;
                const opacityClass = isNowPlaying ? '' : 'opacity-40';
                const recBadge = item.is_recommended ? `<span class="text-[8px] font-extrabold uppercase tracking-wider text-purple-400 bg-purple-900/30 border border-purple-800/50 px-1.5 py-0.5 rounded-full ml-1">Rec</span>` : '';
                const playlistBadge = item.is_playlist ? `<span class="text-[8px] font-extrabold uppercase tracking-wider text-blue-400 bg-blue-900/30 border border-blue-800/50 px-1.5 py-0.5 rounded-full ml-1">Playlist</span>` : '';
                const playingBadge = isNowPlaying ? `<span class="text-[8px] font-extrabold uppercase tracking-wider text-emerald-400 bg-emerald-900/30 border border-emerald-800/50 px-1.5 py-0.5 rounded-full ml-1 animate-pulse">Now</span>` : '';
                // Unavailable flag handling (some videos may be unplayable)
                const isUnavailable = item.song && (item.song.unavailable || item.song.is_unavailable || item.song.unplayable || (item.song.metadata && item.song.metadata.unavailable));
                const unavailableBadge = isUnavailable ? `<span class="text-[8px] font-extrabold uppercase tracking-wider text-red-400 bg-red-900/30 border border-red-800/50 px-1.5 py-0.5 rounded-full ml-1">Unavailable</span>` : '';

                html += `
                    <div data-id="${item.id}" draggable="true" ondragstart="onQueueDragStart(event, ${item.id})" ondragend="onQueueDragEnd(event)" ondragover="onQueueDragOver(event)" ondragenter="onQueueDragEnter(event)" ondragleave="onQueueDragLeave(event)" ondrop="onQueueDrop(event, ${item.id})" class="flex items-center justify-between p-2 sm:p-3 bg-slate-950 hover:bg-slate-850/60 border ${isNowPlaying ? 'border-emerald-800/60' : 'border-slate-850'} rounded-xl sm:rounded-2xl transition group select-none ${opacityClass} gap-1.5">
                        <div class="flex items-center gap-2 sm:gap-3 overflow-hidden min-w-0 flex-1">
                            <i class="fa-solid fa-grip-vertical text-slate-650 cursor-grab shrink-0 mr-1 opacity-40 sm:opacity-0 group-hover:opacity-100 transition duration-150"></i>
                            <span class="text-[10px] sm:text-xs font-bold text-slate-500 w-3 sm:w-4 text-right shrink-0">${idx + 1}</span>
                            <img src="${thumb}" class="w-7 h-7 sm:w-8 sm:h-8 rounded-md sm:rounded-lg object-cover bg-slate-900 border border-slate-800 shrink-0" onerror="this.src='/images/default-album.png'">
                            <div onclick='playQueueItemFromClick(${item.id}, "${item.song.ytmusic_id}", ${JSON.stringify(item.song.title).replace(/'/g, "&#39;")}, ${JSON.stringify(item.song.artist).replace(/'/g, "&#39;")}, ${JSON.stringify(item.song.thumbnail || '').replace(/'/g, "&#39;")}, ${item.song.duration || 0})' class="overflow-hidden min-w-0 flex-1 cursor-pointer">
                                <h4 class="text-[10px] sm:text-[11px] font-bold text-white leading-tight mb-0.5 flex items-center gap-1 ${isNowPlaying ? '' : 'line-clamp-1'}">${isNowPlaying ? '<span class="queue-now-playing-title">' + item.song.title + '</span>' : item.song.title}${playingBadge}${unavailableBadge}${recBadge}${playlistBadge}</h4>
                                <span class="text-[8px] sm:text-[9px] text-slate-400 line-clamp-1">${item.song.artist}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                            <span class="text-[8px] sm:text-[9px] font-bold text-slate-500 hidden sm:inline">${durationStr}</span>
                            <button onclick='removeQueueItem(${item.id}, ${JSON.stringify(item.song.title).replace(/'/g, "&#39;")})' class="p-1 sm:p-1.5 text-slate-500 rounded-lg transition hover:bg-slate-850 hover:text-white focus:outline-none">
                                <i class="fa-solid fa-trash-can text-[10px] sm:text-xs"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            list.innerHTML = html;
            updateQueueControlButtons();
        });
};

window.playQueueItem = function (itemId, ytmusicId, title, artist, thumbnail, duration) {
    if (window.fullQueue) {
        const idx = window.fullQueue.findIndex(item => item.id === itemId);
        if (idx !== -1) {
            window.fullQueue.forEach((item, i) => {
                item.is_played = i <= idx;
            });
        }
    }
    axios.post(`/api/queue/${itemId}/played`)
        .then(() => {
            if (window.loadQueueDetails) {
                window.loadQueueDetails(false);
            }
        })
        .catch(err => {
            console.error("Failed to sync playback state to server:", err);
        });
    playSong(ytmusicId, title, artist, thumbnail, duration, itemId);
};

window.playQueueItemFromClick = function (itemId, ytmusicId, title, artist, thumbnail, duration) {
    if (window.Maruka.safeMode) {
        showToast('Safe Mode', 'Direct track selection is locked in Safe Mode. Use Play Queue button instead.', 'warning');
        return;
    }
    playQueueItem(itemId, ytmusicId, title, artist, thumbnail, duration);
};

window.addSongToQueue = function (song) {
    window.showLoadingOverlay('Adding track to play queue...');
    axios.post('/api/queue', song)
        .then(() => {
            showToast('Added', `${song.title} added to operations play queue.`, 'success');
            loadQueueDetails();
            document.getElementById('tab-queue')?.click();
        })
        .catch(() => {
            showToast('Error', 'Failed to append track to queue.', 'danger');
        })
        .finally(() => {
            window.hideLoadingOverlay();
        });
};

window.loadPlaylistToQueue = function (playlistId) {
    (async () => {
        try {
            window.showLoadingOverlay('Loading playlist into play queue...');

            const res = await axios.get(`/api/playlists/${playlistId}`);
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
                try {
                    await axios.post('/api/queue', {
                        ytmusic_id: song.ytmusic_id,
                        title: song.title,
                        artist: song.artist,
                        album: song.album,
                        thumbnail: song.thumbnail,
                        duration: song.duration,
                        metadata: metadata,
                        is_playlist: true
                    });
                } catch (err) {
                    console.warn(`Failed to add track ${song.title} to queue (it might be marked as unavailable):`, err);
                }
            }

            showToast('Success', `Loaded ${playlist.songs.length} tracks into the play queue.`, 'success');

            if (window.loadQueueDetails) {
                window.loadQueueDetails();
            }
            if (window.location.pathname === '/') {
                document.getElementById('tab-queue')?.click();
            } else {
                navigateToPath('/?tab=queue');
            }
        } catch (error) {
            showToast('Error', 'Failed to load tracks into queue.', 'danger');
        } finally {
            window.hideLoadingOverlay();
        }
    })();
};
window.addManualRecommendations = function () {
    const btn = document.getElementById('btn-manual-recommendations');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Adding...`;
    }

    const list = document.getElementById('queue-items-list');
    if (list) {
        // If empty placeholder is shown, clear it
        if (list.querySelector('.fa-list-ol')) {
            list.innerHTML = '';
        }

        const count = window.Maruka && window.Maruka.recommendationsLimit ? window.Maruka.recommendationsLimit : 5;

        const shimmerHtml = `
            <div class="shimmer-card flex items-center justify-between p-2 sm:p-3 bg-slate-950/40 border border-slate-900 rounded-xl sm:rounded-2xl gap-1.5 opacity-70">
                <div class="flex items-center gap-2 sm:gap-3 overflow-hidden min-w-0 flex-1">
                    <span class="w-3 sm:w-4 bg-slate-900 h-3 rounded shrink-0 shimmer-sweep"></span>
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-md sm:rounded-lg bg-slate-900 shrink-0 border border-slate-850 shimmer-sweep"></div>
                    <div class="overflow-hidden min-w-0 flex-1 space-y-2">
                        <div class="h-2.5 bg-slate-900 rounded w-2/3 shimmer-sweep"></div>
                        <div class="h-2 bg-slate-900 rounded w-1/3 shimmer-sweep"></div>
                    </div>
                </div>
                <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                    <div class="h-2 bg-slate-900 rounded w-6 hidden sm:inline shimmer-sweep"></div>
                    <div class="w-6 h-6 bg-slate-900 rounded-lg shimmer-sweep"></div>
                </div>
            </div>
        `;

        // Append shimmers equal to recommendation setting limit
        let shimmers = '';
        for (let i = 0; i < count; i++) {
            shimmers += shimmerHtml;
        }
        list.insertAdjacentHTML('beforeend', shimmers);

        // Smooth scroll to bottom
        setTimeout(() => {
            list.scrollTo({
                top: list.scrollHeight,
                behavior: 'smooth'
            });
        }, 50);
    }

    axios.post('/api/queue/recommendations')
        .then(res => {
            showToast('Added', res.data.message || 'Recommendations added successfully.', 'success');
            loadQueueDetails(false);
        })
        .catch(err => {
            const errMsg = err.response?.data?.message || 'Failed to add recommendations.';
            showToast('Warning', errMsg, 'warning');
            loadQueueDetails(false);
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i> Add Recommendations`;
            }
        });
};

window.removeQueueItem = function (id, song_title) {
    const performDelete = () => {
        axios.delete(`/api/queue/${id}`)
            .then(() => {
                showToast('Removed', 'Track removed from queue.', 'success');
                loadQueueDetails();
            });
    };

    if (window.Maruka.safeMode) {
        window.openConfirmModal({
            title: 'Hapus Antrean Lagu',
            message: 'Apakah Anda yakin ingin menghapus lagu "' + song_title + '" dari antrean?',
            confirmText: 'Hapus',
            type: 'danger',
            onConfirm: performDelete
        });
    } else {
        performDelete();
    }
};

window.playNextSong = function () {
    const items = window.fullQueue || [];
    const currentId = window.nowPlayingItem ? window.nowPlayingItem.id : null;

    let nextItem = null;
    if (currentId) {
        const currentIndex = items.findIndex(item => item.id === currentId);
        if (currentIndex !== -1 && currentIndex < items.length - 1) {
            nextItem = items[currentIndex + 1];
        }
    } else if (items.length > 0) {
        nextItem = items.find(item => !item.is_played) || items[0];
    }

    if (nextItem) {
        playQueueItem(nextItem.id, nextItem.song.ytmusic_id, nextItem.song.title, nextItem.song.artist, nextItem.song.thumbnail, nextItem.song.duration);
    } else {
        // Fallback: load queue details from server
        axios.get('/api/queue')
            .then(res => {
                const data = res.data;
                const freshItems = data.full_queue || [];
                window.fullQueue = freshItems;
                
                let fallbackNext = null;
                if (currentId) {
                    const currentIndex = freshItems.findIndex(item => item.id === currentId);
                    if (currentIndex !== -1 && currentIndex < freshItems.length - 1) {
                        fallbackNext = freshItems[currentIndex + 1];
                    }
                } else if (freshItems.length > 0) {
                    fallbackNext = freshItems.find(item => !item.is_played) || freshItems[0];
                }
                
                if (fallbackNext) {
                    playQueueItem(fallbackNext.id, fallbackNext.song.ytmusic_id, fallbackNext.song.title, fallbackNext.song.artist, fallbackNext.song.thumbnail, fallbackNext.song.duration);
                } else {
                    showToast('Queue Ended', 'No more tracks in the play queue.', 'info');
                    stopAllPlayback();
                }
            })
            .catch(err => {
                console.error("Failed to load queue for playNextSong:", err);
                showToast('Queue Ended', 'No more tracks in the play queue.', 'info');
                stopAllPlayback();
            });
    }
};

window.playPreviousSong = function () {
    const items = window.fullQueue || [];
    const currentId = window.nowPlayingItem ? window.nowPlayingItem.id : null;

    let prevItem = null;
    if (currentId) {
        const currentIndex = items.findIndex(item => item.id === currentId);
        if (currentIndex > 0) {
            prevItem = items[currentIndex - 1];
        }
    }

    if (prevItem) {
        playQueueItem(prevItem.id, prevItem.song.ytmusic_id, prevItem.song.title, prevItem.song.artist, prevItem.song.thumbnail, prevItem.song.duration);
    } else {
        // Restart current song from start
        if (window.activeAudioType === 'SONG' && window.ytPlayer && typeof window.ytPlayer.seekTo === 'function') {
            window.ytPlayer.seekTo(0, true);
        } else if (window.activeAudioObj) {
            window.activeAudioObj.currentTime = 0;
        }
        showToast('Restarting Track', 'No previous track in history. Restarting current track.', 'info');
    }
};

// 4. Safe Mode and Smart Lock Workflows
window.updateLockUI = function () {
    const isSafe = window.Maruka.safeMode;

    // Toggle play buttons in search results list immediately
    document.querySelectorAll('.search-play-btn').forEach(btn => {
        if (isSafe) {
            btn.disabled = true;
            btn.setAttribute('title', 'Direct playing wait-music is locked in Safe Mode');
            btn.classList.add('opacity-40', 'cursor-not-allowed');
            btn.classList.remove('bg-emerald-600/15', 'hover:bg-emerald-600', 'text-emerald-400', 'hover:text-white');
        } else {
            btn.disabled = false;
            btn.removeAttribute('title');
            btn.classList.remove('opacity-40', 'cursor-not-allowed');
            btn.classList.add('bg-emerald-600/15', 'hover:bg-emerald-600', 'text-emerald-400', 'hover:text-white');
        }
    });

    // Toggle progress bar timeline seek view during safe mode
    const progressContainer = document.getElementById('player-progress-container');
    if (progressContainer) {
        if (isSafe) {
            progressContainer.classList.add('hidden');
        } else {
            progressContainer.classList.remove('hidden');
        }
    }

    // Toggle next/previous buttons view during safe mode
    const prevBtn = document.getElementById('player-prev-btn');
    const nextBtn = document.getElementById('player-next-btn');
    if (isSafe) {
        if (prevBtn) prevBtn.classList.add('hidden');
        if (nextBtn) nextBtn.classList.add('hidden');
    } else {
        if (prevBtn) prevBtn.classList.remove('hidden');
        if (nextBtn) nextBtn.classList.remove('hidden');
    }

    // Toggle header switch active class
    const toggleBtn = document.getElementById('global-safe-mode-toggle');
    if (toggleBtn) {
        const span = toggleBtn.querySelector('span');
        if (isSafe) {
            toggleBtn.classList.remove('bg-slate-700');
            toggleBtn.classList.add('bg-blue-600');
            span.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out translate-x-5';
        } else {
            toggleBtn.classList.remove('bg-blue-600');
            toggleBtn.classList.add('bg-slate-700');
            span.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out translate-x-0';
        }
    }

    // Enforce lock states on dashboard buttons
    const btnMulai = document.getElementById('btn-mulai');
    const btnSelesai = document.getElementById('btn-selesai');
    const btnKeberangkatan = document.getElementById('btn-keberangkatan');

    if (!btnMulai || !btnSelesai || !btnKeberangkatan) return;

    if (isSafe) {
        let state = localStorage.getItem('maruka_workflow_state') || 'START';

        // Reset states
        btnMulai.disabled = true;
        btnMulai.className = 'relative group bg-slate-900 border border-slate-800 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden opacity-50 cursor-not-allowed';
        document.getElementById('lock-mulai').innerText = 'Locked';
        document.getElementById('lock-mulai').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-slate-500 bg-slate-950/80 border border-slate-800';

        btnSelesai.disabled = true;
        btnSelesai.className = 'relative group bg-slate-900 border border-slate-800 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden opacity-50 cursor-not-allowed';
        document.getElementById('lock-selesai').innerText = 'Locked';
        document.getElementById('lock-selesai').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-slate-500 bg-slate-950/80 border border-slate-800';

        btnKeberangkatan.disabled = true;
        btnKeberangkatan.className = 'relative group bg-slate-900 border border-slate-800 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden opacity-50 cursor-not-allowed';
        document.getElementById('lock-keberangkatan').innerText = 'Locked';
        document.getElementById('lock-keberangkatan').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-slate-500 bg-slate-950/80 border border-slate-800';

        if (state === 'START') {
            btnMulai.disabled = false;
            btnMulai.className = 'relative group bg-slate-900 border border-slate-800 hover:border-blue-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]';
            document.getElementById('lock-mulai').innerText = 'Active';
            document.getElementById('lock-mulai').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-emerald-400 bg-emerald-950/40 border border-emerald-900/50';
        } else if (state === 'END') {
            btnSelesai.disabled = false;
            btnSelesai.className = 'relative group bg-slate-900 border border-slate-800 hover:border-emerald-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]';
            document.getElementById('lock-selesai').innerText = 'Active';
            document.getElementById('lock-selesai').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-emerald-400 bg-emerald-950/40 border border-emerald-900/50';
        } else if (state === 'DEPARTURE') {
            btnKeberangkatan.disabled = false;
            btnKeberangkatan.className = 'relative group bg-slate-900 border border-slate-800 hover:border-purple-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]';
            document.getElementById('lock-keberangkatan').innerText = 'Active';
            document.getElementById('lock-keberangkatan').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-emerald-400 bg-emerald-950/40 border border-emerald-900/50';
        }
    } else {
        // Unlock all buttons
        btnMulai.disabled = false;
        btnMulai.className = 'relative group bg-slate-900 border border-slate-800 hover:border-blue-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]';
        document.getElementById('lock-mulai').innerText = 'UNLOCKED';
        document.getElementById('lock-mulai').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-blue-400 bg-blue-950/40 border border-blue-900/50';

        btnSelesai.disabled = false;
        btnSelesai.className = 'relative group bg-slate-900 border border-slate-800 hover:border-emerald-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]';
        document.getElementById('lock-selesai').innerText = 'UNLOCKED';
        document.getElementById('lock-selesai').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-blue-400 bg-blue-950/40 border border-blue-900/50';

        btnKeberangkatan.disabled = false;
        btnKeberangkatan.className = 'relative group bg-slate-900 border border-slate-800 hover:border-purple-500 rounded-3xl p-4 md:p-6 text-left transition duration-300 shadow-lg flex flex-col justify-between h-36 md:h-48 select-none focus:outline-none overflow-hidden active:scale-[0.98]';
        document.getElementById('lock-keberangkatan').innerText = 'UNLOCKED';
        document.getElementById('lock-keberangkatan').className = 'text-[10px] md:text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider text-blue-400 bg-blue-950/40 border border-blue-900/50';
    }
};

window.triggerAnnouncer = function (type) {
    const path = window.Maruka && window.Maruka.announcerPaths ? window.Maruka.announcerPaths[type] : null;

    if (path) {
        // Human-friendly names for display
        let displayName = 'Mulai Announce';
        if (type === 'END_ANNOUNCE') {
            displayName = 'Selesai Announce';
        } else if (type === 'DEPARTURE') {
            displayName = 'Keberangkatan';
        }

        showToast('Triggered', `Playing announcer clip.`, 'success');

        // Play using local HTML5 Audio object immediately
        playWebAudio(path, 'ANNOUNCER', displayName);

        // If Safe Mode is ON, transition lock states
        if (window.Maruka.safeMode) {
            let nextState = 'START';
            if (type === 'START_ANNOUNCE') {
                nextState = 'END';
            } else if (type === 'END_ANNOUNCE') {
                nextState = 'DEPARTURE';
            } else if (type === 'DEPARTURE') {
                nextState = 'START';
            }
            localStorage.setItem('maruka_workflow_state', nextState);
            updateLockUI();
        }
    } else {
        showToast('Operational Warning', 'Active recording not uploaded yet.', 'warning');
    }
};

window.triggerEmergencyStop = function () {
    axios.post('/api/settings/emergency-stop')
        .then(() => {
            showToast('EMERGENCY HALT', 'Playback stopped and queues cleared.', 'danger');

            // Stop all audio immediately
            stopAllPlayback();

            // Reset workflows
            localStorage.setItem('maruka_workflow_state', 'START');

            // Reload Queue details if function exists
            loadQueueDetails();

            // Re-render locks
            updateLockUI();
        });
};

// 5. Music Search & Search Bar Integration
window.searchSongs = function () {
    const input = document.getElementById('input-search-song');
    const list = document.getElementById('search-results-list');

    if (!input || !list) return;

    const query = input.value;
    if (!query || query.trim().length < 2) {
        showToast('Query Too Short', 'Please type at least 2 characters to search.', 'warning');
        return;
    }

    list.innerHTML = `
        <div class="h-full flex items-center justify-center text-slate-500">
            <i class="fa-solid fa-spinner animate-spin text-2xl mr-2"></i> Querying YouTube Music catalog...
        </div>
    `;

    axios.get(`/api/ytmusic/search?query=${encodeURIComponent(query)}`)
        .then(res => {
            const songs = res.data;
            if (songs.length === 0) {
                list.innerHTML = `
                    <div class="h-full flex flex-col items-center justify-center text-center p-8 select-none text-slate-500">
                        <i class="fa-solid fa-face-frown text-3xl mb-3 text-slate-700"></i>
                        <p class="text-xs font-semibold">No matches found in YouTube Music.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            songs.forEach(song => {
                const durationStr = formatDuration(song.duration);
                // Safe Mode controls disabled/hidden check
                const isSafe = window.Maruka.safeMode;
                const playDisableAttr = isSafe ? 'disabled title="Direct playing wait-music is locked in Safe Mode"' : '';
                const playDisableClass = isSafe ? 'opacity-40 cursor-not-allowed' : 'bg-emerald-600/15 hover:bg-emerald-600 text-emerald-400 hover:text-white';

                html += `
                    <div class="flex items-center justify-between p-2.5 sm:p-3.5 bg-slate-950 hover:bg-slate-850/60 border border-slate-850 rounded-xl sm:rounded-2xl transition group select-none gap-2">
                        <div class="flex items-center gap-2 sm:gap-3 overflow-hidden min-w-0 flex-1">
                            <img src="${song.thumbnail || '/images/default-album.png'}" class="w-9 h-9 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl object-cover bg-slate-900 border border-slate-800 shrink-0" onerror="this.src='/images/default-album.png'">
                            <div class="overflow-hidden min-w-0 flex-1">
                                <h4 class="text-[11px] sm:text-xs font-bold text-white leading-tight mb-0.5 group-hover:text-blue-400 transition line-clamp-1">${song.title}</h4>
                                <span class="text-[9px] sm:text-[10px] text-slate-400 line-clamp-1">${song.artist} &bull; ${song.album || 'Single'}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                            <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 hidden sm:inline">${durationStr}</span>
                            <button onclick='triggerPlaySongNow(${JSON.stringify(song).replace(/'/g, "&#39;")})' ${playDisableAttr} class="search-play-btn p-1.5 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl text-[10px] sm:text-xs font-bold transition flex items-center gap-1 focus:outline-none ${playDisableClass}">
                                <i class="fa-solid fa-play"></i><span class="hidden sm:inline"> Play</span>
                            </button>
                            <button onclick='addSongToQueue(${JSON.stringify(song).replace(/'/g, "&#39;")})' class="bg-blue-600/15 hover:bg-blue-600 text-blue-400 hover:text-white p-1.5 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl text-[10px] sm:text-xs font-bold transition flex items-center gap-1 focus:outline-none">
                                <i class="fa-solid fa-plus"></i><span class="hidden sm:inline"> Queue</span>
                            </button>
                            <button onclick='openAddToPlaylistModal(${JSON.stringify(song).replace(/'/g, "&#39;")})' class="bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-white p-1.5 sm:px-2 sm:py-1.5 rounded-lg sm:rounded-xl text-[10px] sm:text-xs font-bold transition focus:outline-none">
                                <i class="fa-solid fa-list-check"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            list.innerHTML = html;
        })
        .catch((err) => {
            const msg = (err && err.response && err.response.data && err.response.data.message)
                ? err.response.data.message
                : 'Search API error. YouTube Music service might be unavailable.';
            list.innerHTML = `
                <div class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-500">
                    <i class="fa-solid fa-triangle-exclamation text-3xl mb-3 text-red-500"></i>
                    <p class="text-xs font-semibold"></p>
                </div>
            `;
            list.querySelector('p').textContent = msg;
        });
};

window.triggerPlaySongNow = function (song) {
    if (window.Maruka.safeMode) {
        showToast('Safe Mode', 'Direct song playback bypass is disabled.', 'warning');
        return;
    }

    // Play directly by loading cover details
    playSong(song.ytmusic_id, song.title, song.artist, song.thumbnail, song.duration);
};

// 6. Add to Playlist Modal Functions
window.openAddToPlaylistModal = function (song) {
    document.getElementById('modal-song-data').value = JSON.stringify(song);

    const list = document.getElementById('modal-playlists-list');
    list.innerHTML = `<div class="p-4 text-center text-xs text-slate-500"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Loading playlists...</div>`;

    document.getElementById('add-playlist-modal').classList.remove('hidden');

    axios.get('/api/playlists')
        .then(response => {
            const playlists = response.data;
            if (!playlists || playlists.length === 0) {
                list.innerHTML = `<p class="text-xs text-slate-500 text-center py-4">No playlists found. Create one first.</p>`;
                return;
            }

            let html = '';
            playlists.forEach(playlist => {
                html += `
                    <button onclick="addTrackToPlaylist(${playlist.id})" class="w-full text-left p-3 hover:bg-slate-800 rounded-xl transition flex items-center justify-between text-xs font-bold text-slate-200">
                        <span>${playlist.name}</span>
                        <span class="text-[10px] text-slate-500">${playlist.songs_count || 0} Tracks</span>
                    </button>
                `;
            });
            list.innerHTML = html;
        })
        .catch(() => {
            list.innerHTML = `<p class="text-xs text-slate-500 text-center py-4">Could not retrieve playlists.</p>`;
        });
};

window.addTrackToPlaylist = function (playlistId) {
    const songDataStr = document.getElementById('modal-song-data').value;
    if (!songDataStr) return;

    const song = JSON.parse(songDataStr);

    axios.post(`/api/playlists/${playlistId}/songs`, song)
        .then(() => {
            showToast('Success', `Track added to playlist successfully.`, 'success');
            document.getElementById('add-playlist-modal').classList.add('hidden');
        })
        .catch(() => {
            showToast('Error', 'Failed to append song to playlist.', 'danger');
        });
};

// 7. General Utility Functions
function formatDuration(sec) {
    if (!sec) return '00:00';
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
}

// 8. Visual Progress and scrubbing ticking
setInterval(function () {
    let current = 0;
    let total = 0;
    let percent = 0;

    if (window.activeAudioType === 'SONG' && window.ytPlayer && typeof window.ytPlayer.getCurrentTime === 'function') {
        current = Math.round(window.ytPlayer.getCurrentTime());
        total = Math.round(window.ytPlayer.getDuration());
        if (total > 0) {
            percent = (current / total) * 100;
            safeSetText('player-time-total', formatDuration(total));

            // Sync duration to backend if 0/null
            if (window.nowPlayingItem && window.ytPlayer.getVideoData && window.ytPlayer.getVideoData()) {
                const vidData = window.ytPlayer.getVideoData();
                if (window.nowPlayingItem.ytmusic_id === vidData.video_id) {
                    if (!window.nowPlayingItem.duration || window.nowPlayingItem.duration === 0) {
                        window.nowPlayingItem.duration = total;
                        axios.post(`/api/songs/${window.nowPlayingItem.ytmusic_id}/duration`, { duration: total })
                            .catch(() => { });
                    }
                }
            }
        }

        safeSetText('player-time-current', formatDuration(current));
        safeSetStyleWidth('player-progress-bar', `${percent}%`);
    } else if (window.activeAudioType && window.activeAudioType !== 'SONG' && window.activeAudioObj) {
        current = Math.round(window.activeAudioObj.currentTime);
        const durationVal = window.activeAudioObj.duration;
        total = durationVal && !isNaN(durationVal) ? Math.round(durationVal) : 0;
        if (total > 0) {
            percent = (current / total) * 100;
            safeSetText('player-time-total', formatDuration(total));
        } else {
            percent = 0;
            safeSetText('player-time-total', '00:00');
        }

        safeSetText('player-time-current', formatDuration(current));
        safeSetStyleWidth('player-progress-bar', `${percent}%`);
    }

    // Periodically save state to sessionStorage
    savePlaybackState();
}, 1000);

// Timeline scrubbin// --- PJAX SPA ROUTING ENGINE ---
function executeScriptsSequentially(scripts, index = 0, callback) {
    if (index >= scripts.length) {
        if (callback) callback();
        return;
    }

    const oldScript = scripts[index];
    const newScript = document.createElement('script');

    // Copy all attributes
    Array.from(oldScript.attributes).forEach(attr => {
        newScript.setAttribute(attr.name, attr.value);
    });

    // Copy text content
    if (oldScript.innerHTML) {
        newScript.appendChild(document.createTextNode(oldScript.innerHTML));
    }

    if (newScript.src) {
        newScript.onload = () => {
            executeScriptsSequentially(scripts, index + 1, callback);
        };
        newScript.onerror = () => {
            console.error(`Failed to load script: ${newScript.src}`);
            executeScriptsSequentially(scripts, index + 1, callback);
        };
        document.body.appendChild(newScript);
    } else {
        document.body.appendChild(newScript);
        newScript.remove();
        executeScriptsSequentially(scripts, index + 1, callback);
    }
}

function updateSidebarActiveLink(path) {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const links = sidebar.querySelectorAll('nav a');
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (!href) return;

        let isMatch = false;
        try {
            const linkUrl = new URL(href, window.location.origin);
            const linkPath = linkUrl.pathname.replace(/\/+$/, '');
            const currentPath = path.replace(/\/+$/, '');

            if (linkPath === '' && currentPath === '') {
                isMatch = true;
            } else if (linkPath !== '') {
                if (currentPath === linkPath || currentPath.startsWith(linkPath + '/')) {
                    isMatch = true;
                }
            }
        } catch (e) {
            if (href.includes(path)) isMatch = true;
        }

        const isOwnerLink = href.includes('/owner/');

        if (isMatch) {
            if (isOwnerLink) {
                link.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition bg-amber-600 text-white shadow-lg shadow-amber-500/20';
            } else {
                link.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition bg-blue-600 text-white shadow-lg shadow-blue-500/20';
            }
        } else {
            link.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl text-sm font-semibold transition text-slate-400 hover:bg-slate-800 hover:text-white';
        }
    });
}

function navigateToPath(url, pushState = true) {
    const overlay = document.getElementById('global-loading-overlay');
    if (overlay) {
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }

    axios.get(url)
        .then(res => {
            const html = res.data;
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newContent = doc.getElementById('main-content-container');
            const newTitle = doc.getElementById('header-page-title');
            const docTitle = doc.querySelector('title');

            const currentContainer = document.getElementById('main-content-container');
            if (newContent && currentContainer) {
                currentContainer.innerHTML = newContent.innerHTML;
            }

            if (newTitle) {
                safeSetText('header-page-title', newTitle.innerText);
            }
            if (docTitle) {
                document.title = docTitle.innerText;
            }

            // Sync sidebar links active status
            const path = new URL(url).pathname;
            updateSidebarActiveLink(path);

            if (pushState) {
                history.pushState(null, '', url);
            }

            // Close sidebar on mobile
            const sidebar = document.getElementById('sidebar');
            const sidebarBackdrop = document.getElementById('sidebar-backdrop');
            if (sidebar && sidebarBackdrop) {
                sidebar.classList.add('-translate-x-full');
                sidebarBackdrop.classList.add('hidden');
            }

            // Extract and run scripts inside the new content container
            if (newContent) {
                const scripts = Array.from(newContent.querySelectorAll('script'));
                const originalDocAddEventListener = document.addEventListener;
                const originalWinAddEventListener = window.addEventListener;

                document.addEventListener = function (type, listener, options) {
                    if (type === 'DOMContentLoaded') {
                        try { listener(); } catch (e) { console.error(e); }
                    } else {
                        originalDocAddEventListener.call(document, type, listener, options);
                    }
                };

                window.addEventListener = function (type, listener, options) {
                    if (type === 'load') {
                        try { listener(); } catch (e) { console.error(e); }
                    } else {
                        originalWinAddEventListener.call(window, type, listener, options);
                    }
                };

                executeScriptsSequentially(scripts, 0, () => {
                    document.addEventListener = originalDocAddEventListener;
                    window.addEventListener = originalWinAddEventListener;

                    window.initPageSpecificElements();

                    if (window.loadQueueDetails) {
                        window.loadQueueDetails();
                    }

                    if (overlay) {
                        overlay.classList.add('hidden');
                        overlay.classList.remove('flex');
                    }
                });
            } else {
                window.initPageSpecificElements();
                if (window.loadQueueDetails) {
                    window.loadQueueDetails();
                }
                if (overlay) {
                    overlay.classList.add('hidden');
                    overlay.classList.remove('flex');
                }
            }
        })
        .catch(err => {
            console.error('PJAX Navigation Error:', err);
            window.location.href = url;
        });
}

function initPJAX() {
    document.addEventListener('click', function (e) {
        // Skip PJAX if current page does not have dashboard layout main container
        if (!document.getElementById('main-content-container')) return;

        const link = e.target.closest('a');
        if (!link) return;

        if (link.target === '_blank') return;

        const url = link.href;
        if (!url) return;

        // Skip non-HTTP links (e.g. mailto, tel)
        if (!url.startsWith('http://') && !url.startsWith('https://')) return;

        if (new URL(url).origin !== window.location.origin) return;

        const path = new URL(url).pathname;

        // Skip system paths that require full reloads
        if (
            path.startsWith('/logout') ||
            path.startsWith('/login') ||
            path.startsWith('/welcome') ||
            path.startsWith('/auth/google') ||
            path.startsWith('/station/verify') ||
            path.startsWith('/geofence/verify') ||
            path.includes('/download/') ||
            path.includes('/export/')
        ) {
            return;
        }

        e.preventDefault();
        navigateToPath(url, true);
    });

    window.addEventListener('popstate', function () {
        if (!document.getElementById('main-content-container')) return;
        navigateToPath(window.location.href, false);
    });
}

// --- PAGE-SPECIFIC INITIALIZATION ---
window.initPageSpecificElements = function () {
    // Tab selectors (Search, Playlists, Queue on dashboard)
    const tabSearch = document.getElementById('tab-search');
    const tabPlaylists = document.getElementById('tab-playlists');
    const tabQueue = document.getElementById('tab-queue');
    const tabSoundboard = document.getElementById('tab-soundboard');

    function setActiveTab(activeTabId) {
        const tabs = [
            { btn: tabSearch, content: 'content-search' },
            { btn: tabPlaylists, content: 'content-playlists' },
            { btn: tabQueue, content: 'content-queue' },
            { btn: tabSoundboard, content: 'content-soundboard' }
        ];

        tabs.forEach(tab => {
            if (tab.btn) {
                if (tab.btn.id === activeTabId) {
                    tab.btn.className = 'px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-bold rounded-xl transition bg-blue-600 text-white shadow-lg shadow-blue-500/10 shrink-0';
                    const el = document.getElementById(tab.content);
                    if (el) el.classList.remove('hidden');
                } else {
                    tab.btn.className = 'px-2.5 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm font-bold rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0';
                    const el = document.getElementById(tab.content);
                    if (el) el.classList.add('hidden');
                }
            }
        });
        sessionStorage.setItem('maruka_active_dashboard_tab', activeTabId);
    }

    if (tabSearch) tabSearch.addEventListener('click', () => setActiveTab('tab-search'));
    if (tabPlaylists) tabPlaylists.addEventListener('click', () => setActiveTab('tab-playlists'));
    if (tabQueue) tabQueue.addEventListener('click', () => setActiveTab('tab-queue'));
    if (tabSoundboard) tabSoundboard.addEventListener('click', () => setActiveTab('tab-soundboard'));

    // Conditionally default active tab based on audio playback status
    if (tabSearch && tabQueue) {
        let playing = false;
        if (isAudioPlaying()) {
            playing = true;
        } else {
            // Check sessionStorage saved state in case the player is still initializing
            const saved = sessionStorage.getItem('maruka_playback_state');
            if (saved) {
                try {
                    const state = JSON.parse(saved);
                    if (state && state.isPlaying && (Date.now() - state.timestamp <= 2 * 3600 * 1000)) {
                        playing = true;
                    }
                } catch (e) { }
            }
        }

        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab');

        if (tabParam) {
            // Clean up the query parameter from the URL bar so refresh behaves normally
            const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
            window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
        }

        if (tabParam === 'queue') {
            setActiveTab('tab-queue');
        } else if (tabParam === 'search') {
            setActiveTab('tab-search');
        } else if (tabParam === 'playlists') {
            setActiveTab('tab-playlists');
        } else if (tabParam === 'soundboard') {
            setActiveTab('tab-soundboard');
        } else if (playing) {
            setActiveTab('tab-queue');
        } else {
            const savedTab = sessionStorage.getItem('maruka_active_dashboard_tab');
            const validTabs = ['tab-search', 'tab-playlists', 'tab-queue', 'tab-soundboard'];
            if (savedTab && validTabs.includes(savedTab)) {
                setActiveTab(savedTab);
            } else {
                setActiveTab('tab-search');
            }
        }
    }

    // Search inputs trigger
    const searchTrigger = document.getElementById('btn-search-trigger');
    if (searchTrigger) {
        searchTrigger.addEventListener('click', function () {
            searchSongs();
        });
    }

    const searchInput = document.getElementById('input-search-song');
    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                searchSongs();
            }
        });
    }

    // Soundboard categories dropdown filter
    const soundboardFilter = document.getElementById('soundboard-category-filter');
    if (soundboardFilter) {
        soundboardFilter.addEventListener('change', function () {
            const cat = this.value;
            const grid = document.getElementById('soundboard-grid');
            if (!grid) return;

            grid.innerHTML = `<div class="col-span-full h-full flex items-center justify-center text-slate-500"><i class="fa-solid fa-spinner animate-spin text-lg mr-2"></i> Loading FX...</div>`;

            axios.get(`/api/soundboard?category=${cat}`)
                .then(res => {
                    const soundboards = res.data;
                    if (soundboards.length === 0) {
                        grid.innerHTML = `
                            <div class="col-span-full h-full flex flex-col items-center justify-center text-center p-4 text-slate-500">
                                <i class="fa-solid fa-volume-xmark text-lg mb-1 text-slate-700"></i>
                                <p class="text-xs font-semibold">No FX found.</p>
                            </div>
                        `;
                        return;
                    }

                    let html = '';
                    soundboards.forEach(board => {
                        html += `
                            <button onclick="triggerSoundboardFX(${board.id})" class="p-3 bg-slate-950 hover:bg-slate-850 border border-slate-850 hover:border-slate-750 text-left rounded-2xl flex items-center gap-3 transition select-none group focus:outline-none active:scale-[0.98]">
                                <span class="w-8 h-8 rounded-lg bg-slate-900 group-hover:bg-blue-600/10 text-slate-400 group-hover:text-blue-400 flex items-center justify-center border border-slate-800 transition shrink-0">
                                    <i class="fa-solid ${board.icon || 'fa-volume-high'} text-sm"></i>
                                </span>
                                <div class="overflow-hidden min-w-0">
                                    <h4 class="text-xs font-bold text-slate-200 truncate leading-none mb-1">${board.name}</h4>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">${board.category}</span>
                                </div>
                            </button>
                        `;
                    });
                    grid.innerHTML = html;
                });
        });
    }

    // Clear queue button
    const clearQueueBtn = document.getElementById('btn-clear-queue');
    if (clearQueueBtn) {
        clearQueueBtn.addEventListener('click', function () {
            const performClear = () => {
                // Also stop any currently playing music
                stopAllPlayback();

                axios.delete('/api/queue')
                    .then(() => {
                        showToast('Swept', 'Queue inventory cleared and playback stopped.', 'success');
                        loadQueueDetails();
                    })
                    .catch(() => {
                        showToast('Error', 'Failed to clear queue.', 'danger');
                    });
            };

            if (window.Maruka.safeMode) {
                window.openConfirmModal({
                    title: 'Kosongkan Antrean',
                    message: 'Apakah Anda yakin ingin mengosongkan seluruh antrean lagu?',
                    confirmText: 'Kosongkan',
                    type: 'danger',
                    onConfirm: performClear
                });
            } else {
                performClear();
            }
        });
    }

    // Add to Playlist modal cancel button
    const modalCancelBtn = document.getElementById('modal-cancel-btn');
    if (modalCancelBtn) {
        modalCancelBtn.addEventListener('click', function () {
            const addModal = document.getElementById('add-playlist-modal');
            if (addModal) addModal.classList.add('hidden');
        });
    }

    // Announcer buttons
    const btnMulai = document.getElementById('btn-mulai');
    if (btnMulai) {
        btnMulai.addEventListener('click', function () {
            triggerAnnouncer('START_ANNOUNCE');
        });
    }
    const btnSelesai = document.getElementById('btn-selesai');
    if (btnSelesai) {
        btnSelesai.addEventListener('click', function () {
            triggerAnnouncer('END_ANNOUNCE');
        });
    }
    const btnKeberangkatan = document.getElementById('btn-keberangkatan');
    if (btnKeberangkatan) {
        btnKeberangkatan.addEventListener('click', function () {
            triggerAnnouncer('DEPARTURE');
        });
    }
    const btnEmergency = document.getElementById('btn-emergency');
    if (btnEmergency) {
        btnEmergency.addEventListener('click', function () {
            triggerEmergencyStop();
        });
    }

    // Sync settings page checkbox status
    const checkbox = document.getElementById('safe_mode_checkbox');
    if (checkbox) {
        checkbox.checked = window.Maruka.safeMode;
    }
};

// Soundboard play click (from dashboard)
window.triggerSoundboardFX = function (id) {
    axios.post(`/api/soundboard/${id}/play`)
        .then(res => {
            showToast('Triggered', `Playing soundboard FX ${res.data.name}.`, 'success');
            playWebAudio(res.data.file_path, 'SOUNDBOARD', res.data.name);
        });
};

// --- GLOBAL DOM INITIALIZATION ---
document.addEventListener('DOMContentLoaded', function () {
    // Responsive sidebar toggling
    const btnToggleSidebar = document.getElementById('btn-toggle-sidebar');
    const sidebar = document.getElementById('sidebar');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');

    if (btnToggleSidebar && sidebar && sidebarBackdrop) {
        btnToggleSidebar.addEventListener('click', function () {
            // Desktop (md+) behavior: toggle hide/show without backdrop
            if (window.innerWidth >= 768) {
                const isHidden = sidebar.dataset.desktopHidden === 'true';

                if (isHidden) {
                    // show sidebar back in the layout flow
                    sidebar.classList.remove('hidden');
                    sidebar.classList.remove('md:hidden');
                    sidebar.classList.add('md:static');
                    sidebar.dataset.desktopHidden = 'false';
                } else {
                    // remove sidebar from layout so main content can expand fully
                    sidebar.classList.add('hidden');
                    sidebar.classList.add('md:hidden');
                    sidebar.dataset.desktopHidden = 'true';
                }
                // adjust player position
                adjustPlayerForSidebar();
                return;
            }

            // Mobile behavior: slide in and show backdrop
            sidebar.classList.remove('-translate-x-full');
            sidebarBackdrop.classList.remove('hidden');
        });

        sidebarBackdrop.addEventListener('click', function () {
            sidebar.classList.add('-translate-x-full');
            sidebarBackdrop.classList.add('hidden');
        });
    }

    // Adjust player left offset when sidebar is visible on desktop
    const audioPlayerBar = document.getElementById('audio-player-bar');
    function adjustPlayerForSidebar() {
        if (!audioPlayerBar || !sidebar) return;
        // If viewport is desktop and sidebar is visible (not desktopHidden), offset player
        const sidebarHidden = sidebar.dataset && sidebar.dataset.desktopHidden === 'true';
        if (window.innerWidth >= 768 && !sidebarHidden) {
            audioPlayerBar.style.left = '18rem'; // match w-72 (72 * 0.25rem = 18rem)
            audioPlayerBar.style.right = '0';
        } else {
            audioPlayerBar.style.left = '0';
            audioPlayerBar.style.right = '0';
        }
    }

    // Ensure desktop sidebar starts in the normal visible state if not previously hidden
    if (sidebar && window.innerWidth >= 768 && sidebar.dataset.desktopHidden !== 'true') {
        sidebar.classList.remove('hidden');
        sidebar.classList.remove('md:hidden');
        sidebar.classList.add('md:static');
    }

    // Initialize and adjust on resize
    try { adjustPlayerForSidebar(); } catch (e) { /* ignore */ }
    let resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(adjustPlayerForSidebar, 120);
    });

    // Progress timeline scrubbing
    const progressContainer = document.getElementById('player-progress-container');
    if (progressContainer) {
        progressContainer.addEventListener('click', function (e) {
            if (window.Maruka.safeMode) {
                showToast('Safe Mode Active', 'Track seeking is disabled.', 'warning');
                return;
            }

            let total = 0;
            if (window.activeAudioType === 'SONG' && window.ytPlayer && typeof window.ytPlayer.getDuration === 'function') {
                total = window.ytPlayer.getDuration();
            } else if (window.activeAudioObj) {
                total = window.activeAudioObj.duration;
            }

            if (total > 0) {
                const rect = progressContainer.getBoundingClientRect();
                const clickX = e.clientX - rect.left;
                const width = rect.right - rect.left;
                const percentage = clickX / width;
                const targetTime = total * percentage;

                if (window.activeAudioType === 'SONG' && window.ytPlayer) {
                    window.ytPlayer.seekTo(targetTime, true);
                } else if (window.activeAudioObj) {
                    window.activeAudioObj.currentTime = targetTime;
                }
            }
        });
    }

    // Play/Pause button trigger
    const playBtn = document.getElementById('player-play-btn');
    if (playBtn) {
        playBtn.addEventListener('click', function () {
            togglePlayPause();
        });
    }

    // Previous and Next buttons
    const prevBtn = document.getElementById('player-prev-btn');
    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (window.Maruka.safeMode) {
                showToast('Safe Mode', 'Manual track skipping is locked.', 'warning');
                return;
            }
            playPreviousSong();
        });
    }

    const nextBtn = document.getElementById('player-next-btn');
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (window.Maruka.safeMode) {
                showToast('Safe Mode', 'Manual track skipping is locked.', 'warning');
                return;
            }
            playNextSong();
        });
    }

    // Volume Slider (desktop)
    const volumeSlider = document.getElementById('player-volume-slider');
    if (volumeSlider) {
        volumeSlider.addEventListener('input', function () {
            const val = this.value;
            if (window.ytPlayer && typeof window.ytPlayer.setVolume === 'function') {
                window.ytPlayer.setVolume(val);
            }
            if (window.activeAudioObj) {
                window.activeAudioObj.volume = val / 100;
            }
            // Sync mobile slider
            const mobileSlider = document.getElementById('player-volume-slider-mobile');
            if (mobileSlider) mobileSlider.value = val;
        });
    }

    // Volume Slider (mobile popover)
    const volumeSliderMobile = document.getElementById('player-volume-slider-mobile');
    if (volumeSliderMobile) {
        volumeSliderMobile.addEventListener('input', function () {
            const val = this.value;
            if (window.ytPlayer && typeof window.ytPlayer.setVolume === 'function') {
                window.ytPlayer.setVolume(val);
            }
            if (window.activeAudioObj) {
                window.activeAudioObj.volume = val / 100;
            }
            // Sync desktop slider
            if (volumeSlider) volumeSlider.value = val;
        });
    }

    // Volume popover toggle (mobile)
    const volumeBtn = document.getElementById('player-volume-btn');
    const volumePopover = document.getElementById('volume-popover');
    if (volumeBtn && volumePopover) {
        volumeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            volumePopover.classList.toggle('popover-hidden');
        });
        // Close popover when clicking outside
        document.addEventListener('click', function (e) {
            if (!volumePopover.contains(e.target) && e.target !== volumeBtn && !volumeBtn.contains(e.target)) {
                volumePopover.classList.add('popover-hidden');
            }
        });
    }

    // Global Safe Mode Toggle Indicator
    const globalToggleBtn = document.getElementById('global-safe-mode-toggle');
    if (globalToggleBtn) {
        globalToggleBtn.addEventListener('click', function () {
            const nextMode = !window.Maruka.safeMode;

            axios.post('/api/settings/safe-mode', { safe_mode: nextMode ? 1 : 0 })
                .then(res => {
                    window.Maruka.safeMode = res.data.safe_mode;
                    showToast('Safe Mode Guard', `Safe mode toggled ${res.data.safe_mode ? 'ON' : 'OFF'}.`, 'success');

                    // Sync workflow if turning on
                    if (res.data.safe_mode) {
                        localStorage.setItem('maruka_workflow_state', 'START');
                    }

                    updateLockUI();

                    // Reload queue views to toggle action buttons disable status
                    loadQueueDetails();

                    // If on settings page, keep the checkbox sync'd
                    const checkbox = document.getElementById('safe_mode_checkbox');
                    if (checkbox) checkbox.checked = res.data.safe_mode;
                });
        });
    }

    // Keyboard listener bindings (registered globally once)
    document.addEventListener('keydown', function (e) {
        const activeTag = document.activeElement.tagName;
        if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') {
            return;
        }

        if (e.key === 'F1') {
            e.preventDefault();
            const btn = document.getElementById('btn-mulai');
            if (btn && !btn.disabled) {
                triggerAnnouncer('START_ANNOUNCE');
            }
        } else if (e.key === 'F2') {
            e.preventDefault();
            const btn = document.getElementById('btn-selesai');
            if (btn && !btn.disabled) {
                triggerAnnouncer('END_ANNOUNCE');
            }
        } else if (e.key === 'F3') {
            e.preventDefault();
            const btn = document.getElementById('btn-keberangkatan');
            if (btn && !btn.disabled) {
                triggerAnnouncer('DEPARTURE');
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            triggerEmergencyStop();
        } else if (e.key === ' ') {
            e.preventDefault();
            togglePlayPause();
        }
    });

    // Render initial lock states
    updateLockUI();

    // Start geofence grace monitor only for guest officers
    if (window.Maruka && window.Maruka.role && String(window.Maruka.role).toLowerCase() === 'guest_officer') {
        initGeofenceGraceMonitor();
        refreshGeofenceCountdownFromStorage();
        startGeofenceCountdownTicker();
    }

    // Initialize SPA (PJAX)
    initPJAX();

    // Initialize Page-Specific elements for the first load
    window.initPageSpecificElements();

    if (window.loadQueueDetails) {
        window.loadQueueDetails();
    }
});

window.togglePlayPause = function () {
    const playIcon = document.getElementById('player-play-icon');
    const isYtReady = window.ytPlayer && typeof window.ytPlayer.getPlayerState === 'function';

    // If we have a song cued, but activeAudioType is not set yet
    if (window.activeAudioType === null && window.nowPlayingItem && window.nowPlayingItem.ytmusic_id) {
        window.activeAudioType = 'SONG';
    }

    if (window.activeAudioType === 'SONG') {
        if (!isYtReady) {
            // Player is not ready yet, alert the user rather than skipping the song
            showToast('Player Loading', 'YouTube Player is initializing, please wait a moment...', 'warning');

            // Try loading YouTube Player API just in case it was missed
            if (typeof window.initYoutubePlayerAPI === 'function') {
                window.initYoutubePlayerAPI();
            }
            return;
        }

        let state = -1;
        try {
            state = window.ytPlayer.getPlayerState();
        } catch (e) {
            console.error("Failed to get player state", e);
        }

        // Determine if we should pause or play
        const isCurrentlyPlaying = (state === YT.PlayerState.PLAYING && !window.ytPlayerIsFadingOut) || window.ytPlayerIsFadingIn;

        if (isCurrentlyPlaying) {
            // Initiate Fade-out
            window.ytPlayerIsFadingOut = true;
            window.ytPlayerIsFadingIn = false;

            if (playIcon) playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
            safeSetText('indicator-deck-type', 'DECK PAUSED');
            syncDeckDot('PAUSED');

            if ('mediaSession' in navigator) {
                navigator.mediaSession.playbackState = 'paused';
            }

            const fadeOutDuration = (window.Maruka && typeof window.Maruka.audioFadeOutDuration === 'number') ? window.Maruka.audioFadeOutDuration : 2.0;

            fadeYtPlayer(0, fadeOutDuration, function () {
                // If fade-out was cancelled by a play action during the transition
                if (!window.ytPlayerIsFadingOut) return;

                window.ytPlayer.pauseVideo();
                window.ytPlayerIsFadingOut = false;

                // Restore volume back to slider level
                const targetVol = getVolumeSliderValue();
                window.ytPlayer.setVolume(targetVol);
            });
        } else {
            // Initiate Fade-in
            window.ytPlayerIsFadingIn = true;
            window.ytPlayerIsFadingOut = false;

            if (playIcon) playIcon.className = 'fa-solid fa-pause text-lg';
            safeSetText('indicator-deck-type', 'DECK PLAYING');
            syncDeckDot('PLAYING');

            if ('mediaSession' in navigator) {
                navigator.mediaSession.playbackState = 'playing';
            }

            const fadeInDuration = (window.Maruka && typeof window.Maruka.audioFadeInDuration === 'number') ? window.Maruka.audioFadeInDuration : 2.0;
            const targetVol = getVolumeSliderValue();

            // Set volume to 0 and play first
            window.ytPlayer.setVolume(0);
            window.ytPlayer.playVideo();

            fadeYtPlayer(targetVol, fadeInDuration, function () {
                if (!window.ytPlayerIsFadingIn) return;
                window.ytPlayerIsFadingIn = false;
            });
        }
    } else if (window.activeAudioObj) {
        if (!window.activeAudioObj.paused) {
            window.activeAudioObj.pause();
            if (playIcon) playIcon.className = 'fa-solid fa-play text-lg ml-0.5';
            safeSetText('indicator-deck-type', 'DECK PAUSED');
            syncDeckDot('PAUSED');

            if ('mediaSession' in navigator) {
                navigator.mediaSession.playbackState = 'paused';
            }
        } else {
            window.activeAudioObj.play();
            if (playIcon) playIcon.className = 'fa-solid fa-pause text-lg';
            safeSetText('indicator-deck-type', `DECK ${window.activeAudioType}`);
            syncDeckDot('PLAYING');

            if ('mediaSession' in navigator) {
                navigator.mediaSession.playbackState = 'playing';
            }
        }
    } else {
        // If nothing is playing, try to play the first track in the queue!
        playNextSong();
    }
};


window.toggleLoop = function () {
    window.Maruka.isLoopActive = !window.Maruka.isLoopActive;
    const loopBtn = document.getElementById('player-loop-btn');
    if (loopBtn) {
        if (window.Maruka.isLoopActive) {
            loopBtn.classList.remove('text-slate-450', 'text-slate-400');
            loopBtn.classList.add('text-blue-500');
            loopBtn.title = "Looping: Enabled";
            showToast('Loop Active', 'Currently playing track will loop.', 'success');
        } else {
            loopBtn.classList.remove('text-blue-500');
            loopBtn.classList.add('text-slate-400');
            loopBtn.title = "Looping: Disabled";
            showToast('Loop Inactive', 'Looping disabled.', 'success');
        }
    }

    // If active audio object is playing, toggle its loop state
    if (window.activeAudioObj) {
        window.activeAudioObj.loop = window.Maruka.isLoopActive;
    }
};

// 9. Toast Builder Helper
window.showToast = function (title, message, type = 'info') {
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
    } const toast = document.createElement('div');
    toast.className = `p-4 bg-slate-900 border border-slate-800 rounded-2xl shadow-xl flex items-start justify-between gap-3 pointer-events-auto border-l-4 ${borderClass} animate__animated animate__fadeInRight cursor-pointer`;
    toast.innerHTML = `
        <div class="flex gap-3 flex-1 min-w-0">
            <div class="${textClass} text-base mt-0.5 shrink-0"><i class="fa-solid ${icon}"></i></div>
            <div class="min-w-0 flex-1">
                <h4 class="text-xs font-bold text-white leading-tight">${title}</h4>
                <p class="text-[11px] text-slate-400 mt-0.5 leading-normal">${message}</p>
            </div>
        </div>
        <button class="toast-close-btn text-slate-500 hover:text-slate-350 transition focus:outline-none -mt-1 -mr-1 p-1">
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
};

window.__geofenceLastFocusTime = Date.now();
window.__geofenceChecking = false;
window.__lastGeofenceToastTime = 0;

function showGeofenceToast(title, message, type = 'warning') {
    const now = Date.now();
    // 60 seconds cooldown to avoid toast spam
    if (now - window.__lastGeofenceToastTime < 60000) {
        return;
    }
    window.__lastGeofenceToastTime = now;
    window.showToast(title, message, type);
}

function formatGeofenceRemaining(seconds) {
    const safe = Math.max(0, Number(seconds) || 0);
    const h = Math.floor(safe / 3600);
    const m = Math.floor((safe % 3600) / 60);
    const s = safe % 60;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
}

function submitLogoutViaForm() {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/logout';

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = token;

    form.appendChild(csrf);
    document.body.appendChild(form);
    form.submit();
}

function getGeofenceStorageKey(suffix = 'deadline') {
    const stationId = Number(window.Maruka?.stationId || 0);
    if (!stationId) return null;
    return `maruka_geofence_${suffix}_${stationId}`;
}

function getGeofenceDeadlineMs() {
    const key = getGeofenceStorageKey();
    if (!key) return null;

    const value = localStorage.getItem(key);
    if (!value) return null;

    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed : null;
}

function setGeofenceDeadlineMs(deadlineMs) {
    const key = getGeofenceStorageKey();
    if (!key) return;
    localStorage.setItem(key, String(deadlineMs));
}

function clearGeofenceDeadlineMs() {
    const key = getGeofenceStorageKey();
    if (!key) return;
    localStorage.removeItem(key);
}

function clearGeofenceRedirectFlag() {
    const key = getGeofenceStorageKey('redirected');
    if (!key) return;
    localStorage.removeItem(key);
}

function updateGeofenceCountdownBadge(remainingSeconds) {
    const badge = document.getElementById('geofence-countdown-badge');
    if (!badge) return;

    const safeSeconds = Math.max(0, Math.floor(Number(remainingSeconds) || 0));
    if (!safeSeconds) {
        badge.textContent = '';
        badge.className = 'hidden items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/10 border border-rose-500/30 text-rose-300';
        return;
    }

    badge.textContent = `Expired dalam ${formatGeofenceRemaining(safeSeconds)}`;
    badge.className = safeSeconds <= 300
        ? 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/15 border border-rose-500/40 text-rose-200'
        : 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-500/10 border border-amber-500/30 text-amber-300';
}

function syncGeofenceDeadlineFromSeconds(remainingSeconds) {
    const safeSeconds = Math.max(0, Math.floor(Number(remainingSeconds) || 0));
    if (!safeSeconds) {
        clearGeofenceDeadlineMs();
        clearGeofenceRedirectFlag();
        updateGeofenceCountdownBadge(0);
        return;
    }

    clearGeofenceRedirectFlag();
    setGeofenceDeadlineMs(Date.now() + (safeSeconds * 1000));
    updateGeofenceCountdownBadge(safeSeconds);
}

function ensureGeofenceDeadlineFromSeconds(remainingSeconds) {
    const existingDeadlineMs = getGeofenceDeadlineMs();
    if (existingDeadlineMs && existingDeadlineMs > Date.now()) {
        updateGeofenceCountdownBadge(Math.ceil((existingDeadlineMs - Date.now()) / 1000));
        return;
    }

    syncGeofenceDeadlineFromSeconds(remainingSeconds);
}

function scheduleGeofenceVerifyRedirect(forceRedirect = false) {
    const currentPath = window.location.pathname.replace(/\/+$/, '');
    if (currentPath === '/geofence/verify') return;

    if (!forceRedirect) {
        // Skip redirect if we recently focused the tab/window or are actively verifying geofence status
        if (window.__geofenceLastFocusTime && (Date.now() - window.__geofenceLastFocusTime < 10000)) {
            return;
        }
        if (window.__geofenceChecking) {
            return;
        }
    }

    const redirectFlagKey = getGeofenceStorageKey('redirected');
    if (redirectFlagKey && localStorage.getItem(redirectFlagKey) === '1') return;

    if (redirectFlagKey) {
        localStorage.setItem(redirectFlagKey, '1');
    }

    window.location.href = '/geofence/verify?expired=1';
}

function startGeofenceCountdownTicker() {
    if (!window.Maruka || !window.Maruka.role) return;

    const role = String(window.Maruka.role).toLowerCase();
    if (role !== 'guest_officer') return;

    if (!getGeofenceStorageKey()) return;

    const tick = () => {
        const deadlineMs = getGeofenceDeadlineMs();
        if (!deadlineMs) {
            updateGeofenceCountdownBadge(0);
            return;
        }

        const remainingSeconds = Math.ceil((deadlineMs - Date.now()) / 1000);

        if (remainingSeconds <= 0) {
            updateGeofenceCountdownBadge(0);
            scheduleGeofenceVerifyRedirect();
            return;
        }

        updateGeofenceCountdownBadge(remainingSeconds);
    };

    tick();
    setInterval(tick, 1000);
}

function refreshGeofenceCountdownFromStorage() {
    if (!window.Maruka || !window.Maruka.role) return;
    const role = String(window.Maruka.role).toLowerCase();
    if (role !== 'guest_officer') return;

    const deadlineMs = getGeofenceDeadlineMs();
    if (!deadlineMs) {
        updateGeofenceCountdownBadge(0);
        return;
    }

    const remainingSeconds = Math.ceil((deadlineMs - Date.now()) / 1000);
    if (remainingSeconds <= 0) {
        updateGeofenceCountdownBadge(0);
        scheduleGeofenceVerifyRedirect();
        return;
    }

    updateGeofenceCountdownBadge(remainingSeconds);
}

window.__geofenceModalState = {
    forced: false,
};
window.__geofencePermissionWarned = false;
window.__geofenceOutsideWarned = false;

function showGeofenceModal({ title, message, remainingSeconds = null, forced = false }) {
    const modal = document.getElementById('global-geofence-modal');
    const titleEl = document.getElementById('global-geofence-title');
    const msgEl = document.getElementById('global-geofence-message');
    const countdownEl = document.getElementById('global-geofence-countdown');
    const okBtn = document.getElementById('global-geofence-ok');

    if (!modal || !titleEl || !msgEl || !countdownEl || !okBtn) return;

    window.__geofenceModalState.forced = forced;
    titleEl.innerText = title || 'Status Geofence';
    msgEl.innerText = message || '';

    if (remainingSeconds === null || remainingSeconds === undefined) {
        countdownEl.innerText = forced
            ? 'Batas toleransi telah habis.'
            : 'Anda masih dalam masa toleransi geofence.';
    } else {
        countdownEl.innerText = forced
            ? 'Batas toleransi telah habis.'
            : `Sisa waktu toleransi sebelum logout otomatis: ${formatGeofenceRemaining(remainingSeconds)}`;
    }

    if (remainingSeconds !== null && remainingSeconds !== undefined) {
        updateGeofenceCountdownBadge(remainingSeconds);
    }

    okBtn.innerText = forced ? 'Oke, Logout Sekarang' : 'Oke, Saya Mengerti';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function hideGeofenceModal() {
    const modal = document.getElementById('global-geofence-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    window.__geofenceModalState.forced = false;
}

function showVerifiedBadgeAnimation() {
    const badge = document.getElementById('geofence-countdown-badge');
    if (!badge) return;

    badge.textContent = 'Verified';
    badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 animate__animated animate__pulse';

    setTimeout(() => {
        badge.classList.remove('animate__pulse');
        badge.classList.add('animate__fadeOut');

        setTimeout(() => {
            badge.textContent = '';
            badge.className = 'hidden items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/10 border border-rose-500/30 text-rose-300';
        }, 500);
    }, 3000);
}

function initGeofenceGraceMonitor() {
    if (!window.Maruka || !window.Maruka.role) return;

    const role = String(window.Maruka.role).toLowerCase();
    if (role !== 'guest_officer') return;

    const modal = document.getElementById('global-geofence-modal');
    const okBtn = document.getElementById('global-geofence-ok');

    if (!modal || !okBtn) return;
    if (!navigator.geolocation) return;

    okBtn.addEventListener('click', function () {
        if (window.__geofenceModalState.forced) {
            submitLogoutViaForm();
            return;
        }

        hideGeofenceModal();
    });

    let firstCheckDone = false;
    let geofenceTimeoutId = null;
    let consecutiveFailures = 0;

    const checkStatus = () => {
        // Prevent concurrent geolocation/status checks
        if (window.__geofenceChecking) {
            return;
        }

        // Clear any pending timeout just in case
        if (geofenceTimeoutId) {
            clearTimeout(geofenceTimeoutId);
            geofenceTimeoutId = null;
        }

        window.__geofenceChecking = true;

        navigator.geolocation.getCurrentPosition(
            function (position) {
                axios.post('/geofence/status', {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                })
                    .then((res) => {
                        window.__geofenceChecking = false;
                        
                        let data = res.data || {};
                        if (typeof data === 'string') {
                            try {
                                data = JSON.parse(data);
                            } catch (e) {
                                data = {};
                            }
                        }

                        if (data.inside) {
                            consecutiveFailures = 0;
                            hideGeofenceModal();
                            window.__geofencePermissionWarned = false;
                            window.__geofenceOutsideWarned = false;

                            const wasOutside = firstCheckDone && (getGeofenceDeadlineMs() !== null);

                            clearGeofenceDeadlineMs();
                            clearGeofenceRedirectFlag();

                            if (wasOutside) {
                                showVerifiedBadgeAnimation();
                            } else {
                                updateGeofenceCountdownBadge(0);
                            }
                            firstCheckDone = true;

                            // Inside: poll again in 1 minute
                            geofenceTimeoutId = setTimeout(checkStatus, 60000);
                            return;
                        }

                        // Outside
                        firstCheckDone = true;
                        ensureGeofenceDeadlineFromSeconds(data.remaining_seconds ?? (Number(window.Maruka?.geofenceGraceMinutes || 60) * 60));

                        const forced = !!data.requires_logout;
                        if (forced) {
                            scheduleGeofenceVerifyRedirect(true);
                            return;
                        }

                        if (!window.__geofenceOutsideWarned) {
                            showGeofenceToast(
                                'Anda di luar area stasiun',
                                data.message || 'Harap kembali sebelum batas waktu toleransi habis.',
                                'warning'
                            );
                            window.__geofenceOutsideWarned = true;
                        } else {
                            // Update countdown badge silently in header
                            if (data.remaining_seconds !== null && data.remaining_seconds !== undefined) {
                                updateGeofenceCountdownBadge(data.remaining_seconds);
                            }
                        }

                        // Outside: poll again in 5 seconds
                        geofenceTimeoutId = setTimeout(checkStatus, 5000);
                    })
                    .catch((err) => {
                        window.__geofenceChecking = false;
                        firstCheckDone = true;
                        const status = err?.response?.status;
                        const data = err?.response?.data || {};

                        if (status === 403 && data.requires_logout) {
                            syncGeofenceDeadlineFromSeconds(data.remaining_seconds ?? 0);
                            scheduleGeofenceVerifyRedirect(true);
                        } else {
                            // Any other error (e.g. server down): retry check in 10 seconds
                            geofenceTimeoutId = setTimeout(checkStatus, 10000);
                        }
                    });
            },
            function (error) {
                window.__geofenceChecking = false;
                firstCheckDone = true;
                consecutiveFailures++;
                
                // If permission is denied OR if GPS has consistently failed (e.g. disabled on device)
                if ((error && error.code === error.PERMISSION_DENIED) || consecutiveFailures >= 3) {
                    if (!window.__geofencePermissionWarned) {
                        const graceMinutes = Number(window.Maruka?.geofenceGraceMinutes || 60);
                        ensureGeofenceDeadlineFromSeconds(graceMinutes * 60);
                        
                        let message = `Sistem membutuhkan akses lokasi untuk verifikasi geofence. Sesi berakhir otomatis dalam ${graceMinutes} menit jika tidak diverifikasi.`;
                        if (error && error.code !== error.PERMISSION_DENIED) {
                            message = `Gagal mendeteksi lokasi GPS Anda (Layanan lokasi mungkin dinonaktifkan). Sesi berakhir otomatis dalam ${graceMinutes} menit jika tidak diverifikasi.`;
                        }

                        showGeofenceToast(
                            'Izin GPS Diperlukan',
                            message,
                            'warning'
                        );
                        window.__geofencePermissionWarned = true;
                    }
                }
                
                // Retry checking (10 seconds for permission denied, 5 seconds for temporary timeouts)
                const retryMs = (error && error.code === error.PERMISSION_DENIED) ? 10000 : 5000;
                geofenceTimeoutId = setTimeout(checkStatus, retryMs);
            },
            {
                enableHighAccuracy: false,
                timeout: 10000,
                maximumAge: 30000,
            }
        );
    };

    window.triggerGeofenceCheck = checkStatus;

    // Listen to focus/visibility changes to trigger verification before redirecting
    const handleFocusOrVisible = () => {
        window.__geofenceLastFocusTime = Date.now();
        if (typeof window.triggerGeofenceCheck === 'function') {
            window.triggerGeofenceCheck();
        }
    };

    window.addEventListener('focus', handleFocusOrVisible);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            handleFocusOrVisible();
        }
    });

    // Trigger first check
    checkStatus();
}

// 10. Prevent audio from pausing when window/tab is closed or navigated away
// This ensures music continues playing even if the user closes the browser tab
window.addEventListener('beforeunload', function (e) {
    // Don't pause or stop audio on page unload
    // The YouTube iframe player handles its own lifecycle
    // For HTML5 Audio objects, we don't call pause() - the browser handles cleanup
});

// Prevent visibility change from pausing audio
document.addEventListener('visibilitychange', function () {
    // Do NOT pause audio when tab goes to background
    // This keeps music playing when user switches tabs or minimizes
    if (document.visibilityState === 'hidden') {
        if (window.activeAudioType === 'SONG' && window.Maruka.isSongPlaying) {
            setTimeout(function() {
                if (window.ytPlayer && typeof window.ytPlayer.playVideo === 'function') {
                    window.ytPlayer.playVideo();
                }
            }, 100);
        }
    }
});

// Auto-initialize YouTube Player API on app load to prevent race conditions
if (typeof window.initYoutubePlayerAPI === 'function') {
    window.initYoutubePlayerAPI();
}
