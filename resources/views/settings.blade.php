@extends('layout')

@section('page_title')
    <i class="fa-solid fa-sliders text-blue-500"></i> Terminal Settings
@endsection

@section('content')
<div class="max-w-2xl space-y-6 select-none animate__animated animate__fadeIn">

    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Configure global properties for this station announcer terminal.
        </p>
    </div>

    <!-- ERROR & SUCCESS MESSAGES -->
    @if(session('success'))
        <div class="p-4 bg-emerald-950/40 border border-emerald-900/60 rounded-2xl text-emerald-400 text-xs font-bold">
            <i class="fa-solid fa-circle-check mr-2"></i> {{ session('success') }}
        </div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-xl">
        <form action="{{ route('settings.update') }}" method="POST" class="space-y-6">
            @csrf
            
            <!-- Station Name -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Station Name</label>
                <input type="text" name="station_name" required value="{{ $stationName }}" placeholder="e.g. Maruka Central Station" class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200">
                <span class="text-[10px] text-slate-500 block mt-1.5 leading-relaxed">
                    This property updates the header indicator title displayed to all terminal controllers.
                </span>
            </div>

            <!-- Recommendations Count -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Default Queue Recommendations Count</label>
                <input type="number" name="recommendations_count" required min="1" max="20" value="{{ $recommendationsCount }}" class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200">
                <span class="text-[10px] text-slate-500 block mt-1.5 leading-relaxed">
                    The number of auto-recommended songs to append to the play queue when it runs out of tracks (default is 5).
                </span>
            </div>

            <!-- Safe Mode Toggle -->
            <div class="flex items-start gap-4 p-4 bg-slate-950 border border-slate-850 rounded-2xl">
                <div class="mt-0.5">
                    <input type="checkbox" name="safe_mode" id="safe_mode_checkbox" value="1" {{ $safeMode ? 'checked' : '' }} class="w-4.5 h-4.5 rounded text-blue-600 focus:ring-blue-500 bg-slate-900 border-slate-700 cursor-pointer">
                </div>
                <div class="flex-1 cursor-pointer" onclick="document.getElementById('safe_mode_checkbox').click()">
                    <label class="block text-xs font-bold text-white uppercase tracking-wider mb-1">Enable Safe Mode Guard</label>
                    <p class="text-[10px] text-slate-450 leading-relaxed">
                        When enabled, the system locks wrong announcer sequences. Operator operations are audited, track timeline scrubbing is disabled, and button sequences are strictly enforced: Mulai &rarr; Selesai &rarr; Keberangkatan.
                    </p>
                </div>
            </div>

            <!-- Version Info -->
            <div class="border-t border-slate-800 pt-6 flex items-center justify-between text-xs text-slate-500 font-semibold">
                <span>System Version: v1.0.0</span>
                <span>Laravel Framework 12.6.2 &bull; PHP 8.2</span>
            </div>

            <!-- Submit Button -->
            <div class="pt-4 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-6 py-3 rounded-2xl text-xs font-bold transition shadow-lg shadow-blue-500/10 active:scale-[0.98]">
                    Save Configurations
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
