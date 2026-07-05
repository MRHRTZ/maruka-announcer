@extends('layout')

@section('page_title', 'Manajemen Stasiun - BCC')

@section('content')
<div class="space-y-6">

    <!-- Header Actions -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900/40 p-5 rounded-2xl border border-slate-800">
        <div>
            <h2 class="text-lg font-bold text-slate-100">Kemitraan Stasiun</h2>
            <p class="text-xs text-slate-450">Tambah, ubah data koordinat geofencing, atau kelola status lisensi stasiun kereta mitra.</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="flex bg-slate-800/50 rounded-xl p-0.5 border border-slate-700">
                <a href="{{ route('owner.stations') }}" class="px-3 py-1.5 text-[10px] font-bold rounded-lg transition-all {{ !request('show') ? 'bg-blue-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                    <i class="fa-solid fa-list mr-1"></i>Semua
                </a>
                <a href="{{ route('owner.stations', ['show' => 'trashed']) }}" class="px-3 py-1.5 text-[10px] font-bold rounded-lg transition-all {{ request('show') === 'trashed' ? 'bg-rose-600 text-white shadow' : 'text-slate-400 hover:text-white' }}">
                    <i class="fa-solid fa-box-archive mr-1"></i>Arsip
                </a>
            </div>
            <button onclick="openAddModal()" class="px-4 py-2 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold rounded-xl text-xs shadow-lg shadow-blue-500/20 transition-all">
                <i class="fa-solid fa-plus mr-1.5"></i> Tambah Stasiun
            </button>
        </div>
    </div>

    <!-- Stations Table -->
    <div class="glass rounded-3xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-450 uppercase tracking-wider font-bold">
                        <th class="p-4">Stasiun</th>
                        <th class="p-4">Kode</th>
                        <th class="p-4">Lokasi & Radius</th>
                        <th class="p-4">Paket Plan</th>
                        <th class="p-4">Lisensi</th>
                        <th class="p-4">Operator</th>
                        <th class="p-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-850">
                    @forelse ($stations as $station)
                        <tr class="{{ $station->trashed() ? 'opacity-50 bg-rose-950/5' : '' }} hover:bg-slate-900/10 text-slate-300">
                            <!-- Name / Address -->
                            <td class="p-4">
                                <div class="font-bold text-slate-200 text-sm flex items-center gap-2">
                                    {{ $station->name }}
                                    @if ($station->trashed())
                                        <span class="px-1.5 py-0.5 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded text-[8px] font-bold uppercase">Diarsipkan</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-500 max-w-xs truncate" title="{{ $station->address }}">{{ $station->address ?: 'Tidak ada alamat terdaftar' }}</div>
                            </td>
                            <!-- Code -->
                            <td class="p-4 font-mono font-bold text-blue-400">{{ $station->code }}</td>
                            <!-- Location / Radius -->
                            <td class="p-4">
                                @if($station->location)
                                    <div class="font-mono text-[10px] text-slate-400">{{ number_format($station->location->latitude, 4) }}, {{ number_format($station->location->longitude, 4) }}</div>
                                    <div class="text-[10px] text-slate-500">Radius: {{ $station->location->radius_meter }}m</div>
                                @else
                                    <span class="text-slate-600 text-[10px]">Belum diatur</span>
                                @endif
                            </td>
                            <!-- Subscription Plan -->
                            <td class="p-4">
                                <span class="px-2 py-0.5 rounded text-[9px] font-bold
                                    {{ $station->subscription_plan === 'PERMANENT' ? 'bg-amber-500/10 border border-amber-500/30 text-amber-400' : 'bg-blue-500/10 border border-blue-500/30 text-blue-400' }}">
                                    {{ $station->subscription_plan }}
                                </span>
                            </td>
                            <!-- License Status -->
                            <td class="p-4">
                                @php
                                    $statusColors = [
                                        'ACTIVE' => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400',
                                        'EXPIRED' => 'bg-rose-500/10 border-rose-500/30 text-rose-400',
                                        'SUSPENDED' => 'bg-amber-500/10 border-amber-500/30 text-amber-400',
                                        'INACTIVE' => 'bg-slate-500/10 border-slate-500/30 text-slate-400',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 rounded border text-[9px] font-bold {{ $statusColors[$station->license_status] ?? $statusColors['INACTIVE'] }}">
                                    {{ $station->license_status }}
                                </span>
                            </td>
                            <!-- Operator Count -->
                            <td class="p-4 text-slate-400">
                                <i class="fa-solid fa-users mr-1.5 text-slate-600"></i>{{ $station->users->count() }} Operator
                            </td>
                            <!-- Actions -->
                            <td class="p-4 text-center space-x-2 whitespace-nowrap">
                                @if ($station->trashed())
                                    {{-- Restore button for trashed stations --}}
                                    <form action="{{ route('owner.stations.restore', $station) }}" method="POST" class="inline" onsubmit="return window.confirmSubmit(this, 'Pulihkan Stasiun', 'Pulihkan stasiun {{ $station->name }} beserta seluruh datanya?', 'primary')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-950/40 hover:bg-emerald-950/60 border border-emerald-900/50 text-emerald-400 rounded-lg font-bold text-[10px] transition-all">
                                            <i class="fa-solid fa-rotate-left"></i> Pulihkan
                                        </button>
                                    </form>
                                @else
                                    {{-- Edit --}}
                                    <button onclick="openEditModal({{ json_encode([
                                        'id' => $station->id,
                                        'name' => $station->name,
                                        'code' => $station->code,
                                        'address' => $station->address,
                                        'latitude' => $station->location ? $station->location->latitude : 0,
                                        'longitude' => $station->location ? $station->location->longitude : 0,
                                        'radius_meter' => $station->location ? $station->location->radius_meter : 200,
                                        'subscription_plan' => $station->subscription_plan,
                                        'license_status' => $station->license_status,
                                        'geofence_grace_minutes' => (int) ($station->settings->firstWhere('key', 'geofence_grace_minutes')->value ?? 60)
                                    ]) }})" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg font-bold text-[10px] transition-all">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </button>
                                    
                                    {{-- Toggle Activate/Suspend --}}
                                    <form action="{{ route('owner.stations.toggle', $station) }}" method="POST" class="inline">
                                        @csrf
                                        @if ($station->license_status === 'ACTIVE')
                                            <button type="submit" class="px-2.5 py-1 bg-amber-950/40 hover:bg-amber-950/60 border border-amber-900/50 text-amber-400 rounded-lg font-bold text-[10px] transition-all">
                                                <i class="fa-solid fa-ban"></i> Suspend
                                            </button>
                                        @else
                                            <button type="submit" class="px-2.5 py-1 bg-emerald-950/40 hover:bg-emerald-950/60 border border-emerald-900/50 text-emerald-400 rounded-lg font-bold text-[10px] transition-all">
                                                <i class="fa-solid fa-circle-check"></i> Aktifkan
                                            </button>
                                        @endif
                                    </form>

                                    {{-- Archive (Soft Delete) --}}
                                    <form action="{{ route('owner.stations.destroy', $station) }}" method="POST" class="inline" onsubmit="return window.confirmSubmit(this, 'Arsipkan Stasiun', 'Arsipkan stasiun {{ $station->name }}? Stasiun dan semua user terkait akan dinonaktifkan, namun data tetap tersimpan dan bisa dipulihkan.', 'danger')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-950/40 hover:bg-rose-950/60 border border-rose-900/50 text-rose-400 rounded-lg font-bold text-[10px] transition-all">
                                            <i class="fa-solid fa-box-archive"></i> Arsipkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-500">
                                @if (request('show') === 'trashed')
                                    Tidak ada stasiun yang diarsipkan.
                                @else
                                    Belum ada stasiun terdaftar.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($stations->hasPages())
            <div class="p-4 bg-slate-900/30 border-t border-slate-800">
                {{ $stations->links() }}
            </div>
        @endif
    </div>

