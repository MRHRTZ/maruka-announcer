@extends('layout')

@section('page_title', 'Daftar Invoice & Pembayaran - BCC')

@section('content')
<div class="space-y-6">

    <!-- Header & Filters -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-900/40 p-5 rounded-2xl border border-slate-800">
        <div>
            <h2 class="text-lg font-bold text-slate-100">Jejak Transaksi Platform</h2>
            <p class="text-xs text-slate-450">Konfirmasi pembayaran manual, filter riwayat, dan verifikasi status invoice langganan.</p>
        </div>

        <form action="{{ route('owner.invoices') }}" method="GET" class="flex gap-2">
            <select name="status" onchange="this.form.submit()" class="bg-slate-950 border border-slate-805 rounded-xl py-2 px-3 text-xs outline-none text-slate-300">
                <option value="">-- Semua Status --</option>
                <option value="PENDING" {{ request('status') === 'PENDING' ? 'selected' : '' }}>PENDING (Belum Bayar)</option>
                <option value="PAID" {{ request('status') === 'PAID' ? 'selected' : '' }}>PAID (Lunas)</option>
                <option value="EXPIRED" {{ request('status') === 'EXPIRED' ? 'selected' : '' }}>EXPIRED (Kedaluwarsa)</option>
            </select>
        </form>
    </div>

    <!-- Invoices Table -->
    <div class="glass rounded-3xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-455 uppercase tracking-wider font-bold">
                        <th class="p-4">No. Invoice</th>
                        <th class="p-4">Stasiun Mitra</th>
                        <th class="p-4">Tanggal Buat</th>
                        <th class="p-4">Paket Plan</th>
                        <th class="p-4">Jumlah Pembayaran</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-center">Aksi / Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-850">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-slate-900/10 text-slate-300">
                            <!-- Invoice number -->
                            <td class="p-4 font-mono font-bold text-slate-200">{{ $invoice->invoice_number }}</td>
                            <!-- Station Name -->
                            <td class="p-4 font-bold text-blue-400">
                                {{ $invoice->station ? $invoice->station->name : 'N/A' }}
                            </td>
                            <!-- Created Date -->
                            <td class="p-4 text-slate-500">
                                {{ \Carbon\Carbon::parse($invoice->created_at)->format('d M Y H:i') }}
                            </td>
                            <!-- Plan -->
                            <td class="p-4">
                                <span class="px-2 py-0.5 bg-slate-800 rounded font-semibold text-slate-200 text-[10px]">
                                    {{ $invoice->plan }}
                                </span>
                            </td>
                            <!-- Amount -->
                            <td class="p-4 font-bold text-slate-200">
                                Rp {{ number_format($invoice->amount, 0, ',', '.') }}
                            </td>
                            <!-- Status -->
                            <td class="p-4">
                                @if ($invoice->status === 'PAID')
                                    <span class="px-2.5 py-1 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 rounded-lg font-semibold text-[10px]">
                                        <i class="fa-solid fa-circle-check mr-1"></i> PAID
                                    </span>
                                @elseif ($invoice->status === 'PENDING')
                                    <span class="px-2.5 py-1 bg-amber-500/10 border border-amber-500/30 text-amber-400 rounded-lg font-semibold text-[10px]">
                                        <i class="fa-solid fa-hourglass-half mr-1"></i> PENDING
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-lg font-semibold text-[10px]">
                                        EXPIRED
                                    </span>
                                @endif
                            </td>
                            <!-- Actions -->
                            <td class="p-4 text-center space-x-2 whitespace-nowrap">
                                @if ($invoice->status === 'PENDING')
                                    <form action="{{ route('owner.invoices.approve', $invoice) }}" method="POST" class="inline" onsubmit="return window.confirmSubmit(this, 'Verifikasi Pembayaran', 'Apakah Anda yakin ingin mengkonfirmasi pembayaran ini secara manual?', 'primary')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold text-[10px] transition-all">
                                            <i class="fa-solid fa-stamp mr-1"></i> Verifikasi Lunas
                                        </button>
                                    </form>

                                    @if ($invoice->payment_url)
                                        <a href="{{ $invoice->payment_url }}" target="_blank" class="inline-block px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-750 rounded-lg font-bold text-[10px] transition-all">
                                            <i class="fa-solid fa-up-right-from-square"></i> Link Xendit
                                        </a>
                                    @endif
                                @else
                                    <span class="text-[10px] text-slate-500">
                                        Lunas pada: {{ $invoice->paid_at ? \Carbon\Carbon::parse($invoice->paid_at)->format('d M Y H:i') : '-' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-500">Tidak ada riwayat transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="p-4 bg-slate-900/30 border-t border-slate-800">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
