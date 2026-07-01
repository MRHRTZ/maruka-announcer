<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifikasi Lokasi Kerja - Maruka Announcer</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Leaflet CSS/JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at top, #1e293b, #0f172a, #020617);
        }
        .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glow-red {
            box-shadow: 0 0 30px rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 md:p-8 antialiased">

    <div class="w-full max-w-4xl glass-panel glow-red rounded-3xl overflow-hidden shadow-2xl p-6 md:p-10 relative z-10 animate__animated animate__fadeIn">
        <div class="absolute -right-16 -top-16 w-48 h-48 bg-rose-600/10 rounded-full blur-3xl"></div>
        <div class="absolute -left-16 -bottom-16 w-48 h-48 bg-blue-600/5 rounded-full blur-3xl"></div>

        <div class="flex flex-col md:flex-row gap-8">
            <!-- Left Info Block -->
            <div class="w-full md:w-5/12 flex flex-col justify-between">
                <div>
                    <div class="w-12 h-12 rounded-2xl bg-rose-500/10 border border-rose-500/30 flex items-center justify-center text-rose-400 mb-6">
                        <i class="fa-solid fa-map-pin text-xl"></i>
                    </div>

                    <h1 class="text-2xl font-extrabold text-slate-100 tracking-tight">Verifikasi Geofence Kerja</h1>
                    <p class="text-xs text-rose-400 font-semibold uppercase tracking-widest mt-1">Akses Operasional Terbatas</p>

                    <div class="mt-6 space-y-4">
                        <div class="p-4 bg-slate-950/60 border border-slate-800 rounded-xl">
                            <span class="block text-[10px] text-slate-500 font-bold uppercase">Stasiun Aktif</span>
                            <span class="text-sm font-bold text-slate-200">{{ $station->name }} ({{ $station->code }})</span>
                        </div>

                        <div class="p-4 bg-slate-950/60 border border-slate-800 rounded-xl space-y-2">
                            <span class="block text-[10px] text-slate-500 font-bold uppercase">Koordinat Geofence</span>
                            <div class="flex justify-between text-xs text-slate-300">
                                <span>Pusat:</span>
                                <span class="font-semibold">{{ $station->location?->latitude ?? '-' }}, {{ $station->location?->longitude ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-300">
                                <span>Radius Kerja:</span>
                                <span class="font-semibold">{{ $station->location?->radius_meter ?? '-' }} Meter</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-slate-900/70 border border-slate-800 text-xs font-bold text-slate-300 hover:text-rose-300 hover:border-rose-500/40 hover:bg-rose-950/20 transition-all">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span>Keluar / Log Out</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Map & Verify Form Block -->
            <div class="w-full md:w-7/12 space-y-4">
                @if(request()->boolean('expired'))
                    <div class="p-4 bg-rose-950/40 border border-rose-500/30 text-rose-200 rounded-xl text-xs animate__animated animate__fadeIn">
                        <div class="flex items-start gap-3">
                            <i class="fa-solid fa-hourglass-end text-rose-400 text-base mt-0.5"></i>
                            <div>
                                <p class="font-extrabold text-rose-300">Waktu Verifikasi Telah Habis</p>
                                <p class="mt-1 leading-relaxed">
                                    Sesi operasional Anda telah mencapai batas waktu toleransi. Silakan lakukan verifikasi lokasi sekarang untuk melanjutkan, atau keluar jika sudah tidak berada di area stasiun.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="p-4 bg-blue-950/40 border border-blue-500/30 text-blue-200 rounded-xl text-xs animate__animated animate__fadeIn">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-circle-info text-blue-400 text-base mt-0.5"></i>
                        <div>
                            <p class="font-extrabold text-blue-300">Verifikasi Lokasi Dibutuhkan</p>
                            <p class="mt-1 leading-relaxed">
                                Untuk melanjutkan operasional, aktifkan izin GPS lalu lakukan verifikasi lokasi. Jika lokasi tidak dapat diverifikasi, sesi akan berakhir otomatis dalam
                                <span class="font-bold">{{ $graceMinutes }} menit</span>.
                            </p>
                        </div>
                    </div>
                </div>

                @if (session('error'))
                    <div class="p-4 bg-rose-950/50 border border-rose-500/30 text-rose-300 rounded-xl flex items-center gap-3 text-xs animate__animated animate__fadeIn">
                        <i class="fa-solid fa-circle-xmark text-rose-400 text-lg"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <div class="bg-slate-950/40 p-4 rounded-2xl border border-slate-800 space-y-3">
                    <div class="flex justify-between items-center">
                        <h3 class="text-xs font-bold text-slate-300">PETA GEOFENCE OPERASIONAL</h3>
                        <button type="button" onclick="detectGPSLocation()" class="text-xs text-blue-400 hover:text-blue-300 font-semibold">
                            <i class="fa-solid fa-location-crosshairs mr-1"></i>Deteksi Lokasi GPS
                        </button>
                    </div>

                    <div id="verify-map" class="h-60 rounded-xl border border-slate-800 bg-slate-950 overflow-hidden relative z-20"></div>
                </div>

                <form action="/geofence/verify" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" id="geo-lat" name="latitude">
                    <input type="hidden" id="geo-lng" name="longitude">

                    <div id="gps-status" class="text-center text-xs py-3 px-4 rounded-xl bg-slate-950 border border-slate-800 text-slate-400">
                        GPS belum dideteksi. Klik tombol "Deteksi Lokasi GPS" terlebih dahulu.
                    </div>

                    <button type="submit" id="btn-submit-verify" disabled class="w-full py-2.5 bg-slate-800 cursor-not-allowed text-slate-400 font-bold rounded-xl text-sm transition-all flex items-center justify-center gap-2">
                        Verifikasi Kehadiran <i class="fa-solid fa-circle-check"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const stationLat = @json((float) ($station->location?->latitude ?? 0));
        const stationLng = @json((float) ($station->location?->longitude ?? 0));
        const stationRadius = @json((int) ($station->location?->radius_meter ?? 500));
        
        let map;
        let stationCircle;
        let userMarker;

        // Initialize Map centered at station coords
        document.addEventListener('DOMContentLoaded', function() {
            map = L.map('verify-map').setView([stationLat, stationLng], 15);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Add Station Marker
            L.marker([stationLat, stationLng], {
                icon: L.divIcon({
                    html: '<i class="fa-solid fa-train-subway text-2xl text-blue-500"></i>',
                    iconSize: [20, 20],
                    className: 'station-map-icon'
                })
            }).addTo(map).bindPopup('Pusat Stasiun Kerja').openPopup();

            // Add Station Radius Circle
            stationCircle = L.circle([stationLat, stationLng], {
                radius: stationRadius,
                color: '#3b82f6',
                fillColor: '#3b82f6',
                fillOpacity: 0.1
            }).addTo(map);
        });

        function detectGPSLocation() {
            const gpsStatus = document.getElementById('gps-status');
            const submitBtn = document.getElementById('btn-submit-verify');
            
            gpsStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-blue-400 mr-2"></i>Mendapatkan koordinat GPS aktif...';

            if (!navigator.geolocation) {
                gpsStatus.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2"></i>Browser Anda tidak mendukung Geolocation.';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const userLat = position.coords.latitude;
                    const userLng = position.coords.longitude;

                    document.getElementById('geo-lat').value = userLat;
                    document.getElementById('geo-lng').value = userLng;

                    gpsStatus.className = 'text-center text-xs py-3 px-4 rounded-xl bg-slate-950 border border-emerald-500/30 text-emerald-400';
                    gpsStatus.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-400 mr-2"></i>GPS Terdeteksi: ${userLat.toFixed(6)}, ${userLng.toFixed(6)}`;

                    // Mark User Location on Map
                    if (userMarker) {
                        userMarker.setLatLng([userLat, userLng]);
                    } else {
                        userMarker = L.marker([userLat, userLng], {
                            icon: L.divIcon({
                                html: '<i class="fa-solid fa-person-circle-check text-2xl text-emerald-500 animate-pulse"></i>',
                                iconSize: [20, 20],
                                className: 'user-map-icon'
                            })
                        }).addTo(map).bindPopup('Posisi Perangkat Anda').openPopup();
                    }

                    // Pan to show both user and station
                    const bounds = L.latLngBounds([
                        [stationLat, stationLng],
                        [userLat, userLng]
                    ]);
                    map.fitBounds(bounds, { padding: [50, 50] });

                    // Enable Submit button
                    submitBtn.disabled = false;
                    submitBtn.className = 'w-full py-2.5 bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-bold rounded-xl text-sm shadow-lg shadow-emerald-500/20 transition-all flex items-center justify-center gap-2 cursor-pointer';
                },
                function(error) {
                    gpsStatus.className = 'text-center text-xs py-3 px-4 rounded-xl bg-slate-950 border border-rose-500/30 text-rose-400';
                    gpsStatus.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-rose-500 mr-2"></i>Gagal membaca GPS: ${error.message}`;
                }
            );
        }
    </script>
</body>
</html>