</div>

<!-- STATIONS MUTATION MODAL (ADD / EDIT) -->
<div id="station-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/80 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-2xl w-full rounded-3xl p-6 md:p-8 shadow-2xl relative z-10 border border-slate-800 max-h-[90vh] overflow-y-auto custom-scroll my-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 id="modal-title" class="text-lg font-extrabold text-white">Tambah Stasiun Baru</h3>
            <button onclick="closeModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <form id="station-form" method="POST" class="space-y-4">
            @csrf
            <div id="method-field"></div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nama Stasiun</label>
                    <input type="text" id="form-name" name="name" required placeholder="Contoh: Gambir" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Kode Stasiun</label>
                    <input type="text" id="form-code" name="code" required placeholder="Contoh: GMR" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Alamat Fisik</label>
                <textarea id="form-address" name="address" rows="2" placeholder="Alamat lengkap stasiun..." class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200 resize-none"></textarea>
            </div>

            <!-- Geofencing Coords Map Picker -->
            <div class="bg-slate-950/40 p-4 rounded-xl border border-slate-850 space-y-3">
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold text-blue-400 uppercase tracking-wider">Geofence Lokasi GPS</span>
                    <button type="button" onclick="detectModalGPS()" class="text-[10px] text-cyan-400 hover:text-cyan-300"><i class="fa-solid fa-location-crosshairs mr-1"></i>Deteksi GPS Saya</button>
                </div>
                
                <!-- Search Address Input -->
                <div class="flex gap-2">
                    <input type="text" id="map-search-input" placeholder="Cari nama stasiun, kota, atau alamat..." class="flex-1 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                    <button type="button" onclick="searchAddressCoordinates()" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition-all flex items-center gap-1.5 shrink-0">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                </div>
                
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1 uppercase">Latitude</label>
                        <input type="number" step="any" id="form-lat" name="latitude" required class="w-full bg-slate-950 border border-slate-800 rounded-lg py-1.5 px-2.5 text-xs text-slate-300">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1 uppercase">Longitude</label>
                        <input type="number" step="any" id="form-lng" name="longitude" required class="w-full bg-slate-950 border border-slate-800 rounded-lg py-1.5 px-2.5 text-xs text-slate-300">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1 uppercase">Radius (Meter)</label>
                        <input type="number" id="form-radius" name="radius_meter" required value="200" min="50" class="w-full bg-slate-950 border border-slate-800 rounded-lg py-1.5 px-2.5 text-xs text-slate-300">
                    </div>
                </div>

                <div id="modal-map" class="h-40 rounded-xl border border-slate-800 bg-slate-950 overflow-hidden relative z-20"></div>
            </div>

            <!-- Licensing Plans -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Paket Plan</label>
                    <select id="form-plan" name="subscription_plan" class="w-full bg-slate-950 border border-slate-850 rounded-xl py-2 px-3 text-xs outline-none text-slate-300">
                        <option value="MONTHLY">MONTHLY (Bulanan)</option>
                        <option value="QUARTERLY">QUARTERLY (Triwulan)</option>
                        <option value="YEARLY">YEARLY (Tahunan)</option>
                        <option value="PERMANENT">PERMANENT (Manual CS)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Status Lisensi</label>
                    <select id="form-status" name="license_status" class="w-full bg-slate-950 border border-slate-850 rounded-xl py-2 px-3 text-xs outline-none text-slate-300">
                        <option value="ACTIVE">ACTIVE (Aktif)</option>
                        <option value="EXPIRED">EXPIRED (Kedaluwarsa)</option>
                        <option value="SUSPENDED">SUSPENDED (Ditangguhkan)</option>
                        <option value="INACTIVE">INACTIVE (Non-aktif)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Sesi Logout Geofence (Menit)</label>
                    <input type="number" id="form-geofence-grace" name="geofence_grace_minutes" required min="1" max="1440" value="60" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                    <span class="text-[10px] text-slate-500 mt-1 block">Durasi toleransi user saat keluar area sebelum auto logout.</span>
                </div>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 rounded-xl text-xs font-bold transition">Batal</button>
                <button type="submit" class="px-5 py-2 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold rounded-xl text-xs shadow-lg shadow-blue-500/20 transition-all">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- LEAFLET MODAL MAP INTEGRATION -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let modalMap;
    let modalMarker;
    let modalCircle;

    function initModalMap(lat, lng, radius) {
        if (modalMap) {
            modalMap.setView([lat, lng], 13);
            modalMarker.setLatLng([lat, lng]);
            modalCircle.setLatLng([lat, lng]).setRadius(radius);
            return;
        }

        modalMap = L.map('modal-map').setView([lat, lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(modalMap);

        modalMarker = L.marker([lat, lng], { draggable: true }).addTo(modalMap);
        modalCircle = L.circle([lat, lng], {
            radius: radius,
            color: '#3b82f6',
            fillColor: '#3b82f6',
            fillOpacity: 0.15
        }).addTo(modalMap);

        modalMarker.on('dragend', function (e) {
            const pos = modalMarker.getLatLng();
            updateModalCoords(pos.lat, pos.lng);
        });

        modalMap.on('click', function(e) {
            modalMarker.setLatLng(e.latlng);
            updateModalCoords(e.latlng.lat, e.latlng.lng);
        });

        document.getElementById('form-radius').addEventListener('input', function() {
            modalCircle.setRadius(parseInt(this.value) || 200);
        });
    }

    function updateModalCoords(lat, lng) {
        document.getElementById('form-lat').value = lat.toFixed(6);
        document.getElementById('form-lng').value = lng.toFixed(6);
        modalCircle.setLatLng([lat, lng]);
    }

    function detectModalGPS() {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(function(pos) {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            modalMarker.setLatLng([lat, lng]);
            updateModalCoords(lat, lng);
            modalMap.setView([lat, lng]);
        });
    }

    function searchAddressCoordinates() {
        const query = document.getElementById('map-search-input').value.trim();
        if (!query) {
            alert('Silakan masukkan nama alamat atau lokasi terlebih dahulu.');
            return;
        }

        const searchBtn = document.querySelector('button[onclick="searchAddressCoordinates()"]');
        const originalContent = searchBtn.innerHTML;
        searchBtn.disabled = true;
        searchBtn.innerHTML = '<i class="fa-solid fa-spinner animate-spin"></i> Mencari...';

        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`)
            .then(response => response.json())
            .then(data => {
                if (data && data.length > 0) {
                    const result = data[0];
                    const lat = parseFloat(result.lat);
                    const lng = parseFloat(result.lon);

                    updateModalCoords(lat, lng);
                    
                    if (modalMarker) {
                        modalMarker.setLatLng([lat, lng]);
                        modalMap.setView([lat, lng], 14);
                    }

                    const addressField = document.getElementById('form-address');
                    if (addressField && !addressField.value.trim()) {
                        addressField.value = result.display_name;
                    }
                } else {
                    alert('Lokasi tidak ditemukan. Coba masukkan nama stasiun, kota, atau alamat yang lebih spesifik.');
                }
            })
            .catch(error => {
                console.error('Error searching address:', error);
                alert('Gagal menghubungi layanan pencari lokasi. Periksa koneksi internet Anda.');
            })
            .finally(() => {
                searchBtn.disabled = false;
                searchBtn.innerHTML = originalContent;
            });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('map-search-input');
        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchAddressCoordinates();
                }
            });
        }
    });

    function openAddModal() {
        document.getElementById('modal-title').innerText = 'Tambah Stasiun Baru';
        document.getElementById('station-form').action = '{{ route("owner.stations.store") }}';
        document.getElementById('method-field').innerHTML = '';
        
        document.getElementById('form-name').value = '';
        document.getElementById('form-code').value = '';
        document.getElementById('form-address').value = '';
        document.getElementById('map-search-input').value = '';
        document.getElementById('form-lat').value = '-6.1754';
        document.getElementById('form-lng').value = '106.8272';
        document.getElementById('form-radius').value = '200';
        document.getElementById('form-plan').value = 'MONTHLY';
        document.getElementById('form-status').value = 'ACTIVE';
        document.getElementById('form-geofence-grace').value = '60';

        document.getElementById('station-modal').classList.remove('hidden');
        setTimeout(() => initModalMap(-6.1754, 106.8272, 200), 100);
    }

    function openEditModal(station) {
        document.getElementById('modal-title').innerText = 'Ubah Data Stasiun';
        document.getElementById('station-form').action = `/owner/stations/${station.id}`;
        document.getElementById('method-field').innerHTML = '@method("PUT")';

        document.getElementById('form-name').value = station.name;
        document.getElementById('form-code').value = station.code;
        document.getElementById('form-address').value = station.address || '';
        document.getElementById('map-search-input').value = '';
        document.getElementById('form-lat').value = station.latitude;
        document.getElementById('form-lng').value = station.longitude;
        document.getElementById('form-radius').value = station.radius_meter;
        document.getElementById('form-plan').value = station.subscription_plan;
        document.getElementById('form-status').value = station.license_status;
        document.getElementById('form-geofence-grace').value = station.geofence_grace_minutes || 60;

        document.getElementById('station-modal').classList.remove('hidden');
        setTimeout(() => initModalMap(parseFloat(station.latitude), parseFloat(station.longitude), parseInt(station.radius_meter)), 100);
    }

    function closeModal() {
        document.getElementById('station-modal').classList.add('hidden');
    }
</script>
@endsection
