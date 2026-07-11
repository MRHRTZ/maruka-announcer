<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Mock Login - Maruka Announcer</title>
    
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
    <div class="absolute w-[400px] h-[400px] bg-blue-600/10 rounded-full blur-3xl top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>

    <div class="w-full max-w-md glass-panel rounded-3xl p-8 shadow-2xl relative z-10 space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex w-12 h-12 bg-white rounded-2xl items-center justify-center shadow-lg shadow-white/5 mb-2">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
            </div>
            <h1 class="text-xl font-extrabold text-slate-100 tracking-tight">Google Mock Sign-In</h1>
            <p class="text-xs text-slate-400">Mode Development: Masuk atau daftarkan akun Google tiruan.</p>
        </div>

        @if ($errors->any())
            <div class="p-3.5 bg-rose-950/40 border border-rose-900/60 rounded-2xl text-rose-400 text-xs font-semibold">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('google_login.mock') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                <input type="text" name="name" required placeholder="John Doe" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Alamat Email Google</label>
                <input type="email" name="email" required placeholder="johndoe@gmail.com" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Avatar URL (Opsional)</label>
                <input type="url" name="avatar_url" placeholder="https://example.com/photo.jpg" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
            </div>

            <button type="submit" class="w-full py-3 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white rounded-xl text-xs font-bold transition-all shadow-lg shadow-blue-500/20 flex items-center justify-center gap-2">
                <i class="fa-solid fa-right-to-bracket"></i>
                Sign In with Google Mock
            </button>
        </form>

        <div class="text-center pt-2">
            <a href="{{ route('welcome') }}" class="text-[11px] font-bold text-slate-400 hover:text-slate-300">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Welcome
            </a>
        </div>
    </div>
    
</body>
</html>
