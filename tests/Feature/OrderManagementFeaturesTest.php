<?php

use App\Models\Order;
use App\Models\Rider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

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
    return Rider::create(array_merge([
        'user_id' => $user->id,
        'nama' => $user->name,
        'hp' => '081234567890',
        'kendaraan' => 'Motor',
        'plat' => 'DA 1234 KU',
        'area' => 'Banjarbaru',
        'online' => true,
        'daftar' => 1700000000000,
    ], $overrides));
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
    expect($order->rider_id)->toBe($rider2->id);
    expect($order->status)->toBe('ditugaskan');
    expect($order->catatan_admin)->toContain('Rider Satu');
    expect($order->catatan_admin)->toContain('Rider Dua');
    expect($order->catatan_admin)->toContain('Ban motor rider pertama bocor');
    expect($order->log_waktu)->toHaveKey('dialihkan');
});

test('rider yang memegang order dapat mengalihkan order ke rider lain, tetapi rider lain ditolak', function () {
    $riderUser1 = makeKuorderUser('rider');
    $riderUser2 = makeKuorderUser('rider');
    $riderUser3 = makeKuorderUser('rider');

    $rider1 = makeKuorderRider($riderUser1, ['nama' => 'Rider Pemegang']);
    $rider2 = makeKuorderRider($riderUser2, ['nama' => 'Rider Tujuan']);
    makeKuorderRider($riderUser3, ['nama' => 'Rider Asing']);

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
    ])->assertRedirect(route('kuorder.app', ['tab' => 'order']));

    $order->refresh();
    expect($order->rider_id)->toBe($rider2->id);
    expect($order->status)->toBe('ditugaskan');
    expect($order->catatan_admin)->toContain('Dialihkan oleh Rider Pemegang');
});

test('order selesai atau batal tidak dapat dialihkan', function () {
    $admin = makeKuorderUser('admin', true, 'admin@kuorder.id');
    $rider1 = makeKuorderRider(makeKuorderUser('rider'));
    $rider2 = makeKuorderRider(makeKuorderUser('rider'));

    $order = makeKuorderOrder([
        'status' => 'selesai',
        'rider_id' => $rider1->id,
    ]);

    $this->actingAs($admin)->post(route('orders.alihkan', $order->id), [
        'rider_id' => $rider2->id,
    ])->assertRedirect();

    $order->refresh();
    expect($order->rider_id)->toBe($rider1->id);
    expect($order->status)->toBe('selesai');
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

    $order = makeKuorderOrder([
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

    // Halaman pesan TIDAK menampilkan profil rider secara umum
    $this->get(route('kuorder.app', ['tab' => 'pesan']))
        ->assertOk()
        ->assertDontSee('Profil Rider Online')
        ->assertDontSee('Rizky Pratama')
        ->assertDontSee('DA 6412 BJI');

    // Halaman lacak menampilkan profil lengkap rider + titik lokasi Maps pada pesanan
    $this->get(route('kuorder.app', ['tab' => 'lacak', 'kode' => 'KU9988AA']))
        ->assertOk()
        ->assertSee('Profil Rider')
        ->assertSee('Rizky Pratama')
        ->assertSee('DA 6412 BJI')
        ->assertSee('081251001122')
        ->assertSee('Buka Titik Jemput')
        ->assertSee('Buka Titik Antar')
        ->assertSee('-3.44045, 114.83211');

    // Halaman riwayat seller menampilkan profil rider + titik lokasi Maps
    $this->actingAs($seller)
        ->get(route('kuorder.app', ['role' => 'seller', 'tab' => 'riwayat']))
        ->assertOk()
        ->assertSee('Profil Rider')
        ->assertSee('Rizky Pratama')
        ->assertSee('Buka Titik Jemput');

    // Halaman rider (antaran aktif & daftar order) menampilkan titik lokasi Maps
    $this->actingAs($riderUser)
        ->get(route('kuorder.app', ['role' => 'rider', 'tab' => 'antar']))
        ->assertOk()
        ->assertSee('Buka Titik Jemput')
        ->assertSee('Buka Titik Antar')
        ->assertSee('Lihat Rute Lengkap di Google Maps')
        ->assertSee('-3.44045, 114.83211');
});

test('order otomatis generate link google maps dan hitung jarak dari titik koordinat link maps', function () {
    $response = $this->post(route('orders.store'), [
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
    ]);

    $response->assertRedirect();

    $order = Order::latest('id')->first();
    expect($order)->not->toBeNull();
    expect($order->pengirim_lat)->toBe(-3.440452);
    expect($order->pengirim_lng)->toBe(114.83211);
    expect($order->penerima_lat)->toBe(-3.41891);
    expect($order->penerima_lng)->toBe(114.85542);
    expect($order->jarak_km)->toBeGreaterThan(0);
    expect($order->ongkir_sistem)->toBeGreaterThan(0);

    // Order tanpa link maps tetap otomatis dibuatkan link search Google Maps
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
    expect($autoOrder->pengirim_maps_url)->toContain('https://www.google.com/maps/search/?api=1&query=');
    expect($autoOrder->penerima_maps_url)->toContain('https://www.google.com/maps/search/?api=1&query=');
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

    $response = $this->postJson(route('maps.cek_rute'), [
        'pAlamat' => 'Loktabat Utara',
        'pArea' => 'Banjarbaru',
        'pMapsUrl' => 'https://maps.app.goo.gl/contohPendek123',
        'rAlamat' => 'Sekumpul Martapura',
        'rArea' => 'Martapura',
        'rMapsUrl' => 'https://www.google.com/maps?q=-3.418910,114.855420',
        'layanan' => 'reguler',
    ]);

    $response->assertOk()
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
    expect($order->pengirim_area)->toBe('Banjarmasin');
    expect($order->pengirim_alamat)->toBe('Jl. Lambung Mangkurat No. 99');
    expect($order->pengirim_lat)->toBe(-3.32491);
    expect($order->pengirim_lng)->toBe(114.59412);
    expect($order->penerima_area)->toBe('Banjarbaru');
    expect($order->penerima_alamat)->toBe('Jl. A. Yani Km 34 No. 10');
    expect($order->penerima_lat)->toBe(-3.44512);
    expect($order->penerima_lng)->toBe(114.8289);
    expect($order->jarak_km)->toBeGreaterThan(20);
    expect($order->titik_alamat)->toBe('Jl. Baru Titik No. 5');
    expect($order->titik_kontak)->toBe('Warung Baru');
    expect($order->titik_maps_url)->toContain('https://www.google.com/maps/search/?api=1&query=');
    expect($order->log_waktu)->toHaveKey('alamat_diedit');

    // Generate ulang link Google Maps dari alamat baru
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
    expect($order->pengirim_maps_url)->toContain('Panglima+Batur+Timur');
    expect($order->penerima_maps_url)->toContain('Ahmad+Yani+Martapura');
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

    $order->refresh();
    expect($order->pengirim_alamat)->toBe('Alamat Awal Tetap');
});
