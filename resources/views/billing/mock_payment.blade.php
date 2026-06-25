<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100 dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sandbox Payment Simulator - Maruka Announcer</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
        .glow-amber {
            box-shadow: 0 0 30px rgba(245, 158, 11, 0.2);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 md:p-8 antialiased">

    <div class="w-full max-w-md glass-panel glow-amber rounded-3xl overflow-hidden shadow-2xl p-6 md:p-8 relative z-10 animate__animated animate__fadeIn">
        <div class="absolute -right-16 -top-16 w-32 h-32 bg-amber-600/10 rounded-full blur-3xl"></div>

        <div class="text-center space-y-4">
            <div class="w-16 h-16 rounded-full bg-amber-500/10 border border-amber-500/30 flex items-center justify-center text-amber-400 mx-auto mb-4 animate-pulse">
                <i class="fa-solid fa-flask text-2xl"></i>
            </div>

            <h1 class="text-xl font-extrabold text-slate-100 tracking-tight">Simulasi Pembayaran Xendit</h1>
            <p class="text-xs text-amber-400 font-semibold uppercase tracking-widest">DEVELOPER SANDBOX ENVIRONMENT</p>

            <div class="bg-slate-950/60 border border-slate-800 rounded-2xl p-4 text-left space-y-3 mt-6">
                <div class="flex justify-between text-xs border-b border-slate-800 pb-2">
                    <span class="text-slate-500 font-semibold uppercase">No. Tagihan:</span>
                    <span class="font-mono text-slate-200 font-bold">{{ $invoice->invoice_number }}</span>
                </div>
                <div class="flex justify-between text-xs border-b border-slate-800 pb-2">
                    <span class="text-slate-500 font-semibold uppercase">Stasiun:</span>
                    <span class="text-slate-200 font-bold">{{ $invoice->station->name }}</span>
                </div>
                <div class="flex justify-between text-xs border-b border-slate-800 pb-2">
                    <span class="text-slate-500 font-semibold uppercase">Paket Plan:</span>
                    <span class="px-2 py-0.5 bg-slate-800 rounded font-semibold text-slate-200 text-[10px] font-bold">{{ $invoice->plan }}</span>
                </div>
                <div class="flex justify-between text-sm pt-1">
                    <span class="text-slate-400 font-extrabold">TOTAL BAYAR:</span>
                    <span class="text-emerald-400 font-black">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="pt-6">
                <form action="/billing/mock-payment/{{ $invoice->invoice_number }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-bold rounded-xl text-sm shadow-lg shadow-emerald-500/20 transition-all flex items-center justify-center gap-2">
                        Simulasikan Pembayaran Lunas <i class="fa-solid fa-circle-check"></i>
                    </button>
                </form>
                
                <a href="{{ route('billing.index') }}" class="inline-block mt-4 text-xs text-slate-400 hover:text-slate-200 transition-all">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Batal & Kembali
                </a>
            </div>
        </div>
    </div>

</body>
</html>
