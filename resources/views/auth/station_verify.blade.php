<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifikasi Stasiun - Maruka Announcer</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: radial-gradient(circle at top, #0f172a, #090d16, #020617);
        }
        .glass-panel {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-center items-center px-4 relative">
    
    <!-- Background glows -->
    <div class="absolute w-[500px] h-[500px] bg-cyan-600/10 rounded-full blur-3xl top-1/3 left-1/2 -translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>

    <div class="w-full max-w-lg glass-panel rounded-3xl p-8 shadow-2xl relative z-10 space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex w-12 h-12 bg-gradient-to-tr from-cyan-600 to-blue-500 rounded-2xl items-center justify-center shadow-lg shadow-cyan-500/20 mb-2">
                <i class="fa-solid fa-map-pin text-white text-xl"></i>
            </div>
            <h1 class="text-xl font-extrabold text-slate-100 tracking-tight">Verifikasi Lokasi Stasiun</h1>
            <p class="text-xs text-slate-400">Hubungkan akun Google Anda dengan stasiun operasional menggunakan koordinat GPS saat ini.</p>
        </div>

        <!-- Alert messages -->
        <div id="alert-container" class="hidden p-3.5 rounded-2xl text-xs font-semibold"></div>

        @if (session('error'))
            <div class="p-3.5 bg-rose-950/40 border border-rose-900/60 rounded-2xl text-rose-400 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-slate-950/50 border border-slate-850 rounded-2xl p-5 space-y-4">
            <div class="space-y-1">
                <h3 class="text-xs font-bold text-slate-200">Bagaimana cara verifikasi?</h3>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    Sistem akan mendeteksi koordinat latitude dan longitude Anda. Jika Anda berada dalam jangkauan radius (geofence) stasiun kereta api yang terdaftar, akun Anda akan otomatis terhubung ke stasiun tersebut.
                </p>
            </div>

            <!-- GPS Inputs -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Latitude</label>
                    <input type="text" id="gps-lat" readonly placeholder="Menunggu deteksi..." class="w-full bg-slate-900 border border-slate-800 rounded-xl py-2 px-3 text-xs text-slate-350 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Longitude</label>
                    <input type="text" id="gps-lng" readonly placeholder="Menunggu deteksi..." class="w-full bg-slate-900 border border-slate-800 rounded-xl py-2 px-3 text-xs text-slate-350 outline-none">
                </div>
            </div>

            <button type="button" id="btn-detect" onclick="detectLocation()" class="w-full py-2.5 bg-slate-800 hover:bg-slate-750 border border-slate-700 text-slate-200 font-bold rounded-xl text-xs transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-location-crosshairs text-cyan-400"></i> Deteksi Koordinat GPS
            </button>
        </div>

        <form id="verify-form" action="{{ route('station.verify') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="latitude" id="form-lat">
            <input type="hidden" name="longitude" id="form-lng">

            <button type="submit" id="btn-submit" disabled class="w-full py-3 bg-slate-800 cursor-not-allowed text-slate-500 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-shield-check"></i> Hubungkan ke Stasiun
            </button>
        </form>

        <div class="flex justify-between items-center pt-2 border-t border-slate-850">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-[11px] font-bold text-rose-400 hover:text-rose-300">
                    <i class="fa-solid fa-right-from-bracket mr-1"></i> Keluar Akun
                </button>
            </form>
            <span class="text-[10px] text-slate-500">Maruka Security</span>
        </div>
    </div>

    <script>
        function showAlert(message, type = 'error') {
            const container = document.getElementById('alert-container');
            container.className = 'p-3.5 rounded-2xl text-xs font-semibold animate__animated animate__fadeIn ';
            if (type === 'error') {
                container.classList.add('bg-rose-950/40', 'border', 'border-rose-900/60', 'text-rose-400');
            } else if (type === 'success') {
                container.classList.add('bg-emerald-950/40', 'border', 'border-emerald-900/60', 'text-emerald-400');
            } else {
                container.classList.add('bg-blue-950/40', 'border', 'border-blue-900/60', 'text-blue-400');
            }
            container.innerText = message;
            container.classList.remove('hidden');
        }

        function detectLocation() {
            const btnDetect = document.getElementById('btn-detect');
            const btnSubmit = document.getElementById('btn-submit');
            
            btnDetect.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Membaca GPS...';
            btnDetect.disabled = true;

            if (!navigator.geolocation) {
                showAlert('Browser Anda tidak mendukung layanan geolokasi GPS.');
                btnDetect.innerHTML = '<i class="fa-solid fa-location-crosshairs text-cyan-400"></i> Deteksi Koordinat GPS';
                btnDetect.disabled = false;
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    document.getElementById('gps-lat').value = lat.toFixed(6);
                    document.getElementById('gps-lng').value = lng.toFixed(6);
                    document.getElementById('form-lat').value = lat;
                    document.getElementById('form-lng').value = lng;

                    showAlert('Koordinat GPS berhasil dideteksi. Klik "Hubungkan ke Stasiun" di bawah ini.', 'success');
                    
                    btnDetect.innerHTML = '<i class="fa-solid fa-check text-emerald-400"></i> GPS Terbaca';
                    btnDetect.disabled = false;

                    btnSubmit.disabled = false;
                    btnSubmit.className = 'w-full py-3 bg-gradient-to-r from-cyan-600 to-blue-500 hover:from-cyan-500 hover:to-blue-400 text-white rounded-xl text-xs font-bold transition-all shadow-lg shadow-cyan-500/20 flex items-center justify-center gap-2';
                },
                function (error) {
                    let errMsg = 'Gagal mengakses GPS Anda.';
                    switch (error.code) {
                        case error.PERMISSION_DENIED:
                            errMsg = 'Izin GPS ditolak oleh pengguna/browser. Harap aktifkan izin lokasi.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errMsg = 'Informasi lokasi tidak tersedia pada perangkat Anda.';
                            break;
                        case error.TIMEOUT:
                            errMsg = 'Waktu permintaan membaca GPS telah habis.';
                            break;
                    }
                    showAlert(errMsg);
                    btnDetect.innerHTML = '<i class="fa-solid fa-location-crosshairs text-cyan-400"></i> Deteksi Koordinat GPS';
                    btnDetect.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    </script>
    
</body>
</html>
