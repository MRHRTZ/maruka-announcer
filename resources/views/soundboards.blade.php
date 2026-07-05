@extends('layout')

@section('page_title')
    <i class="fa-solid fa-volume-high text-blue-500"></i> Soundboard FX
@endsection

@section('content')
<div class="space-y-8 select-none">

    <!-- TOP SECTION: DIRECTORY FILTER & CONTROLS -->
    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Upload custom audio clips or record microphone sound FX to triggers instantly during operations.
        </p>
        <div class="flex gap-3">
            <button onclick="openRecordModal()" class="bg-purple-600 hover:bg-purple-500 text-white px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-purple-500/10">
                <i class="fa-solid fa-microphone"></i> Record Audio
            </button>
            <button onclick="openUploadModal()" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-2xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-blue-500/10">
                <i class="fa-solid fa-plus"></i> Upload FX File
            </button>
        </div>
    </div>

    <!-- MAIN GRID: FX INVENTORY -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 flex flex-col h-[540px]">
        <!-- Category Filter Row -->
        <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-6">
            <div class="flex gap-2">
                @foreach(['All', 'Information', 'Warning', 'Announcement', 'Custom'] as $cat)
                    <button onclick="filterCategory('{{ $cat }}')" id="tab-cat-{{ $cat }}" class="px-4 py-2 text-xs font-bold rounded-xl transition {{ $cat === 'All' ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/10' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Inventory list -->
        <div id="soundboard-inventory-grid" class="flex-1 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-2.5 pr-1">
            @forelse($soundboards as $board)
                <div class="p-2.5 bg-slate-950 border border-slate-850 hover:border-slate-700/60 rounded-2xl transition flex items-center justify-between group">
                    <div class="flex items-center gap-2 overflow-hidden cursor-pointer" onclick="playFX({{ $board->id }}, '{{ $board->file_path }}')">
                        <div class="w-8 h-8 bg-slate-900 rounded-xl flex items-center justify-center text-blue-400 border border-slate-800 group-hover:scale-105 transition shrink-0">
                            <i class="fa-solid {{ $board->icon ?: 'fa-volume-high' }} text-xs"></i>
                        </div>
                        <div class="overflow-hidden">
                            <h4 class="text-[10px] font-bold text-white truncate leading-none mb-1 group-hover:text-blue-400 transition">{{ $board->name }}</h4>
                            <span class="text-[8px] font-extrabold uppercase tracking-wider text-slate-500">{{ $board->category }}</span>
                        </div>
                    </div>
                    <button onclick="deleteFX({{ $board->id }})" class="p-1.5 text-slate-500 hover:text-red-400 rounded-lg hover:bg-slate-800 opacity-0 group-hover:opacity-100 transition" title="Delete FX">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            @empty
                <div class="col-span-full h-full flex flex-col items-center justify-center text-center p-8 text-slate-500">
                    <i class="fa-solid fa-volume-xmark text-4xl mb-4 text-slate-700"></i>
                    <p class="text-sm font-semibold">No soundboard FX loaded.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- MODAL: UPLOAD SOUNDBOARD FX -->
<div id="upload-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/80 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-md w-full rounded-3xl p-6 shadow-2xl animate__animated animate__zoomIn my-auto">
        <h3 class="text-base font-bold text-white mb-4">Upload Soundboard FX</h3>
        
        <form action="{{ route('soundboard.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-4 mb-6">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">FX Name</label>
                <input type="text" name="name" required placeholder="e.g. Bell Ding Dong" class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition text-slate-200">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Category</label>
                    <select name="category" required class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition text-slate-300">
                        <option value="Information">Information</option>
                        <option value="Warning">Warning</option>
                        <option value="Announcement">Announcement</option>
                        <option value="Custom">Custom</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Icon (Font Awesome)</label>
                    <input type="text" name="icon" placeholder="fa-bell" default="fa-volume-high" class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition text-slate-200">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Audio File (MP3, WAV, OGG - Max 10MB)</label>
                <input type="file" name="audio" accept=".mp3,.wav,.ogg" required class="w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 file:cursor-pointer">
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeUploadModal()" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-blue-500/10">
                    Upload File
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: RECORD AUDIO -->
<div id="record-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/80 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-md w-full rounded-3xl p-6 shadow-2xl animate__animated animate__zoomIn my-auto">
        <h3 class="text-base font-bold text-white mb-4">Record Microphone Clip</h3>
        
        <div class="space-y-4 mb-6">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Recording Name</label>
                <input type="text" id="rec-name-input" placeholder="e.g. Operator Announcement" class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition text-slate-200">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Category</label>
                    <select id="rec-category-input" class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition text-slate-350">
                        <option value="Information">Information</option>
                        <option value="Warning">Warning</option>
                        <option value="Announcement">Announcement</option>
                        <option value="Custom" selected>Custom</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Icon (Font Awesome)</label>
                    <input type="text" id="rec-icon-input" placeholder="fa-microphone" class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm focus:outline-none focus:border-blue-500 transition text-slate-200">
                </div>
            </div>

            <!-- Visualizer wave and record timer -->
            <div class="w-full bg-slate-950 border border-slate-850 rounded-2xl p-5 flex flex-col items-center justify-center gap-3">
                <div class="text-2xl font-black text-white" id="rec-timer">00:00</div>
                <div id="rec-indicator" class="w-4 h-4 bg-slate-700 rounded-full"></div>
                <p id="rec-status-txt" class="text-[11px] font-bold text-slate-500 uppercase tracking-wide">Ready to Record</p>
                <audio id="rec-playback" controls class="w-full mt-2 hidden"></audio>
            </div>

            <!-- Controller buttons -->
            <div class="flex gap-2">
                <button id="btn-rec-start" onclick="startMicRecording()" class="flex-1 py-3 bg-red-950/40 hover:bg-red-900/40 border border-red-900/50 hover:border-red-500 text-red-400 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 focus:outline-none">
                    <i class="fa-solid fa-circle"></i> Record
                </button>
                <button id="btn-rec-stop" onclick="stopMicRecording()" class="flex-1 py-3 bg-slate-850 text-slate-400 border border-slate-800 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 focus:outline-none" disabled>
                    <i class="fa-solid fa-square"></i> Stop
                </button>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button onclick="closeRecordModal()" class="px-4 py-2 bg-slate-850 hover:bg-slate-800 rounded-xl text-xs font-bold text-slate-300 transition" id="btn-rec-cancel">
                Cancel
            </button>
            <button id="btn-rec-save" onclick="saveMicRecording()" class="px-4 py-2 bg-purple-600 hover:bg-purple-500 text-white rounded-xl text-xs font-bold transition shadow-lg shadow-purple-500/10 flex items-center gap-1.5" disabled>
                <i class="fa-solid fa-cloud-arrow-up"></i> Upload Recording
            </button>
        </div>
    </div>
