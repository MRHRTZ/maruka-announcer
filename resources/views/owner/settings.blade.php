@extends('layout')

@section('page_title', 'Setting Owner - BCC')

@section('content')
<div class="space-y-6 max-w-6xl">
    <div class="flex flex-col gap-2">
        <h1 class="text-2xl font-extrabold text-slate-100 tracking-tight">Setting Owner</h1>
        <p class="text-xs text-slate-400">Atur harga plan subscription, nomor WhatsApp admin, rekening pembayaran, dan parameter billing global.</p>
    </div>

    @if(session('success'))
        <div class="p-4 bg-emerald-950/40 border border-emerald-900/60 rounded-2xl text-emerald-400 text-xs font-bold">
            <i class="fa-solid fa-circle-check mr-2"></i> {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 bg-rose-950/40 border border-rose-900/60 rounded-2xl text-rose-400 text-xs font-bold space-y-1">
            <div><i class="fa-solid fa-circle-exclamation mr-2"></i> Ada data yang belum valid.</div>
            <ul class="list-disc list-inside font-normal text-rose-300/90">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('owner.settings.update') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="glass p-6 rounded-3xl border border-slate-800 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Harga Paket Subscription</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Harga ini dipakai di halaman billing dan saat invoice dibuat.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ([
                        'subscription_price_monthly' => ['Bulanan', $planPrices['MONTHLY'] ?? 0],
                        'subscription_price_quarterly' => ['3 Bulan', $planPrices['QUARTERLY'] ?? 0],
                        'subscription_price_half_year' => ['6 Bulan', $planPrices['HALF_YEAR'] ?? 0],
                        'subscription_price_yearly' => ['Tahunan', $planPrices['YEARLY'] ?? 0],
                        'subscription_price_permanent' => ['Permanen', $planPrices['PERMANENT'] ?? 0],
                    ] as $name => [$label, $value])
                        <div>
                            <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">{{ $label }}</label>
                            <input type="number" min="0" step="1" name="{{ $name }}" value="{{ old($name, $value) }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="glass p-6 rounded-3xl border border-slate-800 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Kontak Admin & Parameter</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Nomor dan email ini dipakai untuk notifikasi admin/owner.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nomor WhatsApp Admin</label>
                        <input type="text" name="admin_whatsapp_number" value="{{ old('admin_whatsapp_number', $adminWhatsappNumber ?? '') }}" placeholder="628xxxxxxx" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Email Notifikasi Owner</label>
                        <input type="email" name="owner_email" value="{{ old('owner_email', $ownerEmail ?? '') }}" placeholder="owner@maruka.test" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Jatuh Tempo Invoice (hari)</label>
                        <input type="number" min="1" max="30" name="invoice_due_days" value="{{ old('invoice_due_days', $invoiceDueDays ?? 7) }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Google Auth State</label>
                        <select name="google_auth_state" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                            <option value="development" {{ old('google_auth_state', $googleAuthState ?? 'development') === 'development' ? 'selected' : '' }}>Development (Mock Auth)</option>
                            <option value="production" {{ old('google_auth_state', $googleAuthState ?? 'development') === 'production' ? 'selected' : '' }}>Production (Actual Auth)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Catatan Pembayaran</label>
                    <textarea name="payment_note" rows="4" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">{{ old('payment_note', $paymentNote ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="glass p-6 rounded-3xl border border-slate-800 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Rekening Pembayaran 1</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Rekening utama yang ditampilkan di billing.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nama Rekening / Bank</label>
                        <input type="text" name="bank_1_name" value="{{ old('bank_1_name', $bankAccounts[0]['name'] ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Jenis Rekening</label>
                        <input type="text" name="bank_1_type" value="{{ old('bank_1_type', $bankAccounts[0]['type'] ?? '') }}" placeholder="Tabungan / Giro / VA / QRIS" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nomor Rekening</label>
                        <input type="text" name="bank_1_account_number" value="{{ old('bank_1_account_number', $bankAccounts[0]['account_number'] ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Atas Nama</label>
                        <input type="text" name="bank_1_account_holder" value="{{ old('bank_1_account_holder', $bankAccounts[0]['account_holder'] ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                </div>
            </div>

            <div class="glass p-6 rounded-3xl border border-slate-800 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Rekening Pembayaran 2</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Opsional, untuk rekening cadangan atau alternatif pembayaran.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nama Rekening / Bank</label>
                        <input type="text" name="bank_2_name" value="{{ old('bank_2_name', $bankAccounts[1]['name'] ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Jenis Rekening</label>
                        <input type="text" name="bank_2_type" value="{{ old('bank_2_type', $bankAccounts[1]['type'] ?? '') }}" placeholder="Tabungan / Giro / VA / QRIS" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nomor Rekening</label>
                        <input type="text" name="bank_2_account_number" value="{{ old('bank_2_account_number', $bankAccounts[1]['account_number'] ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Atas Nama</label>
                        <input type="text" name="bank_2_account_holder" value="{{ old('bank_2_account_holder', $bankAccounts[1]['account_holder'] ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="glass p-6 rounded-3xl border border-slate-800 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Terms of Service / Syarat & Ketentuan</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Isi teks Syarat & Ketentuan dalam bahasa Inggris dan bahasa Indonesia (Mendukung tag HTML).</p>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Last Updated</label>
                        <input type="date" name="terms_last_updated" value="{{ old('terms_last_updated', $termsLastUpdated ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">English Version</label>
                        <textarea name="terms_of_service_en" rows="12" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-250 font-mono">{{ old('terms_of_service_en', $termsOfServiceEn ?? '') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Indonesian Version</label>
                        <textarea name="terms_of_service_id" rows="12" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-250 font-mono">{{ old('terms_of_service_id', $termsOfServiceId ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="glass p-6 rounded-3xl border border-slate-800 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Privacy Policy / Kebijakan Privasi</h2>
                    <p class="text-[11px] text-slate-400 mt-1">Isi teks Kebijakan Privasi dalam bahasa Inggris dan bahasa Indonesia (Mendukung tag HTML).</p>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Last Updated</label>
                        <input type="date" name="privacy_last_updated" value="{{ old('privacy_last_updated', $privacyLastUpdated ?? '') }}" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">English Version</label>
                        <textarea name="privacy_policy_en" rows="12" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-250 font-mono">{{ old('privacy_policy_en', $privacyPolicyEn ?? '') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Indonesian Version</label>
                        <textarea name="privacy_policy_id" rows="12" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-250 font-mono">{{ old('privacy_policy_id', $privacyPolicyId ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="glass p-6 rounded-3xl border border-slate-800 space-y-4">
            <div>
                <h2 class="text-sm font-extrabold text-slate-100">Proxy YouTube Music <span class="text-[10px] font-bold text-slate-500 uppercase ml-1">Opsional</span></h2>
                <p class="text-[11px] text-slate-400 mt-1">Dipakai untuk pencarian & rekomendasi lagu. Isi jika IP server diblokir / terkena rate limit oleh YouTube. Kosongkan untuk koneksi langsung. Hanya HTTP proxy.</p>
            </div>

            <div class="flex flex-col md:flex-row gap-3">
                <input type="text" id="ytmusic-proxy-input" name="ytmusic_proxy" value="{{ old('ytmusic_proxy', $ytmusicProxy ?? '') }}" autocomplete="off" placeholder="host:port  atau  user:pass@host:port  atau  http://user:pass@host:port" class="flex-1 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2.5 px-3 text-xs outline-none text-slate-200 font-mono">
                <button type="button" id="btn-check-proxy" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-xs font-bold transition-all shrink-0 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-gauge-high"></i> <span>Cek Proxy</span>
                </button>
            </div>
            <p class="text-[10px] text-slate-500">Username/password yang mengandung karakter khusus (@ : /) harus di-URL-encode. Tersimpan terenkripsi. Tombol Cek memakai isi kolom di atas (belum perlu disimpan); kolom kosong = tes koneksi langsung.</p>

            <div id="proxy-check-result" class="hidden p-3 rounded-xl border text-xs font-semibold"></div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-3 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white rounded-xl text-xs font-bold transition-all shadow-lg shadow-blue-500/20">
                Simpan Setting Owner
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btn-check-proxy');
    const input = document.getElementById('ytmusic-proxy-input');
    const box = document.getElementById('proxy-check-result');
    if (!btn || !input || !box) return;

    const esc = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function show(ok, html) {
        box.className = 'p-3 rounded-xl border text-xs font-semibold ' + (ok
            ? 'bg-emerald-950/40 border-emerald-900/60 text-emerald-400'
            : 'bg-rose-950/40 border-rose-900/60 text-rose-400');
        box.innerHTML = html;
    }

    btn.addEventListener('click', async function () {
        const label = btn.querySelector('span');
        btn.disabled = true;
        label.textContent = 'Mengecek...';
        box.className = 'hidden';

        try {
            const res = await fetch(@json(route('owner.settings.check_proxy')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name=_token]').value,
                },
                body: JSON.stringify({ proxy: input.value }),
            });
            const data = await res.json();

            if (!res.ok) {
                show(false, '<i class="fa-solid fa-circle-xmark mr-2"></i>' + esc(data.message || 'Permintaan cek gagal.'));
                return;
            }

            const via = data.via === 'direct' ? 'Koneksi langsung (tanpa proxy)' : 'Via ' + esc(data.via);
            let html = '<i class="fa-solid ' + (data.ok ? 'fa-circle-check' : 'fa-circle-xmark') + ' mr-2"></i>' + esc(data.message);
            html += '<div class="mt-1 font-normal opacity-90">' + via;
            if (data.status) html += ' &bull; HTTP ' + esc(data.status);
            if (data.latency_ms !== null) html += ' &bull; Latency <b>' + esc(data.latency_ms) + ' ms</b>';
            html += '</div>';
            show(data.ok, html);
        } catch (e) {
            show(false, '<i class="fa-solid fa-circle-xmark mr-2"></i>Tidak dapat menghubungi server.');
        } finally {
            btn.disabled = false;
            label.textContent = 'Cek Proxy';
        }
    });
});
</script>
@endsection
