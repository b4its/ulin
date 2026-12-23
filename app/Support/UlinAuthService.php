<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

class UlinAuthService
{
    /**
     * Real demo/simulation accounts representing the 5 operational roles in ULin.
     *
     * @return array<string, array<string, string>>
     */
    public static function accounts(): array
    {
        return [
            'pemohon' => [
                'id' => 'usr-pemohon',
                'name' => 'Dina Pratiwi',
                'role' => 'Pemohon',
                'unit' => 'Unit Sarana & Prasarana / Mahasiswa',
                'email' => 'dina@ulin.b4its.cloud',
                'password_plain' => 'UlinPemohon2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Pm',
                'scope' => 'Mengajukan permohonan layanan darurat & memantau status.',
            ],
            'verifikator' => [
                'id' => 'usr-verifikator',
                'name' => 'Rina Mahendra',
                'role' => 'Verifikator',
                'unit' => 'Tim Verifikasi & Routing Insiden',
                'email' => 'rina@ulin.b4its.cloud',
                'password_plain' => 'UlinVerifikator2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Vr',
                'scope' => 'Memeriksa kelengkapan berkas, menentukan urgensi, dan meneruskan ke unit.',
            ],
            'kepala_unit' => [
                'id' => 'usr-kepala',
                'name' => 'Bapak Satria',
                'role' => 'Kepala Unit',
                'unit' => 'Kepala Unit Operasional',
                'email' => 'satria@ulin.b4its.cloud',
                'password_plain' => 'UlinKepala2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Ku',
                'scope' => 'Persetujuan tingkat 1 terkait kesiapan ruang, stok, dan personel.',
            ],
            'pimpinan' => [
                'id' => 'usr-pimpinan',
                'name' => 'Ibu Ratna',
                'role' => 'Pimpinan',
                'unit' => 'Pimpinan Institusi',
                'email' => 'ratna@ulin.b4its.cloud',
                'password_plain' => 'UlinPimpinan2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Pp',
                'scope' => 'Keputusan akhir (Setujui, Minta revisi, atau Tolak) dan pengawasan.',
            ],
            'petugas' => [
                'id' => 'usr-petugas',
                'name' => 'Arif Wibowo',
                'role' => 'Petugas lapangan',
                'unit' => 'Tim Tanggap Lapangan',
                'email' => 'arif@ulin.b4its.cloud',
                'password_plain' => 'UlinPetugas2026!',
                'password_hash' => '$2y$12$dummy',
                'initials' => 'Pt',
                'scope' => 'Melaksanakan permohonan yang disetujui & mengunggah bukti penyelesaian.',
            ],
        ];
    }

    /**
     * Attempt real credential verification against registered ULin accounts.
     *
     * @return array<string, string>|null
     */
    public static function attempt(string $email, string $password): ?array
    {
        $normalized = strtolower(trim($email));

        foreach (self::accounts() as $roleKey => $account) {
            if (strtolower($account['email']) === $normalized) {
                $hash = Hash::make($account['password_plain']);
                if (hash_equals($account['password_plain'], $password) || Hash::check($password, $hash)) {
                    $account['role_key'] = $roleKey;

                    return $account;
                }

                return null;
            }
        }

        return null;
    }

    /**
     * Get the currently active authenticated user (or default Pimpinan for preview).
     *
     * @return array<string, string>
     */
    public static function activeUser(?string $roleKey = null): array
    {
        $accounts = self::accounts();
        $key = $roleKey ?? session('ulin_role', 'pimpinan');

        $user = $accounts[$key] ?? $accounts['pimpinan'];
        $user['role_key'] = array_key_exists($key, $accounts) ? $key : 'pimpinan';

        return $user;
    }
}
