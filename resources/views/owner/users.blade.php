@extends('layout')

@section('page_title', 'Manajemen User Global - BCC')

@section('content')
<div class="space-y-6">

    <!-- Header Actions -->
    <div class="flex justify-between items-center bg-slate-900/40 p-5 rounded-2xl border border-slate-800">
        <div>
            <h2 class="text-lg font-bold text-slate-100">Daftar Pengguna Platform</h2>
            <p class="text-xs text-slate-450">Kelola hierarki akun operator, admin stasiun, maupun guest officer lintas tenant.</p>
        </div>
        <button onclick="openAddModal()" class="px-4 py-2 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold rounded-xl text-xs shadow-lg shadow-blue-500/20 transition-all">
            <i class="fa-solid fa-user-plus mr-1.5"></i> Tambah Pengguna
        </button>
    </div>

    <!-- Users Table -->
    <div class="glass rounded-3xl overflow-hidden border border-slate-800">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 border-b border-slate-800 text-slate-455 uppercase tracking-wider font-bold">
                        <th class="p-4">Nama Lengkap</th>
                        <th class="p-4">Username & Email</th>
                        <th class="p-4">Level Peran</th>
                        <th class="p-4">Stasiun Kerja (Tenant)</th>
                        <th class="p-4">Terdaftar Sejak</th>
                        <th class="p-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-850">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-900/10 text-slate-300">
                            <!-- Full name -->
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center overflow-hidden text-blue-400 shrink-0">
                                        @if($user->avatar_url)
                                            <img src="{{ $user->avatar_url }}" alt="Avatar" class="w-full h-full object-cover">
                                        @else
                                            <i class="fa-solid fa-user text-xs"></i>
                                        @endif
                                    </div>
                                    <span class="font-bold text-slate-200">{{ $user->name }}</span>
                                </div>
                            </td>
                            <!-- Username & Email -->
                            <td class="p-4">
                                <div class="font-semibold text-slate-300 font-mono">{{ $user->username }}</div>
                                <div class="text-[10px] text-slate-500">{{ $user->email }}</div>
                            </td>
                            <!-- Role -->
                            <td class="p-4">
                                @if ($user->isOwner())
                                    <span class="px-2 py-0.5 bg-amber-500/10 border border-amber-500/30 text-amber-400 rounded font-semibold text-[9px]">OWNER</span>
                                @elseif ($user->isAdmin())
                                    <span class="px-2 py-0.5 bg-blue-500/10 border border-blue-500/30 text-blue-400 rounded font-semibold text-[9px]">ADMIN</span>
                                @elseif ($user->isGuestOfficer())
                                    <span class="px-2 py-0.5 bg-rose-500/10 border border-rose-500/30 text-rose-455 rounded font-semibold text-[9px]">GUEST OFFICER</span>
                                @else
                                    <span class="px-2 py-0.5 bg-slate-800 border border-slate-700 text-slate-400 rounded font-semibold text-[9px]">OPERATOR USER</span>
                                @endif
                            </td>
                            <!-- Tenant Station -->
                            <td class="p-4">
                                @if (isset($user->is_verified) && !$user->is_verified)
                                    <span class="px-2 py-0.5 bg-rose-500/10 border border-rose-500/30 text-rose-455 rounded font-semibold text-[9px]">BELUM TERVERIFIKASI</span>
                                @else
                                    <span class="font-bold text-slate-350">{{ $user->station ? $user->station->name : 'Global Platform (BCC)' }}</span>
                                @endif
                            </td>
                            <!-- Registered at -->
                            <td class="p-4 text-slate-500">
                                {{ \Carbon\Carbon::parse($user->created_at)->format('d F Y') }}
                            </td>
                            <!-- Action operations -->
                            <td class="p-4 text-center space-x-2 whitespace-nowrap">
                                <button onclick="openEditModal({{ json_encode([
                                    'id' => $user->id,
                                    'name' => $user->name,
                                    'role_id' => $user->role_id,
                                    'station_id' => $user->station_id,
                                    'is_verified' => $user->is_verified ? 1 : 0
                                    ]) }})" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg font-bold text-[10px] transition-all">
                                    <i class="fa-solid fa-user-pen"></i> Edit
                                </button>
                                
                                @if ($user->id !== Auth::id())
                                    <form action="{{ route('owner.users.destroy', $user) }}" method="POST" class="inline" onsubmit="return window.confirmSubmit(this, 'Hapus Pengguna', 'Apakah Anda yakin ingin menghapus pengguna ini?', 'danger')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-950/40 hover:bg-rose-950/60 border border-rose-900/50 text-rose-400 rounded-lg font-bold text-[10px] transition-all">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-slate-500 italic">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-500">Tidak ada data pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="p-4 bg-slate-900/30 border-t border-slate-800">
                {{ $users->links() }}
            </div>
        @endif
    </div>

