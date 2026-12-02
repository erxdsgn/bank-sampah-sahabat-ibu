<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Warga;
use App\Models\Setoran;
use App\Models\Admin;
use Carbon\Carbon;

class WargaSetoranSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // ==================================
            // 1. PERSIAPAN DATA
            // ==================================

            $adminIds = Admin::pluck('id_admin')->toArray();

            if (empty($adminIds)) {
                throw new \Exception('Data admin belum tersedia.');
            }

            $namaWarga = [
                'Siti Aminah', 'Budi Santoso', 'Dewi Lestari',
                'Ahmad Fauzi', 'Rina Marlina', 'Agus Setiawan',
                'Sri Wahyuni', 'Eko Prasetyo', 'Nur Aisyah',
                'Joko Susilo', 'Fitri Handayani', 'Dedi Kurniawan',
                'Lina Marlina', 'Rudi Hartono', 'Yuni Astuti',
                'Andi Saputra', 'Maya Sari', 'Hendra Wijaya',
                'Ratna Dewi', 'Taufik Hidayat', 'Wulan Sari',
                'Arif Rahman', 'Nina Oktaviani', 'Fajar Nugraha',
                'Indah Permata', 'Dimas Pratama', 'Sulastri',
                'Rizki Ramadhan', 'Nurul Hidayah', 'Bayu Setiawan'
            ];

            $alamat = [
                'Jl. Melati No. 12',
                'Jl. Mawar No. 8',
                'Jl. Kenanga No. 15',
                'Jl. Anggrek No. 21',
                'Jl. Flamboyan No. 5',
                'Jl. Dahlia No. 17',
                'Jl. Cempaka No. 9',
                'Jl. Merpati No. 11',
                'Jl. Diponegoro No. 24',
                'Jl. Kartini No. 7',
            ];

            $kelompok = [
                'Kelompok A',
                'Kelompok B',
            ];

            // ==================================
            // 2. MEMBUAT 30 AKUN USER DAN WARGA
            // ==================================

            foreach ($namaWarga as $index => $nama) {

                $nomor = str_pad(
                    $index + 1,
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                // Akun user
                $user = User::updateOrCreate(
                    ['email' => 'warga' . $nomor . '@bssi.test'],
                    [
                        'username' => 'warga' . $nomor,
                        'password' => 'warga123',
                        'role' => 'warga',
                        'email_verified_at' => now(),
                    ]
                );

                // ==================================
                // 3. MEMBUAT DATA WARGA
                // ==================================

                $idWarga = 'BSSI' . $nomor;

                Warga::updateOrCreate(
                    ['id_warga' => $idWarga],
                    [
                        'id_user' => $user->id,
                        'nik' => '350900000000' . $nomor,
                        'nama' => $nama,
                        'no_hp' => '08' . random_int(1000000000, 9999999999),
                        'alamat' => $alamat[array_rand($alamat)],
                        'jumlah_anggota_keluarga' => random_int(2, 6),
                        'saldo' => random_int(0, 250000),
                        'tanggal_daftar' => Carbon::now()
                            ->subDays(random_int(1, 365)),
                        'nama_bank_ewallet' => null,
                        'nomor_rekening' => null,
                        'nama_pemilik_rekening' => null,
                        'status_rekening' => 'unverified',
                        'kelompok' => $kelompok[array_rand($kelompok)],
                        'kelompok_updated_at' => now(),
                        'status' => 'aktif',
                    ]
                );

                // ==================================
                // 4. MENENTUKAN STATUS SETORAN
                // ==================================

                if ($index < 24) {
                    $status = 'setujui';
                } elseif ($index < 27) {
                    $status = 'menunggu';
                } else {
                    $status = 'tolak';
                }

                // ==================================
                // 5. MEMBUAT DATA SETORAN
                // ==================================

                $berat = random_int(1, 250) / 10;
                $hargaPerKg = random_int(2000, 6000);

                Setoran::updateOrCreate(
                    ['id_warga' => $idWarga],
                    [
                        'id_admin' => $adminIds[array_rand($adminIds)],
                        'tanggal_setoran' => Carbon::now()
                            ->subDays(random_int(0, 90)),
                        'status' => $status,
                        'total_berat' => $berat,
                        'total_nilai' => $berat * $hargaPerKg,
                        'foto_sampah' => null,
                        'catatan_admin' => null,
                    ]
                );
            }
        });

        $this->command->info(
            'Berhasil membuat atau memperbarui 30 akun user, 30 warga, dan 30 setoran!'
        );

        $this->command->info(
            'Komposisi status: 24 diterima, 3 menunggu, 3 ditolak.'
        );
    }
}

