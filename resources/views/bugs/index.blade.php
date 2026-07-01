@extends('layout')

@section('page_title', 'Laporan Bug')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/40 p-5 rounded-2xl border border-slate-800">
        <div>
            <h2 class="text-lg font-bold text-slate-100">Laporan Bug</h2>
            <p class="text-xs text-slate-400">Kirim laporan masalah atau pantau status perbaikan jika Anda pengguna owner.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-950/40 border border-emerald-900/60 rounded-2xl text-emerald-400 text-xs font-bold">
            <i class="fa-solid fa-circle-check mr-2"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-950/40 border border-rose-900/60 rounded-2xl text-rose-400 text-xs font-bold">
            <i class="fa-solid fa-circle-exclamation mr-2"></i> {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 bg-rose-950/40 border border-rose-900/60 rounded-2xl text-rose-400 text-xs font-bold space-y-1">
            <div><i class="fa-solid fa-circle-exclamation mr-2"></i> Ada data yang belum valid.</div>
            <ul class="list-disc list-inside font-normal text-rose-300/90">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-1 glass p-6 rounded-3xl border border-slate-800 space-y-5">
            <div>
                <h3 class="text-sm font-extrabold text-slate-100">Kirim Laporan Bug</h3>
                <p class="text-[11px] text-slate-400 mt-1">Gunakan form ini untuk melaporkan gangguan atau saran perbaikan.</p>
            </div>

            <form action="{{ route('bugs.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Judul</label>
                    <input type="text" name="title" value="{{ old('title') }}" required class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200" placeholder="Contoh: Audio player tidak muncul">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Prioritas</label>
                    <select name="priority" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                        <option value="LOW" {{ old('priority') === 'LOW' ? 'selected' : '' }}>LOW</option>
                        <option value="MEDIUM" {{ old('priority', 'MEDIUM') === 'MEDIUM' ? 'selected' : '' }}>MEDIUM</option>
                        <option value="HIGH" {{ old('priority') === 'HIGH' ? 'selected' : '' }}>HIGH</option>
                        <option value="CRITICAL" {{ old('priority') === 'CRITICAL' ? 'selected' : '' }}>CRITICAL</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Deskripsi</label>
                    <textarea name="description" rows="6" required class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200" placeholder="Jelaskan langkah, kondisi, dan hasil yang terjadi">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Screenshot (opsional)</label>
                    <input type="file" name="screenshot" accept="image/*" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                </div>

                <button type="submit" class="w-full px-4 py-3 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold rounded-xl text-xs shadow-lg shadow-blue-500/20 transition-all">
                    Kirim Laporan Bug
                </button>
            </form>
        </div>

        <div class="xl:col-span-2 glass rounded-3xl overflow-hidden border border-slate-800">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-400 uppercase tracking-wider font-bold">
                            <th class="p-4">Waktu</th>
                            <th class="p-4">Judul</th>
                            <th class="p-4">Prioritas</th>
                            <th class="p-4">Pelapor</th>
                            <th class="p-4">Stasiun</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-850">
                        @forelse ($bugReports as $bug)
                            <tr class="hover:bg-slate-900/10 text-slate-300 align-top">
                                <td class="p-4 text-slate-500 whitespace-nowrap font-mono">
                                    {{ $bug->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                </td>
                                <td class="p-4 font-bold text-slate-200 max-w-[180px] break-words">{{ $bug->title }}</td>
                                <td class="p-4">
                                    @php
                                        $priorityClasses = [
                                            'LOW' => 'bg-slate-800 text-slate-300 border-slate-700',
                                            'MEDIUM' => 'bg-blue-950/40 text-blue-300 border-blue-900/50',
                                            'HIGH' => 'bg-amber-950/40 text-amber-300 border-amber-900/50',
                                            'CRITICAL' => 'bg-rose-950/40 text-rose-300 border-rose-900/50',
                                        ];
                                        $class = $priorityClasses[$bug->priority] ?? $priorityClasses['MEDIUM'];
                                    @endphp
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] border {{ $class }}">
                                        {{ $bug->priority }}
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400">
                                    {{ $bug->user ? $bug->user->name : '-' }}
                                </td>
                                <td class="p-4 text-slate-400">
                                    {{ $bug->station ? $bug->station->name : 'Global' }}
                                </td>
                                <td class="p-4">
                                    @php
                                        $statusClasses = [
                                            'OPEN' => 'bg-rose-500/10 text-rose-400 border-rose-500/30',
                                            'IN_PROGRESS' => 'bg-amber-500/10 text-amber-400 border-amber-500/30',
                                            'RESOLVED' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30',
                                            'CLOSED' => 'bg-slate-800 text-slate-300 border-slate-700',
                                        ];
                                        $statusClass = $statusClasses[$bug->status] ?? $statusClasses['OPEN'];
                                    @endphp
                                    <span class="px-2 py-0.5 rounded font-bold text-[10px] border {{ $statusClass }}">
                                        {{ $bug->status }}
                                    </span>
                                </td>
                                <td class="p-4 min-w-[220px]">
                                    <div class="space-y-2">
                                        <details class="text-slate-400">
                                            <summary class="cursor-pointer text-[10px] font-bold uppercase tracking-wider text-slate-500">Lihat Detail</summary>
                                            <p class="mt-2 text-xs leading-relaxed text-slate-400">{{ $bug->description }}</p>
                                            @if($bug->screenshot_path)
                                                <a href="{{ asset('storage/' . $bug->screenshot_path) }}" target="_blank" class="inline-flex items-center gap-1 mt-2 text-[10px] font-bold text-blue-400 hover:text-blue-300">
                                                    <i class="fa-solid fa-image"></i> Buka Screenshot
                                                </a>
                                            @endif
                                        </details>

                                        @if(Auth::user()->isOwner())
                                            <form action="{{ route('owner.bugs.status', $bug) }}" method="POST" class="flex gap-2 items-center">
                                                @csrf
                                                <select name="status" class="flex-1 bg-slate-950 border border-slate-850 rounded-xl py-2 px-3 text-[10px] font-bold outline-none text-slate-300">
                                                    <option value="OPEN" {{ $bug->status === 'OPEN' ? 'selected' : '' }}>OPEN</option>
                                                    <option value="IN_PROGRESS" {{ $bug->status === 'IN_PROGRESS' ? 'selected' : '' }}>IN_PROGRESS</option>
                                                    <option value="RESOLVED" {{ $bug->status === 'RESOLVED' ? 'selected' : '' }}>RESOLVED</option>
                                                    <option value="CLOSED" {{ $bug->status === 'CLOSED' ? 'selected' : '' }}>CLOSED</option>
                                                </select>
                                                <button type="submit" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-[10px] font-bold transition-all">
                                                    Simpan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-500">Belum ada laporan bug.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($bugReports->hasPages())
                <div class="p-4 bg-slate-900/30 border-t border-slate-800">
                    {{ $bugReports->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