</div>

<script>
    let activeCategory = 'All';
    let mediaRecorder = null;
    let audioChunks = [];
    let recordTimerInterval = null;
    let recordStartTime = null;
    let recordedBlob = null;

    function openUploadModal() {
        document.getElementById('upload-modal').classList.remove('hidden');
    }
    function closeUploadModal() {
        document.getElementById('upload-modal').classList.add('hidden');
    }
    function openRecordModal() {
        document.getElementById('rec-name-input').value = '';
        document.getElementById('rec-playback').classList.add('hidden');
        document.getElementById('rec-playback').src = '';
        document.getElementById('rec-timer').innerText = '00:00';
        document.getElementById('rec-indicator').className = 'w-4 h-4 bg-slate-700 rounded-full';
        document.getElementById('rec-status-txt').innerText = 'Ready to Record';
        document.getElementById('btn-rec-save').disabled = true;
        document.getElementById('btn-rec-start').disabled = false;
        document.getElementById('btn-rec-stop').disabled = true;
        recordedBlob = null;
        document.getElementById('record-modal').classList.remove('hidden');
    }
    function closeRecordModal() {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            stopMicRecording();
        }
        document.getElementById('record-modal').classList.add('hidden');
    }

    // Filter by Category
    function filterCategory(cat) {
        activeCategory = cat;
        
        // Highlight active tab
        document.querySelectorAll('[id^="tab-cat-"]').forEach(btn => {
            btn.className = 'px-4 py-2 text-xs font-bold rounded-xl transition text-slate-400 hover:text-white hover:bg-slate-800';
        });
        document.getElementById(`tab-cat-${cat}`).className = 'px-4 py-2 text-xs font-bold rounded-xl transition bg-blue-600 text-white shadow-lg shadow-blue-500/10';

        const grid = document.getElementById('soundboard-inventory-grid');
        grid.innerHTML = `<div class="col-span-full h-full flex items-center justify-center text-slate-500"><i class="fa-solid fa-spinner animate-spin text-2xl mr-2"></i> Loading FX...</div>`;

        window.axios.get(`/api/soundboard?category=${cat}`)
            .then(res => {
                const soundboards = res.data;
                if (soundboards.length === 0) {
                    grid.innerHTML = `
                        <div class="col-span-full h-full flex flex-col items-center justify-center text-center p-8 text-slate-500">
                            <i class="fa-solid fa-volume-xmark text-4xl mb-4 text-slate-700"></i>
                            <p class="text-sm font-semibold">No soundboards in this category.</p>
                        </div>
                    `;
                    return;
                }

                let html = '';
                soundboards.forEach(board => {
                    html += `
                        <div class="p-2.5 bg-slate-950 border border-slate-850 hover:border-slate-700/60 rounded-2xl transition flex items-center justify-between group">
                            <div class="flex items-center gap-2 overflow-hidden cursor-pointer" onclick="playFX(${board.id}, '${board.file_path}')">
                                <div class="w-8 h-8 bg-slate-900 rounded-xl flex items-center justify-center text-blue-400 border border-slate-800 group-hover:scale-105 transition shrink-0">
                                    <i class="fa-solid ${board.icon || 'fa-volume-high'} text-xs"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <h4 class="text-[10px] font-bold text-white truncate leading-none mb-1 group-hover:text-blue-400 transition">${board.name}</h4>
                                    <span class="text-[8px] font-extrabold uppercase tracking-wider text-slate-500">${board.category}</span>
                                </div>
                            </div>
                            <button onclick="deleteFX(${board.id})" class="p-1.5 text-slate-500 hover:text-red-400 rounded-lg hover:bg-slate-800 opacity-0 group-hover:opacity-100 transition" title="Delete FX">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    `;
                });
                grid.innerHTML = html;
            });
    }

    // Play FX
    function playFX(id, filePath) {
        window.axios.post(`/api/soundboard/${id}/play`)
            .then(res => {
                showToast('Triggered', `Playing ${res.data.name} audio.`, 'success');
                // Trigger client-side audio player play
                if (window.playWebAudio) {
                    window.playWebAudio(filePath, 'SOUNDBOARD', res.data.name);
                } else {
                    const audio = new Audio(filePath);
                    audio.play();
                }
            })
            .catch(() => {
                showToast('Error', 'Failed to play soundboard FX.', 'danger');
            });
    }

    // Delete FX
    function deleteFX(id) {
        window.openConfirmModal({
            title: 'Delete Soundboard FX',
            message: 'This will permanently remove the sound effect from the inventory.',
            confirmText: 'Delete FX',
            type: 'danger',
            onConfirm: function() {
                window.axios.delete(`/api/soundboard/${id}`)
                    .then(() => {
                        showToast('Success', 'Soundboard FX deleted.', 'success');
                        filterCategory(activeCategory);
                    })
                    .catch(err => {
                        const status = err.response?.status;
                        const msg = err.response?.data?.message || err.response?.data?.error || 'Failed to delete.';
                        showToast('Error', `Delete failed (${status}): ${msg}`, 'danger');
                    });
            }
        });
    }

    // Microphone Recording Logic
    function startMicRecording() {
        navigator.mediaDevices.getUserMedia({ audio: true })
            .then(stream => {
                audioChunks = [];
                mediaRecorder = new MediaRecorder(stream);
                
                mediaRecorder.ondataavailable = event => {
                    audioChunks.push(event.data);
                };

                mediaRecorder.onstop = () => {
                    recordedBlob = new Blob(audioChunks, { type: 'audio/wav' });
                    const audioUrl = URL.createObjectURL(recordedBlob);
                    
                    const playback = document.getElementById('rec-playback');
                    playback.src = audioUrl;
                    playback.classList.remove('hidden');

                    document.getElementById('btn-rec-save').disabled = false;
                };

                mediaRecorder.start();

                // UI adjustments
                document.getElementById('btn-rec-start').disabled = true;
                document.getElementById('btn-rec-stop').disabled = false;
                document.getElementById('rec-indicator').className = 'w-4 h-4 bg-red-600 rounded-full animate-ping';
                document.getElementById('rec-status-txt').innerText = 'Recording Live';

                recordStartTime = Date.now();
                recordTimerInterval = setInterval(() => {
                    const diff = Date.now() - recordStartTime;
                    const secs = Math.floor(diff / 1000) % 60;
                    const mins = Math.floor(diff / 60000);
                    document.getElementById('rec-timer').innerText = 
                        `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
                }, 1000);
            })
            .catch(err => {
                showToast('Microphone Error', 'Could not open microphone. Please allow recording permission.', 'danger');
            });
    }

    function stopMicRecording() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
            // Stop mic capture stream tracks
            mediaRecorder.stream.getTracks().forEach(track => track.stop());
        }

        clearInterval(recordTimerInterval);
        document.getElementById('btn-rec-start').disabled = false;
        document.getElementById('btn-rec-stop').disabled = true;
        document.getElementById('rec-indicator').className = 'w-4 h-4 bg-emerald-500 rounded-full';
        document.getElementById('rec-status-txt').innerText = 'Recording Stopped';
    }

    function saveMicRecording() {
        const name = document.getElementById('rec-name-input').value;
        const category = document.getElementById('rec-category-input').value;
        const icon = document.getElementById('rec-icon-input').value || 'fa-microphone';

        if (!name.trim()) {
            showToast('Warning', 'Recording name is required.', 'warning');
            return;
        }

        if (!recordedBlob) {
            showToast('Warning', 'No recording captured yet.', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('name', name);
        formData.append('category', category);
        formData.append('icon', icon);
        formData.append('audio', recordedBlob, `${name.replace(/\s+/g, '_')}.wav`);

        // Lock cancel button during upload
        document.getElementById('btn-rec-cancel').disabled = true;
        document.getElementById('btn-rec-save').disabled = true;

        window.axios.post('/api/soundboard/record', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        .then(() => {
            showToast('Success', 'Recorded voice clip saved successfully.', 'success');
            closeRecordModal();
            filterCategory(activeCategory); // Reload grid
        })
        .catch(() => {
            showToast('Error', 'Failed to save voice clip. Please check permissions.', 'danger');
            document.getElementById('btn-rec-cancel').disabled = false;
            document.getElementById('btn-rec-save').disabled = false;
        });
    }

    // Helper alerts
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
</script>
@endsection
