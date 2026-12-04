<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Rider;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = (int) round(microtime(true) * 1000);
        $hour = 3600 * 1000;
        $day = 24 * $hour;

        // 1. Pengaturan Tarif & Komisi Operasional
        Setting::updateOrCreate(
            ['id' => 1],
            [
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
                'kue' => 5000,
                'kaca' => 5000,
                'komisi' => 80,
            ]
        );

        // 2. Akun Pengguna (Admin, Kasir, Seller Kontrak, Rider, dan Pending)
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@kuorder.id'],
            [
                'name' => 'Admin Operasional Kuorder',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_verified' => true,
            ]
        );

        $kasirUser = User::updateOrCreate(
            ['email' => 'kasir@kuorder.id'],
            [
                'name' => 'Nadia (Kasir Loket)',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'is_verified' => true,
            ]
        );

        $sellerUser = User::updateOrCreate(
            ['email' => 'seller@kuorder.id'],
            [
                'name' => 'Dapur & Toko Mitra Banjarbaru',
                'password' => Hash::make('password123'),
                'role' => 'seller',
                'is_verified' => true,
            ]
        );

        $rider1User = User::updateOrCreate(
            ['email' => 'rider1@kuorder.id'],
            [
                'name' => 'Rizky Pratama',
                'password' => Hash::make('password123'),
                'role' => 'rider',
                'is_verified' => true,
            ]
        );

        $rider2User = User::updateOrCreate(
            ['email' => 'rider2@kuorder.id'],
            [
                'name' => 'Fajar Hidayat',
                'password' => Hash::make('password123'),
                'role' => 'rider',
                'is_verified' => true,
            ]
        );

        $rider3User = User::updateOrCreate(
            ['email' => 'rider3@kuorder.id'],
            [
                'name' => 'Bayu Saputra',
                'password' => Hash::make('password123'),
                'role' => 'rider',
                'is_verified' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'calon.rider@kuorder.id'],
            [
                'name' => 'Dimas Kurniawan',
                'password' => Hash::make('password123'),
                'role' => 'rider',
                'is_verified' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'calon.seller@kuorder.id'],
            [
                'name' => 'Kopi & Roti Martapura',
                'password' => Hash::make('password123'),
                'role' => 'seller',
                'is_verified' => false,
            ]
        );

        // 3. Profil Rider Aktif
        $rider1 = Rider::updateOrCreate(
            ['user_id' => $rider1User->id],
            [
                'nama' => 'Rizky Pratama',
                'hp' => '081251001122',
                'kendaraan' => 'Motor',
                'plat' => 'DA 6412 BJI',
                'area' => 'Banjarbaru',
                'online' => true,
                'daftar' => $now - (25 * $day),
                'terakhir' => $now - (10 * 60 * 1000),
            ]
        );

        $rider2 = Rider::updateOrCreate(
            ['user_id' => $rider2User->id],
            [
                'nama' => 'Fajar Hidayat',
                'hp' => '081348002233',
                'kendaraan' => 'Motor',
                'plat' => 'DA 5190 TAZ',
                'area' => 'Banjarmasin',
                'online' => true,
                'daftar' => $now - (18 * $day),
                'terakhir' => $now - (25 * 60 * 1000),
            ]
        );

        $rider3 = Rider::updateOrCreate(
            ['user_id' => $rider3User->id],
            [
                'nama' => 'Bayu Saputra',
                'hp' => '085249003344',
                'kendaraan' => 'Mobil',
                'plat' => 'DA 1827 KAC',
                'area' => 'Martapura',
                'online' => false,
                'daftar' => $now - (10 * $day),
                'terakhir' => $now - (2 * $day),
            ]
        );

        // 4. Data Order Layanan Customer (Beragam Status, Layanan, & Area)
        $ordersData = [
            [
                'kode' => 'KU1001A',
                'dibuat' => $now - (3 * $hour),
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 4.8,
                'berat_list' => '2',
                'status' => 'selesai',
                'dibuat_oleh' => $sellerUser->id,
                'rider_id' => $rider1->id,
                'pengirim_nama' => 'Toko Kue Mama Banjarbaru',
                'pengirim_hp' => '08115011221',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Panglima Batur No. 14, Loktabat Utara',
                'pengirim_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.440452,114.832110',
                'pengirim_lat' => -3.440452,
                'pengirim_lng' => 114.832110,
                'penerima_nama' => 'Siti Rahmah',
                'penerima_hp' => '08125533441',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Komp. Griya Pesona Bhayangkara Blok C5, Guntung Manggis',
                'penerima_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.462310,114.801240',
                'penerima_lat' => -3.462310,
                'penerima_lng' => 114.801240,
                'barang' => 'Box Kue Bolu & Brownies',
                'is_kue' => true,
                'is_kaca' => false,
                'catatan' => 'Jangan ditumpuk barang berat, hubungi WA saat sampai gerbang.',
                'cod' => 0,
                'ongkir' => 15000,
                'ongkir_sistem' => 15000,
                'ongkir_dikonfirmasi' => true,
                'pendapatan_rider' => 12000,
                'diterima_oleh' => 'Siti Rahmah',
                'bayar' => 'lunas',
                'metode_bayar' => 'QRIS',
                'log_waktu' => [
                    'baru' => $now - (3 * $hour),
                    'ditugaskan' => $now - (2 * $hour) - (50 * 60 * 1000),
                    'jemput' => $now - (2 * $hour) - (35 * 60 * 1000),
                    'diambil' => $now - (2 * $hour) - (15 * 60 * 1000),
                    'selesai' => $now - (1 * $hour) - (45 * 60 * 1000),
                ],
            ],
            [
                'kode' => 'KU1002B',
                'dibuat' => $now - (2 * $hour),
                'sumber' => 'online',
                'layanan' => 'express_belanja',
                'jarak_km' => 6.4,
                'berat_list' => '3',
                'status' => 'diambil',
                'dibuat_oleh' => null,
                'rider_id' => $rider1->id,
                'pengirim_nama' => 'Aulia Putri',
                'pengirim_hp' => '08215499881',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. A. Yani Km 33.5, Komet',
                'pengirim_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.445120,114.828900',
                'pengirim_lat' => -3.445120,
                'pengirim_lng' => 114.828900,
                'penerima_nama' => 'Aulia Putri',
                'penerima_hp' => '08215499881',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Trikora No. 88, Landasan Ulin Tengah',
                'penerima_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.457880,114.775120',
                'penerima_lat' => -3.457880,
                'penerima_lng' => 114.775120,
                'barang' => 'Belanja Bahan Masak & Minuman',
                'toko' => 'Swalayan Mitra Banjarbaru',
                'daftar_belanja' => "Beras 2kg\nMinyak goreng pouch 1L\nTelur ayam 1kg\nGula pasir 1kg",
                'estimasi_belanja' => 85000,
                'jika_kosong' => 'Hubungi customer lewat chat/WA',
                'catatan' => 'Nota belanja difoto dan ditagihkan ke penerima.',
                'cod' => 85000,
                'ongkir' => 20500,
                'ongkir_sistem' => 20500,
                'ongkir_dikonfirmasi' => true,
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Bayar di tujuan',
                'log_waktu' => [
                    'baru' => $now - (2 * $hour),
                    'jemput' => $now - (1 * $hour) - (40 * 60 * 1000),
                    'diambil' => $now - (1 * $hour) - (10 * 60 * 1000),
                ],
            ],
            [
                'kode' => 'KU1003C',
                'dibuat' => $now - (90 * 60 * 1000),
                'sumber' => 'online',
                'layanan' => 'express',
                'jarak_km' => 12.5,
                'berat_list' => '1.5',
                'status' => 'jemput',
                'dibuat_oleh' => null,
                'rider_id' => $rider2->id,
                'pengirim_nama' => 'Budi Santoso',
                'pengirim_hp' => '08534877661',
                'pengirim_area' => 'Banjarmasin',
                'pengirim_alamat' => 'Jl. Pangeran Antasari No. 41, Banjarmasin Tengah',
                'pengirim_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.324910,114.594120',
                'pengirim_lat' => -3.324910,
                'pengirim_lng' => 114.594120,
                'penerima_nama' => 'Hendra Wijaya',
                'penerima_hp' => '08135122990',
                'penerima_area' => 'Sekitarnya (Gambut, Landasan Ulin, Kertak Hanyar, dll.)',
                'penerima_alamat' => 'Jl. A. Yani Km 11.5, Kertak Hanyar',
                'penerima_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.388740,114.661230',
                'penerima_lat' => -3.388740,
                'penerima_lng' => 114.661230,
                'barang' => 'Dokumen Kontrak & Flashdisk',
                'catatan' => 'Segera antar sebelum jam tutup kantor.',
                'cod' => 0,
                'ongkir' => 36250,
                'ongkir_sistem' => 36250,
                'ongkir_dikonfirmasi' => true,
                'bayar' => 'lunas',
                'metode_bayar' => 'Transfer',
                'log_waktu' => [
                    'baru' => $now - (90 * 60 * 1000),
                    'ditugaskan' => $now - (75 * 60 * 1000),
                    'jemput' => $now - (55 * 60 * 1000),
                ],
            ],
            [
                'kode' => 'KU1004D',
                'dibuat' => $now - (45 * 60 * 1000),
                'sumber' => 'online',
                'layanan' => 'reguler',
                'jarak_km' => 7.2,
                'berat_list' => '4',
                'status' => 'ditugaskan',
                'dibuat_oleh' => $sellerUser->id,
                'rider_id' => $rider1->id,
                'pengirim_nama' => 'Dapur & Toko Mitra Banjarbaru',
                'pengirim_hp' => '08115011222',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. RO Ulin No. 19, Banjarbaru Selatan',
                'pengirim_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.451980,114.835410',
                'pengirim_lat' => -3.451980,
                'pengirim_lng' => 114.835410,
                'penerima_nama' => 'Rina Marlina',
                'penerima_hp' => '08524911882',
                'penerima_area' => 'Martapura',
                'penerima_alamat' => 'Jl. Sekumpul Ujung Gang Melati No. 7, Martapura',
                'penerima_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.418910,114.855420',
                'penerima_lat' => -3.418910,
                'penerima_lng' => 114.855420,
                'barang' => 'Toples Sambal & Kerupuk',
                'is_kaca' => true,
                'catatan' => 'Ada toples kaca, mohon hati-hati di jalan berlubang.',
                'cod' => 65000,
                'ongkir' => 17200,
                'ongkir_sistem' => 17200,
                'ongkir_dikonfirmasi' => true,
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Bayar di tujuan',
                'log_waktu' => [
                    'baru' => $now - (45 * 60 * 1000),
                    'ditugaskan' => $now - (25 * 60 * 1000),
                ],
            ],
            [
                'kode' => 'KU1005E',
                'dibuat' => $now - (20 * 60 * 1000),
                'sumber' => 'online',
                'layanan' => 'shop',
                'jarak_km' => 5.1,
                'berat_list' => '2',
                'status' => 'baru',
                'dibuat_oleh' => null,
                'rider_id' => null,
                'pengirim_nama' => 'Mochammad Rizky',
                'pengirim_hp' => '08125166778',
                'pengirim_area' => 'Banjarbaru',
                'pengirim_alamat' => 'Jl. Karang Anyar 1 No. 22, Loktabat Selatan',
                'pengirim_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.459120,114.821350',
                'pengirim_lat' => -3.459120,
                'pengirim_lng' => 114.821350,
                'penerima_nama' => 'Mochammad Rizky',
                'penerima_hp' => '08125166778',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Karang Anyar 1 No. 22, Loktabat Selatan',
                'penerima_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.459120,114.821350',
                'penerima_lat' => -3.459120,
                'penerima_lng' => 114.821350,
                'barang' => 'Belanja Apotek & Kebutuhan Harian',
                'toko' => 'Apotek & Minimarket A. Yani Km 35',
                'daftar_belanja' => "Madu murni 1 botol\nVitamin C\nTisu wajah 2 pack",
                'estimasi_belanja' => 92000,
                'jika_kosong' => 'Ambil merek sejenis',
                'catatan' => 'Rumah pagar hitam.',
                'cod' => 92000,
                'ongkir' => 11000,
                'ongkir_sistem' => 11000,
                'ongkir_dikonfirmasi' => true,
                'bayar' => 'tunai_kurir',
                'metode_bayar' => 'Bayar di tujuan',
                'log_waktu' => [
                    'baru' => $now - (20 * 60 * 1000),
                ],
            ],
            [
                'kode' => 'KU1006F',
                'dibuat' => $now - (1 * $day) - (2 * $hour),
                'sumber' => 'kasir',
                'layanan' => 'reguler',
                'jarak_km' => 8.5,
                'berat_list' => '5',
                'status' => 'selesai',
                'dibuat_oleh' => $kasirUser->id,
                'rider_id' => $rider2->id,
                'pengirim_nama' => 'Toko Elektronik Jaya',
                'pengirim_hp' => '08115090123',
                'pengirim_area' => 'Banjarmasin',
                'pengirim_alamat' => 'Jl. Lambung Mangkurat No. 55, Banjarmasin',
                'penerima_nama' => 'Dewi Lestari',
                'penerima_hp' => '08534912345',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Mistar Cokrokusumo No. 102, Cempaka',
                'barang' => 'Kipas Angin Meja & Kabel Roll',
                'catatan' => 'Order masuk via kasir loket.',
                'cod' => 0,
                'ongkir' => 18500,
                'ongkir_sistem' => 18500,
                'ongkir_dikonfirmasi' => true,
                'pendapatan_rider' => 14800,
                'diterima_oleh' => 'Dewi Lestari',
                'bayar' => 'lunas',
                'metode_bayar' => 'Tunai',
                'kasir_metode' => 'Tunai',
                'kasir_diterima' => 20000,
                'kasir_kembali' => 1500,
                'log_waktu' => [
                    'baru' => $now - (1 * $day) - (2 * $hour),
                    'ditugaskan' => $now - (1 * $day) - (1 * $hour) - (45 * 60 * 1000),
                    'jemput' => $now - (1 * $day) - (1 * $hour) - (20 * 60 * 1000),
                    'diambil' => $now - (1 * $day) - (50 * 60 * 1000),
                    'selesai' => $now - (1 * $day) - (15 * 60 * 1000),
                ],
            ],
            [
                'kode' => 'KU1007G',
                'dibuat' => $now - (2 * $day),
                'sumber' => 'online',
                'layanan' => 'express',
                'jarak_km' => 5.4,
                'berat_list' => '1',
                'status' => 'batal',
                'dibuat_oleh' => null,
                'rider_id' => $rider3->id,
                'pengirim_nama' => 'Yusuf Hakim',
                'pengirim_hp' => '08125199001',
                'pengirim_area' => 'Martapura',
                'pengirim_alamat' => 'Jl. Menteri Empat No. 12, Martapura',
                'penerima_nama' => 'Lina Anggraini',
                'penerima_hp' => '08215400119',
                'penerima_area' => 'Banjarbaru',
                'penerima_alamat' => 'Jl. Pangeran Suriansyah No. 30, Banjarbaru',
                'barang' => 'Undangan Cetak',
                'alasan_batal' => 'Pengirim membatalkan karena jadwal acara digeser.',
                'cod' => 0,
                'ongkir' => 18500,
                'ongkir_sistem' => 18500,
                'ongkir_dikonfirmasi' => true,
                'bayar' => 'lunas',
                'metode_bayar' => 'QRIS',
                'log_waktu' => [
                    'baru' => $now - (2 * $day),
                    'batal' => $now - (2 * $day) + (20 * 60 * 1000),
                ],
            ],
        ];

        $orderModels = [];
        foreach ($ordersData as $item) {
            $kode = $item['kode'];
            unset($item['kode']);
            $orderModels[$kode] = Order::updateOrCreate(['kode' => $kode], $item);
        }

        // 5. Riwayat Percakapan Chat Customer & Rider
        $chats = [
            [
                'kode' => 'KU1002B',
                'sender_user' => null,
                'sender_role' => 'pelanggan',
                'sender_name' => 'Aulia Putri',
                'pesan' => 'Kak, kalau minyak goreng pouch 1L habis boleh diganti kemasan botol 1L ya.',
                'dikirim_at' => $now - (1 * $hour) - (30 * 60 * 1000),
            ],
            [
                'kode' => 'KU1002B',
                'sender_user' => $rider1User->id,
                'sender_role' => 'rider',
                'sender_name' => 'Rizky Pratama',
                'pesan' => 'Siap kak, sudah saya ambilkan yang botol 1L dan semua item lengkap. OTW ke Landasan Ulin Tengah.',
                'dikirim_at' => $now - (1 * $hour) - (5 * 60 * 1000),
            ],
            [
                'kode' => 'KU1003C',
                'sender_user' => $rider2User->id,
                'sender_role' => 'rider',
                'sender_name' => 'Fajar Hidayat',
                'pesan' => 'Permisi pak, saya sedang menuju titik jemput di Jl. Pangeran Antasari.',
                'dikirim_at' => $now - (50 * 60 * 1000),
            ],
            [
                'kode' => 'KU1003C',
                'sender_user' => null,
                'sender_role' => 'pelanggan',
                'sender_name' => 'Budi Santoso',
                'pesan' => 'Baik mas, berkasnya sudah siap di meja depan rumah.',
                'dikirim_at' => $now - (42 * 60 * 1000),
            ],
        ];

        foreach ($chats as $c) {
            $ord = $orderModels[$c['kode']] ?? null;
            if (! $ord) {
                continue;
            }

            OrderMessage::firstOrCreate(
                [
                    'order_id' => $ord->id,
                    'sender_role' => $c['sender_role'],
                    'pesan' => $c['pesan'],
                    'dikirim_at' => $c['dikirim_at'],
                ],
                [
                    'sender_user_id' => $c['sender_user'],
                    'sender_name' => $c['sender_name'],
                ]
            );
        }

        // 6. Riwayat Setoran Rider
        $setorans = [
            [
                'rider_id' => $rider1->id,
                'oleh_admin' => $adminUser->id,
                'jumlah' => 10000,
                'cod' => 0,
                'ongkir' => 15000,
                'hak_rider' => 12000,
                'jumlah_order' => 1,
                'waktu' => $now - (1 * $day),
                'sampai' => $now - (1 * $day) + (15 * 60 * 1000),
            ],
            [
                'rider_id' => $rider2->id,
                'oleh_admin' => $adminUser->id,
                'jumlah' => 12000,
                'cod' => 0,
                'ongkir' => 18500,
                'hak_rider' => 14800,
                'jumlah_order' => 1,
                'waktu' => $now - (18 * $hour),
                'sampai' => $now - (18 * $hour) + (15 * 60 * 1000),
            ],
        ];

        foreach ($setorans as $s) {
            Setoran::firstOrCreate(
                [
                    'rider_id' => $s['rider_id'],
                    'jumlah' => $s['jumlah'],
                    'waktu' => $s['waktu'],
                ],
                [
                    'oleh_admin' => $s['oleh_admin'],
                    'cod' => $s['cod'],
                    'ongkir' => $s['ongkir'],
                    'hak_rider' => $s['hak_rider'],
                    'jumlah_order' => $s['jumlah_order'],
                    'sampai' => $s['sampai'],
                ]
            );
        }
    }
}
