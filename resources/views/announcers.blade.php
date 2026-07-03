@extends('layout')

@section('page_title')
    <i class="fa-solid fa-bullhorn text-blue-500"></i> Announcer Audio Configuration
@endsection

@section('content')
<div class="space-y-8 select-none">
    
    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Configure default announcer audio clips. Uploading a new recording automatically sets it as the active version.
        </p>
    </div>

    <!-- ERROR & SUCCESS MESSAGES -->
    @if(session('success'))
        <div class="p-4 bg-emerald-950/40 border border-emerald-900/60 rounded-2xl text-emerald-400 text-xs font-bold animate__animated animate__fadeIn">
            <i class="fa-solid fa-circle-check mr-2"></i> {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 bg-red-950/40 border border-red-900/60 rounded-2xl text-red-400 text-xs font-bold animate__animated animate__fadeIn">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- THREE ANNOUNCER SECTIONS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- START_ANNOUNCE -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 flex flex-col justify-between h-[620px]">
            <div class="space-y-5 overflow-hidden flex-1 flex flex-col">
                <div class="flex items-center gap-3 border-b border-slate-800 pb-3">
                    <span class="w-10 h-10 bg-blue-950 text-blue-400 border border-blue-800/80 rounded-xl flex items-center justify-center text-base font-bold">1</span>
                    <div>
                        <h3 class="text-sm font-bold text-white leading-none">Mulai Announce</h3>
                        <span class="text-[9px] uppercase tracking-wider text-slate-400 font-extrabold">START_ANNOUNCE</span>
                    </div>
                </div>

                <!-- Active file preview -->
                <div class="p-4 bg-slate-950 border border-slate-850 rounded-2xl">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Track</label>
                    @if($activeStart)
                        <h4 class="text-xs font-extrabold text-white truncate mb-1">{{ $activeStart->name }}</h4>
                        <span class="text-[9px] text-slate-450 block truncate mb-3">{{ basename($activeStart->file_path) }}</span>
                        <audio src="{{ $activeStart->file_path }}" controls class="w-full h-8 accent-blue-500"></audio>
                    @else
                        <p class="text-xs text-slate-500 font-semibold italic">No active audio uploaded yet.</p>
                    @endif
                </div>

                <!-- History lists -->
                <div class="flex-1 flex flex-col overflow-hidden">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Version History</label>
                    <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                        @forelse($startHistory as $history)
                            <div class="p-3 bg-slate-950 border {{ $history->is_active ? 'border-blue-500/50 bg-blue-950/5' : 'border-slate-850/80' }} rounded-xl flex items-center justify-between group">
                                <div class="overflow-hidden flex-1">
                                    <h5 class="text-[11px] font-bold text-slate-200 truncate leading-none mb-1">{{ $history->name }}</h5>
                                    <span class="text-[9px] text-slate-450 block">By {{ $history->uploader ? $history->uploader->name : 'System' }} &bull; {{ $history->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if(!$history->is_active)
                                        @if(!Auth::user()->isGuestOfficer())
                                            <form action="{{ route('announcer.restore', $history->id) }}" method="POST" onclick="event.stopPropagation()" class="inline">
                                                @csrf
                                                <button type="submit" class="bg-slate-900 hover:bg-blue-600 text-slate-400 hover:text-white px-2 py-1 rounded text-[10px] font-bold transition">
                                                    Restore
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-[9px] font-bold uppercase text-blue-400 mr-1">Active</span>
                                    @endif

                                    @if(!Auth::user()->isGuestOfficer())
                                        <form id="delete-form-{{ $history->id }}" action="{{ route('announcer.destroy', $history->id) }}" method="POST" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <button type="button" onclick="confirmDelete({{ $history->id }}, '{{ addslashes($history->name) }}')" class="p-1.5 text-slate-500 hover:text-red-400 rounded-lg hover:bg-slate-800 transition" title="Delete version">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-[10px] text-slate-500 italic">No uploads found.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            @if(!Auth::user()->isGuestOfficer())
                <form action="{{ route('announcer.upload') }}" method="POST" enctype="multipart/form-data" class="border-t border-slate-800 pt-4 mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="type" value="START_ANNOUNCE">
                    <div>
                        <label class="block text-[9px] font-extrabold text-slate-500 uppercase tracking-wider mb-1">Recording Name</label>
                        <input type="text" name="name" required placeholder="e.g. Start Announce v1" class="w-full px-3 py-2 bg-slate-950 border border-slate-850 rounded-xl text-xs focus:outline-none focus:border-blue-500 transition text-slate-200">
                    </div>
                    <div>
                        <input type="file" name="audio" accept=".mp3,.wav,.ogg" required class="w-full text-[10px] text-slate-405 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 file:cursor-pointer">
                    </div>
                    <button type="submit" class="w-full py-2 bg-blue-650 hover:bg-blue-600 text-white font-bold rounded-xl text-xs transition shadow-md">
                        Upload & Activate
                    </button>
                </form>
            @else
                <div class="border-t border-slate-800 pt-4 mt-4 text-center text-[10px] text-slate-550 italic">
                    <i class="fa-solid fa-lock mr-1"></i> Mode tamu tidak diizinkan mengubah audio announcer.
                </div>
            @endif
        </div>

        <!-- END_ANNOUNCE -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 flex flex-col justify-between h-[620px]">
            <div class="space-y-5 overflow-hidden flex-1 flex flex-col">
                <div class="flex items-center gap-3 border-b border-slate-800 pb-3">
                    <span class="w-10 h-10 bg-emerald-950 text-emerald-400 border border-emerald-805/80 rounded-xl flex items-center justify-center text-base font-bold">2</span>
                    <div>
                        <h3 class="text-sm font-bold text-white leading-none">Selesai Announce</h3>
                        <span class="text-[9px] uppercase tracking-wider text-slate-400 font-extrabold">END_ANNOUNCE</span>
                    </div>
                </div>

                <!-- Active file preview -->
                <div class="p-4 bg-slate-950 border border-slate-850 rounded-2xl">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Track</label>
                    @if($activeEnd)
                        <h4 class="text-xs font-extrabold text-white truncate mb-1">{{ $activeEnd->name }}</h4>
                        <span class="text-[9px] text-slate-450 block truncate mb-3">{{ basename($activeEnd->file_path) }}</span>
                        <audio src="{{ $activeEnd->file_path }}" controls class="w-full h-8 accent-emerald-500"></audio>
                    @else
                        <p class="text-xs text-slate-500 font-semibold italic">No active audio uploaded yet.</p>
                    @endif
                </div>

                <!-- History lists -->
                <div class="flex-1 flex flex-col overflow-hidden">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Version History</label>
                    <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                        @forelse($endHistory as $history)
                            <div class="p-3 bg-slate-950 border {{ $history->is_active ? 'border-emerald-500/50 bg-emerald-950/5' : 'border-slate-850/80' }} rounded-xl flex items-center justify-between group">
                                <div class="overflow-hidden flex-1">
                                    <h5 class="text-[11px] font-bold text-slate-200 truncate leading-none mb-1">{{ $history->name }}</h5>
                                    <span class="text-[9px] text-slate-450 block">By {{ $history->uploader ? $history->uploader->name : 'System' }} &bull; {{ $history->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if(!$history->is_active)
                                        @if(!Auth::user()->isGuestOfficer())
                                            <form action="{{ route('announcer.restore', $history->id) }}" method="POST" onclick="event.stopPropagation()" class="inline">
                                                @csrf
                                                <button type="submit" class="bg-slate-900 hover:bg-emerald-605 text-slate-400 hover:text-white px-2 py-1 rounded text-[10px] font-bold transition">
                                                    Restore
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-[9px] font-bold uppercase text-emerald-400 mr-1">Active</span>
                                    @endif

                                    @if(!Auth::user()->isGuestOfficer())
                                        <form id="delete-form-{{ $history->id }}" action="{{ route('announcer.destroy', $history->id) }}" method="POST" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <button type="button" onclick="confirmDelete({{ $history->id }}, '{{ addslashes($history->name) }}')" class="p-1.5 text-slate-500 hover:text-red-400 rounded-lg hover:bg-slate-800 transition" title="Delete version">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-[10px] text-slate-500 italic">No uploads found.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            @if(!Auth::user()->isGuestOfficer())
                <form action="{{ route('announcer.upload') }}" method="POST" enctype="multipart/form-data" class="border-t border-slate-800 pt-4 mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="type" value="END_ANNOUNCE">
                    <div>
                        <label class="block text-[9px] font-extrabold text-slate-500 uppercase tracking-wider mb-1">Recording Name</label>
                        <input type="text" name="name" required placeholder="e.g. End Announce v1" class="w-full px-3 py-2 bg-slate-950 border border-slate-850 rounded-xl text-xs focus:outline-none focus:border-emerald-500 transition text-slate-200">
                    </div>
                    <div>
                        <input type="file" name="audio" accept=".mp3,.wav,.ogg" required class="w-full text-[10px] text-slate-405 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 file:cursor-pointer">
                    </div>
                    <button type="submit" class="w-full py-2 bg-emerald-650 hover:bg-emerald-600 text-white font-bold rounded-xl text-xs transition shadow-md">
                        Upload & Activate
                    </button>
                </form>
            @else
                <div class="border-t border-slate-800 pt-4 mt-4 text-center text-[10px] text-slate-550 italic">
                    <i class="fa-solid fa-lock mr-1"></i> Mode tamu tidak diizinkan mengubah audio announcer.
                </div>
            @endif
        </div>

        <!-- DEPARTURE -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 flex flex-col justify-between h-[620px]">
            <div class="space-y-5 overflow-hidden flex-1 flex flex-col">
                <div class="flex items-center gap-3 border-b border-slate-800 pb-3">
                    <span class="w-10 h-10 bg-purple-950 text-purple-400 border border-purple-800/80 rounded-xl flex items-center justify-center text-base font-bold">3</span>
                    <div>
                        <h3 class="text-sm font-bold text-white leading-none">Keberangkatan</h3>
                        <span class="text-[9px] uppercase tracking-wider text-slate-400 font-extrabold">DEPARTURE</span>
                    </div>
                </div>

                <!-- Active file preview -->
                <div class="p-4 bg-slate-950 border border-slate-850 rounded-2xl">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Active Track</label>
                    @if($activeDeparture)
                        <h4 class="text-xs font-extrabold text-white truncate mb-1">{{ $activeDeparture->name }}</h4>
                        <span class="text-[9px] text-slate-450 block truncate mb-3">{{ basename($activeDeparture->file_path) }}</span>
                        <audio src="{{ $activeDeparture->file_path }}" controls class="w-full h-8 accent-purple-500"></audio>
                    @else
                        <p class="text-xs text-slate-500 font-semibold italic">No active audio uploaded yet.</p>
                    @endif
                </div>

                <!-- History lists -->
                <div class="flex-1 flex flex-col overflow-hidden">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Version History</label>
                    <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                        @forelse($departureHistory as $history)
                            <div class="p-3 bg-slate-950 border {{ $history->is_active ? 'border-purple-500/50 bg-purple-950/5' : 'border-slate-850/80' }} rounded-xl flex items-center justify-between group">
                                <div class="overflow-hidden flex-1">
                                    <h5 class="text-[11px] font-bold text-slate-200 truncate leading-none mb-1">{{ $history->name }}</h5>
                                    <span class="text-[9px] text-slate-455 block">By {{ $history->uploader ? $history->uploader->name : 'System' }} &bull; {{ $history->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if(!$history->is_active)
                                        @if(!Auth::user()->isGuestOfficer())
                                            <form action="{{ route('announcer.restore', $history->id) }}" method="POST" onclick="event.stopPropagation()" class="inline">
                                                @csrf
                                                <button type="submit" class="bg-slate-900 hover:bg-purple-650 text-slate-400 hover:text-white px-2 py-1 rounded text-[10px] font-bold transition">
                                                    Restore
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-[9px] font-bold uppercase text-purple-400 mr-1">Active</span>
                                    @endif

                                    @if(!Auth::user()->isGuestOfficer())
                                        <form id="delete-form-{{ $history->id }}" action="{{ route('announcer.destroy', $history->id) }}" method="POST" class="hidden">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <button type="button" onclick="confirmDelete({{ $history->id }}, '{{ addslashes($history->name) }}')" class="p-1.5 text-slate-500 hover:text-red-400 rounded-lg hover:bg-slate-800 transition" title="Delete version">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-[10px] text-slate-500 italic">No uploads found.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            @if(!Auth::user()->isGuestOfficer())
                <form action="{{ route('announcer.upload') }}" method="POST" enctype="multipart/form-data" class="border-t border-slate-800 pt-4 mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="type" value="DEPARTURE">
                    <div>
                        <label class="block text-[9px] font-extrabold text-slate-500 uppercase tracking-wider mb-1">Recording Name</label>
                        <input type="text" name="name" required placeholder="e.g. Departure v1" class="w-full px-3 py-2 bg-slate-950 border border-slate-850 rounded-xl text-xs focus:outline-none focus:border-purple-500 transition text-slate-200">
                    </div>
                    <div>
                        <input type="file" name="audio" accept=".mp3,.wav,.ogg" required class="w-full text-[10px] text-slate-405 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-800 file:text-slate-200 hover:file:bg-slate-700 file:cursor-pointer">
                    </div>
                    <button type="submit" class="w-full py-2 bg-purple-650 hover:bg-purple-600 text-white font-bold rounded-xl text-xs transition shadow-md">
                        Upload & Activate
                    </button>
                </form>
            @else
                <div class="border-t border-slate-800 pt-4 mt-4 text-center text-[10px] text-slate-550 italic">
                    <i class="fa-solid fa-lock mr-1"></i> Mode tamu tidak diizinkan mengubah audio announcer.
                </div>
            @endif
        </div>

    </div>
</div>

@if(!Auth::user()->isGuestOfficer())
<script>
    function confirmDelete(id, name) {
        window.openConfirmModal({
            title: 'Hapus Audio Announcer',
            message: `Apakah Anda yakin ingin menghapus audio "${name}" secara permanen?`,
            confirmText: 'Hapus',
            type: 'danger',
            onConfirm: function() {
                document.getElementById(`delete-form-${id}`).submit();
            }
        });
    }
</script>
@endif
@endsection
