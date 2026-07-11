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
                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center gap-2 text-emerald-400 font-bold text-sm">
                        <i class="fa-solid fa-language"></i> English
                    </div>
                    <div class="space-y-3 text-sm text-slate-300 leading-relaxed">
                        <p>You may use the platform only for lawful station operations and within your assigned role and station permissions.</p>
                        <p>You are responsible for maintaining the confidentiality of your account and for all actions performed under your login.</p>
                        <p>Geolocation or station verification may be required for certain roles. Bypassing access controls, tampering with the system, or abusing network/API access is prohibited.</p>
                        <p>We may suspend or terminate access for abuse, security violations, unpaid licensing, or operational risk.</p>
                    </div>
                </section>

                <section class="bg-slate-950/60 border border-slate-800 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center gap-2 text-cyan-400 font-bold text-sm">
                        <i class="fa-solid fa-language"></i> Bahasa Indonesia
                    </div>
                    <div class="space-y-3 text-sm text-slate-300 leading-relaxed">
                        <p>Anda hanya boleh menggunakan platform ini untuk operasional stasiun yang sah dan sesuai peran serta izin stasiun yang diberikan.</p>
                        <p>Anda bertanggung jawab menjaga kerahasiaan akun serta seluruh tindakan yang dilakukan melalui akun Anda.</p>
                        <p>Untuk peran tertentu, verifikasi lokasi atau stasiun dapat diperlukan. Upaya melewati kontrol akses, memanipulasi sistem, atau menyalahgunakan akses jaringan/API dilarang.</p>
                        <p>Kami dapat menangguhkan atau menghentikan akses karena penyalahgunaan, pelanggaran keamanan, lisensi belum dibayar, atau risiko operasional.</p>
                    </div>
                </section>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-between items-start sm:items-center text-xs text-slate-500">
                <p>Last updated: {{ now()->format('d M Y') }}</p>
                <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition">
                    <i class="fa-solid fa-house"></i> Back to Home
                </a>
            </div>
        </div>
    </main>
</body>
</html>