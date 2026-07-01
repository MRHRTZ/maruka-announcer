@extends('layout')

@section('page_title', 'Business Control Center (BCC) - Dashboard Owner')

@section('content')
<!-- Leaflet Map CSS/JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="space-y-6">

    <!-- Overview Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <!-- Revenue Stat -->
        <div class="glass p-5 rounded-2xl border border-emerald-500/20 relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-emerald-500/5 rounded-full blur-2xl"></div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Total Pendapatan (Lunas)</span>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="text-2xl font-black text-emerald-400">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
            </div>
            <span class="block text-[10px] text-slate-500 mt-2">Tagihan Pending: Rp {{ number_format($pendingRevenue, 0, ',', '.') }}</span>
        </div>

        <!-- Station License Status -->
        <div class="glass p-5 rounded-2xl border border-blue-500/20 relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-blue-500/5 rounded-full blur-2xl"></div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Kemitraan Stasiun</span>
            <div class="mt-2 text-2xl font-black text-blue-400">{{ $totalStations }}</div>
            <div class="flex gap-2 text-[10px] text-slate-500 mt-2">
                <span>Aktif: <strong class="text-slate-350">{{ $activeStations }}</strong></span>
                <span>•</span>
                <span>Expired: <strong class="text-slate-350">{{ $expiredStations }}</strong></span>
            </div>
        </div>

        <!-- Bug Reports -->
        <div class="glass p-5 rounded-2xl border border-rose-500/20 relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-rose-500/5 rounded-full blur-2xl"></div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Laporan Bug Terbuka</span>
            <div class="mt-2 text-2xl font-black text-rose-400">{{ $openBugs }}</div>
            <span class="block text-[10px] text-slate-500 mt-2">Perlu tindak lanjut segera</span>
        </div>

        <!-- Platform Audit logs -->
        <div class="glass p-5 rounded-2xl border border-slate-800 relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-slate-800/10 rounded-full blur-2xl"></div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Total Log Aktivitas</span>
            <div class="mt-2 text-2xl font-black text-slate-300">{{ $auditLogsCount }}</div>
            <span class="block text-[10px] text-slate-500 mt-2">Log audit terekam sistem</span>
        </div>
    </div>

    <!-- Quick Navigation Links -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <a href="{{ route('owner.stations') }}" class="glass p-4 rounded-xl border border-slate-800 hover:border-blue-500/30 flex items-center justify-between transition-all group">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-network-wired text-blue-400 text-lg"></i>
                <span class="text-xs font-bold text-slate-300">Kelola Stasiun</span>
            </div>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-500 group-hover:text-blue-400 transition-all"></i>
        </a>
        <a href="{{ route('owner.users') }}" class="glass p-4 rounded-xl border border-slate-800 hover:border-blue-500/30 flex items-center justify-between transition-all group">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-users-gear text-blue-400 text-lg"></i>
                <span class="text-xs font-bold text-slate-300">Kelola User Global</span>
            </div>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-500 group-hover:text-blue-400 transition-all"></i>
        </a>
        <a href="{{ route('owner.invoices') }}" class="glass p-4 rounded-xl border border-slate-800 hover:border-blue-500/30 flex items-center justify-between transition-all group">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-file-invoice-dollar text-blue-400 text-lg"></i>
                <span class="text-xs font-bold text-slate-300">Tagihan & Lisensi</span>
            </div>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-500 group-hover:text-blue-400 transition-all"></i>
        </a>
        <a href="{{ route('owner.settings') }}" class="glass p-4 rounded-xl border border-slate-800 hover:border-blue-500/30 flex items-center justify-between transition-all group">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-screwdriver-wrench text-blue-400 text-lg"></i>
                <span class="text-xs font-bold text-slate-300">Setting Owner</span>
            </div>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-500 group-hover:text-blue-400 transition-all"></i>
        </a>
    </div>

    <!-- Live Operations Geofencing Map -->
    <div class="glass p-6 rounded-3xl border border-slate-800 space-y-4">
        <div class="flex justify-between items-center">
            <div>
                <h3 class="font-extrabold text-slate-200">Peta Pemantauan Geofence Stasiun</h3>
                <p class="text-[11px] text-slate-400">Monitoring real-time sebaran lokasi stasiun dan radius geofence aktif secara visual.</p>
            </div>
            <span class="text-xs text-blue-400 font-bold bg-blue-500/10 px-3 py-1 rounded-full border border-blue-500/20">
                <i class="fa-solid fa-map-location-dot mr-1"></i> Leaflet Monitor
            </span>
        </div>

        <div id="bcc-monitor-map" class="h-96 rounded-2xl border border-slate-800 bg-slate-950 overflow-hidden relative z-20"></div>
    </div>

    <!-- Station Selection & Action Logs -->
    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
        
        <!-- Selection Bypass (Left) -->
        <div class="md:col-span-4 glass p-6 rounded-3xl border border-slate-800 flex flex-col justify-between">
            <div>
                <h3 class="font-extrabold text-slate-200 mb-2">Bypass Operasional Stasiun</h3>
                <p class="text-xs text-slate-400 leading-normal mb-6">
                    Sebagai Owner (BCC Super-User), Anda dapat beralih ke Operation Center stasiun mana saja secara langsung tanpa batasan geofencing perangkat.
                </p>

                <form action="{{ route('owner.select_station') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1.5">Pilih Stasiun Tujuan</label>
                        <select name="station_id" class="w-full bg-slate-950 border border-slate-800 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-300">
                            <option value="">-- Hentikan Bypass (Default BCC) --</option>
                            @php
                                $allStationsList = \App\Models\Station::orderBy('name')->get();
                                $currentSessionStation = session('selected_station_id');
                            @endphp
                            @foreach ($allStationsList as $st)
                                <option value="{{ $st->id }}" {{ $currentSessionStation == $st->id ? 'selected' : '' }}>
                                    {{ $st->name }} ({{ $st->code }}) - [{{ $st->license_status }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold rounded-xl text-xs transition-all flex items-center justify-center gap-2 shadow-lg shadow-blue-500/10">
                        Beralih Kontrol <i class="fa-solid fa-right-left"></i>
                    </button>
                </form>
            </div>

            @if ($currentSessionStation)
                <div class="mt-6 p-4 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-xl text-xs flex gap-2 items-start leading-normal">
                    <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
                    <span>
                        Anda saat ini mengoperasikan stasiun bypass. Fitur dashboard operasional utama akan mengarah ke stasiun yang dipilih.
                    </span>
                </div>
            @endif
        </div>

        <!-- Recent Audit Log Logs (Right) -->
        <div class="md:col-span-8 glass p-6 rounded-3xl border border-slate-800 space-y-4">
            <div>
                <h3 class="font-extrabold text-slate-200">Log Aktivitas Terbaru</h3>
                <p class="text-xs text-slate-400">Jejak audit seluruh peristiwa penting di semua tenant platform.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[11px] border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 text-slate-500 uppercase font-bold">
                            <th class="pb-2">Waktu</th>
                            <th class="pb-2">User</th>
                            <th class="pb-2">Stasiun</th>
                            <th class="pb-2">Aksi</th>
                            <th class="pb-2">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-850">
                        @forelse ($recentLogs as $log)
                            <tr class="text-slate-300 hover:bg-slate-900/10">
                                <td class="py-2.5 whitespace-nowrap text-slate-500">{{ \Carbon\Carbon::parse($log->created_at)->format('d M H:i') }}</td>
                                <td class="py-2.5 font-semibold text-slate-200">{{ $log->user ? $log->user->username : 'System' }}</td>
                                <td class="py-2.5 font-bold text-blue-400">{{ $log->station ? $log->station->code : 'Global' }}</td>
                                <td class="py-2.5 font-bold text-slate-200">{{ $log->action }}</td>
                                <td class="py-2.5 text-slate-400 max-w-[200px] truncate" title="{{ $log->description }}">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-600">Belum ada aktivitas tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<!-- Leaflet Monitor JS Map script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const stations = @json($stationsForMap);
        
        // Map centered on Jakarta by default
        const map = L.map('bcc-monitor-map').setView([-6.2000, 106.8166], 10);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        const markersGroup = L.featureGroup();

        stations.forEach(function(st) {
            if (!st.latitude || !st.longitude) return;

            const isExpired = st.status === 'EXPIRED';
            const color = isExpired ? '#f43f5e' : '#3b82f6';
            const statusLabel = isExpired ? '<span style="color:#f43f5e; font-weight:bold;">EXPIRED</span>' : '<span style="color:#10b981; font-weight:bold;">ACTIVE</span>';

            const marker = L.marker([st.latitude, st.longitude], {
                icon: L.divIcon({
                    html: `<i class="fa-solid fa-train-subway text-2xl" style="color: ${color}"></i>`,
                    iconSize: [20, 20],
                    className: 'station-monitor-marker'
                })
            }).bindPopup(`
                <div style="font-family: 'Outfit', sans-serif; color: #1e293b; padding: 4px;">
                    <h4 style="margin: 0 0 4px 0; font-weight: 800; font-size:13px;">${st.name} (${st.code})</h4>
                    <p style="margin: 0 0 2px 0; font-size:11px;">Status Lisensi: ${statusLabel}</p>
                    <p style="margin: 0 0 2px 0; font-size:11px;">Paket Plan: <strong>${st.plan || 'NONE'}</strong></p>
                    <p style="margin: 0; font-size:11px;">Geofence Radius: <strong>${st.radius} M</strong></p>
                </div>
            `);

            markersGroup.addLayer(marker);

            L.circle([st.latitude, st.longitude], {
                radius: st.radius,
                color: color,
                fillColor: color,
                fillOpacity: 0.08
            }).addTo(map);
        });

        markersGroup.addTo(map);

        // Adjust bounds
        if (stations.length > 0) {
            map.fitBounds(markersGroup.getBounds(), { padding: [50, 50] });
        }
    });
</script>
@endsection
