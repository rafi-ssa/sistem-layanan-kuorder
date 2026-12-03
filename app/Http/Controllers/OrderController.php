<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Rider;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\User;
use App\Services\RiderBalanceService;
use App\Services\TariffCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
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

    public function __construct(
        private readonly TariffCalculatorService $tariffService,
        private readonly RiderBalanceService $balanceService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            $role = 'pelanggan';
            $isAdmin = false;
        } else {
            $allowedRoles = ['seller', 'kasir', 'rider', 'admin'];
            $accountRole = in_array($user->role, $allowedRoles, true) ? $user->role : 'seller';
            $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));
            $hasAdminAccess = $user->role === 'admin' || in_array(strtolower($user->email), $adminEmails, true);

            $requestedRole = $request->query('role');
            if ($requestedRole && in_array($requestedRole, $allowedRoles, true)) {
                if ($requestedRole !== 'admin' || $hasAdminAccess) {
                    $request->session()->put('ku_role', $requestedRole);
                }
            }

            $role = $request->session()->get('ku_role', $accountRole);
            if (!in_array($role, $allowedRoles, true) || ($role === 'admin' && !$hasAdminAccess)) {
                $role = $accountRole;
            }
            $request->session()->put('ku_role', $role);
            $isAdmin = $role === 'admin' && $hasAdminAccess;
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

        $orderIds = $orders->pluck('id');
        $messagesByOrder = $orderIds->isNotEmpty()
            ? OrderMessage::whereIn('order_id', $orderIds)
                ->orderBy('dikirim_at')
                ->get()
                ->groupBy('order_id')
            : collect();

        $saldosRider = [];
        foreach ($riders as $r) {
            $saldosRider[(int) $r->id] = $this->balanceService->hitungSaldo((int) $r->id, $orders, $setorans);
        }

        $saldoSaya = $riderMe
            ? $this->balanceService->hitungSaldo((int) $riderMe->id, $orders, $setorans)
            : null;

        $pendingUsers = $isAdmin
            ? User::where('is_verified', false)->orderByDesc('created_at')->get()
            : collect();

        $verifiedUsers = $isAdmin
            ? User::where('is_verified', true)->orderByDesc('created_at')->get()
            : collect();

        return view('kuorder.index', [
            'user'            => $user,
            'isAdmin'         => $isAdmin,
            'role'            => $role,
            'tab'             => $tab,
            'filter'          => $filter,
            'kodeCari'        => $kodeCari,
            'tarif'           => $tarif,
            'orders'          => $orders,
            'riders'          => $riders,
            'saldosRider'     => $saldosRider,
            'saldoSaya'       => $saldoSaya,
            'riderMe'         => $riderMe,
            'pendingUsers'    => $pendingUsers,
            'verifiedUsers'   => $verifiedUsers,
            'messagesByOrder' => $messagesByOrder,
            'areas'           => self::AREAS,
            'layananList'     => self::LAYANAN,
            'metodeList'      => self::METODE_BAYAR,
            'statusMap'       => self::STATUS,
        ]);
    }

    public function store(Request $request)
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
            'pNama'            => ['required', 'string', 'max:120'],
            'pHp'              => ['required', 'string', 'max:30'],
            'pArea'            => ['required', 'string', 'max:120'],
            'pAlamat'          => ['required', 'string'],
            'rNama'            => ['required', 'string', 'max:120'],
            'rHp'              => ['required', 'string', 'max:30'],
            'rArea'            => ['required', 'string', 'max:120'],
            'rAlamat'          => ['required', 'string'],
            'barang'           => ['nullable', 'string', 'max:120'],
            'catatan'          => ['nullable', 'string', 'max:500'],
            'cod'              => ['nullable', 'numeric', 'min:0'],
            'ongkir'           => ['nullable', 'numeric', 'min:0'],
            'bayar'            => ['nullable', 'in:tunai_kurir,lunas'],
            'sumber'           => ['nullable', 'in:online,kasir,admin'],
            'metode'           => ['nullable', 'string', 'max:20'],
            'diterima'         => ['nullable', 'numeric', 'min:0'],
        ]);

        $setting = Setting::current();
        $sumber = $data['sumber'] ?? 'online';
        $isStaff = in_array($sumber, ['kasir', 'admin'], true);
        $lay = $data['layanan'] ?? 'reguler';
        $isBel = in_array($lay, ['express_belanja', 'shop'], true);

        $computed = $this->tariffService->hitungOngkir($setting, [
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

        return redirect()->back()->with('toast', 'Pesanan terkirim! Kode lacak Anda: ' . $kode);
    }

    public function sesuaikanOngkir(Request $request, int $id)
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

        return redirect()->back()->with('toast', 'Ongkir order ' . $order->kode . ' dikonfirmasi.');
    }

    public function tugaskan(Request $request, int $id)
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

    public function ambil(Request $request, int $id)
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

    public function tolak(Request $request, int $id)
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

    public function langkah(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        $data = $request->validate([
            'status'     => ['required', 'in:jemput,diambil'],
            'foto_ambil' => ['nullable', 'image', 'max:5120'],
        ]);
        $order = Order::where('id', $id)->where('rider_id', $rider?->id)->firstOrFail();

        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log[$data['status']] = $now;

        $update = [
            'status'    => $data['status'],
            'log_waktu' => $log,
        ];

        if ($request->hasFile('foto_ambil')) {
            $update['foto_ambil'] = $request->file('foto_ambil')->store('order-bukti', 'public');
        }

        $order->update($update);

        return redirect()->back()->with('toast', 'Status diperbarui: ' . (self::STATUS[$data['status']] ?? $data['status']));
    }

    public function selesaikan(Request $request, int $id)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        $request->validate([
            'diterima_oleh' => ['nullable', 'string', 'max:120'],
            'foto_antar'    => ['nullable', 'image', 'max:5120'],
        ]);

        $order = Order::where('id', $id)->where('rider_id', $rider?->id)->firstOrFail();

        $setting = Setting::current();
        $komisi = min(100, max(0, (int) $setting->komisi));
        $now = (int) round(microtime(true) * 1000);
        $log = $order->log_waktu ?? [];
        $log['selesai'] = $now;

        $pendapatan = (int) round($order->ongkir * $komisi / 100);
        $update = [
            'status'           => 'selesai',
            'pendapatan_rider' => $pendapatan,
            'diterima_oleh'    => trim((string) $request->input('diterima_oleh', '')) ?: $order->penerima_nama,
            'log_waktu'        => $log,
        ];

        if ($request->hasFile('foto_antar')) {
            $update['foto_antar'] = $request->file('foto_antar')->store('order-bukti', 'public');
        }

        $order->update($update);

        return redirect()->route('kuorder.app', ['tab' => 'dompet'])
            ->with('toast', 'Order selesai! +Rp' . number_format($pendapatan, 0, ',', '.'));
    }

    public function kembalikan(Request $request, int $id)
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

    public function batalkan(Request $request, int $id)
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
}