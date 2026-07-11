<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Terms of Service - Maruka Announcer</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Outfit', sans-serif; background: radial-gradient(circle at top, #0f172a, #090d16, #020617); }
        .glass-panel { background: rgba(15, 23, 42, 0.68); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.08); }
    </style>
</head>
<body class="min-h-screen">
    <header class="max-w-6xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between">
        <a href="{{ route('welcome') }}" class="inline-flex items-center gap-3 text-slate-200 hover:text-white transition">
            <img src="{{ asset('images/icon.png') }}" class="w-10 h-10 rounded-xl border border-slate-800" alt="Maruka Icon">
            <div>
                <div class="font-extrabold tracking-wider">MARUKA</div>
                <div class="text-[10px] text-slate-500 uppercase tracking-[0.3em]">Announcer</div>
            </div>
        </a>
        <a href="{{ route('welcome') }}" class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs font-bold text-slate-300 hover:text-white hover:border-slate-700 transition">
            <i class="fa-solid fa-house mr-2"></i>Back to Home
        </a>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 pb-10">
        <div class="glass-panel rounded-3xl p-6 sm:p-8 shadow-2xl">
            <div class="mb-8">
                <p class="text-xs uppercase tracking-[0.35em] text-emerald-400 font-bold mb-2">Terms of Service / Syarat & Ketentuan</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-white">Rules for using Maruka Announcer</h1>
                <p class="mt-3 text-sm text-slate-400 max-w-3xl">By using this platform, you agree to follow these terms. Dengan menggunakan platform ini, Anda setuju untuk mengikuti ketentuan berikut.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- English Version -->
                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-6 space-y-6">
                    <div class="flex items-center gap-2 text-emerald-400 font-bold text-sm border-b border-slate-800 pb-2">
                        <i class="fa-solid fa-language"></i> English Terms Details
                    </div>
                    
                    <div class="space-y-4 text-xs text-slate-350 leading-relaxed">
                        <div>
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-user-gear text-emerald-400"></i> 1. Authorized Operational Use
                            </h3>
                            <p class="mb-1.5">You may use this platform only for lawful railway station announcer and background music operations, in compliance with all local laws and within your assigned operator permissions.</p>
                            <p>You are solely responsible for all audio broadcasts, announcements, and commands sent under your operator account. Sharing account credentials outside of authorized personnel is strictly prohibited.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-brands fa-youtube text-red-500"></i> 2. YouTube API Services Compliance
                            </h3>
                            <p class="mb-1.5">By utilizing the YouTube Playlist Sync feature to import track listings, you explicitly agree to be bound by the <a href="https://www.youtube.com/t/terms" target="_blank" class="text-emerald-400 hover:underline">YouTube Terms of Service</a>.</p>
                            <p>If you do not agree to the YouTube Terms of Service, you must immediately disconnect your Google Account and refrain from using the playlist sync features.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-ban text-emerald-400"></i> 3. Ban on Geolocation Spoofing
                            </h3>
                            <p class="mb-1.5">For roles requiring geofence validation (e.g., Guest Officers), coordinates must be retrieved directly from the operating device's GPS hardware.</p>
                            <p>Any attempt to mock, spoof, alter, or block coordinates, or manipulate geofence request payloads to gain unauthorized remote control of station announcers is a material security breach and will result in immediate, permanent account suspension.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-file-invoice text-emerald-400"></i> 4. Licensing and Subscription Terminations
                            </h3>
                            <p>Owner and Administrator accounts are responsible for maintaining active station operational licenses. We reserve the right to suspend platform interfaces, block API access, or terminate station operations if subscription invoices remain unpaid or if security concerns arise.</p>
                        </div>
                    </div>
                </section>

                <!-- Indonesian Version -->
                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-6 space-y-6">
                    <div class="flex items-center gap-2 text-cyan-400 font-bold text-sm border-b border-slate-800 pb-2">
                        <i class="fa-solid fa-language"></i> Syarat & Ketentuan Bahasa Indonesia
                    </div>
                    
                    <div class="space-y-4 text-xs text-slate-350 leading-relaxed">
                        <div>
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-user-gear text-cyan-400"></i> 1. Penggunaan Operasional yang Sah
                            </h3>
                            <p class="mb-1.5">Anda hanya dapat menggunakan platform ini untuk operasional pengumuman stasiun dan musik latar yang sah, sesuai dengan hukum setempat dan dalam lingkup izin operator yang diberikan.</p>
                            <p>Anda bertanggung jawab penuh atas semua siaran audio, pengumuman, dan perintah yang dikirimkan di bawah akun operator Anda. Berbagi kredensial akun di luar personel yang berwenang sangat dilarang.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-brands fa-youtube text-red-500"></i> 2. Kepatuhan Layanan API YouTube
                            </h3>
                            <p class="mb-1.5">Dengan menggunakan fitur Sinkronisasi Daftar Putar (Playlist Sync) YouTube untuk mengimpor daftar lagu, Anda secara eksplisit setuju untuk terikat oleh <a href="https://www.youtube.com/t/terms" target="_blank" class="text-cyan-400 hover:underline">Ketentuan Layanan YouTube</a>.</p>
                            <p>Jika Anda tidak menyetujui Ketentuan Layanan YouTube, Anda harus segera memutuskan hubungan Akun Google Anda dan tidak menggunakan fitur sinkronisasi daftar putar.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-ban text-cyan-400"></i> 3. Larangan Manipulasi Geolokasi (GPS Spoofing)
                            </h3>
                            <p class="mb-1.5">Untuk peran yang memerlukan validasi geofence (misalnya, Petugas Tamu), koordinat GPS stasiun harus diambil langsung dari perangkat keras GPS fisik.</p>
                            <p>Setiap upaya untuk memalsukan, memanipulasi, mengubah, atau memblokir koordinat lokasi stasiun, atau memanipulasi payload permintaan geofence untuk mendapatkan kendali jarak jauh atas pengeras suara stasiun dianggap sebagai pelanggaran keamanan serius dan akan berakibat pada penangguhan akun secara permanen seketika.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-file-invoice text-cyan-400"></i> 4. Lisensi dan Penghentian Layanan
                            </h3>
                            <p>Akun Owner dan Administrator bertanggung jawab untuk menjaga lisensi operasional stasiun tetap aktif. Kami berhak menangguhkan antarmuka platform, memblokir akses API, atau menghentikan operasional stasiun jika tagihan lisensi tidak dibayar atau jika terjadi masalah keamanan.</p>
                        </div>
                    </div>
                </section>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-between items-start sm:items-center text-xs text-slate-500 border-t border-slate-900 pt-4">
                <p>Last updated: {{ now()->format('d M Y') }}</p>
                <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition border border-emerald-500/10">
                    <i class="fa-solid fa-house"></i> Back to Home
                </a>
            </div>
        </div>
    </main>
</body>
</html>