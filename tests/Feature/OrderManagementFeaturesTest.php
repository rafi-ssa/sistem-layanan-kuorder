<?php

use App\Models\Order;
use App\Models\Rider;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function makeKuorderUser(string $role, bool $verified = true, ?string $email = null): User
{
    return User::factory()->create([
        'email' => $email ?? fake()->unique()->safeEmail(),
        'role' => $role,
        'is_verified' => $verified,
    ]);
}

function makeKuorderRider(User $user, array $overrides = []): Rider
{
    $payload = array_merge([
        'nama' => $user->name,
        'hp' => '081234567890',
        'kendaraan' => 'Motor',
        'plat' => 'DA 1234 KU',
        'area' => 'Banjarbaru',
        'online' => true,
        'daftar' => 1700000000000,
    ], $overrides);

    if (Schema::hasColumn('riders', 'user_id')) {
        $payload['user_id'] = $user->id;
    }

    return Rider::create($payload);
}

function makeKuorderOrder(array $overrides = []): Order
{
    return Order::create(array_merge([
        'kode' => 'KU'.strtoupper(fake()->bothify('????##')),
        'dibuat' => 1700000000000,
        'sumber' => 'online',
        'layanan' => 'reguler',
        'jarak_km' => 4.5,
        'berat_list' => '1',
        'status' => 'baru',
        'pengirim_nama' => 'Budi Pengirim',
        'pengirim_hp' => '08111111111',
        'pengirim_area' => 'Banjarbaru',
        'pengirim_alamat' => 'Jl. Panglima Batur No. 1',
        'penerima_nama' => 'Siti Penerima',
        'penerima_hp' => '08222222222',
        'penerima_area' => 'Martapura',
        'penerima_alamat' => 'Jl. Sekumpul No. 2',
        'barang' => 'Paket Dokumen',
        'ongkir' => 10000,
        'ongkir_sistem' => 10000,
        'ongkir_dikonfirmasi' => true,
        'bayar' => 'tunai_kurir',
        'metode_bayar' => 'Bayar di tujuan',
        'log_waktu' => ['baru' => 1700000000000],
    ], $overrides));
}

test('admin dapat mengalihkan order aktif ke rider lain dan mencatat log', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $rider1 = makeKuorderRider(makeKuorderUser('rider'), ['nama' => 'Rider Satu', 'plat' => 'DA 1111 AA']);
    $rider2 = makeKuorderRider(makeKuorderUser('rider'), ['nama' => 'Rider Dua', 'plat' => 'DA 2222 BB']);

    $order = makeKuorderOrder([
        'status' => 'jemput',
        'rider_id' => $rider1->id,
    ]);

    $response = $this->actingAs($admin)->post(route('orders.alihkan', $order->id), [
        'rider_id' => $rider2->id,
        'alasan' => 'Ban motor rider pertama bocor',
    ]);

    $response->assertRedirect();

    $order->refresh();
    expect($order->rider_id)->toBe($rider2->id)
        ->and($order->status)->toBe('ditugaskan')
        ->and($order->catatan_admin)->toContain('Rider Satu')
        ->and($order->catatan_admin)->toContain('Rider Dua')
        ->and($order->catatan_admin)->toContain('Ban motor rider pertama bocor')
        ->and($order->log_waktu)->toHaveKey('dialihkan');
});

