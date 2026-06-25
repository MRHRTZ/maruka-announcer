@extends('layout')

@section('page_title', 'Log Aktivitas Platform - BCC')

@section('content')
<div class="space-y-6">

    <!-- Header Actions -->
    <div class="flex justify-between items-center bg-slate-900/40 p-5 rounded-2xl border border-slate-800">
        <div>
            <h2 class="text-lg font-bold text-slate-100">Log Aktivitas Platform (Jejak Audit)</h2>
            <p class="text-xs text-slate-400">Jejak audit seluruh peristiwa penting di semua tenant platform secara real-time.</p>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="glass p-5 rounded-2xl border border-slate-800">
        <form action="{{ route('owner.audit_logs') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <!-- Search bar -->
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1.5">Cari Aktivitas</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-2.5 text-slate-500 text-xs"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari aksi atau deskripsi..." class="w-full bg-slate-950 border border-slate-855 focus:border-blue-500 rounded-xl py-2 pl-9 pr-3 text-xs outline-none text-slate-200">
                </div>
            </div>

            <!-- Station Filter (Only show if not bypassed in session) -->
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1.5">Filter Stasiun (Tenant)</label>
                @if (session('selected_station_id'))
                    @php
                        $bypassedStationName = \App\Models\Station::find(session('selected_station_id'))->name ?? 'Unknown';
                    @endphp
                    <div class="w-full bg-slate-900 border border-slate-850 text-slate-450 rounded-xl py-2 px-3 text-xs flex items-center justify-between">
                        <span>{{ $bypassedStationName }} (Bypassed)</span>
                        <span class="text-[9px] bg-amber-500/10 text-amber-400 px-2 py-0.5 rounded font-bold uppercase">Locked</span>
                    </div>
                @else
                    <select name="station_id" class="w-full bg-slate-950 border border-slate-855 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-250 cursor-pointer">
                        <option value="">Semua Stasiun (Global)</option>
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" {{ request('station_id') == $st->id ? 'selected' : '' }}>
                                {{ $st->name }} ({{ $st->code }})
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <!-- Buttons -->
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition-all flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                @if (request('search') || request('station_id'))
                    <a href="{{ route('owner.audit_logs') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 font-bold rounded-xl text-xs transition-all flex items-center justify-center">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="glass rounded-3xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-400 uppercase tracking-wider font-bold">
                        <th class="p-4">Waktu</th>
                        <th class="p-4">Pengguna</th>
                        <th class="p-4">Stasiun Kerja</th>
                        <th class="p-4">Aksi</th>
                        <th class="p-4">IP Address</th>
                        <th class="p-4">Deskripsi Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-850">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-900/10 text-slate-300">
                            <!-- Time -->
                            <td class="p-4 text-slate-500 whitespace-nowrap font-mono">
                                {{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }}
                            </td>
                            <!-- User -->
                            <td class="p-4 font-semibold text-slate-200">
                                @if ($log->user)
                                    <div class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-user-circle text-slate-500 text-sm"></i>
                                        <span>{{ $log->user->name }} ({{ $log->user->username }})</span>
                                    </div>
                                @else
                                    <span class="text-slate-500 italic">System</span>
                                @endif
                            </td>
                            <!-- Station -->
                            <td class="p-4">
                                @if ($log->station)
                                    <span class="font-bold text-blue-400 font-mono">{{ $log->station->code }}</span>
                                    <span class="text-[10px] text-slate-500 block">{{ $log->station->name }}</span>
                                @else
                                    <span class="px-1.5 py-0.5 bg-slate-800 text-slate-400 rounded text-[9px] font-bold uppercase">Global</span>
                                @endif
                            </td>
                            <!-- Action -->
                            <td class="p-4 font-bold text-slate-100">
                                <span class="px-2 py-0.5 bg-slate-900 border border-slate-800 rounded font-mono text-[10px]">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <!-- IP Address -->
                            <td class="p-4 text-slate-500 font-mono">{{ $log->ip_address ?: '-' }}</td>
                            <!-- Description -->
                            <td class="p-4 text-slate-400 max-w-sm break-words leading-relaxed">
                                {{ $log->description }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-500">Belum ada aktivitas yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="p-4 bg-slate-900/30 border-t border-slate-800">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
