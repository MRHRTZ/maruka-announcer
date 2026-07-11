<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 Service Unavailable - Maruka Announcer</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Outfit', sans-serif; background: radial-gradient(circle at top, #111827, #020617 65%); }
        .glass-panel { background: rgba(15, 23, 42, 0.72); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px); border: 1px solid rgba(255,255,255,0.08); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center px-4">
    <div class="glass-panel w-full max-w-lg rounded-3xl p-8 text-center shadow-2xl">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-cyan-500/10 border border-cyan-500/30 text-cyan-400 flex items-center justify-center mb-5">
            <i class="fa-solid fa-screwdriver-wrench text-2xl"></i>
        </div>
        <p class="text-xs uppercase tracking-[0.35em] text-cyan-400 font-bold mb-2">503 Service Unavailable</p>
        <h1 class="text-3xl font-extrabold text-white">We’ll be back soon</h1>
        <p class="mt-3 text-sm text-slate-400 leading-relaxed">The service is temporarily unavailable. Layanan sedang tidak tersedia sementara.</p>
        <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('welcome') }}" class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold transition">
                <i class="fa-solid fa-house"></i> Back to Home
            </a>
        </div>
    </div>
</body>
</html>