test('rider tidak dapat mengalihkan order ke rider lain, hanya admin yang berwenang', function () {
    $riderUser1 = makeKuorderUser('rider');
    $riderUser2 = makeKuorderUser('rider');
    $riderUser3 = makeKuorderUser('rider');

    $rider1 = makeKuorderRider($riderUser1, ['nama' => 'Rider Pemegang', 'plat' => 'DA 3101 AA']);
    $rider2 = makeKuorderRider($riderUser2, ['nama' => 'Rider Tujuan', 'plat' => 'DA 3102 BB']);
    makeKuorderRider($riderUser3, ['nama' => 'Rider Asing', 'plat' => 'DA 3103 CC']);

    $order = makeKuorderOrder([
        'status' => 'diambil',
        'rider_id' => $rider1->id,
    ]);

    $this->actingAs($riderUser3)->post(route('orders.alihkan', $order->id), [
        'rider_id' => $rider2->id,
    ])->assertForbidden();

    $this->actingAs($riderUser1)->post(route('orders.alihkan', $order->id), [
        'rider_id' => $rider2->id,
        'alasan' => 'Estafet area Martapura',
    ])->assertForbidden();

    $order->refresh();
    expect($order->rider_id)->toBe($rider1->id)
        ->and($order->status)->toBe('diambil');
});

test('order selesai atau batal tidak dapat dialihkan', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $rider1 = makeKuorderRider(makeKuorderUser('rider'), ['plat' => 'DA 4101 AA']);
    $rider2 = makeKuorderRider(makeKuorderUser('rider'), ['plat' => 'DA 4102 BB']);

    $order = makeKuorderOrder([
        'status' => 'selesai',
        'rider_id' => $rider1->id,
    ]);

    $this->actingAs($admin)->post(route('orders.alihkan', $order->id), [
        'rider_id' => $rider2->id,
    ])->assertRedirect();

    $order->refresh();
    expect($order->rider_id)->toBe($rider1->id)
        ->and($order->status)->toBe('selesai');
});

test('profil rider tidak ditampilkan secara umum di form pesan, tetapi tampil saat melacak pesanan dan di riwayat seller', function () {
    $seller = makeKuorderUser('seller');
    $riderUser = makeKuorderUser('rider');
    $rider = makeKuorderRider($riderUser, [
        'nama' => 'Rizky Pratama',
        'hp' => '081251001122',
        'kendaraan' => 'Motor',
        'plat' => 'DA 6412 BJI',
        'area' => 'Banjarbaru',
        'online' => true,
    ]);

    makeKuorderOrder([
        'kode' => 'KU9988AA',
        'status' => 'jemput',
        'rider_id' => $rider->id,
        'dibuat_oleh' => $seller->id,
        'pengirim_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.440452,114.832110',
        'pengirim_lat' => -3.440452,
        'pengirim_lng' => 114.832110,
        'penerima_maps_url' => 'https://www.google.com/maps/search/?api=1&query=-3.418910,114.855420',
        'penerima_lat' => -3.418910,
        'penerima_lng' => 114.855420,
    ]);

    $this->get(route('kuorder.app', ['tab' => 'pesan']))
        ->assertOk()
        ->assertDontSee('Profil Rider Online')
        ->assertDontSee('Rizky Pratama')
        ->assertDontSee('DA 6412 BJI');

    $this->get(route('kuorder.app', ['tab' => 'lacak', 'kode' => 'KU9988AA']))
        ->assertOk()
        ->assertSee('Profil Rider')
        ->assertSee('Rizky Pratama')
        ->assertSee('DA 6412 BJI')
        ->assertSee('081251001122')
        ->assertSee('Buka Maps Jemput')
        ->assertSee('Buka Maps Antar')
        ->assertSee('-3.44045, 114.83211');

    $this->actingAs($seller)
        ->get(route('kuorder.app', ['role' => 'seller', 'tab' => 'riwayat']))
        ->assertOk()
        ->assertSee('Profil Rider')
        ->assertSee('Rizky Pratama')
        ->assertSee('Buka Maps Jemput');

    $this->actingAs($riderUser)
        ->get(route('kuorder.app', ['role' => 'rider', 'tab' => 'antar']))
        ->assertOk()
        ->assertSee('Buka Maps Jemput')
        ->assertSee('Buka Maps Antar')
        ->assertSee('Lihat Rute Lengkap di Google Maps')
        ->assertSee('-3.44045, 114.83211');
});

