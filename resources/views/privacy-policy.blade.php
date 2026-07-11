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
                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center gap-2 text-blue-400 font-bold text-sm">
                        <i class="fa-solid fa-language"></i> English
                    </div>
                    <div class="space-y-3 text-sm text-slate-300 leading-relaxed">
                        <p>We collect account details, station assignment, usage logs, device/browser data, and geolocation only when required for operational access control.</p>
                        <p>We use this information to authenticate users, verify station access, operate playlists and queue features, improve system reliability, and comply with operational/security requirements.</p>
                        <p>We do not sell personal data. We may share data with service providers only when needed for core functionality such as authentication, email delivery, or cloud infrastructure.</p>
                        <p>You may request account review or deletion through the station owner or system administrator, subject to legal and operational retention requirements.</p>
                    </div>
                </section>

                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center gap-2 text-cyan-400 font-bold text-sm">
                        <i class="fa-solid fa-language"></i> Bahasa Indonesia
                    </div>
                    <div class="space-y-3 text-sm text-slate-300 leading-relaxed">
                        <p>Kami mengumpulkan detail akun, penempatan stasiun, log penggunaan, data perangkat/browser, dan lokasi GPS hanya jika diperlukan untuk kontrol akses operasional.</p>
                        <p>Informasi ini digunakan untuk otentikasi pengguna, verifikasi akses stasiun, menjalankan fitur playlist dan queue, meningkatkan keandalan sistem, serta memenuhi kebutuhan operasional/keamanan.</p>
                        <p>Kami tidak menjual data pribadi. Kami hanya membagikan data kepada penyedia layanan jika diperlukan untuk fungsi inti seperti autentikasi, pengiriman email, atau infrastruktur cloud.</p>
                        <p>Anda dapat meminta peninjauan atau penghapusan akun melalui owner stasiun atau administrator sistem, dengan tetap memperhatikan kewajiban penyimpanan data secara legal dan operasional.</p>
                    </div>
                </section>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-between items-start sm:items-center text-xs text-slate-500">
                <p>Last updated: {{ now()->format('d M Y') }}</p>
                <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold transition">
                    <i class="fa-solid fa-house"></i> Back to Home
                </a>
            </div>
        </div>
    </main>
</body>
</html>