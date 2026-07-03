@extends('layout')

@section('page_title')
    <i class="fa-solid fa-sliders text-blue-500"></i> Pengaturan Terminal
@endsection

@section('content')
<div class="max-w-2xl space-y-6 select-none animate__animated animate__fadeIn">

    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Atur parameter operasional stasiun dan sesuaikan tema visual terminal siaran.
        </p>
    </div>

    <!-- ERROR & SUCCESS MESSAGES -->
    @if(session('success'))
        <div class="p-4 bg-emerald-950/40 border border-emerald-900/60 rounded-2xl text-emerald-400 text-xs font-bold">
            <i class="fa-solid fa-circle-check mr-2"></i> {{ session('success') }}
        </div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-xl">
        <form action="{{ route('settings.update') }}" method="POST" class="space-y-6">
            @csrf
            
            @php
                $isGuest = Auth::user()->isGuestOfficer();
            @endphp

            <!-- Warning for Guest Officer -->
            @if($isGuest)
                <div class="p-4 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-2xl text-xs font-bold flex items-start gap-3">
                    <i class="fa-solid fa-circle-exclamation text-lg mt-0.5"></i>
                    <div>
                        <p class="font-extrabold">Akses Terbatas (Guest Mode)</p>
                        <p class="font-semibold text-slate-450 mt-0.5">Sebagai Petugas Tamu (Guest Officer), Anda hanya dapat membaca konfigurasi dan dilarang memodifikasi pengaturan stasiun.</p>
                    </div>
                </div>
            @endif

            <!-- Station Name -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Nama Stasiun</label>
                <input type="text" name="station_name" required value="{{ $stationName }}" placeholder="Contoh: Stasiun Gambir" 
                    @disabled($isGuest)
                    @if($isGuest) onclick="showAlert('Akses Ditolak', 'Petugas Tamu tidak diperbolehkan mengubah nama stasiun.')" @endif
                    class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200 disabled:opacity-50">
                <span class="text-[10px] text-slate-500 block mt-1.5 leading-relaxed">
                    Nama stasiun ini digunakan pada seluruh tampilan kop surat, dashboard, dan monitoring.
                </span>
            </div>

            <!-- Default Recommendations Count -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Jumlah Rekomendasi Lagu Otomatis</label>
                <input type="number" name="recommendations_count" required min="1" max="20" value="{{ $recommendationsCount }}"
                    @disabled($isGuest)
                    @if($isGuest) onclick="showAlert('Akses Ditolak', 'Petugas Tamu tidak diperbolehkan mengubah jumlah rekomendasi.')" @endif
                    class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200 disabled:opacity-50">
                <span class="text-[10px] text-slate-500 block mt-1.5 leading-relaxed">
                    Jumlah lagu rekomendasi otomatis dari YouTube Music yang dimasukkan ke antrean siaran jika antrean kosong.
                </span>
            </div>

            <!-- Theme and Voice Configurations -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Theme -->
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Tema Warna Antarmuka</label>
                    <select name="station_theme" required @disabled($isGuest) class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none text-slate-300 disabled:opacity-50">
                        <option value="dark" {{ $stationTheme === 'dark' ? 'selected' : '' }}>Charcoal Dark (Default)</option>
                        <option value="emerald" {{ $stationTheme === 'emerald' ? 'selected' : '' }}>Emerald Railway (Hijau)</option>
                        <option value="ocean" {{ $stationTheme === 'ocean' ? 'selected' : '' }}>Ocean Harbor (Biru)</option>
                        <option value="sunset" {{ $stationTheme === 'sunset' ? 'selected' : '' }}>Sunset Station (Lembayung)</option>
                    </select>
                </div>

                <!-- Announcer Voice -->
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Jenis Suara Pengumuman</label>
                    <select name="announcer_voice" required @disabled($isGuest) class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none text-slate-300 disabled:opacity-50">
                        <option value="female" {{ $announcerVoice === 'female' ? 'selected' : '' }}>Female Announcer (Suara Perempuan)</option>
                        <option value="male" {{ $announcerVoice === 'male' ? 'selected' : '' }}>Male Announcer (Suara Laki-laki)</option>
                    </select>
                </div>
            </div>

            <!-- Audio Fade Configuration -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Fade-in Duration -->
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Durasi Fade-In (Detik)</label>
                    <input type="number" name="audio_fade_in_duration" required min="0" max="10" step="0.1" value="{{ $audioFadeInDuration }}"
                        @disabled($isGuest)
                        @if($isGuest) onclick="showAlert('Akses Ditolak', 'Petugas Tamu tidak diperbolehkan mengubah durasi fade-in.')" @endif
                        class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200 disabled:opacity-50">
                    <span class="text-[10px] text-slate-500 block mt-1.5 leading-relaxed">
                        Kecepatan penaikan volume suara (dari 0 ke volume target) saat audio dilanjutkan atau diputar kembali.
                    </span>
                </div>

                <!-- Fade-out Duration -->
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Durasi Fade-Out (Detik)</label>
                    <input type="number" name="audio_fade_out_duration" required min="0" max="10" step="0.1" value="{{ $audioFadeOutDuration }}"
                        @disabled($isGuest)
                        @if($isGuest) onclick="showAlert('Akses Ditolak', 'Petugas Tamu tidak diperbolehkan mengubah durasi fade-out.')" @endif
                        class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200 disabled:opacity-50">
                    <span class="text-[10px] text-slate-500 block mt-1.5 leading-relaxed">
                        Kecepatan penurunan volume suara (dari volume target ke 0) saat audio dihentikan sementara (pause) atau digantikan announcer.
                    </span>
                </div>
            </div>


            <!-- Safe Mode Toggle -->
            <div class="flex items-start gap-4 p-4 bg-slate-950 border border-slate-850 rounded-2xl">
                <div class="mt-0.5">
                    <input type="checkbox" name="safe_mode" id="safe_mode_checkbox" value="1" 
                        @disabled($isGuest)
                        {{ $safeMode ? 'checked' : '' }} 
                        class="w-4.5 h-4.5 rounded text-blue-600 focus:ring-blue-500 bg-slate-900 border-slate-700 cursor-pointer disabled:opacity-50">
                </div>
                <div class="flex-1 cursor-pointer" @if(!$isGuest) onclick="document.getElementById('safe_mode_checkbox').click()" @else onclick="showAlert('Akses Ditolak', 'Petugas Tamu tidak diperbolehkan mengubah mode aman.')" @endif>
                    <label class="block text-xs font-bold text-white uppercase tracking-wider mb-1">Aktifkan Safe Mode Guard</label>
                    <p class="text-[10px] text-slate-450 leading-relaxed font-semibold">
                        Apabila diaktifkan, operator wajib mengikuti urutan penyiaran: Mulai &rarr; Selesai &rarr; Keberangkatan. Playback bar timeline scrubbing dimatikan demi kepatuhan SOP penyiaran.
                    </p>
                </div>
            </div>

            <!-- Version Info -->
            <div class="border-t border-slate-800 pt-6 flex items-center justify-between text-xs text-slate-500 font-semibold">
                <span>System Version: v1.1.0</span>
                <span>Laravel Framework 12.x &bull; PHP 8.2</span>
            </div>

            <!-- Submit Button -->
            <div class="pt-4 flex justify-end">
                @if(!$isGuest)
                    <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-6 py-3 rounded-2xl text-xs font-bold transition shadow-lg shadow-blue-500/10 active:scale-[0.98]">
                        Simpan Konfigurasi
                    </button>
                @else
                    <button type="button" disabled class="bg-slate-800 text-slate-550 px-6 py-3 rounded-2xl text-xs font-bold cursor-not-allowed">
                        Simpan Dikunci
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- CHANGE PASSWORD SECTION -->
    @if(!$isGuest)
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-xl animate__animated animate__fadeInUp">
        <h3 class="text-sm font-extrabold text-slate-200 mb-2 flex items-center gap-2">
            <i class="fa-solid fa-key text-blue-500"></i> Ubah Kata Sandi Akun
        </h3>
        <p class="text-xs text-slate-400 mb-6">
            Perbarui kredensial kata sandi keamanan untuk masuk ke aplikasi.
        </p>

        <form action="{{ route('change_password') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Current Password -->
            @if(Auth::user()->password)
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required placeholder="Masukkan kata sandi lama Anda" 
                    class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200">
            </div>
            @endif

            <!-- New Password -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Kata Sandi Baru</label>
                    <input type="password" name="new_password" required placeholder="Minimal 6 karakter" 
                        class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="new_password_confirmation" required placeholder="Minimal 6 karakter" 
                        class="w-full px-4 py-3 bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-2xl text-sm focus:outline-none transition text-slate-200">
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-4 flex justify-end">
                <button type="submit" class="bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white px-6 py-3 rounded-2xl text-xs font-bold transition shadow-lg shadow-blue-500/10 active:scale-[0.98]">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>
    @endif

</div>
@endsection