test('order otomatis generate link google maps dan hitung jarak dari titik koordinat link maps', function () {
    $this->post(route('orders.store'), [
        'layanan' => 'reguler',
        'pNama' => 'Ani',
        'pHp' => '08123456789',
        'pArea' => 'Banjarbaru',
        'pAlamat' => 'Jl. Panglima Batur No. 10',
        'pengirim_maps_url' => 'https://www.google.com/maps?q=-3.440452,114.832110',
        'rNama' => 'Budi',
        'rHp' => '08198765432',
        'rArea' => 'Martapura',
        'rAlamat' => 'Jl. Sekumpul No. 20',
        'penerima_maps_url' => 'https://www.google.com/maps/place/Sekumpul/@-3.418910,114.855420,17z',
        'jarak_km' => 0,
        'berat_list' => '1',
    ])->assertRedirect();

    $order = Order::latest('id')->first();
    expect($order)->not->toBeNull()
        ->and($order->pengirim_lat)->toBe(-3.440452)
        ->and($order->pengirim_lng)->toBe(114.83211)
        ->and($order->penerima_lat)->toBe(-3.41891)
        ->and($order->penerima_lng)->toBe(114.85542)
        ->and((float) $order->jarak_km)->toBeGreaterThan(0)
        ->and((int) $order->ongkir_sistem)->toBeGreaterThan(0);

    $this->post(route('orders.store'), [
        'layanan' => 'reguler',
        'pNama' => 'Citra',
        'pHp' => '08120000111',
        'pArea' => 'Banjarbaru',
        'pAlamat' => 'Jl. A. Yani Km 34',
        'rNama' => 'Dedi',
        'rHp' => '08120000222',
        'rArea' => 'Banjarbaru',
        'rAlamat' => 'Jl. Trikora',
    ])->assertRedirect();

    $autoOrder = Order::latest('id')->first();
    expect($autoOrder->pengirim_maps_url)->toContain('https://www.google.com/maps/search/?api=1&query=')
        ->and($autoOrder->penerima_maps_url)->toContain('https://www.google.com/maps/search/?api=1&query=');
});

