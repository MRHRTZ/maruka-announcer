@extends('layout')

@section('page_title')
    <i class="fa-solid fa-clock-rotate-left text-blue-500"></i> Operation Audit Logs
@endsection

@section('content')
<div class="space-y-6 select-none animate__animated animate__fadeIn">

    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Real-time playback and trigger history tracking for all operators at this terminal.
        </p>
    </div>

    <!-- Logs Table -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 overflow-hidden flex flex-col h-[580px]">
        <div class="flex-1 overflow-y-auto pr-1">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 font-bold uppercase tracking-wider">
                        <th class="pb-3 w-1/12 text-center">ID</th>
                        <th class="pb-3 w-2/12">Operator</th>
                        <th class="pb-3 w-2/12">Event Type</th>
                        <th class="pb-3 w-4/12">Audio Name</th>
                        <th class="pb-3 w-3/12">Executed At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($history as $item)
                        <tr class="hover:bg-slate-950/30 transition">
                            <td class="py-3.5 text-center font-semibold text-slate-500">{{ $item->id }}</td>
                            <td class="py-3.5 font-bold text-white flex items-center gap-2">
                                <span class="w-6 h-6 bg-slate-800 rounded-full flex items-center justify-center text-[10px] text-blue-400 border border-slate-700">
                                    {{ strtoupper(substr($item->user->name, 0, 1)) }}
                                </span>
                                {{ $item->user->name }}
                            </td>
                            <td class="py-3.5">
                                @php
                                    $badgeClass = 'bg-slate-800 text-slate-350 border-slate-700';
                                    if ($item->audio_type === 'SONG') {
                                        $badgeClass = 'bg-emerald-950 text-emerald-450 border-emerald-900/60';
                                    } elseif ($item->audio_type === 'SOUNDBOARD') {
                                        $badgeClass = 'bg-blue-950 text-blue-450 border-blue-900/60';
                                    } elseif ($item->audio_type === 'ANNOUNCE_START') {
                                        $badgeClass = 'bg-indigo-950 text-indigo-400 border-indigo-900/60';
                                    } elseif ($item->audio_type === 'ANNOUNCE_END') {
                                        $badgeClass = 'bg-teal-950 text-teal-400 border-teal-900/60';
                                    } elseif ($item->audio_type === 'DEPARTURE') {
                                        $badgeClass = 'bg-purple-950 text-purple-400 border-purple-900/60';
                                    } elseif ($item->audio_type === 'EMERGENCY_STOP') {
                                        $badgeClass = 'bg-red-950 text-red-400 border-red-900/60 animate-pulse';
                                    }
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9px] font-extrabold uppercase border {{ $badgeClass }} tracking-wider">
                                    {{ str_replace('_', ' ', $item->audio_type) }}
                                </span>
                            </td>
                            <td class="py-3.5 font-semibold text-slate-200 truncate max-w-xs" title="{{ $item->audio_name }}">
                                {{ $item->audio_name }}
                            </td>
                            <td class="py-3.5 text-slate-400 font-semibold">
                                {{ $item->played_at->format('d M Y H:i:s') }}
                                <span class="text-[10px] text-slate-500 font-normal">({{ $item->played_at->diffForHumans() }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-clock-rotate-left text-3xl mb-3 text-slate-700 block"></i>
                                <span class="text-xs font-semibold">No operational audit logs generated yet.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
