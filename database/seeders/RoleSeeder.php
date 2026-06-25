<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'OWNER',
                'description' => 'Pemilik Platform dengan akses penuh ke manajemen stasiun, keuangan, dan pengguna global.'
            ],
            [
                'name' => 'ADMIN',
                'description' => 'Administrator Stasiun dengan akses penuh ke operasional stasiun, pengguna stasiun, dan setelan stasiun.'
            ],
            [
                'name' => 'USER',
                'description' => 'Operator Stasiun dengan akses pemutaran musik, announcer, antrean, dan melihat audit log diri sendiri.'
            ],
            [
                'name' => 'GUEST_OFFICER',
                'description' => 'Petugas Tamu dengan akses terbatas hanya untuk memutar musik, soundboard stasiun tanpa izin konfigurasi stasiun.'
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