test('endpoint cek rute maps menyelesaikan shortlink google maps, generate link, dan menghitung jarak serta ongkir', function () {
    Http::fake([
        'maps.app.goo.gl/*' => Http::response('', 302, [
            'Location' => 'https://www.google.com/maps/place/Loktabat/@-3.440452,114.832110,17z',
        ]),
        'router.project-osrm.org/*' => Http::response([
            'routes' => [
                ['distance' => 6400],
            ],
        ], 200),
    ]);

    $this->postJson(route('maps.cek_rute'), [
        'pAlamat' => 'Loktabat Utara',
        'pArea' => 'Banjarbaru',
        'pMapsUrl' => 'https://maps.app.goo.gl/contohPendek123',
        'rAlamat' => 'Sekumpul Martapura',
        'rArea' => 'Martapura',
        'rMapsUrl' => 'https://www.google.com/maps?q=-3.418910,114.855420',
        'layanan' => 'reguler',
    ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('jarak_km', 6.4)
        ->assertJsonPath('method', 'osrm')
        ->assertJsonPath('pengirim.lat', -3.440452)
        ->assertJsonPath('penerima.lat', -3.41891);
});

test('admin dapat mengedit alamat beserta link google maps, generate otomatis, dan non-admin ditolak', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $seller = makeKuorderUser('seller');
    $order = makeKuorderOrder([
        'titik_tambahan' => true,
        'titik_alamat' => 'Jl. Lama Titik',
        'titik_kontak' => 'Toko Lama',
    ]);

    $payload = [
        'pengirim_area' => 'Banjarmasin',
        'pengirim_alamat' => 'Jl. Lambung Mangkurat No. 99',
        'pengirim_maps_url' => 'https://www.google.com/maps?q=-3.324910,114.594120',
        'penerima_area' => 'Banjarbaru',
        'penerima_alamat' => 'Jl. A. Yani Km 34 No. 10',
        'penerima_maps_url' => 'https://www.google.com/maps?q=-3.445120,114.828900',
        'titik_alamat' => 'Jl. Baru Titik No. 5',
        'titik_kontak' => 'Warung Baru',
        'recalculate_distance' => '1',
    ];

    $this->actingAs($seller)
        ->post(route('orders.edit_alamat', $order->id), $payload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('orders.edit_alamat', $order->id), $payload)
        ->assertRedirect();

    $order->refresh();
    expect($order->pengirim_area)->toBe('Banjarmasin')
        ->and($order->pengirim_alamat)->toBe('Jl. Lambung Mangkurat No. 99')
        ->and($order->pengirim_lat)->toBe(-3.32491)
        ->and($order->pengirim_lng)->toBe(114.59412)
        ->and($order->penerima_area)->toBe('Banjarbaru')
        ->and($order->penerima_alamat)->toBe('Jl. A. Yani Km 34 No. 10')
        ->and($order->penerima_lat)->toBe(-3.44512)
        ->and($order->penerima_lng)->toBe(114.8289)
        ->and((float) $order->jarak_km)->toBeGreaterThan(20)
        ->and($order->titik_alamat)->toBe('Jl. Baru Titik No. 5')
        ->and($order->titik_kontak)->toBe('Warung Baru')
        ->and($order->titik_maps_url)->toContain('https://www.google.com/maps/search/?api=1&query=')
        ->and($order->log_waktu)->toHaveKey('alamat_diedit');

    $this->actingAs($admin)
        ->post(route('orders.edit_alamat', $order->id), [
            'pengirim_area' => 'Banjarbaru',
            'pengirim_alamat' => 'Jl. Panglima Batur Timur',
            'penerima_area' => 'Martapura',
            'penerima_alamat' => 'Jl. Ahmad Yani Martapura',
            'generate_maps' => '1',
        ])
        ->assertRedirect();

    $order->refresh();
    expect($order->pengirim_maps_url)->toContain('Panglima+Batur+Timur')
        ->and($order->penerima_maps_url)->toContain('Ahmad+Yani+Martapura');
});

test('admin tidak dapat mengedit alamat order yang sudah selesai', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $order = makeKuorderOrder([
        'status' => 'selesai',
        'pengirim_alamat' => 'Alamat Awal Tetap',
    ]);

    $this->actingAs($admin)
        ->post(route('orders.edit_alamat', $order->id), [
            'pengirim_area' => 'Banjarmasin',
            'pengirim_alamat' => 'Alamat Diubah',
            'penerima_area' => 'Banjarbaru',
            'penerima_alamat' => 'Alamat Tujuan Baru',
        ])
        ->assertRedirect();

    expect($order->fresh()->pengirim_alamat)->toBe('Alamat Awal Tetap');
});

test('pendaftaran mitra rider membuat profil rider terhubung ke user', function () {
    $this->post('/register', [
        'reg_type' => 'mitra',
        'role' => 'rider',
        'nama' => 'Budi Mitra',
        'hp' => '081234567890',
        'area' => 'Banjarbaru',
        'email' => 'mitra@kuorder.id',
        'password' => 'password123',
        'kendaraan' => 'Honda Beat',
        'plat' => 'da 1111 bjb',
        'sim_berlaku_sampai' => Carbon::today()->addDays(20)->toDateString(),
        'stnk_berlaku_sampai' => Carbon::today()->addMonths(6)->toDateString(),
    ])->assertRedirect(route('login'));

    $user = User::where('email', 'mitra@kuorder.id')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('rider')
        ->and((bool) $user->is_verified)->toBeFalse();

    $rider = Rider::where('plat', 'DA 1111 BJB')->first();
    expect($rider)->not->toBeNull()
        ->and($rider->evaluasiDokumen()['status'])->toBe('peringatan');

    if (Schema::hasColumn('riders', 'user_id')) {
        expect($rider->user_id)->toBe($user->id);
    }
});

