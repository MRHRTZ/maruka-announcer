@extends('layout')

@section('page_title')
    <i class="fa-solid fa-users text-blue-500"></i> User Management
@endsection

@section('content')
<div class="space-y-6 select-none animate__animated animate__fadeIn">

    <div class="flex items-center justify-between">
        <p class="text-sm text-slate-400">
            Manage terminal operator privileges and credentials (Admin Only).
        </p>
    </div>

    <!-- Users Grid -->
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 overflow-hidden flex flex-col h-[520px]">
        <div class="flex-1 overflow-y-auto pr-1">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 font-bold uppercase tracking-wider">
                        <th class="pb-3 w-3/12">Name</th>
                        <th class="pb-3 w-3/12">Username</th>
                        <th class="pb-3 w-3/12">Email</th>
                        <th class="pb-3 w-3/12">Role Authority</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @foreach($users as $user)
                        <tr class="hover:bg-slate-950/30 transition">
                            <td class="py-4 font-bold text-white flex items-center gap-2">
                                <div class="w-8 h-8 bg-slate-800 text-blue-400 border border-slate-700 rounded-full flex items-center justify-center font-bold overflow-hidden shrink-0">
                                    @if($user->avatar_url)
                                        <img src="{{ $user->avatar_url }}" alt="Avatar" class="w-full h-full object-cover">
                                    @else
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    @endif
                                </div>
                                {{ $user->name }}
                            </td>
                            <td class="py-4 font-semibold text-slate-300">{{ $user->username }}</td>
                            <td class="py-4 text-slate-400 font-semibold">{{ $user->email ?: '-' }}</td>
                            <td class="py-4">
                                @if($user->username === 'guest')
                                    <span class="inline-flex px-2 py-1 bg-slate-950 border border-slate-800 text-slate-500 rounded-lg font-bold uppercase tracking-wider text-[10px]">
                                        Guest (Locked)
                                    </span>
                                @else
                                    <select onchange="updateUserRole({{ $user->id }}, this.value)" class="bg-slate-950 border border-slate-850 hover:border-slate-750 focus:border-blue-500 rounded-xl px-3 py-1.5 text-xs font-bold text-slate-200 focus:outline-none transition cursor-pointer">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" {{ $user->role_id === $role->id ? 'selected' : '' }}>
                                                {{ ucfirst($role->name) }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    function updateUserRole(userId, roleId) {
        window.axios.post(`/api/users/${userId}/role`, { role_id: roleId })
            .then(res => {
                showToast('Success', 'User role updated successfully.', 'success');
            })
            .catch(err => {
                const errMsg = err.response?.data?.error || 'Failed to update user role.';
                showToast('Error', errMsg, 'danger');
            });
    }

    // Helper alerts
    function showToast(title, message, type = 'info') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        let icon = 'fa-info-circle';
        let borderClass = 'border-blue-500';
        let textClass = 'text-blue-400';
        
        if (type === 'success') {
            icon = 'fa-check-circle';
            borderClass = 'border-emerald-500';
            textClass = 'text-emerald-400';
        } else if (type === 'warning') {
            icon = 'fa-exclamation-triangle';
            borderClass = 'border-amber-500';
            textClass = 'text-amber-400';
        } else if (type === 'danger') {
            icon = 'fa-circle-xmark';
            borderClass = 'border-red-500';
            textClass = 'text-red-400';
        }

        const toast = document.createElement('div');
        toast.className = `p-4 bg-slate-900 border border-slate-800 rounded-2xl shadow-xl flex items-start justify-between gap-3 pointer-events-auto border-l-4 ${borderClass} animate__animated animate__fadeInRight cursor-pointer`;
        toast.innerHTML = `
            <div class="flex gap-3 flex-1 min-w-0">
                <div class="${textClass} text-base mt-0.5 shrink-0"><i class="fa-solid ${icon}"></i></div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-xs font-bold text-white leading-tight">${title}</h4>
                    <p class="text-[11px] text-slate-400 mt-0.5 leading-normal">${message}</p>
                </div>
            </div>
            <button class="toast-close-btn text-slate-500 hover:text-slate-355 transition focus:outline-none -mt-1 -mr-1 p-1">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        `;

        let autoRemoveTimeout;
        let dismissed = false;
        const dismissToast = () => {
            if (dismissed) return;
            dismissed = true;
            if (autoRemoveTimeout) clearTimeout(autoRemoveTimeout);
            toast.classList.remove('animate__fadeInRight');
            toast.classList.add('animate__fadeOutRight');
            setTimeout(() => toast.remove(), 500);
        };

        toast.addEventListener('click', dismissToast);

        container.appendChild(toast);

        autoRemoveTimeout = setTimeout(dismissToast, 4000);
    }
</script>
@endsection
