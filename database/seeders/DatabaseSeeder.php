<?php

namespace Database\Seeders;

use App\Models\AdminChat;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Rider;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\User;
use App\Services\RiderBalanceService;
use App\Services\TariffCalculatorService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $nowMs = (int) round(microtime(true) * 1000);
        $hourMs = 3600 * 1000;
        $dayMs = 24 * $hourMs;

        // 1. Pengaturan Tarif, Berat, Belanja, Multi-Titik & Komisi (kue/kaca = 0)
        $setting = Setting::current();
        $settingPayload = [
            'komisi' => 80,
            'jr_base' => 10000,
            'jr_base_km' => 5,
            'jr_mid' => 1000,
            'jr_mid_km' => 10,
            'jr_far' => 500,
            'je_base' => 10000,
            'je_base_km' => 2,
            'je_per' => 2500,
            'w_free' => 10,
            'w_step' => 5,
            'w_fee' => 3000,
            'w_next' => 3000,
            'i_free' => 5,
            'i_fee' => 500,
            'ex_titik' => 8000,
            'rg_pk_fee' => 3000,
            'rg_pk_per' => 500,
            'sh_tt_fee' => 5000,
            'kue' => 0,
            'kaca' => 0,
        ];
        if (Schema::hasTable('settings')) {
            $settingPayload = array_filter(
                $settingPayload,
                static fn (string $col): bool => Schema::hasColumn('settings', $col),
                ARRAY_FILTER_USE_KEY
            );
        }
        $setting->fill($settingPayload);
        $setting->save();

        $komisiPersen = min(100, max(0, (int) ($setting->komisi ?? 80)));

        $upsertUser = static function (string $email, array $base, array $profile = []): User {
            $payload = $base;
            foreach ($profile as $col => $val) {
                if (Schema::hasColumn('users', $col)) {
                    $payload[$col] = $val;
                }
            }

            return User::updateOrCreate(['email' => $email], $payload);
        };

        $upsertRider = static function (User $user, array $attrs): Rider {
            $payload = $attrs;
            if (Schema::hasColumn('riders', 'user_id')) {
                $payload['user_id'] = $user->id;
            }
            if (Schema::hasColumn('riders', 'email')) {
                $payload['email'] = $user->email;
            }

            $lookup = Schema::hasColumn('riders', 'user_id')
                ? ['user_id' => $user->id]
                : ['hp' => $attrs['hp']];

            return Rider::updateOrCreate($lookup, $payload);
        };

        // 2. Akun User (Admin, Kasir, Seller, Rider, Pending)
        $admin = $upsertUser('admin@kuorder.id', [
            'name' => 'Admin Kuorder',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_verified' => true,
        ], [
            'hp' => '08125100001',
            'area' => 'Banjarbaru',
        ]);

        $kasir = $upsertUser('kasir@kuorder.id', [
            'name' => 'Kasir Loket Banjarbaru',
            'password' => Hash::make('password'),
            'role' => 'kasir',
            'is_verified' => true,
        ], [
            'hp' => '08125100000',
            'area' => 'Banjarbaru',
        ]);

        $seller1 = $upsertUser('seller1@kuorder.id', [
            'name' => 'Dapur Banjar Sejahtera',
            'password' => Hash::make('password'),
            'role' => 'seller',
            'is_verified' => true,
        ], [
            'usaha_nama' => 'Dapur Banjar Sejahtera',
            'seller_tier' => 'kontrak',
            'hp' => '08125101101',
            'area' => 'Banjarbaru',
            'alamat_toko' => 'Jl. A. Yani Km 33, Loktabat Selatan, Banjarbaru',
        ]);

        $seller2 = $upsertUser('seller2@kuorder.id', [
            'name' => 'Toko Berkah Martapura',
            'password' => Hash::make('password'),
            'role' => 'seller',
            'is_verified' => true,
        ], [
            'usaha_nama' => 'Toko Berkah Martapura',
            'seller_tier' => 'harian',
            'hp' => '08134801102',
            'area' => 'Martapura',
            'alamat_toko' => 'Jl. Menteri Empat, Martapura',
        ]);

        $seller3 = $upsertUser('seller3@kuorder.id', [
            'name' => 'Galeri Sasirangan BJM',
            'password' => Hash::make('password'),
            'role' => 'seller',
            'is_verified' => true,
        ], [
            'usaha_nama' => 'Galeri Sasirangan BJM',
            'seller_tier' => 'outlet',
            'hp' => '08115008811',
            'area' => 'Banjarmasin',
            'alamat_toko' => 'Jl. A. Yani Km 5, Banjarmasin',
        ]);

        $riderUser1 = $upsertUser('rider1@kuorder.id', [
            'name' => 'Rizky Pratama',
            'password' => Hash::make('password'),
            'role' => 'rider',
            'is_verified' => true,
        ], [
            'hp' => '08125501001',
            'area' => 'Banjarbaru',
        ]);

        $riderUser2 = $upsertUser('rider2@kuorder.id', [
            'name' => 'Fajar Nugroho',
            'password' => Hash::make('password'),
            'role' => 'rider',
            'is_verified' => true,
        ], [
            'hp' => '08134802002',
            'area' => 'Martapura',
        ]);

        $riderUser3 = $upsertUser('rider3@kuorder.id', [
            'name' => 'Dimas Saputra',
            'password' => Hash::make('password'),
            'role' => 'rider',
            'is_verified' => true,
        ], [
            'hp' => '08115003003',
            'area' => 'Banjarbaru',
        ]);

        $pendingRiderUser = $upsertUser('mitra.pending@kuorder.id', [
            'name' => 'Hendra Mitra',
            'password' => Hash::make('password'),
            'role' => 'rider',
            'is_verified' => false,
        ], [
            'hp' => '08125509991',
            'area' => 'Banjarbaru',
        ]);

        $upsertUser('seller.pending@kuorder.id', [
            'name' => 'Warung Kopi Loktabat',
            'password' => Hash::make('password'),
            'role' => 'seller',
            'is_verified' => false,
        ], [
            'usaha_nama' => 'Warung Kopi Loktabat',
            'seller_tier' => 'harian',
            'hp' => '08125509992',
            'area' => 'Banjarbaru',
            'alamat_toko' => 'Jl. A. Yani Km 32, Banjarbaru',
        ]);

        // 3. Profil Rider
        $today = Carbon::today();

        $rider1 = $upsertRider($riderUser1, [
            'nama' => 'Rizky Pratama',
            'hp' => '08125501001',
            'kendaraan' => 'Motor',
            'plat' => 'DA 6102 BJB',
            'area' => 'Banjarbaru',
            'online' => true,
            'daftar' => $nowMs - (60 * $dayMs),
            'terakhir' => $nowMs - (10 * 60 * 1000),
            'nik_ktp' => '6371041205980001',
            'no_sim' => '980512630114',
            'jenis_sim' => 'C',
            'sim_berlaku_sampai' => $today->copy()->addDays(21)->toDateString(),
            'no_stnk' => 'STNK-BJB-61029',
            'stnk_berlaku_sampai' => $today->copy()->addMonths(8)->toDateString(),
            'catatan_dokumen' => 'SIM akan diperpanjang bulan ini.',
            'status_dokumen' => 'terverifikasi',
            'catatan_admin_dokumen' => 'Dokumen lengkap. Segera perbarui SIM sebelum H-7.',
            'dokumen_diverifikasi_at' => now()->subDays(5),
            'dokumen_diverifikasi_oleh' => $admin->id,
        ]);

        $rider2 = $upsertRider($riderUser2, [
            'nama' => 'Fajar Nugroho',
            'hp' => '08134802002',
            'kendaraan' => 'Motor',
            'plat' => 'DA 4890 MTP',
            'area' => 'Martapura',
            'online' => false,
            'daftar' => $nowMs - (75 * $dayMs),
            'terakhir' => $nowMs - (3 * $hourMs),
            'nik_ktp' => '6303052108960004',
            'no_sim' => '960821630229',
            'jenis_sim' => 'C',
            'sim_berlaku_sampai' => $today->copy()->addMonths(5)->toDateString(),
            'no_stnk' => 'STNK-MTP-48901',
            'stnk_berlaku_sampai' => $today->copy()->addDays(4)->toDateString(),
            'catatan_dokumen' => 'Pajak STNK sedang diurus di Samsat.',
            'status_dokumen' => 'ditolak',
            'catatan_admin_dokumen' => 'STNK sisa 4 hari (batas tahan <= 7 hari). Akun ditahan sampai STNK diperbarui.',
            'dokumen_diverifikasi_at' => now()->subDay(),
            'dokumen_diverifikasi_oleh' => $admin->id,
        ]);

        $rider3 = $upsertRider($riderUser3, [
            'nama' => 'Dimas Saputra',
            'hp' => '08115003003',
            'kendaraan' => 'Motor',
            'plat' => 'DA 3319 BJM',
            'area' => 'Banjarbaru',
            'online' => true,
            'daftar' => $nowMs - (40 * $dayMs),
            'terakhir' => $nowMs - (5 * 60 * 1000),
            'nik_ktp' => '6371021503970008',
            'no_sim' => '970315630331',
            'jenis_sim' => 'C',
            'sim_berlaku_sampai' => $today->copy()->addMonths(14)->toDateString(),
            'no_stnk' => 'STNK-BJM-33190',
            'stnk_berlaku_sampai' => $today->copy()->addMonths(11)->toDateString(),
            'catatan_dokumen' => 'Dokumen aktif semua.',
            'status_dokumen' => 'terverifikasi',
            'catatan_admin_dokumen' => 'Dokumen valid dan aktif.',
            'dokumen_diverifikasi_at' => now()->subDays(10),
            'dokumen_diverifikasi_oleh' => $admin->id,
        ]);

        $upsertRider($pendingRiderUser, [
            'nama' => 'Hendra Mitra',
            'hp' => '08125509991',
            'kendaraan' => 'Honda Vario',
            'plat' => 'DA 7781 BJB',
            'area' => 'Banjarbaru',
            'online' => false,
            'daftar' => $nowMs - $dayMs,
            'terakhir' => $nowMs - $dayMs,
            'sim_berlaku_sampai' => $today->copy()->addMonths(10)->toDateString(),
            'stnk_berlaku_sampai' => $today->copy()->addDays(6)->toDateString(),
            'status_dokumen' => 'menunggu',
        ]);

        // 4. 18 Order Operasional (ongkir dihitung langsung via TariffCalculatorService)
        $orderSpecs = [
            [
                'kode' => 'KUSEED101',
                'dibuat' => $nowMs - (72 * $hourMs),
                'selesai_at' => $nowMs - (71 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 4.2,
                'berat_list' => '4, 3',
                'status' => 'selesai',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller1->id,
                'nama_pemesan' => 'Dapur Banjar Sejahtera',
                'hp_pemesan' => '08125101101',
                'email_pemesan' => 'seller1@kuorder.id',
                'catatan_pemesan' => 'Antar 2 titik di Banjarbaru',
                'pengirim_nama' => 'Dapur Banjar Sejahtera',
                'pengirim_hp' => '08125101101',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 33, Loktabat Selatan, Banjarbaru',
                'pengirim_lat' => -3.4421500,
                'pengirim_lng' => 114.8312400,
                'titik_jemput_list' => [[
                    'area' => 'Banjarbaru',
                    'alamat' => 'Jl. A. Yani Km 33, Loktabat Selatan, Banjarbaru',
                    'hp' => '08125101101',
                    'lat' => -3.4421500,
                    'lng' => 114.8312400,
                ]],
                'penerima_nama' => 'Budi Santoso',
                'penerima_hp' => '08125101999',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Panglima Batur No. 18, Banjarbaru',
                'penerima_lat' => -3.4389100,
                'penerima_lng' => 114.8510200,
                'alamat_tujuan_list' => [
                    ['nama' => 'Budi Santoso', 'hp' => '08125101999', 'area' => 'Banjarbaru', 'alamat' => 'Jl. Panglima Batur No. 18, Banjarbaru', 'lat' => -3.4389100, 'lng' => 114.8510200],
                    ['nama' => 'Kantor Cabang BJB', 'hp' => '08125101998', 'area' => 'Banjarbaru', 'alamat' => 'Jl. RO Ulin No. 5, Banjarbaru', 'lat' => -3.4461000, 'lng' => 114.8265000],
                ],
                'barang' => 'Paket Nasi Kotak (15 pcs)',
                'cod' => 150000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Budi Santoso',
            ],
            [
                'kode' => 'KUSEED102',
                'dibuat' => $nowMs - (65 * $hourMs),
                'selesai_at' => $nowMs - (64 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'shop',
                'jarak_km' => 5.1,
                'berat_list' => '6',
                'daftar_belanja' => "Tepung terigu\nMentega\nGula halus\nTelur\nVanili\nBaking powder",
                'status' => 'selesai',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Toko Berkah Martapura',
                'pengirim_hp' => '08134801102',
                'pengirim_area' => 'Martapura',
                'pengirim_alamat' => 'Jl. Menteri Empat, Martapura',
                'pengirim_lat' => -3.4125100,
                'pengirim_lng' => 114.8489200,
                'penerima_nama' => 'Hendra Wijaya',
                'penerima_hp' => '08134801777',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Trikora, Banjarbaru',
                'penerima_lat' => -3.4310400,
                'penerima_lng' => 114.8287300,
                'barang' => 'Belanja Bahan Kue & Mentega',
                'toko' => 'TB Sumber Rezeki',
                'estimasi_belanja' => 85000,
                'cod' => 85000,
                'sumber_modal' => 'rider',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Hendra Wijaya',
            ],
            [
                'kode' => 'KUSEED103',
                'dibuat' => $nowMs - (52 * $hourMs),
                'selesai_at' => $nowMs - (51 * $hourMs),
                'sumber' => 'kasir',
                'layanan' => 'express',
                'jarak_km' => 6.0,
                'berat_list' => '2',
                'status' => 'selesai',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $kasir->id,
                'pengirim_nama' => 'Loket Kasir Banjarbaru',
                'pengirim_hp' => '08125100000',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Mistar Cokrokusumo, Banjarbaru',
                'pengirim_lat' => -3.4578200,
                'pengirim_lng' => 114.8195100,
                'penerima_nama' => 'Siti Aminah',
                'penerima_hp' => '08125102888',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Komp. Griya Pesona Bhayangkara, Banjarbaru',
                'penerima_lat' => -3.4491200,
                'penerima_lng' => 114.8442100,
                'barang' => 'Dokumen Kontrak & Parcel',
                'cod' => 0,
                'sumber_modal' => 'kantor',
                'bayar' => 'lunas',
                'metode_bayar' => 'Transfer',
                'kasir_metode' => 'Transfer',
                'kasir_diterima' => 20000,
                'kasir_kembali' => 0,
                'diterima_oleh' => 'Siti Aminah',
            ],
            [
                'kode' => 'KUSEED104',
                'dibuat' => $nowMs - (40 * $hourMs),
                'selesai_at' => $nowMs - (39 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 3.5,
                'berat_list' => '5',
                'status' => 'selesai',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller1->id,
                'pengirim_nama' => 'Dapur Banjar Sejahtera',
                'pengirim_hp' => '08125101101',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 33, Banjarbaru',
                'pengirim_lat' => -3.4421500,
                'pengirim_lng' => 114.8312400,
                'penerima_nama' => 'Rina Marlina',
                'penerima_hp' => '08125104111',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. RO Ulin, Banjarbaru',
                'penerima_lat' => -3.4461000,
                'penerima_lng' => 114.8265000,
                'barang' => 'Snack Box Rapat',
                'cod' => 95000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Rina Marlina',
            ],
            [
                'kode' => 'KUSEED105',
                'dibuat' => $nowMs - (28 * $hourMs),
                'selesai_at' => $nowMs - (27 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'express_belanja',
                'jarak_km' => 4.8,
                'berat_list' => '2',
                'daftar_belanja' => "Paracetamol\nVitamin C",
                'status' => 'selesai',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Apotek Sehat Banjarbaru',
                'pengirim_hp' => '08125105222',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 35, Banjarbaru',
                'pengirim_lat' => -3.4402000,
                'pengirim_lng' => 114.8388000,
                'penerima_nama' => 'Ibu Kartini',
                'penerima_hp' => '08125105333',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Rambai, Banjarbaru',
                'penerima_lat' => -3.4480000,
                'penerima_lng' => 114.8412000,
                'barang' => 'Obat & Vitamin',
                'toko' => 'Apotek Kimia Farma BJB',
                'estimasi_belanja' => 65000,
                'cod' => 65000,
                'sumber_modal' => 'rider',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Ibu Kartini',
            ],
            [
                'kode' => 'KUSEED106',
                'dibuat' => $nowMs - (14 * $hourMs),
                'selesai_at' => $nowMs - (13 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 8.0,
                'berat_list' => '4',
                'status' => 'selesai',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller3->id,
                'pengirim_nama' => 'Galeri Sasirangan BJM',
                'pengirim_hp' => '08115008811',
                'pengirim_area' => 'Martapura',
                'pengirim_alamat' => 'Jl. A. Yani Km 39, Martapura',
                'pengirim_lat' => -3.4041000,
                'pengirim_lng' => 114.8561000,
                'penerima_nama' => 'Fauzan Azmi',
                'penerima_hp' => '08115008822',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Guntung Manggis, Banjarbaru',
                'penerima_lat' => -3.4581000,
                'penerima_lng' => 114.8321000,
                'barang' => 'Baju Batik & Kopiah',
                'cod' => 110000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Fauzan Azmi',
            ],
            [
                'kode' => 'KUSEED107',
                'dibuat' => $nowMs - (48 * $hourMs),
                'selesai_at' => $nowMs - (47 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'shop',
                'jarak_km' => 6.5,
                'berat_list' => '12',
                'daftar_belanja' => "Ayam potong\nBawang merah\nBawang putih\nCabai\nJahe\nKunyit",
                'status' => 'selesai',
                'rider_id' => $rider3->id,
                'dibuat_oleh' => $seller1->id,
                'pengirim_nama' => 'Pasar Bauntung Banjarbaru',
                'pengirim_hp' => '08125107001',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. RO Ulin, Loktabat Selatan, Banjarbaru',
                'pengirim_lat' => -3.4521000,
                'pengirim_lng' => 114.8214000,
                'penerima_nama' => 'Chef Arman',
                'penerima_hp' => '08125107002',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Kemuning, Banjarbaru',
                'penerima_lat' => -3.4435000,
                'penerima_lng' => 114.8471000,
                'barang' => 'Belanja Ayam, Bumbu & Sayur',
                'toko' => 'Pasar Bauntung',
                'estimasi_belanja' => 140000,
                'cod' => 140000,
                'sumber_modal' => 'rider',
                'bayar' => 'lunas',
                'metode_bayar' => 'QRIS',
                'diterima_oleh' => 'Chef Arman',
            ],
            [
                'kode' => 'KUSEED108',
                'dibuat' => $nowMs - (30 * $hourMs),
                'selesai_at' => $nowMs - (29 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'express',
                'jarak_km' => 12.0,
                'berat_list' => '5',
                'status' => 'selesai',
                'rider_id' => $rider3->id,
                'dibuat_oleh' => $seller3->id,
                'pengirim_nama' => 'Galeri Sasirangan BJM',
                'pengirim_hp' => '08115008811',
                'pengirim_area' => 'Banjarmasin',
                'pengirim_alamat' => 'Jl. A. Yani Km 5, Banjarmasin',
                'pengirim_lat' => -3.3321000,
                'pengirim_lng' => 114.6152000,
                'penerima_nama' => 'dr. Melisa',
                'penerima_hp' => '08115008833',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Komp. Citra Graha, Banjarbaru',
                'penerima_lat' => -3.4381000,
                'penerima_lng' => 114.7491000,
                'barang' => 'Hampers Kain Tenun',
                'cod' => 0,
                'sumber_modal' => 'kantor',
                'bayar' => 'lunas',
                'metode_bayar' => 'Transfer',
                'diterima_oleh' => 'Satpam Pos 1',
            ],
            [
                'kode' => 'KUSEED109',
                'dibuat' => $nowMs - (18 * $hourMs),
                'selesai_at' => $nowMs - (17 * $hourMs),
                'sumber' => 'online',
                'layanan' => 'shop',
                'jarak_km' => 4.0,
                'berat_list' => '8',
                'daftar_belanja' => "Susu formula\nPopok",
                'status' => 'selesai',
                'rider_id' => $rider3->id,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Minimarket Mitra',
                'pengirim_hp' => '08134809100',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Karang Anyar 2, Banjarbaru',
                'pengirim_lat' => -3.4462000,
                'pengirim_lng' => 114.8371000,
                'penerima_nama' => 'Yuniarti',
                'penerima_hp' => '08134809200',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Kasturi, Landasan Ulin, Banjarbaru',
                'penerima_lat' => -3.4419000,
                'penerima_lng' => 114.7652000,
                'barang' => 'Susu Formula & Popok',
                'toko' => 'Alfamart Karang Anyar',
                'estimasi_belanja' => 125000,
                'cod' => 125000,
                'sumber_modal' => 'rider',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Yuniarti',
            ],
            [
                'kode' => 'KUSEED110',
                'dibuat' => $nowMs - (8 * $hourMs),
                'selesai_at' => $nowMs - (7 * $hourMs),
                'sumber' => 'admin',
                'layanan' => 'reguler',
                'jarak_km' => 5.5,
                'berat_list' => '3',
                'status' => 'selesai',
                'rider_id' => $rider3->id,
                'dibuat_oleh' => $admin->id,
                'pengirim_nama' => 'Kantor Pusat Kuorder',
                'pengirim_hp' => '08125100001',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Pangeran Suriansyah, Banjarbaru',
                'pengirim_lat' => -3.4411000,
                'pengirim_lng' => 114.8432000,
                'penerima_nama' => 'Bagus Setiawan',
                'penerima_hp' => '08125109555',
                'penerima_area' => 'Martapura',
                'penerima_alamat' => 'Jl. Tanjung Rema, Martapura',
                'penerima_lat' => -3.4152000,
                'pengirim_lng' => 114.8475000,
                'barang' => 'Atribut & Jaket Mitra',
                'cod' => 50000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'diterima_oleh' => 'Bagus Setiawan',
            ],
            [
                'kode' => 'KUSEED111',
                'dibuat' => $nowMs - (2 * $hourMs),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 3.8,
                'berat_list' => '3',
                'status' => 'diambil',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller1->id,
                'nama_pemesan' => 'Nadia Putri',
                'hp_pemesan' => '08125103666',
                'pengirim_nama' => 'Dapur Banjar Sejahtera',
                'pengirim_hp' => '08125101101',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 33, Banjarbaru',
                'pengirim_lat' => -3.4421500,
                'pengirim_lng' => 114.8312400,
                'penerima_nama' => 'Nadia Putri',
                'penerima_hp' => '08125103666',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Karang Anyar 1, Banjarbaru',
                'penerima_lat' => -3.4452100,
                'penerima_lng' => 114.8391000,
                'barang' => 'Box Roti & Brownies',
                'cod' => 85000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'rider_lat' => -3.4439000,
                'rider_lng' => 114.8354000,
            ],
            [
                'kode' => 'KUSEED112',
                'dibuat' => $nowMs - (90 * 60 * 1000),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'shop',
                'jarak_km' => 4.6,
                'berat_list' => '5',
                'daftar_belanja' => "Soto Banjar 4 porsi\nKetupat",
                'status' => 'diambil',
                'rider_id' => $rider3->id,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Warung Makan Banjar',
                'pengirim_hp' => '08134806611',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Garuda, Banjarbaru',
                'pengirim_lat' => -3.4488000,
                'pengirim_lng' => 114.8329000,
                'penerima_nama' => 'Reza Pahlevi',
                'penerima_hp' => '08134806622',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Komp. Bumi Cahaya Bintang, Banjarbaru',
                'penerima_lat' => -3.4519000,
                'penerima_lng' => 114.8491000,
                'barang' => 'Pesanan Soto Banjar 4 Porsi',
                'toko' => 'Soto Banjar Bang Amat',
                'estimasi_belanja' => 92000,
                'cod' => 92000,
                'sumber_modal' => 'rider',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
                'rider_lat' => -3.4501000,
                'rider_lng' => 114.8410000,
            ],
            [
                'kode' => 'KUSEED113',
                'dibuat' => $nowMs - (50 * 60 * 1000),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 7.4,
                'berat_list' => '2',
                'status' => 'jemput',
                'rider_id' => $rider1->id,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Toko Berkah Martapura',
                'pengirim_hp' => '08134801102',
                'pengirim_area' => 'Martapura',
                'pengirim_alamat' => 'Jl. A. Yani Km 38, Martapura',
                'pengirim_lat' => -3.4061200,
                'pengirim_lng' => 114.8534100,
                'penerima_nama' => 'Rahman Hakim',
                'penerima_hp' => '08134802555',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Sukamara, Banjarbaru',
                'penerima_lat' => -3.4368000,
                'penerima_lng' => 114.8331200,
                'barang' => 'Kain Sasirangan & Aksesoris',
                'cod' => 0,
                'sumber_modal' => 'kantor',
                'bayar' => 'lunas',
                'metode_bayar' => 'QRIS',
            ],
            [
                'kode' => 'KUSEED114',
                'dibuat' => $nowMs - (35 * 60 * 1000),
                'selesai_at' => null,
                'sumber' => 'kasir',
                'layanan' => 'express',
                'jarak_km' => 5.2,
                'berat_list' => '4',
                'status' => 'ditugaskan',
                'rider_id' => $rider3->id,
                'dibuat_oleh' => $kasir->id,
                'nama_pemesan' => 'Taufik Hidayat',
                'hp_pemesan' => '08125107788',
                'pengirim_nama' => 'Loket Kasir Banjarbaru',
                'pengirim_hp' => '08125100000',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Mistar Cokrokusumo, Banjarbaru',
                'pengirim_lat' => -3.4578200,
                'pengirim_lng' => 114.8195100,
                'penerima_nama' => 'Taufik Hidayat',
                'penerima_hp' => '08125107788',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Sapta Marga, Guntung Payung, Banjarbaru',
                'penerima_lat' => -3.4465000,
                'penerima_lng' => 114.7912000,
                'barang' => 'Sparepart Motor',
                'cod' => 175000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
            ],
            [
                'kode' => 'KUSEED115',
                'dibuat' => $nowMs - (25 * 60 * 1000),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'express',
                'jarak_km' => 9.5,
                'berat_list' => '6',
                'status' => 'baru',
                'rider_id' => null,
                'dibuat_oleh' => $seller1->id,
                'pengirim_nama' => 'Dapur Banjar Sejahtera',
                'pengirim_hp' => '08125101101',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 33, Banjarbaru',
                'pengirim_lat' => -3.4421500,
                'pengirim_lng' => 114.8312400,
                'penerima_nama' => 'Dewi Lestari',
                'penerima_hp' => '08115004444',
                'penerima_area' => 'Banjarmasin',
                'penerima_alamat' => 'Jl. Veteran No. 42, Banjarmasin',
                'penerima_lat' => -3.3210200,
                'penerima_lng' => 114.5998100,
                'barang' => 'Parcel & Hampers',
                'cod' => 120000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
            ],
            [
                'kode' => 'KUSEED116',
                'dibuat' => $nowMs - (15 * 60 * 1000),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'shop',
                'jarak_km' => 3.2,
                'berat_list' => '2',
                'daftar_belanja' => "Roti tawar\nSelai stroberi",
                'status' => 'baru',
                'rider_id' => null,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Toko Roti Banjarbaru',
                'pengirim_hp' => '08125108899',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 34, Banjarbaru',
                'pengirim_lat' => -3.4415000,
                'pengirim_lng' => 114.8351000,
                'penerima_nama' => 'Anisa Rahma',
                'penerima_hp' => '08125108877',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Mentaos Raya, Banjarbaru',
                'penerima_lat' => -3.4375000,
                'penerima_lng' => 114.8421000,
                'barang' => 'Roti Tawar & Selai',
                'toko' => 'Holland Bakery Banjarbaru',
                'estimasi_belanja' => 55000,
                'cod' => 55000,
                'sumber_modal' => 'rider',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
            ],
            [
                'kode' => 'KUSEED117',
                'dibuat' => $nowMs - (8 * 60 * 1000),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 14.5,
                'berat_list' => '11',
                'status' => 'baru',
                'rider_id' => null,
                'dibuat_oleh' => $seller3->id,
                'pengirim_nama' => 'Galeri Sasirangan BJM',
                'pengirim_hp' => '08115008811',
                'pengirim_area' => 'Banjarmasin',
                'pengirim_alamat' => 'Jl. Gatot Subroto, Banjarmasin',
                'pengirim_lat' => -3.3254000,
                'pengirim_lng' => 114.6189000,
                'penerima_nama' => 'H. Abdul Ghani',
                'penerima_hp' => '08134805544',
                'penerima_area' => 'Martapura',
                'penerima_alamat' => 'Jl. Sekumpul, Martapura',
                'penerima_lat' => -3.4178000,
                'penerima_lng' => 114.8531000,
                'barang' => 'Seragam Pengajian (10 Set)',
                'cod' => 250000,
                'sumber_modal' => 'kantor',
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Tunai',
            ],
            [
                'kode' => 'KUSEED118',
                'dibuat' => $nowMs - (5 * $dayMs),
                'selesai_at' => null,
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 3.0,
                'berat_list' => '1',
                'status' => 'batal',
                'rider_id' => null,
                'dibuat_oleh' => $seller2->id,
                'pengirim_nama' => 'Toko Berkah Martapura',
                'pengirim_hp' => '08134801102',
                'pengirim_area' => 'Martapura',
                'pengirim_alamat' => 'Jl. Sekumpul Ujung, Martapura',
                'pengirim_lat' => -3.4189000,
                'pengirim_lng' => 114.8551200,
                'penerima_nama' => 'Andi Saputra',
                'penerima_hp' => '08134809911',
                'penerima_area' => 'Martapura',
                'penerima_alamat' => 'Jl. Pendidikan, Martapura',
                'penerima_lat' => -3.4142000,
                'penerima_lng' => 114.8461000,
                'barang' => 'Perlengkapan Rumah',
                'cod' => 0,
                'sumber_modal' => 'kantor',
                'bayar' => 'lunas',
                'metode_bayar' => 'Tunai',
                'alasan_batal' => 'Pelanggan menunda jadwal pengiriman.',
            ],
        ];

        $tariffCalc = app(TariffCalculatorService::class);
        $hasSumberModal = Schema::hasColumn('orders', 'sumber_modal');
        $hasJemputList = Schema::hasColumn('orders', 'titik_jemput_list');
        $hasTujuanList = Schema::hasColumn('orders', 'alamat_tujuan_list');

        $createdOrders = [];
        foreach ($orderSpecs as $spec) {
            $titikJemputList = $spec['titik_jemput_list'] ?? [];
            $alamatTujuanList = $spec['alamat_tujuan_list'] ?? [];

            $ongkir = $tariffCalc->hitungOngkir($setting, [
                'layanan' => (string) $spec['layanan'],
                'jarak_km' => (float) $spec['jarak_km'],
                'berat_list' => (string) ($spec['berat_list'] ?? '1'),
                'daftar_belanja' => (string) ($spec['daftar_belanja'] ?? ''),
                'titik_jemput_list' => $titikJemputList,
                'alamat_tujuan_list' => $alamatTujuanList,
                'titik_tambahan' => ! empty($spec['titik_tambahan']),
                'titik_km' => (float) ($spec['titik_km'] ?? 0),
            ]);

            $pendapatan = $spec['status'] === 'selesai'
                ? (int) round($ongkir * $komisiPersen / 100)
                : 0;

            $logWaktu = ['baru' => $spec['dibuat']];
            if (! empty($spec['rider_id'])) {
                $logWaktu['ditugaskan'] = $spec['dibuat'] + 120000;
                if (in_array($spec['status'], ['jemput', 'diambil', 'selesai'], true)) {
                    $logWaktu['jemput'] = $spec['dibuat'] + 300000;
                }
            }
            if ($spec['status'] === 'diambil') {
                $logWaktu['diambil'] = $spec['dibuat'] + 900000;
            }
            if ($spec['status'] === 'selesai' && ! empty($spec['selesai_at'])) {
                $logWaktu['diambil'] = $spec['dibuat'] + 900000;
                $logWaktu['selesai'] = $spec['selesai_at'];
            }
            if ($spec['status'] === 'batal') {
                $logWaktu['batal'] = $spec['dibuat'] + 600000;
            }

            $pengirimLat = $spec['pengirim_lat'] ?? null;
            $pengirimLng = $spec['pengirim_lng'] ?? null;
            $pengirimMapsUrl = ($pengirimLat !== null && $pengirimLng !== null)
                ? "https://www.google.com/maps/search/?api=1&query={$pengirimLat},{$pengirimLng}"
                : null;

            $penerimaLat = $spec['penerima_lat'] ?? null;
            $penerimaLng = $spec['penerima_lng'] ?? null;
            $penerimaMapsUrl = ($penerimaLat !== null && $penerimaLng !== null)
                ? "https://www.google.com/maps/search/?api=1&query={$penerimaLat},{$penerimaLng}"
                : null;

            $riderLat = $spec['rider_lat'] ?? null;
            $riderLng = $spec['rider_lng'] ?? null;
            $riderMapsUrl = ($riderLat !== null && $riderLng !== null)
                ? "https://www.google.com/maps/search/?api=1&query={$riderLat},{$riderLng}"
                : null;

            $payload = [
                'dibuat' => $spec['dibuat'],
                'sumber' => $spec['sumber'],
                'layanan' => $spec['layanan'],
                'jarak_km' => $spec['jarak_km'],
                'berat_list' => $spec['berat_list'] ?? '1',
                'status' => $spec['status'],
                'rider_id' => $spec['rider_id'] ?? null,
                'dibuat_oleh' => $spec['dibuat_oleh'] ?? null,
                'nama_pemesan' => $spec['nama_pemesan'] ?? $spec['pengirim_nama'],
                'hp_pemesan' => $spec['hp_pemesan'] ?? $spec['pengirim_hp'],
                'email_pemesan' => $spec['email_pemesan'] ?? null,
                'catatan_pemesan' => $spec['catatan_pemesan'] ?? null,
                'pengirim_nama' => $spec['pengirim_nama'],
                'pengirim_hp' => $spec['pengirim_hp'],
                'pengirim_area' => $spec['pengirim_area'],
                'pengirim_alamat' => $spec['pengirim_alamat'],
                'pengirim_maps_url' => $pengirimMapsUrl,
                'pengirim_lat' => $pengirimLat,
                'pengirim_lng' => $pengirimLng,
                'penerima_nama' => $spec['penerima_nama'],
                'penerima_hp' => $spec['penerima_hp'],
                'penerima_area' => $spec['penerima_area'],
                'penerima_alamat' => $spec['penerima_alamat'],
                'penerima_maps_url' => $penerimaMapsUrl,
                'penerima_lat' => $penerimaLat,
                'penerima_lng' => $penerimaLng,
                'barang' => $spec['barang'],
                'toko' => $spec['toko'] ?? '',
                'estimasi_belanja' => (int) ($spec['estimasi_belanja'] ?? 0),
                'is_kue' => false,
                'is_kaca' => false,
                'cod' => (int) ($spec['cod'] ?? 0),
                'ongkir' => $ongkir,
                'ongkir_sistem' => $ongkir,
                'ongkir_dikonfirmasi' => true,
                'pendapatan_rider' => $pendapatan,
                'bayar' => $spec['bayar'],
                'metode_bayar' => $spec['metode_bayar'],
                'kasir_metode' => $spec['kasir_metode'] ?? null,
                'kasir_diterima' => $spec['kasir_diterima'] ?? null,
                'kasir_kembali' => $spec['kasir_kembali'] ?? null,
                'diterima_oleh' => $spec['diterima_oleh'] ?? null,
                'alasan_batal' => $spec['alasan_batal'] ?? null,
                'rider_lat' => $riderLat,
                'rider_lng' => $riderLng,
                'rider_maps_url' => $riderMapsUrl,
                'rider_lokasi_update_at' => $riderMapsUrl ? ($nowMs - (10 * 60 * 1000)) : null,
                'log_waktu' => $logWaktu,
            ];

            if ($hasSumberModal) {
                $payload['sumber_modal'] = $spec['sumber_modal'] ?? 'kantor';
            }
            if ($hasJemputList && $titikJemputList !== []) {
                $payload['titik_jemput_list'] = $titikJemputList;
            }
            if ($hasTujuanList && $alamatTujuanList !== []) {
                $payload['alamat_tujuan_list'] = $alamatTujuanList;
            }

            if (Schema::hasTable('orders')) {
                $payload = array_filter(
                    $payload,
                    static fn (string $col): bool => Schema::hasColumn('orders', $col),
                    ARRAY_FILTER_USE_KEY
                );
            }

            $createdOrders[$spec['kode']] = Order::updateOrCreate(['kode' => $spec['kode']], $payload);
        }

        // 5. Histori Setoran awal (di-reconcile memakai RiderBalanceService)
        Setoran::whereIn('rider_id', [$rider1->id, $rider2->id, $rider3->id])->delete();
        $batasPeriode = $nowMs - (4 * $dayMs);

        /** @var RiderBalanceService $balanceService */
        $balanceService = app(RiderBalanceService::class);
        $allOrders = Order::all();

        foreach ([$rider1->id, $rider3->id] as $riderId) {
            $saldo = $balanceService->hitungSaldo($riderId, $allOrders, collect());
            Setoran::create([
                'rider_id' => $riderId,
                'oleh_admin' => $admin->id,
                'jumlah' => (int) ($saldo['net'] ?? 0),
                'cod' => (int) ($saldo['cod'] ?? 0),
                'ongkir' => (int) ($saldo['ong'] ?? 0),
                'hak_rider' => (int) ($saldo['hak'] ?? 0),
                'jumlah_order' => (int) ($saldo['n'] ?? 0),
                'waktu' => $batasPeriode,
                'sampai' => $batasPeriode,
            ]);
        }

        // 6. Contoh Chat pada Order Aktif
        if (! empty($createdOrders['KUSEED111']) && Schema::hasTable('order_messages')) {
            $o111 = $createdOrders['KUSEED111'];
            OrderMessage::where('order_id', $o111->id)->delete();

            OrderMessage::create([
                'order_id' => $o111->id,
                'sender_user_id' => $seller1->id,
                'sender_role' => 'seller',
                'sender_name' => $seller1->name,
                'pesan' => 'Barang sudah di-box rapi, mohon bawa pelan-pelan ya kak.',
                'dikirim_at' => $nowMs - (70 * 60 * 1000),
            ]);

            OrderMessage::create([
                'order_id' => $o111->id,
                'sender_user_id' => $riderUser1->id,
                'sender_role' => 'rider',
                'sender_name' => $rider1->nama,
                'pesan' => 'Siap kak, barang sudah saya bawa menuju alamat penerima.',
                'dikirim_at' => $nowMs - (60 * 60 * 1000),
            ]);
        }

        if (! empty($createdOrders['KUSEED112']) && Schema::hasTable('order_messages')) {
            $o112 = $createdOrders['KUSEED112'];
            OrderMessage::where('order_id', $o112->id)->delete();

            OrderMessage::create([
                'order_id' => $o112->id,
                'sender_user_id' => $riderUser3->id,
                'sender_role' => 'rider',
                'sender_name' => $rider3->nama,
                'pesan' => 'Soto sudah saya bayarkan dulu Rp92.000 di warung ya kak, otw antar.',
                'dikirim_at' => $nowMs - (40 * 60 * 1000),
            ]);
        }

        // 7. Contoh Chat Seller ke Admin
        if (Schema::hasTable('admin_chats')) {
            $guestToken = 'seed_seller_banjarbaru_01';
            AdminChat::where('guest_token', $guestToken)->delete();

            AdminChat::create([
                'guest_token' => $guestToken,
                'sender_name' => $seller1->name,
                'sender_role' => 'seller',
                'sender_user_id' => $seller1->id,
                'pesan' => 'Halo admin, kalau pesan layanan belanja apakah kurir bisa talangin dulu?',
                'dikirim_at' => $nowMs - (30 * 60 * 1000),
            ]);

            AdminChat::create([
                'guest_token' => $guestToken,
                'sender_name' => $admin->name,
                'sender_role' => 'admin',
                'sender_user_id' => $admin->id,
                'pesan' => 'Bisa kak, untuk belanja di bawah Rp200.000 kurir bisa talangin dulu atau pakai modal kantor.',
                'dikirim_at' => $nowMs - (25 * 60 * 1000),
            ]);
        }
    }
}