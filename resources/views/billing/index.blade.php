@extends('layout')

@section('content')
<div class="h-full overflow-y-auto p-4 md:p-8 space-y-6">

    @if (session('license_redirect_required'))
        <div id="license-redirect-modal" class="fixed inset-0 z-[80] flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/90 backdrop-blur-sm">
            <div class="glass-primary max-w-lg w-full rounded-3xl p-6 shadow-2xl border border-amber-500/30 my-auto">
                <div class="flex items-start gap-4 mb-6">
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-amber-500/10 border border-amber-500/30 text-amber-400 shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-xl font-extrabold text-white leading-tight">Lisensi Stasiun Tidak Aktif</h3>
                        <p class="text-sm text-slate-300 mt-2 leading-relaxed">
                            {{ session('license_redirect_message', 'Lisensi stasiun Anda nonaktif atau kedaluwarsa. Anda diarahkan ke halaman Billing.') }}
                        </p>
                    </div>
                </div>
                <button id="license-redirect-confirm" class="w-full px-4 py-3 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-sm font-bold transition shadow-lg shadow-amber-500/10">
                    Mengerti, lanjut ke Billing
                </button>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.getElementById('license-redirect-modal');
                const confirmBtn = document.getElementById('license-redirect-confirm');
                if (!modal || !confirmBtn) return;

                document.body.classList.add('overflow-hidden');

                confirmBtn.addEventListener('click', function () {
                    modal.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                });
            });
        </script>
    @endif

    <!-- Header & Info -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-100 tracking-tight">Manajemen Lisensi & Tagihan</h1>
            <p class="text-xs text-slate-400">Kelola paket langganan stasiun dan lacak status pembayaran tagihan Anda.</p>
        </div>
        
        <div class="flex items-center gap-3">
            <span class="text-xs font-semibold text-slate-400">Status Lisensi Stasiun:</span>
            @if ($station->license_status === 'ACTIVE')
                <span class="px-3 py-1 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-bold text-xs rounded-full flex items-center gap-1.5 animate-pulse">
                    <i class="fa-solid fa-circle text-[8px]"></i> AKTIF
                </span>
            @elseif ($station->license_status === 'EXPIRED')
                <span class="px-3 py-1 bg-rose-500/10 border border-rose-500/30 text-rose-400 font-bold text-xs rounded-full flex items-center gap-1.5">
                    <i class="fa-solid fa-triangle-exclamation"></i> KEDALUWARSA
                </span>
            @else
                <span class="px-3 py-1 bg-amber-500/10 border border-amber-500/30 text-amber-400 font-bold text-xs rounded-full flex items-center gap-1.5">
                    <i class="fa-solid fa-hourglass-half"></i> NON-AKTIF / PENDING
                </span>
            @endif
        </div>
    </div>

    <!-- License Expiry Banner -->
    @if ($activeSubscription)
        <div class="glass p-5 rounded-2xl flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400">
                    <i class="fa-solid fa-calendar-day text-lg"></i>
                </div>
                <div>
                    <span class="block text-[10px] text-slate-500 font-bold uppercase">Paket Aktif Saat Ini</span>
                    <span class="text-sm font-bold text-slate-200">
                        {{ $activeSubscription->plan === 'PERMANENT' ? 'Lisensi Permanen (Tanpa Batas)' : 'Paket Berlangganan ' . $activeSubscription->plan }}
                    </span>
                    <span class="block text-xs text-slate-400 mt-0.5">
                        Berlaku s.d: {{ $activeSubscription->expires_at ? \Carbon\Carbon::parse($activeSubscription->expires_at)->format('d F Y H:i') : 'Selamanya (Permanen)' }}
                    </span>
                </div>
            </div>
        </div>
    @endif

    <!-- Pricing Grid -->
    <div class="space-y-4">
        <h2 class="text-lg font-bold text-slate-200"><i class="fa-solid fa-tags text-blue-400 mr-2"></i>Pilihan Paket Langganan</h2>
        
        <form action="{{ route('billing.pay') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Bulanan -->
                <div class="glass p-5 rounded-2xl flex flex-col justify-between border hover:border-blue-500/30 transition-all">
                    <div>
                        <h3 class="font-extrabold text-slate-200">PAKET BULANAN</h3>
                        <span class="text-xs text-slate-400">Ideal untuk uji coba stasiun</span>
                        <div class="my-4">
                            <span class="text-2xl font-black text-blue-400">Rp 150.000</span>
                            <span class="text-xs text-slate-500">/ Bln</span>
                        </div>
                    </div>
                    <button type="submit" name="plan" value="MONTHLY" class="w-full py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition-all">
                        Pilih Bulanan
                    </button>
                </div>

                <!-- Triwulanan -->
                <div class="glass p-5 rounded-2xl flex flex-col justify-between border hover:border-blue-500/30 transition-all">
                    <div>
                        <h3 class="font-extrabold text-slate-200">PAKET 3 BULAN</h3>
                        <span class="text-xs text-slate-400">Lebih hemat & efisien</span>
                        <div class="my-4">
                            <span class="text-2xl font-black text-blue-400">Rp 400.000</span>
                            <span class="text-xs text-slate-500">/ 3 Bln</span>
                        </div>
                    </div>
                    <button type="submit" name="plan" value="QUARTERLY" class="w-full py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition-all">
                        Pilih 3 Bulan
                    </button>
                </div>

                <!-- Tahunan -->
                <div class="glass p-5 rounded-2xl flex flex-col justify-between border hover:border-blue-500/30 transition-all">
                    <div>
                        <h3 class="font-extrabold text-slate-200">PAKET TAHUNAN</h3>
                        <span class="text-xs text-slate-400">Solusi jangka panjang</span>
                        <div class="my-4">
                            <span class="text-2xl font-black text-blue-400">Rp 1.400.000</span>
                            <span class="text-xs text-slate-500">/ Thn</span>
                        </div>
                    </div>
                    <button type="submit" name="plan" value="YEARLY" class="w-full py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl text-xs transition-all">
                        Pilih Tahunan
                    </button>
                </div>

                <!-- Permanen -->
                <div class="glass p-5 rounded-2xl flex flex-col justify-between border hover:border-blue-500/30 transition-all">
                    <div>
                        <h3 class="font-extrabold text-slate-200">PAKET PERMANEN</h3>
                        <span class="text-xs text-slate-400">Milikilah selamanya</span>
                        <div class="my-4">
                            <span class="text-2xl font-black text-amber-400">Hubungi CS</span>
                            <span class="block text-[10px] text-slate-500 mt-1">Konfirmasi pembayaran via WhatsApp manual</span>
                        </div>
                    </div>
                    <button type="submit" name="plan" value="PERMANENT" class="w-full py-2 bg-amber-600 hover:bg-amber-500 text-white font-bold rounded-xl text-xs transition-all">
                        Ajukan Lisensi CS
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Manual Payment Bank Details Card -->
    <div class="glass p-5 rounded-2xl border border-blue-500/20 bg-slate-900/40">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/30 flex items-center justify-center text-blue-400 shrink-0">
                <i class="fa-solid fa-circle-info text-lg"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-200">Panduan Pembayaran Manual</h3>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                    Silakan lakukan transfer ke salah satu rekening di bawah ini. Setelah transfer, klik tombol <strong>Hubungi Owner (WA)</strong> di tabel Riwayat Transaksi untuk verifikasi pembayaran dan aktivasi stasiun.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4 text-xs">
                    <div class="bg-slate-950/40 border border-slate-800/80 p-3 rounded-xl">
                        <span class="text-slate-500 font-bold block text-[10px] uppercase">Bank Central Asia (BCA)</span>
                        <span class="text-sm font-mono font-bold text-white block mt-1">8720-394-811</span>
                        <span class="text-slate-400 block mt-0.5">a.n. Maruka Announcer Owner</span>
                    </div>
                    <div class="bg-slate-950/40 border border-slate-800/80 p-3 rounded-xl">
                        <span class="text-slate-500 font-bold block text-[10px] uppercase">Bank Mandiri</span>
                        <span class="text-sm font-mono font-bold text-white block mt-1">132-00-294811-0</span>
                        <span class="text-slate-400 block mt-0.5">a.n. Maruka Announcer Owner</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice / Payment History -->
    <div class="space-y-4">
        <h2 class="text-lg font-bold text-slate-200"><i class="fa-solid fa-file-invoice-dollar text-blue-400 mr-2"></i>Riwayat Transaksi</h2>

        <div class="glass rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-400 uppercase tracking-wider font-bold">
                            <th class="p-4">No. Tagihan</th>
                            <th class="p-4">Tanggal Buat</th>
                            <th class="p-4">Paket</th>
                            <th class="p-4">Nominal</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/50">
                        @forelse ($invoices as $invoice)
                            <tr class="hover:bg-slate-900/20 text-slate-300">
                                <td class="p-4 font-mono font-bold">{{ $invoice->invoice_number }}</td>
                                <td class="p-4">{{ \Carbon\Carbon::parse($invoice->created_at)->format('d M Y H:i') }}</td>
                                <td class="p-4">
                                    <span class="px-2 py-0.5 bg-slate-800 rounded font-semibold text-slate-200 text-[10px]">
                                        {{ $invoice->plan }}
                                    </span>
                                </td>
                                <td class="p-4 font-bold text-slate-200">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                                <td class="p-4">
                                    @if ($invoice->status === 'PAID')
                                        <span class="px-2.5 py-1 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-lg font-semibold text-[10px]">
                                            <i class="fa-solid fa-check mr-1"></i> LUNAS
                                        </span>
                                    @elseif ($invoice->status === 'PENDING')
                                        <span class="px-2.5 py-1 bg-amber-500/10 border border-amber-500/30 text-amber-400 rounded-lg font-semibold text-[10px]">
                                            <i class="fa-solid fa-spinner fa-spin mr-1"></i> BELUM BAYAR
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-lg font-semibold text-[10px]">
                                            EXPIRED
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-center space-x-2">
                                    @if ($invoice->status === 'PENDING')
                                        @php
                                            $waMessage = "Halo Owner, saya ingin konfirmasi pembayaran manual untuk stasiun *{$station->name}* (Kode: *{$station->code}*).%0ADetail Transaksi:%0A- No. Tagihan: *{$invoice->invoice_number}*%0A- Paket: *{$invoice->plan}*%0A- Nominal: *Rp " . number_format($invoice->amount, 0, ',', '.') . "*%0A%0AMohon segera diaktifkan stasiun kami. Terima kasih!";
                                        @endphp
                                        <a href="https://wa.me/6285559038021?text={{ $waMessage }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold text-[10px] transition-all shadow-md shadow-emerald-600/10">
                                            <i class="fa-brands fa-whatsapp text-xs"></i> Hubungi Owner (WA)
                                        </a>
                                        <!-- Developer Sandbox Simulation Shortcut -->
                                        <a href="{{ route('billing.mock_payment', $invoice->invoice_number) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-amber-600/20 hover:bg-amber-600/30 border border-amber-500/40 text-amber-400 rounded-lg font-bold text-[10px] transition-all">
                                            <i class="fa-solid fa-flask"></i> Simulasi Lunas (Sandbox)
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-500"><i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-500">
                                    <i class="fa-solid fa-receipt text-3xl mb-2 text-slate-700 block"></i>
                                    Belum ada transaksi pembayaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
