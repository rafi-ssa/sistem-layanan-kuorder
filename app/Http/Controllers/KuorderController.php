<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Rider;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KuorderController extends Controller
{
    public const AREAS = [
        'Banjarbaru',
        'Martapura',
        'Banjarmasin',
        'Sekitarnya (Gambut, Landasan Ulin, Kertak Hanyar, dll.)',
    ];

    public const LAYANAN = [
        'reguler'         => ['nama' => 'Reguler', 'sub' => 'Barang siap, rider ambil dan antar'],
        'express'         => ['nama' => 'Express Pengiriman', 'sub' => 'Prioritas, barang siap'],
        'express_belanja' => ['nama' => 'Express Belanja', 'sub' => 'Prioritas, rider belanja'],
        'shop'            => ['nama' => 'Reguler Belanja', 'sub' => 'Rider belanja dan antar'],
    ];

    public const METODE_BAYAR = ['Tunai', 'QRIS', 'Transfer', 'Bayar di tujuan'];

    public const STATUS = [
        'baru'       => 'Menunggu rider',
        'ditugaskan' => 'Ditugaskan ke rider',
        'jemput'     => 'Rider menuju penjemputan',
        'diambil'    => 'Barang dibawa rider',
        'selesai'    => 'Selesai',
        'batal'      => 'Dibatalkan',
    ];

    public function tarifJarak(Setting $t, int $km, bool $express): int
    {
        if ($km <= 0) return 0;

        $jrBase   = (int) ($t->jr_base ?? 10000);
        $jrBaseKm = (int) ($t->jr_base_km ?? 5);
        $jrMid    = (int) ($t->jr_mid ?? 1000);
        $jrMidKm  = (int) ($t->jr_mid_km ?? 10);
        $jrFar    = (int) ($t->jr_far ?? 500);

        $jeBase   = (int) ($t->je_base ?? 10000);
        $jeBaseKm = (int) ($t->je_base_km ?? 2);
        $jePer    = (int) ($t->je_per ?? 2500);

        if ($express) {
            return $km <= $jeBaseKm ? $jeBase : $jeBase + ($km - $jeBaseKm) * $jePer;
        }
        if ($km <= $jrBaseKm) {
            return $jrBase;
        }
        if ($km <= $jrMidKm) {
            return $jrBase + ($km - $jrBaseKm) * $jrMid;
        }
        return $jrBase + ($jrMidKm - $jrBaseKm) * $jrMid + ($km - $jrMidKm) * $jrFar;
    }

    public function hitungOngkirKebijakan(Setting $t, array $x): int
    {
        $lay = $x['layanan'] ?? 'reguler';
        $ex  = in_array($lay, ['express', 'express_belanja'], true);
        $bel = in_array($lay, ['express_belanja', 'shop'], true);
        $km  = max(0, (int) ceil(((float) ($x['jarak_km'] ?? 0)) - 1e-9));

        $wFree = max(1, (int) ($t->w_free ?? 10));
        $wStep = max(1, (int) ($t->w_step ?? 5));
        $wFee  = (int) ($t->w_fee ?? 3000);
        $wNext = (int) ($t->w_next ?? 3000);
        $iFree = max(0, (int) ($t->i_free ?? 5));
        $iFee  = (int) ($t->i_fee ?? 500);

        $total = $this->tarifJarak($t, $km, $ex);

        $weights = array_values(array_filter(array_map(
            fn($v) => (int) ceil(((float) trim($v)) - 1e-9),
            preg_split('/[,;\s]+/', (string) ($x['berat_list'] ?? '1'))
        ), fn($w) => $w > 0));

        $tier = fn(int $w) => $w <= $wFree ? 0 : (int) ceil(($w - $wFree) / $wStep) * $wFee;
        $nxt  = fn(int $w) => (int) ceil($w / $wStep) * $wNext;

        $bw = 0;
        foreach ($weights as $i => $w) {
            if ($lay === 'reguler') {
                $bw += $i === 0 ? $tier($w) : $nxt($w);
            } elseif ($ex) {
                $freePair = ($i < 2 && count($weights) >= 2 && ($weights[0] + $weights[1]) <= $wFree);
                if (!$freePair) {
                    $bw += $tier($w);
                }
            } else {
                $bw += $tier($w);
            }
        }
        $total += $bw;

        if ($bel) {
            $items = count(array_filter(array_map('trim', explode("\n", (string) ($x['daftar_belanja'] ?? '')))));
            $total += max(0, $items - $iFree) * $iFee;
        }

        if (!empty($x['titik_tambahan'])) {
            $tk = (int) ceil((float) ($x['titik_km'] ?? 0));
            $antarKm = (int) ($t->antar_km ?? 20);
            if ($ex) {
                $f = (int) ($t->ex_titik ?? 8000);
            } elseif ($km >= $antarKm) {
                $f = $lay === 'shop' ? (int) ($t->sh_tt_antar ?? 10000) : (int) ($t->rg_pk_antar ?? 10000);
            } elseif ($lay === 'shop') {
                $shFee = (int) ($t->sh_tt_fee ?? 5000);
                $shKm  = (int) ($t->sh_tt_km ?? 3);
                $shPer = (int) ($t->sh_tt_per ?? 500);
                $f = $tk <= $shKm ? $shFee : $shFee + ($tk - $shKm) * $shPer;
            } else {
                $rgFee = (int) ($t->rg_pk_fee ?? 3000);
                $rgKm  = (int) ($t->rg_pk_km ?? 3);
                $rgPer = (int) ($t->rg_pk_per ?? 500);
                $f = $tk <= $rgKm ? $rgFee : $rgFee + ($tk - $rgKm) * $rgPer;
            }
            $total += $f;
        }

        if (!empty($x['is_kue'])) {
            $total += (int) ($t->kue ?? 5000);
        }
        if (!empty($x['is_kaca'])) {
            $total += (int) ($t->kaca ?? 5000);
        }

        return max(0, $total);
    }

    public function saldoRider(int $riderId, $orders, $setorans): array
    {
        $last = (int) ($setorans->where('rider_id', $riderId)->max('sampai') ?? 0);
        $list = $orders->filter(function ($o) use ($riderId, $last) {
            $selesaiAt = (int) ($o->log_waktu['selesai'] ?? 0);
            return (int) $o->rider_id === $riderId && $o->status === 'selesai' && $selesaiAt > $last;
        });

        $cod = (int) $list->sum('cod');
        $ong = (int) $list->where('bayar', 'tunai_kurir')->sum('ongkir');
        $hak = (int) $list->sum('pendapatan_rider');
        $net = $cod + $ong - $hak;

        return [
            'cod' => $cod,
            'ong' => $ong,
            'hak' => $hak,
            'net' => $net,
            'n'   => $list->count(),
        ];
    }

    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            $role = 'pelanggan';
            $isAdmin = false;
        } else {
            $allowedRoles = ['seller', 'kasir', 'rider', 'admin'];
            $accountRole = in_array($user->role, $allowedRoles, true) ? $user->role : 'seller';
            $role = $request->session()->get('ku_role', $accountRole);
            if (!in_array($role, $allowedRoles, true)) {
                $role = $accountRole;
            }
            $request->session()->put('ku_role', $role);

            $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));
            $isAdmin = $role === 'admin' && ($user->role === 'admin' || in_array(strtolower($user->email), $adminEmails, true));
        }

        $defaultTabs = [
            'pelanggan' => 'pesan',
            'seller'    => 'pesan',
            'kasir'     => 'baru',
            'rider'     => 'order',
            'admin'     => 'order',
        ];
        $tab = $request->query('tab', $defaultTabs[$role] ?? 'pesan');
        $filter = $request->query('filter', 'aktif');
        $kodeCari = strtoupper(trim((string) $request->query('kode', $request->session()->get('ku_kode', ''))));
        if ($request->has('kode')) {
            $request->session()->put('ku_kode', $kodeCari);
        }

        $tarif = Setting::current();
        $orders = Order::orderByDesc('dibuat')->limit(500)->get();
        $riders = Rider::all()->keyBy('id');
        $setorans = Setoran::orderByDesc('waktu')->limit(300)->get();
        $riderMe = $user ? Rider::where('user_id', $user->id)->first() : null;

        $pendingUsers = $isAdmin
            ? User::where('is_verified', false)->orderByDesc('created_at')->get()
            : collect();

        $verifiedUsers = $isAdmin
            ? User::where('is_verified', true)->orderByDesc('created_at')->get()
            : collect();

        return view('kuorder.app', [
            'user'          => $user,
            'isAdmin'       => $isAdmin,
            'role'          => $role,
            'tab'           => $tab,
            'filter'        => $filter,
            'kodeCari'      => $kodeCari,
            'tarif'         => $tarif,
            'orders'        => $orders,
            'riders'        => $riders,
            'setorans'      => $setorans,
            'riderMe'       => $riderMe,
            'pendingUsers'  => $pendingUsers,
            'verifiedUsers' => $verifiedUsers,
            'areas'         => self::AREAS,
            'layananList'   => self::LAYANAN,
            'metodeList'    => self::METODE_BAYAR,
            'statusMap'     => self::STATUS,
            'controller'    => $this,
        ]);
    }

    public function storeOrder(Request $request)
    {
        $data = $request->validate([
            'layanan'          => ['nullable', 'in:reguler,express,express_belanja,shop'],
            'jarak_km'         => ['nullable', 'numeric', 'min:0'],
            'berat_list'       => ['nullable', 'string', 'max:120'],
            'toko'             => ['nullable', 'string', 'max:150'],
            'daftar_belanja'   => ['nullable', 'string'],
            'estimasi_belanja' => ['nullable', 'numeric', 'min:0'],
            'jika_kosong'      => ['nullable', 'string', 'max:80'],
            'is_kue'           => ['nullable', 'boolean'],
            'is_kaca'          => ['nullable', 'boolean'],
            'titik_tambahan'   => ['nullable', 'boolean'],
            'titik_alamat'     => ['nullable', 'string'],
            'titik_kontak'     => ['nullable', 'string', 'max:150'],
            'titik_km'         => ['nullable', 'numeric', 'min:0'],
            'metode_bayar'     => ['nullable', 'string', 'max:30'],

            'pNama'    => ['required', 'string', 'max:120'],
            'pHp'      => ['required', 'string', 'max:30'],
            'pArea'    => ['required', 'string', 'max:100'],
            'pAlamat'  => ['required', 'string'],
            'rNama'    => ['required', 'string', 'max:120'],
            'rHp'      => ['required', 'string', 'max:30'],
            'rArea'    => ['required', 'string', 'max:100'],
            'rAlamat'  => ['required', 'string'],
            'barang'   => ['nullable', 'string', 'max:120'],
            'catatan'  => ['nullable', 'string', 'max:500'],
            'cod'      => ['nullable', 'numeric', 'min:0'],
            'ongkir'   => ['nullable', 'numeric', 'min:0'],
            'bayar'    => ['nullable', 'in:tunai_kurir,lunas'],
            'sumber'   => ['nullable', 'in:online,kasir,admin'],
            'metode'   => ['nullable', 'string', 'max:20'],
            'diterima' => ['nullable', 'numeric', 'min:0'],
        ]);

        $setting = Setting::current();
        $sumber = $data['sumber'] ?? 'online';
        $isStaff = in_array($sumber, ['kasir', 'admin'], true);
        $lay = $data['layanan'] ?? 'reguler';
        $isBel = in_array($lay, ['express_belanja', 'shop'], true);

        $computed = $this->hitungOngkirKebijakan($setting, [
            'layanan'        => $lay,
            'jarak_km'       => $data['jarak_km'] ?? 0,
            'berat_list'     => $data['berat_list'] ?? '1',
            'daftar_belanja' => $data['daftar_belanja'] ?? '',
            'titik_tambahan' => $request->boolean('titik_tambahan'),
            'titik_km'       => $data['titik_km'] ?? 0,
            'is_kue'         => $request->boolean('is_kue'),
            'is_kaca'        => $request->boolean('is_kaca'),
        ]);

        $ongkir = ($isStaff && isset($data['ongkir']) && $data['ongkir'] !== null && $data['ongkir'] !== '')
            ? (int) $data['ongkir']
            : $computed;

        $metodeBayar = $data['metode_bayar'] ?? ($data['metode'] ?? 'Tunai');
        $bayar = $data['bayar'] ?? ($metodeBayar === 'Bayar di tujuan' ? 'tunai_kurir' : 'lunas');

        $now = (int) round(microtime(true) * 1000);
        $kode = 'KU' . strtoupper(substr(base_convert((string) $now, 10, 36), -5)) . strtoupper(substr(bin2hex(random_bytes(2)), 0, 2));

        $kasirMetode = null;
        $kasirDiterima = null;
        $kasirKembali = null;
        if ($isStaff && $bayar === 'lunas') {
            $kasirMetode = $data['metode'] ?? $metodeBayar;
            $kasirDiterima = (int) ($data['diterima'] ?? $ongkir);
            $kasirKembali = max(0, $kasirDiterima - $ongkir);
        }

        $barangLabel = trim($data['barang'] ?? '') ?: ($isBel ? (trim($data['toko'] ?? '') ?: 'Belanja') : 'Paket');

        Order::create([
            'kode'                => $kode,
            'dibuat'              => $now,
            'sumber'              => $sumber,
            'layanan'             => $lay,
            'jarak_km'            => (float) ($data['jarak_km'] ?? 0),
            'berat_list'          => trim($data['berat_list'] ?? '1') ?: '1',
            'status'              => 'baru',
            'dibuat_oleh'         => $request->user()?->id,
            'pengirim_nama'       => trim($data['pNama']),
            'pengirim_hp'         => trim($data['pHp']),
            'pengirim_area'       => $data['pArea'],
            'pengirim_alamat'     => trim($data['pAlamat']),
            'penerima_nama'       => trim($data['rNama']),
            'penerima_hp'         => trim($data['rHp']),
            'penerima_area'       => $data['rArea'],
            'penerima_alamat'     => trim($data['rAlamat']),
            'barang'              => $barangLabel,
            'toko'                => trim($data['toko'] ?? ''),
            'daftar_belanja'      => trim($data['daftar_belanja'] ?? ''),
            'estimasi_belanja'    => (int) ($data['estimasi_belanja'] ?? 0),
            'jika_kosong'         => $data['jika_kosong'] ?? null,
            'is_kue'              => $request->boolean('is_kue'),
            'is_kaca'             => $request->boolean('is_kaca'),
            'titik_tambahan'      => $request->boolean('titik_tambahan'),
            'titik_alamat'        => trim($data['titik_alamat'] ?? ''),
            'titik_kontak'        => trim($data['titik_kontak'] ?? ''),
            'titik_km'            => (float) ($data['titik_km'] ?? 0),
            'catatan'             => trim($data['catatan'] ?? ''),
            'cod'                 => (int) ($data['cod'] ?? 0),
            'ongkir'              => $ongkir,
            'ongkir_sistem'       => $computed,
            'ongkir_dikonfirmasi' => $isStaff,
            'bayar'               => $bayar,
            'metode_bayar'        => $metodeBayar,
            'kasir_metode'        => $kasirMetode,
            'kasir_diterima'      => $kasirDiterima,
            'kasir_kembali'       => $kasirKembali,
            'log_waktu'           => ['baru' => $now],
        ]);

        $request->session()->put('ku_kode', $kode);

        return redirect()->back()->with('toast', 'Pesanan terkirim! Kode lacak Anda: ' . $kode . ' (tarif akan dicek & dikonfirmasi admin).');
    }

    public function sesuaikanOngkir(Request $request, $id)
    {
        $data = $request->validate([
            'ongkir'   => ['required', 'numeric', 'min:0'],
            'jarak_km' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = Order::findOrFail($id);
        $update = [
            'ongkir'              => (int) $data['ongkir'],
            'ongkir_dikonfirmasi' => true,
        ];

        if (isset($data['jarak_km']) && $data['jarak_km'] !== '') {
            $update['jarak_km'] = (float) $data['jarak_km'];
        }

        $order->update($update);

        return redirect()->back()->with('toast', 'Ongkir order ' . $order->kode . ' dikonfirmasi: Rp' . number_format((int) $data['ongkir'], 0, ',', '.'));
    }

    public function saveRiderProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'nama'      => ['required', 'string', 'max:120'],
            'hp'        => ['required', 'string', 'max:30'],
            'kendaraan' => ['required', 'in:Motor,Mobil'],
            'plat'      => ['nullable', 'string', 'max:20'],
            'area'      => ['required', 'string', 'max:100'],
        ]);

        $now = (int) round(microtime(true) * 1000);
        $existing = Rider::where('user_id', $user->id)->first();

        Rider::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama'      => trim($data['nama']),
                'hp'        => trim($data['hp']),
                'kendaraan' => $data['kendaraan'],
                'plat'      => strtoupper(trim($data['plat'] ?? '')),
                'area'      => $data['area'],
                'online'    => $existing?->online ?? false,
                'daftar'    => $existing?->daftar ?? $now,
            ]
        );

        return redirect()->back()->with('toast', 'Profil rider disimpan.');
    }

    public function toggleOnline(Request $request)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        if (!$rider) {
            return redirect()->back()->with('toast', 'Lengkapi profil rider dulu.');
        }

        $rider->update([
            'online'   => !$rider->online,
            'terakhir' => (int) round(microtime(true) * 1000),
        ]);

        return redirect()->back()->with('toast', $rider->online ? 'Kamu sekarang Online' : 'Kamu sekarang Offline');
    }

    public function ambilOrder(Request $request, $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        if (!$rider) {
            return redirect()->back()->with('toast', 'Profil rider belum ada.');
        }

        $now = (int) round(microtime(true) * 1000);

        $result = DB::transaction(function () use ($id, $rider, $now) {
            $order = Order::where('id', $id)->lockForUpdate()->first();
            if (!$order) return [false, 'Order tidak ditemukan.', false];

            $allowed = $order->status === 'baru' || ($order->status === 'ditugaskan' && (int) $order->rider_id === (int) $rider->id);
            if (!$allowed) return [false, 'Order sudah diambil rider lain.', false];

            $log = $order->log_waktu ?? [];
            $log['jemput'] = $now;

            $order->update([
                'status'    => 'jemput',
                'rider_id'  => $rider->id,
                'log_waktu' => $log,
            ]);

            return [true, 'Order ' . $order->kode . ' jadi milikmu!', true];
        });

        return redirect()->route('kuorder.app', ['tab' => $result[2] ? 'antar' : 'order'])
            ->with('toast', $result[1]);
    }

    public function tolakOrder(Request $request, $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        $order = Order::where('id', $id)->where('rider_id', $rider?->id)->firstOrFail();
        $order->update([
            'status'   => 'baru',
            'rider_id' => null,
            'ditolak'  => (int) round(microtime(true) * 1000),
        ]);
        return redirect()->back()->with('toast', 'Order dikembalikan.');
    }

    public function langkahOrder(Request $request, $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        $data = $request->validate(['status' => ['required', 'in:jemput,diambil']]);
        $order = Order::where('id', $id)->where('rider_id', $rider?->id)->firstOrFail();

        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log[$data['status']] = $now;

        $order->update([
            'status'    => $data['status'],
            'log_waktu' => $log,
        ]);

        return redirect()->back()->with('toast', 'Status diperbarui: ' . (self::STATUS[$data['status']] ?? $data['status']));
    }

    public function selesaikanOrder(Request $request, $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        $order = Order::where('id', $id)->where('rider_id', $rider?->id)->firstOrFail();

        $setting = Setting::current();
        $komisi = min(100, max(0, (int) $setting->komisi));
        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['selesai'] = $now;

        $pendapatan = (int) round($order->ongkir * $komisi / 100);
        $order->update([
            'status'           => 'selesai',
            'pendapatan_rider' => $pendapatan,
            'diterima_oleh'    => trim((string) $request->input('diterima_oleh', '')) ?: $order->penerima_nama,
            'log_waktu'        => $log,
        ]);

        return redirect()->route('kuorder.app', ['tab' => 'dompet'])
            ->with('toast', 'Order selesai! +Rp' . number_format($pendapatan, 0, ',', '.'));
    }

    public function kembalikanOrder(Request $request, $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        $order = Order::where('id', $id)->where('rider_id', $rider?->id)->firstOrFail();
        $alasan = trim((string) $request->input('alasan', ''));
        $order->update([
            'status'        => 'baru',
            'rider_id'      => null,
            'catatan_admin' => 'Dikembalikan rider: ' . $alasan,
        ]);
        return redirect()->route('kuorder.app', ['tab' => 'order'])
            ->with('toast', 'Order dikembalikan ke admin.');
    }

    public function batalkanOrder(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['batal'] = $now;

        $order->update([
            'status'       => 'batal',
            'alasan_batal' => trim((string) $request->input('alasan', 'Dibatalkan')),
            'log_waktu'    => $log,
        ]);

        return redirect()->back()->with('toast', 'Order dibatalkan.');
    }

    public function tugaskanOrder(Request $request, $id)
    {
        $data = $request->validate(['rider_id' => ['required', 'exists:riders,id']]);
        $order = Order::findOrFail($id);
        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['ditugaskan'] = $now;

        $order->update([
            'status'        => 'ditugaskan',
            'rider_id'      => (int) $data['rider_id'],
            'catatan_admin' => null,
            'log_waktu'     => $log,
        ]);

        return redirect()->back()->with('toast', 'Order ditugaskan ke rider.');
    }

    public function catatSetoran(Request $request)
    {
        $data = $request->validate(['rider_id' => ['required', 'exists:riders,id']]);
        $riderId = (int) $data['rider_id'];

        $orders = Order::all();
        $setorans = Setoran::all();
        $s = $this->saldoRider($riderId, $orders, $setorans);

        $now = (int) round(microtime(true) * 1000);
        Setoran::create([
            'rider_id'     => $riderId,
            'oleh_admin'   => $request->user()?->id,
            'jumlah'       => $s['net'],
            'cod'          => $s['cod'],
            'ongkir'       => $s['ong'],
            'hak_rider'    => $s['hak'],
            'jumlah_order' => $s['n'],
            'waktu'        => $now,
            'sampai'       => $now,
        ]);

        return redirect()->back()->with('toast', 'Setoran dicatat.');
    }

    public function updateTarif(Request $request)
    {
        $data = $request->validate([
            'jr_base'     => ['required', 'numeric', 'min:0'],
            'jr_base_km'  => ['required', 'numeric', 'min:1'],
            'jr_mid'      => ['required', 'numeric', 'min:0'],
            'jr_mid_km'   => ['required', 'numeric', 'min:1'],
            'jr_far'      => ['required', 'numeric', 'min:0'],
            'je_base'     => ['required', 'numeric', 'min:0'],
            'je_base_km'  => ['required', 'numeric', 'min:1'],
            'je_per'      => ['required', 'numeric', 'min:0'],
            'w_free'      => ['required', 'numeric', 'min:0'],
            'w_step'      => ['required', 'numeric', 'min:1'],
            'w_fee'       => ['required', 'numeric', 'min:0'],
            'w_next'      => ['required', 'numeric', 'min:0'],
            'i_free'      => ['required', 'numeric', 'min:0'],
            'i_fee'       => ['required', 'numeric', 'min:0'],
            'kue'         => ['required', 'numeric', 'min:0'],
            'kaca'        => ['required', 'numeric', 'min:0'],
            'komisi'      => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $setting = Setting::current();
        $setting->update(array_map(fn($v) => (int) $v, $data));

        return redirect()->back()->with('toast', 'Tarif & kebijakan disimpan.');
    }

    public function verifyUser(Request $request, $id)
    {
        $target = User::findOrFail($id);
        $target->update(['is_verified' => true]);

        return redirect()->back()->with('toast', 'Akun ' . $target->name . ' (' . strtoupper($target->role) . ') berhasil diverifikasi.');
    }

    public function rejectUser(Request $request, $id)
    {
        $target = User::findOrFail($id);
        if ($target->role === 'admin') {
            return redirect()->back()->with('toast', 'Akun admin tidak dapat dihapus.');
        }

        $nama = $target->name;
        $target->delete();

        return redirect()->back()->with('toast', 'Pendaftaran akun ' . $nama . ' ditolak & dihapus.');
    }
}