<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Privacy Policy - Maruka Announcer</title>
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
                <p class="text-xs uppercase tracking-[0.35em] text-blue-400 font-bold mb-2">Privacy Policy / Kebijakan Privasi</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-white">How we handle your data</h1>
                <p class="mt-3 text-sm text-slate-400 max-w-3xl">This page explains what data Maruka Announcer collects, how it is used, and your choices. Halaman ini menjelaskan data apa saja yang dikumpulkan, cara penggunaannya, dan pilihan yang Anda miliki.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- English Version -->
                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-6 space-y-6">
                    <div class="flex items-center gap-2 text-blue-400 font-bold text-sm border-b border-slate-800 pb-2">
                        <i class="fa-solid fa-language"></i> English Policy Details
                    </div>
                    
                    <div class="space-y-4 text-xs text-slate-350 leading-relaxed">
                        <div>
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-user-shield text-blue-400"></i> 1. Google User Data & OAuth Scopes
                            </h3>
                            <p class="mb-1.5"><strong>Data Accessed:</strong> When you authorize via Google OAuth, we access your basic profile information: email address, full name, profile picture (avatar URL), and unique Google identifier.</p>
                            <p class="mb-1.5"><strong>Usage Purpose:</strong> We use this profile data solely to create and verify your operator account, personalize your station profile, and establish secure sessions.</p>
                            <p><strong>Storage & Deletion:</strong> Profile data is stored in our secure local database. You can request complete deletion of your Google profile data by contacting your station owner or system administrator. Once requested, your personal data will be completely purged from our database within 14 business days.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-brands fa-youtube text-red-500"></i> 2. YouTube API Services
                            </h3>
                            <p class="mb-1.5"><strong>YouTube Integration:</strong> Maruka Announcer uses YouTube API Services to enable playlist synchronization. By using this integration, you agree to be bound by the <a href="https://www.youtube.com/t/terms" target="_blank" class="text-blue-400 hover:underline">YouTube Terms of Service</a> and the <a href="http://www.google.com/policies/privacy" target="_blank" class="text-blue-400 hover:underline">Google Privacy Policy</a>.</p>
                            <p class="mb-1.5"><strong>Data Access & Sync:</strong> We fetch playlist metadata (playlist titles, track titles, artist/creator names, track durations, and cover art/video thumbnails) from your selected YouTube playlists to import them as local station announcer playlists.</p>
                            <p class="mb-1.5"><strong>Sharing & Disclosure:</strong> We do NOT share, transfer, or sell your YouTube playlist metadata or OAuth tokens to any third parties, advertisers, or external services. All synced data stays within your station's secure database scope.</p>
                            <p><strong>Revocation:</strong> You can revoke Maruka Announcer's access to your Google and YouTube account data at any time via the <a href="https://myaccount.google.com/permissions" target="_blank" class="text-blue-400 hover:underline">Google Security Settings</a> page. Revoking access will prevent further synchronizations.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-crosshairs text-blue-400"></i> 3. Geolocation Data (GPS)
                            </h3>
                            <p class="mb-1.5"><strong>Station Access Geofencing:</strong> For "Guest Officer" accounts, the application uses your device's GPS coordinates to verify that you are physically present at the designated railway station before allowing announcer queue or playback controls.</p>
                            <p><strong>Storage & Privacy:</strong> GPS coordinates are processed on your local device and transmitted over HTTPS to our server solely for real-time distance verification. We do NOT store, log, or track your physical coordinates persistently on our servers.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-cookie-bite text-blue-400"></i> 4. Cookies & Local Storage
                            </h3>
                            <p>We use temporary cookies and local storage tokens to preserve session states, local audio volume sliders, safe mode sequences, and geofence countdown tolerances. These are essential for core application operations.</p>
                        </div>
                    </div>
                </section>

                <!-- Indonesian Version -->
                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-6 space-y-6">
                    <div class="flex items-center gap-2 text-cyan-400 font-bold text-sm border-b border-slate-800 pb-2">
                        <i class="fa-solid fa-language"></i> Detail Kebijakan Bahasa Indonesia
                    </div>
                    
                    <div class="space-y-4 text-xs text-slate-350 leading-relaxed">
                        <div>
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-user-shield text-cyan-400"></i> 1. Data Pengguna Google & Cakupan OAuth
                            </h3>
                            <p class="mb-1.5"><strong>Data yang Diakses:</strong> Saat Anda memberikan otorisasi melalui Google OAuth, kami mengakses informasi profil dasar Anda: alamat email, nama lengkap, foto profil (URL avatar), dan pengenal Google unik Anda.</p>
                            <p class="mb-1.5"><strong>Tujuan Penggunaan:</strong> Kami menggunakan data profil ini semata-mata untuk membuat dan memverifikasi akun operator Anda, mempersonalisasi profil stasiun Anda, dan membuat sesi masuk yang aman.</p>
                            <p><strong>Penyimpanan & Penghapusan:</strong> Data profil disimpan dalam basis data lokal kami yang aman. Anda dapat meminta penghapusan lengkap data profil Google Anda dengan menghubungi pemilik stasiun (owner) atau administrator sistem. Setelah diminta, data pribadi Anda akan dihapus sepenuhnya dari basis data kami dalam waktu 14 hari kerja.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-brands fa-youtube text-red-500"></i> 2. Layanan API YouTube
                            </h3>
                            <p class="mb-1.5"><strong>Integrasi YouTube:</strong> Maruka Announcer menggunakan Layanan API YouTube untuk mengaktifkan sinkronisasi daftar putar. Dengan menggunakan integrasi ini, Anda setuju untuk terikat oleh <a href="https://www.youtube.com/t/terms" target="_blank" class="text-cyan-400 hover:underline">Ketentuan Layanan YouTube</a> dan <a href="http://www.google.com/policies/privacy" target="_blank" class="text-cyan-400 hover:underline">Kebijakan Privasi Google</a>.</p>
                            <p class="mb-1.5"><strong>Akses & Sinkronisasi Data:</strong> Kami mengambil metadata daftar putar (judul daftar putar, judul lagu, nama artis/pembuat, durasi lagu, dan cover art/thumbnail video) dari daftar putar YouTube pilihan Anda untuk diimpor sebagai daftar putar penyiar stasiun lokal.</p>
                            <p class="mb-1.5"><strong>Berbagi & Pengungkapan:</strong> Kami TIDAK membagikan, mentransfer, atau menjual metadata daftar putar YouTube atau token OAuth Anda kepada pihak ketiga, pengiklan, atau layanan eksternal mana pun. Semua data yang disinkronkan tetap berada di dalam lingkup basis data aman stasiun Anda.</p>
                            <p><strong>Pencabutan Akses:</strong> Anda dapat mencabut akses Maruka Announcer ke data akun Google dan YouTube Anda kapan saja melalui halaman <a href="https://myaccount.google.com/permissions" target="_blank" class="text-cyan-400 hover:underline">Pengaturan Keamanan Google</a>. Pencabutan akses ini akan menghentikan proses sinkronisasi selanjutnya.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-crosshairs text-cyan-400"></i> 3. Data Geolokasi (GPS)
                            </h3>
                            <p class="mb-1.5"><strong>Geofence Akses Stasiun:</strong> Untuk akun "Guest Officer" (Petugas Tamu), aplikasi menggunakan koordinat GPS perangkat Anda untuk memverifikasi bahwa Anda hadir secara fisik di stasiun kereta api yang ditentukan sebelum mengizinkan antrean penyiar atau kontrol pemutaran.</p>
                            <p><strong>Penyimpanan & Privasi:</strong> Koordinat GPS diproses di perangkat lokal Anda dan dikirimkan melalui HTTPS ke server kami semata-mata untuk verifikasi jarak waktu nyata. Kami TIDAK menyimpan, mencatat, atau melacak koordinat fisik Anda secara terus-menerus di server kami.</p>
                        </div>

                        <div class="border-t border-slate-900 pt-4">
                            <h3 class="text-sm font-bold text-white mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-cookie-bite text-cyan-400"></i> 4. Cookie & Penyimpanan Lokal
                            </h3>
                            <p>Kami menggunakan cookie sementara dan token penyimpanan lokal untuk menjaga status sesi, slider volume audio lokal, urutan mode aman, dan toleransi hitung mundur geofence. Hal ini penting untuk operasi inti aplikasi.</p>
                        </div>
                    </div>
                </section>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-between items-start sm:items-center text-xs text-slate-500 border-t border-slate-900 pt-4">
                <p>Last updated: {{ now()->format('d M Y') }}</p>
                <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold transition">
                    <i class="fa-solid fa-house"></i> Back to Home
                </a>
            </div>
        </div>
    </main>
</body>
</html>