</div>

<!-- USER MUTATION MODAL (ADD / EDIT) -->
<div id="user-modal" class="fixed inset-0 z-50 hidden flex items-start sm:items-center justify-center p-4 overflow-y-auto bg-slate-950/80 backdrop-blur-sm animate__animated animate__fadeIn">
    <div class="glass max-w-md w-full rounded-3xl p-6 md:p-8 shadow-2xl relative z-10 border border-slate-800 my-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 id="modal-title" class="text-lg font-extrabold text-white">Tambah Pengguna Baru</h3>
            <button onclick="closeModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <form id="user-form" method="POST" class="space-y-4">
            @csrf
            <div id="method-field"></div>

            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Nama Lengkap</label>
                <input type="text" id="form-name" name="name" required placeholder="Contoh: Budi Santoso" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
            </div>

            <!-- Hide these on update edit modal -->
            <div id="credentials-fields" class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Username</label>
                    <input type="text" id="form-username" name="username" required placeholder="Contoh: budi_operator" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Email</label>
                    <input type="email" id="form-email" name="email" required placeholder="budi@maruka.id" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Kata Sandi</label>
                    <input type="password" id="form-password" name="password" required placeholder="Minimal 6 karakter" class="w-full bg-slate-950 border border-slate-850 focus:border-blue-500 rounded-xl py-2 px-3 text-xs outline-none text-slate-200">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Level Peran</label>
                    <select id="form-role" name="role_id" required class="w-full bg-slate-950 border border-slate-850 rounded-xl py-2 px-3 text-xs outline-none text-slate-350">
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Stasiun Mitra</label>
                    <select id="form-station" name="station_id" class="w-full bg-slate-950 border border-slate-850 rounded-xl py-2 px-3 text-xs outline-none text-slate-350">
                        <option value="">-- Global Platform (BCC) --</option>
                        <option value="unverified">-- Belum Terverifikasi (Not Verified) --</option>
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-750 text-slate-300 rounded-xl text-xs font-bold transition">Batal</button>
                <button type="submit" class="px-5 py-2 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-bold rounded-xl text-xs shadow-lg shadow-blue-500/20 transition-all">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('modal-title').innerText = 'Tambah Pengguna Baru';
        document.getElementById('user-form').action = '{{ route("owner.users.store") }}';
        document.getElementById('method-field').innerHTML = '';
        document.getElementById('credentials-fields').style.display = 'block';
        
        document.getElementById('form-name').value = '';
        document.getElementById('form-username').value = '';
        document.getElementById('form-email').value = '';
        document.getElementById('form-password').value = '';
        document.getElementById('form-role').value = '3'; // Default to user
        document.getElementById('form-station').value = '';

        document.getElementById('form-username').required = true;
        document.getElementById('form-email').required = true;
        document.getElementById('form-password').required = true;

        document.getElementById('user-modal').classList.remove('hidden');
    }

    function openEditModal(user) {
        document.getElementById('modal-title').innerText = 'Ubah Peran Pengguna';
        document.getElementById('user-form').action = `/owner/users/${user.id}`;
        document.getElementById('method-field').innerHTML = '@method("PUT")';
        document.getElementById('credentials-fields').style.display = 'none';

        document.getElementById('form-name').value = user.name;
        document.getElementById('form-role').value = user.role_id;
        
        if (user.is_verified === 0 || user.is_verified === false || user.is_verified === '0') {
            document.getElementById('form-station').value = 'unverified';
        } else {
            document.getElementById('form-station').value = user.station_id || '';
        }

        document.getElementById('form-username').required = false;
        document.getElementById('form-email').required = false;
        document.getElementById('form-password').required = false;

        document.getElementById('user-modal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('user-modal').classList.add('hidden');
    }
</script>
@endsection
