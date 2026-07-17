<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Criteria;
use App\Models\Customer;
use App\Models\Evaluation;

class CredicosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Buat Data Kriteria (Total Bobot = 1.0 atau 100%)
        $criterias = [
            ['name' => 'Pendapatan per Bulan', 'type' => 'benefit', 'weight' => 0.35],
            ['name' => 'Uang Muka (DP)', 'type' => 'benefit', 'weight' => 0.25],
            ['name' => 'Jumlah Tanggungan', 'type' => 'cost', 'weight' => 0.15],
            ['name' => 'Sisa Cicilan Lain', 'type' => 'cost', 'weight' => 0.15],
            ['name' => 'Riwayat Telat Bayar (Bulan)', 'type' => 'cost', 'weight' => 0.10],
        ];

        foreach ($criterias as $criteria) {
            Criteria::create($criteria);
        }

        // 2. Buat Data Nasabah Dummy
        $customers = [
            ['name' => 'Budi Santoso', 'nik' => '3201010001', 'phone' => '081234567890'], // Profil Kuat
            ['name' => 'Siti Aminah', 'nik' => '3201010002', 'phone' => '081298765432'], // Profil Sedang
            ['name' => 'Andi Darmawan', 'nik' => '3201010003', 'phone' => '081211223344'], // Profil Berisiko
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }

        // 3. Masukkan Nilai Evaluasi Nasabah terhadap Kriteria
        // Format: [Pendapatan(Juta), DP(Juta), Tanggungan(Orang), Cicilan Lain(Juta), Telat Bayar(Bulan)]
        
        $evaluations = [
            // Budi Santoso (Gaji 15jt, DP 50jt, 1 Anak, Cicilan 1jt, Tidak pernah telat)
            1 => [15, 50, 1, 1, 0.1], // Catatan: 0.1 digunakan menghindari pembagian 0 pada metode MARCOS untuk tipe cost
            
            // Siti Aminah (Gaji 8jt, DP 20jt, 2 Anak, Cicilan 2jt, Pernah telat 1 bulan)
            2 => [8, 20, 2, 2, 1],
            
            // Andi Darmawan (Gaji 5jt, DP 10jt, 3 Anak, Cicilan 3jt, Sering telat 3 bulan)
            3 => [5, 10, 3, 3, 3],
        ];

        $criteriaIds = Criteria::pluck('id')->toArray();

        foreach ($evaluations as $customerId => $values) {
            foreach ($values as $index => $value) {
                Evaluation::create([
                    'customer_id' => $customerId,
                    'criteria_id' => $criteriaIds[$index],
                    'value' => $value
                ]);
            }
        }
    }
}