test('pendaftaran seller membuat akun belum terverifikasi', function () {
    $this->post('/register', [
        'reg_type' => 'seller',
        'role' => 'seller',
        'usaha_nama' => 'Warung Mbak Sari',
        'name' => 'Sari',
        'hp' => '081298765432',
        'email' => 'seller-baru@kuorder.id',
        'password' => 'password123',
        'seller_tier' => 'kontrak',
        'area' => 'Martapura',
        'alamat_toko' => 'Jl. A. Yani Km 38, Martapura',
    ])->assertRedirect(route('login'));

    $user = User::where('email', 'seller-baru@kuorder.id')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('seller')
        ->and((bool) $user->is_verified)->toBeFalse();
});

test('admin dapat memverifikasi dan menolak akun rider beserta profilnya', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $riderUser = makeKuorderUser('rider', false, 'pending-rider@kuorder.id');
    $rider = makeKuorderRider($riderUser, [
        'nama' => $riderUser->name,
        'sim_berlaku_sampai' => Carbon::today()->addDays(3)->toDateString(),
        'stnk_berlaku_sampai' => Carbon::today()->addMonths(4)->toDateString(),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.users.verify', $riderUser->id))
        ->assertRedirect();

    expect((bool) $riderUser->fresh()->is_verified)->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.users.reject', $riderUser->id))
        ->assertRedirect();

    expect(User::find($riderUser->id))->toBeNull()
        ->and(Rider::find($rider->id))->toBeNull();
});

test('validasi multi-titik menolak shopping 2 tujuan dan menerima 2 jemput 1 tujuan', function () {
    Setting::current();

    $this->from('/')
        ->post(route('orders.store'), [
            'layanan' => 'shop',
            'pNama' => 'Toko A',
            'pHp' => '08120000001',
            'pArea' => 'Banjarbaru',
            'pAlamat' => 'Jl. A. Yani Km 33',
            'rNama' => 'Penerima 1',
            'rHp' => '08120000002',
            'rArea' => 'Banjarbaru',
            'rAlamat' => 'Jl. RO Ulin',
            'tujuan_points' => [
                ['nama' => 'Penerima 1', 'hp' => '08120000002', 'area' => 'Banjarbaru', 'alamat' => 'Jl. RO Ulin'],
                ['nama' => 'Penerima 2', 'hp' => '08120000003', 'area' => 'Banjarbaru', 'alamat' => 'Jl. Trikora'],
            ],
            'jarak_km' => 5,
            'berat_list' => '2',
        ])
        ->assertSessionHasErrors('layanan');

    $this->from('/')
        ->post(route('orders.store'), [
            'layanan' => 'shop',
            'pNama' => 'Toko A',
            'pHp' => '08120000001',
            'pArea' => 'Banjarbaru',
            'pAlamat' => 'Jl. A. Yani Km 33',
            'rNama' => 'Penerima 1',
            'rHp' => '08120000002',
            'rArea' => 'Banjarbaru',
            'rAlamat' => 'Jl. RO Ulin',
            'jemput_points' => [
                ['area' => 'Banjarbaru', 'alamat' => 'Jl. A. Yani Km 33'],
                ['area' => 'Banjarbaru', 'alamat' => 'Jl. Karang Anyar'],
            ],
            'jarak_km' => 5,
            'berat_list' => '2',
        ])
        ->assertSessionHasNoErrors();

    $order = Order::latest('id')->first();
    expect($order)->not->toBeNull()
        ->and($order->layanan)->toBe('shop')
        ->and((bool) $order->is_kue)->toBeFalse()
        ->and((bool) $order->is_kaca)->toBeFalse();
});

test('otorisasi tarif menolak non-admin dan admin dapat memperbarui tarif serta menonaktifkan kue kaca', function () {
    $seller = makeKuorderUser('seller');
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    Setting::current();

    $payload = [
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
        'kue' => 5000,
        'kaca' => 5000,
        'komisi' => 85,
    ];

    $this->actingAs($seller)
        ->put(route('tarif.update'), $payload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('tarif.update'), $payload)
        ->assertRedirect();

    $setting = Setting::current()->fresh();
    expect((int) $setting->komisi)->toBe(85)
        ->and((int) $setting->kue)->toBe(0)
        ->and((int) $setting->kaca)->toBe(0);
});

test('non-admin dan non-kasir ditolak saat verifikasi dokumen rider dan catat setoran', function () {
    $seller = makeKuorderUser('seller');
    $riderUser = makeKuorderUser('rider');
    $rider = makeKuorderRider($riderUser, [
        'nama' => 'Rider Uji Akses',
        'plat' => 'DA 5101 AA',
        'online' => true,
        'status_dokumen' => 'menunggu',
    ]);

    $this->actingAs($seller)
        ->post(route('admin.riders.verifikasi_dokumen', $rider->id), [
            'status_dokumen' => 'terverifikasi',
            'catatan_admin_dokumen' => 'Coba verifikasi oleh seller',
        ])
        ->assertForbidden();

    $this->actingAs($riderUser)
        ->post(route('admin.riders.verifikasi_dokumen', $rider->id), [
            'status_dokumen' => 'ditolak',
        ])
        ->assertForbidden();

    $this->actingAs($seller)
        ->post(route('setoran.store'), [
            'rider_id' => $rider->id,
        ])
        ->assertForbidden();

    $this->actingAs($riderUser)
        ->post(route('setoran.store'), [
            'rider_id' => $rider->id,
        ])
        ->assertForbidden();

    $rider->refresh();
    expect($rider->status_dokumen)->toBe('menunggu')
        ->and((bool) $rider->online)->toBeTrue();
});

test('admin dapat memverifikasi dan menolak dokumen rider serta memaksa offline saat ditolak', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $riderUser = makeKuorderUser('rider');
    $rider = makeKuorderRider($riderUser, [
        'nama' => 'Rider Dokumen',
        'plat' => 'DA 5202 BB',
        'online' => true,
        'status_dokumen' => 'menunggu',
        'sim_berlaku_sampai' => Carbon::today()->addMonths(8)->toDateString(),
        'stnk_berlaku_sampai' => Carbon::today()->addMonths(8)->toDateString(),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.riders.verifikasi_dokumen', $rider->id), [
            'status_dokumen' => 'terverifikasi',
            'catatan_admin_dokumen' => 'KTP, SIM, dan STNK sesuai.',
        ])
        ->assertRedirect();

    $rider->refresh();
    expect($rider->status_dokumen)->toBe('terverifikasi')
        ->and($rider->catatan_admin_dokumen)->toBe('KTP, SIM, dan STNK sesuai.')
        ->and((bool) $rider->online)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.riders.verifikasi_dokumen', $rider->id), [
            'status_dokumen' => 'ditolak',
            'catatan_admin_dokumen' => 'Foto STNK buram, unggah ulang.',
        ])
        ->assertRedirect();

    $rider->refresh();
    expect($rider->status_dokumen)->toBe('ditolak')
        ->and($rider->catatan_admin_dokumen)->toBe('Foto STNK buram, unggah ulang.')
        ->and((bool) $rider->online)->toBeFalse();
});

test('seeder menonaktifkan biaya kue dan kaca serta menghubungkan rider', function () {
    $this->seed(DatabaseSeeder::class);

    $setting = Setting::current();
    expect((int) $setting->kue)->toBe(0)
        ->and((int) $setting->kaca)->toBe(0);

    $riderUser = User::where('email', 'rider1@kuorder.id')->first();
    expect($riderUser)->not->toBeNull();

    if (Schema::hasColumn('riders', 'user_id')) {
        expect($riderUser->rider)->not->toBeNull();
    }
});